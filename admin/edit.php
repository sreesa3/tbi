<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
tbi_require_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id < 1) {
    header('Location: index.php');
    exit;
}

$pdo = tbi_pdo();
$error = '';

$serviceOptions = [
    'Workspace',
    'Shared office services',
    'Access to specialized equipment',
    'Management assistance',
    'Business planning',
    'Access to finance',
    'Technical assistance (Testing & Quality control etc.)',
    'Networking support',
    'Branding and marketing',
    'Patenting',
    'Mentoring / Counselling',
    'Technology Upgradation (R & D) / Value Addition',
];

function admin_old(array $old, string $key, string $default = ''): string
{
    return tbi_h(isset($old[$key]) ? (string) $old[$key] : $default);
}

function admin_old_arr(array $old, string $key, int $i, string $default = ''): string
{
    if (!isset($old[$key]) || !is_array($old[$key])) {
        return tbi_h($default);
    }
    return tbi_h(isset($old[$key][$i]) ? (string) $old[$key][$i] : $default);
}

function admin_load_form(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT * FROM applications WHERE id = ?');
    $st->execute([$id]);
    $app = $st->fetch();
    if (!$app) {
        return null;
    }

    $form = $app;
    $form['age'] = $app['age'] !== null ? (string) $app['age'] : '';
    $form['date_of_birth'] = (string) ($app['date_of_birth'] ?? '');
    $form['agreed_rules'] = !empty($app['agreed_rules']) ? '1' : '';

    $rawServices = (string) ($app['services_expected'] ?? '');
    $form['services'] = $rawServices === '' ? [] : explode('|', $rawServices);

    $edu = $pdo->prepare('SELECT * FROM education WHERE application_id = ? ORDER BY sort_order, id');
    $edu->execute([$id]);
    $form['edu_course'] = [];
    $form['edu_college'] = [];
    $form['edu_branch'] = [];
    $form['edu_board'] = [];
    $form['edu_year'] = [];
    $form['edu_percent'] = [];
    foreach ($edu->fetchAll() as $row) {
        $form['edu_course'][] = (string) ($row['class_course'] ?? '');
        $form['edu_college'][] = (string) ($row['college'] ?? '');
        $form['edu_branch'][] = (string) ($row['branch'] ?? '');
        $form['edu_board'][] = (string) ($row['university_board'] ?? '');
        $form['edu_year'][] = (string) ($row['year_of_pass'] ?? '');
        $form['edu_percent'][] = (string) ($row['percent_secured'] ?? '');
    }

    $cost = $pdo->prepare('SELECT * FROM project_costs WHERE application_id = ? ORDER BY sort_order, id');
    $cost->execute([$id]);
    $form['cost_item'] = [];
    $form['cost_amount'] = [];
    foreach ($cost->fetchAll() as $row) {
        $form['cost_item'][] = (string) ($row['item_name'] ?? '');
        $form['cost_amount'][] = (string) ($row['amount'] ?? '');
    }

    $ref = $pdo->prepare('SELECT * FROM application_references WHERE application_id = ? ORDER BY ref_number, id');
    $ref->execute([$id]);
    foreach ($ref->fetchAll() as $row) {
        $n = (int) ($row['ref_number'] ?? 0);
        if ($n < 1 || $n > 2) {
            continue;
        }
        $form["ref{$n}_name"] = (string) ($row['ref_name'] ?? '');
        $form["ref{$n}_designation"] = (string) ($row['designation'] ?? '');
        $form["ref{$n}_address"] = (string) ($row['address'] ?? '');
        $form["ref{$n}_phone"] = (string) ($row['phone'] ?? '');
        $form["ref{$n}_email"] = (string) ($row['email'] ?? '');
    }

    return $form;
}

