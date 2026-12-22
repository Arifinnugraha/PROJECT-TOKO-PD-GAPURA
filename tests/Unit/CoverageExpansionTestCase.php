<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Base test untuk menjalankan handler di dalam Fiber.
 * Dengan begitu, respond() dapat menghentikan handler tanpa tertangkap
 * oleh catch (Throwable) milik handler yang sedang diuji.
 */
abstract class CoverageExpansionTestCase extends TestCase
{
    protected array $savedGet = [];
    protected bool $hadTestUser = false;
    protected mixed $savedTestUser = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->savedGet = $_GET;
        $this->hadTestUser = array_key_exists('pd_gapura_test_user', $GLOBALS);
        $this->savedTestUser = $GLOBALS['pd_gapura_test_user'] ?? null;
        $GLOBALS['pd_gapura_test_user'] = [
            'id_user' => 7,
            'role' => 'pemilik'
        ];
        unset($GLOBALS['pd_gapura_capture_receipt_success']);
        unset($GLOBALS['pd_gapura_captured_response']);
    }

    protected function tearDown(): void
    {
        $_GET = $this->savedGet;
        if ($this->hadTestUser) {
            $GLOBALS['pd_gapura_test_user'] = $this->savedTestUser;
        } else {
            unset($GLOBALS['pd_gapura_test_user']);
        }
        unset($GLOBALS['pd_gapura_capture_receipt_success']);
        unset($GLOBALS['pd_gapura_captured_response']);
        parent::tearDown();
    }

    protected function invokeHandler(
        Closure $handler,
        PDO $pdo,
        string $route,
        string $method,
        array $input = []
    ): mixed {
        $fiber = new Fiber(
            static fn() => $handler($pdo, $route, $method, $input)
        );

        try {
            $result = $fiber->start();
        } catch (Throwable $error) {
            return $error;
        }

        if ($result instanceof UnitTestResponseException) {
            return $result;
        }

        if ($fiber->isTerminated()) {
            return $fiber->getReturn();
        }

        return $result;
    }

    protected function assertHttp(mixed $result, int $status): UnitTestResponseException
    {
        self::assertInstanceOf(UnitTestResponseException::class, $result);
        self::assertSame($status, $result->statusCode);
        return $result;
    }

    protected function validProductInput(array $override = []): array
    {
        return array_replace([
            'kode_barang' => 'brg001',
            'nama_barang' => 'Baut 8 mm',
            'kategori' => 'Material',
            'satuan' => 'pcs',
            'harga_beli' => 5000,
            'harga_satuan' => 7500,
            'stok' => 10,
            'stok_minimum' => 2,
            'lokasi_penyimpanan' => 'Rak A',
            'keterangan' => 'Barang uji'
        ], $override);
    }
}
