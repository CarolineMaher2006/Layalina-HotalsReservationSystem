<?php
declare(strict_types=1);
namespace App\Core;

use PDO;

/** Wraps a unit of work in a DB transaction so services stay free of PDO details. */
final class UnitOfWork
{
    public function __construct(private PDO $pdo) {}

    public function run(callable $work): mixed
    {
        $nested = $this->pdo->inTransaction();
        if (!$nested) {
            $this->pdo->beginTransaction();
        }
        try {
            $result = $work();
            if (!$nested) {
                $this->pdo->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            if (!$nested && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