$st = $pdo->prepare('SELECT id, created_at FROM applications WHERE id = ?');
$st->execute([$id]);
$meta = $st->fetch();
if (!$meta) {
    http_response_code(404);
    echo 'Not found';
    exit;
}
$appNo = tbi_application_no($id, (string) $meta['created_at']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!tbi_csrf_ok($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
        $old = $_POST;
    } else {
        $entrepreneur = tbi_str($_POST['entrepreneur_name'] ?? '', 200);
        $comm = tbi_str($_POST['communication_address'] ?? '', 2000);
        $perm = tbi_str($_POST['permanent_address'] ?? '', 2000);
        $mobile = tbi_str($_POST['phone_mobile'] ?? '', 40);
        $email = tbi_str($_POST['email'] ?? '', 190);
        $product = tbi_str($_POST['product_description'] ?? '', 8000);
        $place = tbi_str($_POST['place'] ?? '', 120);
        $agreed = isset($_POST['agreed_rules']) && $_POST['agreed_rules'] === '1';

        if ($entrepreneur === '' || $comm === '' || $perm === '' || $mobile === '' || $email === '' || $product === '' || $place === '') {
            $error = 'Please fill all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (!$agreed) {
            $error = 'Agreed rules must be checked.';
        } else {
            $age = tbi_str($_POST['age'] ?? '', 3);
            $ageVal = ($age !== '' && ctype_digit($age)) ? (int) $age : null;
            $dob = tbi_str($_POST['date_of_birth'] ?? '', 10);
            if ($dob !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
                $dob = '';
            }

            $legalOk = ['', 'Proprietorship', 'Partnership', 'Corporation', 'Private'];
            $legal = tbi_str($_POST['legal_position'] ?? '', 40);
            if (!in_array($legal, $legalOk, true)) {
                $legal = '';
            }

            $services = $_POST['services'] ?? [];
            if (!is_array($services)) {
                $services = [];
            }
            $services = array_values(array_unique(array_map(static function ($s) {
                return tbi_str((string) $s, 120);
            }, $services)));
            $servicesJson = implode('|', $services);

            $pdo->beginTransaction();
            try {
                $upd = $pdo->prepare(
                    'UPDATE applications SET
                        entrepreneur_name=?, age=?, date_of_birth=?, communication_address=?, permanent_address=?,
                        phone_res=?, phone_off=?, phone_mobile=?, email=?, skills_experience=?, type_of_business=?,
                        organization_name=?, product_description=?, startup_year=?, why_entrepreneur=?, legal_position=?,
                        services_expected=?, team_details=?, employees_fulltime=?, employees_parttime=?, employees_consultants=?,
                        employees_org=?, promoter_name=?, promoter_qualification=?, promoter_designation=?, promoter_experience=?,
                        promoter_communication_address=?, promoter_permanent_address=?, promoter_phone_res=?, promoter_phone_off=?,
                        promoter_phone_mobile=?, promoter_email=?, promoter_fax=?, place=?, agreed_rules=?
                     WHERE id=?'
                );
                $upd->execute([
                    $entrepreneur,
                    $ageVal,
                    $dob !== '' ? $dob : null,
                    $comm,
                    $perm,
                    tbi_str($_POST['phone_res'] ?? '', 40),
                    tbi_str($_POST['phone_off'] ?? '', 40),
                    $mobile,
                    $email,
                    tbi_str($_POST['skills_experience'] ?? '', 4000),
                    tbi_str($_POST['type_of_business'] ?? '', 200),
                    tbi_str($_POST['organization_name'] ?? '', 200),
                    $product,
                    tbi_str($_POST['startup_year'] ?? '', 10),
                    tbi_str($_POST['why_entrepreneur'] ?? '', 8000),
                    $legal !== '' ? $legal : null,
                    $servicesJson,
                    tbi_str($_POST['team_details'] ?? '', 4000),
                    tbi_str($_POST['employees_fulltime'] ?? '', 20),
                    tbi_str($_POST['employees_parttime'] ?? '', 20),
                    tbi_str($_POST['employees_consultants'] ?? '', 20),
                    tbi_str($_POST['employees_org'] ?? '', 20),
                    tbi_str($_POST['promoter_name'] ?? '', 200),
                    tbi_str($_POST['promoter_qualification'] ?? '', 200),
                    tbi_str($_POST['promoter_designation'] ?? '', 200),
                    tbi_str($_POST['promoter_experience'] ?? '', 80),
                    tbi_str($_POST['promoter_communication_address'] ?? '', 2000),
                    tbi_str($_POST['promoter_permanent_address'] ?? '', 2000),
                    tbi_str($_POST['promoter_phone_res'] ?? '', 40),
                    tbi_str($_POST['promoter_phone_off'] ?? '', 40),
                    tbi_str($_POST['promoter_phone_mobile'] ?? '', 40),
                    tbi_str($_POST['promoter_email'] ?? '', 190),
                    tbi_str($_POST['promoter_fax'] ?? '', 40),
                    $place,
                    1,
                    $id,
                ]);

                $pdo->prepare('DELETE FROM education WHERE application_id = ?')->execute([$id]);
                $eduIns = $pdo->prepare(
                    'INSERT INTO education (application_id, class_course, college, branch, university_board, year_of_pass, percent_secured, sort_order)
                     VALUES (?,?,?,?,?,?,?,?)'
                );
                $courses = $_POST['edu_course'] ?? [];
                if (!is_array($courses)) {
                    $courses = [];
                }
                $n = count($courses);
                for ($i = 0; $i < $n; $i++) {
                    $row = [
                        tbi_str($courses[$i] ?? '', 160),
                        tbi_str(($_POST['edu_college'][$i] ?? ''), 200),
                        tbi_str(($_POST['edu_branch'][$i] ?? ''), 160),
                        tbi_str(($_POST['edu_board'][$i] ?? ''), 160),
                        tbi_str(($_POST['edu_year'][$i] ?? ''), 20),
                        tbi_str(($_POST['edu_percent'][$i] ?? ''), 20),
                    ];
                    if (implode('', $row) === '') {
                        continue;
                    }
                    $eduIns->execute(array_merge([$id], $row, [$i]));
                }

                $pdo->prepare('DELETE FROM project_costs WHERE application_id = ?')->execute([$id]);
                $costIns = $pdo->prepare(
                    'INSERT INTO project_costs (application_id, item_name, amount, sort_order) VALUES (?,?,?,?)'
                );
                $items = $_POST['cost_item'] ?? [];
                if (!is_array($items)) {
                    $items = [];
                }
                $cn = count($items);
                for ($i = 0; $i < $cn; $i++) {
                    $item = tbi_str($items[$i] ?? '', 200);
                    $amt = tbi_str(($_POST['cost_amount'][$i] ?? ''), 40);
                    if ($item === '' && $amt === '') {
                        continue;
                    }
                    $costIns->execute([$id, $item, $amt, $i]);
                }

                $pdo->prepare('DELETE FROM application_references WHERE application_id = ?')->execute([$id]);
                $refIns = $pdo->prepare(
                    'INSERT INTO application_references (application_id, ref_number, ref_name, designation, address, phone, email)
                     VALUES (?,?,?,?,?,?,?)'
                );
                for ($n = 1; $n <= 2; $n++) {
                    $refIns->execute([
                        $id,
                        $n,
                        tbi_str($_POST["ref{$n}_name"] ?? '', 200),
                        tbi_str($_POST["ref{$n}_designation"] ?? '', 160),
                        tbi_str($_POST["ref{$n}_address"] ?? '', 2000),
                        tbi_str($_POST["ref{$n}_phone"] ?? '', 40),
                        tbi_str($_POST["ref{$n}_email"] ?? '', 190),
                    ]);
                }

                $pdo->commit();

                try {
                    require_once dirname(__DIR__) . '/includes/generate_application_pdf.php';
                    tbi_generate_application_pdf($pdo, $id);
                } catch (Throwable $e) {
                    // Data saved; PDF can be regenerated later.
                }

                header('Location: view.php?id=' . $id . '&updated=1');
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollback();
                }
                $error = 'Could not save changes. Please try again.';
            }
        }
        $old = $_POST;
    }
} else {
    $old = admin_load_form($pdo, $id);
    if ($old === null) {
        http_response_code(404);
        echo 'Not found';
        exit;
    }
}

