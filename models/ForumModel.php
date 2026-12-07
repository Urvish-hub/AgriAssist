<?php
/**
 * AgriAssist - Community Forum Model (Phase 11)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/NotificationModel.php';

class ForumModel
{
    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5 MB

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
     * @return array<int, array<string, mixed>>
     */
    public function getActiveCategories(): array
    {
        $stmt = $this->pdo->query(
            'SELECT category_id, category_name, description
             FROM forum_categories
             WHERE is_active = 1
             ORDER BY category_name ASC'
        );
        return $stmt ? $stmt->fetchAll() : [];
    }

    /**
     * @return array{valid: bool, message: string, tmp_name?: string, ext?: string}
     */
    private function validateOptionalImage(array $file): array
    {
        if (empty($file['name']) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['valid' => true, 'message' => ''];
        }
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'message' => 'Image upload failed.'];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            return ['valid' => false, 'message' => 'Forum image must be 5 MB or smaller.'];
        }
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['valid' => false, 'message' => 'Invalid uploaded image file.'];
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $finfo   = new finfo(FILEINFO_MIME_TYPE);
        $mime    = (string) $finfo->file($tmpPath);
        if (!isset($allowed[$mime])) {
            return ['valid' => false, 'message' => 'Only JPG, PNG, and WEBP images are allowed.'];
        }

        return ['valid' => true, 'message' => '', 'tmp_name' => $tmpPath, 'ext' => $allowed[$mime]];
    }

    /**
     * Creates a forum post (all 4 roles).
     *
     * @return array{success: bool, message: string, post_id?: int}
     */
    public function createPost(int $userId, array $data, array $imageFile = []): array
    {
        $categoryId = (int) ($data['category_id'] ?? 0);
        $title      = trim((string) ($data['title'] ?? ''));
        $content    = trim((string) ($data['content'] ?? ''));

        if ($categoryId <= 0) {
            return ['success' => false, 'message' => 'Please select a forum category.'];
        }
        $catChk = $this->pdo->prepare('SELECT category_id FROM forum_categories WHERE category_id = :cid AND is_active = 1 LIMIT 1');
        $catChk->execute([':cid' => $categoryId]);
        if (!$catChk->fetch()) {
            return ['success' => false, 'message' => 'Selected category is invalid.'];
        }

        if ($title === '' || mb_strlen($title) < 5 || mb_strlen($title) > 200) {
            return ['success' => false, 'message' => 'Post title must be between 5 and 200 characters.'];
        }
        if ($content === '' || mb_strlen($content) < 10) {
            return ['success' => false, 'message' => 'Post description must be at least 10 characters.'];
        }

        $imgVal = $this->validateOptionalImage($imageFile);
        if (!$imgVal['valid']) {
            return ['success' => false, 'message' => $imgVal['message']];
        }

        $savedAbs = null;
        try {
            $this->pdo->beginTransaction();

            $ins = $this->pdo->prepare(
                'INSERT INTO forum_posts (category_id, user_id, title, content, moderation_status)
                 VALUES (:cid, :uid, :title, :content, "active")'
            );
            $ins->execute([
                ':cid'     => $categoryId,
                ':uid'     => $userId,
                ':title'   => $title,
                ':content' => $content,
            ]);
            $postId = (int) $this->pdo->lastInsertId();

            if (!empty($imgVal['tmp_name'])) {
                $forumDir = UPLOAD_BASE_PATH . DIRECTORY_SEPARATOR . 'forum';
                if (!is_dir($forumDir)) {
                    @mkdir($forumDir, 0755, true);
                }
                $fname    = sprintf('post_%d_%s_%s.%s', $postId, date('YmdHis'), bin2hex(random_bytes(4)), $imgVal['ext']);
                $savedAbs = $forumDir . DIRECTORY_SEPARATOR . $fname;
                $relPath  = 'uploads/forum/' . $fname;
                if (!move_uploaded_file($imgVal['tmp_name'], $savedAbs)) {
                    throw new RuntimeException('Failed to save forum post image.');
                }
                $this->pdo->prepare('INSERT INTO forum_post_images (post_id, image_path) VALUES (:pid, :path)')
                    ->execute([':pid' => $postId, ':path' => $relPath]);
            }

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Forum post published.', 'post_id' => $postId];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($savedAbs !== null && is_file($savedAbs)) {
                @unlink($savedAbs);
            }
            error_log('[AgriAssist Forum Create Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to create forum post.'];
        }
    }

    /**
     * Author edits own forum post (IDOR-safe).
     *
     * @return array{success: bool, message: string}
     */
    public function updatePost(int $postId, int $userId, array $data): array
    {
        $chk = $this->pdo->prepare('SELECT post_id, user_id, moderation_status FROM forum_posts WHERE post_id = :pid LIMIT 1');
        $chk->execute([':pid' => $postId]);
        $post = $chk->fetch();

        if (!$post || (int) $post['user_id'] !== $userId || $post['moderation_status'] === 'deleted') {
            return ['success' => false, 'message' => 'Post not found or you do not have permission to edit it.'];
        }

        $categoryId = (int) ($data['category_id'] ?? 0);
        $title      = trim((string) ($data['title'] ?? ''));
        $content    = trim((string) ($data['content'] ?? ''));

        if ($categoryId <= 0 || $title === '' || mb_strlen($title) < 5 || mb_strlen($title) > 200 || mb_strlen($content) < 10) {
            return ['success' => false, 'message' => 'Please enter a valid category, title (5-200 chars), and description (10+ chars).'];
        }

        $upd = $this->pdo->prepare(
            'UPDATE forum_posts SET category_id = :cid, title = :title, content = :content WHERE post_id = :pid AND user_id = :uid'
        );
        $upd->execute([':cid' => $categoryId, ':title' => $title, ':content' => $content, ':pid' => $postId, ':uid' => $userId]);

        return ['success' => true, 'message' => 'Post updated successfully.'];
    }

    /**
     * Author or Admin deletes a post (soft delete -> moderation_status = 'deleted').
     *
     * @return array{success: bool, message: string}
     */
    public function deletePost(int $postId, int $userId, string $role): array
    {
        $chk = $this->pdo->prepare('SELECT post_id, user_id, moderation_status FROM forum_posts WHERE post_id = :pid LIMIT 1');
        $chk->execute([':pid' => $postId]);
        $post = $chk->fetch();

        if (!$post || $post['moderation_status'] === 'deleted') {
            return ['success' => false, 'message' => 'Post not found.'];
        }
        if ($role !== 'admin' && (int) $post['user_id'] !== $userId) {
            return ['success' => false, 'message' => 'Unauthorized to delete this post.'];
        }

        $this->pdo->prepare('UPDATE forum_posts SET moderation_status = "deleted" WHERE post_id = :pid')
            ->execute([':pid' => $postId]);

        return ['success' => true, 'message' => 'Post deleted.'];
    }

    /**
     * Paginated listing sorted by latest activity.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int}
     */
    public function listPosts(array $filters = [], int $page = 1, int $perPage = 10, int $viewerId = 0, string $viewerRole = ''): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset  = ($page - 1) * $perPage;

        $where  = $viewerRole === 'admin'
            ? 'p.moderation_status <> "deleted"'
            : 'p.moderation_status IN ("active", "flagged")';
        $params = [];

        $catId = (int) ($filters['category_id'] ?? 0);
        if ($catId > 0) {
            $where .= ' AND p.category_id = :cid';
            $params[':cid'] = $catId;
        }
        if (!empty($filters['mine']) && $viewerId > 0) {
            $where .= ' AND p.user_id = :mine_uid';
            $params[':mine_uid'] = $viewerId;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where .= ' AND (p.title LIKE :q1 OR p.content LIKE :q2 OR u.full_name LIKE :q3)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $cntStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM forum_posts p JOIN users u ON p.user_id = u.user_id WHERE {$where}"
        );
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));

        $orderSql = ($filters['sort'] ?? 'latest_activity') === 'newest'
            ? 'p.created_at DESC'
            : 'last_activity_at DESC';

        $sql = "SELECT p.*, fc.category_name, u.full_name AS author_name, u.role AS author_role,
                       (SELECT fpi.image_path FROM forum_post_images fpi WHERE fpi.post_id = p.post_id ORDER BY fpi.image_id ASC LIMIT 1) AS image_path,
                       (SELECT COUNT(*) FROM forum_likes fl WHERE fl.post_id = p.post_id) AS like_count,
                       (SELECT COUNT(*) FROM forum_comments fc2 WHERE fc2.post_id = p.post_id AND fc2.moderation_status = 'active') AS comment_count,
                       COALESCE((SELECT MAX(fc3.created_at) FROM forum_comments fc3 WHERE fc3.post_id = p.post_id AND fc3.moderation_status = 'active'), p.created_at) AS last_activity_at
                FROM forum_posts p
                JOIN forum_categories fc ON p.category_id = fc.category_id
                JOIN users u ON p.user_id = u.user_id
                WHERE {$where}
                ORDER BY {$orderSql}
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'pages' => $pages,
            'page'  => $page,
        ];
    }

    /**
     * Fetches a post with images, likes, and threaded comments/replies.
     *
     * @return array<string, mixed>|null
     */
    public function getPostById(int $postId, int $viewerId = 0, string $viewerRole = ''): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, fc.category_name, u.full_name AS author_name, u.role AS author_role,
                    (SELECT COUNT(*) FROM forum_likes fl WHERE fl.post_id = p.post_id) AS like_count
             FROM forum_posts p
             JOIN forum_categories fc ON p.category_id = fc.category_id
             JOIN users u ON p.user_id = u.user_id
             WHERE p.post_id = :pid
             LIMIT 1'
        );
        $stmt->execute([':pid' => $postId]);
        $post = $stmt->fetch();
        if (!$post || $post['moderation_status'] === 'deleted') {
            return null;
        }
        if ($post['moderation_status'] === 'hidden' && $viewerRole !== 'admin' && (int) $post['user_id'] !== $viewerId) {
            return null;
        }

        $imgStmt = $this->pdo->prepare('SELECT image_id, image_path FROM forum_post_images WHERE post_id = :pid ORDER BY image_id ASC');
        $imgStmt->execute([':pid' => $postId]);
        $post['images'] = $imgStmt->fetchAll();

        $likedStmt = $this->pdo->prepare('SELECT 1 FROM forum_likes WHERE post_id = :pid AND user_id = :uid LIMIT 1');
        $likedStmt->execute([':pid' => $postId, ':uid' => $viewerId]);
        $post['liked_by_me'] = (bool) $likedStmt->fetchColumn();

        $cWhere = $viewerRole === 'admin' ? 'c.moderation_status <> "deleted"' : 'c.moderation_status = "active"';
        $cStmt  = $this->pdo->prepare(
            "SELECT c.*, u.full_name AS author_name, u.role AS author_role
             FROM forum_comments c
             JOIN users u ON c.user_id = u.user_id
             WHERE c.post_id = :pid AND {$cWhere}
             ORDER BY c.created_at ASC"
        );
        $cStmt->execute([':pid' => $postId]);
        $post['comments'] = $cStmt->fetchAll();

        return $post;
    }

    /**
     * Adds a comment or nested reply to a forum post.
     *
     * @return array{success: bool, message: string, comment_id?: int}
     */
    public function addComment(int $postId, int $userId, string $text, ?int $parentCommentId = null): array
    {
        $text = trim($text);
        if ($text === '' || mb_strlen($text) < 2) {
            return ['success' => false, 'message' => 'Comment cannot be empty.'];
        }

        $pStmt = $this->pdo->prepare('SELECT post_id, user_id, title, moderation_status, is_locked FROM forum_posts WHERE post_id = :pid LIMIT 1');
        $pStmt->execute([':pid' => $postId]);
        $post = $pStmt->fetch();
        if (!$post || !in_array($post['moderation_status'], ['active', 'flagged'], true)) {
            return ['success' => false, 'message' => 'Post not found or unavailable.'];
        }
        if ((int) $post['is_locked'] === 1) {
            return ['success' => false, 'message' => 'Comments are locked on this post.'];
        }

        if ($parentCommentId !== null && $parentCommentId > 0) {
            $parChk = $this->pdo->prepare('SELECT comment_id FROM forum_comments WHERE comment_id = :cid AND post_id = :pid LIMIT 1');
            $parChk->execute([':cid' => $parentCommentId, ':pid' => $postId]);
            if (!$parChk->fetch()) {
                $parentCommentId = null;
            }
        } else {
            $parentCommentId = null;
        }

        $ins = $this->pdo->prepare(
            'INSERT INTO forum_comments (post_id, user_id, parent_comment_id, comment_text, moderation_status)
             VALUES (:pid, :uid, :par, :txt, "active")'
        );
        $ins->execute([
            ':pid' => $postId,
            ':uid' => $userId,
            ':par' => $parentCommentId,
            ':txt' => $text,
        ]);
        $commentId = (int) $this->pdo->lastInsertId();

        if ((int) $post['user_id'] !== $userId) {
            $this->notifier->notifyUser(
                (int) $post['user_id'],
                'New Forum Reply',
                "Someone commented on your forum post \"{$post['title']}\".",
                'forum_post',
                $postId
            );
        }

        return ['success' => true, 'message' => 'Comment posted.', 'comment_id' => $commentId];
    }

    /**
     * Toggles like (enforces 1 like per user per post via uq_forum_likes_post_user).
     *
     * @return array{success: bool, liked: bool, like_count: int}
     */
    public function toggleLike(int $postId, int $userId): array
    {
        $chk = $this->pdo->prepare('SELECT like_id FROM forum_likes WHERE post_id = :pid AND user_id = :uid LIMIT 1');
        $chk->execute([':pid' => $postId, ':uid' => $userId]);
        $existing = $chk->fetch();

        if ($existing) {
            $this->pdo->prepare('DELETE FROM forum_likes WHERE like_id = :lid')->execute([':lid' => (int) $existing['like_id']]);
            $liked = false;
        } else {
            $this->pdo->prepare('INSERT IGNORE INTO forum_likes (post_id, user_id) VALUES (:pid, :uid)')
                ->execute([':pid' => $postId, ':uid' => $userId]);
            $liked = true;
        }

        $cnt = $this->pdo->prepare('SELECT COUNT(*) FROM forum_likes WHERE post_id = :pid');
        $cnt->execute([':pid' => $postId]);

        return ['success' => true, 'liked' => $liked, 'like_count' => (int) $cnt->fetchColumn()];
    }

    /**
     * Reports a forum post for admin moderation.
     *
     * @return array{success: bool, message: string}
     */
    public function reportPost(int $postId, int $userId, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) < 5) {
            return ['success' => false, 'message' => 'Please provide a clear reason (at least 5 characters).'];
        }

        $dup = $this->pdo->prepare(
            'SELECT report_id FROM forum_post_reports WHERE post_id = :pid AND reported_by = :uid AND status = "pending" LIMIT 1'
        );
        $dup->execute([':pid' => $postId, ':uid' => $userId]);
        if ($dup->fetch()) {
            return ['success' => false, 'message' => 'You have already reported this post.'];
        }

        $this->pdo->prepare(
            'INSERT INTO forum_post_reports (post_id, reported_by, reason, status) VALUES (:pid, :uid, :reason, "pending")'
        )->execute([':pid' => $postId, ':uid' => $userId, ':reason' => $reason]);

        $this->notifier->notifyAdmins(
            'Forum Post Reported',
            "Forum post #{$postId} was reported for moderation.",
            'forum_post',
            $postId
        );

        return ['success' => true, 'message' => 'Post reported to administrators.'];
    }

    /**
     * Admin: Lists post reports.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAdminReports(string $status = ''): array
    {
        $sql = 'SELECT r.*, p.title AS post_title, p.moderation_status AS post_status, u.full_name AS reporter_name
                FROM forum_post_reports r
                JOIN forum_posts p ON r.post_id = p.post_id
                JOIN users u ON r.reported_by = u.user_id
                WHERE 1=1';
        $params = [];
        if ($status !== '' && in_array($status, ['pending', 'reviewed', 'action_taken', 'dismissed'], true)) {
            $sql .= ' AND r.status = :st';
            $params[':st'] = $status;
        }
        $sql .= ' ORDER BY FIELD(r.status, "pending", "action_taken", "reviewed", "dismissed"), r.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Admin: Hides, restores, or removes a forum post and updates any pending reports.
     *
     * @return array{success: bool, message: string}
     */
    public function moderatePost(int $postId, int $adminId, string $decision, ?int $reportId = null): array
    {
        if (!in_array($decision, ['active', 'hidden', 'deleted'], true)) {
            return ['success' => false, 'message' => 'Invalid moderation action.'];
        }

        $this->pdo->prepare('UPDATE forum_posts SET moderation_status = :st WHERE post_id = :pid')
            ->execute([':st' => $decision, ':pid' => $postId]);

        $repStatus = $decision === 'active' ? 'dismissed' : 'action_taken';
        if ($reportId !== null && $reportId > 0) {
            $this->pdo->prepare(
                'UPDATE forum_post_reports SET status = :rs, reviewed_by_admin_id = :aid, reviewed_at = NOW() WHERE report_id = :rid'
            )->execute([':rs' => $repStatus, ':aid' => $adminId, ':rid' => $reportId]);
        } else {
            $this->pdo->prepare(
                'UPDATE forum_post_reports SET status = :rs, reviewed_by_admin_id = :aid, reviewed_at = NOW() WHERE post_id = :pid AND status = "pending"'
            )->execute([':rs' => $repStatus, ':aid' => $adminId, ':pid' => $postId]);
        }

        return ['success' => true, 'message' => "Forum post #{$postId} marked as {$decision}."];
    }

    /**
     * Admin: Lists forum categories with post counts, search, and pagination.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, total_pages: int}
     */
    public function listAdminCategories(string $search = '', int $page = 1, int $perPage = 10): array
    {
        $where  = '1=1';
        $params = [];
        $search = trim($search);
        if ($search !== '') {
            $where .= ' AND (fc.category_name LIKE :q1 OR fc.description LIKE :q2)';
            $params[':q1'] = '%' . $search . '%';
            $params[':q2'] = '%' . $search . '%';
        }

        $cntStmt = $this->pdo->prepare("SELECT COUNT(*) FROM forum_categories fc WHERE {$where}");
        $cntStmt->execute($params);
        $total      = (int) $cntStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        $sql = "SELECT fc.*,
                       (SELECT COUNT(*) FROM forum_posts fp WHERE fp.category_id = fc.category_id AND fp.moderation_status <> 'deleted') AS post_count
                FROM forum_categories fc
                WHERE {$where}
                ORDER BY fc.category_name ASC
                LIMIT :lim OFFSET :off";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows'        => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Admin: Adds or updates a forum category with duplicate name validation.
     *
     * @return array{success: bool, message: string, category_id?: int}
     */
    public function saveCategory(array $data, int $categoryId = 0): array
    {
        $name     = trim((string) ($data['category_name'] ?? ''));
        $desc     = trim((string) ($data['description'] ?? ''));
        $isActive = isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1;

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            return ['success' => false, 'message' => 'Category name must be between 2 and 100 characters.'];
        }

        $dup = $this->pdo->prepare('SELECT category_id FROM forum_categories WHERE LOWER(category_name) = LOWER(:name) AND category_id <> :id LIMIT 1');
        $dup->execute([':name' => $name, ':id' => $categoryId]);
        if ($dup->fetch()) {
            return ['success' => false, 'message' => 'A forum category with this name already exists.'];
        }

        if ($categoryId > 0) {
            $this->pdo->prepare('UPDATE forum_categories SET category_name = :name, description = :desc, is_active = :act WHERE category_id = :id')
                ->execute([':name' => $name, ':desc' => $desc !== '' ? $desc : null, ':act' => $isActive, ':id' => $categoryId]);
            return ['success' => true, 'message' => 'Forum category updated successfully.', 'category_id' => $categoryId];
        }

        $this->pdo->prepare('INSERT INTO forum_categories (category_name, description, is_active) VALUES (:name, :desc, :act)')
            ->execute([':name' => $name, ':desc' => $desc !== '' ? $desc : null, ':act' => $isActive]);
        return ['success' => true, 'message' => 'Forum category added successfully.', 'category_id' => (int) $this->pdo->lastInsertId()];
    }

    /**
     * Admin: Toggles active status of a forum category.
     *
     * @return array{success: bool, message: string}
     */
    public function toggleCategoryStatus(int $categoryId): array
    {
        $stmt = $this->pdo->prepare('SELECT category_id, is_active FROM forum_categories WHERE category_id = :id LIMIT 1');
        $stmt->execute([':id' => $categoryId]);
        $cat = $stmt->fetch();
        if (!$cat) {
            return ['success' => false, 'message' => 'Category not found.'];
        }
        $next = (int) $cat['is_active'] === 1 ? 0 : 1;
        $this->pdo->prepare('UPDATE forum_categories SET is_active = :act WHERE category_id = :id')
            ->execute([':act' => $next, ':id' => $categoryId]);
        return ['success' => true, 'message' => $next === 1 ? 'Forum category activated.' : 'Forum category deactivated.'];
    }

    /**
     * Admin: Deletes a forum category only if no forum posts reference it.
     *
     * @return array{success: bool, message: string}
     */
    public function deleteCategory(int $categoryId): array
    {
        $cnt = $this->pdo->prepare('SELECT COUNT(*) FROM forum_posts WHERE category_id = :id');
        $cnt->execute([':id' => $categoryId]);
        if ((int) $cnt->fetchColumn() > 0) {
            return ['success' => false, 'message' => 'Cannot delete this category because forum posts exist in it. Deactivate it instead.'];
        }

        $del = $this->pdo->prepare('DELETE FROM forum_categories WHERE category_id = :id');
        $del->execute([':id' => $categoryId]);
        return $del->rowCount() > 0
            ? ['success' => true, 'message' => 'Forum category deleted.']
            : ['success' => false, 'message' => 'Category not found.'];
    }
}
