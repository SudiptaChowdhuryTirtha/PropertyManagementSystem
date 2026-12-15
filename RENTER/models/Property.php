<?php
class Property
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $sql = 'SELECT * FROM properties ORDER BY id';
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function search(string $term, int $maxRent): array
    {
        $like = "%" . $term . "%";
        if ($maxRent > 0) {
            $sql  = 'SELECT * FROM properties
                     WHERE (title LIKE ? OR location LIKE ?) AND price <= ?
                     ORDER BY id';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$like, $like, $maxRent]);
        } else {
            $sql  = 'SELECT * FROM properties
                     WHERE title LIKE ? OR location LIKE ?
                     ORDER BY id';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$like, $like]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM properties WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        return $row;
    }
}
