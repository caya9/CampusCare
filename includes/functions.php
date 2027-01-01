<?php
/**
 * CampusCare - Global Helper Functions
 * Berisi fungsi sanitasi XSS, format tanggal Indonesia, badge status, flash message, dll.
 */

declare(strict_types=1);

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Menghasilkan URL absolut internal berdasarkan BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return $clean === '' ? BASE_URL : BASE_URL . '/' . $clean;
}

/**
 * Redirect aman ke URL internal.
 */
function redirect(string $path): void
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Set flash message di session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type'    => $type, // success, danger, warning, info
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus semua flash message dari session.
 */
function get_flashes(): array
{
    $msgs = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($msgs) ? $msgs : [];
}

/**
 * Format tanggal ke Bahasa Indonesia (contoh: 31 Des 2026, 09:15).
 */
function format_date_id(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $formatted = date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $formatted .= ', ' . date('H:i', $ts);
    }
    return $formatted;
}

/**
 * Format waktu relatif singkat (contoh: 5 menit lalu).
 */
function time_ago_id(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '-';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' mnt lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' jam lalu';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . ' hari lalu';
    }
    return format_date_id($datetime);
}

/**
 * Kelas CSS konsisten untuk setiap status pengaduan.
 */
function status_badge_class(string $status): string
{
    switch ($status) {
        case 'Menunggu Verifikasi':
            return 'status-badge status-pending';
        case 'Perlu Informasi Tambahan':
            return 'status-badge status-info';
        case 'Diproses':
            return 'status-badge status-progress';
        case 'Selesai':
            return 'status-badge status-done';
        case 'Ditolak':
            return 'status-badge status-rejected';
        default:
            return 'status-badge status-pending';
    }
}

/**
 * Render HTML badge status konsisten.
 */
function render_status_badge(string $status): string
{
    $cls = status_badge_class($status);
    return '<span class="' . $cls . '"><span class="status-dot"></span>' . e($status) . '</span>';
}

/**
 * Render HTML inisial avatar fallback jika foto profil belum diunggah.
 */
function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (!$parts) {
        return 'CC';
    }
    $first = mb_substr($parts[0], 0, 1);
    $second = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : mb_substr($parts[0], 1, 1);
    return mb_strtoupper($first . $second);
}

/**
 * Render elemen avatar (img atau inisial bulat).
 */
function render_avatar(array $user, string $sizeClass = ''): string
{
    $name = (string) ($user['name'] ?? 'User');
    $avatar = (string) ($user['avatar'] ?? '');
    if ($avatar !== '' && is_file(ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $avatar))) {
        return '<img src="' . e(url($avatar)) . '" alt="' . e($name) . '" class="avatar-circle ' . e($sizeClass) . ' object-fit-cover">';
    }
    return '<span class="avatar-circle avatar-initials ' . e($sizeClass) . '">' . e(user_initials($name)) . '</span>';
}

/**
 * Render bintang rating statis.
 */
function render_stars(float $rating, int $size = 15): string
{
    $html = '<span class="star-display" aria-label="Rating ' . e($rating) . ' dari 5">';
    for ($i = 1; $i <= 5; $i++) {
        $filled = $i <= round($rating);
        $cls = $filled ? 'star-filled' : 'star-empty';
        $html .= '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" class="' . $cls . '" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Validasi cepat format URL query pagination sambil menjaga filter aktif.
 */
function page_url(int $page): string
{
    $query = $_GET;
    $query['page'] = $page;
    return '?' . http_build_query($query);
}

/**
 * Render pagination modern Bootstrap-compatible.
 */
function render_pagination(int $currentPage, int $totalPages): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $html = '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-cc mb-0">';
    $prevDisabled = $currentPage <= 1 ? ' disabled' : '';
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . ($currentPage > 1 ? e(page_url($currentPage - 1)) : '#') . '">&laquo;</a></li>';

    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e(page_url(1)) . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $currentPage ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e(page_url($i)) . '">' . $i . '</a></li>';
    }
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . e(page_url($totalPages)) . '">' . $totalPages . '</a></li>';
    }

    $nextDisabled = $currentPage >= $totalPages ? ' disabled' : '';
    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . ($currentPage < $totalPages ? e(page_url($currentPage + 1)) : '#') . '">&raquo;</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Label tipe bukti foto.
 */
function evidence_label(string $type): string
{
    switch ($type) {
        case 'awal':     return 'Foto Awal';
        case 'sebelum':  return 'Sebelum Penanganan';
        case 'sesudah':  return 'Bukti Penyelesaian';
        case 'tambahan': return 'Informasi Tambahan';
        default:         return 'Bukti';
    }
}

/**
 * Format ukuran byte menjadi KB/MB yang mudah dibaca.
 */
function format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / 1048576, 2) . ' MB';
}

/**
 * Helper validasi CSRF untuk request POST dan hentikan jika tidak valid.
 */
function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!Auth::verifyCsrf(is_string($token) ? $token : '')) {
        set_flash('danger', 'Sesi keamanan formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
        $back = $_SERVER['HTTP_REFERER'] ?? url('index.php');
        redirect($back);
    }
}
