<?php

declare(strict_types=1);

require_once __DIR__ . '/CoverageExpansionTestCase.php';

final class SalesCoverageExpansionTest extends CoverageExpansionTestCase
{
    private Closure $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = require __DIR__ . '/../../app/modules/sales.php';
    }

    public function testGetSalesListForOwner(): void
    {
        $_GET = [];
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->with()->willReturn(true);
        $statement->expects(self::once())->method('fetchAll')->willReturn([['id_transaksi' => 41]]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($statement);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'sales', 'GET'), 200);
        self::assertSame(41, $response->payload['data'][0]['id_transaksi']);
    }

    public function testGetSalesListForCashierIsFilteredByUser(): void
    {
        $_GET = [];
        $GLOBALS['pd_gapura_test_user'] = ['id_user' => 9, 'role' => 'kasir'];
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->with([9])->willReturn(true);
        $statement->expects(self::once())->method('fetchAll')->willReturn([]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->with(self::stringContains('WHERE t.id_user = ?'))->willReturn($statement);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'sales', 'GET'), 200);
        self::assertSame([], $response->payload['data']);
    }

    public function testGetSaleDetailWithItemsAndPayments(): void
    {
        $_GET = ['id' => 41];
        $sale = $this->createMock(PDOStatement::class);
        $sale->expects(self::once())->method('execute')->with([41])->willReturn(true);
        $sale->expects(self::once())->method('fetch')->willReturn(['id_transaksi' => 41, 'id_user' => 7]);
        $items = $this->createMock(PDOStatement::class);
        $items->expects(self::once())->method('execute')->with([41])->willReturn(true);
        $items->expects(self::once())->method('fetchAll')->willReturn([['id_barang' => 1]]);
        $payments = $this->createMock(PDOStatement::class);
        $payments->expects(self::once())->method('execute')->with([41])->willReturn(true);
        $payments->expects(self::once())->method('fetchAll')->willReturn([['metode_pembayaran' => 'Tunai']]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(3))->method('prepare')->willReturnCallback(
            static function (string $sql) use ($sale, $items, $payments): PDOStatement {
                if (str_contains($sql, 'FROM detail_transaksi')) return $items;
                if (str_contains($sql, 'FROM pembayaran')) return $payments;
                return $sale;
            }
        );
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'sales', 'GET'), 200);
        self::assertSame(41, $response->payload['data']['sale']['id_transaksi']);
        self::assertCount(1, $response->payload['data']['items']);
        self::assertCount(1, $response->payload['data']['payments']);
    }

    public function testGetSaleDetailReturnsNotFoundWhenMissing(): void
    {
        $_GET = ['id' => 404];
        $sale = $this->createMock(PDOStatement::class);
        $sale->expects(self::once())->method('execute')->with([404])->willReturn(true);
        $sale->expects(self::once())->method('fetch')->willReturn(false);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($sale);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'sales', 'GET'), 404);
        self::assertSame('Transaksi tidak ditemukan.', $response->payload['message']);
    }

    public function testCashierCannotViewAnotherUsersSale(): void
    {
        $_GET = ['id' => 41];
        $GLOBALS['pd_gapura_test_user'] = ['id_user' => 9, 'role' => 'kasir'];
        $sale = $this->createMock(PDOStatement::class);
        $sale->expects(self::once())->method('execute')->with([41])->willReturn(true);
        $sale->expects(self::once())->method('fetch')->willReturn(['id_transaksi' => 41, 'id_user' => 7]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($sale);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'sales', 'GET'), 404);
        self::assertSame('Transaksi tidak ditemukan.', $response->payload['message']);
    }

    public function testSalesRejectsUnsupportedMethod(): void
    {
        $_GET = [];
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'sales', 'PATCH'), 405);
        self::assertSame('Gunakan GET atau POST.', $response->payload['message']);
    }

    public function testSalesRejectsEmptyCart(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => [], 'metode_pembayaran' => 'Tunai', 'jumlah_bayar' => 0
        ]), 422);
        self::assertSame('Keranjang transaksi masih kosong.', $response->payload['message']);
    }

    public function testSalesRejectsUnsupportedPaymentMethod(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => [['id_barang' => 10, 'jumlah' => 1]],
            'metode_pembayaran' => 'Kartu', 'jumlah_bayar' => 100
        ]), 422);
        self::assertSame('Pilih metode pembayaran yang tersedia.', $response->payload['message']);
    }

    public function testSalesRejectsInvalidPaidAmount(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => [['id_barang' => 10, 'jumlah' => 1]],
            'metode_pembayaran' => 'Tunai', 'jumlah_bayar' => 'bukan-angka'
        ]), 422);
        self::assertSame('Jumlah pembayaran harus berupa angka minimal 0.', $response->payload['message']);
    }

    public function testSalesRejectsNonArrayItem(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('beginTransaction');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => ['format-salah'], 'metode_pembayaran' => 'Tunai', 'jumlah_bayar' => 100
        ]), 422);
        self::assertSame('Produk wajib dipilih dan jumlah harus bilangan bulat minimal 1.', $response->payload['message']);
    }

    public function testSalesRejectsMissingProductAndRollsBack(): void
    {
        $product = $this->createMock(PDOStatement::class);
        $product->expects(self::once())->method('execute')->with([10])->willReturn(true);
        $product->expects(self::once())->method('fetch')->willReturn(false);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($product);
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        $result = $this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => [['id_barang' => 10, 'jumlah' => 1]],
            'metode_pembayaran' => 'Tunai', 'jumlah_bayar' => 100
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame('Salah satu barang tidak ditemukan atau sudah nonaktif.', $result->getMessage());
    }

    public function testSalesRejectsInsufficientStockAndRollsBack(): void
    {
        $product = $this->createMock(PDOStatement::class);
        $product->expects(self::once())->method('execute')->with([10])->willReturn(true);
        $product->expects(self::once())->method('fetch')->willReturn([
            'id_barang' => 10, 'nama_barang' => 'Baut 8 mm', 'harga_satuan' => 100, 'stok' => 1
        ]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($product);
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        $result = $this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => [['id_barang' => 10, 'jumlah' => 2]],
            'metode_pembayaran' => 'Tunai', 'jumlah_bayar' => 200
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertStringContainsString('Stok Baut 8 mm tidak mencukupi.', $result->getMessage());
    }

    public function testSalesRejectsPaymentAmountDifferentFromTotal(): void
    {
        $product = $this->createMock(PDOStatement::class);
        $product->expects(self::once())->method('execute')->with([10])->willReturn(true);
        $product->expects(self::once())->method('fetch')->willReturn([
            'id_barang' => 10, 'nama_barang' => 'Baut', 'harga_satuan' => 100, 'stok' => 5
        ]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($product);
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        $result = $this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => [['id_barang' => 10, 'jumlah' => 1]],
            'metode_pembayaran' => 'Tunai', 'jumlah_bayar' => 99
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame('Jumlah pembayaran harus sama dengan total transaksi. Pilih Belum Dibayar untuk transaksi yang belum dibayar.', $result->getMessage());
    }

    public function testSalesRequiresUnpaidMethodWhenPaidIsZero(): void
    {
        $product = $this->createMock(PDOStatement::class);
        $product->expects(self::once())->method('execute')->with([10])->willReturn(true);
        $product->expects(self::once())->method('fetch')->willReturn([
            'id_barang' => 10, 'nama_barang' => 'Baut', 'harga_satuan' => 100, 'stok' => 5
        ]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($product);
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        $result = $this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => [['id_barang' => 10, 'jumlah' => 1]],
            'metode_pembayaran' => 'Tunai', 'jumlah_bayar' => 0
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame('Gunakan metode Belum Dibayar jika belum ada pembayaran.', $result->getMessage());
    }

    public function testSalesRequiresPaidMethodWhenAmountIsPositive(): void
    {
        $product = $this->createMock(PDOStatement::class);
        $product->expects(self::once())->method('execute')->with([10])->willReturn(true);
        $product->expects(self::once())->method('fetch')->willReturn([
            'id_barang' => 10, 'nama_barang' => 'Baut', 'harga_satuan' => 100, 'stok' => 5
        ]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($product);
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        $result = $this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => [['id_barang' => 10, 'jumlah' => 1]],
            'metode_pembayaran' => 'Belum Dibayar', 'jumlah_bayar' => 100
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame('Pilih Tunai, Transfer, atau QRIS untuk pembayaran lunas.', $result->getMessage());
    }



    private function createSuccessfulUnpaidSalePdo(): PDO
    {
        $product = $this->createMock(PDOStatement::class);
        $product->expects(self::once())->method('execute')->with([10])->willReturn(true);
        $product->expects(self::once())->method('fetch')->willReturn([
            'id_barang' => 10,
            'nama_barang' => 'Baut',
            'harga_satuan' => 100.0,
            'stok' => 2
        ]);

        $sale = $this->createMock(PDOStatement::class);
        $sale->expects(self::once())->method('execute')->with([7, 200.0, 'Belum Lunas'])->willReturn(true);
        $sale->expects(self::once())->method('fetchColumn')->willReturn(701);

        $detail = $this->createMock(PDOStatement::class);
        $detail->expects(self::once())->method('execute')->with([701, 10, 2, 100.0, 200.0])->willReturn(true);

        $stock = $this->createMock(PDOStatement::class);
        $stock->expects(self::once())->method('execute')->with([2, 10, 2])->willReturn(true);
        $stock->expects(self::once())->method('rowCount')->willReturn(1);

        $payment = $this->createMock(PDOStatement::class);
        $payment->expects(self::once())->method('execute')->with([701, 0.0, 'Belum Dibayar', 'Belum Lunas'])->willReturn(true);

        $activity = $this->createMock(PDOStatement::class);
        $activity->expects(self::once())->method('execute')->with([
            7,
            'TRANSAKSI PENJUALAN',
            'Menyimpan transaksi #701 dengan total 200.'
        ])->willReturn(true);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(6))->method('prepare')->willReturnCallback(
            static function (string $sql) use ($product, $sale, $detail, $stock, $payment, $activity): PDOStatement {
                if (str_contains($sql, 'SELECT id_barang, nama_barang')) return $product;
                if (str_contains($sql, 'INSERT INTO transaksi')) return $sale;
                if (str_contains($sql, 'INSERT INTO detail_transaksi')) return $detail;
                if (str_contains($sql, 'UPDATE barang')) return $stock;
                if (str_contains($sql, 'INSERT INTO pembayaran')) return $payment;
                if (str_contains($sql, 'INSERT INTO aktivitas_log')) return $activity;
                throw new LogicException('SQL Sales tidak dikenali: ' . $sql);
            }
        );
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('commit')->willReturn(true);
        return $pdo;
    }

    public function testSalesMergesDuplicateItemsAndAcceptsUnpaidTransaction(): void
    {
        $pdo = $this->createSuccessfulUnpaidSalePdo();
        $result = $this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => [
                ['id_barang' => 10, 'jumlah' => 1],
                ['id_barang' => 10, 'jumlah' => 1]
            ],
            'metode_pembayaran' => 'Belum Dibayar',
            'jumlah_bayar' => 0
        ]);
        $response = $this->assertHttp($result, 201);
        self::assertSame(701, $response->payload['data']['id_transaksi']);
        self::assertSame(200.0, $response->payload['data']['total']);
        self::assertSame('Belum Lunas', $response->payload['data']['status_transaksi']);
    }

    public function testSalesRollsBackWhenStockUpdateAffectsNoRows(): void
    {
        $product = $this->createMock(PDOStatement::class);
        $product->expects(self::once())->method('execute')->with([10])->willReturn(true);
        $product->expects(self::once())->method('fetch')->willReturn([
            'id_barang' => 10, 'nama_barang' => 'Baut', 'harga_satuan' => 100.0, 'stok' => 5
        ]);
        $sale = $this->createMock(PDOStatement::class);
        $sale->expects(self::once())->method('execute')->with([7, 100.0, 'Lunas'])->willReturn(true);
        $sale->expects(self::once())->method('fetchColumn')->willReturn(702);
        $detail = $this->createMock(PDOStatement::class);
        $detail->expects(self::once())->method('execute')->with([702, 10, 1, 100.0, 100.0])->willReturn(true);
        $stock = $this->createMock(PDOStatement::class);
        $stock->expects(self::once())->method('execute')->with([1, 10, 1])->willReturn(true);
        $stock->expects(self::once())->method('rowCount')->willReturn(0);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(4))->method('prepare')->willReturnCallback(
            static function (string $sql) use ($product, $sale, $detail, $stock): PDOStatement {
                if (str_contains($sql, 'SELECT id_barang, nama_barang')) return $product;
                if (str_contains($sql, 'INSERT INTO transaksi')) return $sale;
                if (str_contains($sql, 'INSERT INTO detail_transaksi')) return $detail;
                if (str_contains($sql, 'UPDATE barang')) return $stock;
                throw new LogicException('SQL Sales tidak dikenali: ' . $sql);
            }
        );
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);

        $result = $this->invokeHandler($this->handler, $pdo, 'sales', 'POST', [
            'items' => [['id_barang' => 10, 'jumlah' => 1]],
            'metode_pembayaran' => 'Tunai',
            'jumlah_bayar' => 100
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame('Stok barang berubah atau tidak mencukupi. Silakan ulangi transaksi.', $result->getMessage());
    }

    public function testSalesReturnsFalseForDifferentRoute(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        self::assertFalse($this->invokeHandler($this->handler, $pdo, 'products', 'GET'));
    }
}
