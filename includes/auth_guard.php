<?php
/**
 * CampusCare - Auth Guard Middleware
 * Membatasi akses halaman berdasarkan status login dan role pengguna.
 */

declare(strict_types=1);

function require_auth(?string $requiredRole = null): array
{
    if (!Auth::check()) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('auth/login.php');
    }

    $auth = new Auth();
    $auth->refreshSessionUser();

    if (!Auth::check()) {
        set_flash('danger', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
        redirect('auth/login.php');
    }

    $user = Auth::user();
    if ($requiredRole !== null && ($user['role'] ?? '') !== $requiredRole) {
        set_flash('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        if (($user['role'] ?? '') === 'admin') {
            redirect('petugas/dashboard.php');
        }
        redirect('mahasiswa/dashboard.php');
    }

    return $user;
}
