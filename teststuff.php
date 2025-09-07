<?php
function rankByKey(array &$data, string $keyName, bool $descending = true): array {
    // Extract values for ranking
    $values = [];
    foreach ($data as $k => $row) {
        $values[$k] = $row[$keyName] ?? null;
    }

    // Sort by those values (preserve original keys)
    if ($descending) {
        arsort($values);
    } else {
        asort($values);
    }

    // Assign ranks
    $rank = 1;
    $prevValue = null;
    $adjustedRank = 1;

    foreach ($values as $itemKey => $value) {
        if ($prevValue !== null && $value !== $prevValue) {
            $rank = $adjustedRank;
        }

        $data[$itemKey]['rank'] = $rank;

        $prevValue = $value;
        $adjustedRank++;
    }

    return $data;
}

// Example
$data = [
    "a" => ["name" => "Alice", "score" => 50],
    "b" => ["name" => "Bob",   "score" => 80],
    "c" => ["name" => "Cara",  "score" => 65],
    "d" => ["name" => "Dan",   "score" => 80],
];

rankByKey($data, "score");
print_r($data);
