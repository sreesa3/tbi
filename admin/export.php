<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
tbi_require_admin();

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_readable($autoload)) {
    http_response_code(500);
    echo 'PhpSpreadsheet is not installed. Run: composer install';
    exit;
}
require_once $autoload;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$pdo = tbi_pdo();
$apps = $pdo->query('SELECT * FROM applications ORDER BY id ASC')->fetchAll();

$maxEdu = 0;
$maxCost = 0;
$eduByApp = [];
$costByApp = [];
$refByApp = [];

if ($apps) {
    $ids = array_map(static fn(array $a): int => (int) $a['id'], $apps);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $eduSt = $pdo->prepare("SELECT * FROM education WHERE application_id IN ($placeholders) ORDER BY application_id, sort_order, id");
    $eduSt->execute($ids);
    foreach ($eduSt->fetchAll() as $row) {
        $aid = (int) $row['application_id'];
        $eduByApp[$aid][] = $row;
        $maxEdu = max($maxEdu, count($eduByApp[$aid]));
    }

    $costSt = $pdo->prepare("SELECT * FROM project_costs WHERE application_id IN ($placeholders) ORDER BY application_id, sort_order, id");
    $costSt->execute($ids);
    foreach ($costSt->fetchAll() as $row) {
        $aid = (int) $row['application_id'];
        $costByApp[$aid][] = $row;
        $maxCost = max($maxCost, count($costByApp[$aid]));
    }

    $refSt = $pdo->prepare("SELECT * FROM application_references WHERE application_id IN ($placeholders) ORDER BY application_id, ref_number, id");
    $refSt->execute($ids);
    foreach ($refSt->fetchAll() as $row) {
        $aid = (int) $row['application_id'];
        $n = (int) ($row['ref_number'] ?? 0);
        if ($n >= 1 && $n <= 2) {
            $refByApp[$aid][$n] = $row;
        }
    }
}

$maxEdu = max(1, $maxEdu);
$maxCost = max(1, $maxCost);

$headers = [
    'application_no',
    'id',
    'entrepreneur_name',
    'age',
    'date_of_birth',
    'communication_address',
    'permanent_address',
    'phone_res',
    'phone_off',
    'phone_mobile',
    'email',
    'skills_experience',
    'type_of_business',
    'organization_name',
    'product_description',
    'startup_year',
    'why_entrepreneur',
    'legal_position',
    'services_expected',
    'team_details',
    'employees_fulltime',
    'employees_parttime',
    'employees_consultants',
    'employees_org',
    'promoter_name',
    'promoter_qualification',
    'promoter_designation',
    'promoter_experience',
    'promoter_communication_address',
    'promoter_permanent_address',
    'promoter_phone_res',
    'promoter_phone_off',
    'promoter_phone_mobile',
    'promoter_email',
    'promoter_fax',
    'place',
    'agreed_rules',
    'ip_address',
    'created_at',
];

for ($i = 1; $i <= $maxEdu; $i++) {
    $headers[] = "edu{$i}_class_course";
    $headers[] = "edu{$i}_college";
    $headers[] = "edu{$i}_branch";
    $headers[] = "edu{$i}_university_board";
    $headers[] = "edu{$i}_year_of_pass";
    $headers[] = "edu{$i}_percent_secured";
}

for ($i = 1; $i <= $maxCost; $i++) {
    $headers[] = "cost{$i}_item";
    $headers[] = "cost{$i}_amount";
}

for ($n = 1; $n <= 2; $n++) {
    $headers[] = "ref{$n}_name";
    $headers[] = "ref{$n}_designation";
    $headers[] = "ref{$n}_address";
    $headers[] = "ref{$n}_phone";
    $headers[] = "ref{$n}_email";
}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Applications');
$sheet->fromArray($headers, null, 'A1');

