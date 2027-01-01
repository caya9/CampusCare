<?php
/**
 * CampusCare - Secure File Uploader
 * Validasi MIME type aktual (finfo + getimagesize), ekstensi, ukuran file, dan penamaan acak.
 */

declare(strict_types=1);

class Uploader
{
    private int $maxSize;
    private array $allowedMimes;

    public function __construct(int $maxSize = MAX_UPLOAD_SIZE, array $allowedMimes = ALLOWED_IMAGE_MIMES)
    {
        $this->maxSize = $maxSize;
        $this->allowedMimes = $allowedMimes;
    }

    /**
     * Mengunggah satu file gambar ke subdirektori di dalam /uploads.
     *
     * @return array{success: bool, error?: string, path?: string, original_name?: string, size?: int, mime?: string}
     */
    public function uploadImage(array $file, string $subDir = 'complaints'): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['success' => false, 'error' => 'Format upload file tidak valid.'];
        }

        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['success' => false, 'error' => 'Tidak ada file yang dipilih.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $messages = [
                UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas konfigurasi server.',
                UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas form.',
                UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian. Silakan coba lagi.',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara server tidak tersedia.',
                UPLOAD_ERR_CANT_WRITE => 'Gagal menyimpan file ke server.',
                UPLOAD_ERR_EXTENSION  => 'Upload dihentikan oleh ekstensi PHP.',
            ];
            return ['success' => false, 'error' => $messages[$file['error']] ?? 'Terjadi kesalahan saat mengunggah file.'];
        }

        if (($file['size'] ?? 0) <= 0 || $file['size'] > $this->maxSize) {
            $maxMb = round($this->maxSize / 1024 / 1024, 1);
            return ['success' => false, 'error' => "Ukuran file maksimal {$maxMb} MB."];
        }

        $tmpPath = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmpPath)) {
            return ['success' => false, 'error' => 'Sumber file tidak valid.'];
        }

        // Validasi MIME asli via finfo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        if (!array_key_exists($mime, $this->allowedMimes)) {
            return ['success' => false, 'error' => 'Format file harus JPG, JPEG, PNG, atau WEBP.'];
        }

        // Pastikan benar-benar file gambar yang bisa dibaca
        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false) {
            return ['success' => false, 'error' => 'File yang diunggah bukan gambar yang valid.'];
        }

        // Sanitasi nama direktori tujuan
        $safeDir = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir) ?: 'complaints';
        $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $safeDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['success' => false, 'error' => 'Gagal membuat folder penyimpanan file.'];
        }

        $ext = $this->allowedMimes[$mime];
        $filename = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destination = $targetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            return ['success' => false, 'error' => 'Gagal memindahkan file ke penyimpanan.'];
        }

        @chmod($destination, 0644);

        return [
            'success'       => true,
            'path'          => 'uploads/' . $safeDir . '/' . $filename,
            'original_name' => mb_substr(basename((string) ($file['name'] ?? $filename)), 0, 200),
            'size'          => (int) $file['size'],
            'mime'          => $mime,
        ];
    }

    /**
     * Menghapus file gambar lama dari folder /uploads dengan aman.
     */
    public function deleteFile(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $normalized = ltrim(str_replace(['\\', '../', './'], ['/', '', ''], $relativePath), '/');
        if (strpos($normalized, 'uploads/') !== 0) {
            return;
        }
        $fullPath = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        $realUploads = realpath(UPLOAD_PATH);
        $realTarget = realpath($fullPath);

        if ($realUploads && $realTarget && strpos($realTarget, $realUploads) === 0 && is_file($realTarget)) {
            @unlink($realTarget);
        }
    }
}
