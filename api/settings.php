<?php
require_once '../config.php';

header('Content-Type: application/json');

$pdo = getDB();
$method = getMethod();

// Default settings
$defaults = getDefaultSettings();

// GET all settings
if ($method === 'GET') {
    $stmt = $pdo->query("SELECT `key`, value FROM settings");
    $rows = $stmt->fetchAll();
    
    $settings = $defaults;
    foreach ($rows as $row) {
        $settings[$row['key']] = $row['value'];
    }
    
    jsonResponse($settings);
}

errorResponse('Method not allowed', 405);
