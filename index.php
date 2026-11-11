<?php
/**
 * KARTIKA LAUNDRY - Main Entry Point & Router
 * PHP + MySQL Version
 */

require_once __DIR__ . '/config/database.php';

// Ambil path URI saat ini
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$parsedPath = parse_url($requestUri, PHP_URL_PATH);

// Hitung subfolder base jika dijalankan di Apache subdirektori (misal: /sprint-laundry/ atau /kartika-laundry/)
if (php_sapi_name() !== 'cli-server') {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptDir !== '/' && $scriptDir !== '.' && $scriptDir !== '') {
        if (strpos($parsedPath, $scriptDir) === 0) {
            $parsedPath = substr($parsedPath, strlen($scriptDir));
        }
    }
}

$route = trim($parsedPath, '/');

// Dukungan file statis jika menggunakan server bawaan php -S
if (php_sapi_name() === 'cli-server') {
    $filePath = __DIR__ . '/' . $route;
    if ($route !== '' && file_exists($filePath) && !is_dir($filePath)) {
        return false; // Biarkan built-in server menangani asset statis langsung
    }
}

// 1. Rute Beranda
if ($route === '' || $route === 'index.php') {
    header('Location: ' . url('track'));
    exit;
}

// 2. Rute Publik: Lacak Status Cucian
if ($route === 'track' || $route === 'track.php') {
    require __DIR__ . '/track.php';
    exit;
}

if (preg_match('#^track/([^/]+)$#', $route, $matches)) {
    $invoice_code = urldecode($matches[1]);
    require __DIR__ . '/track.php';
    exit;
}

// 3. Rute Admin: Dashboard, Login & Logout
if ($route === 'admin' || $route === 'admin/') {
    header('Location: ' . url('admin/orders'));
    exit;
}

if ($route === 'admin/login' || $route === 'login' || $route === 'admin/login.php') {
    require __DIR__ . '/admin/login.php';
    exit;
}

if ($route === 'admin/logout' || $route === 'logout' || $route === 'admin/logout.php') {
    require __DIR__ . '/admin/logout.php';
    exit;
}

// 4. Rute Admin: Orders (GET & POST)
if ($route === 'admin/orders' || $route === 'orders' || $route === 'admin/orders.php') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $_GET['action'] = 'create';
        require __DIR__ . '/admin/order_action.php';
    } else {
        require __DIR__ . '/admin/orders.php';
    }
    exit;
}

if (preg_match('#^(?:admin/)?orders/([0-9]+)/next-status$#', $route, $matches)) {
    $_GET['action'] = 'next-status';
    $_GET['id'] = $matches[1];
    require __DIR__ . '/admin/order_action.php';
    exit;
}

if (preg_match('#^(?:admin/)?orders/([0-9]+)/toggle-payment$#', $route, $matches)) {
    $_GET['action'] = 'toggle-payment';
    $_GET['id'] = $matches[1];
    require __DIR__ . '/admin/order_action.php';
    exit;
}

if (preg_match('#^(?:admin/)?orders/([0-9]+)/delete$#', $route, $matches)) {
    $_GET['action'] = 'delete';
    $_GET['id'] = $matches[1];
    require __DIR__ . '/admin/order_action.php';
    exit;
}

// 5. Rute Admin: Manajemen Transaksi (tabel transactions)
if ($route === 'admin/transactions' || $route === 'transactions' || $route === 'admin/transactions.php') {
    require __DIR__ . '/admin/transactions.php';
    exit;
}

// 6. Rute Admin: Laporan & Export CSV
if ($route === 'admin/reports' || $route === 'reports' || $route === 'admin/reports.php') {
    require __DIR__ . '/admin/reports.php';
    exit;
}

if ($route === 'admin/reports/export-csv' || $route === 'reports/export-csv' || $route === 'export-csv' || $route === 'admin/export_csv.php') {
    require __DIR__ . '/admin/export_csv.php';
    exit;
}

if ($route === 'admin/order_action.php') {
    require __DIR__ . '/admin/order_action.php';
    exit;
}

// Fallback jika file fisik ada
if (file_exists(__DIR__ . '/' . $route) && !is_dir(__DIR__ . '/' . $route)) {
    require __DIR__ . '/' . $route;
    exit;
}

// Rute tidak ditemukan -> Redirect ke halaman lacak
header('Location: ' . url('track'));
exit;
