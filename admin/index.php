<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
tbi_require_admin();

$rows = tbi_pdo()->query(
    'SELECT id, entrepreneur_name, email, phone_mobile, organization_name, created_at
     FROM applications ORDER BY id DESC'
)->fetchAll();
$justDeleted = isset($_GET['deleted']) && (string) $_GET['deleted'] === '1';
$token = tbi_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <title>Applications | TBI admin</title>
    <link rel="stylesheet" href="../styles/main.css" />
    <script src="../scripts/admin-guard.js" defer></script>
  </head>
  <body>
    <header class="site-header">
      <div class="container site-header__inner">
        <strong>TBI applications</strong>
        <div class="cta-row" style="margin: 0">
          <?php if ($rows): ?>
            <a class="btn btn--outline" href="export.php">Export Excel</a>
          <?php endif; ?>
          <form
            method="post"
            action="logout.php"
            style="display: inline; margin: 0"
            onsubmit="return confirm('Sign out of admin?');"
          >
            <input type="hidden" name="csrf" value="<?php echo tbi_h($token); ?>" />
            <button type="submit" class="btn btn--outline">Sign out</button>
          </form>
        </div>
      </div>
    </header>
    <main class="section">
      <div class="container">
        <?php if ($justDeleted): ?>
          <p class="note" role="status">Application deleted.</p>
        <?php endif; ?>
        <?php if (!$rows): ?>
          <p>No applications yet.</p>
        <?php else: ?>
          <table class="admin-table">
            <thead>
              <tr>
                <th>Application No.</th>
                <th>Name</th>
                <th>Email</th>
                <th>Mobile</th>
                <th>Organization</th>
                <th>Submitted</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <?php $rid = (int) $r['id']; ?>
                <tr>
                  <td>
                    <a href="view.php?id=<?php echo $rid; ?>">
                      <?php echo tbi_h(tbi_application_no($rid, (string) $r['created_at'])); ?>
                    </a>
                  </td>
                  <td><?php echo tbi_h($r['entrepreneur_name']); ?></td>
                  <td><?php echo tbi_h($r['email']); ?></td>
                  <td><?php echo tbi_h($r['phone_mobile']); ?></td>
                  <td><?php echo tbi_h($r['organization_name']); ?></td>
                  <td><?php echo tbi_h($r['created_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </main>
  </body>
</html>
