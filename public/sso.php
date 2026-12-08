<?php

session_start();

/*
|--------------------------------------------------------------------------
| Konfigurasi SSO — Khusus Output JSON (Android SIKEREN Lama)
|--------------------------------------------------------------------------
| File ini dipertahankan khusus mengembalikan JSON murni untuk aplikasi
| Android SIKEREN. Login web SIKEREN kini memakai file terpisah: sso_web.php
*/

$envVars = [];
foreach ([__DIR__ . '/.env', dirname(__DIR__) . '/.env'] as $_envCandidate) {
    if (is_file($_envCandidate)) {
        foreach (file($_envCandidate, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $_line) {
            $_line = trim($_line);
            if ($_line === '' || strpos($_line, '#') === 0 || strpos($_line, '=') === false) {
                continue;
            }
            list($_k, $_v) = explode('=', $_line, 2);
            $envVars[trim($_k)] = trim(trim($_v), " \t\n\r\0\x0B\"'");
        }
        break;
    }
}

$keycloak_url  = rtrim($envVars['BPS_SSO_AUTH_URL'] ?? (getenv('BPS_SSO_AUTH_URL') ?: 'https://accounts.bps.go.id'), '/');
$realm         = $envVars['BPS_SSO_REALM'] ?? (getenv('BPS_SSO_REALM') ?: 'pegawai');
$client_id     = trim($envVars['BPS_SSO_CLIENT_ID'] ?? (getenv('BPS_SSO_CLIENT_ID') ?: '74000-sikeren-e6e'));
$client_secret = trim($envVars['BPS_SSO_CLIENT_SECRET'] ?? (getenv('BPS_SSO_CLIENT_SECRET') ?: ''));
$redirect_uri  = trim($envVars['BPS_SSO_REDIRECT_URI'] ?? (getenv('BPS_SSO_REDIRECT_URI') ?: 'https://sikeren.web.bps.go.id/sso.php'));

$base_realm_url = rtrim($keycloak_url, '/') . "/realms/{$realm}";

$auth_endpoint  = $base_realm_url . '/protocol/openid-connect/auth';
$token_endpoint = $base_realm_url . '/protocol/openid-connect/token';
$api_endpoint   = $base_realm_url . '/api';

/*
|--------------------------------------------------------------------------
| STEP 1 : Redirect ke Login SSO
|--------------------------------------------------------------------------
*/

if (!isset($_GET['code'])) {

    $_SESSION['oauth_state'] = bin2hex(random_bytes(16));

    $login_url = $auth_endpoint . '?' . http_build_query([
        'response_type' => 'code',
        'client_id'     => $client_id,
        'redirect_uri'  => $redirect_uri,
        'scope'         => 'openid profile email',
        'state'         => $_SESSION['oauth_state']
    ]);

    header('Location: ' . $login_url);
    exit;
}

/*
|--------------------------------------------------------------------------
| Validasi State
|--------------------------------------------------------------------------
*/

if (
    empty($_GET['state']) ||
    empty($_SESSION['oauth_state']) ||
    !hash_equals($_SESSION['oauth_state'], $_GET['state'])
) {
    unset($_SESSION['oauth_state']);
    die('Invalid state');
}

unset($_SESSION['oauth_state']);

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
    'redirect_uri'  => $redirect_uri
];

$ch = curl_init($token_endpoint);

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($params),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/x-www-form-urlencoded'
    ],
    CURLOPT_RETURNTRANSFER => true
]);

$token_response = curl_exec($ch);

if (curl_errno($ch)) {
    die('Gagal mendapatkan token: ' . curl_error($ch));
}

curl_close($ch);

$token_data = json_decode($token_response, true);

if (!isset($token_data['access_token'])) {
    die('Gagal mendapatkan access token:<br>' . $token_response);
}

$access_token = $token_data['access_token'];

$jwt = explode('.', $access_token);

$payload = json_decode(
    base64_decode(
        strtr($jwt[1], '-_', '+/')
    ),
    true
);

/*
|--------------------------------------------------------------------------
| STEP 3 : Ambil UserInfo
|--------------------------------------------------------------------------
*/

$userinfo_endpoint =
    $base_realm_url . '/protocol/openid-connect/userinfo';

$ch = curl_init($userinfo_endpoint);

curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $access_token
    ],
    CURLOPT_RETURNTRANSFER => true
]);

$userinfo_response = curl_exec($ch);

if (curl_errno($ch)) {
    die('Gagal mengambil userinfo: ' . curl_error($ch));
}

curl_close($ch);

$userinfo = json_decode($userinfo_response, true);

if (!$userinfo) {
    die('Userinfo tidak valid');
}

/*
|--------------------------------------------------------------------------
| STEP 4 : Ambil Detail Pegawai
|--------------------------------------------------------------------------
*/

$username = $userinfo['preferred_username']
    ?? $userinfo['username']
    ?? '';

if ($username == '') {
    die('Username tidak ditemukan');
}

$ch = curl_init($token_endpoint);

curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/x-www-form-urlencoded'
]);

curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
curl_setopt($ch, CURLOPT_USERPWD, $client_id . ':' . $client_secret);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$client_token_response = curl_exec($ch);

if (curl_errno($ch)) {
    die(curl_error($ch));
}

curl_close($ch);

$client_token_json = json_decode($client_token_response, true);

$service_token = $client_token_json['access_token'] ?? '';

$pegawai = [];

if ($service_token) {

    $ch = curl_init(
        $api_endpoint . '/username/' . urlencode($username)
    );

    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Authorization: Bearer ' . $service_token
    ]);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $pegawai_response = curl_exec($ch);

    curl_close($ch);

    $pegawai_json = json_decode($pegawai_response, true);

    if (is_array($pegawai_json) && count($pegawai_json) > 0) {
        $pegawai = $pegawai_json[0];
    }
}

/*
|--------------------------------------------------------------------------
| Mapping Data
|--------------------------------------------------------------------------
*/

$attr = $pegawai['attributes'] ?? [];

$data = [
    "token"            => $access_token,
    "nip"              => $payload['nip-lama'] ?? ($payload['nip'] ?? ''),
    "nama"             => $payload['nama'] ?? '',
    "email"            => $payload['email'] ?? '',
    "username"         => $payload['username'] ?? '',
    "nipbaru"          => $payload['nip'] ?? '',
    "kodeorganisasi"   => $payload['nama-organisasi'] ?? '',
    "kodeprovinsi"     => $payload['kode-provinsi'] ?? '',
    "kodekabupaten"    => $payload['kode-kabupaten'] ?? '',
    "alamatkantor"     => $payload['alamat-kantor'] ?? '',
    "provinsi"         => $payload['provinsi'] ?? '',
    "kabupaten"        => $payload['kabupaten'] ?? '',
    "golongan"         => $payload['golongan'] ?? '',
    "jabatan"          => $payload['jabatan'] ?? '',
    "foto"             => $payload['foto'] ?? '',
    "eselon"           => $payload['eselon'] ?? '',
];

header('Content-Type: application/json');
echo json_encode($data, JSON_PRETTY_PRINT);
