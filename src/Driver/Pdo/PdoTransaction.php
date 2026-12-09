<?php
/**
 * Volcanus libraries for PHP 8.3~
 *
 * @copyright k-holy <k.holy74@gmail.com>
 * @license The MIT License (MIT)
 */

namespace Volcanus\Database\Driver\Pdo;

use Volcanus\Database\Driver\TransactionInterface;

/**
 * PDOトランザクション
 *
 * @author k.holy74@gmail.com
 */
class PdoTransaction implements TransactionInterface
{

    /**
     * @var \PDO
     */
    private \PDO $pdo;

    /**
     * このオブジェクトの begin() で開始したトランザクションが終了していないかどうか
     *
     * @var bool
     */
    private bool $began = false;

    /**
     * コンストラクタ
     *
     * @param \PDO $pdo
     */
    public function __construct(\PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * トランザクションを開始します。
     *
     * @return bool 処理に失敗した場合に false を返します。
     * @throws \RuntimeException
     */
    public function begin(): bool
    {
        try {
            $result = $this->pdo->beginTransaction();
        } catch (\PDOException $e) {
            throw new \RuntimeException(
                sprintf('Failed to begin transaction. "%s"', $e->getMessage()), 0, $e
            );
        }
        if ($result) {
            $this->began = true;
        }
        return $result;
    }

    /**
     * トランザクションをコミットします。
     *
     * このオブジェクトの begin() で開始したトランザクションが、MySQL の DDL などで
     * 暗黙的にコミットされていた場合は、PDO::commit() を呼ばずに true を返します。
     * トランザクションを開始していない場合は、何もせずに false を返します。
     *
     * @return bool 処理に失敗した場合、またはトランザクションを開始していない場合に false を返します。
     * @throws \RuntimeException
     */
    public function commit(): bool
    {
        // MySQL では DDL (CREATE/ALTER/DROP TABLE 等) の実行時に暗黙的にコミットされ、
        // PHP 8.0 以降の pdo_mysql ではその後の PDO::commit() が
        // PDOException (There is no active transaction) となるため、トランザクション中の場合のみ実行する
        if (!$this->pdo->inTransaction()) {
            // begin() で開始したトランザクションであれば、暗黙的にコミット済みとして true を返す (PHP 7 までと同じ結果)
            $began = $this->began;
            $this->began = false;
            return $began;
        }
        try {
            $result = $this->pdo->commit();
        } catch (\PDOException $e) {
            throw new \RuntimeException(
                sprintf('Failed to commit transaction. "%s"', $e->getMessage()), 0, $e
            );
        }
        if ($result) {
            $this->began = false;
        }
        return $result;
    }

    /**
     * トランザクションをロールバックします。
     *
     * トランザクション中でない場合 (トランザクションを開始していない場合や、
     * MySQL の DDL などで暗黙的にコミットされた場合) は、何もせずに false を返します。
     *
     * @return bool 処理に失敗した場合、またはトランザクション中でない場合に false を返します。
     * @throws \RuntimeException
     */
    public function rollback(): bool
    {
        // commit() と同様、暗黙的なコミット後の PDO::rollBack() は PDOException となるため、
        // トランザクション中の場合のみ実行する。暗黙的にコミットされた変更は取り消せないため false を返す
        if (!$this->pdo->inTransaction()) {
            $this->began = false;
            return false;
        }
        try {
            $result = $this->pdo->rollBack();
        } catch (\PDOException $e) {
            throw new \RuntimeException(
                sprintf('Failed to rollback transaction. "%s"', $e->getMessage()), 0, $e
            );
        }
        if ($result) {
            $this->began = false;
        }
        return $result;
    }

    /**
     * トランザクション中かどうかを返します。
     *
     * PDO::inTransaction() の結果を返します。pdo_mysql では MySQL サーバー側の状態を返すため、
     * DDL などで暗黙的にコミットされた後は false になります。
     *
     * @return bool
     */
    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

}
