<?php
declare(strict_types=1);

/**
 * Handler endpoint module PD GAPURA.
 * Business logic dipisahkan per fitur; kontrak request/response tetap sama.
 * Variabel tersedia melalui parameter closure: $pdo, $route, $method, $input.
 */
return static function (PDO $pdo, string $route, string $method, array $input): bool {
    switch ($route) {
        case 'reports': {
            $user=requireAuth();
            if (!hasReportAccess($pdo, $user)) respond(403,['success'=>false,'message'=>'Laporan hanya dapat diakses pemilik atau kasir yang permintaannya telah disetujui.']);
            $start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-d');

$startDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $start);
$endDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $end);

if (
    !$startDate ||
    !$endDate ||
    $startDate->format('Y-m-d') !== $start ||
    $endDate->format('Y-m-d') !== $end ||
    $startDate > $endDate
) {
    respond(422, [
        'success' => false,
        'message' => 'Periode laporan tidak valid. Pastikan tanggal menggunakan format YYYY-MM-DD dan tanggal awal tidak melewati tanggal akhir.'
    ]);
}

// Mengambil data utama laporan penjualan
$sales = $pdo->prepare("
    SELECT
        t.id_transaksi,
        t.tanggal_transaksi,
        u.nama AS kasir,
        t.total,
        t.status_transaksi
    FROM transaksi t
    JOIN users u ON u.id_user = t.id_user
    WHERE DATE(t.tanggal_transaksi) BETWEEN ? AND ?
    ORDER BY t.tanggal_transaksi DESC
");
$sales->execute([$start, $end]);

// Mengambil data utama laporan penerimaan barang
$receipts = $pdo->prepare("
    SELECT
        bm.id_barang_masuk,
        bm.tanggal_masuk,
        s.nama_supplier,
        SUM(d.jumlah * d.harga_beli) AS total
    FROM barang_masuk bm
    JOIN supplier s ON s.id_supplier = bm.id_supplier
    JOIN detail_barang_masuk d
        ON d.id_barang_masuk = bm.id_barang_masuk
    WHERE bm.tanggal_masuk BETWEEN ? AND ?
    GROUP BY
        bm.id_barang_masuk,
        bm.tanggal_masuk,
        s.nama_supplier
    ORDER BY bm.tanggal_masuk DESC
");
$receipts->execute([$start, $end]);

// Mengambil rincian setiap barang yang terjual
$saleDetails = $pdo->prepare("
    SELECT
        dt.id_transaksi,
        dt.id_barang,
        b.kode_barang,
        b.nama_barang,
        b.satuan,
        dt.jumlah,
        dt.harga_satuan,
        dt.subtotal
    FROM detail_transaksi dt
    JOIN transaksi t
        ON t.id_transaksi = dt.id_transaksi
    JOIN barang b
        ON b.id_barang = dt.id_barang
    WHERE DATE(t.tanggal_transaksi) BETWEEN ? AND ?
    ORDER BY dt.id_transaksi DESC, b.nama_barang ASC
");
$saleDetails->execute([$start, $end]);

// Mengambil rincian setiap barang yang diterima
$receiptDetails = $pdo->prepare("
    SELECT
        d.id_barang_masuk,
        d.id_barang,
        b.kode_barang,
        b.nama_barang,
        b.satuan,
        d.jumlah,
        d.harga_beli,
        (d.jumlah * d.harga_beli) AS subtotal
    FROM detail_barang_masuk d
    JOIN barang_masuk bm
        ON bm.id_barang_masuk = d.id_barang_masuk
    JOIN barang b
        ON b.id_barang = d.id_barang
    WHERE bm.tanggal_masuk BETWEEN ? AND ?
    ORDER BY d.id_barang_masuk DESC, b.nama_barang ASC
");
$receiptDetails->execute([$start, $end]);

            $stock=$pdo->query("SELECT kode_barang,nama_barang,kategori,stok,satuan,stok_minimum,CASE
    WHEN stok <= 0 THEN 'Habis'
    WHEN stok <= stok_minimum THEN 'Menipis'
    ELSE 'Aman'
END AS status_stok FROM barang WHERE status='aktif' ORDER BY nama_barang")->fetchAll();
            $sum=$pdo->prepare("SELECT COALESCE(SUM(total),0) FROM transaksi WHERE DATE(tanggal_transaksi) BETWEEN ? AND ? AND status_transaksi='Lunas'");$sum->execute([$start,$end]);

respond(200, [
    'success' => true,
    'data' => [
        'sales' => $sales->fetchAll(),
        'sale_details' => $saleDetails->fetchAll(),
        'receipts' => $receipts->fetchAll(),
        'receipt_details' => $receiptDetails->fetchAll(),
        'stock' => $stock,
        'total_sales' => (float) $sum->fetchColumn(),
        'start' => $start,
        'end' => $end
    ]
]);
        }
    }
    return false;
};
