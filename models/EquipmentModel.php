<?php
/**
 * AgriAssist - Equipment Management Model (Phase 7)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/NotificationModel.php';

class EquipmentModel
{
    public const MAX_IMAGES = 5;
    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5 MB

    public const AVAILABILITY_STATUSES = ['available', 'unavailable', 'maintenance'];
    public const APPROVAL_STATUSES     = ['pending', 'approved', 'rejected', 'inactive'];

    private PDO $pdo;
    private NotificationModel $notifier;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? getDBConnection();
        if (!$conn instanceof PDO) {
            throw new RuntimeException('Database connection unavailable.');
        }
        $this->pdo      = $conn;
        $this->notifier = new NotificationModel($this->pdo);
    }

    /**
     * Returns active equipment categories.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveCategories(): array
    {
        $stmt = $this->pdo->query(
            'SELECT category_id, category_name, description
             FROM equipment_categories
             WHERE is_active = 1
             ORDER BY category_name ASC'
        );
        return $stmt ? $stmt->fetchAll() : [];
    }

    /**
     * Validates up to 5 uploaded equipment images (JPG, PNG, WEBP <= 5MB).
     *
     * @return array{valid: bool, message: string, items: array<int, array<string, mixed>>}
     */
    public function validateImages(array $files, int $existingCount = 0): array
    {
        if (empty($files['name'])) {
            return ['valid' => true, 'message' => '', 'items' => []];
        }

        $names  = is_array($files['name']) ? $files['name'] : [$files['name']];
        $tmps   = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
        $errors = is_array($files['error']) ? $files['error'] : [$files['error']];
        $sizes  = is_array($files['size']) ? $files['size'] : [$files['size']];

        $items = [];
        $allowedMime = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        foreach ($names as $idx => $origName) {
            $err = (int) ($errors[$idx] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($err !== UPLOAD_ERR_OK) {
                return ['valid' => false, 'message' => 'One of the equipment images failed to upload.', 'items' => []];
            }

            $size = (int) ($sizes[$idx] ?? 0);
            if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
                return ['valid' => false, 'message' => 'Each equipment image must be 5 MB or smaller.', 'items' => []];
            }

            $tmpPath = (string) ($tmps[$idx] ?? '');
            if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
                return ['valid' => false, 'message' => 'Invalid uploaded image file.', 'items' => []];
            }

            $mime = (string) $finfo->file($tmpPath);
            if (!isset($allowedMime[$mime])) {
                return ['valid' => false, 'message' => 'Only JPG, PNG, and WEBP images are allowed.', 'items' => []];
            }

            $items[] = [
                'tmp_name' => $tmpPath,
                'ext'      => $allowedMime[$mime],
            ];
        }

        if ($existingCount + count($items) > self::MAX_IMAGES) {
            return ['valid' => false, 'message' => 'You can upload at most ' . self::MAX_IMAGES . ' images per equipment listing.', 'items' => []];
        }

        return ['valid' => true, 'message' => '', 'items' => $items];
    }

    /**
     * Validates equipment input fields.
     *
     * @return array{valid: bool, message: string, clean?: array<string, mixed>}
     */
    private function validateEquipmentInput(array $data): array
    {
        $categoryId  = (int) ($data['category_id'] ?? 0);
        $name        = trim((string) ($data['equipment_name'] ?? ''));
        $brand       = trim((string) ($data['brand'] ?? ''));
        $model       = trim((string) ($data['model'] ?? ''));
        $yearRaw     = trim((string) ($data['manufacturing_year'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $priceRaw    = trim((string) ($data['rental_price_per_day'] ?? ''));
        $depositRaw  = trim((string) ($data['security_deposit'] ?? '0'));
        $village     = trim((string) ($data['village'] ?? ''));
        $taluka      = trim((string) ($data['taluka'] ?? ''));
        $district    = trim((string) ($data['district'] ?? ''));
        $state       = trim((string) ($data['state'] ?? ''));

        if ($categoryId <= 0) {
            return ['valid' => false, 'message' => 'Please select an equipment category.'];
        }
        $catChk = $this->pdo->prepare('SELECT category_id FROM equipment_categories WHERE category_id = :cid AND is_active = 1 LIMIT 1');
        $catChk->execute([':cid' => $categoryId]);
        if (!$catChk->fetch()) {
            return ['valid' => false, 'message' => 'Selected equipment category is invalid.'];
        }

        if ($name === '' || mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            return ['valid' => false, 'message' => 'Equipment name must be between 3 and 150 characters.'];
        }
        if (!is_numeric($priceRaw) || (float) $priceRaw <= 0) {
            return ['valid' => false, 'message' => 'Rental price per day must be greater than 0.'];
        }
        if (!is_numeric($depositRaw) || (float) $depositRaw < 0) {
            return ['valid' => false, 'message' => 'Security deposit cannot be negative.'];
        }

        $year = null;
        if ($yearRaw !== '') {
            if (!ctype_digit($yearRaw) || (int) $yearRaw < 1970 || (int) $yearRaw > ((int) date('Y') + 1)) {
                return ['valid' => false, 'message' => 'Please enter a valid manufacturing year.'];
            }
            $year = (int) $yearRaw;
        }

        if ($district === '' || $state === '') {
            return ['valid' => false, 'message' => 'District and State are required for equipment location.'];
        }

        return [
            'valid'   => true,
            'message' => '',
            'clean'   => [
                'category_id'          => $categoryId,
                'equipment_name'       => $name,
                'brand'                => $brand !== '' ? $brand : null,
                'model'                => $model !== '' ? $model : null,
                'manufacturing_year'   => $year,
                'description'          => $description !== '' ? $description : null,
                'rental_price_per_day' => round((float) $priceRaw, 2),
                'security_deposit'     => round((float) $depositRaw, 2),
                'village'              => $village !== '' ? $village : null,
                'taluka'               => $taluka !== '' ? $taluka : null,
                'district'             => $district,
                'state'                => $state,
            ],
        ];
    }

    /**
     * Owner creates a new equipment listing (defaults to pending admin approval).
     *
     * @return array{success: bool, message: string, equipment_id?: int}
     */
    public function createEquipment(int $ownerId, array $data, array $files = []): array
    {
        $val = $this->validateEquipmentInput($data);
        if (!$val['valid']) {
            return ['success' => false, 'message' => $val['message']];
        }
        $clean = $val['clean'];

        $imgVal = $this->validateImages($files, 0);
        if (!$imgVal['valid']) {
            return ['success' => false, 'message' => $imgVal['message']];
        }

        $savedFiles = [];
        try {
            $this->pdo->beginTransaction();

            $ins = $this->pdo->prepare(
                'INSERT INTO equipment (
                    owner_id, category_id, equipment_name, brand, model, manufacturing_year,
                    description, rental_price_per_day, security_deposit,
                    village, taluka, district, state,
                    approval_status, availability_status
                 ) VALUES (
                    :oid, :cid, :name, :brand, :model, :year,
                    :desc, :price, :dep,
                    :vil, :tal, :dist, :st,
                    "pending", "available"
                 )'
            );
            $ins->execute([
                ':oid'   => $ownerId,
                ':cid'   => $clean['category_id'],
                ':name'  => $clean['equipment_name'],
                ':brand' => $clean['brand'],
                ':model' => $clean['model'],
                ':year'  => $clean['manufacturing_year'],
                ':desc'  => $clean['description'],
                ':price' => $clean['rental_price_per_day'],
                ':dep'   => $clean['security_deposit'],
                ':vil'   => $clean['village'],
                ':tal'   => $clean['taluka'],
                ':dist'  => $clean['district'],
                ':st'    => $clean['state'],
            ]);

            $equipmentId = (int) $this->pdo->lastInsertId();

            if (!empty($imgVal['items'])) {
                if (!is_dir(UPLOAD_EQUIPMENT_PATH)) {
                    @mkdir(UPLOAD_EQUIPMENT_PATH, 0755, true);
                }
                $imgIns = $this->pdo->prepare(
                    'INSERT INTO equipment_images (equipment_id, image_path, is_primary) VALUES (:eid, :path, :prim)'
                );
                foreach ($imgVal['items'] as $i => $item) {
                    $fileName = sprintf('eq_%d_%s_%s.%s', $equipmentId, date('YmdHis'), bin2hex(random_bytes(4)), $item['ext']);
                    $destAbs  = UPLOAD_EQUIPMENT_PATH . DIRECTORY_SEPARATOR . $fileName;
                    $destRel  = 'uploads/equipment/' . $fileName;
                    if (!move_uploaded_file($item['tmp_name'], $destAbs)) {
                        throw new RuntimeException('Failed to save uploaded equipment image.');
                    }
                    $savedFiles[] = $destAbs;
                    $imgIns->execute([
                        ':eid'  => $equipmentId,
                        ':path' => $destRel,
                        ':prim' => $i === 0 ? 1 : 0,
                    ]);
                }
            }

            $this->pdo->commit();

            $this->notifier->notifyAdmins(
                'New Equipment Pending Approval',
                "New equipment listing \"{$clean['equipment_name']}\" ({$clean['district']}) has been submitted for approval.",
                'equipment',
                $equipmentId
            );

            return [
                'success'      => true,
                'message'      => 'Equipment added successfully and submitted for administrator approval.',
                'equipment_id' => $equipmentId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            foreach ($savedFiles as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
            error_log('[AgriAssist Equipment Create Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to add equipment. Please try again.'];
        }
    }

    /**
     * Owner updates own equipment listing.
     *
     * @param array<int, int> $deleteImageIds
     * @return array{success: bool, message: string}
     */
    public function updateEquipment(int $equipmentId, int $ownerId, array $data, array $files = [], array $deleteImageIds = []): array
    {
        $existing = $this->getEquipmentForOwner($equipmentId, $ownerId);
        if (!$existing) {
            return ['success' => false, 'message' => 'Equipment not found or access denied.'];
        }

        $val = $this->validateEquipmentInput($data);
        if (!$val['valid']) {
            return ['success' => false, 'message' => $val['message']];
        }
        $clean = $val['clean'];

        $availStatus = (string) ($data['availability_status'] ?? $existing['availability_status']);
        if (!in_array($availStatus, self::AVAILABILITY_STATUSES, true)) {
            $availStatus = (string) $existing['availability_status'];
        }

        $delIds = array_values(array_filter(array_map('intval', $deleteImageIds), fn($v) => $v > 0));
        $remainingCount = max(0, count($existing['images']) - count($delIds));

        $imgVal = $this->validateImages($files, $remainingCount);
        if (!$imgVal['valid']) {
            return ['success' => false, 'message' => $imgVal['message']];
        }

        $savedFiles = [];
        $filesToUnlink = [];

        try {
            $this->pdo->beginTransaction();

            // Re-submit for approval if previously rejected
            $newApproval = $existing['approval_status'] === 'rejected' ? 'pending' : (string) $existing['approval_status'];

            $upd = $this->pdo->prepare(
                'UPDATE equipment
                 SET category_id = :cid,
                     equipment_name = :name,
                     brand = :brand,
                     model = :model,
                     manufacturing_year = :year,
                     description = :desc,
                     rental_price_per_day = :price,
                     security_deposit = :dep,
                     village = :vil,
                     taluka = :tal,
                     district = :dist,
                     state = :st,
                     availability_status = :avail,
                     approval_status = :appr
                 WHERE equipment_id = :eid AND owner_id = :oid'
            );
            $upd->execute([
                ':cid'   => $clean['category_id'],
                ':name'  => $clean['equipment_name'],
                ':brand' => $clean['brand'],
                ':model' => $clean['model'],
                ':year'  => $clean['manufacturing_year'],
                ':desc'  => $clean['description'],
                ':price' => $clean['rental_price_per_day'],
                ':dep'   => $clean['security_deposit'],
                ':vil'   => $clean['village'],
                ':tal'   => $clean['taluka'],
                ':dist'  => $clean['district'],
                ':st'    => $clean['state'],
                ':avail' => $availStatus,
                ':appr'  => $newApproval,
                ':eid'   => $equipmentId,
                ':oid'   => $ownerId,
            ]);

            if (!empty($delIds)) {
                $ph = implode(',', array_fill(0, count($delIds), '?'));
                $selDel = $this->pdo->prepare("SELECT image_id, image_path FROM equipment_images WHERE equipment_id = ? AND image_id IN ({$ph})");
                $selDel->execute(array_merge([$equipmentId], $delIds));
                foreach ($selDel->fetchAll() as $imgRow) {
                    $filesToUnlink[] = BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $imgRow['image_path']);
                }
                $delStmt = $this->pdo->prepare("DELETE FROM equipment_images WHERE equipment_id = ? AND image_id IN ({$ph})");
                $delStmt->execute(array_merge([$equipmentId], $delIds));
            }

            if (!empty($imgVal['items'])) {
                if (!is_dir(UPLOAD_EQUIPMENT_PATH)) {
                    @mkdir(UPLOAD_EQUIPMENT_PATH, 0755, true);
                }
                $primCheck = $this->pdo->prepare('SELECT COUNT(*) FROM equipment_images WHERE equipment_id = :eid AND is_primary = 1');
                $primCheck->execute([':eid' => $equipmentId]);
                $hasPrimary = (int) $primCheck->fetchColumn() > 0;

                $imgIns = $this->pdo->prepare(
                    'INSERT INTO equipment_images (equipment_id, image_path, is_primary) VALUES (:eid, :path, :prim)'
                );
                foreach ($imgVal['items'] as $i => $item) {
                    $fileName = sprintf('eq_%d_%s_%s.%s', $equipmentId, date('YmdHis'), bin2hex(random_bytes(4)), $item['ext']);
                    $destAbs  = UPLOAD_EQUIPMENT_PATH . DIRECTORY_SEPARATOR . $fileName;
                    $destRel  = 'uploads/equipment/' . $fileName;
                    if (!move_uploaded_file($item['tmp_name'], $destAbs)) {
                        throw new RuntimeException('Failed to save uploaded equipment image.');
                    }
                    $savedFiles[] = $destAbs;
                    $isPrim = (!$hasPrimary && $i === 0) ? 1 : 0;
                    if ($isPrim === 1) {
                        $hasPrimary = true;
                    }
                    $imgIns->execute([
                        ':eid'  => $equipmentId,
                        ':path' => $destRel,
                        ':prim' => $isPrim,
                    ]);
                }
            }

            $this->pdo->commit();

            foreach ($filesToUnlink as $oldFile) {
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }

            return ['success' => true, 'message' => 'Equipment updated successfully.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            foreach ($savedFiles as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
            error_log('[AgriAssist Equipment Update Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to update equipment.'];
        }
    }

    /**
     * Owner deletes own equipment if it has no pending or confirmed bookings.
     *
     * @return array{success: bool, message: string}
     */
    public function deleteEquipment(int $equipmentId, int $ownerId): array
    {
        $existing = $this->getEquipmentForOwner($equipmentId, $ownerId);
        if (!$existing) {
            return ['success' => false, 'message' => 'Equipment not found or access denied.'];
        }

        $bkChk = $this->pdo->prepare(
            'SELECT COUNT(*) FROM equipment_bookings
             WHERE equipment_id = :eid AND booking_status IN ("pending", "confirmed")'
        );
        $bkChk->execute([':eid' => $equipmentId]);
        if ((int) $bkChk->fetchColumn() > 0) {
            return ['success' => false, 'message' => 'Cannot delete equipment with pending or confirmed bookings.'];
        }

        // Also check if historical bookings exist (FK restrict) -> mark inactive instead of hard delete if bookings exist
        $histChk = $this->pdo->prepare('SELECT COUNT(*) FROM equipment_bookings WHERE equipment_id = :eid');
        $histChk->execute([':eid' => $equipmentId]);
        if ((int) $histChk->fetchColumn() > 0) {
            $this->pdo->prepare(
                'UPDATE equipment SET approval_status = "inactive", availability_status = "unavailable"
                 WHERE equipment_id = :eid AND owner_id = :oid'
            )->execute([':eid' => $equipmentId, ':oid' => $ownerId]);
            return ['success' => true, 'message' => 'Equipment archived (inactive) because past booking records exist.'];
        }

        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare('DELETE FROM equipment_images WHERE equipment_id = :eid')->execute([':eid' => $equipmentId]);
            $this->pdo->prepare('DELETE FROM equipment_availability WHERE equipment_id = :eid')->execute([':eid' => $equipmentId]);
            $this->pdo->prepare('DELETE FROM equipment WHERE equipment_id = :eid AND owner_id = :oid')
                ->execute([':eid' => $equipmentId, ':oid' => $ownerId]);
            $this->pdo->commit();

            foreach ($existing['images'] as $img) {
                $abs = BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $img['image_path']);
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }

            return ['success' => true, 'message' => 'Equipment deleted successfully.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Equipment Delete Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to delete equipment.'];
        }
    }

    /**
     * Owner toggles equipment availability_status.
     *
     * @return array{success: bool, message: string}
     */
    public function setAvailabilityStatus(int $equipmentId, int $ownerId, string $status): array
    {
        if (!in_array($status, self::AVAILABILITY_STATUSES, true)) {
            return ['success' => false, 'message' => 'Invalid availability status.'];
        }

        $stmt = $this->pdo->prepare(
            'UPDATE equipment SET availability_status = :st WHERE equipment_id = :eid AND owner_id = :oid'
        );
        $stmt->execute([':st' => $status, ':eid' => $equipmentId, ':oid' => $ownerId]);

        if ($stmt->rowCount() === 0) {
            $chk = $this->pdo->prepare('SELECT equipment_id FROM equipment WHERE equipment_id = :eid AND owner_id = :oid');
            $chk->execute([':eid' => $equipmentId, ':oid' => $ownerId]);
            if (!$chk->fetch()) {
                return ['success' => false, 'message' => 'Equipment not found or access denied.'];
            }
        }

        return ['success' => true, 'message' => 'Availability status updated to ' . $status . '.'];
    }

    /**
     * Owner blocks a date range for maintenance or personal use.
     *
     * @return array{success: bool, message: string}
     */
    public function addBlockedDates(int $equipmentId, int $ownerId, string $startDate, string $endDate, string $reason = ''): array
    {
        if (!$this->getEquipmentForOwner($equipmentId, $ownerId)) {
            return ['success' => false, 'message' => 'Equipment not found or access denied.'];
        }
        $sTs = strtotime($startDate);
        $eTs = strtotime($endDate);
        if ($sTs === false || $eTs === false || $eTs < $sTs) {
            return ['success' => false, 'message' => 'Please enter a valid start and end date range.'];
        }

        $ins = $this->pdo->prepare(
            'INSERT INTO equipment_availability (equipment_id, unavailable_start_date, unavailable_end_date, reason, created_by)
             VALUES (:eid, :s, :e, :r, :uid)'
        );
        $ins->execute([
            ':eid' => $equipmentId,
            ':s'   => date('Y-m-d', $sTs),
            ':e'   => date('Y-m-d', $eTs),
            ':r'   => trim($reason) !== '' ? trim($reason) : null,
            ':uid' => $ownerId,
        ]);

        return ['success' => true, 'message' => 'Unavailable dates added.'];
    }

    /**
     * Lists all equipment owned by $ownerId.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listOwnerEquipment(int $ownerId, string $approvalFilter = ''): array
    {
        $sql = 'SELECT e.*, ec.category_name,
                       (SELECT ei.image_path FROM equipment_images ei WHERE ei.equipment_id = e.equipment_id ORDER BY ei.is_primary DESC, ei.image_id ASC LIMIT 1) AS primary_image,
                       (SELECT COUNT(*) FROM equipment_bookings eb WHERE eb.equipment_id = e.equipment_id AND eb.booking_status = "pending") AS pending_bookings,
                       (SELECT COUNT(*) FROM reviews r WHERE r.equipment_id = e.equipment_id AND r.moderation_status = "approved") AS review_count,
                       (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.equipment_id = e.equipment_id AND r.moderation_status = "approved") AS avg_rating
                FROM equipment e
                JOIN equipment_categories ec ON e.category_id = ec.category_id
                WHERE e.owner_id = :oid';
        $params = [':oid' => $ownerId];

        if ($approvalFilter !== '' && in_array($approvalFilter, self::APPROVAL_STATUSES, true)) {
            $sql .= ' AND e.approval_status = :appr';
            $params[':appr'] = $approvalFilter;
        }
        $sql .= ' ORDER BY e.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Fetches equipment owned by $ownerId (IDOR-safe), including images and blocked dates.
     *
     * @return array<string, mixed>|null
     */
    public function getEquipmentForOwner(int $equipmentId, int $ownerId): ?array
    {
        $eq = $this->getEquipmentById($equipmentId);
        if (!$eq || (int) $eq['owner_id'] !== $ownerId) {
            return null;
        }
        return $eq;
    }

    /**
     * Fetches full equipment details, images, owner info, and blocked dates.
     *
     * @return array<string, mixed>|null
     */
    public function getEquipmentById(int $equipmentId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT e.*, ec.category_name, u.full_name AS owner_name, u.phone AS owner_phone, u.email AS owner_email
             FROM equipment e
             JOIN equipment_categories ec ON e.category_id = ec.category_id
             JOIN users u ON e.owner_id = u.user_id
             WHERE e.equipment_id = :eid
             LIMIT 1'
        );
        $stmt->execute([':eid' => $equipmentId]);
        $eq = $stmt->fetch();
        if (!$eq) {
            return null;
        }

        $imgStmt = $this->pdo->prepare(
            'SELECT image_id, image_path, is_primary, uploaded_at
             FROM equipment_images
             WHERE equipment_id = :eid
             ORDER BY is_primary DESC, image_id ASC'
        );
        $imgStmt->execute([':eid' => $equipmentId]);
        $eq['images'] = $imgStmt->fetchAll();

        $blkStmt = $this->pdo->prepare(
            'SELECT availability_id, unavailable_start_date, unavailable_end_date, reason
             FROM equipment_availability
             WHERE equipment_id = :eid AND unavailable_end_date >= CURDATE()
             ORDER BY unavailable_start_date ASC'
        );
        $blkStmt->execute([':eid' => $equipmentId]);
        $eq['blocked_dates'] = $blkStmt->fetchAll();

        return $eq;
    }

    /**
     * Admin: Lists all equipment with optional approval status & search filter.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAdminEquipment(string $status = '', string $search = ''): array
    {
        $sql = 'SELECT e.*, ec.category_name, u.full_name AS owner_name, u.email AS owner_email,
                       (SELECT ei.image_path FROM equipment_images ei WHERE ei.equipment_id = e.equipment_id ORDER BY ei.is_primary DESC, ei.image_id ASC LIMIT 1) AS primary_image
                FROM equipment e
                JOIN equipment_categories ec ON e.category_id = ec.category_id
                JOIN users u ON e.owner_id = u.user_id
                WHERE 1=1';
        $params = [];

        if ($status !== '' && in_array($status, self::APPROVAL_STATUSES, true)) {
            $sql .= ' AND e.approval_status = :st';
            $params[':st'] = $status;
        }

        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND (e.equipment_name LIKE :q1 OR e.district LIKE :q2 OR u.full_name LIKE :q3 OR ec.category_name LIKE :q4)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $sql .= ' ORDER BY FIELD(e.approval_status, "pending", "approved", "rejected", "inactive"), e.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Admin: Approves, rejects, or deactivates an equipment listing.
     *
     * @return array{success: bool, message: string}
     */
    public function moderateEquipment(int $equipmentId, int $adminId, string $decision, string $remarks = ''): array
    {
        if (!in_array($decision, ['approved', 'rejected', 'inactive'], true)) {
            return ['success' => false, 'message' => 'Invalid moderation action.'];
        }
        $remarks = trim($remarks);
        if ($decision === 'rejected' && $remarks === '') {
            return ['success' => false, 'message' => 'Please provide rejection remarks for the equipment owner.'];
        }

        $eq = $this->getEquipmentById($equipmentId);
        if (!$eq) {
            return ['success' => false, 'message' => 'Equipment listing not found.'];
        }

        $upd = $this->pdo->prepare(
            'UPDATE equipment
             SET approval_status = :st,
                 admin_remarks = :rem
             WHERE equipment_id = :eid'
        );
        $upd->execute([
            ':st'  => $decision,
            ':rem' => $remarks !== '' ? $remarks : null,
            ':eid' => $equipmentId,
        ]);

        $label = match ($decision) {
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            default    => 'Marked Inactive',
        };
        $msg = "Your equipment \"{$eq['equipment_name']}\" has been {$label} by Admin.";
        if ($remarks !== '') {
            $msg .= " Remarks: {$remarks}";
        }
        $this->notifier->notifyUser(
            (int) $eq['owner_id'],
            "Equipment {$label}",
            $msg,
            'equipment',
            $equipmentId
        );

        return ['success' => true, 'message' => "Equipment listing {$label} successfully."];
    }

    /**
     * Farmer: Browses approved and available equipment with search/filter options.
     *
     * @return array<int, array<string, mixed>>
     */
    public function browseApprovedEquipment(array $filters = []): array
    {
        $sql = 'SELECT e.*, ec.category_name, u.full_name AS owner_name,
                       (SELECT ei.image_path FROM equipment_images ei WHERE ei.equipment_id = e.equipment_id ORDER BY ei.is_primary DESC, ei.image_id ASC LIMIT 1) AS primary_image,
                       (SELECT COUNT(*) FROM reviews r WHERE r.equipment_id = e.equipment_id AND r.moderation_status = "approved") AS review_count,
                       (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.equipment_id = e.equipment_id AND r.moderation_status = "approved") AS avg_rating
                FROM equipment e
                JOIN equipment_categories ec ON e.category_id = ec.category_id
                JOIN users u ON e.owner_id = u.user_id
                WHERE e.approval_status = "approved" AND e.availability_status = "available" AND u.status = "active"';
        $params = [];

        $catId = (int) ($filters['category_id'] ?? 0);
        if ($catId > 0) {
            $sql .= ' AND e.category_id = :cid';
            $params[':cid'] = $catId;
        }

        $district = trim((string) ($filters['district'] ?? ''));
        if ($district !== '') {
            $sql .= ' AND e.district LIKE :dist';
            $params[':dist'] = '%' . $district . '%';
        }

        $maxPrice = trim((string) ($filters['max_price'] ?? ''));
        if ($maxPrice !== '' && is_numeric($maxPrice) && (float) $maxPrice > 0) {
            $sql .= ' AND e.rental_price_per_day <= :maxp';
            $params[':maxp'] = (float) $maxPrice;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (e.equipment_name LIKE :q1 OR e.brand LIKE :q2 OR e.model LIKE :q3 OR e.description LIKE :q4 OR e.district LIKE :q5)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        $sql .= ' ORDER BY e.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
