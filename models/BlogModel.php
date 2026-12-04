<?php
/**
 * AgriAssist - Agricultural Blogs Model (Phase 12)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/NotificationModel.php';

class BlogModel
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
             FROM blog_categories
             WHERE is_active = 1
             ORDER BY category_name ASC'
        );
        return $stmt ? $stmt->fetchAll() : [];
    }

    private function generateUniqueSlug(string $title, int $ignoreBlogId = 0): string
    {
        $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
        if ($base === '') {
            $base = 'blog-post';
        }
        $base = substr($base, 0, 200);
        $slug = $base;
        $i    = 1;

        $chk = $this->pdo->prepare('SELECT blog_id FROM blogs WHERE slug = :slug AND blog_id <> :id LIMIT 1');
        while (true) {
            $chk->execute([':slug' => $slug, ':id' => $ignoreBlogId]);
            if (!$chk->fetch()) {
                return $slug;
            }
            $slug = $base . '-' . (++$i);
        }
    }

    /**
     * @return array{valid: bool, message: string, tmp_name?: string, ext?: string}
     */
    private function validateFeaturedImage(array $file): array
    {
        if (empty($file['name']) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['valid' => true, 'message' => ''];
        }
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'message' => 'Featured image upload failed.'];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            return ['valid' => false, 'message' => 'Featured image must be 5 MB or smaller.'];
        }
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['valid' => false, 'message' => 'Invalid uploaded image file.'];
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $finfo   = new finfo(FILEINFO_MIME_TYPE);
        $mime    = (string) $finfo->file($tmpPath);
        if (!isset($allowed[$mime])) {
            return ['valid' => false, 'message' => 'Featured image must be JPG, PNG, or WEBP.'];
        }

        return ['valid' => true, 'message' => '', 'tmp_name' => $tmpPath, 'ext' => $allowed[$mime]];
    }

    /**
     * Admin or Expert creates/updates a blog.
     * Experts can only save 'draft' or submit 'pending'; Admins can also publish directly.
     *
     * @return array{success: bool, message: string, blog_id?: int}
     */
    public function saveBlog(int $actorId, string $actorRole, array $data, array $featuredFile = [], int $blogId = 0): array
    {
        if (!in_array($actorRole, ['admin', 'expert'], true)) {
            return ['success' => false, 'message' => 'Only Administrators and Agricultural Experts can author blogs.'];
        }

        $categoryId = (int) ($data['category_id'] ?? 0);
        $title      = trim((string) ($data['title'] ?? ''));
        $summary    = trim((string) ($data['summary'] ?? ''));
        $tags       = trim((string) ($data['tags'] ?? ''));
        $content    = trim((string) ($data['content'] ?? ''));
        $reqStatus  = trim((string) ($data['status'] ?? 'draft'));

        if ($categoryId <= 0 || $title === '' || mb_strlen($title) < 5 || mb_strlen($title) > 220 || mb_strlen($content) < 20) {
            return ['success' => false, 'message' => 'Please enter a valid category, title (5-220 chars), and content (20+ chars).'];
        }

        // Enforce role-based publishing rules
        if ($actorRole === 'expert') {
            $status = $reqStatus === 'pending' ? 'pending' : 'draft';
        } else {
            $status = in_array($reqStatus, ['draft', 'pending', 'published'], true) ? $reqStatus : 'draft';
        }

        $imgVal = $this->validateFeaturedImage($featuredFile);
        if (!$imgVal['valid']) {
            return ['success' => false, 'message' => $imgVal['message']];
        }

        $savedAbs = null;
        try {
            $this->pdo->beginTransaction();

            $existing = null;
            if ($blogId > 0) {
                $exStmt = $this->pdo->prepare('SELECT * FROM blogs WHERE blog_id = :id LIMIT 1');
                $exStmt->execute([':id' => $blogId]);
                $existing = $exStmt->fetch();
                if (!$existing || ($actorRole !== 'admin' && (int) $existing['author_id'] !== $actorId)) {
                    $this->pdo->rollBack();
                    return ['success' => false, 'message' => 'Blog not found or access denied.'];
                }
            }

            $imgRel = $existing['featured_image_path'] ?? null;
            if (!empty($imgVal['tmp_name'])) {
                if (!is_dir(UPLOAD_BLOGS_PATH)) {
                    @mkdir(UPLOAD_BLOGS_PATH, 0755, true);
                }
                $fname    = sprintf('blog_%s_%s.%s', date('YmdHis'), bin2hex(random_bytes(4)), $imgVal['ext']);
                $savedAbs = UPLOAD_BLOGS_PATH . DIRECTORY_SEPARATOR . $fname;
                $imgRel   = 'uploads/blogs/' . $fname;
                if (!move_uploaded_file($imgVal['tmp_name'], $savedAbs)) {
                    throw new RuntimeException('Failed to save featured image.');
                }
            }

            $slug = $this->generateUniqueSlug($title, $blogId);
            $pubAt = $status === 'published' ? ($existing['published_at'] ?? date('Y-m-d H:i:s')) : null;
            $appBy = $status === 'published' ? $actorId : ($existing['approved_by_admin_id'] ?? null);

            if ($blogId > 0) {
                $upd = $this->pdo->prepare(
                    'UPDATE blogs
                     SET category_id = :cid, title = :title, slug = :slug, summary = :sum, tags = :tags,
                         content = :cnt, featured_image_path = :img, status = :st,
                         approved_by_admin_id = :app_by, published_at = :pub_at
                     WHERE blog_id = :id'
                );
                $upd->execute([
                    ':cid'    => $categoryId,
                    ':title'  => $title,
                    ':slug'   => $slug,
                    ':sum'    => $summary !== '' ? $summary : null,
                    ':tags'   => $tags !== '' ? $tags : null,
                    ':cnt'    => $content,
                    ':img'    => $imgRel,
                    ':st'     => $status,
                    ':app_by' => $appBy,
                    ':pub_at' => $pubAt,
                    ':id'     => $blogId,
                ]);
                $oldStatus = (string) $existing['status'];
            } else {
                $ins = $this->pdo->prepare(
                    'INSERT INTO blogs (
                        category_id, author_id, title, slug, summary, tags, content,
                        featured_image_path, status, approved_by_admin_id, published_at
                     ) VALUES (
                        :cid, :aid, :title, :slug, :sum, :tags, :cnt,
                        :img, :st, :app_by, :pub_at
                     )'
                );
                $ins->execute([
                    ':cid'    => $categoryId,
                    ':aid'    => $actorId,
                    ':title'  => $title,
                    ':slug'   => $slug,
                    ':sum'    => $summary !== '' ? $summary : null,
                    ':tags'   => $tags !== '' ? $tags : null,
                    ':cnt'    => $content,
                    ':img'    => $imgRel,
                    ':st'     => $status,
                    ':app_by' => $appBy,
                    ':pub_at' => $pubAt,
                ]);
                $blogId    = (int) $this->pdo->lastInsertId();
                $oldStatus = null;
            }

            $this->pdo->prepare(
                'INSERT INTO blog_status_history (blog_id, old_status, new_status, changed_by, remarks)
                 VALUES (:bid, :old, :new, :uid, :rem)'
            )->execute([
                ':bid' => $blogId,
                ':old' => $oldStatus,
                ':new' => $status,
                ':uid' => $actorId,
                ':rem' => $status === 'pending' ? 'Submitted for administrator approval.' : "Saved with status {$status}.",
            ]);

            $this->pdo->commit();

            if ($status === 'pending') {
                $this->notifier->notifyAdmins(
                    'Blog Pending Approval',
                    "Expert submitted blog \"{$title}\" for review.",
                    'blog',
                    $blogId
                );
            }

            return [
                'success' => true,
                'message' => $status === 'published'
                    ? 'Blog published successfully.'
                    : ($status === 'pending' ? 'Blog submitted for Admin approval.' : 'Blog saved as draft.'),
                'blog_id' => $blogId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($savedAbs !== null && is_file($savedAbs)) {
                @unlink($savedAbs);
            }
            error_log('[AgriAssist Blog Save Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to save blog post.'];
        }
    }

    /**
     * Admin-only: Approves/publishes, rejects, or archives a blog.
     *
     * @return array{success: bool, message: string}
     */
    public function moderateBlog(int $blogId, int $adminId, string $decision, string $remarks = ''): array
    {
        if (!in_array($decision, ['published', 'rejected', 'archived'], true)) {
            return ['success' => false, 'message' => 'Invalid blog moderation action.'];
        }
        $remarks = trim($remarks);
        if ($decision === 'rejected' && $remarks === '') {
            return ['success' => false, 'message' => 'Please provide rejection remarks for the author.'];
        }

        $stmt = $this->pdo->prepare('SELECT blog_id, author_id, title, status, published_at FROM blogs WHERE blog_id = :id LIMIT 1');
        $stmt->execute([':id' => $blogId]);
        $blog = $stmt->fetch();
        if (!$blog) {
            return ['success' => false, 'message' => 'Blog not found.'];
        }

        $pubAt = $decision === 'published' ? ($blog['published_at'] ?? date('Y-m-d H:i:s')) : null;
        $appBy = $decision === 'published' ? $adminId : null;

        $this->pdo->prepare(
            'UPDATE blogs
             SET status = :st,
                 admin_remarks = :rem,
                 approved_by_admin_id = COALESCE(:app_by, approved_by_admin_id),
                 published_at = :pub_at
             WHERE blog_id = :id'
        )->execute([
            ':st'     => $decision,
            ':rem'    => $remarks !== '' ? $remarks : null,
            ':app_by' => $appBy,
            ':pub_at' => $pubAt,
            ':id'     => $blogId,
        ]);

        $this->pdo->prepare(
            'INSERT INTO blog_status_history (blog_id, old_status, new_status, changed_by, remarks)
             VALUES (:bid, :old, :new, :uid, :rem)'
        )->execute([
            ':bid' => $blogId,
            ':old' => (string) $blog['status'],
            ':new' => $decision,
            ':uid' => $adminId,
            ':rem' => $remarks !== '' ? $remarks : "Blog marked {$decision} by Admin.",
        ]);

        $this->notifier->notifyUser(
            (int) $blog['author_id'],
            'Blog ' . ucfirst($decision),
            "Your blog \"{$blog['title']}\" has been {$decision} by Admin.",
            'blog',
            $blogId
        );

        return ['success' => true, 'message' => "Blog #{$blogId} marked as {$decision}."];
    }

    /**
     * Public listing of PUBLISHED blogs only, with search, category, and pagination.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int}
     */
    public function listPublicBlogs(array $filters = [], int $page = 1, int $perPage = 9, int $viewerId = 0): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(30, $perPage));
        $offset  = ($page - 1) * $perPage;

        $where  = 'b.status = "published"';
        $params = [];

        $catId = (int) ($filters['category_id'] ?? 0);
        if ($catId > 0) {
            $where .= ' AND b.category_id = :cid';
            $params[':cid'] = $catId;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where .= ' AND (b.title LIKE :q1 OR b.summary LIKE :q2 OR b.tags LIKE :q3 OR b.content LIKE :q4)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $cntStmt = $this->pdo->prepare("SELECT COUNT(*) FROM blogs b WHERE {$where}");
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));

        $sql = "SELECT b.*, bc.category_name, u.full_name AS author_name, u.role AS author_role,
                       (SELECT COUNT(*) FROM blog_views bv WHERE bv.blog_id = b.blog_id) AS view_count,
                       (SELECT COUNT(*) FROM blog_bookmarks bb WHERE bb.blog_id = b.blog_id AND bb.user_id = :vid) AS is_bookmarked
                FROM blogs b
                JOIN blog_categories bc ON b.category_id = bc.category_id
                JOIN users u ON b.author_id = u.user_id
                WHERE {$where}
                ORDER BY b.published_at DESC, b.blog_id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge($params, [':vid' => $viewerId]));

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'pages' => $pages,
            'page'  => $page,
        ];
    }

    /**
     * Fetches a blog by ID or slug. Non-published blogs are visible only to author or admin.
     *
     * @return array<string, mixed>|null
     */
    public function getBlog(int|string $idOrSlug, int $viewerId = 0, string $viewerRole = ''): ?array
    {
        $byId = is_int($idOrSlug) || ctype_digit((string) $idOrSlug);
        $cond = $byId ? 'b.blog_id = :key' : 'b.slug = :key';

        $stmt = $this->pdo->prepare(
            "SELECT b.*, bc.category_name, u.full_name AS author_name, u.role AS author_role,
                    (SELECT COUNT(*) FROM blog_views bv WHERE bv.blog_id = b.blog_id) AS view_count
             FROM blogs b
             JOIN blog_categories bc ON b.category_id = bc.category_id
             JOIN users u ON b.author_id = u.user_id
             WHERE {$cond}
             LIMIT 1"
        );
        $stmt->execute([':key' => $byId ? (int) $idOrSlug : (string) $idOrSlug]);
        $blog = $stmt->fetch();
        if (!$blog) {
            return null;
        }

        if ($blog['status'] !== 'published' && $viewerRole !== 'admin' && (int) $blog['author_id'] !== $viewerId) {
            return null;
        }

        $bmChk = $this->pdo->prepare('SELECT 1 FROM blog_bookmarks WHERE blog_id = :bid AND user_id = :uid LIMIT 1');
        $bmChk->execute([':bid' => (int) $blog['blog_id'], ':uid' => $viewerId]);
        $blog['is_bookmarked'] = (bool) $bmChk->fetchColumn();

        return $blog;
    }

    /**
     * Records a view once per user/IP within 24 hours to prevent artificial inflation.
     */
    public function recordUniqueView(int $blogId, ?int $userId, string $ipAddress): void
    {
        if ($userId !== null && $userId > 0) {
            $chk = $this->pdo->prepare(
                'SELECT view_id FROM blog_views
                 WHERE blog_id = :bid AND user_id = :uid AND viewed_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                 LIMIT 1'
            );
            $chk->execute([':bid' => $blogId, ':uid' => $userId]);
        } else {
            $chk = $this->pdo->prepare(
                'SELECT view_id FROM blog_views
                 WHERE blog_id = :bid AND user_id IS NULL AND ip_address = :ip AND viewed_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                 LIMIT 1'
            );
            $chk->execute([':bid' => $blogId, ':ip' => $ipAddress]);
        }

        if (!$chk->fetch()) {
            $this->pdo->prepare(
                'INSERT INTO blog_views (blog_id, user_id, ip_address) VALUES (:bid, :uid, :ip)'
            )->execute([
                ':bid' => $blogId,
                ':uid' => ($userId !== null && $userId > 0) ? $userId : null,
                ':ip'  => $ipAddress,
            ]);
        }
    }

    /**
     * Toggles bookmark for a published blog (1 bookmark per user per blog).
     *
     * @return array{success: bool, bookmarked: bool, message: string}
     */
    public function toggleBookmark(int $blogId, int $userId): array
    {
        $bChk = $this->pdo->prepare('SELECT blog_id, status FROM blogs WHERE blog_id = :bid LIMIT 1');
        $bChk->execute([':bid' => $blogId]);
        $blog = $bChk->fetch();
        if (!$blog || $blog['status'] !== 'published') {
            return ['success' => false, 'bookmarked' => false, 'message' => 'Only published blogs can be bookmarked.'];
        }

        $chk = $this->pdo->prepare('SELECT bookmark_id FROM blog_bookmarks WHERE blog_id = :bid AND user_id = :uid LIMIT 1');
        $chk->execute([':bid' => $blogId, ':uid' => $userId]);
        $existing = $chk->fetch();

        if ($existing) {
            $this->pdo->prepare('DELETE FROM blog_bookmarks WHERE bookmark_id = :id')
                ->execute([':id' => (int) $existing['bookmark_id']]);
            return ['success' => true, 'bookmarked' => false, 'message' => 'Bookmark removed.'];
        }

        $this->pdo->prepare('INSERT IGNORE INTO blog_bookmarks (user_id, blog_id) VALUES (:uid, :bid)')
            ->execute([':uid' => $userId, ':bid' => $blogId]);
        return ['success' => true, 'bookmarked' => true, 'message' => 'Blog bookmarked.'];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listUserBookmarks(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.*, bc.category_name, u.full_name AS author_name, bb.created_at AS bookmarked_at
             FROM blog_bookmarks bb
             JOIN blogs b ON bb.blog_id = b.blog_id
             JOIN blog_categories bc ON b.category_id = bc.category_id
             JOIN users u ON b.author_id = u.user_id
             WHERE bb.user_id = :uid AND b.status = "published"
             ORDER BY bb.created_at DESC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAuthorBlogs(int $authorId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.*, bc.category_name,
                    (SELECT COUNT(*) FROM blog_views bv WHERE bv.blog_id = b.blog_id) AS view_count
             FROM blogs b
             JOIN blog_categories bc ON b.category_id = bc.category_id
             WHERE b.author_id = :aid
             ORDER BY b.created_at DESC'
        );
        $stmt->execute([':aid' => $authorId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAdminBlogs(array $filters = []): array
    {
        $sql = 'SELECT b.*, bc.category_name, u.full_name AS author_name, u.role AS author_role,
                       (SELECT COUNT(*) FROM blog_views bv WHERE bv.blog_id = b.blog_id) AS view_count
                FROM blogs b
                JOIN blog_categories bc ON b.category_id = bc.category_id
                JOIN users u ON b.author_id = u.user_id
                WHERE 1=1';
        $params = [];

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, ['draft', 'pending', 'published', 'rejected', 'archived'], true)) {
            $sql .= ' AND b.status = :st';
            $params[':st'] = $status;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (b.title LIKE :q1 OR u.full_name LIKE :q2 OR bc.category_name LIKE :q3)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql .= ' ORDER BY FIELD(b.status, "pending", "draft", "published", "rejected", "archived"), b.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
