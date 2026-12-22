<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PaymentsTest extends TestCase
{
    private Closure $paymentsHandler;

    protected function setUp(): void
    {
        parent::setUp();

        $GLOBALS['pd_gapura_test_user'] = [
            'id_user' => 7,
            'role' => 'pemilik'
        ];

        $GLOBALS['pd_gapura_capture_receipt_success'] = false;

        unset($GLOBALS['pd_gapura_captured_response']);

        $this->paymentsHandler = require __DIR__ . '/../../app/modules/payments.php';
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['pd_gapura_test_user']);
        unset($GLOBALS['pd_gapura_capture_receipt_success']);
        unset($GLOBALS['pd_gapura_captured_response']);

        parent::tearDown();
    }

    /**
     * PAY-01: Menguji pembayaran valid sampai transaksi berstatus lunas.
     */
    public function testPaymentsStoresValidPayment(): void
    {
        $pdo = $this->createSuccessfulPaymentPdo(
            1500.0,
            1500.0,
            'Tunai'
        );

        try {
            ($this->paymentsHandler)(
                $pdo,
                'payments',
                'POST',
                [
                    'id_transaksi' => 42,
                    'jumlah_bayar' => 1500.0,
                    'metode_pembayaran' => 'Tunai'
                ]
            );

            self::fail('Seharusnya sistem memberikan respons HTTP 201.');
        } catch (UnitTestResponseException $e) {
            self::assertSame(201, $e->statusCode);
            self::assertTrue($e->payload['success']);
            self::assertSame(
                'Pembayaran berhasil dicatat.',
                $e->payload['message']
            );
        }
    }

    /**
     * PAY-02: Menguji penolakan metode pembayaran yang tidak didukung.
     */
    public function testPaymentsRejectsInvalidPaymentMethod(): void
    {
        $pdo = $this->createMock(PDO::class);

        $pdo->expects($this->never())
            ->method('prepare');

        $input = [
            'id_transaksi' => 42,
            'jumlah_bayar' => 1500.0,
            'metode_pembayaran' => 'Kartu Kredit'
        ];

        try {
            ($this->paymentsHandler)(
                $pdo,
                'payments',
                'POST',
                $input
            );

            self::fail('Seharusnya metode pembayaran tidak valid ditolak.');
        } catch (UnitTestResponseException $e) {
            self::assertSame(422, $e->statusCode);
            self::assertFalse($e->payload['success']);
            self::assertSame(
                'Transaksi, jumlah pembayaran, dan metode pembayaran wajib valid.',
                $e->payload['message']
            );
        }
    }

    /**
     * PAY-03: Menguji pembayaran dengan selisih 0,008.
     *
     * Selisih tersebut masih berada di bawah toleransi 0,009.
     */
    public function testPaymentsAcceptsAmountWithinTolerance(): void
    {
        $pdo = $this->createSuccessfulPaymentPdo(
            1000.008,
            1000.0,
            'QRIS'
        );

        try {
            ($this->paymentsHandler)(
                $pdo,
                'payments',
                'POST',
                [
                    'id_transaksi' => 42,
                    'jumlah_bayar' => 1000.008,
                    'metode_pembayaran' => 'QRIS'
                ]
            );

            self::fail('Seharusnya sistem memberikan respons HTTP 201.');
        } catch (UnitTestResponseException $e) {
            self::assertSame(201, $e->statusCode);
            self::assertTrue($e->payload['success']);
            self::assertSame(
                'Pembayaran berhasil dicatat.',
                $e->payload['message']
            );
        }
    }

    /**
     * Membuat mock PDO untuk proses pembayaran berhasil.
     */
    private function createSuccessfulPaymentPdo(
        float $paymentAmount,
        float $saleTotal,
        string $method
    ): PDO {
        // Mock pengambilan data transaksi.
        $transactionStatement = $this->createMock(PDOStatement::class);

        $transactionStatement->expects($this->once())
            ->method('execute')
            ->with([42])
            ->willReturn(true);

        $transactionStatement->expects($this->once())
            ->method('fetch')
            ->willReturn([
                'id_transaksi' => 42,
                'id_user' => 7,
                'total' => $saleTotal,
                'status_transaksi' => 'Belum Lunas'
            ]);

        // Mock penyimpanan pembayaran.
        $paymentStatement = $this->createMock(PDOStatement::class);

        $paymentStatement->expects($this->once())
            ->method('execute')
            ->with([42, $paymentAmount, $method])
            ->willReturn(true);

        // Mock pembaruan status transaksi menjadi Lunas.
        $updateStatement = $this->createMock(PDOStatement::class);

        $updateStatement->expects($this->once())
            ->method('execute')
            ->with([42])
            ->willReturn(true);

        $updateStatement->expects($this->once())
            ->method('rowCount')
            ->willReturn(1);

        // Mock pencatatan aktivitas.
        $activityStatement = $this->createMock(PDOStatement::class);

        $activityStatement->expects($this->once())
            ->method('execute')
            ->with([
                7,
                'PEMBAYARAN',
                'Melunasi transaksi #42.'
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

        $pdo->expects($this->exactly(4))
            ->method('prepare')
            ->with($this->anything())
            ->willReturnCallback(
                static function (string $sql) use (
                    $transactionStatement,
                    $paymentStatement,
                    $updateStatement,
                    $activityStatement
                ): PDOStatement {
                    if (
                        str_contains($sql, 'SELECT *')
                        && str_contains($sql, 'FROM transaksi')
                    ) {
                        return $transactionStatement;
                    }

                    if (str_contains($sql, 'INSERT INTO pembayaran')) {
                        return $paymentStatement;
                    }

                    if (str_contains($sql, 'UPDATE transaksi')) {
                        return $updateStatement;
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

        // respond(201) melempar exception simulasi setelah commit.
        // Handler memeriksa status transaksi sebelum melempar ulang.
        $pdo->expects($this->once())
            ->method('inTransaction')
            ->willReturn(false);

        $pdo->expects($this->never())
            ->method('rollBack');

        return $pdo;
    }
}
