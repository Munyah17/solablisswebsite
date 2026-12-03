<?php
require_once '../config.php';

header('Content-Type: application/json');

$pdo = getDB();
$method = getMethod();
$input = getJsonInput();
$action = $_GET['action'] ?? '';

// Public website forms may create leads, messages, quote requests and audit submissions without a staff session.
$publicPost = $method === 'POST' && in_array($action, ['leads', 'messages', 'quotes', 'audits'], true);
$user = $publicPost ? null : getAuthUser();
if (!$publicPost && (!$user || !in_array($user['role'], ['admin', 'staff']))) {
    errorResponse('Unauthorized', 401);
}

function docMoney($n) {
    return round((float)$n, 2);
}

function docItems($items) {
    $clean = [];
    $subtotal = 0;
    foreach ((array)$items as $item) {
        $name = trim((string)($item['item'] ?? $item['name'] ?? ''));
        if ($name === '') continue;
        $qty = (float)($item['qty'] ?? 1);
        $unit = (float)($item['unit_price'] ?? $item['price'] ?? 0);
        $total = isset($item['total']) ? (float)$item['total'] : $qty * $unit;
        $clean[] = [
            'item' => $name,
            'qty' => $qty,
            'unit_price' => docMoney($unit),
            'total' => docMoney($total)
        ];
        $subtotal += $total;
    }
    return [$clean, docMoney($subtotal)];
}

function docTotals($subtotal, $vatRate = null) {
    if ($vatRate === null) {
        $stmt = getDB()->query("SELECT value FROM settings WHERE `key` = 'vat_rate'");
        $vatRate = (float)($stmt->fetchColumn() ?: 15.5);
    }
    $subtotal = docMoney($subtotal);
    $vat = docMoney($subtotal * $vatRate / 100);
    return [$subtotal, $vat, docMoney($subtotal + $vat), $vatRate];
}

function nextRef($pdo, $table, $prefix) {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    return $prefix . '-' . str_pad((string)($count + 1), 5, '0', STR_PAD_LEFT);
}

// GET users list
if ($action === 'users' && $method === 'GET') {
    $stmt = $pdo->query("SELECT id, name, email, phone, role, created_at FROM users ORDER BY created_at DESC");
    jsonResponse($stmt->fetchAll());
}

// POST create user
if ($action === 'users' && $method === 'POST') {
    $name = trim((string)($input['name'] ?? ''));
    $email = trim((string)($input['email'] ?? ''));
    $phone = trim((string)($input['phone'] ?? ''));
    $role = $input['role'] ?? 'client';
    $password = (string)($input['password'] ?? '');
    
    if ($name === '' || $email === '' || $password === '') {
        errorResponse('Name, email and password required');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) errorResponse('Invalid email address');
    if (strlen($password) < 6) errorResponse('Password must be at least 6 characters');
    if (!in_array($role, ['admin', 'staff', 'client'], true)) errorResponse('Invalid role');
    $exists = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $exists->execute([$email]);
    if ($exists->fetch()) errorResponse('Email already registered');
    
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, role, password_hash) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $phone, $role, $passwordHash]);
    
    jsonResponse(['success' => true, 'id' => $pdo->lastInsertId()]);
}

