<?php
/**
 * Generates database/seed.sql: synthetic demo data for the Online Crime Reporting System.
 *
 *   php database/generate_seed.php            # writes database/seed.sql
 *
 * All people, phone numbers and e-mail addresses are invented (e-mails use the reserved
 * example.com / ocrs.test domains). Dates are stored relative to the day the SQL is
 * imported, so the statistics always cover the most recent 18 months.
 * The random generator is seeded, so the reports are the same every time.
 */

if (PHP_SAPI !== 'cli') {
    exit("Run from the command line.\n");
}

require dirname(__DIR__) . '/includes/constants.php';

mt_srand(2022);

const WEEKS = 78;          // about 18 months of history
const DEMO_ADMIN_PASSWORD = 'Admin@1234';
const DEMO_OFFICER_PASSWORD = 'Officer@1234';

function pick(array $items) { return $items[mt_rand(0, count($items) - 1)]; }

/** Pick a key from [key => weight]. */
function weighted(array $weights)
{
    $r = mt_rand() / mt_getrandmax() * array_sum($weights);
    foreach ($weights as $k => $w) {
        if (($r -= $w) <= 0) return $k;
    }
    return array_key_last($weights);
}

function chance(float $p): bool { return mt_rand() / mt_getrandmax() < $p; }

/** Log-normal sample with the given median (in the same unit). */
function lognormal(float $median, float $sigma): float
{
    $u1 = max(1e-9, mt_rand() / mt_getrandmax());
    $u2 = mt_rand() / mt_getrandmax();
    $z = sqrt(-2 * log($u1)) * cos(2 * M_PI * $u2);
    return $median * exp($sigma * $z);
}

function q($v): string
{
    if ($v === null) return 'NULL';
    if (is_int($v) || is_float($v)) return (string) $v;
    return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $v) . "'";
}

$firstMale = ['Rahim', 'Karim', 'Tanvir', 'Arif', 'Sakib', 'Imran', 'Nayeem', 'Fahim', 'Rakib', 'Hasan', 'Mahmud', 'Shuvo', 'Rafiq', 'Jubayer', 'Tamim', 'Sabbir', 'Rasel', 'Asif', 'Mehedi', 'Zahid'];
$firstFemale = ['Nusrat', 'Farzana', 'Sadia', 'Tahmina', 'Ayesha', 'Sumaiya', 'Rumana', 'Mitu', 'Shirin', 'Jannat', 'Lamia', 'Tania', 'Mahfuza', 'Sharmin', 'Nadia', 'Sabrina', 'Anika', 'Fatema', 'Rokeya', 'Ishrat'];
$lastNames = ['Rahman', 'Hossain', 'Islam', 'Ahmed', 'Chowdhury', 'Akter', 'Khan', 'Uddin', 'Sarker', 'Miah', 'Begum', 'Talukder', 'Bhuiyan', 'Siddique', 'Mollah', 'Haque', 'Karim', 'Biswas', 'Das', 'Roy'];

