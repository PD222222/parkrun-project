<?php
function gap_in_dates(DateTimeImmutable $date1, DateTimeImmutable $date2): int
{
    // Calculate the difference
    $interval = $date1->diff($date2);
    // Get the difference in days
    $days = $interval->days;

    return $days;
}

function get_saturday_from_now(int $n, bool $ranToday): string
{
    $date = new DateTime();
    if ($ranToday) {
        $n += 1;
    }

    // Find the next Saturday (or today if today is Saturday)
    if ($date->format("w") != 6) {
        $date->modify("next Saturday");
    }

    // If n is 0, return this Saturday
    if ($n === 0) {
        return date_to_string($date);
    }

    // Otherwise, add (n - 1) more weeks
    $date->modify("+" . ($n - 1) . " weeks");

    return date_to_string($date);
}