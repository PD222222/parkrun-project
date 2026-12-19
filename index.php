<?php
declare(strict_types=1);
require_once "setup.php";

function check_if_best_or_worst(?float $best, ?float $worst, ?string $bestPk, ?string $worstPk, float $value, string $pk): array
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

function time_to_seconds(string $time): int
{
    [$hours, $minutes, $seconds] = array_map("intval", explode(":", $time));
    return ($hours * 3600) + ($minutes * 60) + $seconds;
}

function seconds_to_time(float $seconds): string
{
    $seconds = (int) $seconds; // cast to int
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $seconds %= 60;
    return sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
}

function format_time_as_mmss(string $time): string
{
    [$hours, $minutes, $seconds] = array_map("intval", explode(":", $time));
    $totalMinutes = ($hours * 60) + $minutes;
    return sprintf("%02d:%02d", $totalMinutes, $seconds);
}

function last_two_digits(string $value): string
{
    return sprintf("%02d", substr($value, -2));
}

function position_to_percentile(float $decimalPosition)
{
    $percentilePosition = round($decimalPosition * 100) . "%";
    return $percentilePosition;
}

function average_of_column($array, $column)
{
    $columns = array_column($array, $column);
    $average = array_sum($columns) / count($array);
    return $average;
}

function gap_in_dates(DateTimeImmutable $date1, DateTimeImmutable $date2): int
{
    // Calculate the difference
    $interval = $date1->diff($date2);
    // Get the difference in days
    $days = $interval->days;

    return $days;
}

function date_to_string(DateTimeImmutable $date)
{
    return date_format($date, "d/m/Y");
}

$sql = "SELECT name, full_name, colour, colour2 FROM parks";
$result = $conn->query($sql);

$alphabeteer = [];
$parkrunAlphabet = "abcdefghijklmnopqrstuvwyz";
foreach (str_split($parkrunAlphabet) as $char) {
    $alphabeteer[$char] = [];
}

$parkColours = [];
$parkCSS = "<style>";
while ($row = $result->fetch_assoc()) {
    $name = $row["name"];
    $colour1 = $row["colour"];
    $colour2 = $row["colour2"];
    $parkCSS .= ".$name{";
    $parkCSS .= "background-color: $colour1 !important;";
    $parkCSS .= "color: $colour2 !important;";
    $parkCSS .= "}";
    $parkColours[$name] = [$colour1, $colour2];
    $fullName = $row["full_name"];
    $firstChar = substr($fullName, 0, 1);
    $alphabeteer[$firstChar][] = $fullName;
}
$parkCSS .= "</style>";

// $sql = "SELECT pk, date, time, park, position, pos_out_of FROM runs ORDER BY date";

$runners = ["paddi" => 10632350];
$whoRan = "paddi";
$sql = $conn->prepare("SELECT pk, date, time, park, position, pos_out_of, course FROM runs WHERE runner=? ORDER BY date");
$sql->bind_param("s", $runners[$whoRan]);
$sql->execute();
$result = $sql->get_result();

$fetchedEvents = [];
while ($row = $result->fetch_assoc()) {
    $fetchedEvents[] = $row;
}

$sql = $conn->prepare("SELECT pk, date, role, park FROM volunteers WHERE runner=? ORDER BY date");
$sql->bind_param("s", $runners[$whoRan]);
$sql->execute();
$result = $sql->get_result();
while ($row = $result->fetch_assoc()) {
    $fetchedEvents[] = $row;
}

// initialise tracking
$events = [];
$parkData = [];
$overall = [
    "time" => ["best" => null, "worst" => null, "bestPk" => null, "worstPk" => null],
    "position" => ["best" => null, "worst" => null, "bestPk" => null, "worstPk" => null],
];
$streak = [];
$longestStreak = [];
$milestonesClassic = [25, 50, 100, 250, 500, 1000];
$milestonesNew = [25, 50, 100, 200, 250, 300, 400, 500, 600, 700, 800, 900, 1000];
$milestoneAchievesClassic = [];
$milestoneAchievesNew = [];
$milestoneColours = [
    25 => "#9979CC",
    50 => "#FE2229",
    100 => "#1B191C",
    200 => "#4FA5D9",
    250 => "#205F62",
    300 => "#E5612E",
    400 => "#880030",
    500 => "#014EC9",
    600 => "#B2D601",
    700 => "#262E5F",
    800 => "#80217D",
    900 => "#5C8C30",
    1000 => "#FDEB20"
];

