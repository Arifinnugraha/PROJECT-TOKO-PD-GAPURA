<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ReceiptsTest extends TestCase
{
    private Closure $receiptsHandler;

    protected function setUp(): void
    {
        parent::setUp();

        $GLOBALS['pd_gapura_test_user'] = [
            'id_user' => 7,
            'role' => 'pemilik'
        ];

        $GLOBALS['pd_gapura_capture_receipt_success'] = false;

        unset($GLOBALS['pd_gapura_captured_response']);

        $this->receiptsHandler = require __DIR__ . '/../../app/modules/receipts.php';
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['pd_gapura_test_user']);
        unset($GLOBALS['pd_gapura_capture_receipt_success']);
        unset($GLOBALS['pd_gapura_captured_response']);

        parent::tearDown();
    }

    /**
     * REC-01: Menguji penyimpanan penerimaan barang dengan input valid.
     */
    public function testReceiptsStoresValidReceiptAndUpdatesStock(): void
    {
        $GLOBALS['pd_gapura_capture_receipt_success'] = true;

        $pdo = $this->createSuccessfulReceiptPdo(1);

        ($this->receiptsHandler)(
            $pdo,
            'receipts',
            'POST',
            $this->makeReceiptInput(1)
        );

        $response = $GLOBALS['pd_gapura_captured_response'] ?? null;

        self::assertIsArray($response);
        self::assertSame(201, $response['statusCode']);
        self::assertTrue($response['payload']['success']);
        self::assertSame(
            501,
            $response['payload']['data']['id_barang_masuk']
        );
    }

    /**
     * REC-02: Menguji penolakan ID supplier yang tidak valid.
     */
    public function testReceiptsRejectsInvalidSupplierId(): void
    {
        $pdo = $this->createMock(PDO::class);

        $pdo->expects($this->never())
            ->method('prepare');

        $input = $this->makeReceiptInput(1);
        $input['id_supplier'] = 0;

        try {
            ($this->receiptsHandler)(
                $pdo,
                'receipts',
                'POST',
                $input
            );

            self::fail('Seharusnya sistem menolak ID supplier yang tidak valid.');
        } catch (UnitTestResponseException $e) {
            self::assertSame(422, $e->statusCode);
            self::assertFalse($e->payload['success']);
            self::assertSame(
                'Supplier wajib dipilih.',
                $e->payload['message']
            );
        }
    }

    /**
     * REC-03: Menguji batas maksimum tepat 100 baris barang.
     */
    public function testReceiptsAcceptsExactly100ItemRows(): void
    {
        $GLOBALS['pd_gapura_capture_receipt_success'] = true;

        $pdo = $this->createSuccessfulReceiptPdo(100);

        $input = $this->makeReceiptInput(100);

        self::assertCount(100, $input['items']);

        ($this->receiptsHandler)(
            $pdo,
            'receipts',
            'POST',
            $input
        );

        $response = $GLOBALS['pd_gapura_captured_response'] ?? null;

        self::assertIsArray($response);
        self::assertSame(201, $response['statusCode']);
        self::assertTrue($response['payload']['success']);
        self::assertSame(
            501,
            $response['payload']['data']['id_barang_masuk']
        );
    }

    /**
     * Membuat data penerimaan barang untuk pengujian.
     */
    private function makeReceiptInput(int $itemCount): array
    {
        $items = [];

        for ($i = 1; $i <= $itemCount; $i++) {
            $items[] = [
                'id_barang' => $i,
                'jumlah' => 2,
                'harga_beli' => 10000 + $i
            ];
        }

        return [
            'id_supplier' => 3,
            'tanggal_masuk' => '2026-12-22',
            'items' => $items
        ];
    }

    /**
     * Membuat mock PDO untuk alur penerimaan yang berhasil.
     */
    private function createSuccessfulReceiptPdo(int $itemCount): PDO
    {
        // Mock pemeriksaan supplier.
        $supplierStatement = $this->createMock(PDOStatement::class);

        $supplierStatement->expects($this->once())
            ->method('execute')
            ->with([3])
            ->willReturn(true);

        $supplierStatement->expects($this->once())
            ->method('fetchColumn')
            ->willReturn(3);

        // Mock pemeriksaan barang aktif.
        $checkProductStatement = $this->createMock(PDOStatement::class);

        $checkProductStatement->expects($this->exactly($itemCount))
            ->method('execute')
            ->with($this->callback(
                static function ($params): bool {
                    return is_array($params)
                        && count($params) === 1
                        && is_int($params[0])
                        && $params[0] > 0;
                }
            ))
            ->willReturn(true);

        $checkProductStatement->expects($this->exactly($itemCount))
            ->method('fetchColumn')
            ->willReturn(1);

        // Mock penyimpanan header penerimaan.
        $receiptStatement = $this->createMock(PDOStatement::class);

        $receiptStatement->expects($this->once())
            ->method('execute')
            ->with(['2026-12-22', 3, 7])
            ->willReturn(true);

        $receiptStatement->expects($this->once())
            ->method('fetchColumn')
            ->willReturn(501);

        // Mock penyimpanan detail penerimaan.
        $detailStatement = $this->createMock(PDOStatement::class);

        $detailStatement->expects($this->exactly($itemCount))
            ->method('execute')
            ->with($this->callback(
                static function ($params): bool {
                    return is_array($params)
                        && count($params) === 4
                        && $params[0] === 501
                        && is_int($params[1])
                        && $params[1] > 0
                        && $params[2] === 2
                        && is_float($params[3]);
                }
            ))
            ->willReturn(true);

        // Mock pembaruan stok dan harga beli.
        $updateStockStatement = $this->createMock(PDOStatement::class);

        $updateStockStatement->expects($this->exactly($itemCount))
            ->method('execute')
            ->with($this->callback(
                static function ($params): bool {
                    return is_array($params)
                        && count($params) === 3
                        && $params[0] === 2
                        && is_float($params[1])
                        && is_int($params[2])
                        && $params[2] > 0;
                }
            ))
            ->willReturn(true);

        $updateStockStatement->expects($this->exactly($itemCount))
            ->method('rowCount')
            ->willReturn(1);

        // Mock pencatatan aktivitas.
        $activityStatement = $this->createMock(PDOStatement::class);

        $activityStatement->expects($this->once())
            ->method('execute')
            ->with([
                7,
                'PENERIMAAN BARANG',
                'Mencatat barang masuk #501.'
            ])
            ->willReturn(true);

        // Mock koneksi database.
        $pdo = $this->getMockBuilder(PDO::class)
            ->disableOriginalConstructor()
            ->onlyMethods([
                'prepare',
                'beginTransaction',
                'inTransaction',
                'commit',
                'rollBack'
            ])
            ->getMock();

        $pdo->expects($this->exactly(6))
            ->method('prepare')
            ->with($this->anything())
            ->willReturnCallback(
                static function (string $sql) use (
                    $supplierStatement,
                    $checkProductStatement,
                    $receiptStatement,
                    $detailStatement,
                    $updateStockStatement,
                    $activityStatement
                ): PDOStatement {
                    if (str_contains($sql, 'FROM supplier')) {
                        return $supplierStatement;
                    }

                    if (
                        str_contains($sql, 'SELECT id_barang')
                        && str_contains($sql, 'FOR UPDATE')
                    ) {
                        return $checkProductStatement;
                    }

                    if (str_contains($sql, 'INSERT INTO barang_masuk')) {
                        return $receiptStatement;
                    }

                    if (str_contains($sql, 'INSERT INTO detail_barang_masuk')) {
                        return $detailStatement;
                    }

                    if (str_contains($sql, 'UPDATE barang')) {
                        return $updateStockStatement;
                    }

                    if (str_contains($sql, 'INSERT INTO aktivitas_log')) {
                        return $activityStatement;
                    }

                    throw new LogicException(
                        'SQL tidak dikenali dalam test: ' . $sql
                    );
                }
            );

        $pdo->expects($this->once())
            ->method('beginTransaction')
            ->willReturn(true);

        $pdo->expects($this->once())
            ->method('commit')
            ->willReturn(true);

        $pdo->expects($this->never())
            ->method('rollBack');

        return $pdo;
    }
}
