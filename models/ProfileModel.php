<?php
/**
 * AgriAssist - Profile & Photo Management Model (Phase 5)
 *
 * Handles role-specific profile retrieval, updates, completion calculation,
 * and secure profile photo upload/removal.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';

class ProfileModel
{
    private const MAX_PHOTO_BYTES = 2 * 1024 * 1024; // 2 MB
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? getDBConnection();
        if (!$conn instanceof PDO) {
            throw new RuntimeException('Database connection is unavailable.');
        }
        $this->pdo = $conn;
    }

    /**
     * Fetches the base user record merged with their role-specific profile.
     *
     * @return array<string, mixed>|null
     */
    public function getFullProfile(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT user_id, full_name, email, phone, role, status, email_verified_at,
                    approval_status, approved_at, rejection_remarks, profile_image, last_login_at, created_at
             FROM users WHERE user_id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }

        $role = (string) $user['role'];
        $profileData = [];

        if ($role === 'farmer') {
            $p = $this->pdo->prepare('SELECT * FROM farmer_profiles WHERE farmer_id = :id LIMIT 1');
            $p->execute([':id' => $userId]);
            $profileData = $p->fetch() ?: [];
        } elseif ($role === 'expert') {
            $p = $this->pdo->prepare('SELECT * FROM expert_profiles WHERE expert_id = :id LIMIT 1');
            $p->execute([':id' => $userId]);
            $profileData = $p->fetch() ?: [];
        } elseif ($role === 'owner') {
            $p = $this->pdo->prepare('SELECT * FROM owner_profiles WHERE owner_id = :id LIMIT 1');
            $p->execute([':id' => $userId]);
            $profileData = $p->fetch() ?: [];
        }

        return array_merge($profileData, $user);
    }

    /**
     * Calculates mandatory-field profile completion percentage by role.
     * Optional fields (farm_name, certifications, profile_image) are excluded.
     *
     * @param array<string, mixed> $profile
     * @return array{percentage: int, filled: int, total: int, missing: array<int, string>}
     */
    public function calculateCompletion(array $profile): array
    {
        $role = (string) ($profile['role'] ?? '');

        $requiredMap = match ($role) {
            'farmer' => [
                'full_name'          => 'Full Name',
                'phone'              => 'Phone Number',
                'address'            => 'Address',
                'state'              => 'State',
                'district'           => 'District',
                'village'            => 'Village',
                'farm_size'          => 'Total Land Area',
                'farm_unit'          => 'Land Area Unit',
                'soil_type'          => 'Soil Type',
                'primary_crops'      => 'Primary Crops',
                'farming_experience' => 'Farming Experience',
                'short_intro'        => 'Short Introduction',
            ],
            'expert' => [
                'full_name'             => 'Full Name',
                'phone'                 => 'Phone Number',
                'address'               => 'Address',
                'qualification'         => 'Qualification',
                'specialization'        => 'Specialization',
                'experience_years'      => 'Years of Experience',
                'expertise_description' => 'Expertise Description',
                'institution'           => 'Institution / Organization',
            ],
            'owner' => [
                'full_name'                   => 'Full Name',
                'phone'                       => 'Phone Number',
                'address'                     => 'Address',
                'village'                     => 'Village',
                'district'                    => 'District',
                'state'                       => 'State',
                'business_name'               => 'Business / Farm Name',
                'business_description'        => 'Business Description',
                'equipment_ownership_details' => 'Equipment Ownership Details',
            ],
            default => [
                'full_name' => 'Full Name',
                'phone'     => 'Phone Number',
            ],
        };

        $total   = count($requiredMap);
        $filled  = 0;
        $missing = [];

        foreach ($requiredMap as $key => $label) {
            $val = $profile[$key] ?? null;
            $isPresent = false;
            if ($key === 'experience_years' || $key === 'farming_experience') {
                $isPresent = $val !== null && $val !== '' && (int) $val >= 0;
                if ($role === 'expert' && (int) $val === 0 && ($profile['qualification'] ?? '') === '') {
                    $isPresent = false;
                }
            } elseif ($key === 'farm_size') {
                $isPresent = $val !== null && (float) $val > 0;
            } else {
                $isPresent = trim((string) $val) !== '';
            }

            if ($isPresent) {
                $filled++;
            } else {
                $missing[] = $label;
            }
        }

        $percentage = $total > 0 ? (int) round(($filled / $total) * 100) : 100;

        return [
            'percentage' => $percentage,
            'filled'     => $filled,
            'total'      => $total,
            'missing'    => $missing,
        ];
    }

    /**
     * Validates shared full_name + unique phone number.
     */
    private function validateBaseContact(int $userId, string $fullName, string $phone): ?string
    {
        $fullName = trim($fullName);
        $phone    = preg_replace('/\s+/', '', trim($phone)) ?? '';

        if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
            return 'Full name must be between 2 and 120 characters.';
        }
        if (!preg_match('/^[0-9]{10,15}$/', $phone)) {
            return 'Phone number must be 10 to 15 digits.';
        }

        $dup = $this->pdo->prepare('SELECT user_id FROM users WHERE phone = :phone AND user_id != :id LIMIT 1');
        $dup->execute([':phone' => $phone, ':id' => $userId]);
        if ($dup->fetch()) {
            return 'This phone number is already used by another account.';
        }

        return null;
    }

    /**
     * Updates Farmer profile (never allows email or role changes).
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string}
     */
    public function updateFarmerProfile(int $userId, array $data): array
    {
        $fullName   = trim((string) ($data['full_name'] ?? ''));
        $phone      = preg_replace('/\s+/', '', trim((string) ($data['phone'] ?? ''))) ?? '';
        $address    = trim((string) ($data['address'] ?? ''));
        $state      = trim((string) ($data['state'] ?? ''));
        $district   = trim((string) ($data['district'] ?? ''));
        $village    = trim((string) ($data['village'] ?? ''));
        $farmName   = trim((string) ($data['farm_name'] ?? ''));
        $farmSize   = trim((string) ($data['farm_size'] ?? ''));
        $farmUnit   = trim((string) ($data['farm_unit'] ?? 'acre'));
        $soilType   = trim((string) ($data['soil_type'] ?? ''));
        $crops      = trim((string) ($data['primary_crops'] ?? ''));
        $experience = trim((string) ($data['farming_experience'] ?? ''));
        $intro      = trim((string) ($data['short_intro'] ?? ''));

        if ($err = $this->validateBaseContact($userId, $fullName, $phone)) {
            return ['success' => false, 'message' => $err];
        }
        if ($address === '' || $state === '' || $district === '' || $village === '') {
            return ['success' => false, 'message' => 'Address, state, district, and village are required.'];
        }
        if (!is_numeric($farmSize) || (float) $farmSize <= 0 || (float) $farmSize > 100000) {
            return ['success' => false, 'message' => 'Total land area must be a positive number.'];
        }
        if (!in_array($farmUnit, ['acre', 'hectare'], true)) {
            return ['success' => false, 'message' => 'Land area unit must be acre or hectare.'];
        }
        if ($soilType === '' || $crops === '' || $intro === '') {
            return ['success' => false, 'message' => 'Soil type, primary crops, and short introduction are required.'];
        }
        if (!ctype_digit($experience) || (int) $experience < 0 || (int) $experience > 90) {
            return ['success' => false, 'message' => 'Farming experience must be a valid number of years (0–90).'];
        }

        try {
            $this->pdo->beginTransaction();

            $uStmt = $this->pdo->prepare('UPDATE users SET full_name = :name, phone = :phone WHERE user_id = :id AND role = "farmer"');
            $uStmt->execute([':name' => $fullName, ':phone' => $phone, ':id' => $userId]);

            $pStmt = $this->pdo->prepare(
                'INSERT INTO farmer_profiles (farmer_id, village, district, state, address, farm_name, farm_size, farm_unit, soil_type, primary_crops, farming_experience, short_intro)
                 VALUES (:id, :village, :district, :state, :address, :farm_name, :farm_size, :farm_unit, :soil_type, :crops, :exp, :intro)
                 ON DUPLICATE KEY UPDATE
                    village = VALUES(village),
                    district = VALUES(district),
                    state = VALUES(state),
                    address = VALUES(address),
                    farm_name = VALUES(farm_name),
                    farm_size = VALUES(farm_size),
                    farm_unit = VALUES(farm_unit),
                    soil_type = VALUES(soil_type),
                    primary_crops = VALUES(primary_crops),
                    farming_experience = VALUES(farming_experience),
                    short_intro = VALUES(short_intro)'
            );
            $pStmt->execute([
                ':id'        => $userId,
                ':village'   => $village,
                ':district'  => $district,
                ':state'     => $state,
                ':address'   => $address,
                ':farm_name' => $farmName !== '' ? $farmName : null,
                ':farm_size' => round((float) $farmSize, 2),
                ':farm_unit' => $farmUnit,
                ':soil_type' => $soilType,
                ':crops'     => $crops,
                ':exp'       => (int) $experience,
                ':intro'     => $intro,
            ]);

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Farmer profile updated successfully.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Farmer Profile Update Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to update profile. Please try again.'];
        }
    }

    /**
     * Updates Agricultural Expert profile (approval_status remains admin-controlled).
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string}
     */
    public function updateExpertProfile(int $userId, array $data): array
    {
        $fullName       = trim((string) ($data['full_name'] ?? ''));
        $phone          = preg_replace('/\s+/', '', trim((string) ($data['phone'] ?? ''))) ?? '';
        $address        = trim((string) ($data['address'] ?? ''));
        $qualification  = trim((string) ($data['qualification'] ?? ''));
        $specialization = trim((string) ($data['specialization'] ?? ''));
        $experience     = trim((string) ($data['experience_years'] ?? ''));
        $description    = trim((string) ($data['expertise_description'] ?? ''));
        $institution    = trim((string) ($data['institution'] ?? ''));
        $certifications = trim((string) ($data['certifications'] ?? ''));

        if ($err = $this->validateBaseContact($userId, $fullName, $phone)) {
            return ['success' => false, 'message' => $err];
        }
        if ($address === '' || $qualification === '' || $specialization === '' || $description === '' || $institution === '') {
            return ['success' => false, 'message' => 'Address, qualification, specialization, expertise description, and institution are required.'];
        }
        if (!ctype_digit($experience) || (int) $experience < 0 || (int) $experience > 80) {
            return ['success' => false, 'message' => 'Years of experience must be between 0 and 80.'];
        }

        try {
            $this->pdo->beginTransaction();

            $uStmt = $this->pdo->prepare('UPDATE users SET full_name = :name, phone = :phone WHERE user_id = :id AND role = "expert"');
            $uStmt->execute([':name' => $fullName, ':phone' => $phone, ':id' => $userId]);

            $pStmt = $this->pdo->prepare(
                'INSERT INTO expert_profiles (expert_id, qualification, specialization, experience_years, district, address, expertise_description, institution, certifications)
                 VALUES (:id, :qual, :spec, :exp, "", :addr, :desc, :inst, :cert)
                 ON DUPLICATE KEY UPDATE
                    qualification = VALUES(qualification),
                    specialization = VALUES(specialization),
                    experience_years = VALUES(experience_years),
                    address = VALUES(address),
                    expertise_description = VALUES(expertise_description),
                    institution = VALUES(institution),
                    certifications = VALUES(certifications)'
            );
            $pStmt->execute([
                ':id'   => $userId,
                ':qual' => $qualification,
                ':spec' => $specialization,
                ':exp'  => (int) $experience,
                ':addr' => $address,
                ':desc' => $description,
                ':inst' => $institution,
                ':cert' => $certifications !== '' ? $certifications : null,
            ]);

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Expert profile updated successfully.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Expert Profile Update Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to update profile. Please try again.'];
        }
    }

    /**
     * Updates Equipment Owner profile.
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string}
     */
    public function updateOwnerProfile(int $userId, array $data): array
    {
        $fullName     = trim((string) ($data['full_name'] ?? ''));
        $phone        = preg_replace('/\s+/', '', trim((string) ($data['phone'] ?? ''))) ?? '';
        $address      = trim((string) ($data['address'] ?? ''));
        $village      = trim((string) ($data['village'] ?? ''));
        $district     = trim((string) ($data['district'] ?? ''));
        $state        = trim((string) ($data['state'] ?? ''));
        $businessName = trim((string) ($data['business_name'] ?? ''));
        $businessDesc = trim((string) ($data['business_description'] ?? ''));
        $equipDetails = trim((string) ($data['equipment_ownership_details'] ?? ''));

        if ($err = $this->validateBaseContact($userId, $fullName, $phone)) {
            return ['success' => false, 'message' => $err];
        }
        if ($address === '' || $village === '' || $district === '' || $state === '' || $businessName === '' || $businessDesc === '' || $equipDetails === '') {
            return ['success' => false, 'message' => 'All business, location, and equipment ownership fields are required.'];
        }

        try {
            $this->pdo->beginTransaction();

            $uStmt = $this->pdo->prepare('UPDATE users SET full_name = :name, phone = :phone WHERE user_id = :id AND role = "owner"');
            $uStmt->execute([':name' => $fullName, ':phone' => $phone, ':id' => $userId]);

            $pStmt = $this->pdo->prepare(
                'INSERT INTO owner_profiles (owner_id, business_name, village, district, state, address, business_description, equipment_ownership_details)
                 VALUES (:id, :bname, :village, :district, :state, :addr, :bdesc, :edetails)
                 ON DUPLICATE KEY UPDATE
                    business_name = VALUES(business_name),
                    village = VALUES(village),
                    district = VALUES(district),
                    state = VALUES(state),
                    address = VALUES(address),
                    business_description = VALUES(business_description),
                    equipment_ownership_details = VALUES(equipment_ownership_details)'
            );
            $pStmt->execute([
                ':id'       => $userId,
                ':bname'    => $businessName,
                ':village'  => $village,
                ':district' => $district,
                ':state'    => $state,
                ':addr'     => $address,
                ':bdesc'    => $businessDesc,
                ':edetails' => $equipDetails,
            ]);

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Equipment owner profile updated successfully.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Owner Profile Update Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to update profile. Please try again.'];
        }
    }

    /**
     * Securely validates and stores a profile photo (JPG, JPEG, PNG, WEBP, <= 2 MB).
     *
     * @param array<string, mixed> $file Entry from $_FILES
     * @return array{success: bool, message: string, path?: string}
     */
    public function uploadProfilePhoto(int $userId, array $file): array
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Please choose a valid image file to upload.'];
        }
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > self::MAX_PHOTO_BYTES) {
            return ['success' => false, 'message' => 'Profile photo must be 2 MB or smaller.'];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['success' => false, 'message' => 'Invalid upload source.'];
        }

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($tmpName);
        if ($mime === false || !isset($allowedMimes[$mime])) {
            return ['success' => false, 'message' => 'Only JPG, JPEG, PNG, and WEBP images are allowed.'];
        }

        if (@getimagesize($tmpName) === false) {
            return ['success' => false, 'message' => 'Uploaded file is not a valid image.'];
        }

        if (!is_dir(UPLOAD_PROFILES_PATH)) {
            @mkdir(UPLOAD_PROFILES_PATH, 0755, true);
        }

        $filename    = sprintf('avatar_%d_%s.%s', $userId, bin2hex(random_bytes(8)), $allowedMimes[$mime]);
        $destAbs     = UPLOAD_PROFILES_PATH . DIRECTORY_SEPARATOR . $filename;
        $destRel     = 'uploads/profiles/' . $filename;

        if (!move_uploaded_file($tmpName, $destAbs)) {
            return ['success' => false, 'message' => 'Failed to save profile photo on server.'];
        }

        // Delete previous photo safely if present
        $oldStmt = $this->pdo->prepare('SELECT profile_image FROM users WHERE user_id = :id LIMIT 1');
        $oldStmt->execute([':id' => $userId]);
        $oldRel = (string) ($oldStmt->fetchColumn() ?: '');

        $upd = $this->pdo->prepare('UPDATE users SET profile_image = :img WHERE user_id = :id');
        $upd->execute([':img' => $destRel, ':id' => $userId]);

        $this->deleteOldPhotoFile($oldRel);

        return ['success' => true, 'message' => 'Profile photo updated successfully.', 'path' => $destRel];
    }

    /**
     * Removes a user's custom profile photo and reverts to default avatar.
     *
     * @return array{success: bool, message: string}
     */
    public function removeProfilePhoto(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT profile_image FROM users WHERE user_id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $oldRel = (string) ($stmt->fetchColumn() ?: '');

        $upd = $this->pdo->prepare('UPDATE users SET profile_image = NULL WHERE user_id = :id');
        $upd->execute([':id' => $userId]);

        $this->deleteOldPhotoFile($oldRel);

        return ['success' => true, 'message' => 'Profile photo removed.'];
    }

    private function deleteOldPhotoFile(string $relativePath): void
    {
        if ($relativePath === '' || !str_starts_with($relativePath, 'uploads/profiles/')) {
            return;
        }
        $safeBase = basename($relativePath);
        $fullPath = UPLOAD_PROFILES_PATH . DIRECTORY_SEPARATOR . $safeBase;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
