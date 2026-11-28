<?php
/**
 * KARTIKA LAUNDRY - Konfigurasi Database & Helper
 * Menggunakan PHP PDO & MySQL (Laragon / XAMPP)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi Database MySQL
$db_host = 'localhost';
$db_name = 'laundry_db';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host={$db_host};dbname={$db_name};charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die("<h3>Koneksi Database MySQL Gagal</h3>" .
        "<p>Pesan Error: " . htmlspecialchars($e->getMessage()) . "</p>" .
        "<p>Pastikan MySQL di Laragon / XAMPP sudah <strong>Start</strong> dan database <code>{$db_name}</code> sudah di-import dari <code>laundry_db.sql</code>.</p>");
}

// Identitas Outlet Kartika Laundry
$outlet = [
    'name'     => 'KARTIKA LAUNDRY',
    'tagline'  => 'Bersih, Wangi, Rapi, & Tepat Waktu',
    'address'  => 'Jl. MT. Haryono No.57, Desa Karangsentul, Kec. Padamara, Purbalingga, Jawa Tengah',
    'phone'    => '081227800060',
    'phoneRaw' => '6281227800060',
    'hours'    => 'Senin–Sabtu 08.00–20.00 WIB | Minggu 13.00–19.00 WIB'
];

// Info Rekening Bank
$bankInfo = [
    'bankName'      => 'Bank Syariah Indonesia (BSI)',
    'bankShort'     => 'BSI',
    'accountNumber' => getenv('BANK_ACCOUNT_NUMBER') ?: '',
    'accountHolder' => getenv('BANK_ACCOUNT_HOLDER') ?: ''
];

// Metode Pembayaran yang Tersedia (Hanya Tunai & QRIS)
$paymentMethods = [
    'Tunai' => [
        'label'       => 'Tunai',
        'short'       => 'Tunai',
        'icon'        => '',
        'emoji'       => '',
        'description' => 'Bayar langsung di kasir outlet Kartika Laundry',
    ],
    'QRIS' => [
        'label'       => 'QRIS',
        'short'       => 'QRIS',
        'icon'        => '',
        'emoji'       => '',
        'description' => 'Scan QRIS untuk pembayaran non-tunai di kasir',
    ],
];

// Status Pembayaran
$paymentStatuses = [
    'Belum Bayar' => [
        'label' => 'Belum Bayar',
        'icon'  => '',
        'emoji' => '',
    ],
    'Sudah Bayar' => [
        'label' => 'Sudah Bayar',
        'icon'  => '',
        'emoji' => '',
    ],
];

// Info QRIS Outlet
$qrisInfo = [
    'merchant' => 'KARTIKA LAUNDRY',
    'image'    => 'images/qris-kartika.png',
    'note'     => 'Scan QRIS untuk pembayaran non-tunai di kasir.',
];

/**
 * Ambil metadata metode pembayaran
 */
function paymentMethodMeta($method) {
    global $paymentMethods;
    return $paymentMethods[$method] ?? [
        'label'       => $method ?: 'Tunai',
        'short'       => $method ?: 'Tunai',
        'icon'        => '',
        'emoji'       => '',
        'description' => 'Pembayaran di outlet',
    ];
}

/**
 * Ambil metadata status pembayaran
 */
function paymentStatusMeta($status) {
    global $paymentStatuses;
    return $paymentStatuses[$status] ?? [
        'label' => $status ?: 'Belum Bayar',
        'icon'  => '',
        'emoji' => '',
    ];
}

/**
 * Format Rupiah
 */
function formatRupiah($num) {
    return 'Rp ' . number_format((float)($num ?? 0), 0, ',', '.');
}

/**
 * Format Tanggal Indonesia Panjang (Senin, 14 September 2026 15.30)
 */
function formatDateIndo($dateStr) {
    if (!$dateStr) return '-';
    $time = strtotime($dateStr);
    if (!$time) return $dateStr;

    $days = [
        'Sunday'    => 'Minggu',
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu'
    ];

    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $dayName = $days[date('l', $time)] ?? '';
    $day     = date('d', $time);
    $month   = $months[(int)date('m', $time)] ?? '';
    $year    = date('Y', $time);
    $timeStr = date('H.i', $time);

    return "{$dayName}, {$day} {$month} {$year} {$timeStr}";
}

/**
 * Format Tanggal Indonesia Pendek (14 Sep 2026)
 */
function formatDateShort($dateStr) {
    if (!$dateStr) return '-';
    $time = strtotime($dateStr);
    if (!$time) return $dateStr;

    $monthsShort = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];

    $day   = date('d', $time);
    $month = $monthsShort[(int)date('m', $time)] ?? '';
    $year  = date('Y', $time);

    return "{$day} {$month} {$year}";
}

/**
 * Generate Kode Invoice Unik (Contoh: KLND2609142568)
 */
function generateInvoiceCode() {
    $datePart   = date('ymd');
    $randomPart = rand(1000, 9999);
    return "KLND{$datePart}{$randomPart}";
}

/**
 * Helper Base URL dinamis (mendukung root domain, virtualhost, maupun Apache subfolder)
 */
function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    if (php_sapi_name() === 'cli-server') {
        return rtrim($protocol . $host, '/');
    }

    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');

    $scriptDir = '';
    if ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) {
        $scriptDir = substr($appRoot, strlen($docRoot));
    }

    return rtrim($protocol . $host . $scriptDir, '/');
}

/**
 * Helper URL Aplikasi
 */
function url($path = '') {
    $base = getBaseUrl();
    $path = ltrim($path, '/');
    return $path ? ($base . '/' . $path) : $base;
}

/**
 * Helper Asset Statis (CSS, JS, Gambar)
 */
function asset($path = '') {
    return url('public/' . ltrim($path, '/'));
}

/**
 * Cek Status Login Admin
 */
function isAdmin() {
    return !empty($_SESSION['isAdmin']);
}

/**
 * Proteksi Halaman Admin
 */
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . url('admin/login'));
        exit;
    }
}
