<?php

class Booking
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function hasOverlap($roomId, $bookingDate, $startTime, $endTime)
    {
        $stmt = $this->pdo->prepare(
            "SELECT id
             FROM bookings
             WHERE room_id = ?
               AND booking_date = ?
               AND status IN ('pending', 'approved')
               AND start_time < ?
               AND end_time > ?
             LIMIT 1"
        );
        $stmt->execute([$roomId, $bookingDate, $endTime, $startTime]);

        return (bool) $stmt->fetch();
    }

    public function isAvailable($roomId, $bookingDate, $startTime, $endTime)
    {
        return !$this->hasOverlap($roomId, $bookingDate, $startTime, $endTime);
    }
}
