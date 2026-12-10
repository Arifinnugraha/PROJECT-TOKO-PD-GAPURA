<?php
declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$route = trim((string)($_GET['route'] ?? ''), '/');
$input = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) ? body() : [];

// Semua mutasi selain login wajib membawa token CSRF dari sesi aktif.
if (!($route === 'auth/login' && $method === 'POST') && !in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        respond(419, ['success' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.']);
    }
}

// Setiap endpoint diarahkan ke modul sesuai tanggung jawab fiturnya.
$routeModules = [
    'auth/login' => 'auth.php',
    'auth/me' => 'auth.php',
    'auth/logout' => 'auth.php',
    'dashboard' => 'dashboard.php',
    'products' => 'inventory.php',
    'suppliers' => 'suppliers.php',
    'receipts' => 'receipts.php',
    'sales' => 'sales.php',
    'payments' => 'payments.php',
    'reports' => 'reports.php',
    'access-requests' => 'access-requests.php',
    'logs' => 'logs.php',
];

try {
    $moduleFile = $routeModules[$route] ?? null;
    if ($moduleFile === null) {
        respond(404, ['success' => false, 'message' => 'Endpoint API tidak ditemukan.']);
    }

    $handler = require __DIR__ . '/app/modules/' . $moduleFile;
    if (!is_callable($handler)) {
        throw new RuntimeException('Handler API tidak dapat dimuat: ' . $moduleFile);
    }

    $handled = $handler($pdo, $route, $method, $input);
    if (!$handled) {
        respond(404, ['success' => false, 'message' => 'Endpoint API tidak ditemukan.']);
    }

    respond(405, ['success' => false, 'message' => 'Method tidak didukung.']);
} catch (DomainException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    respond(422, ['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    respond(500, ['success' => false, 'message' => 'Terjadi kesalahan pada server. Periksa log PHP untuk detail teknis.']);
}
