<?php
require_once '../config.php';

header('Content-Type: application/json');

if (getMethod() !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$input = getJsonInput();
$session = substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string)($input['session'] ?? '')), 0, 100);
$path = substr((string)($input['path'] ?? ''), 0, 255);
$referrer = substr((string)($input['referrer'] ?? ''), 0, 500);
$ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 50);
$ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);

if ($session === '' || $path === '') {
    jsonResponse(['success' => false]);
}

$pdo = getDB();
$stmt = $pdo->prepare("INSERT INTO visitors (session, ip, ua, path, referrer) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$session, $ip, $ua, $path, $referrer]);
jsonResponse(['success' => true]);