$places = [
    'Dhaka'      => ['Mirpur 10', 'Dhanmondi 27', 'Uttara Sector 7', 'Mohammadpur', 'Gulshan 1', 'Jatrabari', 'Tejgaon', 'Farmgate', 'Savar Bazar', 'Gazipur Chowrasta', 'Narayanganj Chashara', 'Motijheel'],
    'Chattogram' => ['Agrabad', 'GEC Circle', 'Panchlaish', 'Halishahar', 'Pahartali', "Cox's Bazar Kolatoli", 'Cumilla Kandirpar', 'Feni Trunk Road', 'Chawkbazar'],
    'Rajshahi'   => ['Shaheb Bazar', 'Laxmipur', 'Bogura Satmatha', 'Pabna Sadar', 'Natore Sadar', 'Chapainawabganj Sadar'],
    'Khulna'     => ['Sonadanga', 'Khalishpur', 'Daulatpur', 'Jashore Chowrasta', 'Kushtia Sadar', 'Satkhira Sadar'],
    'Barishal'   => ['Nathullabad', 'Band Road', 'Rupatoli', 'Patuakhali Sadar', 'Bhola Sadar'],
    'Sylhet'     => ['Zindabazar', 'Ambarkhana', 'Upashahar', 'Moulvibazar Sadar', 'Sunamganj Sadar', 'Habiganj Sadar'],
    'Rangpur'    => ['Jahaj Company Mor', 'Lalbag Rangpur', 'Dinajpur Sadar', 'Saidpur', 'Kurigram Sadar'],
    'Mymensingh' => ['Ganginar Par', 'Charpara', 'Jamalpur Sadar', 'Netrokona Sadar', 'Sherpur Sadar'],
];
$divisionWeight = ['Dhaka' => 34, 'Chattogram' => 20, 'Rajshahi' => 10, 'Khulna' => 10, 'Rangpur' => 7, 'Sylhet' => 7, 'Mymensingh' => 6, 'Barishal' => 6];
$categoryWeight = ['general_crime' => 30, 'lost_item' => 24, 'cyber_crime' => 12, 'missing_vehicle' => 10, 'missing_person' => 8, 'other' => 14];
// Median days to resolve, by category.
$resolveMedian = ['general_crime' => 9, 'lost_item' => 12, 'cyber_crime' => 16, 'missing_vehicle' => 14, 'missing_person' => 5, 'other' => 4];

$items = ['mobile phone', 'wallet with NID card', 'laptop bag', 'passport', 'gold chain', 'motorbike helmet', 'driving licence', 'handbag'];
$vehicles = ['motorcycle (Bajaj Pulsar)', 'motorcycle (Honda Livo)', 'CNG auto-rickshaw', 'private car (Toyota Axio)', 'bicycle', 'microbus (Toyota Hiace)', 'easy-bike'];
$templates = [
    'general_crime' => [
        ['Mobile phone snatched near {place}', 'Two men on a motorcycle snatched my phone near {place} around {time}. One wore a black helmet. I could not see the number plate clearly.'],
        ['House burglary in {place}', 'Our flat in {place} was broken into while we were away. Cash and jewellery were taken. The main door lock was broken.'],
        ['Extortion demand from local group', 'A group of young men demanded money from my shop in {place} and threatened me when I refused. They said they would return next week.'],
        ['Pickpocketing on a bus to {place}', 'My wallet was taken from my pocket on a crowded bus going to {place}. It had cash and my NID card.'],
        ['Physical assault at {place}', 'I was attacked by two people after an argument at {place}. I have minor injuries and the medical papers from the local hospital.'],
        ['Fraud by a fake job agency', 'An agency in {place} took 50,000 taka promising an overseas job and then closed its office. Several other people were cheated.'],
    ],
    'lost_item' => [
        ['Lost {item} in {place}', 'I lost my {item} somewhere around {place} on the way home. If anyone hands it in, please contact me.'],
        ['{item} left in a rickshaw', 'I left my {item} in a rickshaw near {place}. I need it back because it contains important documents.'],
        ['Missing {item} after a wedding event', 'My {item} went missing at a community centre in {place} during a wedding programme.'],
    ],
    'cyber_crime' => [
        ['Facebook account hacked', 'My Facebook account was hacked and the person is asking my friends for money through Messenger. I cannot recover the account.'],
        ['Mobile banking fraud call', 'I received a call claiming to be from a mobile financial service. They asked for my PIN and 18,000 taka was withdrawn from my account.'],
        ['Fake online shop did not deliver', 'I paid in advance to a Facebook page selling electronics. The product was never delivered and the page blocked me.'],
        ['Harassment through fake profile', 'Someone created a fake profile with my photos and is sending offensive messages to my contacts.'],
    ],
    'missing_vehicle' => [
        ['{vehicle} stolen from {place}', 'My {vehicle} was stolen from in front of my house in {place} at night. The registration papers are with me.'],
        ['{vehicle} missing from parking', 'I parked my {vehicle} near the market in {place} and it was gone when I returned an hour later.'],
        ['Recovered {vehicle} found abandoned', 'A {vehicle} has been left in our lane in {place} for five days. Nobody knows the owner.'],
    ],
    'missing_person' => [
        ['Teenage son has not returned home', 'My 15-year-old son left for school in {place} and has not come back. He was wearing a white school uniform.'],
        ['Elderly father missing in {place}', 'My father, 72, has memory problems and walked out of the house in {place} this morning. He wears glasses and a grey panjabi.'],
        ['Domestic worker missing', 'A domestic worker in our household in {place} has been missing for two days. Her family in the village has not heard from her.'],
        ['Found a lost child at {place}', 'We found a child of about six years old crying alone at {place}. The child is safe with us now.'],
    ],
    'other' => [
        ['Road accident at {place}', 'A bus hit a rickshaw at {place}. The rickshaw puller was injured and taken to hospital. The bus left the scene.'],
        ['Noise and disturbance at night', 'Loud music and fighting every night after midnight from a building in {place}. Residents cannot sleep.'],
        ['Illegal gas connection fire risk', 'Shops in {place} use illegal gas lines and there was a small fire yesterday. It is a danger to everyone.'],
        ['Suspicious activity near school', 'Unknown people gather near the school gate in {place} every afternoon and approach students.'],
    ],
];
$notes = [
    'in_progress' => ['Case taken up. Statement of the complainant recorded.', 'Officer visited the location and collected information from witnesses.',
        'CCTV footage from nearby shops has been requested.', 'Contacted the complainant for more details.', 'Forwarded to the cyber crime unit for technical analysis.'],
    'resolved'    => [
        'general_crime'   => ['Suspect identified and arrested. Recovered items handed back to the owner.', 'Accused arrested and a case filed under the Penal Code.',
                              'Issue resolved after mediation; both parties signed an agreement.'],
        'lost_item'       => ['The item was found and returned to the complainant.', 'Item handed in at the station and collected by the owner.'],
        'cyber_crime'     => ['Account recovered with the help of the platform; complainant advised on security.', 'Fraudulent number traced and the amount partly recovered.',
                              'Fake profile removed after a request to the platform.'],
        'missing_vehicle' => ['Vehicle recovered and returned after verification of papers.', 'Owner traced and the vehicle handed over.'],
        'missing_person'  => ['Person found safe and reunited with the family.', 'Child handed over to the parents after verification.'],
        'other'           => ['Issue resolved after mediation; both parties signed an agreement.', 'Matter referred to the city corporation and resolved.',
                              'Patrol increased in the area; no further complaints received.'],
    ],
    'rejected'    => ['Duplicate of an earlier report. Merged with the original case.', 'Not enough information to proceed and the complainant could not be reached.',
        'Matter is civil in nature. Complainant advised to approach the court.'],
];

