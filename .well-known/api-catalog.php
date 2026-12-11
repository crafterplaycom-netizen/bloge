<?php
header('Content-Type: application/linkset+json');
echo json_encode([
    "linkset" => [
        [
            "anchor" => "https://crafterplay.hayachoout.space/api",
            "service-desc" => [["href" => "https://crafterplay.hayachoout.space/api/openapi.json", "type" => "application/vnd.oai.openapi+json"]],
            "service-doc" => [["href" => "https://crafterplay.hayachoout.space/documentation.html", "type" => "text/html"]],
            "status" => [["href" => "https://crafterplay.hayachoout.space/api/status", "type" => "application/json"]]
        ]
    ]
]);
