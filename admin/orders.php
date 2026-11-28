<?php
/**
 * Dashboard Kasir & Manajemen Pesanan - KARTIKA LAUNDRY
 */
require_once __DIR__ . '/../config/database.php';
requireAdmin();

// Filter Query Parameters
$search        = trim($_GET['search'] ?? '');
$laundryStatus = $_GET['laundry_status'] ?? 'all';
$paymentStatus = $_GET['payment_status'] ?? 'all';
$paymentMethod = $_GET['payment_method'] ?? 'all';
$serviceType   = $_GET['service_type'] ?? 'all'; // all, express, regular

// Query Orders + Transaksi (tabel ke-4)
$sql = "
    SELECT 
        o.*,
        c.name AS customer_name,
        c.phone AS customer_phone,
        c.address AS customer_address,
        s.name AS service_name,
        s.price_per_unit,
        s.unit_type,
        s.is_express AS service_is_express,
        COALESCE(t.total_amount, 0) AS total_amount,
        t.payment_method,
        t.payment_status,
        t.paid_at
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN services s ON o.service_id = s.id
    LEFT JOIN transactions t ON t.order_id = o.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (UPPER(o.invoice_code) LIKE ? OR UPPER(c.name) LIKE ? OR c.phone LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($laundryStatus !== 'all') {
    $sql .= " AND o.laundry_status = ?";
    $params[] = $laundryStatus;
}

if ($paymentStatus !== 'all') {
    $sql .= " AND t.payment_status = ?";
    $params[] = $paymentStatus;
}

if ($paymentMethod !== 'all') {
    $sql .= " AND t.payment_method = ?";
    $params[] = $paymentMethod;
}

if ($serviceType === 'express') {
    $sql .= " AND (o.is_express = 1 OR s.is_express = 1)";
} elseif ($serviceType === 'regular') {
    $sql .= " AND (o.is_express = 0 AND s.is_express = 0)";
}

$sql .= " ORDER BY o.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Summary Stats
$statsTotal      = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$statsProcessing = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE laundry_status = 'Sedang Diproses'")->fetchColumn();
$statsReady      = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE laundry_status IN ('Siap Diambil', 'Siap Diantar')")->fetchColumn();
$statsExpress    = (int)$pdo->query("SELECT COUNT(*) FROM orders o JOIN services s ON o.service_id = s.id WHERE o.is_express = 1 OR s.is_express = 1")->fetchColumn();
$statsUnpaid     = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE payment_status = 'Belum Bayar'")->fetchColumn();
$statsPaid       = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE payment_status = 'Sudah Bayar'")->fetchColumn();

// Form Options
$services  = $pdo->query("SELECT * FROM services ORDER BY is_express DESC, id ASC")->fetchAll();
$customers = $pdo->query("SELECT * FROM customers ORDER BY name ASC")->fetchAll();

$title = 'Manajemen Pesanan';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

  <!-- Top Action & Title Bar -->
  <div class="flex flex-wrap items-center justify-between gap-4 pb-2 border-b border-slate-200">
    <div>
      <div class="flex items-center gap-2">
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Admin <?= htmlspecialchars($outlet['name']) ?></h1>
        <span class="px-2.5 py-1 text-xs font-bold bg-blue-100 text-blue-800 rounded-lg">POS & Kasir</span>
      </div>
      <p class="text-slate-500 text-xs sm:text-sm mt-0.5">Kelola pesanan cucian, pantau paket <strong>Kilat/Express ⚡</strong>, catat berat & jumlah baju, serta kirim WA ke pelanggan.</p>
    </div>

    <!-- Top Buttons -->
    <div class="flex items-center gap-3">
      <a 
        href="<?= url('admin/reports') ?>" 
        class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm shadow-sm flex items-center gap-2 transition-all"
        title="Lihat Rekap Penjualan & Keuangan Bulanan"
      >
        <i class="fa-solid fa-chart-line"></i>
        <span>Rekap Transaksi Bulanan</span>
      </a>

      <!-- Create Order Button -->
      <button 
        onclick="openNewOrderModal()" 
        class="bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm shadow-md shadow-blue-500/25 flex items-center gap-2 transition-all hover:scale-[1.02]"
      >
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Pesanan Baru</span>
      </button>
    </div>
  </div>

  <!-- Summary Stats Cards -->
  <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3">
    <!-- Total Orders -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-2.5">
      <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-layer-group"></i>
      </div>
      <div>
        <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-normal whitespace-nowrap">Total Pesanan</p>
        <p class="text-xl sm:text-2xl font-black text-slate-800"><?= $statsTotal ?></p>
      </div>
    </div>

    <!-- Express / Kilat Orders -->
    <div class="bg-gradient-to-br from-amber-50 to-orange-50 p-4 sm:p-5 rounded-2xl border border-amber-200/80 shadow-sm flex items-center gap-2.5">
      <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center text-lg shrink-0 shadow-sm shadow-amber-500/30">
        <i class="fa-solid fa-bolt"></i>
      </div>
      <div>
        <p class="text-[10px] text-amber-700 font-bold uppercase tracking-normal whitespace-nowrap">Paket Express</p>
        <p class="text-xl sm:text-2xl font-black text-amber-700"><?= $statsExpress ?></p>
      </div>
    </div>

    <!-- Processing -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-2.5">
      <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-arrows-rotate fa-spin text-base"></i>
      </div>
      <div>
        <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-normal whitespace-nowrap">Sedang Dicuci</p>
        <p class="text-xl sm:text-2xl font-black text-amber-600"><?= $statsProcessing ?></p>
      </div>
    </div>

    <!-- Ready for Pickup/Delivery -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-2.5">
      <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-bag-shopping text-base"></i>
      </div>
      <div>
        <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-normal whitespace-nowrap">Siap Diambil</p>
        <p class="text-xl sm:text-2xl font-black text-emerald-600"><?= $statsReady ?></p>
      </div>
    </div>

    <!-- Paid -->
    <div class="bg-gradient-to-br from-emerald-600 to-teal-700 text-white p-4 sm:p-5 rounded-2xl shadow-sm flex items-center gap-2.5">
      <div class="w-9 h-9 rounded-xl bg-white/20 text-white flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-circle-check text-base"></i>
      </div>
      <div>
        <p class="text-[10px] text-emerald-50 font-bold uppercase tracking-normal whitespace-nowrap">Sudah Bayar</p>
        <p class="text-sm sm:text-base font-black whitespace-nowrap"><?= formatRupiah($statsPaid) ?></p>
      </div>
    </div>

    <!-- Unpaid -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-rose-200/80 shadow-sm flex items-center gap-2.5">
      <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-hourglass-half text-base"></i>
      </div>
      <div>
        <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-normal whitespace-nowrap">Belum Bayar</p>
        <p class="text-sm sm:text-base font-black text-rose-600 whitespace-nowrap"><?= formatRupiah($statsUnpaid) ?></p>
      </div>
    </div>
  </div>

  <!-- Search & Filter Controls -->
  <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-sm">
    <form action="<?= url('admin/orders') ?>" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
      
      <!-- Search Input -->
      <div class="lg:col-span-3 relative">
        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
        <input 
          type="text" 
          name="search" 
          value="<?= htmlspecialchars($search) ?>"
          placeholder="Cari invoice, pelanggan, no. HP..." 
          class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all"
        >
      </div>

      <!-- Filter Tipe Layanan (Express / Reguler) -->
      <div class="lg:col-span-2">
        <select 
          name="service_type" 
          onchange="this.form.submit()"
          class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all"
        >
          <option value="all" <?= $serviceType === 'all' ? 'selected' : '' ?>>Semua Layanan</option>
          <option value="express" <?= $serviceType === 'express' ? 'selected' : '' ?>>⚡ Khusus Express</option>
          <option value="regular" <?= $serviceType === 'regular' ? 'selected' : '' ?>>Reguler Saja</option>
        </select>
      </div>

      <!-- Filter Laundry Status -->
      <div class="lg:col-span-2">
        <select 
          name="laundry_status" 
          onchange="this.form.submit()"
          class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all"
        >
          <option value="all" <?= $laundryStatus === 'all' ? 'selected' : '' ?>>Semua Status Cucian</option>
          <option value="Sedang Diproses" <?= $laundryStatus === 'Sedang Diproses' ? 'selected' : '' ?>>Sedang Diproses</option>
          <option value="Siap Diambil" <?= $laundryStatus === 'Siap Diambil' ? 'selected' : '' ?>>Siap Diambil</option>
          <option value="Siap Diantar" <?= $laundryStatus === 'Siap Diantar' ? 'selected' : '' ?>>Siap Diantar</option>
          <option value="Selesai" <?= $laundryStatus === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
        </select>
      </div>

      <!-- Filter Metode Pembayaran -->
      <div class="lg:col-span-2">
        <select 
          name="payment_method" 
          onchange="this.form.submit()"
          class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all"
        >
          <option value="all" <?= $paymentMethod === 'all' ? 'selected' : '' ?>>Semua Metode</option>
          <?php foreach ($paymentMethods as $methodKey => $methodMeta): ?>
            <option value="<?= htmlspecialchars($methodKey) ?>" <?= $paymentMethod === $methodKey ? 'selected' : '' ?>>
              <?= htmlspecialchars($methodMeta['label']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Filter Payment Status -->
      <div class="lg:col-span-2">
        <select 
          name="payment_status" 
          onchange="this.form.submit()"
          class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all"
        >
          <option value="all" <?= $paymentStatus === 'all' ? 'selected' : '' ?>>Semua Bayar</option>
          <?php foreach ($paymentStatuses as $statusKey => $statusMeta): ?>
            <option value="<?= htmlspecialchars($statusKey) ?>" <?= $paymentStatus === $statusKey ? 'selected' : '' ?>>
              <?= htmlspecialchars($statusMeta['label']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Action Buttons -->
      <div class="lg:col-span-1 flex gap-2">
        <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white py-2.5 rounded-xl text-sm font-semibold transition-colors flex items-center justify-center" title="Terapkan Filter">
          <i class="fa-solid fa-filter"></i>
        </button>
        <?php if ($search || $laundryStatus !== 'all' || $paymentStatus !== 'all' || $paymentMethod !== 'all' || $serviceType !== 'all'): ?>
          <a href="<?= url('admin/orders') ?>" class="p-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-sm transition-colors flex items-center justify-center" title="Reset Filter">
            <i class="fa-solid fa-xmark"></i>
          </a>
        <?php endif; ?>
      </div>

    </form>
  </div>

  <!-- Orders List -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
      <div class="flex items-center gap-2 font-bold text-slate-800">
        <i class="fa-solid fa-list-check text-blue-600"></i>
        <span>Daftar Transaksi Pesanan</span>
        <span class="text-xs bg-slate-100 text-slate-600 font-semibold px-2 py-0.5 rounded-full"><?= count($orders) ?> pesanan</span>
      </div>
    </div>

    <?php if (empty($orders)): ?>
      <div class="py-16 text-center text-slate-400">
        <i class="fa-solid fa-folder-open text-4xl mb-3"></i>
        <p class="text-base font-semibold text-slate-600">Tidak ada data pesanan yang sesuai</p>
        <p class="text-xs mt-1">Coba ubah kata kunci pencarian atau filter status.</p>
      </div>
    <?php else: ?>
      
      <!-- Desktop Table View -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200/70">
            <tr>
              <th class="px-5 py-3.5">Invoice & Waktu</th>
              <th class="px-4 py-3.5">Pelanggan</th>
              <th class="px-4 py-3.5">Layanan & Tipe</th>
              <th class="px-4 py-3.5">Total Pembayaran</th>
              <th class="px-4 py-3.5 text-center">Status Cucian</th>
              <th class="px-4 py-3.5 text-center">Metode & Status Bayar</th>
              <th class="px-5 py-3.5 text-right">Aksi & WhatsApp</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 font-normal">
            <?php foreach ($orders as $order): ?>
              <?php $isOrderExpress = (!empty($order['is_express']) || !empty($order['service_is_express'])); ?>
              <tr class="hover:bg-slate-50/60 transition-colors <?= $isOrderExpress ? 'bg-amber-50/30' : '' ?>">
                
                <!-- Invoice & Date -->
                <td class="px-5 py-4">
                  <div class="flex items-center gap-1.5">
                    <a href="<?= url('track/' . $order['invoice_code']) ?>" target="_blank" class="font-mono font-bold text-blue-600 hover:text-blue-800 flex items-center gap-1.5 group">
                      <span><?= htmlspecialchars($order['invoice_code']) ?></span>
                      <i class="fa-solid fa-arrow-up-right-from-square text-[10px] opacity-0 group-hover:opacity-100 transition-opacity"></i>
                    </a>
                  </div>
                  <span class="text-xs text-slate-400 block mt-0.5"><?= formatDateIndo($order['created_at']) ?></span>
                </td>

                <!-- Customer Details -->
                <td class="px-4 py-4">
                  <span class="font-bold text-slate-800 block"><?= htmlspecialchars($order['customer_name']) ?></span>
                  <span class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                    <i class="fa-solid fa-phone text-[10px]"></i> <?= htmlspecialchars($order['customer_phone']) ?>
                  </span>
                  <span class="text-[11px] text-slate-400 truncate max-w-[180px] block" title="<?= htmlspecialchars($order['customer_address']) ?>">
                    <?= htmlspecialchars($order['customer_address']) ?>
                  </span>
                </td>

                <!-- Service, Weight & Piece Count -->
                <td class="px-4 py-4">
                  <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="font-semibold text-slate-700 block"><?= htmlspecialchars($order['service_name']) ?></span>
                    <?php if ($isOrderExpress): ?>
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-gradient-to-r from-amber-500 to-rose-500 text-white shadow-xs">
                        <i class="fa-solid fa-bolt text-[9px]"></i> EXPRESS
                      </span>
                    <?php endif; ?>
                  </div>
                  <div class="flex items-center gap-2 mt-1 flex-wrap">
                    <span class="text-xs bg-slate-100 text-slate-700 px-2 py-0.5 rounded font-bold"><i class="fa-solid fa-scale-balanced text-[10px]"></i> <?= $order['weight'] ?> kg</span>
                    <span class="text-xs bg-blue-50 text-blue-700 px-2 py-0.5 rounded font-semibold"><i class="fa-solid fa-shirt text-[10px]"></i> <?= (int)$order['piece_count'] ?> pcs</span>
                    <span class="text-xs text-slate-400">
                      <i class="fa-solid <?= $order['pickup_method'] === 'Diantar Kurir' ? 'fa-motorcycle' : 'fa-store' ?> text-[10px]"></i> <?= htmlspecialchars($order['pickup_method']) ?>
                    </span>
                  </div>
                </td>

                <!-- Total Pembayaran (dari tabel transactions) -->
                <td class="px-4 py-4">
                  <span class="font-extrabold text-slate-900 block"><?= formatRupiah($order['total_amount']) ?></span>
                  <span class="text-[10px] text-slate-400">ID Transaksi #<?= (int)$order['id'] ?></span>
                </td>

                <!-- Quick Laundry Status Progression -->
                <td class="px-4 py-4 text-center">
                  <div class="flex flex-col items-center gap-1.5">
                    <span class="px-3 py-1 rounded-full text-xs font-bold inline-flex items-center gap-1.5 shadow-sm whitespace-nowrap
                      <?php if ($order['laundry_status'] === 'Sedang Diproses'): ?>
                        bg-amber-100 text-amber-800 border border-amber-200
                      <?php elseif ($order['laundry_status'] === 'Siap Diambil' || $order['laundry_status'] === 'Siap Diantar'): ?>
                        bg-emerald-100 text-emerald-800 border border-emerald-200
                      <?php else: ?>
                        bg-slate-100 text-slate-700 border border-slate-200
                      <?php endif; ?>
                    ">
                      <?php if ($order['laundry_status'] === 'Sedang Diproses'): ?>
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                      <?php elseif ($order['laundry_status'] === 'Siap Diambil' || $order['laundry_status'] === 'Siap Diantar'): ?>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                      <?php else: ?>
                        <i class="fa-solid fa-check text-[10px]"></i>
                      <?php endif; ?>
                      <?= htmlspecialchars($order['laundry_status']) ?>
                    </span>

                    <form action="<?= url('admin/order_action.php?action=next-status&id=' . $order['id']) ?>" method="POST" class="inline">
                      <button 
                        type="submit" 
                        class="text-[11px] font-semibold text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-2 py-0.5 rounded transition-colors whitespace-nowrap"
                        title="Klik untuk ubah ke status berikutnya"
                      >
                        <?php if ($order['laundry_status'] === 'Sedang Diproses'): ?>
                          ➔ Set <?= $order['pickup_method'] === 'Diantar Kurir' ? 'Siap Diantar' : 'Siap Diambil' ?>
                        <?php elseif ($order['laundry_status'] === 'Siap Diambil' || $order['laundry_status'] === 'Siap Diantar'): ?>
                          ➔ Set Selesai
                        <?php else: ?>
                          ➔ Ulangi Proses
                        <?php endif; ?>
                      </button>
                    </form>
                  </div>
                </td>

                <!-- Metode & Quick Payment Toggle -->
                <td class="px-4 py-4 text-center">
                  <?php
                    $methodMeta = paymentMethodMeta($order['payment_method'] ?? 'Tunai');
                    $statusMeta = paymentStatusMeta($order['payment_status'] ?? 'Belum Bayar');
                  ?>
                  <div class="flex flex-col items-center gap-1.5">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 inline-flex items-center gap-1 whitespace-nowrap">
                      <i class="fa-solid <?= $methodMeta['icon'] ?> text-[10px]"></i>
                      <?= htmlspecialchars($methodMeta['label']) ?>
                    </span>
                    <form action="<?= url('admin/order_action.php?action=toggle-payment&id=' . $order['id']) ?>" method="POST">
                      <button 
                        type="submit" 
                        class="px-3 py-1 rounded-full text-xs font-bold transition-all inline-flex items-center gap-1.5 shadow-sm whitespace-nowrap
                          <?= $order['payment_status'] === 'Sudah Bayar' ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-rose-500 hover:bg-rose-600 text-white' ?>"
                        title="Klik untuk ubah status pembayaran"
                      >
                        <i class="fa-solid <?= $statusMeta['icon'] ?> text-[11px]"></i>
                        <span><?= htmlspecialchars($order['payment_status'] ?? 'Belum Bayar') ?></span>
                      </button>
                    </form>
                    <?php if (!empty($order['paid_at'])): ?>
                      <span class="text-[9px] text-slate-400"><?= formatDateShort($order['paid_at']) ?></span>
                    <?php endif; ?>
                  </div>
                </td>

                <!-- WhatsApp & Actions -->
                <td class="px-5 py-4 text-right">
                  <div class="flex items-center justify-end gap-2">
                    <?php 
                      $cleanPhone = preg_replace('/[^0-9]/', '', $order['customer_phone'] ?? '');
                      if (strpos($cleanPhone, '0') === 0) {
                          $cleanPhone = '62' . substr($cleanPhone, 1);
                      }
                      $trackLink = url('track/' . $order['invoice_code']);
                      $expressTag = $isOrderExpress ? ' ⚡ [LAYANAN KILAT / EXPRESS]' : '';
                      $waReadyMsg = rawurlencode(
"*{$outlet['name']} - NOTIFIKASI CUCIAN SIAP*
-----------------------------------------
Halo Kak *{$order['customer_name']}*, cucian Anda di *{$outlet['name']}* sudah selesai, wangi, dan rapi! ✨{$expressTag}

📋 *Detail Nota:*
• No. Invoice: *{$order['invoice_code']}*
• Paket: {$order['service_name']} ({$order['weight']} kg / " . (int)$order['piece_count'] . " pcs)
• Total Pembayaran: *" . formatRupiah($order['total_amount']) . "*
• Metode Bayar: *{$methodMeta['label']}*
• Status Bayar: *{$order['payment_status']}*
• Status Cucian: *{$order['laundry_status']}*

" . ($order['pickup_method'] === 'Diantar Kurir' ? "🛵 Cucian akan segera dikirim kurir ke alamat Anda." : "🏠 Silakan diambil di outlet kami:\n{$outlet['address']}") . "

🔍 *Cek Nota Digital:*
{$trackLink}

Terima kasih telah mempercayakan pakaian Anda di *{$outlet['name']}*!"
                      );
                    ?>

                    <!-- Send WA Notification Button -->
                    <a 
                      href="https://wa.me/<?= $cleanPhone ?>?text=<?= $waReadyMsg ?>" 
                      target="_blank"
                      class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition-all inline-flex items-center gap-1.5 shadow-sm shadow-emerald-600/20"
                      title="Kirim Notifikasi WA ke Pelanggan"
                    >
                      <i class="fa-brands fa-whatsapp text-sm"></i>
                      <span>Kirim WA</span>
                    </a>

                    <!-- Delete Button -->
                    <form action="<?= url('admin/order_action.php?action=delete&id=' . $order['id']) ?>" method="POST" onsubmit="return confirm('Hapus pesanan <?= $order['invoice_code'] ?>?')" class="inline">
                      <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 transition-colors" title="Hapus">
                        <i class="fa-regular fa-trash-can text-sm"></i>
                      </button>
                    </form>
                  </div>
                </td>

              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards View -->
      <div class="block md:hidden divide-y divide-slate-100">
        <?php foreach ($orders as $order): ?>
          <?php $isOrderExpress = (!empty($order['is_express']) || !empty($order['service_is_express'])); ?>
          <div class="p-4 space-y-3 <?= $isOrderExpress ? 'bg-amber-50/20' : '' ?>">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-1.5">
                <a href="<?= url('track/' . $order['invoice_code']) ?>" class="font-mono font-bold text-blue-600 text-sm">
                  <?= htmlspecialchars($order['invoice_code']) ?>
                </a>
                <?php if ($isOrderExpress): ?>
                  <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-500 text-white">⚡ EXPRESS</span>
                <?php endif; ?>
              </div>
              <form action="<?= url('admin/order_action.php?action=toggle-payment&id=' . $order['id']) ?>" method="POST">
                <button type="submit" class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $order['payment_status'] === 'Sudah Bayar' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                  <?= htmlspecialchars($order['payment_status'] ?? 'Belum Bayar') ?>
                </button>
              </form>
            </div>

            <div>
              <div class="flex justify-between items-baseline">
                <span class="font-bold text-slate-900 text-base"><?= htmlspecialchars($order['customer_name']) ?></span>
                <span class="font-extrabold text-blue-700 text-base"><?= formatRupiah($order['total_amount']) ?></span>
              </div>
              <p class="text-xs text-slate-500 mt-0.5">
                <?= htmlspecialchars($order['customer_phone']) ?> • <?= htmlspecialchars($order['service_name']) ?> (<?= $order['weight'] ?> kg, <?= (int)$order['piece_count'] ?> pcs)
              </p>
              <?php $mobileMethod = paymentMethodMeta($order['payment_method'] ?? 'Tunai'); ?>
              <p class="text-[11px] text-slate-500 mt-1 inline-flex items-center gap-1.5 bg-slate-100 px-2 py-0.5 rounded-full font-semibold">
                <i class="fa-solid <?= $mobileMethod['icon'] ?>"></i> <?= htmlspecialchars($mobileMethod['label']) ?>
              </p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
              <span class="px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap <?= $order['laundry_status'] === 'Sedang Diproses' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?>">
                <?= htmlspecialchars($order['laundry_status']) ?>
              </span>
              <form action="<?= url('admin/order_action.php?action=next-status&id=' . $order['id']) ?>" method="POST">
                <button type="submit" class="text-xs font-bold text-blue-600 bg-blue-50 px-2.5 py-1 rounded-lg">
                  Next Status ➔
                </button>
              </form>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-slate-100">
              <span class="text-[11px] text-slate-400"><?= formatDateShort($order['created_at']) ?></span>
              <?php 
                $cleanPhoneMob = preg_replace('/[^0-9]/', '', $order['customer_phone'] ?? '');
                if (strpos($cleanPhoneMob, '0') === 0) {
                    $cleanPhoneMob = '62' . substr($cleanPhoneMob, 1);
                }
                $trackLinkMob = url('track/' . $order['invoice_code']);
                $waTextMob = rawurlencode("Halo Kak *{$order['customer_name']}*, cucian Anda di *{$outlet['name']}* ({$order['invoice_code']}) status: *{$order['laundry_status']}*. Total Pembayaran: " . formatRupiah($order['total_amount']) . " ({$order['payment_status']}). Lacak di: {$trackLinkMob}");
              ?>
              <div class="flex items-center gap-2">
                <a href="https://wa.me/<?= $cleanPhoneMob ?>?text=<?= $waTextMob ?>" target="_blank" class="px-3 py-1 bg-emerald-600 text-white rounded-lg text-xs font-bold flex items-center gap-1">
                  <i class="fa-brands fa-whatsapp"></i> WA
                </a>
                <a href="<?= url('track/' . $order['invoice_code']) ?>" class="px-3 py-1 bg-slate-100 text-slate-700 rounded-lg text-xs font-bold">
                  Detail
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    <?php endif; ?>

  </div>

</div>

<!-- MODAL: Tambah Pesanan Baru -->
<div id="newOrderModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
  <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-100 my-8 transition-all">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center">
          <i class="fa-solid fa-cart-plus"></i>
        </div>
        <h3 class="text-lg sm:text-xl font-bold text-slate-900">Buat Nota Cucian Baru</h3>
      </div>
      <button onclick="closeNewOrderModal()" class="text-slate-400 hover:text-slate-600 p-1">
        <i class="fa-solid fa-xmark text-lg"></i>
      </button>
    </div>

    <form action="<?= url('admin/order_action.php?action=create') ?>" method="POST" id="newOrderForm" class="mt-5 space-y-4">
      
      <!-- Customer Type Selector: Tab -->
      <div>
        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Tipe Pelanggan</label>
        <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl">
          <button type="button" id="tabNewCustomer" onclick="selectCustomerTab('new')" class="py-2 text-xs font-bold rounded-lg transition-all bg-white text-blue-700 shadow-sm">
            + Pelanggan Baru
          </button>
          <button type="button" id="tabExistingCustomer" onclick="selectCustomerTab('existing')" class="py-2 text-xs font-bold rounded-lg transition-all text-slate-600 hover:text-slate-900">
            Pelanggan Terdaftar
          </button>
        </div>
        <input type="hidden" name="customer_type" id="customer_type" value="new">
      </div>

      <!-- New Customer Fields -->
      <div id="newCustomerFields" class="space-y-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap Pelanggan *</label>
          <input type="text" name="customer_name" id="customer_name" placeholder="Misal: Bu Endang" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp / HP *</label>
          <input type="tel" name="customer_phone" id="customer_phone" placeholder="Misal: 081227800060" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Alamat (Untuk Antar Kurir)</label>
          <textarea name="customer_address" id="customer_address" rows="2" placeholder="Desa Karangsentul, RT 02/01, Padamara..." class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white"></textarea>
        </div>
      </div>

      <!-- Existing Customer Dropdown -->
      <div id="existingCustomerFields" class="space-y-3 hidden">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Pelanggan Terdaftar</label>
          <select name="existing_customer_id" id="existing_customer_id" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
            <option value="">-- Pilih Pelanggan --</option>
            <?php foreach ($customers as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Service Selection & Weight + Piece Count -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
        <div class="sm:col-span-1">
          <label class="block text-xs font-bold text-slate-700 mb-1">Layanan / Paket *</label>
          <select name="service_id" id="service_id" required onchange="calculateTotal()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white font-medium">
            <?php foreach ($services as $s): ?>
              <option value="<?= $s['id'] ?>" data-price="<?= $s['price_per_unit'] ?>" data-unit="<?= htmlspecialchars($s['unit_type']) ?>" data-express="<?= $s['is_express'] ?>">
                <?= $s['is_express'] ? '⚡ [EXPRESS] ' : '' ?><?= htmlspecialchars($s['name']) ?> (<?= formatRupiah($s['price_per_unit']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Berat (Kg) *</label>
          <input type="number" step="0.1" min="0.1" name="weight" id="weight" value="1.0" required oninput="calculateTotal()" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white font-bold">
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Total Item (Pcs) <span class="text-rose-500">*</span></label>
          <input type="number" min="1" step="1" name="piece_count" id="piece_count" placeholder="Wajib, misal: 12" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
          <p class="text-[10px] text-slate-400 mt-1"><i class="fa-solid fa-shirt"></i> Hitung total item/helai pakaian.</p>
        </div>
      </div>

      <!-- Pickup Method -->
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pengambilan</label>
        <select name="pickup_method" id="pickup_method" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
          <option value="Ambil Sendiri">🏠 Ambil Sendiri (di Outlet)</option>
          <option value="Diantar Kurir">Diantar Kurir</option>
        </select>
      </div>

      <!-- Metode Pembayaran -->
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pembayaran <span class="text-rose-500">*</span></label>
        <div class="grid grid-cols-2 gap-2">
          <?php foreach ($paymentMethods as $methodKey => $methodMeta): ?>
            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:border-blue-400 hover:bg-blue-50/40 transition-all has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 has-[:checked]:ring-2 has-[:checked]:ring-blue-100">
              <input type="radio" name="payment_method" value="<?= htmlspecialchars($methodKey) ?>" class="accent-blue-600" <?= $methodKey === 'Tunai' ? 'checked' : '' ?> onchange="updatePaymentMethodInfo()">
              <span class="text-xs font-bold text-slate-700 leading-tight"><?= htmlspecialchars($methodMeta['short']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
        <p id="payment-method-info" class="text-[11px] text-slate-500 mt-1.5">Bayar langsung di outlet Kartika Laundry</p>
      </div>

      <!-- Status Pembayaran -->
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Status Pembayaran</label>
        <select name="payment_status" id="payment_status" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
          <option value="Belum Bayar">Belum Bayar (Bayar Saat Ambil)</option>
          <option value="Sudah Bayar">Sudah Bayar</option>
        </select>
      </div>

      <!-- Notes -->
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Pakaian / Parfum (Opsional)</label>
        <input type="text" name="notes" placeholder="Contoh: Pisahkan pakaian luntur / pewangi lavender" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
      </div>

      <!-- Calculation Display Banner -->
      <div class="p-4 rounded-2xl bg-blue-50/80 border border-blue-200/80 flex items-center justify-between">
        <div>
          <span class="text-xs text-blue-700 font-bold uppercase tracking-wider block">Total Pembayaran</span>
          <span class="text-xs text-slate-500" id="calculation-desc">-</span>
        </div>
        <div class="text-right">
          <span class="text-xl sm:text-2xl font-black text-blue-700 font-mono" id="calculated-total">Rp 0</span>
        </div>
      </div>

      <!-- Submit Button -->
      <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
        <button type="button" onclick="closeNewOrderModal()" class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
          Batal
        </button>
        <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white rounded-xl text-xs sm:text-sm font-bold shadow-md shadow-blue-500/30 transition-all flex items-center gap-2">
          <i class="fa-solid fa-check"></i>
          <span>Simpan & Buat Nota</span>
        </button>
      </div>

    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
