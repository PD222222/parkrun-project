<?php
function check_if_best_or_worst(float|null|int $best, float|null|int $worst, ?string $bestPk, ?string $worstPk, float|int $value, string $pk): array
{
    $isBest = false;
    $isWorst = false;

    if ($best === null || $value < $best) {
        $best = $value;
        $bestPk = $pk;
        $isBest = true;
    }

    if ($worst === null || $value > $worst) {
        $worst = $value;
        $worstPk = $pk;
        $isWorst = true;
    }

    return [
        "best" => $best,
        "worst" => $worst,
        "is_best" => $isBest,
        "is_worst" => $isWorst,
        "bestPk" => $bestPk,
        "worstPk" => $worstPk
    ];
}

function rank_by_key(array &$data, string $keyName, string $newKey, bool $descending = true): array
{
    // extract values for ranking
    $values = [];
    foreach ($data as $k => $row) {
        $values[$k] = $row[$keyName] ?? null;
    }

    // sort by those values (preserve original keys)
    if ($descending) {
        arsort($values);
    } else {
        asort($values);
    }

    // assign ranks
    $rank = 1;
    $previousValue = null;
    $adjustedRank = 1;

    foreach ($values as $itemKey => $value) {
        if ($previousValue !== null && $value !== $previousValue) {
            $rank = $adjustedRank;
        }

        $data[$itemKey][$newKey] = $rank;

        $previousValue = $value;
        $adjustedRank++;
    }

    return $data;
}

function average_of_column(array $array, string $column): float
{
    $columns = array_column($array, $column);
    $average = array_sum($columns) / count($array);
    return $average;
}

function all_runs(array $events): array
{
    $allRuns = [];
    foreach ($events as $pk => $row) {
        if ($row["type"] == "run") {
            $allRuns[$pk] = $row;
        }
    }
    return $allRuns;
}

function get_time_difference(int $seconds1, int $seconds2): string
{
    $difference = $seconds1 - $seconds2;
    return format_seconds_as_mmss($difference);
}