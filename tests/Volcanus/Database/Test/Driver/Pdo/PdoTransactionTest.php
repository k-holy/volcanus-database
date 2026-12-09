<?php
/**
 * Volcanus libraries for PHP 8.3~
 *
 * @copyright k-holy <k.holy74@gmail.com>
 * @license The MIT License (MIT)
 */

namespace Volcanus\Database\Test\Driver\Pdo;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\MockObject\MockObject;
use Volcanus\Database\Driver\Pdo\PdoTransaction;

/**
 * Test for PdoTransaction
 *
 * @author k.holy74@gmail.com
 */
class PdoTransactionTest extends \PHPUnit\Framework\TestCase
{

    /** @var \PDO */
    private static \PDO $pdo;

    public function tearDown(): void
    {
        $this->getPdo()->exec("DELETE FROM test");
        $this->getPdo()->exec("UPDATE SQLITE_SEQUENCE SET seq = 0 WHERE name = 'test'");
    }

    public function getPdo(): \PDO
    {
        if (!isset(static::$pdo)) {
            static::$pdo = new \PDO('sqlite::memory:');
            static::$pdo->exec(<<<SQL
CREATE TABLE test(
     id         INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL
    ,name       TEXT
);
SQL
            );
        }
        return static::$pdo;
    }

    public function testRollback()
    {
        $pdo = $this->getPdo();
        $transaction = new PdoTransaction($pdo);
        $transaction->begin();
        $pdo->exec("INSERT INTO test (name) VALUES ('test')");
        $count = $pdo->query("SELECT count(*) FROM test")->fetch(\PDO::FETCH_NUM);
        $this->assertEquals('1', $count[0]);

        $this->assertTrue($transaction->rollback());
        $count = $pdo->query("SELECT count(*) FROM test")->fetch(\PDO::FETCH_NUM);
        $this->assertEquals('0', $count[0]);
    }

    public function testCommit()
    {
        $pdo = $this->getPdo();
        $transaction = new PdoTransaction($pdo);
        $transaction->begin();
        $pdo->exec("INSERT INTO test (name) VALUES ('test')");
        $this->assertTrue($transaction->commit());
        $count = $pdo->query("SELECT count(*) FROM test")->fetch(\PDO::FETCH_NUM);
        $this->assertEquals('1', $count[0]);
    }

    public function testCommitReturnsFalseWhenNotInTransaction()
    {
        $transaction = new PdoTransaction($this->getPdo());
        $this->assertFalse($transaction->commit());
    }

    public function testRollbackReturnsFalseWhenNotInTransaction()
    {
        $transaction = new PdoTransaction($this->getPdo());
        $this->assertFalse($transaction->rollback());
    }

    public function testCommitDoesNotCallPdoCommitWhenNotInTransaction()
    {
        /** @var $pdo PdoMock|MockObject */
        $pdo = $this->createMock(PdoMock::class);
        $pdo->expects($this->once())
            ->method('inTransaction')
            ->willReturn(false);
        $pdo->expects($this->never())
            ->method('commit');

        $transaction = new PdoTransaction($pdo);
        $this->assertFalse($transaction->commit());
    }

    public function testRollbackDoesNotCallPdoRollbackWhenNotInTransaction()
    {
        /** @var $pdo PdoMock|MockObject */
        $pdo = $this->createMock(PdoMock::class);
        $pdo->expects($this->once())
            ->method('inTransaction')
            ->willReturn(false);
        $pdo->expects($this->never())
            ->method('rollBack');

        $transaction = new PdoTransaction($pdo);
        $this->assertFalse($transaction->rollback());
    }

    public function testCommitReturnsTrueWithoutCallingPdoCommitAfterImplicitCommit()
    {
        /** @var $pdo PdoMock|MockObject */
        $pdo = $this->createMock(PdoMock::class);
        $pdo->expects($this->once())
            ->method('beginTransaction')
            ->willReturn(true);
        $pdo->method('inTransaction')
            ->willReturn(false); // 暗黙的にコミットされた状態
        $pdo->expects($this->never())
            ->method('commit');

        $transaction = new PdoTransaction($pdo);
        $this->assertTrue($transaction->begin());
        $this->assertTrue($transaction->commit());
        $this->assertFalse($transaction->commit());
    }

    public function testRollbackReturnsFalseWithoutCallingPdoRollbackAfterImplicitCommit()
    {
        /** @var $pdo PdoMock|MockObject */
        $pdo = $this->createMock(PdoMock::class);
        $pdo->expects($this->once())
            ->method('beginTransaction')
            ->willReturn(true);
        $pdo->method('inTransaction')
            ->willReturn(false); // 暗黙的にコミットされた状態
        $pdo->expects($this->never())
            ->method('rollBack');
        $pdo->expects($this->never())
            ->method('commit');

        $transaction = new PdoTransaction($pdo);
        $this->assertTrue($transaction->begin());
        $this->assertFalse($transaction->rollback());
        $this->assertFalse($transaction->commit());
    }

