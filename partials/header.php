<?php
/**
 * Header Partial - KARTIKA LAUNDRY
 */
if (!isset($outlet)) {
    require_once __DIR__ . '/../config/database.php';
}
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$pageTitle = isset($title) && $title ? ($title . ' | ' . $outlet['name']) : ($outlet['name'] . ' - ' . $outlet['tagline']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="<?= asset('images/kartika-k-mark.png') ?>">

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              50: '#eef6ff',
              100: '#d9eaff',
              200: '#bcdbff',
              500: '#2563eb',
              600: '#1d4ed8',
              700: '#1e40af',
              800: '#1e3a8a',
              900: '#172554'
            }
          },
          fontFamily: {
            sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif']
          }
        }
      }
    }
  </script>

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <!-- Custom Styles -->
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=<?= file_exists(__DIR__ . '/../public/css/style.css') ? filemtime(__DIR__ . '/../public/css/style.css') : '1.1' ?>">
</head>
<body class="bg-slate-50 text-slate-800 font-sans min-h-screen flex flex-col antialiased">
  <!-- Top Navigation Bar -->
  <nav class="bg-white/95 backdrop-blur-md border-b border-slate-200 sticky top-0 z-40 transition-all">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex justify-between h-16 items-center">
        <!-- Logo & Branding -->
        <a href="<?= url('track') ?>" class="flex items-center gap-3 group">
          <img src="<?= asset('images/kartika-logo.png') ?>" alt="Logo Kartika Laundry" class="h-10 sm:h-11 w-auto object-contain group-hover:scale-105 transition-transform">
          <p class="text-[11px] text-slate-400 font-medium tracking-wide uppercase hidden sm:block border-l border-slate-200 pl-3">Padamara, Purbalingga</p>
        </a>

        <!-- Navigation Links -->
        <div class="flex items-center gap-2 sm:gap-3">
          <?php $isTrackingActive = (strpos($currentUri, 'track') !== false || $currentUri === '/' || substr($currentUri, -9) === 'index.php'); ?>
          <a href="<?= url('track') ?>" class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors <?= $isTrackingActive ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100' ?>">
            <i class="fa-solid fa-magnifying-glass mr-1 text-xs"></i> Lacak Laundry
          </a>

          <?php if (isAdmin()): ?>
            <!-- Admin Links (Hanya tampil saat login) -->
            <?php 
              $isOrdersActive = (strpos($currentUri, 'orders') !== false); 
              $isTransactionsActive = (strpos($currentUri, 'transactions') !== false);
              $isReportsActive = (strpos($currentUri, 'reports') !== false);
            ?>
            <a href="<?= url('admin/orders') ?>" class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors <?= $isOrdersActive ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100' ?>">
              <i class="fa-solid fa-gauge mr-1 text-xs"></i> Pesanan
            </a>
            <a href="<?= url('admin/transactions') ?>" class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors <?= $isTransactionsActive ? 'bg-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-amber-600 hover:bg-amber-50' ?>">
              <i class="fa-solid fa-money-bill-transfer mr-1 text-xs"></i> Transaksi
            </a>
            <a href="<?= url('admin/reports') ?>" class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors <?= $isReportsActive ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100' ?>">
              <i class="fa-solid fa-chart-line mr-1 text-xs"></i> Rekap Penjualan
            </a>
            <a href="<?= url('admin/logout') ?>" class="px-3 py-2 rounded-lg text-xs font-bold text-rose-600 hover:bg-rose-50 border border-rose-200 transition-colors flex items-center gap-1" title="Keluar Admin">
              <i class="fa-solid fa-arrow-right-from-bracket"></i>
              <span class="hidden sm:inline">Logout</span>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>

  <!-- Main Content Wrapper -->
  <main class="flex-grow">
