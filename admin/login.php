<?php
/**
 * Halaman Login Admin - KARTIKA LAUNDRY
 */
require_once __DIR__ . '/../config/database.php';

// Jika sudah login, langsung lempar ke halaman orders
if (isAdmin()) {
    header('Location: ' . url('admin/orders'));
    exit;
}

$error = null;

// Proses Form Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $adminUsername = getenv('KARTIKA_ADMIN_USER') ?: '';
    $adminPassword = getenv('KARTIKA_ADMIN_PASSWORD') ?: '';

    if ($adminUsername !== '' && $adminPassword !== ''
        && strtolower($username) === strtolower($adminUsername)
        && hash_equals($adminPassword, $password)) {
        $_SESSION['isAdmin'] = true;
        header('Location: ' . url('admin/orders'));
        exit;
    } else {
        $error = 'Username atau password admin salah!';
    }
}

$title = 'Login Admin';
require_once __DIR__ . '/../partials/header.php';
?>

<div class="max-w-md mx-auto px-4 py-12 sm:py-16">
  <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/50 p-6 sm:p-8">
    
    <div class="text-center mb-6">
      <img src="<?= asset('images/kartika-logo.png') ?>" alt="Kartika Laundry" class="h-20 sm:h-24 w-auto mx-auto object-contain rounded-2xl p-2 border border-slate-200/80 shadow-sm bg-white mb-3">
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Login Portal Admin</h1>
      <p class="text-xs sm:text-sm text-slate-500 mt-1">Masuk untuk mengelola operasional dan transaksi <strong>Kartika Laundry</strong></p>
    </div>

    <!-- Error Flash -->
    <?php if ($error): ?>
      <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm flex items-center gap-2">
        <i class="fa-solid fa-circle-exclamation text-rose-600 text-base shrink-0"></i>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <form action="<?= url('admin/login') ?>" method="POST" class="space-y-4">
      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Username</label>
        <div class="relative">
          <i class="fa-solid fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
          <input 
            type="text" 
            name="username" 
            placeholder="Username admin" 
            required 
            autofocus
            class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all font-medium"
          >
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Password</label>
        <div class="relative">
          <i class="fa-solid fa-key absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
          <input 
            type="password" 
            name="password" 
            placeholder="Password" 
            required 
            class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all font-medium"
          >
        </div>
      </div>

      <button 
        type="submit" 
        class="w-full py-3.5 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white rounded-xl font-bold text-sm shadow-md shadow-blue-500/25 transition-all flex items-center justify-center gap-2 mt-2"
      >
        <i class="fa-solid fa-right-to-bracket"></i>
        <span>Masuk ke Dashboard</span>
      </button>
    </form>

    <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-400">
      <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-shield-halved text-emerald-500"></i> Area khusus admin Kartika Laundry</span>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
