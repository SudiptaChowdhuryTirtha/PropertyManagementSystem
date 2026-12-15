<?php
require_once __DIR__ . '/../models/Property.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Favorite.php';
require_once __DIR__ . '/../models/BookingLog.php';

class RenterController
{
    private Property $properties;
    private Appointment $appointments;
    private Favorite $favorites;
    private BookingLog $log;
    private string $renter;
    private array $times = ["10:00 AM", "12:00 PM", "3:00 PM", "5:00 PM"];
    private array $statuses = ["All", "Pending", "Approved", "Rejected"];

    public function __construct(PDO $pdo, string $renter)
    {
        $this->properties   = new Property($pdo);
        $this->appointments = new Appointment($pdo);
        $this->favorites    = new Favorite($pdo);
        $this->log          = new BookingLog();
        $this->renter       = $renter;
    }

    private function test_input($data)
    {
        $data = trim($data);
        $data = stripslashes($data);
        return $data;
    }

    private function stats(): array
    {
        return [
            "favorites"    => count($this->favorites->ids($this->renter)),
            "appointments" => $this->appointments->count($this->renter, "All"),
            "pending"      => $this->appointments->count($this->renter, "Pending"),
        ];
    }

    private function takeMessage(): string
    {
        $message = "";
        if (isset($_SESSION["message"])) {
            $message = $_SESSION["message"];
            unset($_SESSION["message"]);
        }
        return $message;
    }

    public function properties(): void
    {
        $q = $this->test_input($_GET["q"] ?? "");

        $maxRent = 0;
        if (isset($_GET["max_rent"])) {
            $maxRent = (int) $_GET["max_rent"];
            setcookie("max_rent", (string) $maxRent, time() + (86400 * 30), "/");
        } elseif (isset($_COOKIE["max_rent"])) {
            $maxRent = (int) $_COOKIE["max_rent"];
        }

        $list        = $this->properties->search($q, $maxRent);
        $favoriteIds = $this->favorites->ids($this->renter);

        $renter  = $this->renter;
        $stats   = $this->stats();
        $message = $this->takeMessage();
        $page    = "properties";
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/properties.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function favorites(): void
    {
        $all         = $this->properties->all();
        $favoriteIds = $this->favorites->ids($this->renter);

        $renter  = $this->renter;
        $stats   = $this->stats();
        $message = $this->takeMessage();
        $page    = "favorites";
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/favorites.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function toggleFavorite(): void
    {
        $id       = (int) ($_POST["favorite_id"] ?? 0);
        $property = $this->properties->find($id);

        if ($property !== null) {
            $favoriteIds = $this->favorites->ids($this->renter);
            if (isset($favoriteIds[$id])) {
                $this->favorites->remove($this->renter, $id);
                $_SESSION["message"] = $property["title"] . " was removed from your favorites.";
            } else {
                $this->favorites->add($this->renter, $id);
                $_SESSION["message"] = $property["title"] . " was saved to your favorites.";
            }
        }

        $back = "properties";
        if (($_POST["back"] ?? "") === "favorites") {
            $back = "favorites";
        }
        header("Location: index.php?page=" . $back);
        exit;
    }

    public function bookForm(): void
    {
        $propertyId = (int) ($_GET["property"] ?? 0);
        $date = $time = $note = "";
        $propertyErr = $dateErr = $timeErr = $noteErr = $bookErr = "";
        $this->showBookForm($propertyId, $date, $time, $note, $propertyErr, $dateErr, $timeErr, $noteErr, $bookErr);
    }

    public function book(): void
    {
        $propertyId = (int) ($_POST["property_id"] ?? 0);
        $date = $this->test_input($_POST["date"] ?? "");
        $time = $this->test_input($_POST["time"] ?? "");
        $note = $this->test_input($_POST["note"] ?? "");
        $propertyErr = $dateErr = $timeErr = $noteErr = $bookErr = "";

        $property = $this->properties->find($propertyId);
        if ($property === null) {
            $propertyErr = "Please select a property";
        }

        if ($date === "") {
            $dateErr = "Date is required";
        } elseif (!preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $date)) {
            $dateErr = "Invalid date";
        }

        $validTime = false;
        foreach ($this->times as $t) {
            if ($t === $time) {
                $validTime = true;
            }
        }
        if ($time === "") {
            $timeErr = "Time is required";
        } elseif (!$validTime) {
            $timeErr = "Invalid time";
        }

        if (strlen($note) > 100) {
            $noteErr = "Note must be 100 characters or less";
        }

        if (!$propertyErr && !$dateErr && !$timeErr && !$noteErr) {
            if ($this->appointments->exists($this->renter, $propertyId, $date, $time)) {
                $bookErr = "You already booked this property at this date and time.";
            }
        }

        if (!$propertyErr && !$dateErr && !$timeErr && !$noteErr && !$bookErr) {
            if ($note === "") {
                $note = "-";
            }
            $this->appointments->create($this->renter, $propertyId, $property["title"], $date, $time, $note);
            $this->log->add($this->renter, $property["title"], $date, $time);
            $_SESSION["message"] = "Booked! " . $property["title"] . " on " . $date . " at " . $time . " is now Pending.";
            header("Location: index.php?page=appointments");
            exit;
        }

        $this->showBookForm($propertyId, $date, $time, $note, $propertyErr, $dateErr, $timeErr, $noteErr, $bookErr);
    }

    private function showBookForm(int $propertyId, string $date, string $time, string $note,
                                  string $propertyErr, string $dateErr, string $timeErr,
                                  string $noteErr, string $bookErr): void
    {
        $all   = $this->properties->all();
        $times = $this->times;

        $renter  = $this->renter;
        $stats   = $this->stats();
        $message = $this->takeMessage();
        $page    = "book";
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/book.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function appointments(): void
    {
        $status = $_GET["status"] ?? "All";
        $valid  = false;
        foreach ($this->statuses as $s) {
            if ($s === $status) {
                $valid = true;
            }
        }
        if (!$valid) {
            $status = "All";
        }

        $list   = $this->appointments->forRenter($this->renter, $status);
        $counts = [];
        foreach ($this->statuses as $s) {
            $counts[$s] = $this->appointments->count($this->renter, $s);
        }
        $statuses = $this->statuses;

        $renter  = $this->renter;
        $stats   = $this->stats();
        $message = $this->takeMessage();
        $page    = "appointments";
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/appointments.php';
        require __DIR__ . '/../views/footer.php';
    }
}
