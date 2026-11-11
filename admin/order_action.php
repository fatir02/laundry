<?php
/**
 * Action Handler untuk Order & Transaksi
 * KARTIKA LAUNDRY - 4 Tabel: customers, services, orders, transactions
 */
require_once __DIR__ . '/../config/database.php';
requireAdmin();

function failAction($message) {
    $safe = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    die("<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Validasi</title><script src='https://cdn.tailwindcss.com'></script></head><body class='bg-slate-50 min-h-screen flex items-center justify-center p-6'><div class='bg-white max-w-md w-full rounded-2xl border border-rose-200 shadow-xl p-6 text-center'><div class='w-12 h-12 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-3 text-xl'>!</div><h1 class='font-bold text-slate-900 text-lg mb-2'>Data Belum Lengkap</h1><p class='text-sm text-slate-600 mb-5'>{$safe}</p><a href='javascript:history.back()' class='inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-bold'>&larr; Kembali</a></div></body></html>");
}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'create');
$id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
$redirectTo = (($_GET['redirect'] ?? '') === 'transactions') ? 'admin/transactions' : 'admin/orders';

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $customerType       = $_POST['customer_type'] ?? 'new';
        $existingCustomerId = !empty($_POST['existing_customer_id']) ? (int)$_POST['existing_customer_id'] : null;
        $customerName       = trim($_POST['customer_name'] ?? '');
        $customerPhone      = trim($_POST['customer_phone'] ?? '');
        $customerAddress    = trim($_POST['customer_address'] ?? '');
        $serviceId          = (int)($_POST['service_id'] ?? 0);
        $weight             = (float)($_POST['weight'] ?? 1.0);
        $pieceCount         = (int)($_POST['piece_count'] ?? 0);
        $pickupMethod       = $_POST['pickup_method'] ?? 'Ambil Sendiri';
        $paymentMethod      = $_POST['payment_method'] ?? 'Tunai';
        $paymentStatus      = $_POST['payment_status'] ?? 'Belum Bayar';
        $notes              = !empty($_POST['notes']) ? trim($_POST['notes']) : null;

        if ($pieceCount < 1) {
            failAction('Jumlah item (pcs) wajib diisi minimal 1. Silakan isi total item cucian.');
        }
        if (!isset($paymentMethods[$paymentMethod])) {
            failAction('Metode pembayaran tidak valid. Pilih Tunai, Transfer Bank, QRIS, atau E-Wallet.');
        }
        if (!isset($paymentStatuses[$paymentStatus])) {
            failAction('Status pembayaran tidak valid. Pilih Belum Bayar atau Sudah Bayar.');
        }

        $customerId = $existingCustomerId;

        // Tambah customer baru jika dipilih atau belum ada
        if ($customerType === 'new' || !$customerId) {
            if (!$customerName || !$customerPhone) {
                failAction('Nama dan nomor WhatsApp pelanggan wajib diisi.');
            }
            $stmtCust = $pdo->prepare("INSERT INTO customers (name, phone, address, created_at) VALUES (?, ?, ?, NOW())");
            $stmtCust->execute([
                $customerName,
                $customerPhone,
                $customerAddress ?: '-'
            ]);
            $customerId = (int)$pdo->lastInsertId();
        }

        // Ambil data layanan
        $stmtSvc = $pdo->prepare("SELECT * FROM services WHERE id = ?");
        $stmtSvc->execute([$serviceId]);
        $service = $stmtSvc->fetch();

        if (!$service) {
            failAction('Layanan tidak ditemukan. Silakan pilih layanan yang tersedia.');
        }

        $pricePerUnit = (int)$service['price_per_unit'];
        $totalPrice = (int)round($weight * $pricePerUnit);
        $invoiceCode = generateInvoiceCode();

        // Fitur Express: Cek apakah layanan bertipe express / kilat
        $isExpress = !empty($service['is_express']) ? 1 : 0;
        $estDays = (int)($service['estimated_days'] ?? 3);

        if ($estDays === 0) {
            // Same Day Super Express (misal: pengerjaan 6-8 jam)
            $estimatedFinishAt = date('Y-m-d H:i:s', strtotime("+8 hours"));
        } else {
            $estimatedFinishAt = date('Y-m-d H:i:s', strtotime("+{$estDays} days"));
        }

        $paidAt = ($paymentStatus === 'Sudah Bayar') ? date('Y-m-d H:i:s') : null;

        $pdo->beginTransaction();

        $stmtOrder = $pdo->prepare("
            INSERT INTO orders (
                invoice_code, customer_id, service_id, is_express, weight, piece_count,
                laundry_status, pickup_method, notes, created_at, estimated_finish_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
        ");

        $stmtOrder->execute([
            $invoiceCode,
            $customerId,
            $service['id'],
            $isExpress,
            $weight,
            $pieceCount,
            'Sedang Diproses',
            $pickupMethod,
            $notes,
            $estimatedFinishAt
        ]);

        $orderId = (int)$pdo->lastInsertId();

        $stmtTrx = $pdo->prepare("
            INSERT INTO transactions (
                order_id, invoice_code, total_amount, payment_method, payment_status, paid_at, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        $stmtTrx->execute([
            $orderId,
            $invoiceCode,
            $totalPrice,
            $paymentMethod,
            $paymentStatus,
            $paidAt
        ]);

        $pdo->commit();

        header('Location: ' . url('admin/orders?created=' . $invoiceCode));
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        failAction('Gagal membuat pesanan: ' . $e->getMessage());
    }
}

if ($action === 'next-status' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$id]);
    $order = $stmt->fetch();

    if ($order) {
        $nextStatus = 'Sedang Diproses';
        if ($order['laundry_status'] === 'Sedang Diproses') {
            $nextStatus = ($order['pickup_method'] === 'Diantar Kurir') ? 'Siap Diantar' : 'Siap Diambil';
        } elseif ($order['laundry_status'] === 'Siap Diambil' || $order['laundry_status'] === 'Siap Diantar') {
            $nextStatus = 'Selesai';
        } else {
            $nextStatus = 'Sedang Diproses';
        }

        $update = $pdo->prepare("UPDATE orders SET laundry_status = ? WHERE id = ?");
        $update->execute([$nextStatus, $id]);
    }

    header('Location: ' . url($redirectTo));
    exit;
}

if ($action === 'toggle-payment' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE order_id = ?");
    $stmt->execute([$id]);
    $transaction = $stmt->fetch();

    if ($transaction) {
        $newStatus = ($transaction['payment_status'] === 'Sudah Bayar') ? 'Belum Bayar' : 'Sudah Bayar';
        $paidAt = ($newStatus === 'Sudah Bayar') ? date('Y-m-d H:i:s') : null;
        $update = $pdo->prepare("UPDATE transactions SET payment_status = ?, paid_at = ?, updated_at = NOW() WHERE order_id = ?");
        $update->execute([$newStatus, $paidAt, $id]);
    }

    header('Location: ' . url($redirectTo));
    exit;
}

if ($action === 'update-payment-method' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $newMethod = $_POST['payment_method'] ?? '';
    if (isset($paymentMethods[$newMethod])) {
        $update = $pdo->prepare("UPDATE transactions SET payment_method = ?, updated_at = NOW() WHERE order_id = ?");
        $update->execute([$newMethod, $id]);
    }
    header('Location: ' . url($redirectTo));
    exit;
}

if ($action === 'delete' && $id > 0) {
    $delete = $pdo->prepare("DELETE FROM orders WHERE id = ?");
    $delete->execute([$id]);

    header('Location: ' . url($redirectTo));
    exit;
}

// Default fallback
header('Location: ' . url('admin/orders'));
exit;