// PUT update user
if (preg_match('#^users/(\d+)$#', $action, $matches) && $method === 'PUT') {
    $id = (int)$matches[1];
    $name = trim((string)($input['name'] ?? ''));
    $email = trim((string)($input['email'] ?? ''));
    $phone = trim((string)($input['phone'] ?? ''));
    $role = $input['role'] ?? 'client';
    $password = (string)($input['password'] ?? '');

    if ($id === (int)$user['id']) {
        errorResponse('Cannot edit yourself');
    }
    if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        errorResponse('Valid name and email are required');
    }
    if (!in_array($role, ['admin', 'staff', 'client'], true)) {
        errorResponse('Invalid role');
    }

    if ($password !== '') {
        if (strlen($password) < 6) errorResponse('Password must be at least 6 characters');
        $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, role=?, password_hash=? WHERE id=?");
        $stmt->execute([$name, $email, $phone, $role, password_hash($password, PASSWORD_DEFAULT), $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, role=? WHERE id=?");
        $stmt->execute([$name, $email, $phone, $role, $id]);
    }

    jsonResponse(['success' => true]);
}

// DELETE user
if (preg_match('#^users/(\d+)$#', $action, $matches) && $method === 'DELETE') {
    $id = $matches[1];
    
    if ($id == $user['id']) {
        errorResponse('Cannot delete yourself');
    }
    
    $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
    $stmt->execute([$id]);
    
    jsonResponse(['success' => true]);
}

// GET quotes
if ($action === 'quotes' && $method === 'GET') {
    $quotes = $pdo->query("SELECT * FROM quotes ORDER BY created_at DESC")->fetchAll();
    $itemsStmt = $pdo->query("SELECT * FROM quote_items ORDER BY id");
    $itemsByQuote = [];
    foreach ($itemsStmt->fetchAll() as $item) {
        $itemsByQuote[$item['quote_id']][] = [
            'id' => $item['id'],
            'item' => $item['item'],
            'qty' => $item['qty'],
            'unit_price' => $item['unit_price'],
            'total' => $item['total']
        ];
    }
    foreach ($quotes as &$q) {
        $q['estimate'] = json_decode($q['estimate_json'] ?? 'null', true);
        $q['items'] = $itemsByQuote[$q['id']] ?? [];
        unset($q['estimate_json']);
    }
    jsonResponse($quotes);
}

// POST create quote (admin or public quote request)
if ($action === 'quotes' && $method === 'POST') {
    $client = is_array($input['client'] ?? null) ? $input['client'] : [];
    $clientName = trim((string)($input['client_name'] ?? $client['name'] ?? ''));
    $clientEmail = trim((string)($input['client_email'] ?? $client['email'] ?? ''));
    $clientPhone = trim((string)($input['client_phone'] ?? $client['phone'] ?? ''));
    $clientId = !empty($client['id']) ? (int)$client['id'] : null;
    $systemType = $input['system_type'] ?? $input['systemType'] ?? '';
    $estimate = $input['estimate'] ?? null;
    $notes = $input['notes'] ?? '';
    $status = $input['status'] ?? ($publicPost ? 'Sent' : 'Draft');
    if (!in_array($status, ['Draft', 'Sent', 'Accepted', 'Rejected', 'Invoiced'], true)) $status = 'Draft';

    if ($clientName === '') {
        errorResponse('Client name required');
    }

    [$items, $subtotal] = docItems($input['items'] ?? []);
    if (!$items && $estimate && !empty($estimate['items'])) {
        [$items, $subtotal] = docItems($estimate['items']);
    }
    [$subtotal, $vat, $total] = docTotals($subtotal);

    $pdo->beginTransaction();
    $ref = nextRef($pdo, 'quotes', 'QT');
    $estimateJson = $estimate ? json_encode($estimate) : null;
    $stmt = $pdo->prepare("INSERT INTO quotes (ref, client_id, client_name, client_email, client_phone, system_type, estimate_json, subtotal, vat, total, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$ref, $clientId, $clientName, $clientEmail, $clientPhone, $systemType, $estimateJson, $subtotal, $vat, $total, $status, $notes]);
    $quoteId = (int)$pdo->lastInsertId();

    $istmt = $pdo->prepare("INSERT INTO quote_items (quote_id, item, qty, unit_price, total) VALUES (?, ?, ?, ?, ?)");
    foreach ($items as $item) {
        $istmt->execute([$quoteId, $item['item'], $item['qty'], $item['unit_price'], $item['total']]);
    }
    $pdo->commit();
    jsonResponse(['success' => true, 'id' => $quoteId, 'ref' => $ref]);
}

// GET quote items
if (preg_match('#^quotes/(\d+)/items$#', $action, $matches) && $method === 'GET') {
    $stmt = $pdo->prepare("SELECT * FROM quote_items WHERE quote_id = ? ORDER BY id");
    $stmt->execute([(int)$matches[1]]);
    jsonResponse($stmt->fetchAll());
}

// PUT update quote
if (preg_match('#^quotes/(\d+)$#', $action, $matches) && $method === 'PUT') {
    $id = (int)$matches[1];
    $quote = $pdo->prepare("SELECT * FROM quotes WHERE id = ?");
    $quote->execute([$id]);
    $existing = $quote->fetch();
    if (!$existing) errorResponse('Quote not found', 404);

    $client = is_array($input['client'] ?? null) ? $input['client'] : [];
    $clientName = trim((string)($input['client_name'] ?? $client['name'] ?? $existing['client_name']));
    $clientEmail = trim((string)($input['client_email'] ?? $client['email'] ?? $existing['client_email']));
    $clientPhone = trim((string)($input['client_phone'] ?? $client['phone'] ?? $existing['client_phone']));
    $systemType = $input['system_type'] ?? $input['systemType'] ?? $existing['system_type'];
    $status = $input['status'] ?? $existing['status'];
    $notes = $input['notes'] ?? $existing['notes'];
    if (!in_array($status, ['Draft', 'Sent', 'Accepted', 'Rejected', 'Invoiced'], true)) $status = $existing['status'];

    $pdo->beginTransaction();
    if (isset($input['items'])) {
        [$items, $subtotal] = docItems($input['items']);
        [$subtotal, $vat, $total] = docTotals($subtotal);
        $pdo->prepare("DELETE FROM quote_items WHERE quote_id = ?")->execute([$id]);
        $istmt = $pdo->prepare("INSERT INTO quote_items (quote_id, item, qty, unit_price, total) VALUES (?, ?, ?, ?, ?)");
        foreach ($items as $item) $istmt->execute([$id, $item['item'], $item['qty'], $item['unit_price'], $item['total']]);
    } else {
        $subtotal = (float)$existing['subtotal'];
        $vat = (float)$existing['vat'];
        $total = (float)$existing['total'];
    }

    $stmt = $pdo->prepare("UPDATE quotes SET client_name=?, client_email=?, client_phone=?, system_type=?, subtotal=?, vat=?, total=?, status=?, notes=? WHERE id=?");
    $stmt->execute([$clientName, $clientEmail, $clientPhone, $systemType, $subtotal, $vat, $total, $status, $notes, $id]);
    $pdo->commit();
    jsonResponse(['success' => true]);
}

// DELETE quote
if (preg_match('#^quotes/(\d+)$#', $action, $matches) && $method === 'DELETE') {
    $stmt = $pdo->prepare("DELETE FROM quotes WHERE id = ?");
    $stmt->execute([(int)$matches[1]]);
    jsonResponse(['success' => true]);
}

// Convert quote to invoice
if (preg_match('#^quotes/(\d+)/invoice$#', $action, $matches) && $method === 'POST') {
    $quoteId = (int)$matches[1];
    $stmt = $pdo->prepare("SELECT * FROM quotes WHERE id = ?");
    $stmt->execute([$quoteId]);
    $quote = $stmt->fetch();
    if (!$quote) errorResponse('Quote not found', 404);

    $itemsStmt = $pdo->prepare("SELECT * FROM quote_items WHERE quote_id = ?");
    $itemsStmt->execute([$quoteId]);
    $items = $itemsStmt->fetchAll();
    [$subtotal, $vat, $total] = docTotals((float)$quote['subtotal']);
    $ref = nextRef($pdo, 'invoices', 'INV');
    $dueDate = $input['due_date'] ?? null;

    $pdo->beginTransaction();
    $istmt = $pdo->prepare("INSERT INTO invoices (ref, quote_id, client_name, client_email, client_phone, subtotal, vat, total, status, due_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Unpaid', ?, ?)");
    $istmt->execute([$ref, $quoteId, $quote['client_name'], $quote['client_email'], $quote['client_phone'], $subtotal, $vat, $total, $dueDate, $quote['notes']]);
    $invoiceId = (int)$pdo->lastInsertId();
    $iitems = $pdo->prepare("INSERT INTO invoice_items (invoice_id, item, qty, unit_price, total) VALUES (?, ?, ?, ?, ?)");
    foreach ($items as $item) $iitems->execute([$invoiceId, $item['item'], $item['qty'], $item['unit_price'], $item['total']]);
    $pdo->prepare("UPDATE quotes SET status = 'Invoiced' WHERE id = ?")->execute([$quoteId]);
    $pdo->commit();
    jsonResponse(['success' => true, 'id' => $invoiceId, 'ref' => $ref]);
}

// GET invoices
if ($action === 'invoices' && $method === 'GET') {
    $invoices = $pdo->query("SELECT * FROM invoices ORDER BY created_at DESC")->fetchAll();
    $itemsStmt = $pdo->query("SELECT * FROM invoice_items ORDER BY id");
    $itemsByInvoice = [];
    foreach ($itemsStmt->fetchAll() as $item) {
        $itemsByInvoice[$item['invoice_id']][] = [
            'id' => $item['id'],
            'item' => $item['item'],
            'qty' => $item['qty'],
            'unit_price' => $item['unit_price'],
            'total' => $item['total']
        ];
    }
    $payStmt = $pdo->query("SELECT * FROM payments ORDER BY created_at DESC, id DESC");
    $paymentsByInvoice = [];
    foreach ($payStmt->fetchAll() as $payment) {
        $paymentsByInvoice[$payment['invoice_id']][] = $payment;
    }
    foreach ($invoices as &$inv) {
        $inv['items'] = $itemsByInvoice[$inv['id']] ?? [];
        $inv['payments'] = $paymentsByInvoice[$inv['id']] ?? [];
    }
    jsonResponse($invoices);
}

// POST create invoice
if ($action === 'invoices' && $method === 'POST') {
    $client = is_array($input['client'] ?? null) ? $input['client'] : [];
    $clientName = trim((string)($input['client_name'] ?? $client['name'] ?? ''));
    $clientEmail = trim((string)($input['client_email'] ?? $client['email'] ?? ''));
    $clientPhone = trim((string)($input['client_phone'] ?? $client['phone'] ?? ''));
    $dueDate = $input['due_date'] ?? null;
    $notes = $input['notes'] ?? '';
    if ($clientName === '') errorResponse('Client name required');

    [$items, $subtotal] = docItems($input['items'] ?? []);
    [$subtotal, $vat, $total] = docTotals($subtotal);

    $pdo->beginTransaction();
    $ref = nextRef($pdo, 'invoices', 'INV');
    $stmt = $pdo->prepare("INSERT INTO invoices (ref, client_name, client_email, client_phone, subtotal, vat, total, paid, status, due_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'Unpaid', ?, ?)");
    $stmt->execute([$ref, $clientName, $clientEmail, $clientPhone, $subtotal, $vat, $total, $dueDate, $notes]);
    $invoiceId = (int)$pdo->lastInsertId();
    $istmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, item, qty, unit_price, total) VALUES (?, ?, ?, ?, ?)");
    foreach ($items as $item) $istmt->execute([$invoiceId, $item['item'], $item['qty'], $item['unit_price'], $item['total']]);
    $pdo->commit();
    jsonResponse(['success' => true, 'id' => $invoiceId, 'ref' => $ref]);
}

// PUT update invoice
if (preg_match('#^invoices/(\d+)$#', $action, $matches) && $method === 'PUT') {
    $id = (int)$matches[1];
    $existingStmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
    $existingStmt->execute([$id]);
    $existing = $existingStmt->fetch();
    if (!$existing) errorResponse('Invoice not found', 404);

    $client = is_array($input['client'] ?? null) ? $input['client'] : [];
    $clientName = trim((string)($input['client_name'] ?? $client['name'] ?? $existing['client_name']));
    $clientEmail = trim((string)($input['client_email'] ?? $client['email'] ?? $existing['client_email']));
    $clientPhone = trim((string)($input['client_phone'] ?? $client['phone'] ?? $existing['client_phone']));
    $dueDate = array_key_exists('due_date', $input) ? $input['due_date'] : $existing['due_date'];
    $notes = $input['notes'] ?? $existing['notes'];
    $status = $input['status'] ?? $existing['status'];
    if (!in_array($status, ['Unpaid', 'Part-Paid', 'Paid', 'Cancelled'], true)) $status = $existing['status'];

    $pdo->beginTransaction();
    if (isset($input['items'])) {
        [$items, $subtotal] = docItems($input['items']);
        [$subtotal, $vat, $total] = docTotals($subtotal);
        $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?")->execute([$id]);
        $istmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, item, qty, unit_price, total) VALUES (?, ?, ?, ?, ?)");
        foreach ($items as $item) $istmt->execute([$id, $item['item'], $item['qty'], $item['unit_price'], $item['total']]);
        $paid = min((float)$existing['paid'], $total);
        if ($paid >= $total && $total > 0) $status = 'Paid';
        elseif ($paid > 0) $status = 'Part-Paid';
        else $status = 'Unpaid';
    } else {
        $subtotal = (float)$existing['subtotal'];
        $vat = (float)$existing['vat'];
        $total = (float)$existing['total'];
    }

    $stmt = $pdo->prepare("UPDATE invoices SET client_name=?, client_email=?, client_phone=?, subtotal=?, vat=?, total=?, paid=?, status=?, due_date=?, notes=? WHERE id=?");
    $stmt->execute([$clientName, $clientEmail, $clientPhone, $subtotal, $vat, $total, $paid ?? $existing['paid'], $status, $dueDate, $notes, $id]);
    $pdo->commit();
    jsonResponse(['success' => true]);
}

