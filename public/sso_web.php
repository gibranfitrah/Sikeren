<?php

session_start();

/*
|--------------------------------------------------------------------------
| sso_web.php — Jembatan Login SSO BPS Khusus Aplikasi WEB SIKEREN
|--------------------------------------------------------------------------
| File terpisah dari sso.php (agar sso.php tetap khusus untuk Android SIKEREN).
| Redirect URI: https://sikeren.web.bps.go.id/sso_web.php
| Setelah berhasil mendapatkan data 16 field dari accounts.bps.go.id,
| meneruskan aman ke /sso/handoff -> simpan Session Laravel -> redirect /dashboard.
*/

$laravelRoot = __DIR__;
$envFile = '';
$candidates = [];

$indexPhpPath = __DIR__ . '/index.php';
if (file_exists($indexPhpPath)) {
    $indexCode = (string) @file_get_contents($indexPhpPath);
    if (preg_match_all('#__DIR__\s*\.\s*[\'"]([^\'"]+)/(?:vendor/autoload\.php|bootstrap/app\.php)[\'"]#', $indexCode, $m)) {
        foreach ($m[1] as $rel) {
            $resolved = realpath(__DIR__ . '/' . ltrim($rel, '/'));
            if ($resolved) {
                $candidates[] = $resolved;
            }
        }
    }
}

