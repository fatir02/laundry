<?php
/**
 * Lacak Status Cucian Publik - KARTIKA LAUNDRY
 */
require_once __DIR__ . '/config/database.php';

$searchQuery = trim($_GET['invoice'] ?? ($invoice_code ?? ''));
$order = null;
$errorMessage = null;

if ($searchQuery !== '') {
    $invoiceCode = strtoupper($searchQuery);
    $stmt = $pdo->prepare("
        SELECT 
            o.*,
            c.name AS customer_name,
            c.phone AS customer_phone,
            c.address AS customer_address,
            s.name AS service_name,
            s.price_per_unit,
            s.unit_type,
            s.estimated_days,
            s.is_express AS service_is_express,
            COALESCE(t.total_amount, 0) AS total_amount,
            COALESCE(t.payment_method, 'Tunai') AS payment_method,
            COALESCE(t.payment_status, 'Belum Bayar') AS payment_status,
            t.paid_at
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        JOIN services s ON o.service_id = s.id
        LEFT JOIN transactions t ON t.order_id = o.id
        WHERE UPPER(o.invoice_code) = ?
    ");
    $stmt->execute([$invoiceCode]);
    $order = $stmt->fetch();

    if (!$order) {
        $errorMessage = "Invoice dengan kode \"{$invoiceCode}\" tidak ditemukan. Silakan periksa kembali nomor nota cucian Anda.";
    }
}

$title = 'Lacak Status Cucian';
require_once __DIR__ . '/partials/header.php';
?>

<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8">

  <!-- Header Banner / Search Box -->
  <div class="text-center mb-8 no-print track-header">
    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold tracking-wide mb-3">
      Live Tracking <?= htmlspecialchars($outlet['name']) ?>
    </div>
    <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">Lacak Status Cucian Anda</h1>
    <p class="text-slate-600 mt-2 text-xs sm:text-sm max-w-lg mx-auto">
      Masukkan nomor nota / invoice Anda untuk melihat proses cuci, setrika, atau kesiapan pengambilan.
    </p>

    <!-- Search Form -->
    <form action="<?= url('track') ?>" method="GET" class="mt-6 max-w-xl mx-auto">
      <div class="relative flex items-center shadow-lg shadow-blue-900/5 rounded-2xl overflow-hidden border border-slate-200 focus-within:border-blue-500 focus-within:ring-4 focus-within:ring-blue-100 bg-white transition-all">
        <div class="pl-4 text-slate-400">
          <i class="fa-solid fa-receipt text-lg"></i>
        </div>
        <input 
          type="text" 
          name="invoice" 
          value="<?= htmlspecialchars($searchQuery) ?>" 
          placeholder="Contoh: KLND2609142568" 
          required
          class="w-full px-4 py-4 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none font-mono tracking-wider font-semibold uppercase"
        >
        <button 
          type="submit" 
          class="bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-semibold px-6 py-4 transition-all flex items-center gap-2 text-xs sm:text-sm shrink-0"
        >
          <span>Lacak</span>
          <i class="fa-solid fa-arrow-right text-xs"></i>
        </button>
      </div>
    </form>
  </div>

  <!-- Error Alert -->
  <?php if ($errorMessage): ?>
    <div class="mb-8 p-4 sm:p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start gap-3 shadow-sm animate-shake no-print">
      <div class="w-8 h-8 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
        <i class="fa-solid fa-triangle-exclamation"></i>
      </div>
      <div>
        <h4 class="font-bold text-sm sm:text-base">Nota Tidak Ditemukan</h4>
        <p class="text-xs sm:text-sm text-rose-700 mt-1"><?= htmlspecialchars($errorMessage) ?></p>
      </div>
    </div>
  <?php endif; ?>

  <!-- Order Receipt Card -->
  <?php if ($order): ?>
    <?php $payMeta = paymentMethodMeta($order['payment_method']); ?>
    <div id="receipt-card" class="bg-white rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/50 overflow-hidden transition-all">
      
      <!-- Card Header / Status Banner (Interaktif Web) -->
      <div id="status-tracker" class="p-6 sm:p-8 
        <?php if ($order['laundry_status'] === 'Sedang Diproses'): ?>
          bg-gradient-to-br from-amber-500 via-amber-600 to-amber-700 text-white
        <?php elseif ($order['laundry_status'] === 'Siap Diambil' || $order['laundry_status'] === 'Siap Diantar'): ?>
          bg-gradient-to-br from-emerald-500 via-emerald-600 to-teal-700 text-white
        <?php elseif ($order['laundry_status'] === 'Selesai'): ?>
          bg-gradient-to-br from-slate-600 via-slate-700 to-slate-800 text-white
        <?php endif; ?>
      ">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center text-2xl shadow-inner">
              <?php if ($order['laundry_status'] === 'Sedang Diproses'): ?>
                <i class="fa-solid fa-spinner fa-spin"></i>
              <?php elseif ($order['laundry_status'] === 'Siap Diambil'): ?>
                <i class="fa-solid fa-bag-shopping"></i>
              <?php elseif ($order['laundry_status'] === 'Siap Diantar'): ?>
                <i class="fa-solid fa-truck-fast"></i>
              <?php else: ?>
                <i class="fa-solid fa-circle-check"></i>
              <?php endif; ?>
            </div>
            <div>
              <div class="flex items-center gap-2">
                <p class="text-xs font-semibold tracking-wider uppercase opacity-80">Status Cucian Anda</p>
                <?php if (!empty($order['is_express']) || !empty($order['service_is_express'])): ?>
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-400 text-amber-950 font-black text-[11px] shadow-sm">
                    <i class="fa-solid fa-bolt text-amber-900"></i> KILAT EXPRESS
                  </span>
                <?php endif; ?>
              </div>
              <h2 class="text-2xl sm:text-3xl font-black tracking-tight"><?= htmlspecialchars($order['laundry_status']) ?></h2>
            </div>
          </div>

          <!-- Payment Pill Badge -->
          <div class="px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-bold flex items-center gap-1.5 shadow-sm
            <?= $order['payment_status'] === 'Sudah Bayar' ? 'bg-white text-emerald-700' : 'bg-rose-500 text-white animate-pulse' ?>">
            <i class="fa-solid <?= $order['payment_status'] === 'Sudah Bayar' ? 'fa-circle-check' : 'fa-clock' ?>"></i>
            <span><?= htmlspecialchars($order['payment_status']) ?></span>
          </div>
        </div>

        <!-- Visual Step Tracker -->
        <div class="mt-6 pt-6 border-t border-white/20">
          <div class="grid grid-cols-3 gap-2 text-center text-xs">
            
            <div class="flex flex-col items-center">
              <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold mb-1 shadow-md
                <?= $order['laundry_status'] === 'Sedang Diproses' ? 'bg-white text-amber-700 ring-4 ring-white/30' : 'bg-white/30 text-white' ?>">
                1
              </div>
              <span class="font-semibold <?= $order['laundry_status'] === 'Sedang Diproses' ? 'opacity-100 font-bold' : 'opacity-80' ?>">Dicuci / Diproses</span>
            </div>

            <div class="flex flex-col items-center">
              <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold mb-1 shadow-md
                <?= ($order['laundry_status'] === 'Siap Diambil' || $order['laundry_status'] === 'Siap Diantar') ? 'bg-white text-emerald-700 ring-4 ring-white/30' : ($order['laundry_status'] === 'Selesai' ? 'bg-emerald-400 text-slate-900' : 'bg-white/20 text-white/60') ?>">
                2
              </div>
              <span class="font-semibold <?= ($order['laundry_status'] === 'Siap Diambil' || $order['laundry_status'] === 'Siap Diantar') ? 'opacity-100 font-bold' : 'opacity-80' ?>">
                <?= $order['pickup_method'] === 'Diantar Kurir' ? 'Siap Diantar' : 'Siap Diambil' ?>
              </span>
            </div>

            <div class="flex flex-col items-center">
              <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold mb-1 shadow-md
                <?= $order['laundry_status'] === 'Selesai' ? 'bg-white text-slate-800 ring-4 ring-white/30' : 'bg-white/20 text-white/60' ?>">
                3
              </div>
              <span class="font-semibold <?= $order['laundry_status'] === 'Selesai' ? 'opacity-100 font-bold' : 'opacity-80' ?>">Selesai / Diambil</span>
            </div>

          </div>
        </div>

        <!-- Estimated Finish Banner -->
        <?php if ($order['laundry_status'] === 'Sedang Diproses' && !empty($order['estimated_finish_at'])): ?>
          <div class="mt-5 p-3 rounded-xl bg-black/20 backdrop-blur-sm flex items-center gap-2.5 text-xs sm:text-sm">
            <i class="fa-regular fa-clock text-amber-200"></i>
            <span>Estimasi Siap Ambil: <strong><?= formatDateIndo($order['estimated_finish_at']) ?></strong></span>
          </div>
        <?php endif; ?>
      </div>

      <!-- Receipt Body -->
      <div class="receipt-body p-6 sm:p-8 space-y-6">
        
        <!-- Brand / Logo Outlet -->
        <div class="flex items-center gap-3.5 pb-4 border-b border-slate-100">
          <img src="<?= asset('images/kartika-logo.png') ?>" alt="Logo Kartika Laundry" class="receipt-brand-logo h-14 sm:h-16 w-auto object-contain rounded-xl p-1 border border-slate-200/80 bg-white shadow-sm">
          <div>
            <p class="font-black text-slate-900 tracking-tight text-base sm:text-lg"><?= htmlspecialchars($outlet['name']) ?></p>
            <p class="text-xs text-slate-500"><?= htmlspecialchars($outlet['tagline']) ?></p>
            <p class="text-[10px] sm:text-[11px] text-slate-400 flex items-center gap-1 mt-0.5"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($outlet['address']) ?></p>
          </div>
        </div>

        <!-- Invoice & Date Info -->
        <div class="flex flex-wrap items-center justify-between pb-6 border-b border-slate-100 gap-3">
          <div>
            <span class="text-xs text-slate-400 uppercase tracking-wider font-semibold">Nomor Nota / Invoice</span>
            <div class="flex items-center gap-2 mt-0.5">
              <h3 class="text-lg sm:text-xl font-mono font-bold text-slate-900"><?= htmlspecialchars($order['invoice_code']) ?></h3>
              <button onclick="copyToClipboard('<?= htmlspecialchars($order['invoice_code']) ?>', 'Nomor invoice disalin!')" class="text-slate-400 hover:text-blue-600 p-1 transition-colors no-print" title="Salin Invoice">
                <i class="fa-regular fa-copy"></i>
              </button>
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border <?= $order['payment_status'] === 'Sudah Bayar' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' ?>">
                <?= htmlspecialchars($order['payment_status']) ?>
              </span>
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                <?= htmlspecialchars($order['laundry_status']) ?>
              </span>
            </div>
          </div>
          <div class="text-left sm:text-right">
            <span class="text-xs text-slate-400 uppercase tracking-wider font-semibold">Waktu Masuk Cucian</span>
            <p class="text-sm font-medium text-slate-700 mt-0.5"><?= formatDateIndo($order['created_at']) ?></p>
            <?php if (!empty($order['estimated_finish_at'])): ?>
              <p class="text-xs text-slate-500 mt-0.5">Estimasi Siap: <strong><?= formatDateIndo($order['estimated_finish_at']) ?></strong></p>
            <?php endif; ?>
          </div>
        </div>

        <!-- Customer & Delivery Info Grid -->
        <div class="customer-delivery-grid grid grid-cols-1 md:grid-cols-2 gap-4 pb-4 border-b border-slate-100">
          <!-- Customer Details -->
          <div class="bg-slate-50 p-4 sm:p-5 rounded-2xl border border-slate-100">
            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider flex items-center gap-2 mb-3">
              <i class="fa-solid fa-user text-blue-600"></i> Pelanggan
            </h4>
            <div class="space-y-1.5 text-sm">
              <p class="font-bold text-slate-900 text-base"><?= htmlspecialchars($order['customer_name']) ?></p>
              <p class="text-slate-600 flex items-center gap-2 text-xs">
                <i class="fa-solid fa-phone text-xs text-slate-400"></i> <?= htmlspecialchars($order['customer_phone']) ?>
              </p>
              <p class="text-slate-600 text-xs flex items-start gap-2 pt-1">
                <i class="fa-solid fa-location-dot text-xs text-slate-400 mt-0.5"></i> <?= htmlspecialchars($order['customer_address'] ?: 'Karangsentul / Sekitar Padamara') ?>
              </p>
            </div>
          </div>

          <!-- Pickup / Delivery Details -->
          <div class="bg-slate-50 p-4 sm:p-5 rounded-2xl border border-slate-100">
            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider flex items-center gap-2 mb-3">
              <i class="fa-solid fa-truck-ramp-box text-blue-600"></i> Pengambilan & Outlet
            </h4>
            <div class="space-y-2 text-sm">
              <div class="inline-flex items-center gap-2 px-3 py-1 rounded-lg text-xs font-bold
                <?= $order['pickup_method'] === 'Diantar Kurir' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800' ?>">
                <i class="fa-solid <?= $order['pickup_method'] === 'Diantar Kurir' ? 'fa-motorcycle' : 'fa-store' ?>"></i>
                <span><?= htmlspecialchars($order['pickup_method']) ?></span>
              </div>
              <p class="text-xs text-slate-500 leading-relaxed">
                <?php if ($order['pickup_method'] === 'Diantar Kurir'): ?>
                  Cucian akan diantar ke alamat Anda setelah status menjadi <strong>Siap Diantar</strong>.
                <?php else: ?>
                  Silakan ambil cucian di outlet <strong><?= htmlspecialchars($outlet['name']) ?></strong> (<?= htmlspecialchars($outlet['address']) ?>).
                <?php endif; ?>
              </p>
              <?php if (!empty($order['notes'])): ?>
                <div class="pt-2 border-t border-slate-200/60 text-xs text-slate-600">
                  <span class="font-semibold text-slate-700">Catatan:</span> <?= htmlspecialchars($order['notes']) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Laundry Breakdown Table -->
        <div class="space-y-3">
          <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rincian Paket & Biaya</h4>
          
          <div class="breakdown-card bg-slate-50 rounded-2xl p-4 sm:p-5 border border-slate-100">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200">
              <div>
                <div class="flex items-center gap-2">
                  <span class="font-bold text-slate-800 text-sm sm:text-base"><?= htmlspecialchars($order['service_name']) ?></span>
                  <?php if (!empty($order['is_express']) || !empty($order['service_is_express'])): ?>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-300">
                      <i class="fa-solid fa-bolt text-amber-600"></i> Prioritas Express
                    </span>
                  <?php endif; ?>
                </div>
                <p class="text-xs text-slate-500"><?= formatRupiah($order['price_per_unit']) ?> / <?= htmlspecialchars($order['unit_type'] ?? 'kg') ?></p>
              </div>
              <div class="text-right">
                <span class="font-bold text-slate-800 text-sm sm:text-base"><i class="fa-solid fa-scale-balanced text-xs text-slate-400"></i> <?= $order['weight'] ?> kg</span>
                <p class="text-xs text-slate-500 font-semibold"><i class="fa-solid fa-shirt text-[10px]"></i> <?= (int)$order['piece_count'] ?> potong baju</p>
              </div>
            </div>

            <div class="flex items-center justify-between pt-3 text-base sm:text-lg">
              <div>
                <span class="font-bold text-slate-700">Total Pembayaran</span>
                <p class="text-[11px] text-slate-400">
                  <?= $order['payment_status'] === 'Sudah Bayar' ? 'Sudah Bayar' : 'Belum Bayar (bayar saat ambil / scan QRIS)' ?>
                </p>
              </div>
              <span class="font-extrabold text-blue-700 text-xl"><?= formatRupiah($order['total_amount']) ?></span>
            </div>
          </div>
        </div>

        <!-- Metode Pembayaran -->
        <div class="payment-card p-5 sm:p-6 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <span class="text-slate-900 font-bold text-sm sm:text-base">Metode Pembayaran</span>
              <p class="text-xs text-slate-500 mt-0.5">
                <?php if ($order['payment_status'] === 'Sudah Bayar'): ?>
                  Status pembayaran telah lunas (<?= htmlspecialchars($order['payment_method']) ?>)
                <?php else: ?>
                  <?= $order['payment_method'] === 'QRIS' ? 'Scan QRIS untuk pembayaran non-tunai di kasir' : 'Pembayaran tunai langsung di kasir' ?>
                <?php endif; ?>
              </p>
            </div>
            <span class="text-xs font-semibold px-3 py-1 rounded-full <?= $order['payment_status'] === 'Sudah Bayar' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
              <?= htmlspecialchars($order['payment_status']) ?>
            </span>
          </div>

          <?php if ($order['payment_status'] === 'Sudah Bayar'): ?>
            <!-- Jika Sudah Bayar: QRIS tidak dimasukkan lagi ke nota, tampilkan Bukti Lunas -->
            <div class="bg-white p-4 rounded-xl border border-emerald-200 bg-emerald-50/40 flex items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-lg shrink-0">
                  <i class="fa-solid fa-check"></i>
                </div>
                <div>
                  <p class="font-bold text-slate-900 text-sm">
                    <?= $order['payment_method'] === 'QRIS' ? 'Pembayaran QRIS Berhasil (Lunas)' : 'Pembayaran Tunai Diterima (Lunas)' ?>
                  </p>
                  <p class="text-xs text-slate-500 mt-0.5">
                    <?= $order['payment_method'] === 'QRIS' 
                      ? 'Transaksi telah diverifikasi dan lunas via QRIS Kartika Laundry.' 
                      : 'Pembayaran tunai telah diterima langsung di kasir outlet ' . htmlspecialchars($outlet['name']) . '.' ?>
                  </p>
                </div>
              </div>
              <span class="px-3.5 py-1 bg-emerald-600 text-white font-extrabold text-xs rounded-full uppercase tracking-wider shrink-0 shadow-sm">
                LUNAS
              </span>
            </div>
          <?php else: ?>
            <!-- Jika Belum Bayar: Tampilkan instruksi pembayaran & QRIS -->
            <?php if ($order['payment_method'] === 'QRIS'): ?>
              <div class="flex flex-col items-center justify-center pt-1 print-qris-container">
                <div class="print-qris-card w-full max-w-[340px] rounded-2xl overflow-hidden shadow-sm border border-slate-200 bg-white">
                  <img src="<?= asset($qrisInfo['image']) ?>" alt="QRIS Kartika Laundry" class="w-full block">
                </div>
                <p class="text-[11px] text-slate-400 mt-2 text-center print-hide">Scan QRIS dari Mobile Banking atau E-Wallet apa saja</p>
              </div>
            <?php else: ?>
              <div class="bg-white p-4 rounded-xl border border-slate-200">
                <p class="font-bold text-slate-900 text-sm">Tunai di Kasir</p>
                <p class="text-xs text-slate-500 mt-1">Pembayaran tunai dapat dilakukan langsung di kasir outlet <?= htmlspecialchars($outlet['name']) ?> saat penyerahan atau pengambilan cucian.</p>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <!-- Receipt Print Footer Note -->
        <div class="text-center pt-2 text-[10px] text-slate-400 border-t border-slate-100 mt-3">
          <p>Terima kasih telah mencuci di <strong><?= htmlspecialchars($outlet['name']) ?></strong>.</p>
          <p class="mt-0.5">Harap simpan bukti nota ini dan tunjukkan saat pengambilan cucian.</p>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 no-print">
          <?php if ($order['payment_status'] === 'Sudah Bayar'): ?>
            <button onclick="window.print()" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs sm:text-sm font-semibold transition-colors flex items-center gap-2 shadow-sm shadow-slate-900/10">
              <i class="fa-solid fa-print"></i> Cetak Bukti Pembayaran (Lunas)
            </button>
          <?php else: ?>
            <div class="flex items-center gap-2 text-xs text-amber-800 bg-amber-50 px-4 py-2.5 rounded-xl border border-amber-200 font-medium">
              <i class="fa-solid fa-circle-exclamation text-amber-600 text-sm shrink-0"></i>
              <span>Cetak bukti nota lunas hanya tersedia setelah pembayaran dikonfirmasi kasir.</span>
            </div>
          <?php endif; ?>

          <?php 
            $waPhone = $outlet['phoneRaw'];
            $waMessage = rawurlencode("Halo Kak Admin {$outlet['name']}, saya ingin tanya pesanan nota {$order['invoice_code']} atas nama {$order['customer_name']}. Total Pembayaran: " . formatRupiah($order['total_amount']) . " ({$order['payment_status']}). Link: " . url('track/' . $order['invoice_code']));
          ?>
          <a 
            href="https://wa.me/<?= $waPhone ?>?text=<?= $waMessage ?>" 
            target="_blank" 
            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center gap-2 shadow-sm shadow-emerald-600/20"
          >
            <i class="fa-brands fa-whatsapp text-base"></i> Hubungi CS <?= htmlspecialchars($outlet['name']) ?>
          </a>
        </div>

      </div>

    </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
