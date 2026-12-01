<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
tbi_require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !tbi_csrf_ok($_POST['csrf'] ?? null)) {
    header('Location: index.php', true, 303);
    exit;
}

tbi_admin_logout();
header('Location: login.php', true, 303);
exit;
