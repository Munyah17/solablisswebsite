<?php
// Solabliss - Database Configuration for cPanel/MySQL
// Update these values with your actual database credentials

define('DB_HOST', 'localhost');
define('DB_NAME', 'solabliss_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Secret key for JWT tokens — reads from environment variable or generates a random one stored in a protected file.
// NEVER commit a real JWT_SECRET to the repository.
if (!defined('JWT_SECRET')) {
    $envSecret = getenv('JWT_SECRET');
    if ($envSecret) {
        define('JWT_SECRET', $envSecret);
    } else {
        // Fallback: generate and persist a random secret in img/uploads (protected by .htaccess)
        $secretFile = __DIR__ . '/img/uploads/.jwt_secret';
        if (!is_dir(dirname($secretFile))) mkdir(dirname($secretFile), 0755, true);
        if (file_exists($secretFile)) {
            $stored = trim(file_get_contents($secretFile));
            define('JWT_SECRET', $stored ?: bin2hex(random_bytes(32)));
        } else {
            $generated = bin2hex(random_bytes(32));
            file_put_contents($secretFile, $generated);
            define('JWT_SECRET', $generated);
        }
    }
}

// Site configuration
define('SITE_URL', 'https://solablisszimbabwe.co.zw');
define('UPLOAD_DIR', __DIR__ . '/img/uploads');

// Create database connection
function getDB() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Solabliss DB connection failed: ' . $e->getMessage());
            errorResponse('Database connection failed. Please check server configuration.', 500);
        }
    }
    
    return $pdo;
}

// JSON response helper
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Error response helper
function errorResponse($message, $statusCode = 400) {
    jsonResponse(['error' => $message], $statusCode);
}

// Get request method
function getMethod() {
    return $_SERVER['REQUEST_METHOD'];
}

// Get JSON input
function getJsonInput() {
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?? [];
}

function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode($data) {
    $data = strtr($data, '-_', '+/');
    $pad = strlen($data) % 4;
    if ($pad) $data .= str_repeat('=', 4 - $pad);
    return base64_decode($data, true);
}

function createAuthToken($user) {
    $payload = [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'exp' => time() + (7 * 24 * 60 * 60)
    ];
    $encoded = base64UrlEncode(json_encode($payload));
    $signature = base64UrlEncode(hash_hmac('sha256', $encoded, JWT_SECRET, true));
    return $encoded . '.' . $signature;
}

function getBearerToken() {
    $headers = [];
    foreach ($_SERVER as $key => $value) {
        if (strpos($key, 'HTTP_') === 0) {
            $headers[str_replace('_', '-', substr($key, 5))] = $value;
        }
    }
    $auth = $headers['AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(.+)/i', $auth, $m)) {
        return trim($m[1]);
    }
    return '';
}

function verifyAuthToken($token) {
    $parts = explode('.', $token);
    if (count($parts) !== 2) return null;
    [$encoded, $signature] = $parts;
    $expected = base64UrlEncode(hash_hmac('sha256', $encoded, JWT_SECRET, true));
    if (!hash_equals($expected, $signature)) return null;
    $payload = json_decode(base64UrlDecode($encoded), true);
    if (!$payload || empty($payload['id']) || empty($payload['exp']) || $payload['exp'] < time()) return null;
    return $payload;
}