$rowNum = 2;
foreach ($apps as $app) {
    $aid = (int) $app['id'];
    $row = [
        tbi_application_no($aid, (string) ($app['created_at'] ?? '')),
        $aid,
        (string) ($app['entrepreneur_name'] ?? ''),
        $app['age'] !== null ? (string) $app['age'] : '',
        (string) ($app['date_of_birth'] ?? ''),
        (string) ($app['communication_address'] ?? ''),
        (string) ($app['permanent_address'] ?? ''),
        (string) ($app['phone_res'] ?? ''),
        (string) ($app['phone_off'] ?? ''),
        (string) ($app['phone_mobile'] ?? ''),
        (string) ($app['email'] ?? ''),
        (string) ($app['skills_experience'] ?? ''),
        (string) ($app['type_of_business'] ?? ''),
        (string) ($app['organization_name'] ?? ''),
        (string) ($app['product_description'] ?? ''),
        (string) ($app['startup_year'] ?? ''),
        (string) ($app['why_entrepreneur'] ?? ''),
        (string) ($app['legal_position'] ?? ''),
        str_replace('|', '; ', (string) ($app['services_expected'] ?? '')),
        (string) ($app['team_details'] ?? ''),
        (string) ($app['employees_fulltime'] ?? ''),
        (string) ($app['employees_parttime'] ?? ''),
        (string) ($app['employees_consultants'] ?? ''),
        (string) ($app['employees_org'] ?? ''),
        (string) ($app['promoter_name'] ?? ''),
        (string) ($app['promoter_qualification'] ?? ''),
        (string) ($app['promoter_designation'] ?? ''),
        (string) ($app['promoter_experience'] ?? ''),
        (string) ($app['promoter_communication_address'] ?? ''),
        (string) ($app['promoter_permanent_address'] ?? ''),
        (string) ($app['promoter_phone_res'] ?? ''),
        (string) ($app['promoter_phone_off'] ?? ''),
        (string) ($app['promoter_phone_mobile'] ?? ''),
        (string) ($app['promoter_email'] ?? ''),
        (string) ($app['promoter_fax'] ?? ''),
        (string) ($app['place'] ?? ''),
        !empty($app['agreed_rules']) ? 'Yes' : 'No',
        (string) ($app['ip_address'] ?? ''),
        (string) ($app['created_at'] ?? ''),
    ];

    $eduRows = $eduByApp[$aid] ?? [];
    for ($i = 0; $i < $maxEdu; $i++) {
        $e = $eduRows[$i] ?? null;
        $row[] = $e ? (string) ($e['class_course'] ?? '') : '';
        $row[] = $e ? (string) ($e['college'] ?? '') : '';
        $row[] = $e ? (string) ($e['branch'] ?? '') : '';
        $row[] = $e ? (string) ($e['university_board'] ?? '') : '';
        $row[] = $e ? (string) ($e['year_of_pass'] ?? '') : '';
        $row[] = $e ? (string) ($e['percent_secured'] ?? '') : '';
    }

    $costRows = $costByApp[$aid] ?? [];
    for ($i = 0; $i < $maxCost; $i++) {
        $c = $costRows[$i] ?? null;
        $row[] = $c ? (string) ($c['item_name'] ?? '') : '';
        $row[] = $c ? (string) ($c['amount'] ?? '') : '';
    }

    for ($n = 1; $n <= 2; $n++) {
        $r = $refByApp[$aid][$n] ?? null;
        $row[] = $r ? (string) ($r['ref_name'] ?? '') : '';
        $row[] = $r ? (string) ($r['designation'] ?? '') : '';
        $row[] = $r ? (string) ($r['address'] ?? '') : '';
        $row[] = $r ? (string) ($r['phone'] ?? '') : '';
        $row[] = $r ? (string) ($r['email'] ?? '') : '';
    }

    $sheet->fromArray($row, null, 'A' . $rowNum);
    $rowNum++;
}

$sheet->freezePane('A2');
$sheet->getStyle('1:1')->getFont()->setBold(true);

$filename = 'tbi-applications-' . date('Ymd') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
