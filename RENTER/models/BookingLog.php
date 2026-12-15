<?php
class BookingLog
{
    private string $file;

    public function __construct()
    {
        $this->file = __DIR__ . "/../booking_log.txt";
    }

    public function add(string $renter, string $property, string $date, string $time): void
    {
        $myfile = fopen($this->file, "a");
        if ($myfile) {
            fwrite($myfile, $renter . " booked " . $property . " on " . $date . " at " . $time . "\n");
            fclose($myfile);
        }
    }
}