// DELETE invoice
if (preg_match('#^invoices/(\d+)$#', $action, $matches) && $method === 'DELETE') {
    $stmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
    $stmt->execute([(int)$matches[1]]);
    jsonResponse(['success' => true]);
}

// POST add payment (supports /payment and /payments)
if (preg_match('#^invoices/(\d+)/payments?$#', $action, $matches) && $method === 'POST') {
    $invoiceId = (int)$matches[1];
    $amount = (float)($input['amount'] ?? 0);
    $payMethod = $input['method'] ?? '';
    $note = $input['note'] ?? '';
    if ($amount <= 0) errorResponse('Invalid amount');

    $stmt = $pdo->prepare("SELECT total, paid FROM invoices WHERE id = ?");
    $stmt->execute([$invoiceId]);
    $invoice = $stmt->fetch();
    if (!$invoice) errorResponse('Invoice not found', 404);

    $pdo->beginTransaction();
    $istmt = $pdo->prepare("INSERT INTO payments (invoice_id, amount, method, note) VALUES (?, ?, ?, ?)");
    $istmt->execute([$invoiceId, docMoney($amount), $payMethod, $note]);
    $newPaid = min((float)$invoice['paid'] + $amount, (float)$invoice['total']);
    $status = $newPaid >= (float)$invoice['total'] ? 'Paid' : ($newPaid > 0 ? 'Part-Paid' : 'Unpaid');
    $ustmt = $pdo->prepare("UPDATE invoices SET paid = ?, status = ? WHERE id = ?");
    $ustmt->execute([docMoney($newPaid), $status, $invoiceId]);
    $pdo->commit();
    jsonResponse(['success' => true]);
}

