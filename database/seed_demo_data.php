<?php
/**
 * AgriAssist - Idempotent Realistic Demo Data Seeder (Faculty Feedback)
 *
 * CLI Usage:
 *   php database/seed_demo_data.php
 *   php database/seed_demo_data.php --rollback
 *
 * Web Usage (Localhost + Authenticated Admin + POST CSRF only):
 *   Never accessible publicly or via unauthenticated GET.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/config/db.php';

if (PHP_SAPI !== 'cli') {
    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
        http_response_code(403);
        exit('403 Forbidden: Localhost access only.');
    }
    require_once dirname(__DIR__) . '/includes/role_check.php';
    requireRole('admin');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('405 Method Not Allowed: Use CLI or authenticated POST.');
    }
    requireValidCsrf(false);
}

$pdo = getDBConnection();
if (!$pdo instanceof PDO) {
    fwrite(STDERR, "Database connection failed.\n");
    exit(1);
}

$isRollback = (PHP_SAPI === 'cli' && in_array('--rollback', $argv ?? [], true))
    || (PHP_SAPI !== 'cli' && ($_POST['mode'] ?? '') === 'rollback');

function rollbackDemoData(PDO $pdo): void
{
    $pdo->beginTransaction();
    try {
        $demoUsers = $pdo->query("SELECT user_id FROM users WHERE email LIKE 'demo.%@agriassist.example'")->fetchAll(PDO::FETCH_COLUMN);
        $demoCases = $pdo->query("SELECT case_id FROM crop_cases WHERE case_number LIKE 'AG-DEMO-%'")->fetchAll(PDO::FETCH_COLUMN);
        $demoInqs  = $pdo->query("SELECT inquiry_id FROM inquiries WHERE inquiry_number LIKE 'INQ-DEMO-%'")->fetchAll(PDO::FETCH_COLUMN);
        $demoBlogs = $pdo->query("SELECT blog_id FROM blogs WHERE slug LIKE 'demo-%'")->fetchAll(PDO::FETCH_COLUMN);
        $demoEqs   = $pdo->query("SELECT equipment_id FROM equipment WHERE equipment_name LIKE '[DEMO]%'")->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($demoUsers)) {
            $uIn = implode(',', array_map('intval', $demoUsers));
            $pdo->exec("DELETE FROM notifications WHERE user_id IN ({$uIn})");
            $pdo->exec("DELETE FROM forum_post_reports WHERE reported_by IN ({$uIn})");
            $pdo->exec("DELETE FROM forum_likes WHERE user_id IN ({$uIn})");
            $pdo->exec("DELETE FROM forum_comments WHERE user_id IN ({$uIn})");
            $pdo->exec("DELETE FROM forum_post_images WHERE post_id IN (SELECT post_id FROM forum_posts WHERE user_id IN ({$uIn}))");
            $pdo->exec("DELETE FROM forum_posts WHERE user_id IN ({$uIn})");
        }

        if (!empty($demoBlogs)) {
            $bIn = implode(',', array_map('intval', $demoBlogs));
            $pdo->exec("DELETE FROM blog_views WHERE blog_id IN ({$bIn})");
            $pdo->exec("DELETE FROM blog_bookmarks WHERE blog_id IN ({$bIn})");
            $pdo->exec("DELETE FROM blog_status_history WHERE blog_id IN ({$bIn})");
            $pdo->exec("DELETE FROM blogs WHERE blog_id IN ({$bIn})");
        }

        if (!empty($demoInqs)) {
            $iIn = implode(',', array_map('intval', $demoInqs));
            $pdo->exec("DELETE FROM inquiry_status_history WHERE inquiry_id IN ({$iIn})");
            $pdo->exec("DELETE FROM inquiry_replies WHERE inquiry_id IN ({$iIn})");
            $pdo->exec("DELETE FROM inquiry_assignments WHERE inquiry_id IN ({$iIn})");
            $pdo->exec("DELETE FROM inquiries WHERE inquiry_id IN ({$iIn})");
        }

        if (!empty($demoCases)) {
            $cIn = implode(',', array_map('intval', $demoCases));
            $pdo->exec("DELETE FROM case_responses WHERE case_id IN ({$cIn})");
            $pdo->exec("DELETE FROM case_assignments WHERE case_id IN ({$cIn})");
            $pdo->exec("DELETE FROM crop_case_messages WHERE case_id IN ({$cIn})");
            $pdo->exec("DELETE FROM crop_case_status_history WHERE case_id IN ({$cIn})");
            $pdo->exec("DELETE FROM case_priority_logs WHERE case_id IN ({$cIn})");
            $pdo->exec("DELETE FROM case_images WHERE case_id IN ({$cIn})");
            $pdo->exec("DELETE FROM crop_cases WHERE case_id IN ({$cIn})");
        }

        if (!empty($demoEqs)) {
            $eIn = implode(',', array_map('intval', $demoEqs));
            $pdo->exec("DELETE FROM reviews WHERE equipment_id IN ({$eIn})");
            $pdo->exec("DELETE FROM refunds WHERE booking_id IN (SELECT booking_id FROM equipment_bookings WHERE equipment_id IN ({$eIn}))");
            $pdo->exec("DELETE FROM payment_status_history WHERE payment_id IN (SELECT payment_id FROM payments WHERE booking_id IN (SELECT booking_id FROM equipment_bookings WHERE equipment_id IN ({$eIn})))");
            $pdo->exec("DELETE FROM payments WHERE booking_id IN (SELECT booking_id FROM equipment_bookings WHERE equipment_id IN ({$eIn}))");
            $pdo->exec("DELETE FROM equipment_bookings WHERE equipment_id IN ({$eIn})");
            $pdo->exec("DELETE FROM equipment_availability WHERE equipment_id IN ({$eIn})");
            $pdo->exec("DELETE FROM equipment_images WHERE equipment_id IN ({$eIn})");
            $pdo->exec("DELETE FROM equipment WHERE equipment_id IN ({$eIn})");
        }

        if (!empty($demoUsers)) {
            $uIn = implode(',', array_map('intval', $demoUsers));
            $pdo->exec("DELETE FROM farmer_profiles WHERE farmer_id IN ({$uIn})");
            $pdo->exec("DELETE FROM expert_profiles WHERE expert_id IN ({$uIn})");
            $pdo->exec("DELETE FROM owner_profiles WHERE owner_id IN ({$uIn})");
            $pdo->exec("DELETE FROM admin_audit_logs WHERE target_user_id IN ({$uIn})");
            $pdo->exec("DELETE FROM users WHERE user_id IN ({$uIn})");
        }

        $pdo->commit();
        echo "Demo rollback completed cleanly. Existing non-demo records preserved.\n";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        fwrite(STDERR, "Rollback error: " . $e->getMessage() . "\n");
        exit(1);
    }
}

if ($isRollback) {
    rollbackDemoData($pdo);
    exit(0);
}

// Idempotency guard: if demo farmers already exist, skip without duplicating
$alreadySeeded = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE email = 'demo.farmer1@agriassist.example'")->fetchColumn();
if ($alreadySeeded > 0) {
    echo "Demo data is already seeded (demo.farmer1@agriassist.example exists). Skipping duplicate insertion.\n";
    exit(0);
}

$demoPassHash = password_hash('Demo@2026', PASSWORD_DEFAULT);
$districts = ['Anand', 'Vadodara', 'Surat', 'Rajkot', 'Mehsana', 'Junagadh'];

$farmerNames = [
    'Rameshbhai Patel', 'Sureshbhai Desai', 'Maheshbhai Chaudhary', 'Kantibhai Prajapati',
    'Dineshbhai Parmar', 'Nitinbhai Solanki', 'Bhaveshbhai Rathod', 'Prakashbhai Gohil',
    'Jigneshbhai Chauhan', 'HarishbhaiJadeja', 'Ashokbhai Vaghela', 'Mukeshbhai Makwana',
    'Kishorebhai Barot', 'Vinodbhai Mehta', 'Rajeshbhai Trivedi', 'Pareshbhai Joshi',
    'Hiteshbhai Panchal', 'Kamleshbhai Rabari',
];
$expertNames = [
    'Dr. Arvindbhai Shah', 'Dr. Meenaben Kulkarni', 'Dr. Nileshbhai Patel',
    'Dr. Kavita Sharma', 'Dr. Vivek Joshi', 'Dr. Sneha Deshmukh',
];
$ownerNames = [
    'Vikrambhai Agro Rentals', 'Shakti Farm Machinery', 'Kisan Tractor Kendra',
    'Patel Agri Implements', 'Saurashtra Harvester Hub', 'Narmada Agri Equipments',
];

$counts = [
    'farmers' => 0, 'experts' => 0, 'owners' => 0, 'equipment' => 0,
    'crop_cases' => 0, 'bookings' => 0, 'payments' => 0, 'refunds' => 0,
    'reviews' => 0, 'forum_posts' => 0, 'blogs' => 0, 'inquiries' => 0, 'notifications' => 0,
];

try {
    $pdo->beginTransaction();

    $insUser = $pdo->prepare(
        'INSERT INTO users (full_name, email, phone, password, role, status, email_verified_at, approval_status, created_at)
         VALUES (:name, :email, :phone, :pass, :role, :st, NOW(), :app, DATE_SUB(NOW(), INTERVAL :days DAY))'
    );

    // 1. Seed 18 Farmers
    $farmerIds = [];
    foreach ($farmerNames as $i => $name) {
        $n = $i + 1;
        $dist = $districts[$i % count($districts)];
        $insUser->execute([
            ':name'  => str_replace('HarishbhaiJadeja', 'Harishbhai Jadeja', $name),
            ':email' => "demo.farmer{$n}@agriassist.example",
            ':phone' => '9825010' . str_pad((string) $n, 3, '0', STR_PAD_LEFT),
            ':pass'  => $demoPassHash,
            ':role'  => 'farmer',
            ':st'    => 'active',
            ':app'   => 'not_required',
            ':days'  => ($n * 3) % 90,
        ]);
        $uid = (int) $pdo->lastInsertId();
        $farmerIds[] = $uid;
        $counts['farmers']++;

        $pdo->prepare(
            'INSERT INTO farmer_profiles (farmer_id, address, state, district, village, farm_name, farm_size, farm_unit, soil_type, primary_crops, farming_experience, short_intro)
             VALUES (?, ?, "Gujarat", ?, ?, ?, ?, "acre", "Loamy", "Wheat, Cotton, Groundnut", ?, "Demo farmer profile for presentation.")'
        )->execute([$uid, "Plot {$n}, Main Road", $dist, "Village {$n}", "Green Acres {$n}", 4.5 + ($n % 6), 5 + ($n % 15)]);
    }

    // 2. Seed 6 Experts (5 approved + active, 1 pending_approval)
    $expertIds = [];
    $specs = ['Plant Pathology', 'Soil Science', 'Entomology', 'Agronomy', 'Horticulture', 'Irrigation'];
    foreach ($expertNames as $i => $name) {
        $n = $i + 1;
        $isPending = ($n === 6);
        $insUser->execute([
            ':name'  => $name,
            ':email' => "demo.expert{$n}@agriassist.example",
            ':phone' => '9825020' . str_pad((string) $n, 3, '0', STR_PAD_LEFT),
            ':pass'  => $demoPassHash,
            ':role'  => 'expert',
            ':st'    => $isPending ? 'pending_approval' : 'active',
            ':app'   => $isPending ? 'pending' : 'approved',
            ':days'  => $n * 5,
        ]);
        $uid = (int) $pdo->lastInsertId();
        if (!$isPending) {
            $expertIds[] = $uid;
        }
        $counts['experts']++;

        $pdo->prepare(
            'INSERT INTO expert_profiles (expert_id, qualification, specialization, experience_years, district, address, expertise_description, institution, verification_status)
             VALUES (?, "Ph.D. / M.Sc. Agriculture", ?, ?, ?, "Krishi Bhavan Road", "Advisory specialist for regional crops.", "Anand Agricultural University", ?)'
        )->execute([$uid, $specs[$i], 6 + $n, $districts[$i % count($districts)], $isPending ? 'pending' : 'verified']);
    }

    // 3. Seed 6 Equipment Owners (5 approved + active, 1 pending_approval)
    $ownerIds = [];
    foreach ($ownerNames as $i => $name) {
        $n = $i + 1;
        $isPending = ($n === 6);
        $insUser->execute([
            ':name'  => $name,
            ':email' => "demo.owner{$n}@agriassist.example",
            ':phone' => '9825030' . str_pad((string) $n, 3, '0', STR_PAD_LEFT),
            ':pass'  => $demoPassHash,
            ':role'  => 'owner',
            ':st'    => $isPending ? 'pending_approval' : 'active',
            ':app'   => $isPending ? 'pending' : 'approved',
            ':days'  => $n * 4,
        ]);
        $uid = (int) $pdo->lastInsertId();
        if (!$isPending) {
            $ownerIds[] = $uid;
        }
        $counts['owners']++;

        $pdo->prepare(
            'INSERT INTO owner_profiles (owner_id, address, village, district, state, business_name, business_description, equipment_ownership_details)
             VALUES (?, ?, ?, ?, "Gujarat", ?, "Agricultural machinery rental service.", "Tractors, harvesters, sprayers, and tillage implements.")'
        )->execute([$uid, "GIDC Plot {$n}", "Town {$n}", $districts[$i % count($districts)], $name]);
    }

    // 4. Seed 22 Equipment Listings (18 approved & available, 4 pending)
    $eqTemplates = [
        [1, '[DEMO] Mahindra 575 DI Tractor', 'Mahindra', '575 DI', 1600, 2000],
        [1, '[DEMO] John Deere 5310 55HP Tractor', 'John Deere', '5310', 2100, 3000],
        [1, '[DEMO] Swaraj 744 FE Tractor', 'Swaraj', '744 FE', 1500, 2000],
        [1, '[DEMO] Sonalika DI 750 III Tractor', 'Sonalika', 'DI 750', 1750, 2500],
        [2, '[DEMO] Claas Crop Tiger Combine Harvester', 'Claas', 'Tiger 30', 4500, 5000],
        [2, '[DEMO] Kartar 4000 Multi-Crop Harvester', 'Kartar', '4000', 4800, 5000],
        [2, '[DEMO] Vishwakarma Paddy Thresher', 'Vishwakarma', 'VT-50', 1200, 1500],
        [2, '[DEMO] Dashmesh Wheat Thresher', 'Dashmesh', '710', 1100, 1500],
        [3, '[DEMO] Mahindra Zero-Till Seed Drill', 'Mahindra', 'ZTD-9', 900, 1000],
        [3, '[DEMO] National Pneumatic Planter', 'National', 'NP-4', 1050, 1200],
        [3, '[DEMO] Shaktiman Paddy Transplanter', 'Shaktiman', 'SP-6', 1900, 2500],
        [4, '[DEMO] Aspee Tractor Mounted Boom Sprayer', 'Aspee', 'HTP-400', 800, 1000],
        [4, '[DEMO] Neptune Knapsack Power Sprayer', 'Neptune', 'NF-25', 350, 500],
        [4, '[DEMO] Kisankraft Mist Blower Sprayer', 'Kisankraft', 'KK-768', 450, 500],
        [5, '[DEMO] Shaktiman Champion Rotavator 6ft', 'Shaktiman', 'SRT-6', 1100, 1500],
        [5, '[DEMO] Fieldking 9-Tyne Spring Cultivator', 'Fieldking', 'FKSC-9', 650, 800],
        [5, '[DEMO] Lemken Hydraulic Disc Harrow', 'Lemken', 'DH-16', 950, 1200],
        [5, '[DEMO] Massey Mouldboard Plough', 'Massey', 'MB-2', 750, 1000],
        [6, '[DEMO] Kirloskar 5HP Diesel Water Pump', 'Kirloskar', 'KS-5', 500, 800],
        [6, '[DEMO] Jain Sprinkler Irrigation Set', 'Jain', 'JS-20', 600, 1000],
        [1, '[DEMO] Kubota MU4501 4WD Tractor', 'Kubota', 'MU4501', 1950, 2500],
        [5, '[DEMO] Maschio 7ft Heavy Rotavator', 'Maschio', 'Virat-7', 1250, 1500],
    ];
    $approvedEqIds = [];
    $eqStmt = $pdo->prepare(
        'INSERT INTO equipment (owner_id, category_id, equipment_name, brand, model, manufacturing_year, description, rental_price_per_day, security_deposit, village, taluka, district, state, approval_status, availability_status)
         VALUES (?, ?, ?, ?, ?, 2022, "Well-maintained demonstration farm machinery.", ?, ?, "Main Bazar", "Central", ?, "Gujarat", ?, "available")'
    );
    foreach ($eqTemplates as $i => [$catId, $eqName, $brand, $model, $price, $dep]) {
        $oid = $ownerIds[$i % count($ownerIds)];
        $dist = $districts[$i % count($districts)];
        $appr = ($i >= 18) ? 'pending' : 'approved';
        $eqStmt->execute([$oid, $catId, $eqName, $brand, $model, $price, $dep, $dist, $appr]);
        $eid = (int) $pdo->lastInsertId();
        if ($appr === 'approved') {
            $approvedEqIds[] = ['id' => $eid, 'owner_id' => $oid, 'price' => (float) $price, 'dep' => (float) $dep];
        }
        $counts['equipment']++;
    }

    // 5. Seed 18 Crop Assistance Cases
    $cropRows = $pdo->query('SELECT crop_id, crop_name FROM crops LIMIT 6')->fetchAll();
    if (empty($cropRows)) {
        $pdo->exec("INSERT INTO crops (crop_name, category) VALUES ('Wheat','Cereal'),('Cotton','Fiber'),('Groundnut','Oilseed'),('Rice','Cereal'),('Tomato','Vegetable')");
        $cropRows = $pdo->query('SELECT crop_id, crop_name FROM crops LIMIT 6')->fetchAll();
    }
    $caseTopics = [
        ['[DEMO] Cotton leaf curling and whitefly infestation', 'Pest Attack', 'vegetative', 'high'],
        ['[DEMO] Groundnut tikka leaf spot symptoms', 'Plant Disease', 'flowering', 'urgent'],
        ['[DEMO] Wheat yellowing leaves near stem base', 'Nutrient Deficiency', 'vegetative', 'medium'],
        ['[DEMO] Rice brown plant hopper damage', 'Pest Attack', 'maturity', 'high'],
        ['[DEMO] Tomato early blight circular leaf spots', 'Plant Disease', 'fruiting', 'high'],
        ['[DEMO] Maize waterlogging stress after rain', 'Water Management', 'seedling', 'medium'],
    ];
    $caseStatuses = ['submitted', 'assigned', 'in_progress', 'awaiting_farmer', 'resolved'];
    $caseIns = $pdo->prepare(
        'INSERT INTO crop_cases (case_number, farmer_id, crop_id, crop_variety, growth_stage, problem_title, problem_category, problem_description, problem_started_date, affected_area, affected_area_unit, soil_type, irrigation_details, village, district, state, season, priority, status)
         VALUES (?, ?, ?, "Local Hybrid", ?, ?, ?, "Demonstration crop problem record for faculty review.", ?, 3.5, "acre", "Loamy", "Drip/Canal", "Demo Village", ?, "Gujarat", "rabi", ?, ?)'
    );
    for ($i = 0; $i < 18; $i++) {
        $num = sprintf('AG-DEMO-%05d', $i + 1);
        $fid = $farmerIds[$i % count($farmerIds)];
        $cr  = $cropRows[$i % count($cropRows)];
        $tp  = $caseTopics[$i % count($caseTopics)];
        $st  = $caseStatuses[$i % count($caseStatuses)];
        $caseIns->execute([
            $num, $fid, (int) $cr['crop_id'], $tp[2], $tp[0], $tp[1],
            date('Y-m-d', strtotime('-' . (($i % 10) + 1) . ' days')),
            $districts[$i % count($districts)], $tp[3], $st,
        ]);
        $cid = (int) $pdo->lastInsertId();
        $counts['crop_cases']++;

        $pdo->prepare('INSERT INTO crop_case_status_history (case_id, old_status, new_status, changed_by, remarks) VALUES (?, NULL, "submitted", ?, "Demo case submitted.")')
            ->execute([$cid, $fid]);

        if ($st !== 'submitted') {
            $eid = $expertIds[$i % count($expertIds)];
            $pdo->prepare('INSERT INTO case_assignments (case_id, expert_id, admin_id, assignment_status, assignment_remarks) VALUES (?, ?, ?, "active", "Demo assignment")')
                ->execute([$cid, $eid, $fid]);
            if (in_array($st, ['in_progress', 'resolved'], true)) {
                $pdo->prepare(
                    'INSERT INTO case_responses (case_id, expert_id, diagnosis_title, identified_problem, diagnosis, recommended_treatment, application_instructions, safety_precautions)
                     VALUES (?, ?, "[DEMO] Sample Advisory Summary", "Demo Field Observation", "Demonstration record only — not live agronomic prescription.", "Follow standard integrated crop management.", "Apply as per demonstration schedule.", "Use standard protective gear.")'
                )->execute([$cid, $eid]);
            }
        }
    }

    // 6. Seed 18 Non-Overlapping Equipment Bookings + Payments + Refunds + Reviews
    $bkStatuses = ['completed', 'completed', 'completed', 'completed', 'completed', 'completed', 'confirmed', 'confirmed', 'confirmed', 'confirmed', 'pending', 'pending', 'pending', 'pending', 'rejected', 'rejected', 'cancelled', 'cancelled'];
    $bkIns = $pdo->prepare(
        'INSERT INTO equipment_bookings (equipment_id, farmer_id, start_date, end_date, total_rental_days, rental_price_snapshot, security_deposit_snapshot, total_amount, booking_status, farmer_remarks, owner_remarks, cancellation_reason)
         VALUES (?, ?, ?, ?, 2, ?, ?, ?, ?, "Demo booking request", ?, ?)'
    );
    $completedForReviews = [];
    $confirmedForPayments = [];

    for ($i = 0; $i < 18; $i++) {
        $eq = $approvedEqIds[$i % count($approvedEqIds)];
        $fid = $farmerIds[($i * 2) % count($farmerIds)];
        $st = $bkStatuses[$i];
        // Non-overlapping date offsets per equipment (spread by i * 4 days)
        if ($st === 'completed') {
            $offset = -30 + ($i * 3);
            $sDate = date('Y-m-d', strtotime("{$offset} days"));
            $eDate = date('Y-m-d', strtotime(($offset + 1) . ' days'));
        } else {
            $offset = 5 + ($i * 4);
            $sDate = date('Y-m-d', strtotime("+{$offset} days"));
            $eDate = date('Y-m-d', strtotime('+' . ($offset + 1) . ' days'));
        }
        $total = round((2 * $eq['price']) + $eq['dep'], 2);
        $ownRem = $st === 'rejected' ? 'Equipment under scheduled maintenance.' : ($st === 'confirmed' ? 'Pickup confirmed.' : null);
        $canRem = $st === 'cancelled' ? 'Schedule changed by farmer.' : null;

        $bkIns->execute([$eq['id'], $fid, $sDate, $eDate, $eq['price'], $eq['dep'], $total, $st, $ownRem, $canRem]);
        $bid = (int) $pdo->lastInsertId();
        $counts['bookings']++;

        if ($st === 'completed') {
            $completedForReviews[] = ['bid' => $bid, 'fid' => $fid, 'eid' => $eq['id'], 'oid' => $eq['owner_id'], 'amt' => $total];
        }
        if (in_array($st, ['completed', 'confirmed'], true)) {
            $confirmedForPayments[] = ['bid' => $bid, 'fid' => $fid, 'amt' => $total, 'idx' => $i];
        }
    }

    // Payments & Refunds
    $methods = ['cash', 'upi', 'bank_transfer'];
    $payStatuses = ['verified', 'verified', 'verified', 'verified', 'verified', 'submitted', 'submitted', 'submitted', 'rejected', 'verified'];
    $payIns = $pdo->prepare(
        'INSERT INTO payments (booking_id, farmer_id, amount, payment_method, transaction_reference, payment_date, payment_status, verification_remarks, submitted_at, verified_at)
         VALUES (?, ?, ?, ?, ?, CURDATE(), ?, ?, NOW(), ?)'
    );
    $verifiedPayForRefund = [];
    foreach (array_slice($confirmedForPayments, 0, 10) as $idx => $bk) {
        $pst = $payStatuses[$idx];
        $m   = $methods[$idx % 3];
        $ref = $m === 'cash' ? null : strtoupper($m) . '-DEMO-' . (1000 + $idx);
        $rem = $pst === 'rejected' ? 'Reference number mismatch (demo).' : ($pst === 'verified' ? 'Verified demo payment.' : null);
        $vAt = in_array($pst, ['verified', 'rejected'], true) ? date('Y-m-d H:i:s') : null;
        $payIns->execute([$bk['bid'], $bk['fid'], $bk['amt'], $m, $ref, $pst, $rem, $vAt]);
        $pid = (int) $pdo->lastInsertId();
        $counts['payments']++;

        $pdo->prepare('INSERT INTO payment_status_history (payment_id, old_status, new_status, changed_by, remarks) VALUES (?, NULL, ?, ?, "Demo payment record")')
            ->execute([$pid, $pst, $bk['fid']]);

        if ($pst === 'verified') {
            $verifiedPayForRefund[] = ['pid' => $pid, 'bid' => $bk['bid'], 'fid' => $bk['fid'], 'amt' => $bk['amt'], 'm' => $m];
        }
    }

    // 3 Refunds
    $refStatuses = ['pending', 'approved', 'processed'];
    foreach (array_slice($verifiedPayForRefund, 0, 3) as $ri => $vp) {
        $rst = $refStatuses[$ri];
        $pdo->prepare(
            'INSERT INTO refunds (booking_id, payment_id, farmer_id, amount, refund_reason, admin_remarks, refund_method, status)
             VALUES (?, ?, ?, ?, "Demo security deposit refund request", ?, ?, ?)'
        )->execute([$vp['bid'], $vp['pid'], $vp['fid'], min(1000.00, $vp['amt']), $rst === 'pending' ? null : 'Demo refund reviewed.', $vp['m'], $rst]);
        $counts['refunds']++;
    }

    // 6 Reviews (strictly for completed bookings)
    $revTexts = [
        'Very smooth tractor performance and timely delivery.',
        'Good equipment condition, helped complete plowing in one day.',
        'Owner was cooperative and explained operation clearly.',
        'Well maintained implement with zero breakdown.',
        'Fair rental price and clean machinery.',
        'Reliable equipment for peak harvest season.',
    ];
    foreach ($completedForReviews as $ri => $cr) {
        $pdo->prepare(
            'INSERT INTO reviews (booking_id, farmer_id, equipment_id, owner_id, rating, review_title, review_text, moderation_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, "approved")'
        )->execute([$cr['bid'], $cr['fid'], $cr['eid'], $cr['oid'], 4 + ($ri % 2), 'Great Rental Experience', $revTexts[$ri % count($revTexts)]]);
        $counts['reviews']++;
    }

    // 7. Seed 10 Community Forum Posts + Comments + Likes + 2 Reports
    $forumAuthors = array_merge(array_slice($farmerIds, 0, 5), array_slice($expertIds, 0, 3), array_slice($ownerIds, 0, 2));
    $postIds = [];
    for ($i = 0; $i < 10; $i++) {
        $uid = $forumAuthors[$i];
        $pdo->prepare(
            'INSERT INTO forum_posts (category_id, user_id, title, content, moderation_status)
             VALUES (?, ?, ?, ?, "active")'
        )->execute([($i % 4) + 1, $uid, '[DEMO] Seasonal crop & machinery discussion #' . ($i + 1), 'Community discussion thread seeded for faculty demonstration of forum replies, likes, and moderation.']);
        $pid = (int) $pdo->lastInsertId();
        $postIds[] = $pid;
        $counts['forum_posts']++;

        // Add comment + nested reply
        $pdo->prepare('INSERT INTO forum_comments (post_id, user_id, comment_text, moderation_status) VALUES (?, ?, "Helpful observation from field experience.", "active")')
            ->execute([$pid, $expertIds[$i % count($expertIds)]]);
        $cid = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO forum_comments (post_id, user_id, parent_comment_id, comment_text, moderation_status) VALUES (?, ?, ?, "Thank you for the suggestion!", "active")')
            ->execute([$pid, $farmerIds[$i % count($farmerIds)], $cid]);

        // Add likes
        $pdo->prepare('INSERT IGNORE INTO forum_likes (post_id, user_id) VALUES (?, ?)')->execute([$pid, $farmerIds[($i + 1) % count($farmerIds)]]);
    }
    // 2 Reported posts for Admin moderation demo
    $pdo->prepare('INSERT INTO forum_post_reports (post_id, reported_by, reason, status) VALUES (?, ?, "Demo report: off-topic advertisement check.", "pending")')
        ->execute([$postIds[0], $farmerIds[1]]);
    $pdo->prepare('INSERT INTO forum_post_reports (post_id, reported_by, reason, status) VALUES (?, ?, "Demo report: duplicate post review.", "pending")')
        ->execute([$postIds[1], $farmerIds[2]]);

    // 8. Seed 8 Agricultural Blogs (5 published, 1 draft, 1 pending, 1 rejected)
    $blogSpecs = [
        ['demo-drip-irrigation-guide', 'Drip Irrigation Best Practices for Cotton', 'published', 4, null],
        ['demo-wheat-rust-prevention', 'Preventing Yellow Rust in Winter Wheat', 'published', 2, null],
        ['demo-tractor-maintenance', 'Pre-Season Tractor Maintenance Checklist', 'published', 3, null],
        ['demo-soil-organic-carbon', 'Improving Soil Organic Carbon Naturally', 'published', 1, null],
        ['demo-groundnut-pest-ipm', 'Integrated Pest Management in Groundnut', 'published', 2, null],
        ['demo-kharif-seed-selection', 'Kharif Seed Treatment Draft Notes', 'draft', 1, null],
        ['demo-sprayer-calibration', 'Boom Sprayer Calibration for Uniform Coverage', 'pending', 3, null],
        ['demo-unverified-pesticide-note', 'Sample Draft Needing Dosage Corrections', 'rejected', 2, 'Please include approved dosage guidelines before publication.'],
    ];
    foreach ($blogSpecs as $bi => [$slug, $title, $st, $catId, $rem]) {
        $eid = $expertIds[$bi % count($expertIds)];
        $pubAt = $st === 'published' ? date('Y-m-d H:i:s', strtotime("-{$bi} days")) : null;
        $pdo->prepare(
            'INSERT INTO blogs (category_id, author_id, title, slug, summary, tags, content, status, admin_remarks, published_at)
             VALUES (?, ?, ?, ?, ?, "agriculture, gujarat, demo", ?, ?, ?, ?)'
        )->execute([$catId, $eid, $title, $slug, "Demonstration agricultural article: {$title}.", "Full demonstration article content covering {$title} for AgriAssist knowledge base.", $st, $rem, $pubAt]);
        $bid = (int) $pdo->lastInsertId();
        $counts['blogs']++;
        $pdo->prepare('INSERT INTO blog_status_history (blog_id, old_status, new_status, changed_by, remarks) VALUES (?, NULL, ?, ?, "Demo blog seed")')
            ->execute([$bid, $st, $eid]);
        if ($st === 'published') {
            $pdo->prepare('INSERT IGNORE INTO blog_bookmarks (user_id, blog_id) VALUES (?, ?)')->execute([$farmerIds[0], $bid]);
            $pdo->prepare('INSERT INTO blog_views (blog_id, user_id, ip_address) VALUES (?, ?, "127.0.0.1")')->execute([$bid, $farmerIds[0]]);
        }
    }

    // 9. Seed 10 Inquiries
    $inqCats = ['Crop Advisory', 'Soil & Fertilizer', 'Pest & Disease', 'Equipment & Rental', 'Account & General'];
    $inqPrios = ['low', 'medium', 'high', 'urgent'];
    $inqSts = ['open', 'assigned', 'in_progress', 'answered', 'resolved'];
    for ($i = 0; $i < 10; $i++) {
        $num = sprintf('INQ-DEMO-%05d', $i + 1);
        $fid = $farmerIds[$i % count($farmerIds)];
        $st  = $inqSts[$i % count($inqSts)];
        $pr  = $inqPrios[$i % count($inqPrios)];
        $pdo->prepare(
            'INSERT INTO inquiries (inquiry_number, farmer_id, category, subject, message, priority, status, is_escalated)
             VALUES (?, ?, ?, ?, "Demonstration inquiry record for faculty evaluation.", ?, ?, ?)'
        )->execute([$num, $fid, $inqCats[$i % count($inqCats)], "[DEMO] Farmer support inquiry #{$num}", $pr, $st, $pr === 'urgent' ? 1 : 0]);
        $iid = (int) $pdo->lastInsertId();
        $counts['inquiries']++;

        $pdo->prepare('INSERT INTO inquiry_status_history (inquiry_id, old_status, new_status, changed_by, remarks) VALUES (?, NULL, "open", ?, "Demo inquiry created")')
            ->execute([$iid, $fid]);
        if ($st !== 'open') {
            $eid = $expertIds[$i % count($expertIds)];
            $pdo->prepare('INSERT INTO inquiry_assignments (inquiry_id, expert_id, assigned_by_admin_id, assignment_status) VALUES (?, ?, ?, "active")')
                ->execute([$iid, $eid, $fid]);
            $pdo->prepare('INSERT INTO inquiry_replies (inquiry_id, sender_id, reply_message) VALUES (?, ?, "Demo expert response for inquiry review.")')
                ->execute([$iid, $eid]);
            $pdo->prepare('INSERT INTO inquiry_replies (inquiry_id, sender_id, reply_message) VALUES (?, ?, "Thank you, understood.")')
                ->execute([$iid, $fid]);
        }
    }

    // 10. Seed Notifications
    $notifIns = $pdo->prepare(
        'INSERT INTO notifications (user_id, title, message, notification_type, related_type, action_url, is_read)
         VALUES (?, ?, ?, "demo_alert", ?, ?, 0)'
    );
    foreach (array_slice($farmerIds, 0, 5) as $fid) {
        $notifIns->execute([$fid, 'Booking & Case Update', 'Check your latest equipment booking and crop case status.', 'booking', 'farmer/bookings/index.php']);
        $counts['notifications']++;
    }
    foreach (array_slice($expertIds, 0, 3) as $eid) {
        $notifIns->execute([$eid, 'Assigned Cases & Inquiries', 'You have active crop cases and inquiries awaiting review.', 'inquiry', 'expert/inquiries/index.php']);
        $counts['notifications']++;
    }
    foreach (array_slice($ownerIds, 0, 3) as $oid) {
        $notifIns->execute([$oid, 'New Equipment Booking Requests', 'Farmers have requested dates for your listed machinery.', 'booking', 'owner/bookings/index.php']);
        $counts['notifications']++;
    }

    $pdo->commit();
    echo "Demo seeding completed successfully:\n";
    foreach ($counts as $k => $v) {
        echo "  - {$k}: {$v}\n";
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Seeding failed: " . $e->getMessage() . "\n");
    exit(1);
}
