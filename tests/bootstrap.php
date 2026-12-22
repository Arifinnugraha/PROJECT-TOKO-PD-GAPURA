<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/helpers.php';

/**
 * Menampung respons HTTP simulasi untuk PHPUnit.
 */
final class UnitTestResponseException extends RuntimeException
{
    public function __construct(
        public readonly int $statusCode,
        public readonly array $payload
    ) {
        parent::__construct('Simulated HTTP response: ' . $statusCode);
    }
}

/**
 * Simulasi pengguna yang sudah login.
 */
function requireAuth(): array
{
    return $GLOBALS['pd_gapura_test_user'] ?? [
        'id_user' => 7,
        'role' => 'pemilik'
    ];
}

/**
 * Simulasi pemeriksaan hak akses.
 */
function requireRole(array $roles): array
{
    $user = requireAuth();

    if (!in_array($user['role'] ?? '', $roles, true)) {
        respond(403, [
            'success' => false,
            'message' => 'Anda tidak memiliki akses.'
        ]);
    }

    return $user;
}

/**
 * Pengganti respond() untuk pengujian.
 *
 * Di dalam Fiber, respons disuspensikan agar tidak tertangkap oleh
 * catch (Throwable) yang memang ada di beberapa handler. Ini meniru
 * perilaku respond() produksi yang menghentikan pemrosesan request.
 *
 * Di luar Fiber, mekanisme exception lama tetap dipertahankan.
 */
function respond(int $status, array $payload): void
{
    // Kompatibilitas dengan test Receipts yang sudah ada.
    if (
        ($GLOBALS['pd_gapura_capture_receipt_success'] ?? false) === true
        && $status === 201
    ) {
        $GLOBALS['pd_gapura_captured_response'] = [
            'statusCode' => $status,
            'payload' => $payload
        ];

        return;
    }

    if (Fiber::getCurrent() !== null) {
        Fiber::suspend(new UnitTestResponseException($status, $payload));
        return;
    }

    throw new UnitTestResponseException($status, $payload);
}