$candidates[] = __DIR__;
$parentDir = realpath(__DIR__ . '/..');
if ($parentDir) {
    $candidates[] = $parentDir;
    $candidates[] = $parentDir . DIRECTORY_SEPARATOR . 'sikeren-dev';
    $candidates[] = $parentDir . DIRECTORY_SEPARATOR . 'sikeren-main';
    $candidates[] = $parentDir . DIRECTORY_SEPARATOR . 'sikeren';
    foreach ((glob($parentDir . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: []) as $siblingDir) {
        if (file_exists($siblingDir . DIRECTORY_SEPARATOR . '.env') && file_exists($siblingDir . DIRECTORY_SEPARATOR . 'artisan')) {
            $candidates[] = $siblingDir;
        }
    }
}

$candidates = array_values(array_unique(array_filter($candidates)));

foreach ($candidates as $cand) {
    if (file_exists($cand . '/.env') && (file_exists($cand . '/artisan') || is_dir($cand . '/storage/framework/cache'))) {
        $laravelRoot = $cand;
        $envFile = $cand . '/.env';
        break;
    }
}
if ($envFile === '') {
    foreach ($candidates as $cand) {
        if (file_exists($cand . '/.env')) {
            $laravelRoot = $cand;
            $envFile = $cand . '/.env';
            break;
        }
    }
}

$envVars = [];
if ($envFile !== '' && file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        list($k, $v) = explode('=', $line, 2);
        $v = trim($v);
        if ($v !== '' && $v[0] !== '"' && $v[0] !== "'" && strpos($v, ' #') !== false) {
            $v = trim(explode(' #', $v, 2)[0]);
        }
        $envVars[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

$keycloak_url  = rtrim($envVars['BPS_SSO_AUTH_URL'] ?? 'https://accounts.bps.go.id', '/');
$realm         = $envVars['BPS_SSO_REALM'] ?? 'pegawai';
$client_id     = trim($envVars['BPS_SSO_CLIENT_ID'] ?? '74000-sikeren-e6e');
$client_secret = trim($envVars['BPS_SSO_CLIENT_SECRET'] ?? (getenv('BPS_SSO_CLIENT_SECRET') ?: ''));
$redirect_uri  = trim($envVars['BPS_SSO_WEB_REDIRECT_URI'] ?? '');
if ($redirect_uri === '') {
    $redirect_uri = 'https://sikeren.web.bps.go.id/sso_web.php';
}

$usesAuthPrefix = (stripos($keycloak_url, 'sso.bps.go.id') !== false);
$base_realm_url = rtrim($keycloak_url, '/') . ($usesAuthPrefix ? '/auth' : '') . "/realms/{$realm}";

$auth_endpoint     = $base_realm_url . '/protocol/openid-connect/auth';
$token_endpoint    = $base_realm_url . '/protocol/openid-connect/token';
$userinfo_endpoint = $base_realm_url . '/protocol/openid-connect/userinfo';
$api_endpoint      = $base_realm_url . '/api';

$host = $_SERVER['HTTP_HOST'] ?? 'sikeren.web.bps.go.id';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    || stripos($host, 'bps.go.id') !== false;
$scheme = $isHttps ? 'https' : 'http';
$rawReqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/sso_web.php', PHP_URL_PATH) ?: '/sso_web.php';
$cleanReqPath = preg_replace('#^/public(?=/|$)#i', '', $rawReqPath);
$scriptDir = rtrim(str_replace('\\', '/', dirname($cleanReqPath ?: '/sso_web.php')), '/');
if ($scriptDir === '/public' || $scriptDir === '.') {
    $scriptDir = '';
}
$appBaseUrl = $scheme . '://' . $host . $scriptDir;

$cacheDir = $laravelRoot . '/storage/framework/cache';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0775, true);
}

if (isset($_GET['cek']) && $_GET['cek'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status'        => 'ok',
        'file'          => 'sso_web.php',
        'env_loaded'    => ($envFile !== '' && file_exists($envFile)),
        'env_path'      => $envFile !== '' ? basename(dirname($envFile)) . '/.env' : null,
        'keycloak_url'  => $keycloak_url,
        'realm'         => $realm,
        'client_id'     => $client_id,
        'secret_length' => strlen($client_secret),
        'redirect_uri'  => $redirect_uri,
        'app_base_url'  => $appBaseUrl,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

/*
|--------------------------------------------------------------------------
| STEP 1 : Redirect ke Login SSO BPS
|--------------------------------------------------------------------------
*/
if (!isset($_GET['code'])) {
    $wantJson = (isset($_GET['format']) && $_GET['format'] === 'json');
    $_SESSION['oauth_state'] = bin2hex(random_bytes(16));
    $_SESSION['sso_want_json'] = $wantJson;

    $state = $_SESSION['oauth_state'];
    @file_put_contents($cacheDir . '/sso_state_' . hash('sha256', $state) . '.json', json_encode([
        'created_at'  => time(),
        'return_base' => $appBaseUrl,
        'want_json'   => $wantJson,
    ]));

    $queryParams = [
        'response_type' => 'code',
        'client_id'     => $client_id,
        'redirect_uri'  => $redirect_uri,
        'scope'         => 'openid profile email',
        'state'         => $state,
        'prompt'        => 'login',
    ];

    header('Location: ' . $auth_endpoint . '?' . http_build_query($queryParams));
    exit;
}

/*
|--------------------------------------------------------------------------
| Validasi State
|--------------------------------------------------------------------------
*/
$incomingState = (string) ($_GET['state'] ?? '');
$stateValid = false;
$stateMeta = null;

if (
    $incomingState !== '' &&
    !empty($_SESSION['oauth_state']) &&
    hash_equals((string) $_SESSION['oauth_state'], $incomingState)
) {
    $stateValid = true;
}

$stateFile = $incomingState !== '' ? ($cacheDir . '/sso_state_' . hash('sha256', $incomingState) . '.json') : '';
if ($stateFile !== '' && file_exists($stateFile)) {
    $meta = json_decode((string) @file_get_contents($stateFile), true);
    @unlink($stateFile);
    if (is_array($meta) && (time() - (int) ($meta['created_at'] ?? 0)) <= 600) {
        $stateValid = true;
        $stateMeta = $meta;
    }
}

if (!$stateValid) {
    unset($_SESSION['oauth_state']);
    die('Invalid state');
}

unset($_SESSION['oauth_state']);

if (is_array($stateMeta) && !empty($stateMeta['return_base'])) {
    $appBaseUrl = rtrim((string) $stateMeta['return_base'], '/');
}
if (is_array($stateMeta) && !empty($stateMeta['want_json'])) {
    $_SESSION['sso_want_json'] = true;
}

/*
|--------------------------------------------------------------------------
| STEP 2 : Tukar Code ke Access Token
|--------------------------------------------------------------------------
*/
$params = [
    'grant_type'    => 'authorization_code',
    'client_id'     => $client_id,
    'client_secret' => $client_secret,
    'code'          => $_GET['code'],
    'redirect_uri'  => $redirect_uri,
];

$ch = curl_init($token_endpoint);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query($params),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);

$token_response = curl_exec($ch);
if (curl_errno($ch)) {
    die('Gagal mendapatkan token: ' . curl_error($ch));
}
curl_close($ch);

$token_data = json_decode((string) $token_response, true);

if (!isset($token_data['access_token']) && (($token_data['error'] ?? '') === 'unauthorized_client' || ($token_data['error'] ?? '') === 'invalid_client')) {
    $chBasic = curl_init($token_endpoint);
    curl_setopt_array($chBasic, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'grant_type'   => 'authorization_code',
            'code'         => $_GET['code'],
            'redirect_uri' => $redirect_uri,
        ]),
        CURLOPT_USERPWD        => $client_id . ':' . $client_secret,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $basicResp = curl_exec($chBasic);
    curl_close($chBasic);

    $basicData = json_decode((string) $basicResp, true);
    if (isset($basicData['access_token'])) {
        $token_response = $basicResp;
        $token_data = $basicData;
    }
}

if (!isset($token_data['access_token'])) {
    die(
        'Gagal mendapatkan access token:<br>' .
        htmlspecialchars((string) $token_response, ENT_QUOTES, 'UTF-8') .
        '<br><small>Debug: file=sso_web.php | client_id=' . htmlspecialchars($client_id, ENT_QUOTES, 'UTF-8') .
        ' | secret_len=' . strlen($client_secret) . '</small>'
    );
}

$access_token = $token_data['access_token'];

$jwt = explode('.', $access_token);
$payload = json_decode(
    base64_decode(strtr($jwt[1] ?? '', '-_', '+/')),
    true
) ?: [];

/*
|--------------------------------------------------------------------------
| STEP 3 : Ambil UserInfo
|--------------------------------------------------------------------------
*/
$ch = curl_init($userinfo_endpoint);
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $access_token],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$userinfo_response = curl_exec($ch);
if (curl_errno($ch)) {
    die('Gagal mengambil userinfo: ' . curl_error($ch));
}
curl_close($ch);

