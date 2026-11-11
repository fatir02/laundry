<?php
/**
 * Export Rekap Transaksi ke CSV / Excel - KARTIKA LAUNDRY
 */
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$selectedMonth = $_GET['month'] ?? date('Y-m');

$stmt = $pdo->prepare("
    SELECT 
        o.invoice_code,
        o.created_at,
        c.name AS customer_name,
        c.phone AS customer_phone,
        s.name AS service_name,
        s.is_express AS service_is_express,
        o.is_express,
        o.weight,
        o.piece_count,
        COALESCE(t.total_amount, 0) AS total_amount,
        COALESCE(t.payment_method, 'Tunai') AS payment_method,
        COALESCE(t.payment_status, 'Belum Bayar') AS payment_status,
        t.paid_at,
        o.laundry_status,
        o.pickup_method,
        o.notes
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    JOIN services s ON o.service_id = s.id
    LEFT JOIN transactions t ON t.order_id = o.id
    WHERE DATE_FORMAT(o.created_at, '%Y-%m') = ?
    ORDER BY o.created_at ASC
");
$stmt->execute([$selectedMonth]);
$orders = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="Rekap_Kartika_Laundry_' . $selectedMonth . '.csv"');

// Kirim UTF-8 BOM untuk kompatibilitas penuh Microsoft Excel
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');

// Header Kolom CSV
fputcsv($output, [
    'No Invoice',
    'Tanggal',
    'Pelanggan',
    'No HP',
    'Layanan',
    'Tipe Prioritas',
    'Berat (Kg)',
    'Jumlah Item (Pcs)',
    'Total Pembayaran (Rp)',
    'Metode Pembayaran',
    'Status Pembayaran',
    'Tanggal Bayar',
    'Status Laundry',
    'Pengambilan',
    'Catatan'
]);

// Baris Data
foreach ($orders as $o) {
    fputcsv($output, [
        $o['invoice_code'],
        $o['created_at'],
        $o['customer_name'],
        $o['customer_phone'],
        $o['service_name'],
        (!empty($o['is_express']) || !empty($o['service_is_express'])) ? 'Express / Kilat' : 'Reguler',
        $o['weight'],
        $o['piece_count'] ?? 0,
        $o['total_amount'],
        $o['payment_method'],
        $o['payment_status'],
        $o['paid_at'] ?? '',
        $o['laundry_status'],
        $o['pickup_method'],
        $o['notes'] ?? ''
    ]);
}

fclose($output);
exit;
