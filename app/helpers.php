<?php

declare(strict_types=1);

function logActivity(PDO $pdo, int $userId, string $aksi, string $deskripsi): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO aktivitas_log (id_user, aksi, deskripsi, waktu) VALUES (?, ?, ?, NOW())'
    );

    $stmt->execute([$userId, $aksi, $deskripsi]);
}

function hasReportAccess(PDO $pdo, array $user): bool
{
    if (($user['role'] ?? '') === 'pemilik') {
        return true;
    }

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM permintaan_akses_laporan WHERE id_user=? AND status='Disetujui'"
    );

    $stmt->execute([(int)$user['id_user']]);

    return (int)$stmt->fetchColumn() > 0;
}

function positiveInt(mixed $value): bool
{
    return filter_var($value, FILTER_VALIDATE_INT) !== false
        && (int)$value > 0;
}

function nonNegativeInt(mixed $value): bool
{
    return filter_var($value, FILTER_VALIDATE_INT) !== false
        && (int)$value >= 0;
}

function money(mixed $value): bool
{
    return is_numeric($value) && (float)$value >= 0;
}
