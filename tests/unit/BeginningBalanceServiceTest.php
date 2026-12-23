<?php

use App\Libraries\BeginningBalanceService;
use App\Libraries\DuplicateBeginningBalanceException;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class BeginningBalanceServiceTest extends CIUnitTestCase
{
    private $database;

    protected function setUp(): void
    {
        parent::setUp();

        $this->database = Database::connect([
            'DSN'          => '',
            'hostname'     => '',
            'username'     => '',
            'password'     => '',
            'database'     => ':memory:',
            'DBDriver'     => 'SQLite3',
            'DBPrefix'     => '',
            'pConnect'     => false,
            'DBDebug'      => true,
            'charset'      => 'utf8',
            'DBCollat'     => 'utf8_general_ci',
            'foreignKeys'  => false,
        ], false);
        $this->database->initialize();
        $this->database->query('CREATE TABLE beginning_balances (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            branch_id INTEGER NOT NULL,
            business_date TEXT NOT NULL,
            staff_id INTEGER NULL,
            beginning_balance NUMERIC NOT NULL,
            created_at TEXT NOT NULL,
            UNIQUE (branch_id, business_date)
        )');
    }

    protected function tearDown(): void
    {
        $this->database->close();
        parent::tearDown();
    }

    public function testRecordsStaffBalanceOncePerBranchAndBusinessDate(): void
    {
        $service = new BeginningBalanceService($this->database);
        $service->record(1, 7, '2026-11-27', '1250.50');
        $service->record(2, 8, '2026-11-27', '800.00');

        $balances = $this->database->table('beginning_balances')->orderBy('branch_id')->get()->getResultArray();
        $this->assertCount(2, $balances);
        $this->assertSame('2026-11-27', $balances[0]['business_date']);
        $this->assertSame(7, (int) $balances[0]['staff_id']);
        $this->assertSame('1250.50', number_format((float) $balances[0]['beginning_balance'], 2, '.', ''));
    }

    public function testRejectsSecondBeginningBalanceForBranchAndDate(): void
    {
        $service = new BeginningBalanceService($this->database);
        $service->record(1, 7, '2026-11-27', '1250.50');

        $this->expectException(DuplicateBeginningBalanceException::class);
        $service->record(1, 8, '2026-11-27', '900.00');
    }
}