$userinfo = json_decode((string) $userinfo_response, true) ?: [];

/*
|--------------------------------------------------------------------------
| STEP 4 : Ambil Detail Pegawai
|--------------------------------------------------------------------------
*/
$username = $userinfo['preferred_username']
    ?? $userinfo['username']
    ?? ($payload['preferred_username'] ?? ($payload['username'] ?? ''));

$pegawai = [];
if ($username !== '') {
    $ch = curl_init($token_endpoint);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
        CURLOPT_USERPWD        => $client_id . ':' . $client_secret,
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $client_token_response = curl_exec($ch);
    curl_close($ch);

    $client_token_json = json_decode((string) $client_token_response, true) ?: [];
    $service_token = $client_token_json['access_token'] ?? '';

    if ($service_token) {
        $ch = curl_init($api_endpoint . '/username/' . urlencode($username));
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Authorization: Bearer ' . $service_token,
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $pegawai_response = curl_exec($ch);
        curl_close($ch);

        $pegawai_json = json_decode((string) $pegawai_response, true);
        if (is_array($pegawai_json) && count($pegawai_json) > 0) {
            $pegawai = $pegawai_json[0];
        }
    }
}

/*
|--------------------------------------------------------------------------
| Mapping Data 16 Field Return Login SSO
|--------------------------------------------------------------------------
*/
$data = [
    'token'          => $access_token,
    'nip'            => $payload['nip-lama'] ?? ($userinfo['nip-lama'] ?? ($payload['nip'] ?? '')),
    'nama'           => $payload['nama'] ?? ($payload['name'] ?? ($userinfo['name'] ?? '')),
    'email'          => $payload['email'] ?? ($userinfo['email'] ?? ''),
    'username'       => $payload['username'] ?? ($payload['preferred_username'] ?? $username),
    'nipbaru'        => $payload['nip'] ?? ($userinfo['nip'] ?? ($payload['nip-baru'] ?? '')),
    'kodeorganisasi' => $payload['nama-organisasi'] ?? ($userinfo['nama-organisasi'] ?? ($payload['organisasi'] ?? '')),
    'kodeprovinsi'   => $payload['kode-provinsi'] ?? ($userinfo['kode-provinsi'] ?? ''),
    'kodekabupaten'  => $payload['kode-kabupaten'] ?? ($userinfo['kode-kabupaten'] ?? ''),
    'alamatkantor'   => $payload['alamat-kantor'] ?? ($userinfo['alamat-kantor'] ?? ''),
    'provinsi'       => $payload['provinsi'] ?? ($userinfo['provinsi'] ?? ''),
    'kabupaten'      => $payload['kabupaten'] ?? ($userinfo['kabupaten'] ?? ''),
    'golongan'       => $payload['golongan'] ?? ($userinfo['golongan'] ?? ''),
    'jabatan'        => $payload['jabatan'] ?? ($userinfo['jabatan'] ?? ''),
    'foto'           => $payload['foto'] ?? ($userinfo['foto'] ?? ''),
    'eselon'         => $payload['eselon'] ?? ($userinfo['eselon'] ?? ''),
];

if (!empty($_SESSION['sso_want_json']) || (isset($_GET['format']) && $_GET['format'] === 'json')) {
    unset($_SESSION['sso_want_json']);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

/*
|--------------------------------------------------------------------------
| STEP 5 : Teruskan Aman ke Laravel (/sso/handoff) -> Redirect /dashboard
|--------------------------------------------------------------------------
*/
$handoffToken = bin2hex(random_bytes(24));
$appKey = $envVars['APP_KEY'] ?? '';
if (strpos($appKey, 'base64:') === 0) {
    $decodedKey = base64_decode(substr($appKey, 7), true);
    if ($decodedKey !== false) {
        $appKey = $decodedKey;
    }
}

$handoffPayload = [
    'created_at'   => time(),
    'data'         => $data,
    'intended_url' => is_array($stateMeta) ? (string) ($stateMeta['intended_url'] ?? '') : '',
    'is_mobile'    => is_array($stateMeta) ? !empty($stateMeta['is_mobile']) : false,
    'sig'          => $appKey !== '' ? hash_hmac('sha256', json_encode($data), $appKey) : '',
];

file_put_contents($cacheDir . '/sso_handoff_' . $handoffToken . '.json', json_encode($handoffPayload));

header('Location: ' . $appBaseUrl . '/sso/handoff?t=' . urlencode($handoffToken));
exit;
