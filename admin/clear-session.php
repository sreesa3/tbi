<?php
declare(strict_types=1);
/**
 * Public endpoint: ending admin login when the visitor returns to the public site.
 * POST only; SameSite session cookie limits cross-site abuse.
 */
require dirname(__DIR__) . '/includes/app.php';
tbi_send_no_store_headers();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

tbi_clear_admin_login();
header('Content-Type: application/json; charset=UTF-8');
echo '{"cleared":true}';