// GET leads
if ($action === 'leads' && $method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM leads ORDER BY created_at DESC");
    jsonResponse($stmt->fetchAll());
}

// POST create lead
if ($action === 'leads' && $method === 'POST') {
    $name = $input['name'] ?? '';
    $phone = $input['phone'] ?? '';
    $email = $input['email'] ?? '';
    $address = $input['address'] ?? '';
    $need = $input['need'] ?? 'general inquiry';
    $source = $input['source'] ?? 'website';
    $subscribed = $input['subscribed'] ?? 1;
    
    $stmt = $pdo->prepare("INSERT INTO leads (name, phone, email, address, need, source, subscribed, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'New')");
    $stmt->execute([$name, $phone, $email, $address, $need, $source, $subscribed ? 1 : 0]);
    
    jsonResponse(['success' => true]);
}

// PUT update lead (status-only or full edit)
if (preg_match('#^leads/(\d+)$#', $action, $matches) && $method === 'PUT') {
    $id = (int)$matches[1];
    $stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
    $stmt->execute([$id]);
    $lead = $stmt->fetch();
    if (!$lead) errorResponse('Lead not found', 404);

    $name = array_key_exists('name', $input) ? trim((string)$input['name']) : $lead['name'];
    $phone = array_key_exists('phone', $input) ? trim((string)$input['phone']) : $lead['phone'];
    $email = array_key_exists('email', $input) ? trim((string)$input['email']) : $lead['email'];
    $address = array_key_exists('address', $input) ? trim((string)$input['address']) : $lead['address'];
    $need = $input['need'] ?? $lead['need'];
    $source = $input['source'] ?? $lead['source'];
    $status = $input['status'] ?? $lead['status'];
    $subscribed = array_key_exists('subscribed', $input) ? (!empty($input['subscribed']) ? 1 : 0) : (int)$lead['subscribed'];

    $stmt = $pdo->prepare("UPDATE leads SET name=?, phone=?, email=?, address=?, need=?, source=?, subscribed=?, status=? WHERE id=?");
    $stmt->execute([$name, $phone, $email, $address, $need, $source, $subscribed, $status, $id]);
    jsonResponse(['success' => true]);
}

// DELETE lead
if (preg_match('#^leads/(\d+)$#', $action, $matches) && $method === 'DELETE') {
    $stmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
    $stmt->execute([(int)$matches[1]]);
    jsonResponse(['success' => true]);
}

// GET messages
if ($action === 'messages' && $method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM messages ORDER BY created_at DESC");
    jsonResponse($stmt->fetchAll());
}

// POST create message
if ($action === 'messages' && $method === 'POST') {
    $name = $input['name'] ?? '';
    $email = $input['email'] ?? '';
    $phone = $input['phone'] ?? '';
    $subject = $input['subject'] ?? '';
    $body = $input['body'] ?? '';
    
    $stmt = $pdo->prepare("INSERT INTO messages (name, email, phone, subject, body, status) VALUES (?, ?, ?, ?, ?, 'New')");
    $stmt->execute([$name, $email, $phone, $subject, $body]);
    
    jsonResponse(['success' => true]);
}

// PUT update message status
if (preg_match('#^messages/(\d+)$#', $action, $matches) && $method === 'PUT') {
    $id = $matches[1];
    $status = $input['status'] ?? 'New';
    
    $stmt = $pdo->prepare("UPDATE messages SET status=? WHERE id=?");
    $stmt->execute([$status, $id]);
    
    jsonResponse(['success' => true]);
}

// GET projects (admin view with all fields)
if ($action === 'projects' && $method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM projects ORDER BY completed_at DESC, created_at DESC");
    $projects = $stmt->fetchAll();
    
    foreach ($projects as &$p) {
        $p['equipment_json'] = json_decode($p['equipment_json'] ?? '[]', true);
    }
    
    jsonResponse($projects);
}

// POST create/update project
if ($action === 'projects' && $method === 'POST') {
    $id = $input['id'] ?? null;
    $data = [
        'title' => $input['title'] ?? '',
        'client' => $input['client'] ?? '',
        'location' => $input['location'] ?? '',
        'category' => $input['category'] ?? 'Commercial',
        'capacity_kw' => $input['capacity_kw'] ?? null,
        'description' => $input['description'] ?? '',
        'status' => $input['status'] ?? 'Completed',
        'featured' => $input['featured'] ?? 0,
        'completed_at' => $input['completed_at'] ?? null,
        'town' => $input['town'] ?? '',
        'site_name' => $input['site_name'] ?? '',
        'existing_setup' => $input['existing_setup'] ?? '',
        'client_need' => $input['client_need'] ?? '',
        'equipment_json' => json_encode($input['equipment'] ?? []),
        'price' => $input['price'] ?? 0,
        'install_date' => $input['install_date'] ?? null,
        'image' => $input['image'] ?? ''
    ];
    
    if ($id) {
        $sql = "UPDATE projects SET title=?, client=?, location=?, category=?, capacity_kw=?, description=?, status=?, featured=?, completed_at=?, town=?, site_name=?, existing_setup=?, client_need=?, equipment_json=?, price=?, install_date=?, image=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([...array_values($data), $id]);
    } else {
        $sql = "INSERT INTO projects (title, client, location, category, capacity_kw, description, status, featured, completed_at, town, site_name, existing_setup, client_need, equipment_json, price, install_date, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($data));
    }
    
    jsonResponse(['success' => true]);
}

