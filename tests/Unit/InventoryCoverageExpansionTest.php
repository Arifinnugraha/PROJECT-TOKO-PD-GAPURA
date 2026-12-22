<?php

declare(strict_types=1);

require_once __DIR__ . '/CoverageExpansionTestCase.php';

final class InventoryCoverageExpansionTest extends CoverageExpansionTestCase
{
    private Closure $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = require __DIR__ . '/../../app/modules/inventory.php';
    }

    public function testPostRejectsEmptyRequiredFields(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');

        $result = $this->invokeHandler(
            $this->handler,
            $pdo,
            'products',
            'POST',
            $this->validProductInput(['nama_barang' => ''])
        );

        $response = $this->assertHttp($result, 422);
        self::assertSame(
            'Kode, nama, kategori, satuan, dan harga jual wajib diisi.',
            $response->payload['message']
        );
    }

    public function testPostRejectsDuplicateProductCode(): void
    {
        $check = $this->createMock(PDOStatement::class);
        $check->expects(self::once())->method('execute')->with(['BRG001'])->willReturn(true);
        $check->expects(self::once())->method('fetchColumn')->willReturn(1);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($check);

        $result = $this->invokeHandler(
            $this->handler,
            $pdo,
            'products',
            'POST',
            $this->validProductInput()
        );

        $response = $this->assertHttp($result, 422);
        self::assertSame('Kode barang sudah digunakan.', $response->payload['message']);
    }

    public function testPostRejectsNegativePrice(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');

        $result = $this->invokeHandler(
            $this->handler,
            $pdo,
            'products',
            'POST',
            $this->validProductInput(['harga_satuan' => -1])
        );

        $this->assertHttp($result, 422);
    }

    public function testPutRejectsInvalidId(): void
    {
        $_GET = ['id' => 'bukan-angka'];
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');

        $result = $this->invokeHandler($this->handler, $pdo, 'products', 'PUT', $this->validProductInput());
        $response = $this->assertHttp($result, 422);
        self::assertSame('ID barang tidak valid.', $response->payload['message']);
    }

    public function testPutReturnsNotFoundForInactiveOrMissingProduct(): void
    {
        $_GET = ['id' => 7];
        $check = $this->createMock(PDOStatement::class);
        $check->expects(self::once())->method('execute')->with([7])->willReturn(true);
        $check->expects(self::once())->method('fetch')->willReturn(false);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($check);

        $result = $this->invokeHandler($this->handler, $pdo, 'products', 'PUT', $this->validProductInput());
        $response = $this->assertHttp($result, 404);
        self::assertSame('Barang tidak ditemukan atau sudah tidak aktif.', $response->payload['message']);
    }

    public function testPutRejectsNonScalarField(): void
    {
        $_GET = ['id' => 7];
        $check = $this->createMock(PDOStatement::class);
        $check->expects(self::once())->method('execute')->with([7])->willReturn(true);
        $check->expects(self::once())->method('fetch')->willReturn(['id_barang' => 7]);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($check);

        $result = $this->invokeHandler(
            $this->handler,
            $pdo,
            'products',
            'PUT',
            $this->validProductInput(['kode_barang' => ['tidak-valid']])
        );

        $response = $this->assertHttp($result, 422);
        self::assertSame('Format input barang tidak valid.', $response->payload['message']);
    }

    public function testPutRejectsMissingRequiredField(): void
    {
        $_GET = ['id' => 7];
        $check = $this->createMock(PDOStatement::class);
        $check->expects(self::once())->method('execute')->with([7])->willReturn(true);
        $check->expects(self::once())->method('fetch')->willReturn(['id_barang' => 7]);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($check);

        $input = $this->validProductInput();
        unset($input['harga_satuan']);
        $result = $this->invokeHandler($this->handler, $pdo, 'products', 'PUT', $input);

        $response = $this->assertHttp($result, 422);
        self::assertSame('Lengkapi seluruh kolom wajib sebelum menyimpan perubahan.', $response->payload['message']);
    }

    public function testPutRejectsNonIntegerStock(): void
    {
        $_GET = ['id' => 7];
        $check = $this->createMock(PDOStatement::class);
        $check->expects(self::once())->method('execute')->with([7])->willReturn(true);
        $check->expects(self::once())->method('fetch')->willReturn(['id_barang' => 7]);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($check);

        $result = $this->invokeHandler(
            $this->handler,
            $pdo,
            'products',
            'PUT',
            $this->validProductInput(['stok' => 1.5])
        );

        $this->assertHttp($result, 422);
    }

    public function testPutRejectsDuplicateCodeUsedByAnotherProduct(): void
    {
        $_GET = ['id' => 7];
        $checkProduct = $this->createMock(PDOStatement::class);
        $checkProduct->expects(self::once())->method('execute')->with([7])->willReturn(true);
        $checkProduct->expects(self::once())->method('fetch')->willReturn(['id_barang' => 7]);

        $checkCode = $this->createMock(PDOStatement::class);
        $checkCode->expects(self::once())->method('execute')->with(['BRG001', 7])->willReturn(true);
        $checkCode->expects(self::once())->method('fetchColumn')->willReturn(1);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(2))->method('prepare')->willReturnCallback(
            static fn(string $sql): PDOStatement => str_contains($sql, 'COUNT(*)') ? $checkCode : $checkProduct
        );

        $result = $this->invokeHandler($this->handler, $pdo, 'products', 'PUT', $this->validProductInput());
        $response = $this->assertHttp($result, 422);
        self::assertSame('Kode barang sudah digunakan barang lain.', $response->payload['message']);
    }

    public function testPutUpdatesExistingProduct(): void
    {
        $_GET = ['id' => 7];

        $checkProduct = $this->createMock(PDOStatement::class);
        $checkProduct->expects(self::once())->method('execute')->with([7])->willReturn(true);
        $checkProduct->expects(self::once())->method('fetch')->willReturn(['id_barang' => 7]);

        $checkCode = $this->createMock(PDOStatement::class);
        $checkCode->expects(self::once())->method('execute')->with(['BRG001', 7])->willReturn(true);
        $checkCode->expects(self::once())->method('fetchColumn')->willReturn(0);

        $update = $this->createMock(PDOStatement::class);
        $update->expects(self::once())->method('execute')->with([
            'BRG001', 'Baut 8 mm', 'Material', 'pcs', 5000, 7500, 10, 2, 'Rak A', 'Barang uji', 7
        ])->willReturn(true);

        $activity = $this->createMock(PDOStatement::class);
        $activity->expects(self::once())->method('execute')->with([
            7, 'UBAH BARANG', 'Memperbarui barang BRG001.'
        ])->willReturn(true);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(4))->method('prepare')->willReturnCallback(
            static function (string $sql) use ($checkProduct, $checkCode, $update, $activity): PDOStatement {
                if (str_contains($sql, 'SELECT COUNT(*)')) return $checkCode;
                if (str_contains($sql, 'SELECT id_barang')) return $checkProduct;
                if (str_contains($sql, 'UPDATE barang')) return $update;
                if (str_contains($sql, 'INSERT INTO aktivitas_log')) return $activity;
                throw new LogicException('SQL Inventory PUT tidak dikenali: ' . $sql);
            }
        );

        $result = $this->invokeHandler($this->handler, $pdo, 'products', 'PUT', $this->validProductInput());
        $response = $this->assertHttp($result, 200);
        self::assertTrue($response->payload['success']);
    }

    public function testDeleteRejectsInvalidId(): void
    {
        $_GET = ['id' => 0];
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $result = $this->invokeHandler($this->handler, $pdo, 'products', 'DELETE');
        $this->assertHttp($result, 422);
    }

    public function testDeleteReturnsNotFoundWhenNoRowWasUpdated(): void
    {
        $_GET = ['id' => 7];
        $update = $this->createMock(PDOStatement::class);
        $update->expects(self::once())->method('execute')->with([7])->willReturn(true);
        $update->expects(self::once())->method('rowCount')->willReturn(0);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($update);

        $result = $this->invokeHandler($this->handler, $pdo, 'products', 'DELETE');
        $response = $this->assertHttp($result, 404);
        self::assertSame('Barang tidak ditemukan atau sudah tidak aktif.', $response->payload['message']);
    }

    public function testDeleteDeactivatesProduct(): void
    {
        $_GET = ['id' => 7];
        $update = $this->createMock(PDOStatement::class);
        $update->expects(self::once())->method('execute')->with([7])->willReturn(true);
        $update->expects(self::once())->method('rowCount')->willReturn(1);
        $activity = $this->createMock(PDOStatement::class);
        $activity->expects(self::once())->method('execute')->with([
            7, 'NONAKTIFKAN BARANG', 'Menonaktifkan barang ID 7.'
        ])->willReturn(true);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(2))->method('prepare')->willReturnCallback(
            static fn(string $sql): PDOStatement => str_contains($sql, 'INSERT INTO aktivitas_log') ? $activity : $update
        );

        $result = $this->invokeHandler($this->handler, $pdo, 'products', 'DELETE');
        $response = $this->assertHttp($result, 200);
        self::assertTrue($response->payload['success']);
    }


    /**
     * IN-14: Menolak nilai numerik dengan tipe data yang tidak didukung.
     * Mencakup cabang return false pada pemeriksaan tipe isValidNumber().
     */
    public function testPostRejectsNonScalarNumericValue(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');

        $result = $this->invokeHandler(
            $this->handler,
            $pdo,
            'products',
            'POST',
            $this->validProductInput(['harga_beli' => ['bukan-angka']])
        );

        $response = $this->assertHttp($result, 422);
        self::assertFalse($response->payload['success']);
        self::assertSame(
            'Harga harus berupa angka minimal 0 dan stok harus bilangan bulat minimal 0.',
            $response->payload['message']
        );
    }

    /**
     * IN-15: Menolak string kosong pada nilai numerik.
     * Mencakup cabang return false ketika value === ''.
     */
    public function testPostRejectsEmptyNumericValue(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');

        $result = $this->invokeHandler(
            $this->handler,
            $pdo,
            'products',
            'POST',
            $this->validProductInput(['harga_beli' => ''])
        );

        $response = $this->assertHttp($result, 422);
        self::assertFalse($response->payload['success']);
        self::assertSame(
            'Harga harus berupa angka minimal 0 dan stok harus bilangan bulat minimal 0.',
            $response->payload['message']
        );
    }

}
