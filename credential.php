<?php
require __DIR__ . '/lib.php';

csrf_check();

header('Cache-Control: no-store');
header('Content-Type: text/plain; charset=utf-8');

$id   = (int)($_POST['id'] ?? 0);
$what = $_POST['what'] ?? '';

if ($id <= 0 || !in_array($what, ['login', 'password', 'url'], true)) {
    http_response_code(400);
    exit('Ugyldig forespørgsel.');
}

$q = db()->prepare('SELECT url, login, password_enc FROM links WHERE id = ?');
$q->execute([$id]);
$row = $q->fetch();

if (!$row) {
    http_response_code(404);
    exit('Link ikke fundet.');
}

if ($what === 'login') {
    echo (string)$row['login'];
    exit;
}

$password = decrypt_password((string)$row['password_enc']);

echo $what === 'url'
    ? credentialed_url((string)$row['url'], (string)$row['login'], $password)
    : $password;
