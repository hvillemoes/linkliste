<?php
require __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
            http_response_code(400);
            exit('Ugyldig CSRF-token.');
        }
    }
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/**
 * Kryptering/dekryptering af gemte adgangskoder (AES-256-GCM).
 */
function cred_key(): string
{
    return hash('sha256', APP_SECRET, true);
}

function encrypt_password(string $plain): string
{
    if ($plain === '') {
        return '';
    }
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', cred_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) {
        return '';
    }
    return base64_encode($iv . $tag . $cipher);
}

function decrypt_password(string $stored): string
{
    if ($stored === '') {
        return '';
    }
    $raw = base64_decode($stored, true);
    if ($raw === false || strlen($raw) <= 28) {
        return '';
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', cred_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? '' : $plain;
}

/**
 * Henter <title> fra en side. Returnerer tom streng ved fejl.
 */
function fetch_title(string $url): string
{
    $url = trim($url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }

    $body = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_CONNECTTIMEOUT => FETCH_TIMEOUT,
            CURLOPT_TIMEOUT        => FETCH_TIMEOUT,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; Linkliste/1.0)',
            CURLOPT_ENCODING       => '',
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method'          => 'GET',
                'timeout'         => FETCH_TIMEOUT,
                'follow_location' => 1,
                'max_redirects'   => 5,
                'header'          => "User-Agent: Mozilla/5.0 (compatible; Linkliste/1.0)\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
    }

    if (!is_string($body) || $body === '') {
        return '';
    }

    // Begræns arbejdet til toppen af dokumentet
    $head = substr($body, 0, 200000);

    if (!preg_match('#<title[^>]*>(.*?)</title>#is', $head, $m)) {
        return '';
    }

    $title = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $title = preg_replace('/\s+/u', ' ', $title) ?? '';
    return mb_substr(trim($title), 0, TITLE_MAX_LEN);
}

/**
 * Indsætter login[:adgangskode] i en URL. Returnerer originalen,
 * hvis der ikke er et login eller URL'en ikke kan parses.
 */
function credentialed_url(string $url, string $login, string $password): string
{
    $url = trim($url);
    if ($login === '' || $url === '') {
        return $url;
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }
    $p = parse_url($url);
    if ($p === false || empty($p['host'])) {
        return $url;
    }
    $auth = rawurlencode($login);
    if ($password !== '') {
        $auth .= ':' . rawurlencode($password);
    }
    $out = ($p['scheme'] ?? 'https') . '://' . $auth . '@' . $p['host'];
    if (isset($p['port'])) {
        $out .= ':' . $p['port'];
    }
    $out .= $p['path'] ?? '';
    if (isset($p['query'])) {
        $out .= '?' . $p['query'];
    }
    if (isset($p['fragment'])) {
        $out .= '#' . $p['fragment'];
    }
    return $out;
}

/**
 * Sortering: hvidliste af kolonner og retning.
 */
function sort_params(array $allowed): array
{
    $sort = $_GET['sort'] ?? 'name';
    $dir  = strtolower($_GET['dir'] ?? 'asc');
    if (!in_array($sort, $allowed, true)) {
        $sort = 'name';
    }
    return [$sort, $dir === 'desc' ? 'desc' : 'asc'];
}

function sort_url(string $sort, string $curSort, string $curDir): string
{
    $dir = ($curSort === $sort && $curDir === 'asc') ? 'desc' : 'asc';
    return '?' . http_build_query(['sort' => $sort, 'dir' => $dir]);
}

function sort_arrow(string $sort, string $curSort, string $curDir): string
{
    if ($curSort !== $sort) {
        return '';
    }
    return $curDir === 'asc' ? ' ▲' : ' ▼';
}
