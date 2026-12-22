<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ModuleHandlersTest extends TestCase
{
    private Closure $inventoryHandler;
    private Closure $salesHandler;

    private const ACTIVITY_SQL =
        'INSERT INTO aktivitas_log (id_user, aksi, deskripsi, waktu) VALUES (?, ?, ?, NOW())';

    protected function setUp(): void
    {
        parent::setUp();

        $GLOBALS['pd_gapura_test_user'] = [
            'id_user' => 7,
            'role' => 'pemilik'
        ];

        // Memuat handler asli Inventory dan Sales.
        $this->inventoryHandler =
            require __DIR__ . '/../../app/modules/inventory.php';

        $this->salesHandler =
            require __DIR__ . '/../../app/modules/sales.php';
    }

    // ==========================================
    // INVENTORY - DATA INPUT
    // ==========================================

    private function validProductInput(array $override = []): array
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

    // ==========================================
    // INVENTORY - MOCK PDO
    // ==========================================

    private function createSuccessfulInsertPdo(
        array $expectedInsertData,
        int $newProductId
    ): PDO {
        $duplicateCheck = $this->createMock(PDOStatement::class);

        $duplicateCheck->expects(self::once())
            ->method('execute')
            ->with(['BRG001'])
            ->willReturn(true);

        $duplicateCheck->expects(self::once())
            ->method('fetchColumn')
            ->willReturn(0);

        $insert = $this->createMock(PDOStatement::class);

        $insert->expects(self::once())
            ->method('execute')
            ->with($expectedInsertData)
            ->willReturn(true);

        $insert->expects(self::once())
            ->method('fetchColumn')
            ->willReturn($newProductId);

        $activity = $this->createMock(PDOStatement::class);

        $activity->expects(self::once())
            ->method('execute')
            ->with([
                7,
                'TAMBAH BARANG',
                'Menambahkan barang BRG001 - Baut 8 mm.'
            ])
            ->willReturn(true);

        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::exactly(3))
            ->method('prepare')
            ->willReturnCallback(
                static function (string $sql) use (
                    $duplicateCheck,
                    $insert,
                    $activity
                ): PDOStatement {
                    if (str_contains($sql, 'SELECT COUNT(*) FROM barang')) {
                        return $duplicateCheck;
                    }

                    if (str_contains($sql, 'INSERT INTO barang')) {
                        return $insert;
                    }

                    if (str_contains($sql, 'INSERT INTO aktivitas_log')) {
                        return $activity;
                    }

                    throw new LogicException(
                        'Query tidak dikenali: ' . $sql
                    );
                }
            );

        return $pdo;
    }

    private function callInventoryPost(
        PDO $pdo,
        array $input
    ): UnitTestResponseException {
        try {
            ($this->inventoryHandler)(
                $pdo,
                'products',
                'POST',
                $input
            );
        } catch (UnitTestResponseException $response) {
            return $response;
        }

        self::fail('Handler Inventory tidak menghasilkan respons HTTP.');
    }

    // ==========================================
    // INVENTORY - POSITIVE TEST
    // ==========================================

    public function testInventoryCreatesProductWithValidInput(): void
    {
        $expectedData = [
            'BRG001',
            'Baut 8 mm',
            'Material',
            'pcs',
            5000,
            7500,
            10,
            2,
            'Rak A',
            'Barang uji'
        ];

        $pdo = $this->createSuccessfulInsertPdo(
            $expectedData,
            101
        );

        $response = $this->callInventoryPost(
            $pdo,
            $this->validProductInput()
        );

        self::assertSame(201, $response->statusCode);
        self::assertTrue($response->payload['success']);
        self::assertSame(
            101,
            $response->payload['data']['id_barang']
        );
    }

    // ==========================================
    // INVENTORY - NEGATIVE TEST
    // ==========================================

    public function testInventoryRejectsNonIntegerStock(): void
    {
        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::never())
            ->method('prepare');

        $response = $this->callInventoryPost(
            $pdo,
            $this->validProductInput([
                'stok' => 'sepuluh'
            ])
        );

        self::assertSame(422, $response->statusCode);
        self::assertFalse($response->payload['success']);

        self::assertSame(
            'Harga harus berupa angka minimal 0 dan stok harus bilangan bulat minimal 0.',
            $response->payload['message']
        );
    }

    // ==========================================
    // INVENTORY - EDGE CASE
    // ==========================================

    public function testInventoryAcceptsZeroStock(): void
    {
        $expectedData = [
            'BRG001',
            'Baut 8 mm',
            'Material',
            'pcs',
            5000,
            7500,
            0,
            0,
            'Rak A',
            'Barang uji'
        ];

        $pdo = $this->createSuccessfulInsertPdo(
            $expectedData,
            102
        );

        $response = $this->callInventoryPost(
            $pdo,
            $this->validProductInput([
                'stok' => 0,
                'stok_minimum' => 0
            ])
        );

        self::assertSame(201, $response->statusCode);
        self::assertTrue($response->payload['success']);

        self::assertSame(
            102,
            $response->payload['data']['id_barang']
        );
    }

    // ==========================================
    // INVENTORY - ROUTE TEST
    // ==========================================

    /**
     * Memastikan handler mengabaikan route selain products.
     */
    public function testInventoryReturnsFalseForDifferentRoute(): void
    {
        $pdo = $this->createMock(PDO::class);

        // Route yang tidak cocok harus dihentikan sebelum query database.
        $pdo->expects(self::never())
            ->method('prepare');

        $result = ($this->inventoryHandler)(
            $pdo,
            'suppliers',
            'GET',
            []
        );

        self::assertFalse($result);
    }

    // ==========================================
    // INVENTORY - INVALID INPUT TYPE TEST
    // ==========================================

    /**
     * Memastikan kode barang dengan tipe array ditolak.
     */
    public function testInventoryRejectsNonScalarProductCode(): void
    {
        $pdo = $this->createMock(PDO::class);

        // Validasi tipe input harus terjadi sebelum query database.
        $pdo->expects(self::never())
            ->method('prepare');

        $response = $this->callInventoryPost(
            $pdo,
            $this->validProductInput([
                'kode_barang' => ['KODE-TIDAK-VALID']
            ])
        );

        self::assertSame(422, $response->statusCode);
        self::assertFalse($response->payload['success']);
        self::assertSame(
            'Format input barang tidak valid.',
            $response->payload['message']
        );
    }

    // ==========================================
    // INVENTORY - GET TEST
    // ==========================================

    /**
     * INV-07: Menguji pengambilan daftar barang tanpa kata kunci pencarian.
     */
    public function testInventoryListsProductsWithoutSearch(): void
    {
        $originalGet = $_GET;
        $_GET = [];

        $expectedRows = [
            [
                'id_barang' => 101,
                'kode_barang' => 'BRG001',
                'nama_barang' => 'Baut 8 mm',
                'status' => 'aktif'
            ]
        ];

        $statement = $this->createMock(PDOStatement::class);

        $statement->expects(self::once())
            ->method('execute')
            ->with([])
            ->willReturn(true);

        $statement->expects(self::once())
            ->method('fetchAll')
            ->willReturn($expectedRows);

        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::once())
            ->method('prepare')
            ->with(self::callback(
                static function (string $sql): bool {
                    return str_contains($sql, "WHERE status = 'aktif'")
                        && str_contains($sql, 'ORDER BY nama_barang ASC')
                        && !str_contains($sql, 'ILIKE');
                }
            ))
            ->willReturn($statement);

        try {
            ($this->inventoryHandler)(
                $pdo,
                'products',
                'GET',
                []
            );

            self::fail('Seharusnya sistem memberikan respons HTTP 200.');
        } catch (UnitTestResponseException $response) {
            self::assertSame(200, $response->statusCode);
            self::assertTrue($response->payload['success']);
            self::assertSame($expectedRows, $response->payload['data']);
        } finally {
            $_GET = $originalGet;
        }
    }

    /**
     * INV-08: Menguji pencarian barang berdasarkan kata kunci.
     */
    public function testInventorySearchesProductsByKeyword(): void
    {
        $originalGet = $_GET;
        $_GET = ['q' => 'Baut'];

        $expectedRows = [
            [
                'id_barang' => 101,
                'kode_barang' => 'BRG001',
                'nama_barang' => 'Baut 8 mm',
                'status' => 'aktif'
            ]
        ];

        $statement = $this->createMock(PDOStatement::class);

        $statement->expects(self::once())
            ->method('execute')
            ->with([
                '%Baut%',
                '%Baut%',
                '%Baut%'
            ])
            ->willReturn(true);

        $statement->expects(self::once())
            ->method('fetchAll')
            ->willReturn($expectedRows);

        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::once())
            ->method('prepare')
            ->with(self::callback(
                static function (string $sql): bool {
                    return str_contains($sql, 'ILIKE')
                        && str_contains($sql, 'kode_barang')
                        && str_contains($sql, 'nama_barang')
                        && str_contains($sql, 'kategori');
                }
            ))
            ->willReturn($statement);

        try {
            ($this->inventoryHandler)(
                $pdo,
                'products',
                'GET',
                []
            );

            self::fail('Seharusnya sistem memberikan respons HTTP 200.');
        } catch (UnitTestResponseException $response) {
            self::assertSame(200, $response->statusCode);
            self::assertTrue($response->payload['success']);
            self::assertSame($expectedRows, $response->payload['data']);
        } finally {
            $_GET = $originalGet;
        }
    }

    // ==========================================
    // SALES - DATA INPUT
    // ==========================================

    private function validSaleInput(array $override = []): array
    {
        return array_replace([
            'items' => [
                [
                    'id_barang' => 10,
                    'jumlah' => 2
                ]
            ],
            'metode_pembayaran' => 'Tunai',
            'jumlah_bayar' => 15000
        ], $override);
    }

    // ==========================================
    // SALES - MOCK PDO
    // ==========================================

    private function createSuccessfulSalePdo(
        int $quantity,
        int $saleId,
        int $availableStock,
        float $unitPrice
    ): PDO {
        $total = $unitPrice * $quantity;

        // 1. Mengambil data barang.
        $productStatement = $this->createMock(PDOStatement::class);

        $productStatement->expects(self::once())
            ->method('execute')
            ->with([10])
            ->willReturn(true);

        $productStatement->expects(self::once())
            ->method('fetch')
            ->willReturn([
                'id_barang' => 10,
                'nama_barang' => 'Baut 8 mm',
                'harga_satuan' => $unitPrice,
                'stok' => $availableStock
            ]);

        // 2. Menyimpan transaksi utama.
        $saleStatement = $this->createMock(PDOStatement::class);

        $saleStatement->expects(self::once())
            ->method('execute')
            ->with([7, $total, 'Lunas'])
            ->willReturn(true);

        $saleStatement->expects(self::once())
            ->method('fetchColumn')
            ->willReturn($saleId);

        // 3. Menyimpan detail transaksi.
        $detailStatement = $this->createMock(PDOStatement::class);

        $detailStatement->expects(self::once())
            ->method('execute')
            ->with([
                $saleId,
                10,
                $quantity,
                $unitPrice,
                $total
            ])
            ->willReturn(true);

        // 4. Mengurangi stok barang.
        $stockStatement = $this->createMock(PDOStatement::class);

        $stockStatement->expects(self::once())
            ->method('execute')
            ->with([
                $quantity,
                10,
                $quantity
            ])
            ->willReturn(true);

        $stockStatement->expects(self::once())
            ->method('rowCount')
            ->willReturn(1);

        // 5. Menyimpan pembayaran.
        $paymentStatement = $this->createMock(PDOStatement::class);

        $paymentStatement->expects(self::once())
            ->method('execute')
            ->with([
                $saleId,
                $total,
                'Tunai',
                'Lunas'
            ])
            ->willReturn(true);

        // 6. Mencatat aktivitas pengguna.
        $activityStatement = $this->createMock(PDOStatement::class);

        $activityStatement->expects(self::once())
            ->method('execute')
            ->with([
                7,
                'TRANSAKSI PENJUALAN',
                "Menyimpan transaksi #{$saleId} dengan total {$total}."
            ])
            ->willReturn(true);

        // Mengatur mock PDO berdasarkan query asli Sales.
        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::exactly(6))
            ->method('prepare')
            ->willReturnCallback(
                static function (string $sql) use (
                    $productStatement,
                    $saleStatement,
                    $detailStatement,
                    $stockStatement,
                    $paymentStatement,
                    $activityStatement
                ): PDOStatement {

                    if (str_contains(
                        $sql,
                        'SELECT id_barang, nama_barang, harga_satuan, stok'
                    )) {
                        return $productStatement;
                    }

                    if (str_contains($sql, 'INSERT INTO transaksi')) {
                        return $saleStatement;
                    }

                    if (str_contains($sql, 'INSERT INTO detail_transaksi')) {
                        return $detailStatement;
                    }

                    if (str_contains($sql, 'UPDATE barang')) {
                        return $stockStatement;
                    }

                    if (str_contains($sql, 'INSERT INTO pembayaran')) {
                        return $paymentStatement;
                    }

                    if (str_contains($sql, 'INSERT INTO aktivitas_log')) {
                        return $activityStatement;
                    }

                    throw new LogicException(
                        'Query Sales tidak dikenali: ' . $sql
                    );
                }
            );

        $pdo->expects(self::once())
            ->method('beginTransaction')
            ->willReturn(true);

        $pdo->expects(self::once())
            ->method('commit')
            ->willReturn(true);

        return $pdo;
    }

    // ==========================================
    // SALES - SIMULASI POST
    // ==========================================

    private function callSalesPost(
        PDO $pdo,
        array $input
    ): UnitTestResponseException {
        try {
            ($this->salesHandler)(
                $pdo,
                'sales',
                'POST',
                $input
            );
        } catch (UnitTestResponseException $response) {
            return $response;
        }

        self::fail('Handler Sales tidak menghasilkan respons HTTP.');
    }

    // ==========================================
    // SALES - POSITIVE TEST
    // ==========================================

    public function testSalesStoresValidTransaction(): void
    {
        $pdo = $this->createSuccessfulSalePdo(
            2,
            501,
            10,
            7500.0
        );

        $response = $this->callSalesPost(
            $pdo,
            $this->validSaleInput()
        );

        self::assertSame(201, $response->statusCode);
        self::assertTrue($response->payload['success']);

        self::assertSame(
            501,
            $response->payload['data']['id_transaksi']
        );

        self::assertSame(
            15000.0,
            $response->payload['data']['total']
        );

        self::assertSame(
            'Lunas',
            $response->payload['data']['status_transaksi']
        );
    }

    // ==========================================
    // SALES - NEGATIVE TEST
    // ==========================================

    public function testSalesRejectsZeroItemQuantity(): void
    {
        $pdo = $this->createMock(PDO::class);

        // Validasi input harus dilakukan sebelum query database.
        $pdo->expects(self::never())
            ->method('prepare');

        $pdo->expects(self::never())
            ->method('beginTransaction');

        $response = $this->callSalesPost(
            $pdo,
            $this->validSaleInput([
                'items' => [
                    [
                        'id_barang' => 10,
                        'jumlah' => 0
                    ]
                ]
            ])
        );

        self::assertSame(422, $response->statusCode);
        self::assertFalse($response->payload['success']);

        self::assertSame(
            'Produk wajib dipilih dan jumlah harus bilangan bulat minimal 1.',
            $response->payload['message']
        );
    }

    // ==========================================
    // SALES - EDGE CASE
    // ==========================================

    public function testSalesAcceptsMinimumQuantityWithExactStock(): void
    {
        $pdo = $this->createSuccessfulSalePdo(
            1,
            502,
            1,
            7500.0
        );

        $response = $this->callSalesPost(
            $pdo,
            $this->validSaleInput([
                'items' => [
                    [
                        'id_barang' => 10,
                        'jumlah' => 1
                    ]
                ],
                'jumlah_bayar' => 7500
            ])
        );

        self::assertSame(201, $response->statusCode);
        self::assertTrue($response->payload['success']);

        self::assertSame(
            7500.0,
            $response->payload['data']['total']
        );

        self::assertSame(
            502,
            $response->payload['data']['id_transaksi']
        );
    }

    // ==========================================
    // INVENTORY - UNSUPPORTED METHOD TEST
    // ==========================================

    /**
     * Memastikan method HTTP yang tidak didukung ditolak.
     */
    public function testInventoryRejectsUnsupportedMethod(): void
    {
        $pdo = $this->createMock(PDO::class);

        // Method tidak didukung harus ditolak sebelum query database.
        $pdo->expects(self::never())
            ->method('prepare');

        try {
            ($this->inventoryHandler)(
                $pdo,
                'products',
                'PATCH',
                []
            );

            self::fail('Seharusnya sistem menolak method yang tidak didukung.');
        } catch (UnitTestResponseException $response) {
            self::assertSame(405, $response->statusCode);
            self::assertFalse($response->payload['success']);
            self::assertSame(
                'Method tidak didukung.',
                $response->payload['message']
            );
        }
    }

}
