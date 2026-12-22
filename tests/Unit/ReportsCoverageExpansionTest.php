<?php

declare(strict_types=1);

require_once __DIR__ . '/CoverageExpansionTestCase.php';

final class ReportsCoverageExpansionTest extends CoverageExpansionTestCase
{
    private Closure $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = require __DIR__ . '/../../app/modules/reports.php';
    }

    public function testReportsReturnsFalseForDifferentRoute(): void
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $pdo->expects(self::never())->method('query');
        self::assertFalse($this->invokeHandler($this->handler, $pdo, 'sales', 'GET'));
    }

    public function testReportsRejectsCashierWithoutApprovedAccess(): void
    {
        $GLOBALS['pd_gapura_test_user'] = ['id_user' => 9, 'role' => 'kasir'];
        $access = $this->createMock(PDOStatement::class);
        $access->expects(self::once())->method('execute')->with([9])->willReturn(true);
        $access->expects(self::once())->method('fetchColumn')->willReturn(0);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->with(self::stringContains('permintaan_akses_laporan'))->willReturn($access);
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'reports', 'GET'), 403);
        self::assertFalse($response->payload['success']);
    }

    public function testReportsRejectsReversedDateRange(): void
    {
        $_GET = ['start' => '2026-12-23', 'end' => '2026-12-22'];
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('prepare');
        $pdo->expects(self::never())->method('query');
        $response = $this->assertHttp($this->invokeHandler($this->handler, $pdo, 'reports', 'GET'), 422);
        self::assertFalse($response->payload['success']);
    }
}
