<?php
// Fake Google OIDC: /certs (JWKS), /token (code → signed id_token). Test writes /tmp/fakegoogle/codes/<code>.json.
$dir = sys_get_temp_dir() . "/fakegoogle"; @mkdir("$dir/codes", 0700, true);
foreach (['key', 'evil'] as $k) {
    if (!is_file("$dir/$k.pem")) { $pk = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]); openssl_pkey_export($pk, $pem); file_put_contents("$dir/$k.pem", $pem); }
}
$b64 = fn($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
header('Content-Type: application/json');
if ($path === '/certs') {
    $d = openssl_pkey_get_details(openssl_pkey_get_private(file_get_contents("$dir/key.pem")));
    echo json_encode(['keys' => [['kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => 'kid-1', 'n' => $b64($d['rsa']['n']), 'e' => $b64($d['rsa']['e'])]]]); exit;
}
if ($path === '/token') {
    parse_str(file_get_contents('php://input'), $p);
    $f = "$dir/codes/" . basename((string) ($p['code'] ?? '')) . '.json';
    if (!is_file($f)) { http_response_code(400); echo '{"error":"invalid_grant"}'; exit; }
    $c = json_decode(file_get_contents($f), true); unlink($f);
    if (($p['client_id'] ?? '') !== 'test-client.apps.googleusercontent.com' || ($p['client_secret'] ?? '') !== 'test-secret') { http_response_code(401); echo '{"error":"invalid_client"}'; exit; }
    if (($p['redirect_uri'] ?? '') !== 'http://127.0.0.1:8080/auth/google/callback') { http_response_code(400); echo '{"error":"redirect_uri_mismatch"}'; exit; }
    if ($b64(hash('sha256', (string) ($p['code_verifier'] ?? ''), true)) !== $c['challenge']) { http_response_code(400); echo '{"error":"invalid_grant"}'; exit; }
    $now = time();
    $claims = array_merge(['iss' => 'https://accounts.google.com', 'aud' => 'test-client.apps.googleusercontent.com', 'iat' => $now, 'exp' => $now + 3600,
        'sub' => $c['sub'], 'email' => $c['email'], 'email_verified' => true, 'name' => $c['name'], 'picture' => 'https://lh3.googleusercontent.com/a/test-photo', 'nonce' => $c['nonce']], $c['override'] ?? []);
    $h = $b64(json_encode(['alg' => 'RS256', 'kid' => 'kid-1', 'typ' => 'JWT'])); $pl = $b64(json_encode($claims));
    openssl_sign("$h.$pl", $sig, file_get_contents("$dir/" . (!empty($c['evil']) ? 'evil' : 'key') . '.pem'), OPENSSL_ALGO_SHA256);
    echo json_encode(['access_token' => 'x', 'id_token' => "$h.$pl." . $b64($sig), 'token_type' => 'Bearer']); exit;
}
http_response_code(404); echo '{}';
