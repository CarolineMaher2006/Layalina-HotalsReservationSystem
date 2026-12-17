<?php
declare(strict_types=1);
namespace App\Repositories\Implementations;

use PDO;

/** Shared PDO helpers. Repositories contain SQL only — no business rules, no HTML. */
abstract class PdoRepository
{
    public function __construct(protected PDO $pdo) {}

    protected function all(string $sql, array $params = []): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    protected function one(string $sql, array $params = []): ?array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetch() ?: null;
    }

    protected function exec(string $sql, array $params = []): int
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    protected function scalar(string $sql, array $params = []): mixed
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchColumn();
    }

    /** Builds "col = :col, ..." from a whitelist of columns. */
    protected function setClause(array $data, array $allowed): array
    {
        $sets = [];
        $params = [];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $data)) {
                $sets[] = "`$col` = :$col";
                $params[$col] = $data[$col];
            }
        }
        return [implode(', ', $sets), $params];
    }
}