// PUT update project
if (preg_match('#^projects/(\d+)$#', $action, $matches) && $method === 'PUT') {
    $id = (int)$matches[1];
    $input['id'] = $id;
    // Reuse the create/update handler below by falling through is not possible here,
    // so perform the same update directly.
    $data = [
        'title' => $input['title'] ?? '',
        'client' => $input['client'] ?? '',
        'location' => $input['location'] ?? '',
        'category' => $input['category'] ?? 'Commercial',
        'capacity_kw' => $input['capacity_kw'] ?? null,
        'description' => $input['description'] ?? '',
        'status' => $input['status'] ?? 'Completed',
        'featured' => !empty($input['featured']) ? 1 : 0,
        'completed_at' => $input['completed_at'] ?? null,
        'town' => $input['town'] ?? '',
        'site_name' => $input['site_name'] ?? '',
        'existing_setup' => $input['existing_setup'] ?? '',
        'client_need' => $input['client_need'] ?? '',
        'equipment_json' => json_encode($input['equipment'] ?? []),
        'price' => $input['price'] ?? 0,
        'install_date' => $input['install_date'] ?? null,
        'image' => $input['image'] ?? ''
    ];
    $stmt = $pdo->prepare("UPDATE projects SET title=?, client=?, location=?, category=?, capacity_kw=?, description=?, status=?, featured=?, completed_at=?, town=?, site_name=?, existing_setup=?, client_need=?, equipment_json=?, price=?, install_date=?, image=? WHERE id=?");
    $stmt->execute([...array_values($data), $id]);
    jsonResponse(['success' => true]);
}

// DELETE project
if (preg_match('#^projects/(\d+)$#', $action, $matches) && $method === 'DELETE') {
    $id = $matches[1];
    $stmt = $pdo->prepare("DELETE FROM projects WHERE id=?");
    $stmt->execute([$id]);
    jsonResponse(['success' => true]);
}

// GET appliances (admin view)
if ($action === 'appliances' && $method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM appliances ORDER BY category, name");
    jsonResponse($stmt->fetchAll());
}

// POST create/update appliance
if ($action === 'appliances' && $method === 'POST') {
    $id = $input['id'] ?? null;
    $name = $input['name'] ?? '';
    $watts = $input['watts'] ?? 0;
    $surge = $input['surge'] ?? 1;
    $category = $input['category'] ?? 'General';
    $defaultHours = $input['default_hours'] ?? 1;
    
    if ($id) {
        $stmt = $pdo->prepare("UPDATE appliances SET name=?, watts=?, surge=?, category=?, default_hours=? WHERE id=?");
        $stmt->execute([$name, $watts, $surge, $category, $defaultHours, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO appliances (name, watts, surge, category, default_hours) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $watts, $surge, $category, $defaultHours]);
    }
    
    jsonResponse(['success' => true]);
}

// PUT update appliance
if (preg_match('#^appliances/(\d+)$#', $action, $matches) && $method === 'PUT') {
    $stmt = $pdo->prepare("UPDATE appliances SET name=?, watts=?, surge=?, category=?, default_hours=? WHERE id=?");
    $stmt->execute([
        $input['name'] ?? '',
        $input['watts'] ?? 0,
        $input['surge'] ?? 1,
        $input['category'] ?? 'General',
        $input['default_hours'] ?? 1,
        (int)$matches[1]
    ]);
    jsonResponse(['success' => true]);
}

// DELETE appliance
if (preg_match('#^appliances/(\d+)$#', $action, $matches) && $method === 'DELETE') {
    $id = $matches[1];
    $stmt = $pdo->prepare("DELETE FROM appliances WHERE id=?");
    $stmt->execute([$id]);
    jsonResponse(['success' => true]);
}

// GET products (admin view with inactive)
if ($action === 'products' && $method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY category, brand");
    $products = $stmt->fetchAll();
    
    foreach ($products as &$p) {
        $p['tech_specs_json'] = json_decode($p['tech_specs_json'] ?? '[]', true);
    }
    
    jsonResponse($products);
}

// POST create/update product
if ($action === 'products' && $method === 'POST') {
    $id = $input['id'] ?? null;
    $data = [
        'category' => $input['category'] ?? 'other',
        'brand' => $input['brand'] ?? '',
        'model' => $input['model'] ?? '',
        'spec' => $input['spec'] ?? '',
        'capacity_w' => $input['capacity_w'] ?? 0,
        'capacity_kwh' => $input['capacity_kwh'] ?? 0,
        'price' => $input['price'] ?? 0,
        'preferred' => $input['preferred'] ?? 0,
        'active' => $input['active'] ?? 1,
        'warranty_years' => $input['warranty_years'] ?? 0,
        'efficiency' => $input['efficiency'] ?? 0,
        'dimensions' => $input['dimensions'] ?? '',
        'weight_kg' => $input['weight_kg'] ?? 0,
        'tech_specs_json' => is_string($input['tech_specs_json'] ?? null) ? $input['tech_specs_json'] : json_encode($input['tech_specs'] ?? []),
        'supplier_ref' => $input['supplier_ref'] ?? '',
        'price_updated_at' => $input['price_updated_at'] ?? null
    ];
    
    if ($id) {
        $sql = "UPDATE products SET category=?, brand=?, model=?, spec=?, capacity_w=?, capacity_kwh=?, price=?, preferred=?, active=?, warranty_years=?, efficiency=?, dimensions=?, weight_kg=?, tech_specs_json=?, supplier_ref=?, price_updated_at=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([...array_values($data), $id]);
    } else {
        $sql = "INSERT INTO products (category, brand, model, spec, capacity_w, capacity_kwh, price, preferred, active, warranty_years, efficiency, dimensions, weight_kg, tech_specs_json, supplier_ref, price_updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($data));
    }
    
    jsonResponse(['success' => true]);
}