// challenges
$stopwatchBingo = [];
for ($i = 0; $i < 60; $i++) {
    $stopwatchBingo[sprintf("%02d", $i)] = [];
}
$positionBingo = [];
for ($i = 0; $i < 100; $i++) {
    $positionBingo[sprintf("%02d", $i)] = [];
}
$dateBingo = [];

usort($fetchedEvents, fn($a, $b) => strtotime($a["date"]) <=> strtotime($b["date"]));
$latestRunDate = null;
$runNumberOverall = 1;
$totalRunTime = 0;
foreach ($fetchedEvents as $row) {
    $runOrVolunteer = isset($row["role"]) ? "V" : "R";
    $pk = $runOrVolunteer . $row["pk"];
    $park = $row["park"];
    $date = DateTimeImmutable::createFromFormat("!Y-m-d", $row["date"]); // this makes a string
    $dayOfWeek = date("l", strtotime($row["date"]));
    $eventType = ($dayOfWeek == "Saturday" ? "Normal" : "Special");

    $streakLost = false;
    // streak
    if ($streak == []) {
        $streak = ["length" => 1, "start" => $date, "end" => $date];
        $longestStreak = $streak;
    } else {
        if (gap_in_dates($date, $streak["end"]) == 7) {
            // kept streak
            $streak["length"]++;
            $streak["end"] = $date;
        } else if (gap_in_dates($date, $streak["end"]) <= 7) {
            // ignore christmas/new year runs
        } else {
            // lost streak
            $streakLost = true;
            if ($streak["length"] > $longestStreak["length"]) {
                // new longest streak
                $longestStreak = $streak;
            }
            $streak = ["length" => 1, "start" => $date, "end" => $date];
        }
        if ($streak["length"] > $longestStreak["length"]) {
            // new longest streak
            $longestStreak = $streak;
        }
    }

    $yearlessDate = substr(date_to_string($date), 0, 5);
    if (isset($dateBingo[$yearlessDate])) {
        $dateBingo[$yearlessDate][] = $pk;
    } else {
        $dateBingo[$yearlessDate] = [$pk];
    }

    if ($runOrVolunteer == "V") {
        $role = $row["role"];
        $events[$pk] = [
            "type" => "volunteer",
            "park" => $park,
            "date" => $date,
            "role" => $role,
            "event_type" => $eventType,
            "streak_lost" => $streakLost
        ];
    } else {
        $time = $row["time"];
        $position = (int) $row["position"];
        $positionOutOf = (int) $row["pos_out_of"];
        $course = $row["course"];
        $decimalPosition = $position / $positionOutOf;
        $seconds = time_to_seconds($time);
        $totalRunTime += $seconds;

        // initialise park entry if missing
        if (!isset($parkData[$park])) {
            $parkData[$park] = [
                "time" => ["best" => null, "worst" => null, "bestPk" => null, "worstPk" => null],
                "position" => ["best" => null, "worst" => null, "bestPk" => null, "worstPk" => null],
                "runs" => []
            ];
        }

        // update overall best/worst
        $overall["time"] = check_if_best_or_worst($overall["time"]["best"], $overall["time"]["worst"], $overall["time"]["bestPk"], $overall["time"]["worstPk"], $seconds, $pk);
        $overall["position"] = check_if_best_or_worst($overall["position"]["best"], $overall["position"]["worst"], $overall["position"]["bestPk"], $overall["position"]["worstPk"], $decimalPosition, $pk);

        // update park best/worst
        $parkData[$park]["time"] = check_if_best_or_worst($parkData[$park]["time"]["best"], $parkData[$park]["time"]["worst"], $parkData[$park]["time"]["bestPk"], $parkData[$park]["time"]["worstPk"], $seconds, $pk);
        $parkData[$park]["position"] = check_if_best_or_worst($parkData[$park]["position"]["best"], $parkData[$park]["position"]["worst"], $parkData[$park]["position"]["bestPk"], $parkData[$park]["position"]["worstPk"], $decimalPosition, $pk);

        if (in_array($runNumberOverall, $milestonesClassic)) {
            $milestoneAchievesClassic[$runNumberOverall] = $date;
        }
        if (in_array($runNumberOverall, $milestonesNew)) {
            $milestoneAchievesNew[$runNumberOverall] = $date;
        }

        $events[$pk] = [
            "type" => "run",
            "park" => $park,
            "date" => $date,
            "time" => $time,
            "seconds" => $seconds,
            "position" => $position,
            "pos_out_of" => $positionOutOf,
            "course" => $course,
            "pos_decimal" => $decimalPosition,
            "is_overall_running_pb" => $overall["time"]["is_best"],
            "is_overall_running_pw" => $overall["time"]["is_worst"],
            "run_num_overall" => $runNumberOverall,
            "run_num_park" => count($parkData[$park]["runs"]) + 1,
            "event_type" => $eventType,
            "streak_lost" => $streakLost
        ];

        $parkData[$park]["runs"][$pk] = $events[$pk];

        // challenges
        $stopwatchBingo[last_two_digits($time)][] = $pk;
        $positionBingo[last_two_digits((string) $position)][] = $pk;

        if ($latestRunDate == null || $date > $latestRunDate) {
            $latestRunDate = $date;
        }
        $runNumberOverall += 1;
    }
}
$runNumberOverall -= 1; // to make sure that addition at the end of the loop doesn't add an extra.
$averageTimeOverall = $totalRunTime / $runNumberOverall;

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