// ---- Officers --------------------------------------------------------------------------
$officers = [];
$officers[] = ['Admin', 'User', 'admin@ocrs.test', '01700000001', 'ADM-0001', 'Police Headquarters', 'Dhaka', 'male', 'AB+', 'admin', 1, DEMO_ADMIN_PASSWORD];
$officerByDivision = [];
$badge = 1001;
foreach (DIVISIONS as $div) {
    $n = $div === 'Dhaka' ? 3 : ($div === 'Chattogram' ? 2 : 1);
    for ($i = 0; $i < $n; $i++) {
        $female = chance(0.4);
        $fn = pick($female ? $firstFemale : $firstMale);
        $ln = pick($lastNames);
        $email = strtolower($fn . '.' . $ln) . '@ocrs.test';
        while (in_array($email, array_column($officers, 2), true)) {
            $email = strtolower($fn . '.' . $ln . mt_rand(2, 99)) . '@ocrs.test';
        }
        $officers[] = [$fn, $ln, $email, '017' . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT), 'BP-' . $badge++,
            pick($places[$div]) . ' Police Station', $div, $female ? 'female' : 'male', pick(BLOOD_GROUPS), 'officer', 1, DEMO_OFFICER_PASSWORD];
        $officerByDivision[$div][] = count($officers);
    }
}
// The demo officer account named in the README.
$officers[1][2] = 'officer@ocrs.test';
// Two sign-ups waiting for approval.
foreach ([['Rashed', 'Kabir', 'Sylhet'], ['Tasnim', 'Ara', 'Khulna']] as [$fn, $ln, $div]) {
    $officers[] = [$fn, $ln, strtolower($fn . '.' . $ln) . '@ocrs.test', '018' . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
        'BP-' . $badge++, pick($places[$div]) . ' Police Station', $div, $fn === 'Tasnim' ? 'female' : 'male', null, 'officer', 0, DEMO_OFFICER_PASSWORD];
}