// Get authenticated user from bearer token or session
function getAuthUser() {
    $token = getBearerToken();
    if ($token) {
        $payload = verifyAuthToken($token);
        if (!$payload) return null;
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT id, name, email, phone, role FROM users WHERE id = ?");
        $stmt->execute([$payload['id']]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, name, email, phone, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function requireAuth($roles = null) {
    $user = getAuthUser();
    if (!$user) {
        errorResponse('Unauthorized', 401);
    }
    if ($roles && !in_array($user['role'], (array)$roles, true)) {
        errorResponse('Forbidden', 403);
    }
    return $user;
}

function getDefaultSettings() {
    return [
        'company_name' => 'Solabliss',
        'legal_name' => 'Solabliss Zimbabwe Pvt Ltd',
        'tagline' => 'Engineered Renewable Energy Solutions',
        'email' => 'sales@solablisszimbabwe.co.zw',
        'phone' => '+263 788 684 425',
        'phone_alt' => '+263779200260',
        'whatsapp' => '263788684425',
        'address' => '24 Midlothian Avenue, Eastlea, Harare',
        'tax_reg' => '2001833427 : 24919A0212025',
        'currency' => 'USD',
        'vat_rate' => '15.5',
        'quote_validity_days' => '5',
        'payment_terms' => "Preferably we accept once off payment but not limited to installments after a deposit.\nWe don't do Cash ON Delivery services.",
        'quote_note' => 'Please note that all quotations from Solabliss are valid for 5 days from the day of issuance in that period we wish to hear from you for confirmation and way forward. Our combo packages comes with a workmanship warranty of 12 months and after sale support of a lifetime.',
        'price_panel_per_w' => '0.32',
        'panel_unit_w' => '550',
        'price_battery_kwh' => '280',
        'price_inverter_per_w' => '0.22',
        'price_controller' => '180',
        'price_bos_pct' => '12',
        'price_install_pct' => '15',
        'price_margin_pct' => '10',
        'default_sun_hours' => '5.2',
        'labour_base' => '150',
        'stat_projects' => '',
        'stat_projects_label' => 'Projects delivered',
        'stat_capacity' => '',
        'stat_capacity_label' => 'Capacity installed',
        'stat_support' => '24/7',
        'stat_support_label' => 'Support & monitoring',
        'stat_warranty' => '25yr',
        'stat_warranty_label' => 'Panel warranty',
        'hero_slides' => json_encode([
            [
                'image' => 'img/hero-solar.jpg',
                'eyebrow' => 'Solar engineering · consulting · contracting · tendering',
                'title' => 'Renewable energy systems, ',
                'titleAccent' => 'engineered properly.',
                'body' => 'Solabliss designs, sizes, installs and maintains solar and backup power systems — domestic, commercial and industrial. Every system is engineered around real load data, not guesswork.',
                'ctas' => [
                    ['text' => 'Size my system →', 'href' => 'sizing.html', 'primary' => true],
                    ['text' => 'AI cost estimator', 'href' => 'estimator.html', 'primary' => false],
                    ['text' => 'View products', 'href' => 'products.html', 'primary' => false]
                ]
            ],
            [
                'image' => 'img/panel-array.jpg',
                'eyebrow' => 'Commercial & Industrial',
                'title' => 'Power your business ',
                'titleAccent' => 'without the grid.',
                'body' => 'From office blocks to manufacturing plants — we engineer commercial solar arrays that cut energy costs and keep operations running through outages.',
                'ctas' => [
                    ['text' => 'View projects', 'href' => 'projects.html', 'primary' => true],
                    ['text' => 'Get a quote', 'href' => 'contact.html', 'primary' => false]
                ]
            ],
            [
                'image' => 'img/sunset-panels.jpg',
                'eyebrow' => 'Residential Solutions',
                'title' => 'Whole-home backup, ',
                'titleAccent' => 'engineered for your loads.',
                'body' => 'Lights, fridge, borehole pump, security — we size hybrid systems around your actual appliances so nothing important goes dark.',
                'ctas' => [
                    ['text' => 'Size my home system', 'href' => 'sizing.html', 'primary' => true],
                    ['text' => 'See installations', 'href' => 'projects.html', 'primary' => false]
                ]
            ],
            [
                'image' => 'img/proj-domestic.jpg',
                'eyebrow' => 'Net Metering & Grid-Tied',
                'title' => 'Generate, consume, ',
                'titleAccent' => 'export. Save on every unit.',
                'body' => 'Grid-tied systems with net metering consultation — offset your daytime load and earn credit for excess generation.',
                'ctas' => [
                    ['text' => 'Learn more', 'href' => 'services.html', 'primary' => true],
                    ['text' => 'Contact us', 'href' => 'contact.html', 'primary' => false]
                ]
            ],
            [
                'image' => 'img/proj-industrial.jpg',
                'eyebrow' => 'Consulting & Tendering',
                'title' => 'Engineering expertise ',
                'titleAccent' => 'for complex projects.',
                'body' => 'Load audits, system design, tender documentation and project management — we bring engineering rigour to every stage.',
                'ctas' => [
                    ['text' => 'Our services', 'href' => 'services.html', 'primary' => true],
                    ['text' => 'Request consultation', 'href' => 'contact.html', 'primary' => false]
                ]
            ]
        ]),
        'recent_work_count' => '6',
        'recent_work_title' => 'Recent work',
        'recent_work_subtitle' => 'A selection of installations, upgrades and engineering engagements.',
        'recent_work_view_all_text' => 'View all projects →',
        'recent_work_view_all_href' => 'projects.html'
    ];
}

// Check if user is admin
function isAdmin() {
    $user = getAuthUser();
    return $user && $user['role'] === 'admin';
}

// Check if user is staff or admin
function isStaff() {
    $user = getAuthUser();
    return $user && in_array($user['role'], ['admin', 'staff']);
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