function get_saturday_from_now(int $n, bool $ranToday)
{
    $date = new DateTimeImmutable();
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

rank_by_key($events, "seconds", "time_rank_overall", false);
rank_by_key($events, "pos_decimal", "pos_rank_overall", false);
foreach ($parkData as $park => &$thisParkData) {
    rank_by_key($thisParkData["runs"], "seconds", "time_rank_parkly", false);
    rank_by_key($thisParkData["runs"], "pos_decimal", "pos_rank_parkly", false);
    foreach ($thisParkData["runs"] as $pk => $run) {
        $events[$pk]["time_rank_parkly"] = $run["time_rank_parkly"];
        $events[$pk]["pos_rank_parkly"] = $run["pos_rank_parkly"];
    }
}
unset($thisParkData);

function highlight_class(string $pk, string $metric, $overall, $parkData, $park): string
{
    switch ($pk) {
        case ($overall[$metric]["bestPk"]):
            $class = "big-green";
            break;
        case ($overall[$metric]["worstPk"]):
            $class = "big-red";
            break;
        case ($parkData[$park][$metric]["bestPk"]):
            $class = "green";
            break;
        case ($parkData[$park][$metric]["worstPk"]):
            $class = "red";
            break;
        default:
            $class = "";
    }
    return $class;
}

function challenge_bar(string $title, string $description, int $barCompleted, int $barMax, bool $removeGap = false): void
{
    echo "<p class='challenge-title'" . ($removeGap ? "style='margin-top:0;'" : "") . ">$title</p>";
    echo "<p class='challenge-desc'>$description</p>";
    $barPercent = round(($barCompleted / $barMax) * 100);
    ?>
    <div class="progress-wrapper">
        <progress value="<?= $barCompleted ?>" max="<?= $barMax ?>"></progress>
        <span class="percentage"><?= $barPercent ?>%</span>
    </div>
    <?php
}

function all_runs(): array
{
    global $events;
    $allRuns = [];
    foreach ($events as $pk => $row) {
        if ($row["type"] == "run") {
            $allRuns[$pk] = $row;
        }
    }
    return $allRuns;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parkruns</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.plot.ly/plotly-latest.min.js"></script>
    <script src="js/utility.js"></script>
    <script src="js/run-window.js" defer></script>
    <script src="js/table-filter.js" defer></script>
    <script src="js/milestones.js" defer></script>
    <script src="js/table-highlight.js" defer></script>
    <script src="js/time-range-colouring.js" defer></script>
    <script src="js/charts.js" defer></script>
    <?php echo $parkCSS ?>
</head>

<body>
    <header>
        <h1>My Parkrun Dashboard</h1>
        <nav>
            <a href="#runs">Runs</a>
            <a href="#stats">Stats</a>
            <a href="#achievements">Achievements</a>
            <a href="#graphs">Graphs</a>
        </nav>
    </header>
    <main>
        <hr id="runs">
        <h2>My Runs</h2>
        <div class="divisor">
            <div class="big-table">
                <table class="styled-table" id="main-table">
                    <thead>
                        <tr>
                            <th rowspan="2">Run #</th>
                            <th rowspan="2">Date</th>
                            <th rowspan="2">Park</th>
                            <th rowspan="2">Time</th>
                            <th colspan="3">Position</th>
                            <th rowspan="2">PB</th>
                            <th rowspan="2">PW</th>
                            <!-- <th rowspan="2">Off PB</th> -->
                        </tr>
                        <tr>
                            <th>Pos</th>
                            <th>Out Of</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <?php
                    foreach ($events as $pk => $row) {
                        $park = $row["park"];
                        $date = date_to_string($row["date"]);
                        $type = $row["type"];
                        $streakLost = $row["streak_lost"];

                        if ($streakLost) {
                            $streakLost = "streak-lost";
                        } else {
                            $streakLost = "";
                        }
                        $special = ($row["event_type"] == "Special" ? " S" : "");

                        if ($type == "run") {
                            $time = $row["time"];
                            $seconds = $row["seconds"];
                            $position = $row["position"];
                            $positionOutOf = $row["pos_out_of"];
                            $course = $row["course"];
                            $decimalPosition = $row["pos_decimal"];
                            $ispb = $row["is_overall_running_pb"];
                            $ispw = $row["is_overall_running_pw"];
                            $timeRank = $row["time_rank_overall"];
                            $timeRankParkly = $row["time_rank_parkly"];
                            $posRank = $row["pos_rank_overall"];
                            $runNum = $row["run_num_overall"];
                            $runNumPark = $row["run_num_park"];

                            $difference = $seconds - $overall["time"]["best"];
                            $differenceFormatted = format_time_as_mmss(seconds_to_time($difference));
                            $row["overall_diff_pb"] = $differenceFormatted;
                            $difference = $seconds - $parkData[$park]["time"]["best"];
                            $differenceFormatted = format_time_as_mmss(seconds_to_time($difference));
                            $row["park_diff_pb"] = $differenceFormatted;
                            $row["formatted_date"] = date_to_string($row["date"]);

                            $onClick = json_encode($row);

                            echo "<tr date='$date' onclick='showRunWindow($onClick)' park='$park' class='$streakLost'>";
                            echo "<td>$runNum$special</td>";
                            echo "<td>$date</td>";
                            if ($course) {
                                echo "<td class='$park'>$park<sub>$course</sub></td>";
                            } else {
                                echo "<td class='$park'>$park</td>";
                            }

                            $timeClass = highlight_class($pk, "time", $overall, $parkData, $park);
                            $positionClass = highlight_class($pk, "position", $overall, $parkData, $park);

                            echo "<td class='$timeClass'>" . format_time_as_mmss($time) . "</td>";
                            echo "<td>$position</td>";
                            echo "<td>$positionOutOf</td>";
                            echo "<td class='$positionClass'>" . position_to_percentile($decimalPosition) . "</td>";
                            echo "<td class='" . ($ispb ? "green" : "red") . " mid-cell'>" . ($ispb ? "✔" : "✖") . "</td>";
                            echo "<td class='" . ($ispw ? "green" : "red") . " mid-cell'>" . ($ispw ? "✔" : "✖") . "</td>";
                            echo "</tr>";
                        } else {
                            $role = $row["role"];
                            echo "<tr date='$date' park='$park' class='$streakLost'>";
                            echo "<td>$special</td>";
                            echo "<td>$date</td>";
                            echo "<td class='$park $streakLost'>$park</td>";
                            echo "<td colspan=6><b>Volunteered As: </b>$role</td></tr>";
                        }
                    }
                    ?>
                </table>
            </div>
            <div class="mini-tables column">
                <div class="overall-table">
                    <table class="styled-table">
                        <thead>
                            <tr>
                                <td class="Overall">Overall</td>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- TODO: Refactor these 4 -->
                            <?php $date = date_to_string($events[$overall["time"]["bestPk"]]["date"]); ?>
                            <tr date="<?= $date ?>" class="date-highlighter">
                                <th scope="row">Best Time</th>
                                <td><?= format_time_as_mmss(seconds_to_time($overall["time"]["best"])) ?></td>
                                <td><?= $date ?></td>
                                <?php $park = $events[$overall["time"]["bestPk"]]["park"];
                                echo "<td class='$park'>$park</td>" ?>
                            </tr>

                            <?php $date = date_to_string($events[$overall["position"]["bestPk"]]["date"]); ?>
                            <tr date="<?= $date ?>" class="date-highlighter">
                                <th scope="row">Best Position</th>
                                <td><?= position_to_percentile($overall["position"]["best"]) ?></td>
                                <td><?= $date ?></td>
                                <?php $park = $events[$overall["position"]["bestPk"]]["park"];
                                echo "<td class='$park'>$park</td>" ?>
                            </tr>

                            <?php $date = date_to_string($events[$overall["time"]["worstPk"]]["date"]); ?>
                            <tr date="<?= $date ?>" class="date-highlighter">
                                <th scope="row">Worst Time</th>
                                <td><?= format_time_as_mmss(seconds_to_time($overall["time"]["worst"])) ?></td>
                                <td><?= $date ?></td>
                                <?php $park = $events[$overall["time"]["worstPk"]]["park"];
                                echo "<td class='$park'>$park</td>" ?>
                            </tr>

                            <?php $date = date_to_string($events[$overall["position"]["worstPk"]]["date"]); ?>
                            <tr date="<?= $date ?>" class="date-highlighter">
                                <th scope="row">Worst Position</th>
                                <td><?= position_to_percentile($overall["position"]["worst"]) ?></td>
                                <td><?= $date ?></td>
                                <?php $park = $events[$overall["position"]["worstPk"]]["park"];
                                echo "<td class='$park'>$park</td>" ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <br>
                <div id="individual-parks">
                    <?php
                    foreach ($parkData as $park => $row) {
                        ?>
                        <table class="styled-table">
                            <thead>
                                <tr>
                                    <?php echo "<td class='$park park-selector' park='$park'>$park</td>"; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $date = date_to_string($row["runs"][$row["time"]["bestPk"]]["date"]); ?>
                                <tr date="<?= $date ?>" class="date-highlighter">
                                    <th scope="row">Best Time</th>
                                    <td><?= format_time_as_mmss(seconds_to_time($row["time"]["best"])) ?></td>
                                    <td><?= $date ?></td>
                                </tr>

                                <?php $date = date_to_string($row["runs"][$row["position"]["bestPk"]]["date"]); ?>
                                <tr date="<?= $date ?>" class="date-highlighter">
                                    <th scope="row">Best Position</th>
                                    <td><?= position_to_percentile($row["position"]["best"]) ?></td>
                                    <td><?= $date ?></td>
                                </tr>

                                <?php $date = date_to_string($row["runs"][$row["time"]["worstPk"]]["date"]); ?>
                                <tr date="<?= $date ?>" class="date-highlighter">
                                    <th scope="row">Worst Time</th>
                                    <td><?= format_time_as_mmss(seconds_to_time($row["time"]["worst"])) ?></td>
                                    <td><?= $date ?></td>
                                </tr>

                                <?php $date = date_to_string($row["runs"][$row["position"]["worstPk"]]["date"]); ?>
                                <tr date="<?= $date ?>" class="date-highlighter">
                                    <th scope="row">Worst Position</th>
                                    <td><?= position_to_percentile($row["position"]["worst"]) ?></td>
                                    <td><?= $date ?></td>
                                </tr>
                            </tbody>
                        </table>
                        <?php
                    }
                    ?>
                </div>
            </div>
            <div class="hints-box column">
                <h3>Hints:</h3>
                <ul>
                    <li>Click on the row of a run to see more details about it.</li>
                    <li>Click on the title of a park table to show only events of this park.</li>
                    <li>Hover over a row of a park table to highlight the relevant run</li>
                </ul>
            </div>
        </div>
        <hr id="stats">
        <h2>Assorted Stats</h2>
        <div class="divisor">
            <div class="stats-1 column">
                <table class="styled-table">
                    <thead>
                        <tr>
                            <th scope="col">Park</th>
                            <th scope="col">First Run</th>
                            <th scope="col">Last Run</th>
                            <th scope="col">Total Runs</th>
                            <th scope="col">Avg. Time</th>
                            <th scope="col">Avg. People</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="overall-row">
                            <td class="Overall">Overall</td>
                            <?php
                            echo "<td>" . date_to_string(reset($events)["date"]) . "</td>";
                            echo "<td>" . date_to_string(end($events)["date"]) . "</td>";
                            echo "<td>" . $runNumberOverall . "</td>";
                            echo "<td>" . format_time_as_mmss(seconds_to_time($averageTimeOverall)) . "</td>";
                            echo "<td>" . number_format(average_of_column(all_runs(), "pos_out_of"), 2) . "</td>"; ?>
                        </tr>
                        <?php
                        foreach ($parkData as $park => $row) {
                            $ParkRuns = $row["runs"];
                            echo "<tr>";
                            echo "<td class='$park'>$park</td>";
                            echo "<td>" . date_to_string(reset($ParkRuns)["date"]) . "</td>";
                            echo "<td>" . date_to_string(end($ParkRuns)["date"]) . "</td>";
                            echo "<td>" . count($ParkRuns) . "</td>";
                            echo "<td>" . format_time_as_mmss(seconds_to_time(average_of_column($ParkRuns, "seconds"))) . "</td>";
                            echo "<td>" . number_format(average_of_column($ParkRuns, "pos_out_of"), 2) . "</td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
                <br>
                <table class="styled-table" id="streak-table">
                    <thead>
                        <tr>
                            <th>Streak</th>
                            <th>Length</th>
                            <th>Started</th>
                            <th>Ended</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Longest</td>
                            <?php
                            echo "<td>" . $longestStreak['length'] . "</td>";
                            echo "<td>" . date_to_string($longestStreak['start']) . "</td>";
                            echo "<td>" . date_to_string($longestStreak['end']) . "</td>";
                            ?>
                        </tr>
                        <tr>
                            <td>Current</td>
                            <?php
                            echo "<td>" . $streak['length'] . "</td>";
                            echo "<td>" . date_to_string($streak['start']) . "</td>";
                            echo "<td>" . date_to_string($streak['end']) . "</td>";
                            ?>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="stats-2">
                <table class="styled-table" id="range-table">
                    <thead>
                        <tr>
                            <th scope="col">Range</th>
                            <th class="Overall" scope="col">Overall</th>
                            <?php foreach ($parkData as $park => $row) {
                                echo "<th class='$park'>$park</th>";
                            } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rangeTableMaxRunCountOverall = 0;
                        $rangeTableMaxRunCountParks = 0;
                        $minSecs = (int) $overall["time"]["best"];
                        $maxSecs = (int) $overall["time"]["worst"];
                        $minMins = intdiv($minSecs, 60);
                        $maxMins = intdiv($maxSecs, 60);
                        for ($m = $minMins; $m <= $maxMins; $m++) {
                            $rangeLabel = sprintf("%02d &le; t < %02d", $m, $m + 1);

                            // Count overall
                            $overallCount = 0;
                            foreach ($events as $run) {
                                if ($run["type"] == "run") {
                                    $runMins = intdiv($run["seconds"], 60);
                                    if ($runMins === $m) {
                                        $overallCount++;
                                    }
                                }
                            }
                            $rangeTableMaxRunCountOverall = max($rangeTableMaxRunCountOverall, $overallCount);
                            echo "<tr>";
                            echo "<td>$rangeLabel</td>";
                            // cell should be blank if no runs
                            echo "<td class='overall-col range-cell'>" . ($overallCount > 0 ? $overallCount : "") . "</td>";

                            // Per park
                            foreach ($parkData as $park => $row) {
                                $parkCount = 0;
                                // iterate over every run, per park
                                foreach ($row["runs"] as $run) {
                                    $runMins = intdiv($run["seconds"], 60);
                                    if ($runMins === $m) {
                                        $parkCount++;
                                    }
                                }
                                $rangeTableMaxRunCountParks = max($rangeTableMaxRunCountParks, $parkCount);
                                // cell should be blank if no runs
                                echo "<td class='range-cell park-col'>" . ($parkCount > 0 ? $parkCount : "") . "</td>";
                            }
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
        <hr id="achievements">
        <h2>My Achievements</h2>
        <div class="divisor">
            <div class="challenges">
                <h3>Challenges</h3>
                <?php
                $barCompleted = count(array_filter($stopwatchBingo, function ($x) {
                    return count($x) > 0;
                }));
                challenge_bar(
                    "Stopwatch bingo",
                    "Get all of the seconds from 00 to 59 in your parkrun finish time",
                    $barCompleted,
                    60,
                    true
                );

                $barCompleted = count(array_filter($positionBingo, function ($x) {
                    return count($x) > 0;
                }));
                challenge_bar(
                    "Position bingo",
                    "Get all finish positions from 00-99",
                    $barCompleted,
                    100
                );

                $barCompleted = max(
                    array_map("count", array_column($parkData, "runs"))
                );
                challenge_bar(
                    "Single-ton",
                    "Attend 100 parkruns at the same location",
                    $barCompleted,
                    100
                );

                $barCompleted = count($parkData);
                challenge_bar(
                    "Tourist",
                    "Attend 20 different parkrun locations",
                    $barCompleted,
                    20
                );

                $barCompleted = count($dateBingo);
                challenge_bar(
                    "Date bingo",
                    "Attend a parkrun on every day of the year",
                    $barCompleted,
                    366
                );

                $barCompleted = count(array_filter($alphabeteer, function ($x) {
                    return count($x) > 0;
                }));
                challenge_bar(
                    "Alphabeteer",
                    "Attend a parkrun starting with every letter of the alphabet",
                    $barCompleted,
                    strlen($parkrunAlphabet)
                );
                ?>
            </div>
            <div class="milestones column">
                <h3>Milestones</h3>
                <?php
                $ranToday = false;
                if ($latestRunDate->format("Y-m-d") === (new DateTimeImmutable)->format("Y-m-d")) {
                    $ranToday = true;
                } ?>

                <div class="switch-div">
                    <label class="switch">
                        <input type="checkbox" id="milestone-switch" checked>
                        <span class="slider"></span>
                    </label>
                    <label id="milestone-switch-label">Classic</label>
                </div>

                <div id="classic-milestones">
                    <?php
                    foreach ($milestonesClassic as $milestone) {
                        $colour = $milestoneColours[$milestone] ?? "#4caf50"; // fallback color
                        $percentage = min(100, round(($runNumberOverall / $milestone) * 100));
                        echo "<div class='progress-container'>";
                        echo "<div class='progress-label-container'>";
                        echo "<label for='milestone-bar-$milestone'>$milestone runs</label>";
                        if ($runNumberOverall < $milestone) {
                            $needed = $milestone - $runNumberOverall;
                            $estimatedDate = get_saturday_from_now($needed, $ranToday);
                            echo "<p>Estimated: $estimatedDate</p>";
                        } else {
                            $achieved = $milestoneAchievesClassic[$milestone];
                            echo "<p>Achieved: " . date_to_string($achieved) . "</p>";
                        }
                        echo "</div>";
                        echo "<div class='progress-wrapper'>";
                        echo "<progress id='milestone-bar-$milestone' value='$runNumberOverall' max='$milestone' style='--progress-color: $colour;'></progress>";
                        echo "<span class='percentage'>$percentage%</span>";
                        echo "</div>"; // .progress-wrapper
                        echo "</div>"; // .progress-container
                    }
                    ?>
                </div>
                <div id="new-milestones" hidden>
                    <?php
                    foreach ($milestonesNew as $milestone) {
                        $colour = $milestoneColours[$milestone] ?? "#4caf50"; // fallback color
                        $percentage = min(100, round(($runNumberOverall / $milestone) * 100));
                        echo "<div class='progress-container'>";
                        echo "<div class='progress-label-container'>";
                        echo "<label for='milestone-bar-$milestone'>$milestone runs</label>";
                        if ($percentage < 100) {
                            $needed = $milestone - $runNumberOverall;
                            $estimatedDate = get_saturday_from_now($needed, $ranToday);
                            echo "<p>Estimated: $estimatedDate</p>";
                        } else {
                            $achieved = $milestoneAchievesNew[$milestone];
                            echo "<p>Achieved: " . date_to_string($achieved) . "</p>";
                        }
                        echo "</div>";
                        echo "<div class='progress-wrapper'>";
                        echo "<progress id='milestone-bar-$milestone' value='$runNumberOverall' max='$milestone' style='--progress-color: $colour;'></progress>";
                        echo "<span class='percentage'>$percentage%</span>";
                        echo "</div>"; // .progress-wrapper
                        echo "</div>"; // .progress-container
                    }
                    ?>
                </div>
            </div>
        </div>
        <div id="runWindow">
            <div id="runWindow-content">
                <h1 id="run-title"></h1>
                <dl>
                    <dt>Time</dt>
                    <dd id="run-time"></dd>
                    <dt>Position</dt>
                    <dd id="run-position"></dd>
                </dl>
                <h2 id="run-park"></h2>
                <p id="run-parkly-num"></p>
                <p id="run-parkly-time-rank"></p>
                <p id="run-parkly-pos-rank"></p>
                <p id="run-parkly-pb-diff"></p>
                <h2>Overall</h2>
                <p id="run-overall-num"></p>
                <p id="run-overall-time-rank"></p>
                <p id="run-overall-pos-rank"></p>
                <p id="run-overall-pb-diff"></p>
            </div>
        </div>
        <hr id="graphs">
        <h2>Graphs</h2>
        <div>
            <?php
            $minimumRunsForGraph = 4;
            $graphedParks = ["All"];
            foreach ($parkData as $park => $thisParkData) {
                if (count($thisParkData["runs"]) > $minimumRunsForGraph) {
                    $graphedParks[] = $park;
                }
            }

            foreach ($graphedParks as $graphingPark):
                $runs2 = [];
                foreach ($events as $run) {
                    if ($run["type"] == "run" && ($graphingPark == "All" || $run["park"] == $graphingPark)) {
                        $runs2[] = $run;
                    }
                }

                $plotData = [];
                foreach ($runs2 as $run) {
                    $plotData["x"][] = $run["date"]->format("Y-m-d");
                    $plotData["y"][] = $run["seconds"];
                    $plotData["type"] = "scatter";
                    $plotData["mode"] = "lines+markers";
                    $plotData["name"] = "Run Time";
                }
                $plotData = [$plotData]; // wrap as array of traces
                $jsonPlotData = json_encode($plotData);

                $backgrounds = [];
                $currentPark = null;
                $startDate = null;
                $previousDate = null;

                // Make sure runs are sorted by date
                // usort($runs2, fn($a, $b) => strtotime($a["date"]) <=> strtotime($b["date"]));
            
                foreach ($runs2 as $index => $run) {
                    if ($run["park"] !== $currentPark || gap_in_dates($previousDate, $run["date"]) > 7) {
                        // Save previous range
                        if ($currentPark !== null && $startDate !== null) {
                            $x0 = $startDate;
                            $x1 = $previousDate;

                            $backgrounds[] = [
                                "park" => $currentPark,
                                "x0" => $x0->modify("-3 days -12 hours")->format("Y-m-d"),
                                "x1" => $x1->modify("+3 days +12 hours")->format("Y-m-d")
                            ];
                        }
                        // Start new range
                        $currentPark = $run["park"];
                        $startDate = $run["date"];
                    }
                    $previousDate = $run["date"];
                }

                // Add the last range using the actual last run's date
                $lastDate = $runs2[array_key_last($runs2)]["date"];
                if ($currentPark !== null && $startDate !== null) {
                    $x0 = $startDate;
                    $x1 = $lastDate;
                    $backgrounds[] = [
                        "park" => $currentPark,
                        "x0" => $x0->modify("-3 days -12 hours")->format("Y-m-d"),
                        "x1" => $x1->modify("+3 days +12 hours")->format("Y-m-d")
                    ];
                }

                foreach ($backgrounds as &$bg) {
                    $bg["color"] = $parkColours[$bg["park"]][0] ?? "rgba(255, 255, 0, 1)";
                }
                unset($bg);
                ?>
                <div id="graph<?= $graphingPark ?>" class="run-chart" style="width: 100%; height: 600px;"
                    data-title="<?= $graphingPark ?>" data-chart="<?= htmlspecialchars(json_encode([
                          'plotData' => $plotData,
                          'backgrounds' => $backgrounds,
                      ], JSON_THROW_ON_ERROR)) ?>">
                </div>
            <?php endforeach; ?>
        </div>
    </main>
    <footer>
        <div id="footer-left"></div>
        <div id="footer-mid"></div>
        <div id="footer-right">
            <a class="image-link" href="https://github.com/PD222222/parkrun-project">
                <img src="assets/github-logo.svg" width="32" height="32">View on GitHub</a>
        </div>
    </footer>
    <script>
        const rangeTableMaxRunCountOverall = <?= $rangeTableMaxRunCountOverall ?>;
        const rangeTableMaxRunCountParks = <?= $rangeTableMaxRunCountParks ?>;
    </script>
</body>

</html>