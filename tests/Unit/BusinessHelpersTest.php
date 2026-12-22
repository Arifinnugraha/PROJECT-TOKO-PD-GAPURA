<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class BusinessHelpersTest extends TestCase
{
    private const REPORT_SQL =
        "SELECT COUNT(*) FROM permintaan_akses_laporan WHERE id_user=? AND status='Disetujui'";

    private const ACTIVITY_SQL =
        'INSERT INTO aktivitas_log (id_user, aksi, deskripsi, waktu) VALUES (?, ?, ?, NOW())';

    // ==========================================
    // 1. UNIT TEST positiveInt()
    // ==========================================

    public function testPositiveIntAcceptsPositiveInteger(): void
    {
        self::assertTrue(positiveInt(5));
    }

    public function testPositiveIntRejectsInvalidInput(): void
    {
        self::assertFalse(positiveInt('abc'));
    }

    public function testPositiveIntAcceptsMinimumBoundary(): void
    {
        self::assertTrue(positiveInt(1));
    }

    public function testPositiveIntRejectsZeroBoundary(): void
    {
        self::assertFalse(positiveInt(0));
    }

    // ==========================================
    // 2. UNIT TEST nonNegativeInt()
    // ==========================================

    public function testNonNegativeIntAcceptsPositiveInteger(): void
    {
        self::assertTrue(nonNegativeInt(5));
    }

    public function testNonNegativeIntRejectsInvalidInput(): void
    {
        self::assertFalse(nonNegativeInt('abc'));
    }

    public function testNonNegativeIntAcceptsZeroBoundary(): void
    {
        self::assertTrue(nonNegativeInt(0));
    }

    public function testNonNegativeIntRejectsValueBelowZero(): void
    {
        self::assertFalse(nonNegativeInt(-1));
    }

    // ==========================================
    // 3. UNIT TEST money()
    // ==========================================

    public function testMoneyAcceptsDecimalAmount(): void
    {
        self::assertTrue(money(15000.50));
    }

    public function testMoneyRejectsInvalidInput(): void
    {
        self::assertFalse(money('abc'));
    }

    public function testMoneyAcceptsZeroBoundary(): void
    {
        self::assertTrue(money(0));
    }

    public function testMoneyRejectsNegativeAmount(): void
    {
        self::assertFalse(money(-0.01));
    }

    // ==========================================
    // 4. UNIT TEST hasReportAccess()
    // ==========================================

    public function testHasReportAccessAllowsApprovedCashier(): void
    {
        $statement = $this->createMock(PDOStatement::class);

        $statement->expects(self::once())
            ->method('execute')
            ->with([7])
            ->willReturn(true);

        $statement->expects(self::once())
            ->method('fetchColumn')
            ->willReturn(1);

        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::once())
            ->method('prepare')
            ->with(self::REPORT_SQL)
            ->willReturn($statement);

        self::assertTrue(
            hasReportAccess($pdo, [
                'id_user' => 7,
                'role' => 'kasir'
            ])
        );
    }

    public function testHasReportAccessRejectsUnapprovedCashier(): void
    {
        $statement = $this->createMock(PDOStatement::class);

        $statement->expects(self::once())
            ->method('execute')
            ->with([7])
            ->willReturn(true);

        $statement->expects(self::once())
            ->method('fetchColumn')
            ->willReturn(0);

        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::once())
            ->method('prepare')
            ->with(self::REPORT_SQL)
            ->willReturn($statement);

        self::assertFalse(
            hasReportAccess($pdo, [
                'id_user' => 7,
                'role' => 'kasir'
            ])
        );
    }

    public function testHasReportAccessAllowsOwnerWithoutDatabaseQuery(): void
    {
        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::never())
            ->method('prepare');

        self::assertTrue(
            hasReportAccess($pdo, [
                'id_user' => 1,
                'role' => 'pemilik'
            ])
        );
    }

    // ==========================================
    // 5. UNIT TEST logActivity()
    // ==========================================

    // Positive test: aktivitas berhasil diteruskan ke database.
    public function testLogActivityStoresActivity(): void
    {
        $statement = $this->createMock(PDOStatement::class);

        $statement->expects(self::once())
            ->method('execute')
            ->with([
                7,
                'LOGIN',
                'Pengguna berhasil login'
            ])
            ->willReturn(true);

        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::once())
            ->method('prepare')
            ->with(self::ACTIVITY_SQL)
            ->willReturn($statement);

        logActivity(
            $pdo,
            7,
            'LOGIN',
            'Pengguna berhasil login'
        );

        // Ekspektasi mock memverifikasi query dan parameter.
    }

    // Negative test: userId harus berupa integer.
    public function testLogActivityRejectsInvalidUserIdType(): void
    {
        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::never())
            ->method('prepare');

        $this->expectException(TypeError::class);

        logActivity(
            $pdo,
            '7',
            'LOGIN',
            'Pengguna berhasil login'
        );
    }

    // Edge case: deskripsi mengandung karakter khusus dan Unicode.
    public function testLogActivityPreservesUnicodeDescription(): void
    {
        $aksi = 'UBAH DATA';
        $deskripsi = 'Memperbarui barang: baut Ø8, mur khusus ✓';

        $statement = $this->createMock(PDOStatement::class);

        $statement->expects(self::once())
            ->method('execute')
            ->with([7, $aksi, $deskripsi])
            ->willReturn(true);

        $pdo = $this->createMock(PDO::class);

        $pdo->expects(self::once())
            ->method('prepare')
            ->with(self::ACTIVITY_SQL)
            ->willReturn($statement);

        logActivity($pdo, 7, $aksi, $deskripsi);

        // Ekspektasi mock memastikan teks Unicode tidak berubah.
    }
}
