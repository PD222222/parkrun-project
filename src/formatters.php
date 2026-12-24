<?php
function time_to_seconds(string $time): int
{
    [$hours, $minutes, $seconds] = array_map("intval", explode(":", $time));
    return ($hours * 3600) + ($minutes * 60) + $seconds;
}

function format_time_as_mmss(string $time): string
{
    [$hours, $minutes, $seconds] = array_map("intval", explode(":", $time));
    $totalMinutes = ($hours * 60) + $minutes;
    return sprintf("%02d:%02d", $totalMinutes, $seconds);
}

function format_seconds_as_mmss(int $s): string
{
    return sprintf("%02d:%02d", intdiv($s, 60), $s % 60);
}

function position_to_percentile(float $decimalPosition): string
{
    $percentilePosition = round($decimalPosition * 100) . "%";
    return $percentilePosition;
}

function date_to_string(DateTime|DateTimeImmutable $date): string
{
    return date_format($date, "d/m/Y");
}

function last_two_digits(string $value): string
{
    return sprintf("%02d", substr($value, -2));
}
