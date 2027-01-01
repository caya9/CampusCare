<?php
/**
 * CampusCare - User Model
 * Mengelola profil pengguna, upload foto profil, dan perubahan password.
 */

declare(strict_types=1);

class User extends BaseModel
{
    protected string $table = 'users';

    public function getProfile(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT id, name, nim, email, role, study_program, phone, avatar, is_active, created_at, updated_at
             FROM users WHERE id = :id LIMIT 1',
            [':id' => $id]
        );
    }

    public function updateProfile(int $id, array $data): array
    {
        $name         = trim((string) ($data['name'] ?? ''));
        $email        = strtolower(trim((string) ($data['email'] ?? '')));
        $studyProgram = trim((string) ($data['study_program'] ?? ''));
        $phone        = trim((string) ($data['phone'] ?? ''));

        if ($name === '' || mb_strlen($name) < 3) {
            return ['success' => false, 'message' => 'Nama lengkap minimal 3 karakter.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Format alamat email tidak valid.'];
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
            return ['success' => false, 'message' => 'Format nomor telepon tidak valid.'];
        }

        $dup = $this->fetchOne(
            'SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1',
            [':email' => $email, ':id' => $id]
        );
        if ($dup) {
            return ['success' => false, 'message' => 'Email tersebut sudah digunakan oleh akun lain.'];
        }

        $this->execute(
            'UPDATE users
             SET name = :name, email = :email, study_program = :prodi, phone = :phone
             WHERE id = :id',
            [
                ':name'  => $name,
                ':email' => $email,
                ':prodi' => $studyProgram !== '' ? $studyProgram : null,
                ':phone' => $phone !== '' ? $phone : null,
                ':id'    => $id,
            ]
        );

        return ['success' => true, 'message' => 'Profil berhasil diperbarui.'];
    }

    public function updateAvatar(int $id, string $avatarPath): bool
    {
        $current = $this->findById($id);
        $oldAvatar = $current['avatar'] ?? null;

        $ok = $this->execute(
            'UPDATE users SET avatar = :avatar WHERE id = :id',
            [':avatar' => $avatarPath, ':id' => $id]
        );

        if ($ok && $oldAvatar && $oldAvatar !== $avatarPath) {
            $uploader = new Uploader();
            $uploader->deleteFile($oldAvatar);
        }

        return $ok;
    }

    public function removeAvatar(int $id): bool
    {
        $current = $this->findById($id);
        $oldAvatar = $current['avatar'] ?? null;
        $ok = $this->execute('UPDATE users SET avatar = NULL WHERE id = :id', [':id' => $id]);
        if ($ok && $oldAvatar) {
            $uploader = new Uploader();
            $uploader->deleteFile($oldAvatar);
        }
        return $ok;
    }

    public function changePassword(int $id, string $currentPassword, string $newPassword, string $confirmPassword): array
    {
        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            return ['success' => false, 'message' => 'Semua kolom password wajib diisi.'];
        }
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'message' => 'Password baru minimal 8 karakter.'];
        }
        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'message' => 'Konfirmasi password baru tidak cocok.'];
        }

        $row = $this->fetchOne('SELECT password FROM users WHERE id = :id LIMIT 1', [':id' => $id]);
        if (!$row || !password_verify($currentPassword, $row['password'])) {
            return ['success' => false, 'message' => 'Password saat ini tidak sesuai.'];
        }
        if (password_verify($newPassword, $row['password'])) {
            return ['success' => false, 'message' => 'Password baru harus berbeda dari password saat ini.'];
        }

        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->execute('UPDATE users SET password = :pw WHERE id = :id', [':pw' => $hash, ':id' => $id]);

        return ['success' => true, 'message' => 'Password berhasil diperbarui.'];
    }

    public function getAdminIds(): array
    {
        $rows = $this->fetchAll('SELECT id FROM users WHERE role = "admin" AND is_active = 1');
        return array_map(static fn(array $r): int => (int) $r['id'], $rows);
    }
}