// ---- Reports ---------------------------------------------------------------------------
$hourWeight = [1, 1, 1, 1, 1, 1, 2, 3, 5, 7, 9, 10, 9, 8, 8, 8, 9, 10, 12, 13, 12, 9, 6, 3];
$dayWeight = [10, 10, 10, 10, 8, 9, 11]; // Mon..Sun (Friday is the weekly holiday)
$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$reports = [];
$updates = [];
$usedRefs = [];

for ($w = WEEKS - 1; $w >= 0; $w--) {
    $progress = 1 - $w / WEEKS;                                   // 0 = oldest week, 1 = this week
    $season = 1 + 0.18 * sin(2 * M_PI * ($progress * WEEKS / 52)); // mild yearly cycle
    $count = (int) round((7 + 8 * $progress) * $season + mt_rand(-2, 2));
    for ($k = 0; $k < $count; $k++) {
        $cw = $categoryWeight;
        $cw['cyber_crime'] *= 0.6 + 1.2 * $progress;               // cyber crime grows over time
        $category = weighted($cw);
        $division = weighted($divisionWeight);
        $place = pick($places[$division]);
        $wd = weighted($dayWeight);
        $hour = weighted($hourWeight);
        $tod = sprintf('%02d:%02d:%02d', $hour, mt_rand(0, 59), mt_rand(0, 59));

        [$title, $desc] = pick($templates[$category]);
        $repl = ['{place}' => $place, '{item}' => pick($items), '{vehicle}' => pick($vehicles), '{time}' => sprintf('%d:%02d %s', ($hour % 12) ?: 12, mt_rand(0, 59), $hour < 12 ? 'AM' : 'PM')];
        $title = ucfirst(strtr($title, $repl));
        $desc = strtr($desc, $repl);

        do {
            $ref = 'OCR-';
            for ($i = 0; $i < 8; $i++) $ref .= $alphabet[mt_rand(0, strlen($alphabet) - 1)];
        } while (isset($usedRefs[$ref]));
        $usedRefs[$ref] = true;

        $anon = chance($category === 'cyber_crime' || $category === 'other' ? 0.18 : 0.08);
        $female = chance(0.42);
        $fn = pick($female ? $firstFemale : $firstMale);
        $ln = pick($lastNames);

        // Status depends on the report's age and on how long the category usually takes.
        $ageDays = 7 * $w + 3;
        $durDays = max(0.2, lognormal($resolveMedian[$category], 0.65));
        $status = 'pending';
        $durMin = null;
        if ($w >= 1 && $durDays < 7 * $w - 1) {
            $status = chance(0.86) ? 'resolved' : 'rejected';
            if ($status === 'rejected') $durDays = min($durDays, mt_rand(1, 6) + mt_rand() / mt_getrandmax());
            $durMin = (int) round($durDays * 1440);
        } elseif ($ageDays > 4 || chance(0.35)) {
            $status = 'in_progress';
        }

        $officerId = null;
        if ($status !== 'pending' || chance(0.35)) {
            $officerId = pick($officerByDivision[$division]);
        }

        $id = count($reports) + 1;
        $reports[] = [
            'id' => $id, 'ref' => $ref, 'category' => $category, 'title' => $title, 'description' => $desc,
            'incident_lag' => $category === 'missing_person' ? 0 : weighted([0 => 6, 1 => 3, 2 => 1, 4 => 1]),
            'division' => $division, 'location' => $place, 'anon' => $anon ? 1 : 0,
            'name' => $anon ? null : "$fn $ln", 'gender' => $anon ? null : ($female ? 'female' : 'male'),
            'phone' => $anon ? null : '01' . mt_rand(3, 9) . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
            'email' => (!$anon && chance(0.5)) ? strtolower($fn . '.' . $ln . mt_rand(1, 99)) . '@example.com' : null,
            'nid' => (!$anon && chance(0.4)) ? (string) mt_rand(1000000000, 9999999999) : null,
            'status' => $status, 'officer' => $officerId, 'w' => $w, 'wd' => $wd, 'tod' => $tod, 'dur' => $durMin,
        ];

        // Timeline: received, taken up, closed.
        $updates[] = [$id, null, 'pending', 'Report received. It will be reviewed by an officer.', 1, 0];
        if ($status !== 'pending') {
            $start = $durMin !== null ? (int) ($durMin * (0.08 + 0.2 * mt_rand() / mt_getrandmax())) : mt_rand(60, 60 * 24 * min(6, max(1, $ageDays - 1)));
            $updates[] = [$id, $officerId, 'in_progress', pick($notes['in_progress']), 1, $start];
            if (chance(0.4)) {
                $mid = $durMin !== null ? (int) ($durMin * 0.6) : $start + mt_rand(60, 3000);
                $updates[] = [$id, $officerId, 'in_progress', pick($notes['in_progress']), chance(0.5) ? 1 : 0, $mid];
            }
            if ($durMin !== null) {
                $note = $status === 'resolved' ? pick($notes['resolved'][$category]) : pick($notes['rejected']);
                $updates[] = [$id, $officerId, $status, $note, 1, $durMin];
            }
        }
    }
}

