<?php
/**
 * AgriAssist - Crop Problem Reporting & Expert Assistance Model (Phase 6)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/NotificationModel.php';

class CropCaseModel
{
    public const MAX_IMAGES_PER_CASE = 5;
    public const MAX_IMAGE_BYTES     = 3 * 1024 * 1024; // 3 MB

    public const PROBLEM_CATEGORIES = [
        'Pest Attack',
        'Plant Disease',
        'Nutrient Deficiency',
        'Water Management',
        'Soil-related Issue',
        'Weather-related Damage',
        'Other',
    ];

    public const GROWTH_STAGES = [
        'seedling',
        'vegetative',
        'flowering',
        'fruiting',
        'maturity',
        'harvest',
        'post_harvest',
    ];

    public const STATUSES = [
        'submitted',
        'under_review',
        'assigned',
        'in_progress',
        'awaiting_farmer',
        'resolved',
        'closed',
        'escalated',
        'rejected',
    ];

    private PDO $pdo;
    private NotificationModel $notifier;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? getDBConnection();
        if (!$conn instanceof PDO) {
            throw new RuntimeException('Database connection is unavailable.');
        }
        $this->pdo      = $conn;
        $this->notifier = new NotificationModel($conn);
    }

    /**
     * Returns active crops from the master catalog.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveCrops(): array
    {
        return $this->pdo->query(
            'SELECT crop_id, crop_name, crop_category FROM crops WHERE is_active = 1 ORDER BY crop_name ASC'
        )->fetchAll();
    }

    private function resolveCropId(string $cropName): int
    {
        $clean = trim($cropName);
        $stmt = $this->pdo->prepare('SELECT crop_id FROM crops WHERE LOWER(crop_name) = LOWER(:name) LIMIT 1');
        $stmt->execute([':name' => $clean]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $ins = $this->pdo->prepare(
            'INSERT INTO crops (crop_name, crop_category, typical_season, is_active) VALUES (:name, "Other", "all", 1)'
        );
        $ins->execute([':name' => $clean]);
        return (int) $this->pdo->lastInsertId();
    }

    private function currentSeason(): string
    {
        $m = (int) date('n');
        if ($m >= 6 && $m <= 10) {
            return 'kharif';
        }
        if ($m >= 11 || $m <= 3) {
            return 'rabi';
        }
        return 'zaid';
    }

    /**
     * Rule-based priority calculation (strictly deterministic, no AI/ML).
     */
    public static function calculatePriority(
        float $affectedArea,
        string $unit,
        string $category,
        string $startedDate
    ): string {
        $score = 0;
        $acres = $unit === 'hectare' ? ($affectedArea * 2.47105) : $affectedArea;

        if ($acres >= 10) {
            $score += 3;
        } elseif ($acres >= 3) {
            $score += 2;
        } else {
            $score += 1;
        }

        if (in_array($category, ['Plant Disease', 'Pest Attack', 'Weather-related Damage'], true)) {
            $score += 2;
        } elseif (in_array($category, ['Nutrient Deficiency', 'Water Management'], true)) {
            $score += 1;
        }

        $ts = strtotime($startedDate);
        if ($ts !== false) {
            $daysAgo = max(0, (int) floor((time() - $ts) / 86400));
            if ($daysAgo >= 14 || $daysAgo <= 2) {
                $score += 2;
            } else {
                $score += 1;
            }
        }

        if ($score >= 6) {
            return 'urgent';
        }
        if ($score >= 4) {
            return 'high';
        }
        if ($score >= 3) {
            return 'medium';
        }
        return 'low';
    }

    /**
     * Flags cases waiting too long for assignment (>24h) or expert response (>48h).
     */
    public function refreshDelayedFlags(): void
    {
        $this->pdo->exec(
            'UPDATE crop_cases
             SET is_flagged_delayed = 1
             WHERE is_flagged_delayed = 0
               AND (
                   (status IN ("submitted", "under_review") AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR))
                   OR
                   (status IN ("assigned", "in_progress") AND updated_at < DATE_SUB(NOW(), INTERVAL 48 HOUR))
               )'
        );
    }

    /**
     * Validates an array of uploaded files from $_FILES['crop_images'].
     *
     * @param array<string, mixed> $files
     * @return array{valid: bool, error: ?string, items: array<int, array{tmp: string, ext: string}>}
     */
    public function validateMultipleImages(array $files, int $existingCount = 0): array
    {
        if (empty($files) || !isset($files['name'])) {
            return ['valid' => true, 'error' => null, 'items' => []];
        }

        $names = is_array($files['name']) ? $files['name'] : [$files['name']];
        $tmps  = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
        $errs  = is_array($files['error']) ? $files['error'] : [$files['error']];
        $sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $items = [];

        foreach ($names as $i => $name) {
            $err = (int) ($errs[$i] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($err !== UPLOAD_ERR_OK) {
                return ['valid' => false, 'error' => 'One of the uploaded files failed to upload.', 'items' => []];
            }

            $size = (int) ($sizes[$i] ?? 0);
            if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
                return ['valid' => false, 'error' => 'Each crop photograph must be 3 MB or smaller.', 'items' => []];
            }

            $tmp = (string) ($tmps[$i] ?? '');
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                return ['valid' => false, 'error' => 'Invalid uploaded file source.', 'items' => []];
            }

            $mime = $finfo->file($tmp);
            if ($mime === false || !isset($allowedMimes[$mime]) || @getimagesize($tmp) === false) {
                return ['valid' => false, 'error' => 'Only valid JPG, JPEG, PNG, and WEBP images are allowed.', 'items' => []];
            }

            $items[] = ['tmp' => $tmp, 'ext' => $allowedMimes[$mime]];
        }

        if ($existingCount + count($items) > self::MAX_IMAGES_PER_CASE) {
            return ['valid' => false, 'error' => 'You can upload a maximum of 5 photographs per crop case.', 'items' => []];
        }

        return ['valid' => true, 'error' => null, 'items' => $items];
    }

    /**
     * Validates a single optional message attachment image.
     *
     * @param array<string, mixed> $file
     * @return array{valid: bool, error: ?string, path: ?string}
     */
    public function saveSingleAttachment(int $caseId, array $file): array
    {
        if (empty($file) || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['valid' => true, 'error' => null, 'path' => null];
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => 'Attachment upload failed.', 'path' => null];
        }
        if ((int) ($file['size'] ?? 0) > self::MAX_IMAGE_BYTES) {
            return ['valid' => false, 'error' => 'Attachment must be 3 MB or smaller.', 'path' => null];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['valid' => false, 'error' => 'Invalid attachment source.', 'path' => null];
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if ($mime === false || !isset($allowed[$mime]) || @getimagesize($tmp) === false) {
            return ['valid' => false, 'error' => 'Attachment must be a valid JPG, PNG, or WEBP image.', 'path' => null];
        }

        if (!is_dir(UPLOAD_CROPS_PATH)) {
            @mkdir(UPLOAD_CROPS_PATH, 0755, true);
        }

        $filename = sprintf('msg_%d_%s.%s', $caseId, bin2hex(random_bytes(8)), $allowed[$mime]);
        if (!move_uploaded_file($tmp, UPLOAD_CROPS_PATH . DIRECTORY_SEPARATOR . $filename)) {
            return ['valid' => false, 'error' => 'Failed to save attachment.', 'path' => null];
        }

        return ['valid' => true, 'error' => null, 'path' => 'uploads/crops/' . $filename];
    }

    /**
     * Submits a new crop problem case with photos inside a transaction.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $files
     * @return array{success: bool, message: string, case_id?: int, case_number?: string}
     */
    public function createCase(int $farmerId, array $data, array $files = []): array
    {
        $title       = trim((string) ($data['problem_title'] ?? ''));
        $cropName    = trim((string) ($data['crop_name'] ?? ''));
        $variety     = trim((string) ($data['crop_variety'] ?? ''));
        $stage       = trim((string) ($data['growth_stage'] ?? ''));
        $category    = trim((string) ($data['problem_category'] ?? ''));
        $description = trim((string) ($data['problem_description'] ?? ''));
        $startedDate = trim((string) ($data['problem_started_date'] ?? ''));
        $area        = trim((string) ($data['affected_area'] ?? ''));
        $unit        = trim((string) ($data['affected_area_unit'] ?? 'acre'));
        $soilType    = trim((string) ($data['soil_type'] ?? ''));
        $irrigation  = trim((string) ($data['irrigation_details'] ?? ''));
        $fertilizer  = trim((string) ($data['fertilizer_history'] ?? ''));
        $pesticide   = trim((string) ($data['pesticide_history'] ?? ''));
        $state       = trim((string) ($data['state'] ?? ''));
        $district    = trim((string) ($data['district'] ?? ''));
        $village     = trim((string) ($data['village'] ?? ''));

        if ($title === '' || mb_strlen($title) < 5 || mb_strlen($title) > 180) {
            return ['success' => false, 'message' => 'Problem title must be between 5 and 180 characters.'];
        }
        if ($cropName === '') {
            return ['success' => false, 'message' => 'Crop name is required.'];
        }
        if (!in_array($stage, self::GROWTH_STAGES, true)) {
            return ['success' => false, 'message' => 'Please select a valid crop growth stage.'];
        }
        if (!in_array($category, self::PROBLEM_CATEGORIES, true)) {
            return ['success' => false, 'message' => 'Please select a valid problem category.'];
        }
        if ($description === '' || mb_strlen($description) < 15) {
            return ['success' => false, 'message' => 'Please provide a detailed symptoms description (at least 15 characters).'];
        }
        if ($startedDate === '' || strtotime($startedDate) === false || strtotime($startedDate) > time()) {
            return ['success' => false, 'message' => 'Please enter a valid date when the problem started.'];
        }
        if (!is_numeric($area) || (float) $area <= 0 || (float) $area > 100000) {
            return ['success' => false, 'message' => 'Affected land area must be a positive number.'];
        }
        if (!in_array($unit, ['acre', 'hectare'], true)) {
            return ['success' => false, 'message' => 'Area unit must be acre or hectare.'];
        }
        if ($soilType === '' || $state === '' || $district === '' || $village === '') {
            return ['success' => false, 'message' => 'Soil type, state, district, and village are required.'];
        }

        $imgCheck = $this->validateMultipleImages($files, 0);
        if (!$imgCheck['valid']) {
            return ['success' => false, 'message' => (string) $imgCheck['error']];
        }

        $priority = self::calculatePriority((float) $area, $unit, $category, $startedDate);
        $season   = $this->currentSeason();

        try {
            $this->pdo->beginTransaction();

            $cropId = $this->resolveCropId($cropName);

            $ins = $this->pdo->prepare(
                'INSERT INTO crop_cases (
                    farmer_id, crop_id, crop_variety, growth_stage, problem_title, problem_category,
                    problem_description, problem_started_date, affected_area, affected_area_unit,
                    soil_type, irrigation_details, fertilizer_history, pesticide_history,
                    village, district, state, season, priority, status
                 ) VALUES (
                    :fid, :cid, :var, :stage, :title, :cat,
                    :desc, :sdate, :area, :unit,
                    :soil, :irr, :fert, :pest,
                    :vil, :dist, :st, :season, :prio, "submitted"
                 )'
            );
            $ins->execute([
                ':fid'    => $farmerId,
                ':cid'    => $cropId,
                ':var'    => $variety !== '' ? $variety : null,
                ':stage'  => $stage,
                ':title'  => $title,
                ':cat'    => $category,
                ':desc'   => $description,
                ':sdate'  => $startedDate,
                ':area'   => round((float) $area, 2),
                ':unit'   => $unit,
                ':soil'   => $soilType,
                ':irr'    => $irrigation !== '' ? $irrigation : null,
                ':fert'   => $fertilizer !== '' ? $fertilizer : null,
                ':pest'   => $pesticide !== '' ? $pesticide : null,
                ':vil'    => $village,
                ':dist'   => $district,
                ':st'     => $state,
                ':season' => $season,
                ':prio'   => $priority,
            ]);

            $caseId     = (int) $this->pdo->lastInsertId();
            $caseNumber = sprintf('AG-%s-%05d', date('Y'), $caseId);

            $this->pdo->prepare('UPDATE crop_cases SET case_number = :num WHERE case_id = :id')
                ->execute([':num' => $caseNumber, ':id' => $caseId]);

            $this->recordStatusHistory($caseId, null, 'submitted', $farmerId, 'Crop problem case submitted.');

            if (!empty($imgCheck['items'])) {
                if (!is_dir(UPLOAD_CROPS_PATH)) {
                    @mkdir(UPLOAD_CROPS_PATH, 0755, true);
                }
                $imgStmt = $this->pdo->prepare(
                    'INSERT INTO case_images (case_id, image_path) VALUES (:cid, :path)'
                );
                foreach ($imgCheck['items'] as $item) {
                    $fname = sprintf('case_%d_%s.%s', $caseId, bin2hex(random_bytes(8)), $item['ext']);
                    $dest  = UPLOAD_CROPS_PATH . DIRECTORY_SEPARATOR . $fname;
                    if (!move_uploaded_file($item['tmp'], $dest)) {
                        throw new RuntimeException('Failed to move uploaded crop image.');
                    }
                    $imgStmt->execute([':cid' => $caseId, ':path' => 'uploads/crops/' . $fname]);
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Create Case Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to submit crop problem. Please try again.'];
        }

        // Notify Admins
        $this->notifier->notifyAdmins(
            'New Crop Case Submitted: ' . $caseNumber,
            sprintf('A farmer reported "%s" (%s) in %s, %s.', $title, $category, $district, $state),
            'crop_case_submitted',
            $caseId,
            'crop_case'
        );

        return [
            'success'     => true,
            'message'     => "Crop problem submitted successfully! Reference Number: {$caseNumber}",
            'case_id'     => $caseId,
            'case_number' => $caseNumber,
        ];
    }

    private function recordStatusHistory(int $caseId, ?string $oldStatus, string $newStatus, int $userId, ?string $remarks = null): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO crop_case_status_history (case_id, old_status, new_status, changed_by, remarks)
             VALUES (:cid, :old_s, :new_s, :uid, :rem)'
        );
        $stmt->execute([
            ':cid'   => $caseId,
            ':old_s' => $oldStatus,
            ':new_s' => $newStatus,
            ':uid'   => $userId,
            ':rem'   => $remarks,
        ]);
    }

    /**
     * Rule-based similar case identification (no AI/ML).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findSimilarCases(int $caseId, int $limit = 5): array
    {
        $srcStmt = $this->pdo->prepare(
            'SELECT case_id, crop_id, problem_category, problem_title, problem_description, growth_stage, district, state
             FROM crop_cases WHERE case_id = :id LIMIT 1'
        );
        $srcStmt->execute([':id' => $caseId]);
        $src = $srcStmt->fetch();
        if (!$src) {
            return [];
        }

        $candidates = $this->pdo->prepare(
            'SELECT cc.case_id, cc.case_number, cc.crop_id, cc.problem_category, cc.problem_title,
                    cc.problem_description, cc.growth_stage, cc.district, cc.state, cc.status,
                    c.crop_name
             FROM crop_cases cc
             JOIN crops c ON cc.crop_id = c.crop_id
             WHERE cc.case_id != :id
             ORDER BY cc.created_at DESC
             LIMIT 100'
        );
        $candidates->execute([':id' => $caseId]);
        $rows = $candidates->fetchAll();

        $srcWords = $this->extractKeywords($src['problem_title'] . ' ' . $src['problem_description']);
        $scored   = [];

        foreach ($rows as $row) {
            $score = 0;
            $basis = [];

            if ((int) $row['crop_id'] === (int) $src['crop_id']) {
                $score += 30;
                $basis[] = 'Same crop';
            }
            if ((string) $row['problem_category'] === (string) $src['problem_category']) {
                $score += 30;
                $basis[] = 'Same category';
            }

            $candWords = $this->extractKeywords($row['problem_title'] . ' ' . $row['problem_description']);
            if (!empty($srcWords) && !empty($candWords)) {
                $common = array_intersect($srcWords, $candWords);
                if (!empty($common)) {
                    $ratio = count($common) / max(1, count($srcWords));
                    $kwPts = (int) min(25, round($ratio * 35));
                    if ($kwPts > 0) {
                        $score += $kwPts;
                        $basis[] = 'Symptom keywords';
                    }
                }
            }

            if ((string) $row['growth_stage'] === (string) $src['growth_stage']) {
                $score += 10;
                $basis[] = 'Same growth stage';
            }

            if (strcasecmp((string) $row['district'], (string) $src['district']) === 0 && $src['district'] !== '') {
                $score += 5;
                $basis[] = 'Same district';
            } elseif (strcasecmp((string) $row['state'], (string) $src['state']) === 0 && $src['state'] !== '') {
                $score += 3;
                $basis[] = 'Same state';
            }

            if ($score >= 30) {
                $row['similarity_score'] = $score;
                $row['match_basis']      = implode(', ', $basis);
                $scored[]                = $row;
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b['similarity_score'] <=> $a['similarity_score']);
        $top = array_slice($scored, 0, $limit);

        // Attach latest diagnosis/solution if available & log similarity
        $diagStmt = $this->pdo->prepare(
            'SELECT diagnosis_title, identified_problem, diagnosis, recommended_treatment
             FROM case_responses WHERE case_id = :cid ORDER BY responded_at DESC LIMIT 1'
        );
        $logStmt = $this->pdo->prepare(
            'INSERT INTO case_similarity_logs (source_case_id, matched_case_id, similarity_score, match_basis)
             VALUES (:src, :m, :sc, :basis)
             ON DUPLICATE KEY UPDATE similarity_score = VALUES(similarity_score), match_basis = VALUES(match_basis)'
        );

        foreach ($top as &$item) {
            $diagStmt->execute([':cid' => (int) $item['case_id']]);
            $item['latest_diagnosis'] = $diagStmt->fetch() ?: null;

            $logStmt->execute([
                ':src'   => $caseId,
                ':m'     => (int) $item['case_id'],
                ':sc'    => (float) $item['similarity_score'],
                ':basis' => $item['match_basis'],
            ]);
        }

        return $top;
    }

    /**
     * @return array<int, string>
     */
    private function extractKeywords(string $text): array
    {
        $clean = preg_replace('/[^a-z0-9\s]/', ' ', strtolower($text)) ?? '';
        $words = preg_split('/\s+/', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $stop  = ['with', 'that', 'this', 'from', 'have', 'been', 'were', 'they', 'their', 'crop', 'plant', 'leaves', 'leaf'];
        $out   = [];
        foreach ($words as $w) {
            if (strlen($w) >= 4 && !in_array($w, $stop, true)) {
                $out[$w] = true;
            }
        }
        return array_keys($out);
    }

    /**
     * Lists cases for a Farmer (with search & status filter).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listFarmerCases(int $farmerId, string $search = '', string $status = ''): array
    {
        $where  = ['cc.farmer_id = :fid'];
        $params = [':fid' => $farmerId];

        if (trim($search) !== '') {
            $where[] = '(cc.case_number LIKE :q1 OR cc.problem_title LIKE :q2)';
            $params[':q1'] = '%' . trim($search) . '%';
            $params[':q2'] = '%' . trim($search) . '%';
        }
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'cc.status = :st';
            $params[':st'] = $status;
        }

        $sql = 'SELECT cc.*, c.crop_name,
                       u.full_name AS assigned_expert_name
                FROM crop_cases cc
                JOIN crops c ON cc.crop_id = c.crop_id
                LEFT JOIN case_assignments ca ON cc.case_id = ca.case_id AND ca.assignment_status = "active"
                LEFT JOIN users u ON ca.expert_id = u.user_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY cc.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Lists cases assigned to an Expert.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listExpertCases(int $expertId, string $status = '', string $category = ''): array
    {
        $where  = ['ca.expert_id = :eid', 'ca.assignment_status IN ("active", "completed")'];
        $params = [':eid' => $expertId];

        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'cc.status = :st';
            $params[':st'] = $status;
        }
        if (in_array($category, self::PROBLEM_CATEGORIES, true)) {
            $where[] = 'cc.problem_category = :cat';
            $params[':cat'] = $category;
        }

        $sql = 'SELECT cc.*, c.crop_name, f.full_name AS farmer_name, ca.assigned_at, ca.assignment_status
                FROM case_assignments ca
                JOIN crop_cases cc ON ca.case_id = cc.case_id
                JOIN crops c ON cc.crop_id = c.crop_id
                JOIN users f ON cc.farmer_id = f.user_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY FIELD(cc.priority, "urgent", "high", "medium", "low"), cc.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Lists all cases for Admin with search and multi-filters.
     *
     * @param array<string, string> $filters
     * @return array<int, array<string, mixed>>
     */
    public function listAdminCases(array $filters = []): array
    {
        $this->refreshDelayedFlags();

        $where  = ['1=1'];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(cc.case_number LIKE :q1 OR f.full_name LIKE :q2 OR cc.problem_title LIKE :q3)';
            $params[':q1'] = '%' . $q . '%';
            $params[':q2'] = '%' . $q . '%';
            $params[':q3'] = '%' . $q . '%';
        }
        if (!empty($filters['crop_id']) && ctype_digit((string) $filters['crop_id'])) {
            $where[] = 'cc.crop_id = :cid';
            $params[':cid'] = (int) $filters['crop_id'];
        }
        if (!empty($filters['category']) && in_array($filters['category'], self::PROBLEM_CATEGORIES, true)) {
            $where[] = 'cc.problem_category = :cat';
            $params[':cat'] = $filters['category'];
        }
        if (!empty($filters['district'])) {
            $where[] = 'cc.district LIKE :dist';
            $params[':dist'] = '%' . trim((string) $filters['district']) . '%';
        }
        if (!empty($filters['priority']) && in_array($filters['priority'], ['low', 'medium', 'high', 'urgent'], true)) {
            $where[] = 'cc.priority = :prio';
            $params[':prio'] = $filters['priority'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $where[] = 'cc.status = :st';
            $params[':st'] = $filters['status'];
        }

        $sql = 'SELECT cc.*, c.crop_name, f.full_name AS farmer_name, f.email AS farmer_email,
                       exp.full_name AS assigned_expert_name
                FROM crop_cases cc
                JOIN crops c ON cc.crop_id = c.crop_id
                JOIN users f ON cc.farmer_id = f.user_id
                LEFT JOIN case_assignments ca ON cc.case_id = ca.case_id AND ca.assignment_status = "active"
                LEFT JOIN users exp ON ca.expert_id = exp.user_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY cc.is_flagged_delayed DESC, FIELD(cc.priority, "urgent", "high", "medium", "low"), cc.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Fetches full case details with strict role-based IDOR protection.
     *
     * @return array<string, mixed>|null
     */
    public function getCaseDetailsForUser(int $caseId, int $userId, string $role): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT cc.*, c.crop_name, f.full_name AS farmer_name, f.email AS farmer_email, f.phone AS farmer_phone
             FROM crop_cases cc
             JOIN crops c ON cc.crop_id = c.crop_id
             JOIN users f ON cc.farmer_id = f.user_id
             WHERE cc.case_id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $caseId]);
        $case = $stmt->fetch();
        if (!$case) {
            return null;
        }

        if ($role === 'farmer' && (int) $case['farmer_id'] !== $userId) {
            return null;
        }

        if ($role === 'expert') {
            $chk = $this->pdo->prepare(
                'SELECT assignment_id FROM case_assignments
                 WHERE case_id = :cid AND expert_id = :eid AND assignment_status IN ("active", "completed")
                 LIMIT 1'
            );
            $chk->execute([':cid' => $caseId, ':eid' => $userId]);
            if (!$chk->fetch()) {
                return null;
            }
        } elseif (!in_array($role, ['admin', 'farmer', 'expert'], true)) {
            return null;
        }

        // Images
        $imgStmt = $this->pdo->prepare('SELECT * FROM case_images WHERE case_id = :id ORDER BY uploaded_at ASC');
        $imgStmt->execute([':id' => $caseId]);
        $case['images'] = $imgStmt->fetchAll();

        // Active & historical assignments
        $asgStmt = $this->pdo->prepare(
            'SELECT ca.*, exp.full_name AS expert_name, exp.email AS expert_email,
                    ep.qualification, ep.specialization, adm.full_name AS admin_name
             FROM case_assignments ca
             JOIN users exp ON ca.expert_id = exp.user_id
             LEFT JOIN expert_profiles ep ON exp.user_id = ep.expert_id
             JOIN users adm ON ca.admin_id = adm.user_id
             WHERE ca.case_id = :id
             ORDER BY ca.assigned_at DESC'
        );
        $asgStmt->execute([':id' => $caseId]);
        $case['assignments'] = $asgStmt->fetchAll();

        // Diagnoses / responses
        $respStmt = $this->pdo->prepare(
            'SELECT cr.*, u.full_name AS expert_name
             FROM case_responses cr
             JOIN users u ON cr.expert_id = u.user_id
             WHERE cr.case_id = :id
             ORDER BY cr.responded_at DESC'
        );
        $respStmt->execute([':id' => $caseId]);
        $case['diagnoses'] = $respStmt->fetchAll();

        // Messages
        $msgStmt = $this->pdo->prepare(
            'SELECT m.*, u.full_name AS sender_name, u.role AS sender_role
             FROM crop_case_messages m
             JOIN users u ON m.sender_id = u.user_id
             WHERE m.case_id = :id
             ORDER BY m.created_at ASC'
        );
        $msgStmt->execute([':id' => $caseId]);
        $case['messages'] = $msgStmt->fetchAll();

        // Status history
        $histStmt = $this->pdo->prepare(
            'SELECT h.*, u.full_name AS changed_by_name
             FROM crop_case_status_history h
             JOIN users u ON h.changed_by = u.user_id
             WHERE h.case_id = :id
             ORDER BY h.changed_at ASC'
        );
        $histStmt->execute([':id' => $caseId]);
        $case['status_history'] = $histStmt->fetchAll();

        return $case;
    }

    /**
     * Returns only verified, approved, active Agricultural Experts for assignment.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getEligibleExperts(): array
    {
        return $this->pdo->query(
            'SELECT u.user_id, u.full_name, u.email, ep.qualification, ep.specialization, ep.experience_years,
                    (SELECT COUNT(*) FROM case_assignments ca WHERE ca.expert_id = u.user_id AND ca.assignment_status = "active") AS active_cases
             FROM users u
             LEFT JOIN expert_profiles ep ON u.user_id = ep.expert_id
             WHERE u.role = "expert"
               AND u.status = "active"
               AND u.approval_status = "approved"
               AND u.email_verified_at IS NOT NULL
             ORDER BY active_cases ASC, u.full_name ASC'
        )->fetchAll();
    }

    /**
     * Assigns or reassigns an approved expert to a crop case.
     *
     * @return array{success: bool, message: string}
     */
    public function assignExpert(int $caseId, int $expertId, int $adminId, string $remarks = ''): array
    {
        $expStmt = $this->pdo->prepare(
            'SELECT user_id, full_name FROM users
             WHERE user_id = :eid AND role = "expert" AND status = "active"
               AND approval_status = "approved" AND email_verified_at IS NOT NULL
             LIMIT 1'
        );
        $expStmt->execute([':eid' => $expertId]);
        $expert = $expStmt->fetch();
        if (!$expert) {
            return ['success' => false, 'message' => 'Only verified, approved, and active experts can be assigned.'];
        }

        $caseStmt = $this->pdo->prepare('SELECT case_id, case_number, farmer_id, status FROM crop_cases WHERE case_id = :cid LIMIT 1');
        $caseStmt->execute([':cid' => $caseId]);
        $case = $caseStmt->fetch();
        if (!$case) {
            return ['success' => false, 'message' => 'Crop case not found.'];
        }

        $oldStatus = (string) $case['status'];
        $isReassign = false;

        try {
            $this->pdo->beginTransaction();

            $chk = $this->pdo->prepare('SELECT COUNT(*) FROM case_assignments WHERE case_id = :cid AND assignment_status = "active"');
            $chk->execute([':cid' => $caseId]);
            if ((int) $chk->fetchColumn() > 0) {
                $isReassign = true;
                $this->pdo->prepare(
                    'UPDATE case_assignments SET assignment_status = "reassigned" WHERE case_id = :cid AND assignment_status = "active"'
                )->execute([':cid' => $caseId]);
            }

            $ins = $this->pdo->prepare(
                'INSERT INTO case_assignments (case_id, expert_id, admin_id, assignment_remarks, assignment_status)
                 VALUES (:cid, :eid, :aid, :rem, "active")'
            );
            $ins->execute([
                ':cid' => $caseId,
                ':eid' => $expertId,
                ':aid' => $adminId,
                ':rem' => trim($remarks) !== '' ? trim($remarks) : null,
            ]);

            $this->pdo->prepare('UPDATE crop_cases SET status = "assigned", is_flagged_delayed = 0 WHERE case_id = :cid')
                ->execute([':cid' => $caseId]);

            $this->recordStatusHistory(
                $caseId,
                $oldStatus,
                'assigned',
                $adminId,
                ($isReassign ? 'Reassigned' : 'Assigned') . ' to ' . $expert['full_name']
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Assign Expert Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to assign expert.'];
        }

        $caseNo = (string) $case['case_number'];
        $this->notifier->notifyUser(
            $expertId,
            'New Crop Case Assigned: ' . $caseNo,
            "You have been assigned to crop case {$caseNo}. Please review the details and photographs.",
            'case_assigned',
            $caseId,
            'crop_case'
        );
        $this->notifier->notifyUser(
            (int) $case['farmer_id'],
            'Expert Assigned to ' . $caseNo,
            sprintf('Agricultural Expert %s has been assigned to your crop case %s.', $expert['full_name'], $caseNo),
            'case_assigned',
            $caseId,
            'crop_case'
        );

        return ['success' => true, 'message' => 'Expert assigned successfully.'];
    }

    /**
     * Allows Admin to change case priority and log the change.
     *
     * @return array{success: bool, message: string}
     */
    public function changePriority(int $caseId, string $newPriority, int $adminId, string $reason = ''): array
    {
        if (!in_array($newPriority, ['low', 'medium', 'high', 'urgent'], true)) {
            return ['success' => false, 'message' => 'Invalid priority level.'];
        }

        $stmt = $this->pdo->prepare('SELECT priority FROM crop_cases WHERE case_id = :cid LIMIT 1');
        $stmt->execute([':cid' => $caseId]);
        $oldPriority = $stmt->fetchColumn();
        if ($oldPriority === false) {
            return ['success' => false, 'message' => 'Crop case not found.'];
        }

        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare('UPDATE crop_cases SET priority = :p WHERE case_id = :cid')
                ->execute([':p' => $newPriority, ':cid' => $caseId]);
            $this->pdo->prepare(
                'INSERT INTO case_priority_logs (case_id, old_priority, new_priority, changed_by, reason)
                 VALUES (:cid, :old_p, :new_p, :uid, :rem)'
            )->execute([
                ':cid'   => $caseId,
                ':old_p' => (string) $oldPriority,
                ':new_p' => $newPriority,
                ':uid'   => $adminId,
                ':rem'   => trim($reason) !== '' ? trim($reason) : null,
            ]);
            $this->pdo->commit();
            return ['success' => true, 'message' => 'Case priority updated.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['success' => false, 'message' => 'Unable to update priority.'];
        }
    }

    /**
     * Submits an official expert diagnosis (optionally marking the case resolved).
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string}
     */
    public function submitDiagnosis(int $caseId, int $actorId, string $actorRole, array $data): array
    {
        $case = $this->getCaseDetailsForUser($caseId, $actorId, $actorRole);
        if (!$case || !in_array($actorRole, ['expert', 'admin'], true)) {
            return ['success' => false, 'message' => 'Unauthorized to submit diagnosis for this case.'];
        }

        $diagTitle    = trim((string) ($data['diagnosis_title'] ?? ''));
        $identified   = trim((string) ($data['identified_problem'] ?? ''));
        $preliminary  = trim((string) ($data['preliminary_observations'] ?? ''));
        $explanation  = trim((string) ($data['diagnosis'] ?? ''));
        $treatment    = trim((string) ($data['recommended_treatment'] ?? ''));
        $fertilizer   = trim((string) ($data['fertilizer_recommendations'] ?? ''));
        $pesticide    = trim((string) ($data['pesticide_recommendations'] ?? ''));
        $instructions = trim((string) ($data['application_instructions'] ?? ''));
        $precautions  = trim((string) ($data['safety_precautions'] ?? ''));
        $notes        = trim((string) ($data['additional_remarks'] ?? ''));
        $markResolved = !empty($data['mark_resolved']);

        if ($diagTitle === '' || $identified === '' || $explanation === '' || $treatment === '' || $instructions === '' || $precautions === '') {
            return ['success' => false, 'message' => 'Please complete all required diagnosis, treatment, instruction, and safety fields.'];
        }

        $oldStatus = (string) $case['status'];
        $newStatus = $markResolved ? 'resolved' : 'in_progress';

        try {
            $this->pdo->beginTransaction();

            $ins = $this->pdo->prepare(
                'INSERT INTO case_responses (
                    case_id, expert_id, diagnosis_title, identified_problem, preliminary_observations,
                    diagnosis, recommended_treatment, fertilizer_recommendations, pesticide_recommendations,
                    application_instructions, safety_precautions, additional_remarks
                 ) VALUES (
                    :cid, :eid, :dtitle, :ident, :prelim,
                    :diag, :treat, :fert, :pest,
                    :inst, :prec, :notes
                 )'
            );
            $ins->execute([
                ':cid'    => $caseId,
                ':eid'    => $actorId,
                ':dtitle' => $diagTitle,
                ':ident'  => $identified,
                ':prelim' => $preliminary !== '' ? $preliminary : null,
                ':diag'   => $explanation,
                ':treat'  => $treatment,
                ':fert'   => $fertilizer !== '' ? $fertilizer : null,
                ':pest'   => $pesticide !== '' ? $pesticide : null,
                ':inst'   => $instructions,
                ':prec'   => $precautions,
                ':notes'  => $notes !== '' ? $notes : null,
            ]);

            $this->pdo->prepare('UPDATE crop_cases SET status = :st, is_flagged_delayed = 0 WHERE case_id = :cid')
                ->execute([':st' => $newStatus, ':cid' => $caseId]);

            if ($markResolved) {
                $this->pdo->prepare(
                    'UPDATE case_assignments SET assignment_status = "completed" WHERE case_id = :cid AND assignment_status = "active"'
                )->execute([':cid' => $caseId]);
            }

            $this->recordStatusHistory($caseId, $oldStatus, $newStatus, $actorId, 'Expert diagnosis submitted: ' . $diagTitle);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Diagnosis Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to save diagnosis.'];
        }

        $caseNo = (string) $case['case_number'];
        $this->notifier->notifyUser(
            (int) $case['farmer_id'],
            ($markResolved ? 'Case Resolved: ' : 'New Diagnosis Added: ') . $caseNo,
            sprintf('Expert response added for "%s": %s.', $case['problem_title'], $diagTitle),
            $markResolved ? 'case_resolved' : 'case_diagnosis',
            $caseId,
            'crop_case'
        );

        return ['success' => true, 'message' => $markResolved ? 'Diagnosis submitted and case marked as resolved.' : 'Official diagnosis submitted successfully.'];
    }

    /**
     * Marks a case as awaiting farmer information and sends a message.
     *
     * @return array{success: bool, message: string}
     */
    public function requestFarmerInfo(int $caseId, int $expertId, string $question): array
    {
        $question = trim($question);
        if ($question === '') {
            return ['success' => false, 'message' => 'Please enter the information or photos needed from the farmer.'];
        }

        $case = $this->getCaseDetailsForUser($caseId, $expertId, 'expert');
        if (!$case) {
            return ['success' => false, 'message' => 'Unauthorized for this crop case.'];
        }

        $oldStatus = (string) $case['status'];
        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare('UPDATE crop_cases SET status = "awaiting_farmer" WHERE case_id = :cid')
                ->execute([':cid' => $caseId]);
            $this->pdo->prepare('INSERT INTO crop_case_messages (case_id, sender_id, message_text) VALUES (:cid, :uid, :msg)')
                ->execute([':cid' => $caseId, ':uid' => $expertId, ':msg' => $question]);
            $this->recordStatusHistory($caseId, $oldStatus, 'awaiting_farmer', $expertId, 'Requested additional info from farmer.');
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['success' => false, 'message' => 'Unable to send request.'];
        }

        $this->notifier->notifyUser(
            (int) $case['farmer_id'],
            'Information Requested: ' . $case['case_number'],
            'Your assigned expert requested additional information or photos.',
            'case_info_requested',
            $caseId,
            'crop_case'
        );

        return ['success' => true, 'message' => 'Request sent to farmer.'];
    }

    /**
     * Sends a case-scoped message (with optional image attachment) and notifies the other party.
     *
     * @param array<string, mixed> $file
     * @return array{success: bool, message: string}
     */
    public function sendMessage(int $caseId, int $senderId, string $senderRole, string $text, array $file = []): array
    {
        $text = trim($text);
        if ($text === '') {
            return ['success' => false, 'message' => 'Message text cannot be empty.'];
        }

        $case = $this->getCaseDetailsForUser($caseId, $senderId, $senderRole);
        if (!$case) {
            return ['success' => false, 'message' => 'Unauthorized access to this crop case.'];
        }

        $att = $this->saveSingleAttachment($caseId, $file);
        if (!$att['valid']) {
            return ['success' => false, 'message' => (string) $att['error']];
        }

        try {
            $this->pdo->beginTransaction();

            $this->pdo->prepare(
                'INSERT INTO crop_case_messages (case_id, sender_id, message_text, attachment_path)
                 VALUES (:cid, :uid, :msg, :att)'
            )->execute([
                ':cid' => $caseId,
                ':uid' => $senderId,
                ':msg' => $text,
                ':att' => $att['path'],
            ]);

            // If farmer responds while awaiting_farmer, transition back to in_progress
            if ($senderRole === 'farmer' && $case['status'] === 'awaiting_farmer') {
                $this->pdo->prepare('UPDATE crop_cases SET status = "in_progress" WHERE case_id = :cid')
                    ->execute([':cid' => $caseId]);
                $this->recordStatusHistory($caseId, 'awaiting_farmer', 'in_progress', $senderId, 'Farmer provided requested response.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['success' => false, 'message' => 'Unable to send message.'];
        }

        // Notify counterpart
        $caseNo = (string) $case['case_number'];
        if ($senderRole === 'farmer') {
            foreach ($case['assignments'] as $asg) {
                if ($asg['assignment_status'] === 'active') {
                    $this->notifier->notifyUser(
                        (int) $asg['expert_id'],
                        'Farmer Replied on ' . $caseNo,
                        mb_substr($text, 0, 120),
                        'case_message',
                        $caseId,
                        'crop_case'
                    );
                }
            }
        } else {
            $this->notifier->notifyUser(
                (int) $case['farmer_id'],
                'New Message on ' . $caseNo,
                mb_substr($text, 0, 120),
                'case_message',
                $caseId,
                'crop_case'
            );
        }

        return ['success' => true, 'message' => 'Message sent.'];
    }

    /**
     * Allows a farmer to upload additional requested photographs (respecting max 5 total).
     *
     * @param array<string, mixed> $files
     * @return array{success: bool, message: string}
     */
    public function addAdditionalFarmerImages(int $caseId, int $farmerId, array $files): array
    {
        $case = $this->getCaseDetailsForUser($caseId, $farmerId, 'farmer');
        if (!$case) {
            return ['success' => false, 'message' => 'Unauthorized crop case access.'];
        }

        $existingCount = count($case['images']);
        $imgCheck      = $this->validateMultipleImages($files, $existingCount);
        if (!$imgCheck['valid']) {
            return ['success' => false, 'message' => (string) $imgCheck['error']];
        }
        if (empty($imgCheck['items'])) {
            return ['success' => false, 'message' => 'Please select at least one image to upload.'];
        }

        if (!is_dir(UPLOAD_CROPS_PATH)) {
            @mkdir(UPLOAD_CROPS_PATH, 0755, true);
        }

        $imgStmt = $this->pdo->prepare('INSERT INTO case_images (case_id, image_path) VALUES (:cid, :path)');
        foreach ($imgCheck['items'] as $item) {
            $fname = sprintf('case_%d_%s.%s', $caseId, bin2hex(random_bytes(8)), $item['ext']);
            if (move_uploaded_file($item['tmp'], UPLOAD_CROPS_PATH . DIRECTORY_SEPARATOR . $fname)) {
                $imgStmt->execute([':cid' => $caseId, ':path' => 'uploads/crops/' . $fname]);
            }
        }

        return ['success' => true, 'message' => 'Additional photographs uploaded.'];
    }

    /**
     * Marks a case as resolved by an assigned expert or admin.
     *
     * @return array{success: bool, message: string}
     */
    public function resolveCase(int $caseId, int $actorId, string $actorRole): array
    {
        $case = $this->getCaseDetailsForUser($caseId, $actorId, $actorRole);
        if (!$case || !in_array($actorRole, ['expert', 'admin'], true)) {
            return ['success' => false, 'message' => 'Unauthorized to resolve this case.'];
        }

        $oldStatus = (string) $case['status'];
        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare('UPDATE crop_cases SET status = "resolved", is_flagged_delayed = 0 WHERE case_id = :cid')
                ->execute([':cid' => $caseId]);
            $this->pdo->prepare('UPDATE case_assignments SET assignment_status = "completed" WHERE case_id = :cid AND assignment_status = "active"')
                ->execute([':cid' => $caseId]);
            $this->recordStatusHistory($caseId, $oldStatus, 'resolved', $actorId, 'Case marked as resolved.');
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['success' => false, 'message' => 'Unable to resolve case.'];
        }

        $this->notifier->notifyUser(
            (int) $case['farmer_id'],
            'Case Resolved: ' . $case['case_number'],
            sprintf('Your crop case "%s" has been marked as resolved.', $case['problem_title']),
            'case_resolved',
            $caseId,
            'crop_case'
        );

        return ['success' => true, 'message' => 'Crop case marked as resolved.'];
    }
}
