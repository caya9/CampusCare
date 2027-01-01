<?php
/**
 * CampusCare — Logout Handler
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

Auth::logout();
session_start();
set_flash('info', 'Anda telah berhasil keluar dari CampusCare.');
redirect('index.php');
