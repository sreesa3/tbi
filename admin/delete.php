<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
tbi_require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!tbi_csrf_ok($_POST['csrf'] ?? null)) {
    header('Location: index.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id < 1) {
    header('Location: index.php');
    exit;
}

$pdo = tbi_pdo();
$st = $pdo->prepare('SELECT id FROM applications WHERE id = ?');
$st->execute([$id]);
if (!$st->fetchColumn()) {
    header('Location: index.php');
    exit;
}

$pdo->prepare('DELETE FROM applications WHERE id = ?')->execute([$id]);

$dir = tbi_uploads_dir() . '/' . $id;
if (is_dir($dir)) {
    $files = scandir($dir);
    if (is_array($files)) {
        foreach ($files as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $path = $dir . '/' . $name;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
    @rmdir($dir);
}

header('Location: index.php?deleted=1');
exit;