    public function testCommitReturnsFalseWhenBeginFailed()
    {
        /** @var $pdo PdoMock|MockObject */
        $pdo = $this->createMock(PdoMock::class);
        $pdo->expects($this->once())
            ->method('beginTransaction')
            ->willReturn(false);
        $pdo->method('inTransaction')
            ->willReturn(false);
        $pdo->expects($this->never())
            ->method('commit');

        $transaction = new PdoTransaction($pdo);
        $this->assertFalse($transaction->begin());
        $this->assertFalse($transaction->commit());
    }

    public function testCommitReturnsFalseAfterCommitted()
    {
        $pdo = $this->getPdo();
        $transaction = new PdoTransaction($pdo);
        $transaction->begin();
        $this->assertTrue($transaction->commit());
        $this->assertFalse($transaction->commit());
    }

    public function testInTransaction()
    {
        $pdo = $this->getPdo();
        $transaction = new PdoTransaction($pdo);
        $this->assertFalse($transaction->inTransaction());
        $transaction->begin();
        $this->assertTrue($transaction->inTransaction());
        $transaction->commit();
        $this->assertFalse($transaction->inTransaction());
        $transaction->begin();
        $this->assertTrue($transaction->inTransaction());
        $transaction->rollback();
        $this->assertFalse($transaction->inTransaction());
    }

    public function testRaiseExceptionWhenBeginFailedHasPrevious()
    {
        $previous = new \PDOException('error');
        /** @var $pdo PdoMock|MockObject */
        $pdo = $this->createMock(PdoMock::class);
        $pdo->method('beginTransaction')
            ->willThrowException($previous);

        $transaction = new PdoTransaction($pdo);
        try {
            $transaction->begin();
            $this->fail('RuntimeException was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame($previous, $e->getPrevious());
        }
    }

    /**
     * 暗黙的なコミット (MySQL の DDL 実行時等) の後に commit() しても例外にならず、true を返すこと
     *
     * PHP 8.3 以前の pdo_sqlite では SQL による COMMIT 後も PDO::inTransaction() が true を返すため、
     * PHP 8.4 以降でのみ実行する
     */
    #[RequiresPhp('>= 8.4')]
    public function testCommitAfterImplicitCommit()
    {
        $pdo = $this->getPdo();
        $transaction = new PdoTransaction($pdo);
        $transaction->begin();
        $pdo->exec("INSERT INTO test (name) VALUES ('test')");
        $pdo->exec("COMMIT"); // 暗黙的なコミットの代わり
        $this->assertFalse($transaction->inTransaction());
        $this->assertTrue($transaction->commit());
        $this->assertFalse($transaction->commit()); // 2回目はトランザクションを開始していないため false
        $count = $pdo->query("SELECT count(*) FROM test")->fetch(\PDO::FETCH_NUM);
        $this->assertEquals('1', $count[0]);
    }

    /**
     * 暗黙的なコミット (MySQL の DDL 実行時等) の後に rollback() しても例外にならないこと
     *
     * PHP 8.3 以前の pdo_sqlite では SQL による COMMIT 後も PDO::inTransaction() が true を返すため、
     * PHP 8.4 以降でのみ実行する
     */
    #[RequiresPhp('>= 8.4')]
    public function testRollbackAfterImplicitCommit()
    {
        $pdo = $this->getPdo();
        $transaction = new PdoTransaction($pdo);
        $transaction->begin();
        $pdo->exec("INSERT INTO test (name) VALUES ('test')");
        $pdo->exec("COMMIT"); // 暗黙的なコミットの代わり
        $this->assertFalse($transaction->rollback()); // 暗黙的にコミットされた変更は取り消せない
        $this->assertFalse($transaction->commit()); // rollback() 後はトランザクションを開始していないため false
        $count = $pdo->query("SELECT count(*) FROM test")->fetch(\PDO::FETCH_NUM);
        $this->assertEquals('1', $count[0]);
    }

    public function testBeginRaiseRuntimeException()
    {
        $this->expectException(\RuntimeException::class);
        /** @var $pdo PdoMock|MockObject */
        $pdo = $this->createMock(PdoMock::class);
        $pdo->expects($this->once())
            ->method('beginTransaction')
            ->will($this->throwException(new \PDOException()));

        $transaction = new PdoTransaction($pdo);
        $transaction->begin();
    }

    public function testCommitRaiseRuntimeException()
    {
        $this->expectException(\RuntimeException::class);
        /** @var $pdo PdoMock|MockObject */
        $pdo = $this->createMock(PdoMock::class);
        $pdo->expects($this->once())
            ->method('inTransaction')
            ->willReturn(true);
        $pdo->expects($this->once())
            ->method('commit')
            ->will($this->throwException(new \PDOException()));

        $transaction = new PdoTransaction($pdo);
        $transaction->commit();
    }

    public function testRollbackRaiseRuntimeException()
    {
        $this->expectException(\RuntimeException::class);
        /** @var $pdo PdoMock|MockObject */
        $pdo = $this->createMock(PdoMock::class);
        $pdo->expects($this->once())
            ->method('inTransaction')
            ->willReturn(true);
        $pdo->expects($this->once())
            ->method('rollback')
            ->will($this->throwException(new \PDOException()));

        $transaction = new PdoTransaction($pdo);
        $transaction->rollback();
    }

}
