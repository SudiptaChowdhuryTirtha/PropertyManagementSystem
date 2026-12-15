<?php
class Favorite
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function ids(string $renter): array
    {
        $stmt = $this->pdo->prepare('SELECT property_id FROM favorites WHERE renter = ?');
        $stmt->execute([$renter]);
        $ids = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $ids[$row["property_id"]] = true;
        }
        return $ids;
    }

    public function add(string $renter, int $propertyId): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO favorites (renter, property_id) VALUES (?, ?)');
        $stmt->execute([$renter, $propertyId]);
    }

    public function remove(string $renter, int $propertyId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM favorites WHERE renter = ? AND property_id = ?');
        $stmt->execute([$renter, $propertyId]);
    }
}