// ---- Write SQL -------------------------------------------------------------------------
$out = [];
$out[] = '-- Demo data for the Online Crime Reporting System. Generated by database/generate_seed.php.';
$out[] = '-- Every person, phone number and e-mail address in this file is invented.';
$out[] = '-- Dates are relative to the day of import, so the dashboards always show recent activity.';
$out[] = '-- Demo logins: admin@ocrs.test / ' . DEMO_ADMIN_PASSWORD . '   officer@ocrs.test / ' . DEMO_OFFICER_PASSWORD;
$out[] = '';
$out[] = 'USE `ocrs`;';
$out[] = 'SET FOREIGN_KEY_CHECKS = 0;';
$out[] = 'TRUNCATE TABLE `report_updates`;';
$out[] = 'TRUNCATE TABLE `reports`;';
$out[] = 'TRUNCATE TABLE `officers`;';
$out[] = 'SET FOREIGN_KEY_CHECKS = 1;';
$out[] = '';

$rows = [];
foreach ($officers as $i => $o) {
    [$fn, $ln, $email, $phone, $b, $station, $div, $g, $bg, $role, $active, $pw] = $o;
    $rows[] = '(' . implode(', ', [$i + 1, q($fn), q($ln), q($email), q($phone), q($b), q($station), q($div), q($g), q($bg),
        q(password_hash($pw, PASSWORD_DEFAULT)), q($role), $active,
        $active ? 'DATE_SUB(NOW(), INTERVAL ' . mt_rand(400, 560) . ' DAY)' : 'DATE_SUB(NOW(), INTERVAL ' . mt_rand(1, 4) . ' DAY)',
        $active ? 'DATE_SUB(NOW(), INTERVAL ' . mt_rand(30, 4000) . ' MINUTE)' : 'NULL']) . ')';
}
$out[] = 'INSERT INTO `officers` (`id`, `first_name`, `last_name`, `email`, `phone`, `badge_no`, `station`, `division`, `gender`, `blood_group`, `password_hash`, `role`, `is_active`, `created_at`, `last_login_at`) VALUES';
$out[] = implode(",\n", $rows) . ';';
$out[] = '';

