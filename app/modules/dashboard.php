<?php
declare(strict_types=1);

/**
 * Dashboard PD GAPURA
 *
 * Mengambil ringkasan informasi operasional toko.
 * Hak akses data disesuaikan dengan role pengguna.
 *
 * Role:
 * - Pemilik: melihat ringkasan seluruh operasional.
 * - Kasir: melihat ringkasan transaksi miliknya sendiri.
 */

return static function (
    PDO $pdo,
    string $route,
    string $method,
    array $input
): bool {

    switch ($route) {

        case 'dashboard': {

            // Dashboard hanya dapat diakses menggunakan method GET.
            if ($method !== 'GET') {
                respond(405, [
                    'success' => false,
                    'message' => 'Gunakan method GET.'
                ]);
            }

            // Memastikan pengguna sudah login.
            $user = requireAuth();

            $userId = (int) $user['id_user'];
            $role = $user['role'];

            // Kasir hanya melihat transaksi miliknya.
            $isKasir = $role === 'kasir';

            /*
             * 1. RINGKASAN PENJUALAN HARI INI
             */
            $salesSql = "
                SELECT COALESCE(SUM(total), 0)
                FROM public.transaksi
                WHERE tanggal_transaksi >= CURRENT_DATE
                  AND tanggal_transaksi < CURRENT_DATE + INTERVAL '1 day'
                  AND status_transaksi = 'Lunas'
            ";

            if ($isKasir) {
                $salesSql .= " AND id_user = :id_user";
            }

            $salesStmt = $pdo->prepare($salesSql);

            if ($isKasir) {
                $salesStmt->execute([
                    'id_user' => $userId
                ]);
            } else {
                $salesStmt->execute();
            }

            $todaySales = (float) $salesStmt->fetchColumn();


            /*
             * 2. JUMLAH TRANSAKSI HARI INI
             */
            $countSql = "
                SELECT COUNT(*)
                FROM public.transaksi
                WHERE tanggal_transaksi >= CURRENT_DATE
                  AND tanggal_transaksi < CURRENT_DATE + INTERVAL '1 day'
            ";

            if ($isKasir) {
                $countSql .= " AND id_user = :id_user";
            }

            $countStmt = $pdo->prepare($countSql);

            if ($isKasir) {
                $countStmt->execute([
                    'id_user' => $userId
                ]);
            } else {
                $countStmt->execute();
            }

            $todayCount = (int) $countStmt->fetchColumn();


            /*
             * 3. JUMLAH JENIS BARANG AKTIF
             */
            $productsCount = (int) $pdo->query("
                SELECT COUNT(*)
                FROM public.barang
                WHERE status = 'aktif'
            ")->fetchColumn();


            /*
             * 4. JUMLAH BARANG DENGAN STOK MENIPIS
             */
            $lowStock = (int) $pdo->query("
                SELECT COUNT(*)
                FROM public.barang
                WHERE status = 'aktif'
                  AND stok <= stok_minimum
            ")->fetchColumn();


            /*
             * 5. DAFTAR BARANG YANG PERLU DIPERHATIKAN
             */
            $stockStmt = $pdo->prepare("
                SELECT
                    id_barang,
                    kode_barang,
                    nama_barang,
                    stok,
                    stok_minimum,
                    satuan
                FROM public.barang
                WHERE status = 'aktif'
                  AND stok <= stok_minimum
                ORDER BY stok ASC, nama_barang ASC
                LIMIT 8
            ");

            $stockStmt->execute();

            $stockRows = $stockStmt->fetchAll();


            /*
             * 6. TRANSAKSI TERBARU
             */
            $recentSql = "
                SELECT
                    t.id_transaksi,
                    t.tanggal_transaksi,
                    t.total,
                    t.status_transaksi,
                    u.nama AS kasir
                FROM public.transaksi t
                INNER JOIN public.users u
                    ON u.id_user = t.id_user
            ";

            if ($isKasir) {
                $recentSql .= " WHERE t.id_user = :id_user";
            }

            $recentSql .= "
                ORDER BY t.tanggal_transaksi DESC,
                         t.id_transaksi DESC
                LIMIT 6
            ";

            $recentStmt = $pdo->prepare($recentSql);

            if ($isKasir) {
                $recentStmt->execute([
                    'id_user' => $userId
                ]);
            } else {
                $recentStmt->execute();
            }

            $recent = $recentStmt->fetchAll();


            /*
             * 7. MENGIRIM DATA KE FRONTEND
             */
            respond(200, [
                'success' => true,
                'message' => 'Data dashboard berhasil dimuat.',
                'data' => [
                    'role' => $role,
                    'todaySales' => $todaySales,
                    'todayCount' => $todayCount,
                    'productsCount' => $productsCount,
                    'lowStock' => $lowStock,
                    'stockRows' => $stockRows,
                    'recent' => $recent
                ]
            ]);
        }
    }

    return false;
};