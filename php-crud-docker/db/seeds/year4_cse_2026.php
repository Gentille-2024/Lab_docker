<?php
/*
 | Import Year 4 CSE students (2026-2027) from Year_4_CSE_2026-2027.xlsx
 | - first 10 students on the list (Active)
 | - Kelia Umutesi, No. 19 on the list (Suspended)
 |
 | Run:  docker compose exec web php db/seeds/year4_cse_2026.php
 | Safe to run more than once: existing registration numbers are skipped.
 */
declare(strict_types=1);

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        getenv('DB_HOST') ?: 'db', getenv('DB_PORT') ?: '3306', getenv('DB_NAME') ?: 'sms_db'),
    getenv('DB_USER') ?: 'sms_user',
    getenv('DB_PASS') ?: 'sms_pass',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// [student number, first name(s), surname, gender, status]
$students = [
    ['223016911', 'Benjamin', 'Tuyisenge', 'Male', 'Active'],
    ['223019061', 'Patrick', 'Musaza', 'Male', 'Active'],
    ['223019253', 'Patrick Straton', 'Mbabazi', 'Male', 'Active'],
    ['223021337', 'Lorraine', 'Mwiza Ndongozi', 'Female', 'Active'],
    ['223016263', 'Toussaint', 'Iradukunda', 'Male', 'Active'],
    ['223018552', 'Lucide Pascale', 'Isingizwe Mpuhwe', 'Female', 'Active'],
    ['223021200', 'Gentille', 'Tumukunde', 'Female', 'Active'],
    ['223020192', 'Paradise', 'Shema', 'Male', 'Active'],
    ['223014851', 'Ami Paradis', 'Ishimwe', 'Male', 'Active'],
    ['223011946', 'Joseph', 'Mugisha', 'Male', 'Active'],
    ['223012329', 'Kelia', 'Umutesi', 'Female', 'Suspended'],
];

$departmentId = $pdo->query("SELECT id FROM departments WHERE code = 'CSE'")->fetchColumn();
if (!$departmentId) {
    exit("CSE department not found. Create it first (code CSE).\n");
}

$exists = $pdo->prepare('SELECT COUNT(*) FROM students WHERE reg_number = ?');
$insert = $pdo->prepare(
    'INSERT INTO students (reg_number, first_name, last_name, email, gender, department_id, year_of_study, status)
     VALUES (?, ?, ?, ?, ?, ?, 4, ?)'
);

$added = 0;
foreach ($students as [$reg, $first, $last, $gender, $status]) {
    $exists->execute([$reg]);
    if ($exists->fetchColumn() > 0) {
        echo "skip   $reg  $first $last (already exists)\n";
        continue;
    }
    // The spreadsheet has no emails: a placeholder based on the student number is used
    $email = $reg . '@students.example.com';
    $insert->execute([$reg, $first, $last, $email, $gender, $departmentId, $status]);
    printf("added  %s  %-28s %s\n", $reg, "$first $last", $status);
    $added++;
}
echo "\nDone: $added student(s) added to Year 4 CSE.\n";
