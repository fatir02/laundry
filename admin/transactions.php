<?php
/**
 * Manajemen Transaksi & Pembayaran - KARTIKA LAUNDRY
 * Halaman khusus tabel ke-4: transactions
 */
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$search        = trim($_GET['search'] ?? '');
$paymentStatus = $_GET['payment_status'] ?? 'all';
$paymentMethod = $_GET['payment_method'] ?? 'all';

$sql = "
    SELECT
        t.*,
        o.laundry_status,
        o.weight,
        o.piece_count,
        o.pickup_method,
        o.notes,
        o.created_at AS order_created_at,
        c.name AS customer_name,
        c.phone AS customer_phone,
        s.name AS service_name,
        s.unit_type
    FROM transactions t
    JOIN orders o ON o.id = t.order_id
    JOIN customers c ON c.id = o.customer_id
    JOIN services s ON s.id = o.service_id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (UPPER(t.invoice_code) LIKE ? OR UPPER(c.name) LIKE ? OR c.phone LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($paymentStatus !== 'all') {
    $sql .= " AND t.payment_status = ?";
    $params[] = $paymentStatus;
}

if ($paymentMethod !== 'all') {
    $sql .= " AND t.payment_method = ?";
    $params[] = $paymentMethod;
}

$sql .= " ORDER BY t.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$stats = [
    'total'   => (int)$pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn(),
    'paid'    => (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE payment_status = 'Sudah Bayar'")->fetchColumn(),
    'unpaid'  => (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE payment_status = 'Belum Bayar'")->fetchColumn(),
    'gross'   => (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM transactions")->fetchColumn(),
];

$methodSummary = $pdo->query("
    SELECT payment_method, COUNT(*) AS jumlah, COALESCE(SUM(total_amount), 0) AS total
    FROM transactions
    GROUP BY payment_method
    ORDER BY total DESC
")->fetchAll();

$title = 'Manajemen Transaksi';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

  <!-- Header -->
  <div class="flex flex-wrap items-center justify-between gap-4 pb-2 border-b border-slate-200">
    <div>
      <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Manajemen Transaksi</h1>
      <p class="text-slate-500 text-xs sm:text-sm mt-0.5">
        Data pembayaran pelanggan Kartika Laundry
      </p>
    </div>

    <div class="flex items-center gap-2.5">
      <a href="<?= url('admin/orders') ?>" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm transition-all">
        Kelola Pesanan
      </a>
      <a href="<?= url('admin/reports') ?>" class="bg-slate-900 hover:bg-slate-800 text-white px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm transition-all">
        Rekap Penjualan
      </a>
    </div>
  </div>

  <!-- Summary Cards -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-slate-100 p-5 rounded-2xl border border-slate-300 shadow-sm">
      <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider block mb-1">Total Transaksi</span>
      <p class="text-2xl sm:text-3xl font-extrabold text-slate-800"><?= $stats['total'] ?> <span class="text-sm font-normal text-slate-500">nota</span></p>
      <p class="text-[11px] text-slate-400 mt-1">Total nilai <?= formatRupiah($stats['gross']) ?></p>
    </div>

    <div class="bg-emerald-100 p-5 rounded-2xl border border-emerald-200 shadow-sm">
      <span class="text-slate-800 text-xs font-semibold uppercase tracking-wider block mb-1">Sudah Bayar</span>
      <p class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight"><?= formatRupiah($stats['paid']) ?></p>
      <p class="text-[11px] text-slate-600 mt-1">Pembayaran diterima</p>
    </div>

    <div class="bg-rose-100 p-5 rounded-2xl border border-rose-200 shadow-sm">
      <span class="text-slate-800 text-xs font-semibold uppercase tracking-wider block mb-1">Belum Bayar</span>
      <p class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight"><?= formatRupiah($stats['unpaid']) ?></p>
      <p class="text-[11px] text-slate-600 mt-1">Piutang pelanggan</p>
    </div>

    <div class="bg-slate-100 p-5 rounded-2xl border border-slate-300 shadow-sm">
      <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider block mb-1">Metode Terpakai</span>
      <div class="flex flex-wrap gap-1.5 mt-2">
        <?php foreach ($methodSummary as $ms): ?>
          <?php $mm = paymentMethodMeta($ms['payment_method']); ?>
          <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
            <?= htmlspecialchars($mm['short']) ?>: <?= (int)$ms['jumlah'] ?>
          </span>
        <?php endforeach; ?>
        <?php if (empty($methodSummary)): ?>
          <span class="text-xs text-slate-400">Belum ada transaksi</span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Filter -->
  <div class="bg-slate-100/80 p-4 sm:p-5 rounded-2xl border border-slate-300/80 shadow-sm">
    <form action="<?= url('admin/transactions') ?>" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
      <div class="lg:col-span-5 relative">
        <input
          type="text"
          name="search"
          value="<?= htmlspecialchars($search) ?>"
          placeholder="Cari invoice, pelanggan, no. HP..."
          class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all"
        >
      </div>

      <div class="lg:col-span-3">
        <select name="payment_method" onchange="this.form.submit()" class="w-full px-3 py-2.5 bg-white border border-slate-300 rounded-xl text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
          <option value="all" <?= $paymentMethod === 'all' ? 'selected' : '' ?>>Semua Metode Bayar</option>
          <?php foreach ($paymentMethods as $methodKey => $methodMeta): ?>
            <option value="<?= htmlspecialchars($methodKey) ?>" <?= $paymentMethod === $methodKey ? 'selected' : '' ?>>
              <?= htmlspecialchars($methodMeta['label']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-3">
        <select name="payment_status" onchange="this.form.submit()" class="w-full px-3 py-2.5 bg-white border border-slate-300 rounded-xl text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
          <option value="all" <?= $paymentStatus === 'all' ? 'selected' : '' ?>>Semua Status Bayar</option>
          <?php foreach ($paymentStatuses as $statusKey => $statusMeta): ?>
            <option value="<?= htmlspecialchars($statusKey) ?>" <?= $paymentStatus === $statusKey ? 'selected' : '' ?>>
              <?= htmlspecialchars($statusMeta['label']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-1 flex gap-2">
        <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white py-2.5 rounded-xl text-sm font-semibold transition-colors" title="Terapkan Filter">
          Filter
        </button>
        <?php if ($search || $paymentStatus !== 'all' || $paymentMethod !== 'all'): ?>
          <a href="<?= url('admin/transactions') ?>" class="px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-sm transition-colors" title="Reset Filter">
            Reset
          </a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Transaction Table -->
  <div class="bg-white rounded-2xl border border-slate-300/80 shadow-sm overflow-hidden">
    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
      <div class="flex flex-wrap items-center gap-2 text-base sm:text-lg font-bold text-slate-800">
        <span>Daftar Transaksi Pembayaran</span>
        <span class="text-xs bg-slate-100 text-slate-600 font-normal px-2 py-0.5 rounded-full"><?= count($transactions) ?> transaksi</span>
      </div>
    </div>

    <?php if (empty($transactions)): ?>
      <div class="py-16 text-center text-slate-400">
        <i class="fa-solid fa-folder-open text-4xl mb-3"></i>
        <p class="text-base font-semibold text-slate-600">Tidak ada data transaksi yang sesuai</p>
        <p class="text-xs mt-1">Coba ubah kata kunci atau filter.</p>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm md:text-base">
          <thead class="bg-slate-100 text-slate-600 font-bold uppercase text-xs tracking-wider border-b border-slate-300">
            <tr>
              <th class="px-5 py-3.5">Invoice & Tanggal</th>
              <th class="px-4 py-3.5">Pelanggan</th>
              <th class="px-4 py-3.5">Layanan & Item</th>
              <th class="px-4 py-3.5">Total Pembayaran</th>
              <th class="px-4 py-3.5">Metode Bayar</th>
              <th class="px-4 py-3.5 text-center">Status</th>
              <th class="px-5 py-3.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <?php foreach ($transactions as $trx): ?>
              <?php
                $trxMethod = paymentMethodMeta($trx['payment_method']);
                $trxStatus = paymentStatusMeta($trx['payment_status']);
              ?>
              <tr class="odd:bg-white even:bg-slate-50/70 hover:bg-slate-100 transition-colors">
                <td class="px-5 py-4">
                  <a href="<?= url('track/' . $trx['invoice_code']) ?>" target="_blank" class="font-mono font-bold text-blue-600 hover:text-blue-800">
                    <?= htmlspecialchars($trx['invoice_code']) ?>
                  </a>
                  <span class="text-xs text-slate-400 block mt-0.5"><?= formatDateIndo($trx['created_at']) ?></span>
                </td>

                <td class="px-4 py-4">
                  <span class="font-bold text-slate-800 block"><?= htmlspecialchars($trx['customer_name']) ?></span>
                  <span class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                    <i class="fa-solid fa-phone text-[10px]"></i> <?= htmlspecialchars($trx['customer_phone']) ?>
                  </span>
                </td>

                <td class="px-4 py-4">
                  <span class="font-semibold text-slate-700 block"><?= htmlspecialchars($trx['service_name']) ?></span>
                  <div class="flex items-center gap-1.5 mt-1 text-xs sm:text-sm text-slate-500">
                    <span class="font-medium"><?= $trx['weight'] ?> kg</span>
                    <span>•</span>
                    <span><?= (int)$trx['piece_count'] ?> pcs</span>
                  </div>
                </td>

                <td class="px-4 py-4">
                  <span class="font-extrabold text-slate-900 text-base block"><?= formatRupiah($trx['total_amount']) ?></span>
                  <span class="text-[10px] text-slate-400">TRX #<?= (int)$trx['id'] ?></span>
                </td>

                <td class="px-4 py-4">
                  <form action="<?= url('admin/order_action.php?action=update-payment-method&id=' . $trx['order_id'] . '&redirect=transactions') ?>" method="POST" class="flex items-center gap-1.5">
                    <select name="payment_method" onchange="this.form.submit()" class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                      <?php foreach ($paymentMethods as $methodKey => $methodMeta): ?>
                        <option value="<?= htmlspecialchars($methodKey) ?>" <?= $trx['payment_method'] === $methodKey ? 'selected' : '' ?>>
                          <?= htmlspecialchars($methodMeta['short']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="px-2 py-1 bg-blue-600 text-white rounded-lg text-xs font-semibold">Simpan</button></noscript>
                  </form>
                </td>

                <td class="px-4 py-4 text-center">
                  <form action="<?= url('admin/order_action.php?action=toggle-payment&id=' . $trx['order_id'] . '&redirect=transactions') ?>" method="POST">
                    <button type="submit" class="px-3 py-1 rounded-full text-xs sm:text-sm font-semibold transition-all inline-block <?= $trx['payment_status'] === 'Sudah Bayar' ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-rose-100 text-rose-800 hover:bg-rose-200' ?>" title="Klik untuk ubah status pembayaran">
                      <span><?= htmlspecialchars($trx['payment_status']) ?></span>
                    </button>
                  </form>
                  <?php if (!empty($trx['paid_at'])): ?>
                    <span class="text-[10px] text-slate-400 block mt-1"><?= formatDateShort($trx['paid_at']) ?></span>
                  <?php endif; ?>
                </td>

                <td class="px-5 py-4 text-right">
                  <div class="flex items-center justify-end gap-2">
                    <a href="<?= url('track/' . $trx['invoice_code']) ?>" target="_blank" class="px-2.5 py-1 text-xs sm:text-sm text-blue-600 hover:bg-blue-50 rounded-lg transition-colors font-medium" title="Lihat Nota">
                      Lihat
                    </a>
                    <form action="<?= url('admin/order_action.php?action=delete&id=' . $trx['order_id'] . '&redirect=transactions') ?>" method="POST" onsubmit="return confirm('Hapus transaksi <?= $trx['invoice_code'] ?>?')" class="inline">
                      <button type="submit" class="px-2.5 py-1 text-xs sm:text-sm text-rose-600 hover:bg-rose-50 rounded-lg transition-colors font-medium" title="Hapus">
                        Hapus
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
