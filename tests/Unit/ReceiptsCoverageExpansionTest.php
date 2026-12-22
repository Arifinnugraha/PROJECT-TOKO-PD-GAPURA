<?php

declare(strict_types=1);

require_once __DIR__ . '/CoverageExpansionTestCase.php';

final class ReceiptsCoverageExpansionTest extends CoverageExpansionTestCase
{
    private Closure $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = require __DIR__ . '/../../app/modules/receipts.php';
    }

    private function validReceiptInput(array $override = []): array
    {
        return array_replace([
            'id_supplier' => 3,
            'tanggal_masuk' => '2026-12-22',
            'items' => [['id_barang' => 10, 'jumlah' => 2, 'harga_beli' => 10000]]
        ], $override);
    }

    public function testReceiptsReturnsFalseForDifferentRoute(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        self::assertFalse($this->invokeHandler($this->handler, $pdo, 'products', 'GET'));
    }

    public function testReceiptsRejectsNonOwner(): void
    {
        $GLOBALS['pd_gapura_test_user'] = ['id_user' => 9, 'role' => 'kasir'];
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'GET'), 403);
        self::assertFalse($response->payload['success']);
    }

    public function testGetReceiptHistory(): void
    {
        $_GET = [];
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('fetchAll')->willReturn([['id_barang_masuk' => 501]]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('query')->with(self::stringContains('FROM barang_masuk bm'))->willReturn($statement);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'GET'), 200);
        self::assertSame(501, $response->payload['data'][0]['id_barang_masuk']);
    }

    public function testGetReceiptDetail(): void
    {
        $_GET = ['id' => 501];
        $header = $this->createMock(PDOStatement::class);
        $header->expects(self::once())->method('execute')->with([501])->willReturn(true);
        $header->expects(self::once())->method('fetch')->willReturn(['id_barang_masuk' => 501]);
        $detail = $this->createMock(PDOStatement::class);
        $detail->expects(self::once())->method('execute')->with([501])->willReturn(true);
        $detail->expects(self::once())->method('fetchAll')->willReturn([['nama_barang' => 'Baut']]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(2))->method('prepare')->willReturnCallback(
            static fn(string $sql): PDOStatement => str_contains($sql, 'FROM detail_barang_masuk dbm') ? $detail : $header
        );
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'GET'), 200);
        self::assertSame(501, $response->payload['data']['receipt']['id_barang_masuk']);
        self::assertCount(1, $response->payload['data']['items']);
    }

    public function testGetReceiptDetailReturnsNotFound(): void
    {
        $_GET = ['id' => 404];
        $header = $this->createMock(PDOStatement::class);
        $header->expects(self::once())->method('execute')->with([404])->willReturn(true);
        $header->expects(self::once())->method('fetch')->willReturn(false);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($header);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'GET'), 404);
        self::assertSame('Data penerimaan tidak ditemukan.', $response->payload['message']);
    }

    public function testGetReceiptHistoryReturnsServerErrorWhenQueryFails(): void
    {
        $_GET = [];
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('query')->willThrowException(new RuntimeException('db error'));
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'GET'), 500);
        self::assertSame('Gagal mengambil riwayat penerimaan barang.', $response->payload['message']);
    }



    public function testReceiptsRejectsMoreThanOneHundredRows(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $items = array_fill(0, 101, ['id_barang' => 10, 'jumlah' => 1, 'harga_beli' => 100]);
        $response = $this->assertHttp($this->invokeHandler(
            $this->handler,
            $pdo,
            'receipts',
            'POST',
            $this->validReceiptInput(['items' => $items])
        ), 422);
        self::assertSame('Pilih minimal satu barang dan maksimal 100 baris barang.', $response->payload['message']);
    }

    public function testReceiptsReturnsServerErrorWhenReceiptDetailQueryFails(): void
    {
        $_GET = ['id' => 501];
        $header = $this->createMock(PDOStatement::class);
        $header->expects(self::once())->method('execute')->with([501])->willReturn(true);
        $header->expects(self::once())->method('fetch')->willReturn(['id_barang_masuk' => 501]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(2))->method('prepare')->willReturnCallback(
            static function (string $sql) use ($header): PDOStatement {
                if (str_contains($sql, 'FROM detail_barang_masuk dbm')) {
                    throw new RuntimeException('detail query failed');
                }
                return $header;
            }
        );
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'GET'), 500);
        self::assertSame('Gagal mengambil detail penerimaan barang.', $response->payload['message']);
    }

    public function testReceiptsRejectsUnsupportedMethod(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'PATCH'), 405);
        self::assertSame('Gunakan GET atau POST.', $response->payload['message']);
    }

    public function testReceiptsRejectsInvalidDate(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $response = $this->assertHttp($this->invokeHandler(
            $this->handler, $pdo, 'receipts', 'POST', $this->validReceiptInput(['tanggal_masuk' => '2026-02-30'])
        ), 422);
        self::assertSame('Tanggal penerimaan tidak valid.', $response->payload['message']);
    }

    public function testReceiptsRejectsEmptyItemList(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $response = $this->assertHttp($this->invokeHandler(
            $this->handler, $pdo, 'receipts', 'POST', $this->validReceiptInput(['items' => []])
        ), 422);
        self::assertSame('Pilih minimal satu barang dan maksimal 100 baris barang.', $response->payload['message']);
    }

    public function testReceiptsRejectsInactiveSupplier(): void
    {
        $supplier = $this->createMock(PDOStatement::class);
        $supplier->expects(self::once())->method('execute')->with([3])->willReturn(true);
        $supplier->expects(self::once())->method('fetchColumn')->willReturn(false);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($supplier);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'POST', $this->validReceiptInput()), 422);
        self::assertSame('Supplier tidak ditemukan atau sudah nonaktif.', $response->payload['message']);
    }

    public function testReceiptsRejectsNonArrayItem(): void
    {
        $supplier = $this->createMock(PDOStatement::class);
        $supplier->expects(self::once())->method('execute')->with([3])->willReturn(true);
        $supplier->expects(self::once())->method('fetchColumn')->willReturn(3);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($supplier);
        $response = $this->assertHttp($this->invokeHandler(
            $this->handler, $pdo, 'receipts', 'POST', $this->validReceiptInput(['items' => ['salah-format']])
        ), 422);
        self::assertSame('Format detail barang tidak valid.', $response->payload['message']);
    }

    public function testReceiptsRejectsInvalidItemValues(): void
    {
        $supplier = $this->createMock(PDOStatement::class);
        $supplier->expects(self::once())->method('execute')->with([3])->willReturn(true);
        $supplier->expects(self::once())->method('fetchColumn')->willReturn(3);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($supplier);
        $response = $this->assertHttp($this->invokeHandler(
            $this->handler,
            $pdo,
            'receipts',
            'POST',
            $this->validReceiptInput(['items' => [['id_barang' => 0, 'jumlah' => 0, 'harga_beli' => -1]]])
        ), 422);
        self::assertSame('Setiap barang harus memiliki produk, jumlah minimal 1, dan harga beli yang valid.', $response->payload['message']);
    }

    public function testReceiptsRollsBackWhenProductIsInactive(): void
    {
        $supplier = $this->createMock(PDOStatement::class);
        $supplier->expects(self::once())->method('execute')->with([3])->willReturn(true);
        $supplier->expects(self::once())->method('fetchColumn')->willReturn(3);
        $product = $this->createMock(PDOStatement::class);
        $product->expects(self::once())->method('execute')->with([10])->willReturn(true);
        $product->expects(self::once())->method('fetchColumn')->willReturn(false);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(2))->method('prepare')->willReturnCallback(
            static fn(string $sql): PDOStatement => str_contains($sql, 'FROM supplier') ? $supplier : $product
        );
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'POST', $this->validReceiptInput()), 422);
        self::assertSame('Salah satu barang tidak ditemukan atau sudah nonaktif.', $response->payload['message']);
    }

    public function testReceiptsReturnsServerErrorWhenReceiptHeaderInsertFails(): void
    {
        $supplier = $this->createMock(PDOStatement::class);
        $supplier->expects(self::once())->method('execute')->with([3])->willReturn(true);
        $supplier->expects(self::once())->method('fetchColumn')->willReturn(3);
        $product = $this->createMock(PDOStatement::class);
        $product->expects(self::once())->method('execute')->with([10])->willReturn(true);
        $product->expects(self::once())->method('fetchColumn')->willReturn(10);
        $header = $this->createMock(PDOStatement::class);
        $header->expects(self::once())->method('execute')->with(['2026-12-22', 3, 7])->willReturn(true);
        $header->expects(self::once())->method('fetchColumn')->willReturn(0);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(3))->method('prepare')->willReturnCallback(
            static function (string $sql) use ($supplier, $product, $header): PDOStatement {
                if (str_contains($sql, 'FROM supplier')) return $supplier;
                if (str_contains($sql, 'FOR UPDATE')) return $product;
                return $header;
            }
        );
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'POST', $this->validReceiptInput()), 500);
        self::assertSame('Penerimaan barang gagal disimpan. Tidak ada perubahan stok yang diterapkan.', $response->payload['message']);
    }

    public function testReceiptsRollsBackWhenStockUpdateDoesNotAffectRow(): void
    {
        $supplier = $this->createMock(PDOStatement::class);
        $supplier->method('execute')->with([3])->willReturn(true);
        $supplier->method('fetchColumn')->willReturn(3);
        $product = $this->createMock(PDOStatement::class);
        $product->method('execute')->with([10])->willReturn(true);
        $product->method('fetchColumn')->willReturn(10);
        $header = $this->createMock(PDOStatement::class);
        $header->method('execute')->with(['2026-12-22', 3, 7])->willReturn(true);
        $header->method('fetchColumn')->willReturn(501);
        $detail = $this->createMock(PDOStatement::class);
        $detail->expects(self::once())->method('execute')->with([501, 10, 2, 10000.0])->willReturn(true);
        $stock = $this->createMock(PDOStatement::class);
        $stock->expects(self::once())->method('execute')->with([2, 10000.0, 10])->willReturn(true);
        $stock->expects(self::once())->method('rowCount')->willReturn(0);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(5))->method('prepare')->willReturnCallback(
            static function (string $sql) use ($supplier, $product, $header, $detail, $stock): PDOStatement {
                if (str_contains($sql, 'FROM supplier')) return $supplier;
                if (str_contains($sql, 'FOR UPDATE')) return $product;
                if (str_contains($sql, 'INSERT INTO barang_masuk')) return $header;
                if (str_contains($sql, 'INSERT INTO detail_barang_masuk')) return $detail;
                if (str_contains($sql, 'UPDATE barang')) return $stock;
                throw new LogicException('SQL Receipts tidak dikenali: ' . $sql);
            }
        );
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'receipts', 'POST', $this->validReceiptInput()), 422);
        self::assertSame('Gagal memperbarui stok salah satu barang.', $response->payload['message']);
    }
}
