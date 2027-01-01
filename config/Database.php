<?php
/**
 * CampusCare - Database Connection Class (Singleton Pattern + PDO)
 */

declare(strict_types=1);

class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    /**
     * Private constructor untuk mencegah instansiasi langsung (Singleton).
     */
    private function __construct()
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
        ];

        try {
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Pastikan struktur tabel sesuai versi aplikasi ini (bukan database lama/kosong).
            $this->connection->query('SELECT nim, is_active FROM users LIMIT 0');
            $this->connection->query('SELECT ticket_number FROM complaints LIMIT 0');
        } catch (PDOException $e) {
            error_log('[CampusCare DB Error] ' . $e->getMessage());
            if (PHP_SAPI === 'cli') {
                throw $e;
            }
            $this->renderConnectionError($e);
        }
    }

    /**
     * Mengambil instance tunggal Database.
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Mengambil objek koneksi PDO.
     */
    public function getConnection(): PDO
    {
        return $this->connection;
    }

    /**
     * Tampilan ramah pengguna jika MySQL belum aktif atau database belum diimpor.
     */
    private function renderConnectionError(PDOException $e): void
    {
        http_response_code(503);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Koneksi Database Bermasalah - CampusCare</title>';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        echo '<style>body{font-family:Inter,system-ui,sans-serif;background:#F6F7F9;color:#1F2937;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;}';
        echo '.card{background:#fff;border:1px solid #E5E7EB;border-radius:16px;padding:36px;max-width:520px;box-shadow:0 10px 30px rgba(0,0,0,.06);}';
        echo 'h1{margin:0 0 10px;font-size:20px;color:#7A1C33;}p{margin:0 0 14px;font-size:14px;line-height:1.6;color:#4B5563;}';
        echo 'code{background:#FBECEF;color:#7A1C33;padding:2px 6px;border-radius:6px;font-size:13px;}';
        echo 'ol{margin:0 0 18px;padding-left:20px;font-size:14px;line-height:1.7;color:#374151;}</style></head><body>';
        echo '<div class="card"><h1>Koneksi ke Database MySQL Gagal</h1>';
        echo '<p>' . $this->diagnose($e) . '</p>';
        echo '<p style="margin:0;font-size:12px;color:#6B7280;">Detail teknis dicatat pada error log server untuk keamanan.</p></div></body></html>';
        exit;
    }

    /**
     * Menerjemahkan kode error MySQL menjadi langkah perbaikan.
     */
    private function diagnose(PDOException $e): string
    {
        $code = (int) ($e->errorInfo[1] ?? $e->getCode());

        switch ($code) {
            case 2002:
                return 'Server MySQL tidak merespons di <code>' . DB_HOST . ':' . DB_PORT . '</code>. '
                    . 'Klik <strong>Start</strong> pada MySQL di XAMPP Control Panel. Jika MySQL Anda memakai port lain '
                    . '(misalnya 3307), ubah <code>DB_PORT</code> di <code>config/config.php</code>.';
            case 1044:
            case 1045:
            case 1698:
                return 'Username atau password MySQL ditolak. Sesuaikan <code>DB_USER</code> dan <code>DB_PASS</code> '
                    . 'di <code>config/config.php</code>.';
            case 1049:
                return 'Database <code>' . DB_NAME . '</code> belum ada. Buka phpMyAdmin, tab <strong>Import</strong>, '
                    . 'lalu pilih file <code>database.sql</code>.';
            case 1054:
            case 1146:
                return 'Database <code>' . DB_NAME . '</code> ada, tetapi tabelnya belum lengkap atau masih versi lama. '
                    . '<strong>Backup dulu</strong> lewat tab Export di phpMyAdmin, karena mengimpor <code>database.sql</code> '
                    . 'akan menghapus tabel bernama sama beserta isinya. Untuk mempertahankan data lama, gunakan '
                    . '<code>migrations/001_align_legacy_campuscare_db.sql</code>.';
            default:
                return 'Koneksi database gagal (kode ' . $code . '). Lihat error log PHP untuk detailnya.';
        }
    }

    // Mencegah cloning dan unserialize
    private function __clone() {}
    public function __wakeup(): void
    {
        throw new RuntimeException('Cannot unserialize singleton Database.');
    }
}
