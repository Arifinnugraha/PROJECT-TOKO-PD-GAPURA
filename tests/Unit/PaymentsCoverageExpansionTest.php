<?php

declare(strict_types=1);

require_once __DIR__ . '/CoverageExpansionTestCase.php';

final class PaymentsCoverageExpansionTest extends CoverageExpansionTestCase
{
    private Closure $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = require __DIR__ . '/../../app/modules/payments.php';
    }

    public function testGetPaymentHistoryForOwner(): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->with()->willReturn(true);
        $statement->expects(self::once())->method('fetchAll')->willReturn([['id_pembayaran' => 3]]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($statement);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'payments', 'GET'), 200);
        self::assertSame(3, $response->payload['data'][0]['id_pembayaran']);
    }

    public function testGetPaymentHistoryForCashierUsesUserFilter(): void
    {
        $GLOBALS['pd_gapura_test_user'] = ['id_user' => 9, 'role' => 'kasir'];
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->with([9])->willReturn(true);
        $statement->expects(self::once())->method('fetchAll')->willReturn([]);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->with(self::stringContains('WHERE t.id_user = ?'))->willReturn($statement);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'payments', 'GET'), 200);
        self::assertSame([], $response->payload['data']);
    }

    public function testPaymentsReturnsFalseForDifferentRoute(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        self::assertFalse($this->invokeHandler($this->handler, $pdo, 'sales', 'GET'));
    }

    public function testPaymentsRejectsUnsupportedMethod(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'payments', 'DELETE'), 405);
        self::assertSame('Gunakan GET atau POST.', $response->payload['message']);
    }

    public function testPaymentsRejectsInvalidTransactionId(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('beginTransaction');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'payments', 'POST', [
            'id_transaksi' => 0, 'jumlah_bayar' => 100, 'metode_pembayaran' => 'Tunai'
        ]), 422);
        self::assertFalse($response->payload['success']);
    }

    public function testPaymentsRejectsInvalidAmount(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('beginTransaction');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'payments', 'POST', [
            'id_transaksi' => 42, 'jumlah_bayar' => 'abc', 'metode_pembayaran' => 'Tunai'
        ]), 422);
        self::assertFalse($response->payload['success']);
    }

    private function createPaymentFailurePdo(array|false $sale): PDO
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->with([42])->willReturn(true);
        $statement->expects(self::once())->method('fetch')->willReturn($sale);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->willReturn($statement);
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        return $pdo;
    }

    public function testPaymentsRejectsMissingTransactionAndRollsBack(): void
    {
        $pdo = $this->createPaymentFailurePdo(false);
        $result = $this->invokeHandler($this->handler, $pdo, 'payments', 'POST', [
            'id_transaksi' => 42, 'jumlah_bayar' => 100, 'metode_pembayaran' => 'Tunai'
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame('Transaksi tidak ditemukan.', $result->getMessage());
    }

    public function testCashierCannotPayAnotherUsersTransaction(): void
    {
        $GLOBALS['pd_gapura_test_user'] = ['id_user' => 9, 'role' => 'kasir'];
        $pdo = $this->createPaymentFailurePdo([
            'id_transaksi' => 42, 'id_user' => 7, 'total' => 100, 'status_transaksi' => 'Belum Lunas'
        ]);
        $result = $this->invokeHandler($this->handler, $pdo, 'payments', 'POST', [
            'id_transaksi' => 42, 'jumlah_bayar' => 100, 'metode_pembayaran' => 'Tunai'
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame('Transaksi tidak ditemukan.', $result->getMessage());
    }

    public function testPaymentsRejectsAlreadyPaidTransaction(): void
    {
        $pdo = $this->createPaymentFailurePdo([
            'id_transaksi' => 42, 'id_user' => 7, 'total' => 100, 'status_transaksi' => 'Lunas'
        ]);
        $result = $this->invokeHandler($this->handler, $pdo, 'payments', 'POST', [
            'id_transaksi' => 42, 'jumlah_bayar' => 100, 'metode_pembayaran' => 'Tunai'
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame('Transaksi ini sudah lunas.', $result->getMessage());
    }



    public function testPaymentsRollsBackWhenTransactionStatusWasChanged(): void
    {
        $sale = $this->createMock(PDOStatement::class);
        $sale->expects(self::once())->method('execute')->with([42])->willReturn(true);
        $sale->expects(self::once())->method('fetch')->willReturn([
            'id_transaksi' => 42, 'id_user' => 7, 'total' => 100, 'status_transaksi' => 'Belum Lunas'
        ]);
        $payment = $this->createMock(PDOStatement::class);
        $payment->expects(self::once())->method('execute')->with([42, 100.0, 'Tunai'])->willReturn(true);
        $update = $this->createMock(PDOStatement::class);
        $update->expects(self::once())->method('execute')->with([42])->willReturn(true);
        $update->expects(self::once())->method('rowCount')->willReturn(0);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(3))->method('prepare')->willReturnCallback(
            static function (string $sql) use ($sale, $payment, $update): PDOStatement {
                if (str_contains($sql, 'SELECT *')) return $sale;
                if (str_contains($sql, 'INSERT INTO pembayaran')) return $payment;
                if (str_contains($sql, 'UPDATE transaksi')) return $update;
                throw new LogicException('SQL Payments tidak dikenali: ' . $sql);
            }
        );
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('inTransaction')->willReturn(true);
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);

        $result = $this->invokeHandler($this->handler, $pdo, 'payments', 'POST', [
            'id_transaksi' => 42, 'jumlah_bayar' => 100, 'metode_pembayaran' => 'Tunai'
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame('Status transaksi berubah. Silakan periksa kembali.', $result->getMessage());
    }

    public function testPaymentsRejectsAmountDifferentFromSaleTotal(): void
    {
        $pdo = $this->createPaymentFailurePdo([
            'id_transaksi' => 42, 'id_user' => 7, 'total' => 100, 'status_transaksi' => 'Belum Lunas'
        ]);
        $result = $this->invokeHandler($this->handler, $pdo, 'payments', 'POST', [
            'id_transaksi' => 42, 'jumlah_bayar' => 90, 'metode_pembayaran' => 'Tunai'
        ]);
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame('Pembayaran harus sama dengan total transaksi.', $result->getMessage());
    }
}
