<?php
header('Content-Type: application/json');
echo json_encode([
    "resource" => "https://crafterplay.hayachoout.space/api",
    "authorization_servers" => ["https://crafterplay.hayachoout.space"],
    "scopes_supported" => ["read", "write"]
]);
