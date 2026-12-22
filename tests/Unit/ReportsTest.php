<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ReportsTest extends TestCase
{
    private Closure $reportsHandler;

    private array $originalGet;

    protected function setUp(): void
    {
        parent::setUp();

        // Simpan kondisi GET sebelum test dijalankan.
        $this->originalGet = $_GET;

        // Gunakan pengguna pemilik agar memiliki akses laporan.
        $GLOBALS['pd_gapura_test_user'] = [
            'id_user' => 7,
            'role' => 'pemilik'
        ];

        $this->reportsHandler = require __DIR__ . '/../../app/modules/reports.php';
    }

    protected function tearDown(): void
    {
        // Kembalikan GET ke kondisi semula.
        $_GET = $this->originalGet;

        unset($GLOBALS['pd_gapura_test_user']);

        parent::tearDown();
    }

    /**
     * REP-01: Menguji laporan dengan periode tanggal valid.
     */
    public function testReportsReturnsValidReportData(): void
    {
        $_GET = [
            'start' => '2026-12-01',
            'end' => '2026-12-22'
        ];

        $pdo = $this->createSuccessfulReportsPdo(
            '2026-12-01',
            '2026-12-22'
        );

        try {
            ($this->reportsHandler)(
                $pdo,
                'reports',
                'GET',
                []
            );

            self::fail('Seharusnya sistem memberikan respons HTTP 200.');
        } catch (UnitTestResponseException $e) {
            self::assertSame(200, $e->statusCode);
            self::assertTrue($e->payload['success']);

            self::assertArrayHasKey('sales', $e->payload['data']);
            self::assertArrayHasKey('sale_details', $e->payload['data']);
            self::assertArrayHasKey('receipts', $e->payload['data']);
            self::assertArrayHasKey('receipt_details', $e->payload['data']);
            self::assertArrayHasKey('stock', $e->payload['data']);
            self::assertArrayHasKey('total_sales', $e->payload['data']);

            self::assertCount(1, $e->payload['data']['sales']);
            self::assertCount(1, $e->payload['data']['receipts']);
            self::assertCount(1, $e->payload['data']['sale_details']);
            self::assertCount(1, $e->payload['data']['receipt_details']);
            self::assertCount(1, $e->payload['data']['stock']);

            self::assertSame(
                1500.50,
                $e->payload['data']['total_sales']
            );

            self::assertSame(
                '2026-12-01',
                $e->payload['data']['start']
            );

            self::assertSame(
                '2026-12-22',
                $e->payload['data']['end']
            );
        }
    }

    /**
     * REP-02: Menguji penolakan tanggal yang tidak valid.
     */
    public function testReportsRejectsInvalidDatePeriod(): void
    {
        $_GET = [
            'start' => '2026-02-30',
            'end' => '2026-03-01'
        ];

        $pdo = $this->createMock(PDO::class);

        // Query tidak boleh dijalankan jika tanggal tidak valid.
        $pdo->expects($this->never())
            ->method('prepare');

        $pdo->expects($this->never())
            ->method('query');

        try {
            ($this->reportsHandler)(
                $pdo,
                'reports',
                'GET',
                []
            );

            self::fail('Seharusnya sistem menolak tanggal yang tidak valid.');
        } catch (UnitTestResponseException $e) {
            self::assertSame(422, $e->statusCode);
            self::assertFalse($e->payload['success']);

            self::assertSame(
                'Periode laporan tidak valid. Pastikan tanggal menggunakan format YYYY-MM-DD dan tanggal awal tidak melewati tanggal akhir.',
                $e->payload['message']
            );
        }
    }

    /**
     * REP-03: Menguji periode laporan dalam satu hari.
     * Tanggal awal sama dengan tanggal akhir.
     */
    public function testReportsAcceptsSingleDayPeriod(): void
    {
        $_GET = [
            'start' => '2026-12-22',
            'end' => '2026-12-22'
        ];

        $pdo = $this->createSuccessfulReportsPdo(
            '2026-12-22',
            '2026-12-22'
        );

        try {
            ($this->reportsHandler)(
                $pdo,
                'reports',
                'GET',
                []
            );

            self::fail('Seharusnya sistem memberikan respons HTTP 200.');
        } catch (UnitTestResponseException $e) {
            self::assertSame(200, $e->statusCode);
            self::assertTrue($e->payload['success']);

            self::assertSame(
                '2026-12-22',
                $e->payload['data']['start']
            );

            self::assertSame(
                '2026-12-22',
                $e->payload['data']['end']
            );
        }
    }

    /**
     * Membuat mock PDO untuk seluruh query laporan yang berhasil.
     */
    private function createSuccessfulReportsPdo(
        string $start,
        string $end
    ): PDO {
        // Mock laporan penjualan.
        $salesStatement = $this->createMock(PDOStatement::class);

        $salesStatement->expects($this->once())
            ->method('execute')
            ->with([$start, $end])
            ->willReturn(true);

        $salesStatement->expects($this->once())
            ->method('fetchAll')
            ->willReturn([
                [
                    'id_transaksi' => 42,
                    'tanggal_transaksi' => $start,
                    'kasir' => 'Kasir Test',
                    'total' => '1500.50',
                    'status_transaksi' => 'Lunas'
                ]
            ]);

        // Mock laporan penerimaan barang.
        $receiptsStatement = $this->createMock(PDOStatement::class);

        $receiptsStatement->expects($this->once())
            ->method('execute')
            ->with([$start, $end])
            ->willReturn(true);

        $receiptsStatement->expects($this->once())
            ->method('fetchAll')
            ->willReturn([
                [
                    'id_barang_masuk' => 501,
                    'tanggal_masuk' => $start,
                    'nama_supplier' => 'Supplier Test',
                    'total' => '20000.00'
                ]
            ]);

        // Mock rincian barang terjual.
        $saleDetailsStatement = $this->createMock(PDOStatement::class);

        $saleDetailsStatement->expects($this->once())
            ->method('execute')
            ->with([$start, $end])
            ->willReturn(true);

        $saleDetailsStatement->expects($this->once())
            ->method('fetchAll')
            ->willReturn([
                [
                    'id_transaksi' => 42,
                    'id_barang' => 1,
                    'kode_barang' => 'BRG001',
                    'nama_barang' => 'Barang Test',
                    'satuan' => 'pcs',
                    'jumlah' => 1,
                    'harga_satuan' => '1500.50',
                    'subtotal' => '1500.50'
                ]
            ]);

        // Mock rincian barang diterima.
        $receiptDetailsStatement = $this->createMock(PDOStatement::class);

        $receiptDetailsStatement->expects($this->once())
            ->method('execute')
            ->with([$start, $end])
            ->willReturn(true);

        $receiptDetailsStatement->expects($this->once())
            ->method('fetchAll')
            ->willReturn([
                [
                    'id_barang_masuk' => 501,
                    'id_barang' => 1,
                    'kode_barang' => 'BRG001',
                    'nama_barang' => 'Barang Test',
                    'satuan' => 'pcs',
                    'jumlah' => 2,
                    'harga_beli' => '10000.00',
                    'subtotal' => '20000.00'
                ]
            ]);

        // Mock laporan kondisi stok.
        $stockStatement = $this->createMock(PDOStatement::class);

        $stockStatement->expects($this->once())
            ->method('fetchAll')
            ->willReturn([
                [
                    'kode_barang' => 'BRG001',
                    'nama_barang' => 'Barang Test',
                    'kategori' => 'Umum',
                    'stok' => 10,
                    'satuan' => 'pcs',
                    'stok_minimum' => 2,
                    'status_stok' => 'Aman'
                ]
            ]);

        // Mock total penjualan lunas.
        $sumStatement = $this->createMock(PDOStatement::class);

        $sumStatement->expects($this->once())
            ->method('execute')
            ->with([$start, $end])
            ->willReturn(true);

        $sumStatement->expects($this->once())
            ->method('fetchColumn')
            ->willReturn('1500.50');

        // Mock koneksi PDO.
        $pdo = $this->getMockBuilder(PDO::class)
            ->disableOriginalConstructor()
            ->onlyMethods([
                'prepare',
                'query'
            ])
            ->getMock();

        // Lima query menggunakan prepare().
        $pdo->expects($this->exactly(5))
            ->method('prepare')
            ->with($this->anything())
            ->willReturnCallback(
                static function (string $sql) use (
                    $salesStatement,
                    $receiptsStatement,
                    $saleDetailsStatement,
                    $receiptDetailsStatement,
                    $sumStatement
                ): PDOStatement {

                    // Total penjualan lunas.
                    if (str_contains($sql, 'COALESCE(SUM(total)')) {
                        return $sumStatement;
                    }

                    // Data utama penjualan.
                    if (str_contains($sql, 'FROM transaksi t')) {
                        return $salesStatement;
                    }

                    // Data utama penerimaan barang.
                    // Pencocokan menggunakan nama tabel agar
                    // tidak bergantung pada format SELECT atau spasi.
                    if (str_contains($sql, 'FROM barang_masuk bm')) {
                        return $receiptsStatement;
                    }

                    // Rincian barang terjual.
                    if (str_contains($sql, 'FROM detail_transaksi dt')) {
                        return $saleDetailsStatement;
                    }

                    // Rincian barang diterima.
                    if (str_contains($sql, 'FROM detail_barang_masuk d')) {
                        return $receiptDetailsStatement;
                    }

                    throw new LogicException(
                        'SQL laporan tidak dikenali dalam test: ' . $sql
                    );
                }
            );

        // Satu query khusus untuk data stok barang.
        $pdo->expects($this->once())
            ->method('query')
            ->with($this->stringContains('SELECT'))
            ->willReturn($stockStatement);

        return $pdo;
    }
}
