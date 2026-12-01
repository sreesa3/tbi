<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
tbi_send_no_store_headers();
header('Content-Type: application/json; charset=UTF-8');

if (!tbi_admin_logged_in()) {
    http_response_code(401);
    echo '{"ok":false}';
    exit;
}

echo '{"ok":true}';
