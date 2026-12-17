<?php
declare(strict_types=1);
namespace App\Repositories\Implementations;

final class PdoImageRepository extends PdoRepository
{
    public function store(string $mime, string $binary): int
    {
        $st = $this->pdo->prepare('INSERT INTO images (mime_type, data, byte_size) VALUES (?, ?, ?)');
        $st->bindValue(1, $mime);
        $st->bindValue(2, $binary, \PDO::PARAM_LOB);
        $st->bindValue(3, strlen($binary), \PDO::PARAM_INT);
        $st->execute();
        return (int)$this->pdo->lastInsertId();
    }

    public function find(int $id): ?array
    {
        return $this->one('SELECT mime_type, data, byte_size FROM images WHERE id = ?', [$id]);
    }

    /** Removes the binary only when nothing references it any more (seed photos are shared). */
    public function deleteIfOrphan(int $id): void
    {
        $this->exec('DELETE FROM images WHERE id = ?
            AND NOT EXISTS (SELECT 1 FROM hotel_images WHERE image_id = ?)
            AND NOT EXISTS (SELECT 1 FROM room_images WHERE image_id = ?)
            AND NOT EXISTS (SELECT 1 FROM cities WHERE image_id = ?)', [$id, $id, $id, $id]);
    }
}