$out[] = '-- Staging tables hold the generated values; the final INSERT turns week/day/time offsets into dates.';
$out[] = 'DROP TEMPORARY TABLE IF EXISTS `seed_reports`;';
$out[] = 'CREATE TEMPORARY TABLE `seed_reports` (`id` INT, `ref` CHAR(12), `category` VARCHAR(20), `title` VARCHAR(150), `description` TEXT, `incident_lag` INT, `division` VARCHAR(20), `location` VARCHAR(255), `anon` TINYINT, `name` VARCHAR(120), `gender` VARCHAR(10), `phone` VARCHAR(20), `email` VARCHAR(120), `nid` VARCHAR(20), `status` VARCHAR(15), `officer` INT, `w` INT, `wd` INT, `tod` TIME, `dur` INT);';
foreach (array_chunk($reports, 200) as $chunk) {
    $vals = array_map(static fn($r) => '(' . implode(', ', [
        $r['id'], q($r['ref']), q($r['category']), q($r['title']), q($r['description']), $r['incident_lag'], q($r['division']),
        q($r['location']), $r['anon'], q($r['name']), q($r['gender']), q($r['phone']), q($r['email']), q($r['nid']),
        q($r['status']), $r['officer'] ?? 'NULL', $r['w'], $r['wd'], q($r['tod']), $r['dur'] ?? 'NULL',
    ]) . ')', $chunk);
    $out[] = 'INSERT INTO `seed_reports` VALUES' . "\n" . implode(",\n", $vals) . ';';
}
$out[] = '';
$out[] = 'INSERT INTO `reports` (`id`, `reference_code`, `category`, `title`, `description`, `incident_date`, `division`, `location`, `is_anonymous`, `reporter_name`, `reporter_gender`, `reporter_phone`, `reporter_email`, `reporter_nid`, `status`, `assigned_officer_id`, `created_at`, `updated_at`, `closed_at`)';
$out[] = 'SELECT `id`, `ref`, `category`, `title`, `description`, DATE_SUB(DATE(`c`), INTERVAL `incident_lag` DAY), `division`, `location`, `anon`, `name`, `gender`, `phone`, `email`, `nid`, `status`, `officer`, `c`,';
$out[] = '       LEAST(NOW(), IF(`dur` IS NULL, `c`, DATE_ADD(`c`, INTERVAL `dur` MINUTE))), IF(`dur` IS NULL, NULL, LEAST(NOW(), DATE_ADD(`c`, INTERVAL `dur` MINUTE)))';
$out[] = 'FROM (SELECT s.*, LEAST(TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL (7 * `w` + MOD(WEEKDAY(CURDATE()) - `wd` + 7, 7)) DAY), `tod`), DATE_SUB(NOW(), INTERVAL 10 MINUTE)) AS `c` FROM `seed_reports` s) x;';
$out[] = '';

$out[] = 'DROP TEMPORARY TABLE IF EXISTS `seed_updates`;';
$out[] = 'CREATE TEMPORARY TABLE `seed_updates` (`report_id` INT, `officer_id` INT, `status` VARCHAR(15), `note` TEXT, `is_public` TINYINT, `offset_min` INT);';
foreach (array_chunk($updates, 300) as $chunk) {
    $vals = array_map(static fn($u) => '(' . implode(', ', [$u[0], $u[1] ?? 'NULL', q($u[2]), q($u[3]), $u[4], $u[5]]) . ')', $chunk);
    $out[] = 'INSERT INTO `seed_updates` VALUES' . "\n" . implode(",\n", $vals) . ';';
}
$out[] = 'INSERT INTO `report_updates` (`report_id`, `officer_id`, `status`, `note`, `is_public`, `created_at`)';
$out[] = 'SELECT u.`report_id`, u.`officer_id`, u.`status`, u.`note`, u.`is_public`, LEAST(NOW(), DATE_ADD(r.`created_at`, INTERVAL u.`offset_min` MINUTE))';
$out[] = 'FROM `seed_updates` u JOIN `reports` r ON r.`id` = u.`report_id` ORDER BY u.`report_id`, u.`offset_min`;';
$out[] = '';
$out[] = '-- Keep updated_at consistent with the latest timeline entry of open cases.';
$out[] = 'UPDATE `reports` r JOIN (SELECT `report_id`, MAX(`created_at`) AS m FROM `report_updates` GROUP BY `report_id`) t ON t.`report_id` = r.`id` SET r.`updated_at` = t.m WHERE r.`closed_at` IS NULL;';
$out[] = 'DROP TEMPORARY TABLE `seed_reports`;';
$out[] = 'DROP TEMPORARY TABLE `seed_updates`;';

file_put_contents(__DIR__ . '/seed.sql', implode("\n", $out) . "\n");
fprintf(STDOUT, "Wrote database/seed.sql: %d officers, %d reports, %d timeline entries.\n", count($officers), count($reports), count($updates));
