<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
tbi_send_no_store_headers();
tbi_start_session();

if (tbi_admin_logged_in()) {
    header('Location: index.php', true, 303);
    exit;
}

$error = (string) ($_SESSION['admin_login_error'] ?? '');
unset($_SESSION['admin_login_error']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $user = (string) ($_POST['username'] ?? '');
    $pass = (string) ($_POST['password'] ?? '');
    $cfg = tbi_config();
    $okUser = hash_equals((string) ($cfg['admin_username'] ?? 'admin'), $user);
    $okPass = hash_equals((string) ($cfg['admin_password'] ?? ''), $pass);
    if ($okUser && $okPass) {
        session_regenerate_id(true);
        $_SESSION['admin_ok'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        unset($_SESSION['admin_login_error']);
        header('Location: index.php', true, 303);
        exit;
    }
    $_SESSION['admin_login_error'] = 'Incorrect username or password.';
    header('Location: login.php', true, 303);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <title>TBI admin login</title>
    <link rel="stylesheet" href="../styles/main.css" />
  </head>
  <body>
    <main class="section">
      <div class="container form-wrap">
        <h2>TBI applications</h2>
        <?php if ($error !== ''): ?>
          <p class="form-alert" role="alert"><?php echo tbi_h($error); ?></p>
        <?php endif; ?>
        <form class="app-form" method="post" autocomplete="off">
          <label>Username
            <input type="text" name="username" required autocomplete="off" autocapitalize="off" spellcheck="false" />
          </label>
          <label>Password
            <input type="password" name="password" required autocomplete="off" />
          </label>
          <button class="btn btn--solid" type="submit">Sign in</button>
        </form>
      </div>
    </main>
  </body>
</html>
