<?php
/**
 * AgriAssist - Farmer Inquiry Management Model (Phase 13)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/NotificationModel.php';

class InquiryModel
{
    public const CATEGORIES = [
        'Crop Advisory',
        'Soil & Fertilizer',
        'Pest & Disease',
        'Irrigation & Water',
        'Equipment & Rental',
        'Account & General',
    ];

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];
    public const STATUSES   = ['open', 'assigned', 'in_progress', 'answered', 'awaiting_farmer', 'resolved', 'closed'];
    public const MAX_ATTACHMENT_BYTES = 5 * 1024 * 1024; // 5 MB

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
     * @return array{valid: bool, message: string, tmp_name?: string, ext?: string}
     */
    private function validateAttachment(array $file): array
    {
        if (empty($file['name']) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['valid' => true, 'message' => ''];
        }
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'message' => 'Attachment upload failed.'];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_ATTACHMENT_BYTES) {
            return ['valid' => false, 'message' => 'Attachment must be 5 MB or smaller.'];
        }
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['valid' => false, 'message' => 'Invalid uploaded file.'];
        }

        $allowed = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
        ];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($tmpPath);
        if (!isset($allowed[$mime])) {
            return ['valid' => false, 'message' => 'Attachment must be JPG, PNG, WEBP, or PDF.'];
        }

        return ['valid' => true, 'message' => '', 'tmp_name' => $tmpPath, 'ext' => $allowed[$mime]];
    }

    private function saveAttachment(array $val, string $prefix): ?string
    {
        if (empty($val['tmp_name'])) {
            return null;
        }
        if (!is_dir(UPLOAD_INQUIRIES_PATH)) {
            @mkdir(UPLOAD_INQUIRIES_PATH, 0755, true);
        }
        $fname = sprintf('%s_%s_%s.%s', $prefix, date('YmdHis'), bin2hex(random_bytes(4)), $val['ext']);
        $abs   = UPLOAD_INQUIRIES_PATH . DIRECTORY_SEPARATOR . $fname;
        if (!move_uploaded_file($val['tmp_name'], $abs)) {
            throw new RuntimeException('Failed to save inquiry attachment.');
        }
        return 'uploads/inquiries/' . $fname;
    }

    /**
     * Farmer submits a new inquiry.
     *
     * @return array{success: bool, message: string, inquiry_id?: int, inquiry_number?: string}
     */
    public function createInquiry(int $farmerId, array $data, array $attachment = []): array
    {
        $subject  = trim((string) ($data['subject'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));
        $message  = trim((string) ($data['message'] ?? ''));
        $priority = trim((string) ($data['priority'] ?? 'medium'));

        if ($subject === '' || mb_strlen($subject) < 5 || mb_strlen($subject) > 200) {
            return ['success' => false, 'message' => 'Subject must be between 5 and 200 characters.'];
        }
        if (!in_array($category, self::CATEGORIES, true)) {
            return ['success' => false, 'message' => 'Please select a valid inquiry category.'];
        }
        if ($message === '' || mb_strlen($message) < 15) {
            return ['success' => false, 'message' => 'Please describe your inquiry in at least 15 characters.'];
        }
        if (!in_array($priority, self::PRIORITIES, true)) {
            $priority = 'medium';
        }

        $attVal = $this->validateAttachment($attachment);
        if (!$attVal['valid']) {
            return ['success' => false, 'message' => $attVal['message']];
        }

        $savedRel = null;
        try {
            $this->pdo->beginTransaction();

            $savedRel    = $this->saveAttachment($attVal, 'inq');
            $isEscalated = $priority === 'urgent' ? 1 : 0;

            $ins = $this->pdo->prepare(
                'INSERT INTO inquiries (farmer_id, category, subject, message, attachment_path, priority, status, is_escalated)
                 VALUES (:fid, :cat, :subj, :msg, :att, :prio, "open", :esc)'
            );
            $ins->execute([
                ':fid'  => $farmerId,
                ':cat'  => $category,
                ':subj' => $subject,
                ':msg'  => $message,
                ':att'  => $savedRel,
                ':prio' => $priority,
                ':esc'  => $isEscalated,
            ]);

            $inquiryId     = (int) $this->pdo->lastInsertId();
            $inquiryNumber = sprintf('INQ-%s-%05d', date('Y'), $inquiryId);

            $this->pdo->prepare('UPDATE inquiries SET inquiry_number = :num WHERE inquiry_id = :id')
                ->execute([':num' => $inquiryNumber, ':id' => $inquiryId]);

            $this->recordStatusHistory($inquiryId, null, 'open', $farmerId, 'Inquiry submitted by farmer.');
            $this->pdo->commit();

            $this->notifier->notifyAdmins(
                $priority === 'urgent' ? 'Urgent Inquiry Submitted' : 'New Farmer Inquiry',
                "Inquiry {$inquiryNumber}: \"{$subject}\" ({$category}) submitted.",
                'inquiry',
                $inquiryId,
                'inquiry'
            );

            return [
                'success'        => true,
                'message'        => "Inquiry {$inquiryNumber} submitted successfully.",
                'inquiry_id'     => $inquiryId,
                'inquiry_number' => $inquiryNumber,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($savedRel !== null) {
                $abs = BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $savedRel);
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
            error_log('[AgriAssist Create Inquiry Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to submit inquiry.'];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getEligibleExperts(): array
    {
        $stmt = $this->pdo->query(
            'SELECT u.user_id, u.full_name, u.email, ep.specialization
             FROM users u
             LEFT JOIN expert_profiles ep ON u.user_id = ep.expert_id
             WHERE u.role = "expert" AND u.status = "active" AND u.approval_status = "approved"
             ORDER BY u.full_name ASC'
        );
        return $stmt ? $stmt->fetchAll() : [];
    }

    /**
     * Admin-only: Assigns or reassigns an active approved Expert to an inquiry.
     *
     * @return array{success: bool, message: string}
     */
    public function assignExpert(int $inquiryId, int $expertId, int $adminId, string $remarks = ''): array
    {
        $expChk = $this->pdo->prepare(
            'SELECT user_id, full_name FROM users
             WHERE user_id = :eid AND role = "expert" AND status = "active" AND approval_status = "approved"
             LIMIT 1'
        );
        $expChk->execute([':eid' => $expertId]);
        $expert = $expChk->fetch();
        if (!$expert) {
            return ['success' => false, 'message' => 'Selected expert must be active and approved.'];
        }

        try {
            $this->pdo->beginTransaction();

            $inqStmt = $this->pdo->prepare('SELECT * FROM inquiries WHERE inquiry_id = :id LIMIT 1 FOR UPDATE');
            $inqStmt->execute([':id' => $inquiryId]);
            $inq = $inqStmt->fetch();
            if (!$inq) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Inquiry not found.'];
            }

            $oldActive = $this->pdo->prepare(
                'SELECT assignment_id FROM inquiry_assignments WHERE inquiry_id = :id AND assignment_status = "active" LIMIT 1'
            );
            $oldActive->execute([':id' => $inquiryId]);
            $isReassign = (bool) $oldActive->fetch();

            $this->pdo->prepare(
                'UPDATE inquiry_assignments SET assignment_status = "reassigned" WHERE inquiry_id = :id AND assignment_status = "active"'
            )->execute([':id' => $inquiryId]);

            $this->pdo->prepare(
                'INSERT INTO inquiry_assignments (inquiry_id, expert_id, assigned_by_admin_id, assignment_status, remarks)
                 VALUES (:iid, :eid, :aid, "active", :rem)'
            )->execute([
                ':iid' => $inquiryId,
                ':eid' => $expertId,
                ':aid' => $adminId,
                ':rem' => trim($remarks) !== '' ? trim($remarks) : null,
            ]);

            $oldStatus = (string) $inq['status'];
            $newStatus = in_array($oldStatus, ['resolved', 'closed'], true) ? $oldStatus : 'assigned';

            $this->pdo->prepare('UPDATE inquiries SET status = :st WHERE inquiry_id = :id')
                ->execute([':st' => $newStatus, ':id' => $inquiryId]);

            $note = ($isReassign ? 'Reassigned' : 'Assigned') . " to Expert {$expert['full_name']}.";
            if (trim($remarks) !== '') {
                $note .= ' ' . trim($remarks);
            }
            $this->recordStatusHistory($inquiryId, $oldStatus, $newStatus, $adminId, $note);

            $this->pdo->commit();

            $num = (string) ($inq['inquiry_number'] ?: ('#' . $inquiryId));
            $this->notifier->notifyUser(
                $expertId,
                $isReassign ? 'Inquiry Reassigned to You' : 'New Inquiry Assigned',
                "Inquiry {$num} (\"{$inq['subject']}\") has been assigned to you.",
                'inquiry',
                $inquiryId,
                'inquiry'
            );
            $this->notifier->notifyUser(
                (int) $inq['farmer_id'],
                'Expert Assigned to Inquiry',
                "Agricultural Expert {$expert['full_name']} has been assigned to your inquiry {$num}.",
                'inquiry',
                $inquiryId,
                'inquiry'
            );

            return ['success' => true, 'message' => "Inquiry {$num} assigned to {$expert['full_name']}."];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Assign Inquiry Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to assign inquiry.'];
        }
    }

    /**
     * Admin-only: Escalates inquiry priority and updates admin remarks.
     *
     * @return array{success: bool, message: string}
     */
    public function escalateInquiry(int $inquiryId, int $adminId, string $priority = 'urgent', string $adminRemarks = ''): array
    {
        if (!in_array($priority, self::PRIORITIES, true)) {
            return ['success' => false, 'message' => 'Invalid priority value.'];
        }
        $chk = $this->pdo->prepare('SELECT inquiry_id, inquiry_number, subject FROM inquiries WHERE inquiry_id = :id LIMIT 1');
        $chk->execute([':id' => $inquiryId]);
        $inq = $chk->fetch();
        if (!$inq) {
            return ['success' => false, 'message' => 'Inquiry not found.'];
        }

        $this->pdo->prepare(
            'UPDATE inquiries
             SET priority = :prio,
                 is_escalated = 1,
                 admin_remarks = COALESCE(NULLIF(:rem, ""), admin_remarks)
             WHERE inquiry_id = :id'
        )->execute([
            ':prio' => $priority,
            ':rem'  => trim($adminRemarks),
            ':id'   => $inquiryId,
        ]);

        $this->notifier->notifyAdmins(
            'Inquiry Escalated',
            "Inquiry {$inq['inquiry_number']} (\"{$inq['subject']}\") escalated to {$priority}.",
            'inquiry',
            $inquiryId,
            'inquiry'
        );

        return ['success' => true, 'message' => "Inquiry {$inq['inquiry_number']} escalated ({$priority})."];
    }

    /**
     * Participating Farmer, assigned Expert, or Admin sends a message in an inquiry thread.
     *
     * @return array{success: bool, message: string}
     */
    public function addMessage(int $inquiryId, int $senderId, string $senderRole, string $text, array $attachment = []): array
    {
        $text = trim($text);
        if ($text === '' || mb_strlen($text) < 2) {
            return ['success' => false, 'message' => 'Message cannot be empty.'];
        }

        $inq = $this->getInquiryDetailsForUser($inquiryId, $senderId, $senderRole);
        if (!$inq) {
            return ['success' => false, 'message' => 'Inquiry not found or access denied.'];
        }
        if ($inq['status'] === 'closed') {
            return ['success' => false, 'message' => 'Cannot post messages to a closed inquiry.'];
        }

        $attVal = $this->validateAttachment($attachment);
        if (!$attVal['valid']) {
            return ['success' => false, 'message' => $attVal['message']];
        }

        $savedRel = null;
        try {
            $this->pdo->beginTransaction();
            $savedRel = $this->saveAttachment($attVal, 'inq_msg');

            $this->pdo->prepare(
                'INSERT INTO inquiry_replies (inquiry_id, sender_id, reply_message, attachment_path)
                 VALUES (:iid, :sid, :msg, :att)'
            )->execute([
                ':iid' => $inquiryId,
                ':sid' => $senderId,
                ':msg' => $text,
                ':att' => $savedRel,
            ]);

            $oldStatus = (string) $inq['status'];
            $newStatus = $oldStatus;
            if ($senderRole === 'expert' && in_array($oldStatus, ['assigned', 'awaiting_farmer', 'open'], true)) {
                $newStatus = 'answered';
            } elseif ($senderRole === 'farmer' && $oldStatus === 'awaiting_farmer') {
                $newStatus = 'in_progress';
            }

            if ($newStatus !== $oldStatus) {
                $this->pdo->prepare('UPDATE inquiries SET status = :st WHERE inquiry_id = :id')
                    ->execute([':st' => $newStatus, ':id' => $inquiryId]);
                $this->recordStatusHistory($inquiryId, $oldStatus, $newStatus, $senderId, 'Updated via conversation reply.');
            }

            $this->pdo->commit();

            $num = (string) ($inq['inquiry_number'] ?: ('#' . $inquiryId));
            if ($senderRole === 'expert' || $senderRole === 'admin') {
                $this->notifier->notifyUser(
                    (int) $inq['farmer_id'],
                    'New Response on Inquiry ' . $num,
                    "You received a response on \"{$inq['subject']}\".",
                    'inquiry',
                    $inquiryId,
                    'inquiry'
                );
            } elseif (!empty($inq['assigned_expert_id'])) {
                $this->notifier->notifyUser(
                    (int) $inq['assigned_expert_id'],
                    'Farmer Replied on Inquiry ' . $num,
                    "Farmer replied on \"{$inq['subject']}\".",
                    'inquiry',
                    $inquiryId,
                    'inquiry'
                );
            }

            return ['success' => true, 'message' => 'Message sent.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($savedRel !== null) {
                $abs = BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $savedRel);
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
            error_log('[AgriAssist Inquiry Message Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to send message.'];
        }
    }

    /**
     * Updates inquiry status according to role permissions.
     *
     * @return array{success: bool, message: string}
     */
    public function updateStatus(int $inquiryId, int $actorId, string $actorRole, string $newStatus, string $remarks = ''): array
    {
        if (!in_array($newStatus, self::STATUSES, true)) {
            return ['success' => false, 'message' => 'Invalid inquiry status.'];
        }
        $inq = $this->getInquiryDetailsForUser($inquiryId, $actorId, $actorRole);
        if (!$inq) {
            return ['success' => false, 'message' => 'Inquiry not found or access denied.'];
        }

        $allowed = match ($actorRole) {
            'farmer' => in_array($newStatus, ['closed'], true) && in_array($inq['status'], ['answered', 'resolved'], true),
            'expert' => in_array($newStatus, ['in_progress', 'answered', 'awaiting_farmer', 'resolved'], true),
            'admin'  => true,
            default  => false,
        };
        if (!$allowed) {
            return ['success' => false, 'message' => 'You are not permitted to set this status.'];
        }

        $oldStatus  = (string) $inq['status'];
        $resolvedAt = in_array($newStatus, ['resolved', 'closed'], true) ? date('Y-m-d H:i:s') : null;

        $this->pdo->prepare(
            'UPDATE inquiries
             SET status = :st,
                 resolved_at = COALESCE(:res_at, resolved_at),
                 admin_remarks = CASE WHEN :is_adm = 1 AND :rem <> "" THEN :rem2 ELSE admin_remarks END
             WHERE inquiry_id = :id'
        )->execute([
            ':st'     => $newStatus,
            ':res_at' => $resolvedAt,
            ':is_adm' => $actorRole === 'admin' ? 1 : 0,
            ':rem'    => trim($remarks),
            ':rem2'   => trim($remarks),
            ':id'     => $inquiryId,
        ]);

        $this->recordStatusHistory($inquiryId, $oldStatus, $newStatus, $actorId, trim($remarks) !== '' ? trim($remarks) : "Status changed to {$newStatus}.");

        if (in_array($newStatus, ['resolved', 'closed'], true)) {
            $num = (string) ($inq['inquiry_number'] ?: ('#' . $inquiryId));
            $this->notifier->notifyUser(
                (int) $inq['farmer_id'],
                'Inquiry ' . ucfirst($newStatus),
                "Your inquiry {$num} (\"{$inq['subject']}\") has been marked {$newStatus}.",
                'inquiry',
                $inquiryId,
                'inquiry'
            );
        }

        return ['success' => true, 'message' => 'Inquiry status updated to ' . str_replace('_', ' ', $newStatus) . '.'];
    }

    private function recordStatusHistory(int $inquiryId, ?string $oldStatus, string $newStatus, int $userId, string $remarks): void
    {
        $this->pdo->prepare(
            'INSERT INTO inquiry_status_history (inquiry_id, old_status, new_status, changed_by, remarks)
             VALUES (:iid, :old, :new, :uid, :rem)'
        )->execute([
            ':iid' => $inquiryId,
            ':old' => $oldStatus,
            ':new' => $newStatus,
            ':uid' => $userId,
            ':rem' => $remarks,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listFarmerInquiries(int $farmerId, string $status = ''): array
    {
        $sql = 'SELECT i.*,
                       (SELECT u.full_name FROM inquiry_assignments ia JOIN users u ON ia.expert_id = u.user_id WHERE ia.inquiry_id = i.inquiry_id AND ia.assignment_status = "active" LIMIT 1) AS expert_name
                FROM inquiries i
                WHERE i.farmer_id = :fid';
        $params = [':fid' => $farmerId];
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND i.status = :st';
            $params[':st'] = $status;
        }
        $sql .= ' ORDER BY i.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listExpertInquiries(int $expertId, string $status = '', string $search = ''): array
    {
        $sql = 'SELECT i.*, f.full_name AS farmer_name, ia.assigned_at
                FROM inquiry_assignments ia
                JOIN inquiries i ON ia.inquiry_id = i.inquiry_id
                JOIN users f ON i.farmer_id = f.user_id
                WHERE ia.expert_id = :eid AND ia.assignment_status = "active"';
        $params = [':eid' => $expertId];

        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND i.status = :st';
            $params[':st'] = $status;
        }
        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND (i.inquiry_number LIKE :q1 OR i.subject LIKE :q2 OR f.full_name LIKE :q3)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        $sql .= ' ORDER BY FIELD(i.priority, "urgent", "critical", "high", "medium", "low"), i.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAdminInquiries(array $filters = []): array
    {
        $sql = 'SELECT i.*, f.full_name AS farmer_name,
                       ia.expert_id AS assigned_expert_id,
                       ex.full_name AS expert_name,
                       (CASE WHEN i.status IN ("open","assigned") AND i.created_at < DATE_SUB(NOW(), INTERVAL 48 HOUR) THEN 1 ELSE 0 END) AS is_overdue
                FROM inquiries i
                JOIN users f ON i.farmer_id = f.user_id
                LEFT JOIN inquiry_assignments ia ON i.inquiry_id = ia.inquiry_id AND ia.assignment_status = "active"
                LEFT JOIN users ex ON ia.expert_id = ex.user_id
                WHERE 1=1';
        $params = [];

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND i.status = :st';
            $params[':st'] = $status;
        }
        $prio = trim((string) ($filters['priority'] ?? ''));
        if ($prio !== '' && in_array($prio, self::PRIORITIES, true)) {
            $sql .= ' AND i.priority = :pr';
            $params[':pr'] = $prio;
        }
        $cat = trim((string) ($filters['category'] ?? ''));
        if ($cat !== '') {
            $sql .= ' AND i.category = :cat';
            $params[':cat'] = $cat;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (i.inquiry_number LIKE :q1 OR i.subject LIKE :q2 OR f.full_name LIKE :q3 OR i.message LIKE :q4)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }
        $sql .= ' ORDER BY i.is_escalated DESC, FIELD(i.status, "open", "assigned", "in_progress", "awaiting_farmer", "answered", "resolved", "closed"), i.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * IDOR-safe inquiry details + messages + status history.
     *
     * @return array<string, mixed>|null
     */
    public function getInquiryDetailsForUser(int $inquiryId, int $userId, string $role): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*, f.full_name AS farmer_name, f.email AS farmer_email, f.phone AS farmer_phone,
                    ia.expert_id AS assigned_expert_id, ia.assigned_at,
                    ex.full_name AS expert_name, ex.email AS expert_email
             FROM inquiries i
             JOIN users f ON i.farmer_id = f.user_id
             LEFT JOIN inquiry_assignments ia ON i.inquiry_id = ia.inquiry_id AND ia.assignment_status = "active"
             LEFT JOIN users ex ON ia.expert_id = ex.user_id
             WHERE i.inquiry_id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $inquiryId]);
        $inq = $stmt->fetch();
        if (!$inq) {
            return null;
        }

        if ($role === 'farmer' && (int) $inq['farmer_id'] !== $userId) {
            return null;
        }
        if ($role === 'expert' && (int) ($inq['assigned_expert_id'] ?? 0) !== $userId) {
            return null;
        }
        if (!in_array($role, ['farmer', 'expert', 'admin'], true)) {
            return null;
        }

        $msgStmt = $this->pdo->prepare(
            'SELECT r.*, u.full_name AS sender_name, u.role AS sender_role
             FROM inquiry_replies r
             JOIN users u ON r.sender_id = u.user_id
             WHERE r.inquiry_id = :id
             ORDER BY r.created_at ASC'
        );
        $msgStmt->execute([':id' => $inquiryId]);
        $inq['messages'] = $msgStmt->fetchAll();

        $histStmt = $this->pdo->prepare(
            'SELECT h.*, u.full_name AS changed_by_name
             FROM inquiry_status_history h
             JOIN users u ON h.changed_by = u.user_id
             WHERE h.inquiry_id = :id
             ORDER BY h.changed_at ASC'
        );
        $histStmt->execute([':id' => $inquiryId]);
        $inq['history'] = $histStmt->fetchAll();

        return $inq;
    }
}
