<?php
header('Content-Type: application/json');
echo json_encode([
    "issuer" => "https://crafterplay.hayachoout.space",
    "authorization_endpoint" => "https://crafterplay.hayachoout.space/oauth/authorize",
    "token_endpoint" => "https://crafterplay.hayachoout.space/oauth/token",
    "jwks_uri" => "https://crafterplay.hayachoout.space/oauth/jwks",
    "grant_types_supported" => ["authorization_code", "client_credentials"]
]);