// PUT update product
if (preg_match('#^products/(\d+)$#', $action, $matches) && $method === 'PUT') {
    $id = (int)$matches[1];
    $data = [
        'category' => $input['category'] ?? 'other',
        'brand' => $input['brand'] ?? '',
        'model' => $input['model'] ?? '',
        'spec' => $input['spec'] ?? '',
        'capacity_w' => $input['capacity_w'] ?? 0,
        'capacity_kwh' => $input['capacity_kwh'] ?? 0,
        'price' => $input['price'] ?? 0,
        'preferred' => !empty($input['preferred']) ? 1 : 0,
        'active' => !empty($input['active']) ? 1 : 0,
        'warranty_years' => $input['warranty_years'] ?? 0,
        'efficiency' => $input['efficiency'] ?? 0,
        'dimensions' => $input['dimensions'] ?? '',
        'weight_kg' => $input['weight_kg'] ?? 0,
        'tech_specs_json' => is_string($input['tech_specs_json'] ?? null) ? $input['tech_specs_json'] : json_encode($input['tech_specs'] ?? []),
        'supplier_ref' => $input['supplier_ref'] ?? '',
        'price_updated_at' => $input['price_updated_at'] ?? null
    ];
    $sql = "UPDATE products SET category=?, brand=?, model=?, spec=?, capacity_w=?, capacity_kwh=?, price=?, preferred=?, active=?, warranty_years=?, efficiency=?, dimensions=?, weight_kg=?, tech_specs_json=?, supplier_ref=?, price_updated_at=? WHERE id=?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([...array_values($data), $id]);
    jsonResponse(['success' => true]);
}

// DELETE product
if (preg_match('#^products/(\d+)$#', $action, $matches) && $method === 'DELETE') {
    $id = $matches[1];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
    $stmt->execute([$id]);
    jsonResponse(['success' => true]);
}

// GET settings (admin view as key/value object)
if ($action === 'settings' && $method === 'GET') {
    $stmt = $pdo->query("SELECT `key`, value FROM settings ORDER BY `key`");
    $settings = getDefaultSettings();
    foreach ($stmt->fetchAll() as $row) {
        $settings[$row['key']] = $row['value'];
    }
    jsonResponse($settings);
}