$selectedServices = [];
if (isset($old['services']) && is_array($old['services'])) {
    $selectedServices = $old['services'];
}
$eduCount = max(2, isset($old['edu_course']) && is_array($old['edu_course']) ? count($old['edu_course']) : 0);
$costCount = max(3, isset($old['cost_item']) && is_array($old['cost_item']) ? count($old['cost_item']) : 0);
$agreedChecked = !empty($old['agreed_rules']);
$token = tbi_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit <?php echo tbi_h($appNo); ?> | TBI admin</title>
    <link rel="stylesheet" href="../styles/main.css" />
    <script src="../scripts/admin-guard.js" defer></script>
  </head>
  <body>
    <header class="site-header">
      <div class="container site-header__inner">
        <a href="view.php?id=<?php echo $id; ?>">Back to view</a>
        <a href="index.php">All applications</a>
      </div>
    </header>
    <main class="section">
      <div class="container form-wrap">
        <header class="section__head">
          <p class="section__label">Admin</p>
          <h2>Edit <?php echo tbi_h($appNo); ?></h2>
          <p class="section__intro">Update stored registration data. Files are managed from the view page.</p>
        </header>

        <?php if ($error !== ''): ?>
          <p class="form-alert" role="alert"><?php echo tbi_h($error); ?></p>
        <?php endif; ?>

        <form class="app-form" method="post" novalidate>
          <input type="hidden" name="csrf" value="<?php echo tbi_h($token); ?>" />
          <input type="hidden" name="id" value="<?php echo $id; ?>" />

          <fieldset>
            <legend>Applicant</legend>
            <div class="form-grid">
              <label class="span-2">Name of the entrepreneur *
                <input name="entrepreneur_name" required maxlength="200" value="<?php echo admin_old($old, 'entrepreneur_name'); ?>" />
              </label>
              <label>Age
                <input name="age" type="number" min="16" max="99" value="<?php echo admin_old($old, 'age'); ?>" />
              </label>
              <label>Date of birth
                <input name="date_of_birth" type="date" value="<?php echo admin_old($old, 'date_of_birth'); ?>" />
              </label>
              <label class="span-2">Address for communication *
                <textarea name="communication_address" required rows="3"><?php echo admin_old($old, 'communication_address'); ?></textarea>
              </label>
              <label class="span-2">Permanent address *
                <textarea name="permanent_address" required rows="3"><?php echo admin_old($old, 'permanent_address'); ?></textarea>
              </label>
              <label>Phone (res)
                <input name="phone_res" maxlength="40" value="<?php echo admin_old($old, 'phone_res'); ?>" />
              </label>
              <label>Phone (office)
                <input name="phone_off" maxlength="40" value="<?php echo admin_old($old, 'phone_off'); ?>" />
              </label>
              <label>Mobile *
                <input name="phone_mobile" required maxlength="40" value="<?php echo admin_old($old, 'phone_mobile'); ?>" />
              </label>
              <label>Email *
                <input name="email" type="email" required maxlength="190" value="<?php echo admin_old($old, 'email'); ?>" />
              </label>
            </div>
          </fieldset>

          <fieldset>
            <legend>Educational qualification</legend>
            <div id="edu-rows" class="repeat-block">
              <?php for ($i = 0; $i < $eduCount; $i++): ?>
              <div class="repeat-row">
                <label>Class / course <input name="edu_course[]" maxlength="160" value="<?php echo admin_old_arr($old, 'edu_course', $i); ?>" /></label>
                <label>College / institution <input name="edu_college[]" maxlength="200" value="<?php echo admin_old_arr($old, 'edu_college', $i); ?>" /></label>
                <label>Branch <input name="edu_branch[]" maxlength="160" value="<?php echo admin_old_arr($old, 'edu_branch', $i); ?>" /></label>
                <label>University / board <input name="edu_board[]" maxlength="160" value="<?php echo admin_old_arr($old, 'edu_board', $i); ?>" /></label>
                <label>Year of pass <input name="edu_year[]" maxlength="20" value="<?php echo admin_old_arr($old, 'edu_year', $i); ?>" /></label>
                <label>% secured <input name="edu_percent[]" maxlength="20" value="<?php echo admin_old_arr($old, 'edu_percent', $i); ?>" /></label>
              </div>
              <?php endfor; ?>
            </div>
            <button type="button" class="btn btn--outline" data-add="edu">Add another qualification</button>
          </fieldset>

          <fieldset>
            <legend>Skills and business</legend>
            <div class="form-grid">
              <label class="span-2">Innovative skills &amp; experience
                <textarea name="skills_experience" rows="3"><?php echo admin_old($old, 'skills_experience'); ?></textarea>
              </label>
              <label>Type of business
                <input name="type_of_business" maxlength="200" value="<?php echo admin_old($old, 'type_of_business'); ?>" />
              </label>
              <label>Name of the organization
                <input name="organization_name" maxlength="200" value="<?php echo admin_old($old, 'organization_name'); ?>" />
              </label>
            </div>
          </fieldset>

          <fieldset>
            <legend>Product / venture</legend>
            <div class="form-grid">
              <label class="span-2">Brief description of product and business / service *
                <textarea name="product_description" required rows="5"><?php echo admin_old($old, 'product_description'); ?></textarea>
              </label>
              <label>Start-up year
                <input name="startup_year" maxlength="10" value="<?php echo admin_old($old, 'startup_year'); ?>" />
              </label>
              <label class="span-2">Why you want to become an entrepreneur
                <textarea name="why_entrepreneur" rows="5"><?php echo admin_old($old, 'why_entrepreneur'); ?></textarea>
              </label>
              <label>Legal position
                <select name="legal_position">
                  <option value="">Select</option>
                  <?php
                  foreach (['Proprietorship', 'Partnership', 'Corporation', 'Private'] as $lp) {
                      $sel = (($old['legal_position'] ?? '') === $lp) ? ' selected' : '';
                      echo '<option' . $sel . '>' . tbi_h($lp) . '</option>';
                  }
                  ?>
                </select>
              </label>
            </div>
          </fieldset>

          <fieldset>
            <legend>Services expected from SCSVMV-TBI</legend>
            <div class="check-grid">
              <?php
              foreach ($serviceOptions as $s) {
                  $checked = in_array($s, $selectedServices, true) ? ' checked' : '';
                  echo '<label class="check"><input type="checkbox" name="services[]" value="' . tbi_h($s) . '"' . $checked . ' /> ' . tbi_h($s) . '</label>';
              }
              ?>
            </div>
          </fieldset>

          <fieldset>
            <legend>Team</legend>
            <div class="form-grid">
              <label class="span-2">Details of your team
                <textarea name="team_details" rows="3"><?php echo admin_old($old, 'team_details'); ?></textarea>
              </label>
              <label>Resident employees — full-time
                <input name="employees_fulltime" maxlength="20" value="<?php echo admin_old($old, 'employees_fulltime'); ?>" />
              </label>
              <label>Part-time
                <input name="employees_parttime" maxlength="20" value="<?php echo admin_old($old, 'employees_parttime'); ?>" />
              </label>
              <label>Consultants
                <input name="employees_consultants" maxlength="20" value="<?php echo admin_old($old, 'employees_consultants'); ?>" />
              </label>
              <label>Employees in the organization
                <input name="employees_org" maxlength="20" value="<?php echo admin_old($old, 'employees_org'); ?>" />
              </label>
            </div>
          </fieldset>

          <fieldset>
            <legend>Promoter details</legend>
            <div class="form-grid">
              <label>Name of the promoter
                <input name="promoter_name" maxlength="200" value="<?php echo admin_old($old, 'promoter_name'); ?>" />
              </label>
              <label>Educational qualification
                <input name="promoter_qualification" maxlength="200" value="<?php echo admin_old($old, 'promoter_qualification'); ?>" />
              </label>
              <label>Designation
                <input name="promoter_designation" maxlength="200" value="<?php echo admin_old($old, 'promoter_designation'); ?>" />
              </label>
              <label>Years of experience
                <input name="promoter_experience" maxlength="80" value="<?php echo admin_old($old, 'promoter_experience'); ?>" />
              </label>
              <label class="span-2">Address for communication
                <textarea name="promoter_communication_address" rows="2"><?php echo admin_old($old, 'promoter_communication_address'); ?></textarea>
              </label>
              <label class="span-2">Permanent address
                <textarea name="promoter_permanent_address" rows="2"><?php echo admin_old($old, 'promoter_permanent_address'); ?></textarea>
              </label>
              <label>Phone (res)
                <input name="promoter_phone_res" maxlength="40" value="<?php echo admin_old($old, 'promoter_phone_res'); ?>" />
              </label>
              <label>Phone (office)
                <input name="promoter_phone_off" maxlength="40" value="<?php echo admin_old($old, 'promoter_phone_off'); ?>" />
              </label>
              <label>Mobile
                <input name="promoter_phone_mobile" maxlength="40" value="<?php echo admin_old($old, 'promoter_phone_mobile'); ?>" />
              </label>
              <label>Email
                <input name="promoter_email" type="email" maxlength="190" value="<?php echo admin_old($old, 'promoter_email'); ?>" />
              </label>
              <label>Fax
                <input name="promoter_fax" maxlength="40" value="<?php echo admin_old($old, 'promoter_fax'); ?>" />
              </label>
            </div>
          </fieldset>

          <fieldset>
            <legend>Estimated project cost</legend>
            <div id="cost-rows" class="repeat-block">
              <?php for ($i = 0; $i < $costCount; $i++): ?>
              <div class="repeat-row repeat-row--2">
                <label>Item <input name="cost_item[]" maxlength="200" value="<?php echo admin_old_arr($old, 'cost_item', $i); ?>" /></label>
                <label>Amount (₹) <input name="cost_amount[]" maxlength="40" value="<?php echo admin_old_arr($old, 'cost_amount', $i); ?>" /></label>
              </div>
              <?php endfor; ?>
            </div>
            <button type="button" class="btn btn--outline" data-add="cost">Add cost row</button>
          </fieldset>

          <fieldset>
            <legend>Reference 1</legend>
            <div class="form-grid">
              <label>Name <input name="ref1_name" maxlength="200" value="<?php echo admin_old($old, 'ref1_name'); ?>" /></label>
              <label>Designation <input name="ref1_designation" maxlength="160" value="<?php echo admin_old($old, 'ref1_designation'); ?>" /></label>
              <label class="span-2">Address <textarea name="ref1_address" rows="2"><?php echo admin_old($old, 'ref1_address'); ?></textarea></label>
              <label>Phone <input name="ref1_phone" maxlength="40" value="<?php echo admin_old($old, 'ref1_phone'); ?>" /></label>
              <label>Email <input name="ref1_email" type="email" maxlength="190" value="<?php echo admin_old($old, 'ref1_email'); ?>" /></label>
            </div>
          </fieldset>

          <fieldset>
            <legend>Reference 2</legend>
            <div class="form-grid">
              <label>Name <input name="ref2_name" maxlength="200" value="<?php echo admin_old($old, 'ref2_name'); ?>" /></label>
              <label>Designation <input name="ref2_designation" maxlength="160" value="<?php echo admin_old($old, 'ref2_designation'); ?>" /></label>
              <label class="span-2">Address <textarea name="ref2_address" rows="2"><?php echo admin_old($old, 'ref2_address'); ?></textarea></label>
              <label>Phone <input name="ref2_phone" maxlength="40" value="<?php echo admin_old($old, 'ref2_phone'); ?>" /></label>
              <label>Email <input name="ref2_email" type="email" maxlength="190" value="<?php echo admin_old($old, 'ref2_email'); ?>" /></label>
            </div>
          </fieldset>

          <fieldset>
            <legend>Declaration</legend>
            <div class="form-grid">
              <label>Place *
                <input name="place" required maxlength="120" value="<?php echo admin_old($old, 'place'); ?>" />
              </label>
            </div>
            <label class="check check--block">
              <input type="checkbox" name="agreed_rules" value="1" required<?php echo $agreedChecked ? ' checked' : ''; ?> />
              Applicant agreed to the rules and regulations. *
            </label>
          </fieldset>

          <div class="cta-row">
            <button type="submit" class="btn btn--solid">Save changes</button>
            <a class="btn btn--outline" href="view.php?id=<?php echo $id; ?>">Cancel</a>
          </div>
        </form>
      </div>
    </main>
    <template id="edu-tpl">
      <div class="repeat-row">
        <label>Class / course <input name="edu_course[]" maxlength="160" /></label>
        <label>College / institution <input name="edu_college[]" maxlength="200" /></label>
        <label>Branch <input name="edu_branch[]" maxlength="160" /></label>
        <label>University / board <input name="edu_board[]" maxlength="160" /></label>
        <label>Year of pass <input name="edu_year[]" maxlength="20" /></label>
        <label>% secured <input name="edu_percent[]" maxlength="20" /></label>
      </div>
    </template>
    <template id="cost-tpl">
      <div class="repeat-row repeat-row--2">
        <label>Item <input name="cost_item[]" maxlength="200" /></label>
        <label>Amount (₹) <input name="cost_amount[]" maxlength="40" /></label>
      </div>
    </template>
    <script>
      (function () {
        document.querySelectorAll("[data-add]").forEach(function (btn) {
          btn.addEventListener("click", function () {
            var kind = btn.getAttribute("data-add");
            var tpl = document.getElementById(kind + "-tpl");
            var host = document.getElementById(kind + "-rows");
            if (!tpl || !host) return;
            host.appendChild(tpl.content.cloneNode(true));
          });
        });
      })();
    </script>
  </body>
</html>
