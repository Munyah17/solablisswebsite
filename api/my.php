<?php
require_once '../config.php';

header('Content-Type: application/json');

$user = requireAuth(['client', 'staff', 'admin']);
$pdo = getDB();
$action = $_GET['action'] ?? '';

function portalRows($pdo, $sql, $params) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

if ($action === 'quotes' && getMethod() === 'GET') {
    $rows = portalRows($pdo, "
        SELECT q.*, qi.item, qi.qty, qi.unit_price, qi.total AS item_total
        FROM quotes q
        LEFT JOIN quote_items qi ON qi.quote_id = q.id
        WHERE q.client_id = ? OR LOWER(q.client_email) = LOWER(?) OR q.client_phone = ?
        ORDER BY q.created_at DESC, qi.id
    ", [$user['id'], $user['email'], $user['phone'] ?? '']);

    $quotes = [];
    foreach ($rows as $row) {
        $id = $row['id'];
        if (!isset($quotes[$id])) {
            $quotes[$id] = [
                'id' => $row['id'],
                'ref' => $row['ref'],
                'client_name' => $row['client_name'],
                'client_email' => $row['client_email'],
                'client_phone' => $row['client_phone'],
                'system_type' => $row['system_type'],
                'subtotal' => $row['subtotal'],
                'vat' => $row['vat'],
                'total' => $row['total'],
                'status' => $row['status'],
                'notes' => $row['notes'],
                'created_at' => $row['created_at'],
                'items' => []
            ];
        }
        if (!empty($row['item'])) {
            $quotes[$id]['items'][] = [
                'item' => $row['item'],
                'qty' => $row['qty'],
                'unit_price' => $row['unit_price'],
                'total' => $row['item_total']
            ];
        }
    }
    jsonResponse(array_values($quotes));
}

if ($action === 'invoices' && getMethod() === 'GET') {
    $rows = portalRows($pdo, "
        SELECT i.*, ii.item, ii.qty, ii.unit_price, ii.total AS item_total
        FROM invoices i
        LEFT JOIN invoice_items ii ON ii.invoice_id = i.id
        WHERE LOWER(i.client_email) = LOWER(?) OR (i.client_phone IS NOT NULL AND i.client_phone != '' AND i.client_phone = ?)
        ORDER BY i.created_at DESC, ii.id
    ", [$user['email'], $user['phone'] ?? '']);

    $invoices = [];
    foreach ($rows as $row) {
        $id = $row['id'];
        if (!isset($invoices[$id])) {
            $invoices[$id] = [
                'id' => $row['id'],
                'ref' => $row['ref'],
                'client_name' => $row['client_name'],
                'client_email' => $row['client_email'],
                'client_phone' => $row['client_phone'],
                'subtotal' => $row['subtotal'],
                'vat' => $row['vat'],
                'total' => $row['total'],
                'paid' => $row['paid'],
                'status' => $row['status'],
                'due_date' => $row['due_date'],
                'notes' => $row['notes'],
                'created_at' => $row['created_at'],
                'items' => []
            ];
        }
        if (!empty($row['item'])) {
            $invoices[$id]['items'][] = [
                'item' => $row['item'],
                'qty' => $row['qty'],
                'unit_price' => $row['unit_price'],
                'total' => $row['item_total']
            ];
        }
    }
    jsonResponse(array_values($invoices));
}

errorResponse('Invalid action', 404);
