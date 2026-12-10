<?php
declare(strict_types=1);

/**
 * Handler endpoint module PD GAPURA.
 * Business logic dipisahkan per fitur; kontrak request/response tetap sama.
 * Variabel tersedia melalui parameter closure: $pdo, $route, $method, $input.
 */
return static function (PDO $pdo, string $route, string $method, array $input): bool {
    switch ($route) {
        case 'payments': {
            $user = requireAuth();
            $isOwner = ($user['role'] ?? '') === 'pemilik';

            // Mengambil riwayat pembayaran
            if ($method === 'GET') {
                $sql = "
                    SELECT
                        p.*,
                        t.total,
                        t.status_transaksi
                    FROM pembayaran p
                    JOIN transaksi t ON t.id_transaksi = p.id_transaksi
                ";

                if (!$isOwner) {
                    $sql .= " WHERE t.id_user = ?";
                }

                $sql .= " ORDER BY p.id_pembayaran DESC LIMIT 100";

                $stmt = $pdo->prepare($sql);

                if ($isOwner) {
                    $stmt->execute();
                } else {
                    $stmt->execute([(int) $user['id_user']]);
                }

                $rows = $stmt->fetchAll();

                respond(200, [
                    'success' => true,
                    'data' => $rows
                ]);
            }

            if ($method !== 'POST') {
                respond(405, [
                    'success' => false,
                    'message' => 'Gunakan GET atau POST.'
                ]);
            }

            // Validasi input pembayaran
            $saleId = (int) ($input['id_transaksi'] ?? 0);
            $amount = $input['jumlah_bayar'] ?? null;
            $payMethod = trim((string) ($input['metode_pembayaran'] ?? ''));

            if (
                $saleId < 1 ||
                !money($amount) ||
                (float) $amount <= 0 ||
                !in_array($payMethod, ['Tunai', 'Transfer', 'QRIS'], true)
            ) {
                respond(422, [
                    'success' => false,
                    'message' => 'Transaksi, jumlah pembayaran, dan metode pembayaran wajib valid.'
                ]);
            }

            try {
                $pdo->beginTransaction();

                // Mengunci transaksi agar tidak dibayar dua kali secara bersamaan
                $stmt = $pdo->prepare("
                    SELECT *
                    FROM transaksi
                    WHERE id_transaksi = ?
                    FOR UPDATE
                ");
                $stmt->execute([$saleId]);
                $sale = $stmt->fetch();

                if (!$sale) {
                    throw new DomainException('Transaksi tidak ditemukan.');
                }

                // Kasir hanya boleh membayar transaksi miliknya sendiri
                if (
                    !$isOwner &&
                    (int) $sale['id_user'] !== (int) $user['id_user']
                ) {
                    throw new DomainException('Transaksi tidak ditemukan.');
                }

                // Mencegah pembayaran berulang
                if ($sale['status_transaksi'] === 'Lunas') {
                    throw new DomainException('Transaksi ini sudah lunas.');
                }

                $amount = (float) $amount;

                if (abs($amount - (float) $sale['total']) > 0.009) {
                    throw new DomainException(
                        'Pembayaran harus sama dengan total transaksi.'
                    );
                }

                // Menyimpan pembayaran
                $stmt = $pdo->prepare("
                    INSERT INTO pembayaran (
                        id_transaksi,
                        jumlah_bayar,
                        metode_pembayaran,
                        status_pembayaran
                    )
                    VALUES (?, ?, ?, 'Lunas')
                ");
                $stmt->execute([$saleId, $amount, $payMethod]);

                // Memperbarui status transaksi
                $stmt = $pdo->prepare("
                    UPDATE transaksi
                    SET status_transaksi = 'Lunas'
                    WHERE id_transaksi = ?
                      AND status_transaksi <> 'Lunas'
                ");
                $stmt->execute([$saleId]);

                if ($stmt->rowCount() !== 1) {
                    throw new DomainException(
                        'Status transaksi berubah. Silakan periksa kembali.'
                    );
                }

                // Mencatat aktivitas sebelum transaksi database disimpan
                logActivity(
                    $pdo,
                    (int) $user['id_user'],
                    'PEMBAYARAN',
                    "Melunasi transaksi #{$saleId}."
                );

                $pdo->commit();

                respond(201, [
                    'success' => true,
                    'message' => 'Pembayaran berhasil dicatat.'
                ]);

            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                throw $error;
            }
        }
    }

    return false;
};