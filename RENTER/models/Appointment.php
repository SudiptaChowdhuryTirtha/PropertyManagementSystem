<?php
class Appointment
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function forRenter(string $renter, string $status): array
    {
        if ($status === "All") {
            $sql  = 'SELECT * FROM appointments WHERE renter = ? ORDER BY id DESC';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$renter]);
        } else {
            $sql  = 'SELECT * FROM appointments WHERE renter = ? AND status = ? ORDER BY id DESC';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$renter, $status]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(string $renter, string $status): int
    {
        if ($status === "All") {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM appointments WHERE renter = ?');
            $stmt->execute([$renter]);
        } else {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM appointments WHERE renter = ? AND status = ?');
            $stmt->execute([$renter, $status]);
        }
        return (int) $stmt->fetchColumn();
    }

    public function exists(string $renter, int $propertyId, string $date, string $time): bool
    {
        $sql  = 'SELECT COUNT(*) FROM appointments
                 WHERE renter = ? AND property_id = ? AND date = ? AND time = ?';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$renter, $propertyId, $date, $time]);
        return $stmt->fetchColumn() > 0;
    }

    public function create(string $renter, int $propertyId, string $property, string $date, string $time, string $note): void
    {
        $sql  = 'INSERT INTO appointments (renter, property_id, property, date, time, note, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$renter, $propertyId, $property, $date, $time, $note, "Pending"]);
    }
}
