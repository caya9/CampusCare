<?php
/**
 * CampusCare - Auth Class
 * Menangani autentikasi session, login NIM/email, registrasi, lupa/reset password, CSRF, dan RBAC.
 */

declare(strict_types=1);

class Auth extends BaseModel
{
    protected string $table = 'users';

    public function __construct(?PDO $db = null)
    {
        parent::__construct($db);
    }

    /**
     * Cek apakah pengguna sedang login.
     */
    public static function check(): bool
    {
        return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
    }

    /**
     * Mengambil data pengguna saat ini dari session.
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return $_SESSION['user'] ?? null;
    }

    /**
     * Mengambil ID pengguna yang sedang login.
     */
    public static function id(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    /**
     * Mengambil role pengguna saat ini.
     */
    public static function role(): string
    {
        return (string) ($_SESSION['user_role'] ?? '');
    }

    public static function isAdmin(): bool
    {
        return self::check() && self::role() === 'admin';
    }

    public static function isMahasiswa(): bool
    {
        return self::check() && self::role() === 'mahasiswa';
    }

    /**
     * Refresh data user di session dari database agar selalu sinkron.
     */
    public function refreshSessionUser(): void
    {
        if (!self::check()) {
            return;
        }
        $row = $this->fetchOne(
            'SELECT id, name, nim, email, role, study_program, phone, avatar, is_active FROM users WHERE id = :id LIMIT 1',
            [':id' => self::id()]
        );
        if (!$row || (int) $row['is_active'] !== 1) {
            self::logout();
            return;
        }
        $_SESSION['user'] = $row;
        $_SESSION['user_role'] = $row['role'];
    }

    /**
     * Login menggunakan NIM (atau email untuk kemudahan admin) dan password.
     */
    public function login(string $identifier, string $password): array
    {
        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            return ['success' => false, 'message' => 'NIM/Email dan password wajib diisi.'];
        }

        $user = $this->fetchOne(
            'SELECT * FROM users WHERE (nim = :nim OR email = :email) LIMIT 1',
            [':nim' => $identifier, ':email' => $identifier]
        );

        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'NIM/Email atau password yang Anda masukkan salah.'];
        }

        if ((int) $user['is_active'] !== 1) {
            return ['success' => false, 'message' => 'Akun Anda sedang dinonaktifkan. Hubungi administrator kampus.'];
        }

        // Regenerate session ID untuk mencegah session fixation
        if (PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }

        unset($user['password'], $user['reset_token'], $user['reset_expires_at']);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user'] = $user;
        $_SESSION['login_time'] = time();

        return ['success' => true, 'user' => $user];
    }

    /**
     * Registrasi akun mahasiswa baru.
     */
    public function register(array $data): array
    {
        $name         = trim((string) ($data['name'] ?? ''));
        $nim          = strtoupper(trim((string) ($data['nim'] ?? '')));
        $email        = strtolower(trim((string) ($data['email'] ?? '')));
        $studyProgram = trim((string) ($data['study_program'] ?? ''));
        $phone        = trim((string) ($data['phone'] ?? ''));
        $password     = (string) ($data['password'] ?? '');
        $confirm      = (string) ($data['password_confirmation'] ?? '');

        if ($name === '' || mb_strlen($name) < 3) {
            return ['success' => false, 'message' => 'Nama lengkap minimal 3 karakter.'];
        }
        if ($nim === '' || !preg_match('/^[A-Z0-9]{5,25}$/', $nim)) {
            return ['success' => false, 'message' => 'NIM harus terdiri dari 5–25 karakter huruf/angka tanpa spasi.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Format alamat email tidak valid.'];
        }
        if ($studyProgram === '') {
            return ['success' => false, 'message' => 'Program studi wajib diisi.'];
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
            return ['success' => false, 'message' => 'Format nomor telepon tidak valid.'];
        }
        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Password minimal 8 karakter.'];
        }
        if ($password !== $confirm) {
            return ['success' => false, 'message' => 'Konfirmasi password tidak cocok.'];
        }

        // Cek duplikasi NIM / email
        $existing = $this->fetchOne(
            'SELECT id, nim, email FROM users WHERE nim = :nim OR email = :email LIMIT 1',
            [':nim' => $nim, ':email' => $email]
        );
        if ($existing) {
            if (strcasecmp((string) $existing['nim'], $nim) === 0) {
                return ['success' => false, 'message' => 'NIM tersebut sudah terdaftar. Silakan login.'];
            }
            return ['success' => false, 'message' => 'Alamat email tersebut sudah digunakan.'];
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $this->execute(
            'INSERT INTO users (name, nim, email, password, role, study_program, phone, is_active)
             VALUES (:name, :nim, :email, :password, "mahasiswa", :prodi, :phone, 1)',
            [
                ':name'     => $name,
                ':nim'      => $nim,
                ':email'    => $email,
                ':password' => $hash,
                ':prodi'    => $studyProgram,
                ':phone'    => $phone !== '' ? $phone : null,
            ]
        );

        return ['success' => true, 'user_id' => (int) $this->db->lastInsertId()];
    }

    /**
     * Membuat token reset password (berlaku 60 menit).
     */
    public function createResetToken(string $identifier): array
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return ['success' => false, 'message' => 'Masukkan NIM atau alamat email yang terdaftar.'];
        }

        $user = $this->fetchOne(
            'SELECT id, name, email, nim FROM users WHERE (email = :email OR nim = :nim) AND is_active = 1 LIMIT 1',
            [':email' => $identifier, ':nim' => $identifier]
        );

        if (!$user) {
            return ['success' => false, 'message' => 'Akun dengan NIM atau email tersebut tidak ditemukan.'];
        }

        $plainToken = bin2hex(random_bytes(24));
        $hashedToken = hash('sha256', $plainToken);
        $expiresAt = date('Y-m-d H:i:s', time() + 3600);

        $this->execute(
            'UPDATE users SET reset_token = :token, reset_expires_at = :expires WHERE id = :id',
            [':token' => $hashedToken, ':expires' => $expiresAt, ':id' => $user['id']]
        );

        return [
            'success' => true,
            'token'   => $plainToken,
            'user'    => $user,
            'expires' => $expiresAt,
        ];
    }

    /**
     * Validasi token reset password.
     */
    public function findUserByResetToken(string $plainToken): ?array
    {
        if (trim($plainToken) === '') {
            return null;
        }
        $hashedToken = hash('sha256', $plainToken);
        return $this->fetchOne(
            'SELECT id, name, nim, email FROM users WHERE reset_token = :token AND reset_expires_at > NOW() LIMIT 1',
            [':token' => $hashedToken]
        );
    }

    /**
     * Melakukan reset password dengan token valid.
     */
    public function resetPassword(string $plainToken, string $newPassword, string $confirmPassword): array
    {
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'message' => 'Password baru minimal 8 karakter.'];
        }
        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'message' => 'Konfirmasi password tidak cocok.'];
        }

        $user = $this->findUserByResetToken($plainToken);
        if (!$user) {
            return ['success' => false, 'message' => 'Token reset tidak valid atau sudah kedaluwarsa.'];
        }

        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->execute(
            'UPDATE users SET password = :password, reset_token = NULL, reset_expires_at = NULL WHERE id = :id',
            [':password' => $hash, ':id' => $user['id']]
        );

        return ['success' => true, 'message' => 'Password berhasil diperbarui. Silakan login kembali.'];
    }

    /**
     * Logout aman dan bersihkan cookie session.
     */
    public static function logout(): void
    {
        $_SESSION = [];
        if (PHP_SAPI !== 'cli' && ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Generate & ambil token CSRF aktif untuk session saat ini.
     */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validasi token CSRF dari request POST/header.
     */
    public static function verifyCsrf(?string $token): bool
    {
        if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Render input hidden CSRF token untuk form HTML.
     */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }
}
