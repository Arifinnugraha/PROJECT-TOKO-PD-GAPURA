<?php
declare(strict_types=1);

/**
 * Handler modul manajemen stok PD GAPURA.
 * Menangani daftar, pencarian, tambah, edit, dan nonaktifkan barang.
 */
return static function (PDO $pdo, string $route, string $method, array $input): bool {

    if ($route !== 'products') {
        return false;
    }

    // Memastikan pengguna sudah login.
    $user = requireAuth();

    // Helper validasi teks.
    $getText = static function (array $data, string $key, string $default = ''): ?string {
        $value = $data[$key] ?? $default;

        if (!is_string($value) && !is_numeric($value)) {
            return null;
        }

        return trim((string) $value);
    };

    // Helper validasi angka.
    $isValidNumber = static function ($value, bool $integer = false): bool {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return false;
        }

        if ($value === '') {
            return false;
        }

        if (!is_numeric($value) || (float) $value < 0) {
            return false;
        }

        if ($integer && filter_var($value, FILTER_VALIDATE_INT) === false) {
            return false;
        }

        return true;
    };

    switch ($method) {

        // =========================================
        // DAFTAR DAN PENCARIAN BARANG
        // =========================================
        case 'GET': {

            $search = trim((string) ($_GET['q'] ?? ''));

            $sql = "
                SELECT *
                FROM barang
                WHERE status = 'aktif'
            ";

            $params = [];

            if ($search !== '') {
                $sql .= "
                    AND (
                        kode_barang ILIKE ?
                        OR nama_barang ILIKE ?
                        OR kategori ILIKE ?
                    )
                ";

                $term = '%' . $search . '%';
                $params = [$term, $term, $term];
            }

            $sql .= ' ORDER BY nama_barang ASC';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            respond(200, [
                'success' => true,
                'data' => $stmt->fetchAll()
            ]);
        }

        // =========================================
        // TAMBAH BARANG
        // =========================================
        case 'POST': {

            $user = requireRole(['pemilik']);

            $code = $getText($input, 'kode_barang');
            $name = $getText($input, 'nama_barang');
            $category = $getText($input, 'kategori');
            $unit = $getText($input, 'satuan', 'pcs');

            $cost = $input['harga_beli'] ?? 0;
            $price = $input['harga_satuan'] ?? null;
            $stock = $input['stok'] ?? 0;
            $minStock = $input['stok_minimum'] ?? 0;

            $location = $getText($input, 'lokasi_penyimpanan');
            $description = $getText($input, 'keterangan');

            // Validasi tipe dan kolom wajib.
            if (
                $code === null ||
                $name === null ||
                $category === null ||
                $unit === null ||
                $location === null ||
                $description === null
            ) {
                respond(422, [
                    'success' => false,
                    'message' => 'Format input barang tidak valid.'
                ]);
            }

            if (
                $code === '' ||
                $name === '' ||
                $category === '' ||
                $unit === '' ||
                $price === null ||
                $price === ''
            ) {
                respond(422, [
                    'success' => false,
                    'message' => 'Kode, nama, kategori, satuan, dan harga jual wajib diisi.'
                ]);
            }

            $code = strtoupper($code);

            // Validasi harga dan stok.
            if (
                !$isValidNumber($cost) ||
                !$isValidNumber($price) ||
                !$isValidNumber($stock, true) ||
                !$isValidNumber($minStock, true) ||
                !money($cost) ||
                !money($price) ||
                !nonNegativeInt($stock) ||
                !nonNegativeInt($minStock)
            ) {
                respond(422, [
                    'success' => false,
                    'message' => 'Harga harus berupa angka minimal 0 dan stok harus bilangan bulat minimal 0.'
                ]);
            }

            // Memastikan kode barang belum digunakan.
            $check = $pdo->prepare(
                'SELECT COUNT(*) FROM barang WHERE kode_barang = ?'
            );

            $check->execute([$code]);

            if ((int) $check->fetchColumn() > 0) {
                respond(422, [
                    'success' => false,
                    'message' => 'Kode barang sudah digunakan.'
                ]);
            }

            // Menyimpan barang baru.
            $stmt = $pdo->prepare("
                INSERT INTO barang (
                    kode_barang,
                    nama_barang,
                    kategori,
                    satuan,
                    harga_beli,
                    harga_satuan,
                    stok,
                    stok_minimum,
                    lokasi_penyimpanan,
                    keterangan
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                RETURNING id_barang
            ");

            $stmt->execute([
                $code,
                $name,
                $category,
                $unit,
                $cost,
                $price,
                $stock,
                $minStock,
                $location !== '' ? $location : null,
                $description !== '' ? $description : null
            ]);

            $newProductId = (int) $stmt->fetchColumn();

            logActivity(
                $pdo,
                (int) $user['id_user'],
                'TAMBAH BARANG',
                "Menambahkan barang {$code} - {$name}."
            );

            respond(201, [
                'success' => true,
                'message' => 'Barang berhasil ditambahkan.',
                'data' => [
                    'id_barang' => $newProductId
                ]
            ]);
        }

        // =========================================
        // EDIT BARANG
        // =========================================
        case 'PUT': {

            $user = requireRole(['pemilik']);

            $id = filter_var(
                $_GET['id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($id === false || $id === null || $id < 1) {
                respond(422, [
                    'success' => false,
                    'message' => 'ID barang tidak valid.'
                ]);
            }

            // Memastikan barang tersedia dan masih aktif.
            $checkProduct = $pdo->prepare("
                SELECT id_barang
                FROM barang
                WHERE id_barang = ?
                  AND status = 'aktif'
                LIMIT 1
            ");

            $checkProduct->execute([$id]);

            if (!$checkProduct->fetch()) {
                respond(404, [
                    'success' => false,
                    'message' => 'Barang tidak ditemukan atau sudah tidak aktif.'
                ]);
            }

            $code = $getText($input, 'kode_barang');
            $name = $getText($input, 'nama_barang');
            $category = $getText($input, 'kategori');
            $unit = $getText($input, 'satuan', 'pcs');

            $cost = $input['harga_beli'] ?? 0;
            $price = $input['harga_satuan'] ?? null;
            $stock = $input['stok'] ?? null;
            $minStock = $input['stok_minimum'] ?? 0;

            $location = $getText($input, 'lokasi_penyimpanan');
            $description = $getText($input, 'keterangan');

            if (
                $code === null ||
                $name === null ||
                $category === null ||
                $unit === null ||
                $location === null ||
                $description === null
            ) {
                respond(422, [
                    'success' => false,
                    'message' => 'Format input barang tidak valid.'
                ]);
            }

            if (
                $code === '' ||
                $name === '' ||
                $category === '' ||
                $unit === '' ||
                $price === null ||
                $price === '' ||
                $stock === null ||
                $stock === ''
            ) {
                respond(422, [
                    'success' => false,
                    'message' => 'Lengkapi seluruh kolom wajib sebelum menyimpan perubahan.'
                ]);
            }

            $code = strtoupper($code);

            if (
                !$isValidNumber($cost) ||
                !$isValidNumber($price) ||
                !$isValidNumber($stock, true) ||
                !$isValidNumber($minStock, true) ||
                !money($cost) ||
                !money($price) ||
                !nonNegativeInt($stock) ||
                !nonNegativeInt($minStock)
            ) {
                respond(422, [
                    'success' => false,
                    'message' => 'Harga harus berupa angka minimal 0 dan stok harus bilangan bulat minimal 0.'
                ]);
            }

            // Memastikan kode tidak digunakan barang lain.
            $checkCode = $pdo->prepare("
                SELECT COUNT(*)
                FROM barang
                WHERE kode_barang = ?
                  AND id_barang <> ?
            ");

            $checkCode->execute([$code, $id]);

            if ((int) $checkCode->fetchColumn() > 0) {
                respond(422, [
                    'success' => false,
                    'message' => 'Kode barang sudah digunakan barang lain.'
                ]);
            }

            // Memperbarui data barang.
            $stmt = $pdo->prepare("
                UPDATE barang
                SET
                    kode_barang = ?,
                    nama_barang = ?,
                    kategori = ?,
                    satuan = ?,
                    harga_beli = ?,
                    harga_satuan = ?,
                    stok = ?,
                    stok_minimum = ?,
                    lokasi_penyimpanan = ?,
                    keterangan = ?
                WHERE id_barang = ?
                  AND status = 'aktif'
            ");

            $stmt->execute([
                $code,
                $name,
                $category,
                $unit,
                $cost,
                $price,
                $stock,
                $minStock,
                $location !== '' ? $location : null,
                $description !== '' ? $description : null,
                $id
            ]);

            logActivity(
                $pdo,
                (int) $user['id_user'],
                'UBAH BARANG',
                "Memperbarui barang {$code}."
            );

            respond(200, [
                'success' => true,
                'message' => 'Data barang berhasil diperbarui.'
            ]);
        }

        // =========================================
        // NONAKTIFKAN BARANG
        // =========================================
        case 'DELETE': {

            $user = requireRole(['pemilik']);

            $id = filter_var(
                $_GET['id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($id === false || $id === null || $id < 1) {
                respond(422, [
                    'success' => false,
                    'message' => 'ID barang tidak valid.'
                ]);
            }

            $stmt = $pdo->prepare("
                UPDATE barang
                SET status = 'nonaktif'
                WHERE id_barang = ?
                  AND status = 'aktif'
            ");

            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                respond(404, [
                    'success' => false,
                    'message' => 'Barang tidak ditemukan atau sudah tidak aktif.'
                ]);
            }

            logActivity(
                $pdo,
                (int) $user['id_user'],
                'NONAKTIFKAN BARANG',
                "Menonaktifkan barang ID {$id}."
            );

            respond(200, [
                'success' => true,
                'message' => 'Barang berhasil dinonaktifkan.'
            ]);
        }

        default:
            respond(405, [
                'success' => false,
                'message' => 'Method tidak didukung.'
            ]);
    }
};