// PUT update settings (single key/value or bulk object)
if ($action === 'settings' && $method === 'PUT') {
    $updates = [];
    if (isset($input['key'])) {
        $updates[$input['key']] = $input['value'] ?? '';
    } else {
        foreach ($input as $key => $value) {
            if (is_string($key) && $key !== '') $updates[$key] = is_scalar($value) ? (string)$value : json_encode($value);
        }
    }
    $stmt = $pdo->prepare("INSERT INTO settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
    foreach ($updates as $key => $value) {
        $stmt->execute([$key, $value]);
    }
    jsonResponse(['success' => true, 'updated' => count($updates)]);
}

// GET dashboard stats
if ($action === 'dashboard' && $method === 'GET') {
    $stats = [
        'users' => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'projects' => (int)$pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn(),
        'quotes' => (int)$pdo->query("SELECT COUNT(*) FROM quotes")->fetchColumn(),
        'quotesSent' => (int)$pdo->query("SELECT COUNT(*) FROM quotes WHERE status IN ('Sent','Accepted')")->fetchColumn(),
        'invoices' => (int)$pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn(),
        'outstanding' => (float)$pdo->query("SELECT COALESCE(SUM(total - paid),0) FROM invoices WHERE status IN ('Unpaid','Part-Paid')")->fetchColumn(),
        'revenue' => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM invoices WHERE status='Paid'")->fetchColumn(),
        'audits' => (int)$pdo->query("SELECT COUNT(*) FROM audit_requests")->fetchColumn(),
        'leads' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE status='New'")->fetchColumn(),
        'messages' => (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE status='New'")->fetchColumn(),
        'recentQuotes' => $pdo->query("SELECT ref, client_name, total, status FROM quotes ORDER BY created_at DESC LIMIT 6")->fetchAll(),
        'recentAudits' => $pdo->query("SELECT name, phone, daily_kwh, status FROM audit_requests ORDER BY created_at DESC LIMIT 6")->fetchAll()
    ];
    jsonResponse($stats);
}

// ---------- audit requests ----------
if ($action === 'audits' && $method === 'GET') {
    $rows = $pdo->query("SELECT * FROM audit_requests ORDER BY created_at DESC")->fetchAll();
    foreach ($rows as &$row) {
        $row['appliances'] = json_decode($row['appliances_json'] ?? '[]', true) ?: [];
        $row['estimate'] = json_decode($row['estimate_json'] ?? 'null', true);
        unset($row['appliances_json'], $row['estimate_json']);
    }
    jsonResponse($rows);
}
if ($action === 'audits' && $method === 'POST') {
    $contact = is_array($input['contact'] ?? null) ? $input['contact'] : [];
    $dailyKwh = 0;
    foreach ((array)($input['appliances'] ?? []) as $a) {
        $dailyKwh += ((float)($a['watts'] ?? 0) * max(1, (int)($a['qty'] ?? 1)) * (float)($a['hours'] ?? 0)) / 1000;
    }
    $stmt = $pdo->prepare("INSERT INTO audit_requests (name, email, phone, property_type, appliances_json, daily_kwh, estimate_json, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'New')");
    $stmt->execute([
        $contact['name'] ?? '',
        $contact['email'] ?? '',
        $contact['phone'] ?? '',
        $input['options']['propertyType'] ?? '',
        json_encode($input['appliances'] ?? []),
        round($dailyKwh, 2),
        isset($input['estimate']) ? json_encode($input['estimate']) : null
    ]);
    jsonResponse(['success' => true, 'id' => $pdo->lastInsertId()]);
}
if (preg_match('#^audits/(\d+)$#', $action, $matches) && $method === 'PUT') {
    $status = $input['status'] ?? 'New';
    $stmt = $pdo->prepare("UPDATE audit_requests SET status = ? WHERE id = ?");
    $stmt->execute([$status, (int)$matches[1]]);
    jsonResponse(['success' => true]);
}

// ---------- visitor analytics ----------
if ($action === 'analytics' && $method === 'GET') {
    $totalViews = (int)$pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn();
    $uniqueVisitors = (int)$pdo->query("SELECT COUNT(DISTINCT session) FROM visitors WHERE session IS NOT NULL AND session != ''")->fetchColumn();
    $todayViews = (int)$pdo->query("SELECT COUNT(*) FROM visitors WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $byDay = $pdo->query("SELECT DATE(created_at) AS d, COUNT(*) AS views, COUNT(DISTINCT session) AS uniques FROM visitors WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(created_at) ORDER BY d")->fetchAll();
    $topPages = $pdo->query("SELECT path, COUNT(*) AS c FROM visitors GROUP BY path ORDER BY c DESC LIMIT 8")->fetchAll();
    $topReferrers = $pdo->query("SELECT referrer, COUNT(*) AS c FROM visitors WHERE referrer IS NOT NULL AND referrer != '' GROUP BY referrer ORDER BY c DESC LIMIT 8")->fetchAll();
    $recent = $pdo->query("SELECT path, ip, created_at FROM visitors ORDER BY created_at DESC LIMIT 12")->fetchAll();
    jsonResponse(compact('totalViews', 'uniqueVisitors', 'todayViews', 'byDay', 'topPages', 'topReferrers', 'recent'));
}

// ---------- newsletter ----------
if ($action === 'newsletters' && $method === 'GET') {
    jsonResponse($pdo->query("SELECT * FROM newsletters ORDER BY created_at DESC")->fetchAll());
}
if ($action === 'newsletters/audience' && $method === 'GET') {
    $audience = $pdo->query("SELECT email, name FROM leads WHERE subscribed = 1 AND email IS NOT NULL AND email != '' ORDER BY email")->fetchAll();
    jsonResponse($audience);
}
if ($action === 'newsletters' && $method === 'POST') {
    $subject = trim((string)($input['subject'] ?? ''));
    $body = (string)($input['body'] ?? '');
    $audienceType = $input['audience'] ?? 'subscribed';
    if ($subject === '' || $body === '') errorResponse('Subject and body required');
    $sql = $audienceType === 'all'
        ? "SELECT email, name FROM leads WHERE email IS NOT NULL AND email != ''"
        : "SELECT email, name FROM leads WHERE subscribed = 1 AND email IS NOT NULL AND email != ''";
    $recipients = $pdo->query($sql)->fetchAll();
    $stmt = $pdo->prepare("INSERT INTO newsletters (subject, body, audience, sent_count, recipients_json) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$subject, $body, $audienceType, count($recipients), json_encode($recipients)]);
    jsonResponse(['success' => true, 'sent_count' => count($recipients)]);
}

// ---------- SMS ----------
if ($action === 'sms' && $method === 'GET') {
    jsonResponse($pdo->query("SELECT * FROM sms_log ORDER BY created_at DESC LIMIT 200")->fetchAll());
}
if ($action === 'sms' && $method === 'POST') {
    $phone = trim((string)($input['phone'] ?? ''));
    $message = trim((string)($input['message'] ?? ''));
    if ($phone === '' || $message === '') errorResponse('Phone and message required');
    $status = 'queued';
    $gatewayUrl = '';
    $gatewayKey = '';
    $sStmt = $pdo->query("SELECT `key`, value FROM settings WHERE `key` IN ('sms_gateway_url','sms_gateway_key')");
    foreach ($sStmt->fetchAll() as $s) {
        if ($s['key'] === 'sms_gateway_url') $gatewayUrl = $s['value'];
        if ($s['key'] === 'sms_gateway_key') $gatewayKey = $s['value'];
    }
    if ($gatewayUrl !== '') {
        $payload = json_encode(['phone' => $phone, 'message' => $message, 'key' => $gatewayKey]);
        $ch = curl_init($gatewayUrl);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => $payload, CURLOPT_TIMEOUT => 10]);
        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $status = ($code >= 200 && $code < 300) ? 'sent' : 'failed';
    }
    $stmt = $pdo->prepare("INSERT INTO sms_log (phone, message, status) VALUES (?, ?, ?)");
    $stmt->execute([$phone, $message, $status]);
    jsonResponse(['success' => true, 'status' => $status]);
}

// ---------- net metering ----------
if ($action === 'netmetering' && $method === 'GET') {
    $rows = $pdo->query("SELECT * FROM net_metering ORDER BY period DESC, created_at DESC")->fetchAll();
    $totals = ['imported' => 0, 'exported' => 0, 'netValue' => 0];
    foreach ($rows as $r) {
        $totals['imported'] += (float)$r['imported_kwh'];
        $totals['exported'] += (float)$r['exported_kwh'];
        $totals['netValue'] += ((float)$r['exported_kwh'] * (float)$r['rate_export']) - ((float)$r['imported_kwh'] * (float)$r['rate_import']);
    }
    jsonResponse(['rows' => $rows, 'totals' => $totals]);
}
if ($action === 'netmetering' && $method === 'POST') {
    $stmt = $pdo->prepare("INSERT INTO net_metering (site_name, client, period, imported_kwh, exported_kwh, rate_import, rate_export, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$input['site_name'] ?? '', $input['client'] ?? '', $input['period'] ?? null, $input['imported_kwh'] ?? 0, $input['exported_kwh'] ?? 0, $input['rate_import'] ?? 0.12, $input['rate_export'] ?? 0.09, $input['notes'] ?? '']);
    jsonResponse(['success' => true, 'id' => $pdo->lastInsertId()]);
}
if (preg_match('#^netmetering/(\d+)$#', $action, $matches) && in_array($method, ['PUT', 'POST'], true)) {
    $stmt = $pdo->prepare("UPDATE net_metering SET site_name=?, client=?, period=?, imported_kwh=?, exported_kwh=?, rate_import=?, rate_export=?, notes=? WHERE id=?");
    $stmt->execute([$input['site_name'] ?? '', $input['client'] ?? '', $input['period'] ?? null, $input['imported_kwh'] ?? 0, $input['exported_kwh'] ?? 0, $input['rate_import'] ?? 0.12, $input['rate_export'] ?? 0.09, $input['notes'] ?? '', (int)$matches[1]]);
    jsonResponse(['success' => true]);
}
if (preg_match('#^netmetering/(\d+)$#', $action, $matches) && $method === 'DELETE') {
    $pdo->prepare("DELETE FROM net_metering WHERE id = ?")->execute([(int)$matches[1]]);
    jsonResponse(['success' => true]);
}

// ---------- job assessments ----------
if ($action === 'assessments' && $method === 'GET') {
    jsonResponse($pdo->query("SELECT * FROM assessments ORDER BY created_at DESC")->fetchAll());
}
if ($action === 'assessments' && $method === 'POST') {
    $stmt = $pdo->prepare("INSERT INTO assessments (client, phone, address, roof_type, roof_area, shading, phase, existing_system, access_notes, findings, recommendation, assessor, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$input['client'] ?? '', $input['phone'] ?? '', $input['address'] ?? '', $input['roof_type'] ?? '', $input['roof_area'] ?? '', $input['shading'] ?? '', $input['phase'] ?? 'single', $input['existing_system'] ?? '', $input['access_notes'] ?? '', $input['findings'] ?? '', $input['recommendation'] ?? '', $input['assessor'] ?? '', $input['status'] ?? 'Draft']);
    jsonResponse(['success' => true, 'id' => $pdo->lastInsertId()]);
}
if (preg_match('#^assessments/(\d+)$#', $action, $matches) && in_array($method, ['PUT', 'POST'], true)) {
    $stmt = $pdo->prepare("UPDATE assessments SET client=?, phone=?, address=?, roof_type=?, roof_area=?, shading=?, phase=?, existing_system=?, access_notes=?, findings=?, recommendation=?, assessor=?, status=? WHERE id=?");
    $stmt->execute([$input['client'] ?? '', $input['phone'] ?? '', $input['address'] ?? '', $input['roof_type'] ?? '', $input['roof_area'] ?? '', $input['shading'] ?? '', $input['phase'] ?? 'single', $input['existing_system'] ?? '', $input['access_notes'] ?? '', $input['findings'] ?? '', $input['recommendation'] ?? '', $input['assessor'] ?? '', $input['status'] ?? 'Draft', (int)$matches[1]]);
    jsonResponse(['success' => true]);
}
if (preg_match('#^assessments/(\d+)$#', $action, $matches) && $method === 'DELETE') {
    $pdo->prepare("DELETE FROM assessments WHERE id = ?")->execute([(int)$matches[1]]);
    jsonResponse(['success' => true]);
}

// ---------- financial records ----------
if ($action === 'finance' && $method === 'GET') {
    $totals = [
        'quoted' => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM quotes")->fetchColumn(),
        'invoiced' => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM invoices")->fetchColumn(),
        'collected' => (float)$pdo->query("SELECT COALESCE(SUM(paid),0) FROM invoices")->fetchColumn(),
        'outstanding' => (float)$pdo->query("SELECT COALESCE(SUM(total-paid),0) FROM invoices WHERE status IN ('Unpaid','Part-Paid')")->fetchColumn(),
        'jobValue' => (float)$pdo->query("SELECT COALESCE(SUM(price),0) FROM projects")->fetchColumn()
    ];
    $paymentsByMonth = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS m, SUM(amount) AS total, COUNT(*) AS c FROM payments GROUP BY m ORDER BY m DESC LIMIT 12")->fetchAll();
    $jobValueByMonth = $pdo->query("SELECT DATE_FORMAT(COALESCE(install_date, completed_at, created_at),'%Y-%m') AS m, SUM(price) AS total, COUNT(*) AS jobs FROM projects WHERE price > 0 GROUP BY m ORDER BY m DESC LIMIT 12")->fetchAll();
    $quotesByStatus = $pdo->query("SELECT status, COUNT(*) AS c, COALESCE(SUM(total),0) AS total FROM quotes GROUP BY status ORDER BY status")->fetchAll();
    $invoicesByStatus = $pdo->query("SELECT status, COUNT(*) AS c, COALESCE(SUM(total),0) AS total FROM invoices GROUP BY status ORDER BY status")->fetchAll();
    $recentPayments = $pdo->query("SELECT p.*, i.ref AS inv_ref FROM payments p JOIN invoices i ON i.id = p.invoice_id ORDER BY p.created_at DESC LIMIT 20")->fetchAll();
    $jobs = $pdo->query("SELECT id, title, site_name, town, client, price, install_date, completed_at, status FROM projects ORDER BY COALESCE(install_date, completed_at, created_at) DESC")->fetchAll();
    jsonResponse(compact('totals', 'paymentsByMonth', 'jobValueByMonth', 'quotesByStatus', 'invoicesByStatus', 'recentPayments', 'jobs'));
}

// ---------- future energy ----------
if (in_array($action, ['future'], true) && $user['role'] !== 'admin') {
    errorResponse('Forbidden', 403);
}
if ($action === 'future' && $method === 'GET') {
    $stmt = $pdo->query("SELECT value FROM settings WHERE `key` = 'future_features'");
    $enabled = (bool)$stmt->fetchColumn();
    jsonResponse([
        'enabled' => $enabled,
        'pillars' => [
            ['key' => 'energy_sharing', 'title' => 'Energy Sharing', 'desc' => 'Peer-to-peer and community energy sharing between Solabliss systems.'],
            ['key' => 'community_banks', 'title' => 'Community Energy Banks', 'desc' => 'Shared battery banks serving clusters of homes and small businesses.'],
            ['key' => 'microgrids', 'title' => 'Micro-grids', 'desc' => 'Isolated and grid-interactive micro-grid design and operation.'],
            ['key' => 'energy_exports', 'title' => 'Energy Exports', 'desc' => 'Aggregated export optimisation and market participation.'],
            ['key' => 'efficiency', 'title' => 'Efficiency Services', 'desc' => 'Deep energy audits, load optimisation and efficiency retrofits.']
        ]
    ]);
}
if ($action === 'future' && $method === 'PUT') {
    $enabled = !empty($input['enabled']) ? '1' : '0';
    $stmt = $pdo->prepare("INSERT INTO settings (`key`, value) VALUES ('future_features', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
    $stmt->execute([$enabled]);
    jsonResponse(['success' => true]);
}

// ---------- uploads ----------
if ($action === 'upload' && $method === 'POST') {
    $data = (string)($input['data'] ?? '');
    if (!preg_match('#^data:image/(png|jpe?g|webp);base64,(.+)$#', $data, $m)) {
        errorResponse('Invalid image data');
    }
    $binary = base64_decode($m[2], true);
    if ($binary === false) errorResponse('Invalid image data');
    $dir = __DIR__ . '/../img/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $filename = 'upload-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . ($m[1] === 'jpeg' ? 'jpg' : $m[1]);
    file_put_contents($dir . '/' . $filename, $binary);
    jsonResponse(['success' => true, 'path' => 'img/uploads/' . $filename]);
}

errorResponse('Invalid action');
