<?php
declare(strict_types=1);

/**
 * Handler endpoint penerimaan barang PD GAPURA.
 * Mencatat penerimaan, menyimpan detail, dan memperbarui stok
 * dalam satu transaksi database.
 */
return static function (PDO $pdo, string $route, string $method, array $input): bool {
    switch ($route) {
        case 'receipts': {
            $user = requireAuth();

            error_log('DEBUG RECEIPTS ROLE: ' . ($user['role'] ?? 'ROLE TIDAK ADA'));

            if (($user['role'] ?? '') !== 'pemilik') {
                respond(403, [
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengelola penerimaan barang.'
                ]);
            }

            // Mengambil riwayat penerimaan barang
            if ($method === 'GET') {
                // Mengambil detail satu penerimaan barang
                $receiptId = (int) ($_GET['id'] ?? 0);

                if ($receiptId > 0) {
                    try {
                        $header = $pdo->prepare("
                            SELECT
                                bm.id_barang_masuk,
                                bm.tanggal_masuk,
                                s.nama_supplier,
                                u.nama AS petugas
                            FROM barang_masuk bm
                            JOIN supplier s
                                ON s.id_supplier = bm.id_supplier
                            JOIN users u
                                ON u.id_user = bm.id_user
                            WHERE bm.id_barang_masuk = ?
                        ");

                        $header->execute([$receiptId]);
                        $receipt = $header->fetch();

                        if (!$receipt) {
                            respond(404, [
                                'success' => false,
                                'message' => 'Data penerimaan tidak ditemukan.'
                            ]);
                        }

                        $detail = $pdo->prepare("
                            SELECT
                                b.nama_barang,
                                dbm.jumlah,
                                dbm.harga_beli,
                                (dbm.jumlah * dbm.harga_beli) AS subtotal
                            FROM detail_barang_masuk dbm
                            JOIN barang b
                                ON b.id_barang = dbm.id_barang
                            WHERE dbm.id_barang_masuk = ?
                            ORDER BY dbm.id_detail_barang_masuk ASC
                        ");

                        $detail->execute([$receiptId]);
                        $items = $detail->fetchAll();

                        respond(200, [
                            'success' => true,
                            'data' => [
                                'receipt' => $receipt,
                                'items' => $items
                            ]
                        ]);

                    } catch (Throwable $e) {
                        error_log('Receipt detail error: ' . $e->getMessage());

                        respond(500, [
                            'success' => false,
                            'message' => 'Gagal mengambil detail penerimaan barang.'
                        ]);
                    }
                }
                try {
                    $sql = "
                        SELECT
                            bm.id_barang_masuk,
                            bm.tanggal_masuk,
                            s.nama_supplier,
                            u.nama AS petugas,
                            COUNT(dbm.id_detail_barang_masuk) AS jumlah_item,
                            SUM(dbm.jumlah * dbm.harga_beli) AS total
                        FROM barang_masuk bm
                        JOIN supplier s
                            ON s.id_supplier = bm.id_supplier
                        JOIN users u
                            ON u.id_user = bm.id_user
                        JOIN detail_barang_masuk dbm
                            ON dbm.id_barang_masuk = bm.id_barang_masuk
                        GROUP BY
                            bm.id_barang_masuk,
                            bm.tanggal_masuk,
                            s.nama_supplier,
                            u.nama
                        ORDER BY bm.id_barang_masuk DESC
                        LIMIT 100
                    ";

                    $rows = $pdo->query($sql)->fetchAll();

                    respond(200, [
                        'success' => true,
                        'data' => $rows
                    ]);
                } catch (Throwable $e) {
                    respond(500, [
                        'success' => false,
                        'message' => 'Gagal mengambil riwayat penerimaan barang.'
                    ]);
                }
            }

            if ($method !== 'POST') {
                respond(405, [
                    'success' => false,
                    'message' => 'Gunakan GET atau POST.'
                ]);
            }

            // Validasi supplier
            $supplierId = filter_var(
                $input['id_supplier'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$supplierId || $supplierId < 1) {
                respond(422, [
                    'success' => false,
                    'message' => 'Supplier wajib dipilih.'
                ]);
            }

            // Validasi tanggal penerimaan
            $date = trim((string) ($input['tanggal_masuk'] ?? date('Y-m-d')));

            if (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
                !checkdate(
                    (int) substr($date, 5, 2),
                    (int) substr($date, 8, 2),
                    (int) substr($date, 0, 4)
                )
            ) {
                respond(422, [
                    'success' => false,
                    'message' => 'Tanggal penerimaan tidak valid.'
                ]);
            }

            // Validasi daftar barang
            $items = $input['items'] ?? [];

            if (!is_array($items) || count($items) < 1 || count($items) > 100) {
                respond(422, [
                    'success' => false,
                    'message' => 'Pilih minimal satu barang dan maksimal 100 baris barang.'
                ]);
            }

            // Pastikan supplier masih aktif
            $supplierCheck = $pdo->prepare(
                "SELECT id_supplier
                 FROM supplier
                 WHERE id_supplier = ? AND status = 'aktif'"
            );
            $supplierCheck->execute([$supplierId]);

            if (!$supplierCheck->fetchColumn()) {
                respond(422, [
                    'success' => false,
                    'message' => 'Supplier tidak ditemukan atau sudah nonaktif.'
                ]);
            }

            // Validasi seluruh detail sebelum transaksi
            $validatedItems = [];

            foreach ($items as $item) {
                if (!is_array($item)) {
                    respond(422, [
                        'success' => false,
                        'message' => 'Format detail barang tidak valid.'
                    ]);
                }

                $productId = $item['id_barang'] ?? null;
                $quantity = $item['jumlah'] ?? null;
                $cost = $item['harga_beli'] ?? null;

                if (
                    !positiveInt($productId) ||
                    !positiveInt($quantity) ||
                    !money($cost)
                ) {
                    respond(422, [
                        'success' => false,
                        'message' => 'Setiap barang harus memiliki produk, jumlah minimal 1, dan harga beli yang valid.'
                    ]);
                }

                $validatedItems[] = [
                    'id_barang' => (int) $productId,
                    'jumlah' => (int) $quantity,
                    'harga_beli' => (float) $cost
                ];
            }

            // Simpan penerimaan dan perubahan stok secara atomik
            try {
                $pdo->beginTransaction();

                // Kunci dan periksa seluruh barang sebelum menyimpan
                $checkProduct = $pdo->prepare(
                    "SELECT id_barang
                     FROM barang
                     WHERE id_barang = ? AND status = 'aktif'
                     FOR UPDATE"
                );

                foreach ($validatedItems as $item) {
                    $checkProduct->execute([$item['id_barang']]);

                    if (!$checkProduct->fetchColumn()) {
                        throw new DomainException(
                            'Salah satu barang tidak ditemukan atau sudah nonaktif.'
                        );
                    }
                }

                // Simpan header penerimaan
                $stmt = $pdo->prepare(
                    'INSERT INTO barang_masuk
                     (tanggal_masuk, id_supplier, id_user)
                     VALUES (?, ?, ?)
                     RETURNING id_barang_masuk'
                );

                $stmt->execute([
                    $date,
                    $supplierId,
                    $user['id_user']
                ]);

                $receiptId = (int) $stmt->fetchColumn();

                if ($receiptId < 1) {
                    throw new RuntimeException(
                        'Gagal membuat data penerimaan barang.'
                    );
                }

                // Simpan detail barang
                $detail = $pdo->prepare(
                    'INSERT INTO detail_barang_masuk
                     (id_barang_masuk, id_barang, jumlah, harga_beli)
                     VALUES (?, ?, ?, ?)'
                );

                // Tambahkan stok dan perbarui harga beli
                $updateStock = $pdo->prepare(
                    "UPDATE barang
                     SET stok = stok + ?, harga_beli = ?
                     WHERE id_barang = ? AND status = 'aktif'"
                );

                foreach ($validatedItems as $item) {
                    $detail->execute([
                        $receiptId,
                        $item['id_barang'],
                        $item['jumlah'],
                        $item['harga_beli']
                    ]);

                    $updateStock->execute([
                        $item['jumlah'],
                        $item['harga_beli'],
                        $item['id_barang']
                    ]);

                    if ($updateStock->rowCount() < 1) {
                        throw new DomainException(
                            'Gagal memperbarui stok salah satu barang.'
                        );
                    }
                }

                // Catat aktivitas dalam transaksi yang sama
                logActivity(
                    $pdo,
                    (int) $user['id_user'],
                    'PENERIMAAN BARANG',
                    "Mencatat barang masuk #{$receiptId}."
                );

                $pdo->commit();

                respond(201, [
                    'success' => true,
                    'message' => 'Penerimaan barang berhasil disimpan dan stok diperbarui.',
                    'data' => [
                        'id_barang_masuk' => $receiptId
                    ]
                ]);

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($e instanceof DomainException) {
                    respond(422, [
                        'success' => false,
                        'message' => $e->getMessage()
                    ]);
                }

                error_log('Receipt error: ' . $e->getMessage());

                respond(500, [
                    'success' => false,
                    'message' => 'Penerimaan barang gagal disimpan. Tidak ada perubahan stok yang diterapkan.'
                ]);
            }
        }
    }

    return false;
};
