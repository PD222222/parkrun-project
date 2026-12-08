<?php
include "setup.php";

function check_bw(?float $best, ?float $worst, ?int $bestPk, ?int $worstPk, float $value, int $pk): array
{
    $isb = false;
    $isw = false;

    if ($best === null || $value < $best) {
        $best = $value;
        $bestPk = $pk;
        $isb = true;
    }

    if ($worst === null || $value > $worst) {
        $worst = $value;
        $worstPk = $pk;
        $isw = true;
    }

    return [
        'best' => $best,
        'worst' => $worst,
        'is_best' => $isb,
        'is_worst' => $isw,
        'bestPk' => $bestPk,
        'worstPk' => $worstPk
    ];
}

function time_to_secs(string $time): int
{
    [$h, $m, $s] = array_map('intval', explode(':', $time));
    return ($h * 3600) + ($m * 60) + $s;
}

function secs_to_time(float $seconds): string
{
    $seconds = (int) $seconds; // cast to int
    $h = floor($seconds / 3600);
    $m = floor(($seconds % 3600) / 60);
    $s = $seconds % 60;
    return sprintf("%02d:%02d:%02d", $h, $m, $s);
}

function format_to_mmss(string $time): string
{
    [$h, $m, $s] = array_map('intval', explode(':', $time));
    $totalMinutes = ($h * 60) + $m;
    return sprintf("%02d:%02d", $totalMinutes, $s);
}

function last_two_digits(string $value): string
{
    return substr($value, -2);
}

function pos_to_percent(float $posDecimal)
{
    $posPercent = round($posDecimal * 100) . '%';
    return $posPercent;
}

function avg_of_col($array, $col)
{
    $columns = array_column($array, $col);
    $avg = array_sum($columns) / count($array);
    return $avg;
}

function gap_in_dates(string|DateTime $d1, string|DateTime $d2)
{
    // Convert strings to DateTime objects
    if (gettype($d1) == "string") {
        $d1 = DateTime::createFromFormat('d/m/Y', $d1);
    }
    if (gettype($d2) == "string") {
        $d2 = DateTime::createFromFormat('d/m/Y', $d2);
    }

    // Calculate the difference
    $interval = $d1->diff($d2);

    // Get the difference in days
    $days = $interval->days;

    return $days;
}

$sql = "SELECT name, full_name, colour, colour2 FROM parks";
$result = $conn->query($sql);


$alphabeteer = [];
foreach (str_split("abcdefghijklmnopqrstuvwy") as $char) {
    $alphabeteer[$char] = [];
}

$parkColours = [];
echo "<style>";
while ($row = $result->fetch_assoc()) {
    $name = $row['name'];
    $col1 = $row['colour'];
    $col2 = $row['colour2'];
    echo ".$name{";
    echo "background-color: $col1 !important;";
    echo "color: $col2 !important;";
    echo "}";
    $parkColours[$name] = [$col1, $col2];
    $fullName = $row['full_name'];
    $firstChar = substr($fullName, 0, 1);
    $alphabeteer[$firstChar][] = $fullName;

}
echo "</style>";

// $sql = "SELECT pk, date, time, park, position, pos_out_of FROM runs ORDER BY date";

$runners = ['paddi' => 10632350];
$whoRun = 'paddi';
$sql = "SELECT pk, date, time, park, position, pos_out_of, course FROM runs WHERE runner='" . $runners[$whoRun] . "' ORDER BY date";
$result = $conn->query($sql);

$fetchedEvents = [];
while ($row = $result->fetch_assoc()) {
    $fetchedEvents[] = $row;
}

$sql = "SELECT pk, date, role, park FROM volunteers WHERE runner='" . $runners[$whoRun] . "' ORDER BY date";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $fetchedEvents[] = $row;
}

//initialise tracking
$events = [];
$park_data = [];
$overall = [
    'time' => ['best' => null, 'worst' => null, 'bestPk' => null, 'worstPk' => null],
    'pos' => ['best' => null, 'worst' => null, 'bestPk' => null, 'worstPk' => null],
];
$streak = [];
$longestStreak = [];
$milestonesClassic = [25, 50, 100, 250, 500, 1000];
$milestonesNew = [25, 50, 100, 200, 250, 300, 400, 500, 600, 700, 800, 900, 1000];
$milestoneAchievesClassic = [];
$milestoneAchievesNew = [];
$milestoneColours = [
    25 => '#9979CC',
    50 => '#FE2229',
    100 => '#1B191C',
    200 => '#4FA5D9',
    250 => '#205F62',
    300 => '#E5612E',
    400 => '#880030',
    500 => '#014EC9',
    600 => '#B2D601',
    700 => '#262E5F',
    800 => '#80217D',
    900 => '#5C8C30',
    1000 => '#FDEB20'
];

//challenges
$stopwatchBingo = [];
for ($i = 0; $i < 60; $i++) {
    $stopwatchBingo[sprintf("%02d", $i)] = [];
}
$positionBingo = [];
for ($i = 0; $i < 100; $i++) {
    $positionBingo[sprintf("%02d", $i)] = [];
}
$dateBingo = [];

usort($fetchedEvents, fn($a, $b) => strtotime($a['date']) <=> strtotime($b['date']));
$latestRunDate = null;
$runNumOverall = 1;
$totalRunTime = 0;
foreach ($fetchedEvents as $row) {
    $pk = (int) $row['pk'];
    $park = $row['park'];
    $date = date("d/m/Y", strtotime($row['date'])); //this makes a string
    $day_of_week = date("l", strtotime($row['date']));
    $event_type = ($day_of_week == "Saturday" ? "Normal" : "Special");

    $streak_lost = false;
    //streak
    if ($streak == []) {
        $streak = [1, $date, $date];
        $longestStreak = $streak;
    } else {
        if (gap_in_dates($date, $streak[2]) == 7) {
            //kept streak
            $streak[0]++;
            $streak[2] = $date;
        } else if (gap_in_dates($date, $streak[2]) <= 7) {
            //ignore christmas/new year runs
        } else {
            //lost streak
            $streak_lost = true;
            if ($streak[0] > $longestStreak[0]) {
                //new longest streak
                $longestStreak = $streak;
            }
            $streak = [1, $date, $date];
        }
        if ($streak[0] > $longestStreak[0]) {
            //new longest streak
            $longestStreak = $streak;
        }
    }

    $yearlessDate = substr($date, 0, 5);
    if (isset($dateBingo[$yearlessDate])) {
        $dateBingo[$yearlessDate][] = $pk;
    } else {
        $dateBingo[$yearlessDate] = [$pk];
    }

    if (isset($row['role'])) {
        $pk += 100000; //this is to differentiate volunteers and runs
        $role = $row['role'];
        $events[$pk] = [
            'type' => 'volunteer',
            'park' => $park,
            'date' => $date,
            'role' => $role,
            'event_type' => $event_type,
            'streak_lost' => $streak_lost
        ];
    } else {
        $time = $row['time'];
        $pos = (int) $row['position'];
        $out_of = (int) $row['pos_out_of'];
        $course = $row['course'];
        $posDecimal = $pos / $out_of;
        $seconds = time_to_secs($time);
        $totalRunTime += $seconds;

        //initialise park entry if missing
        if (!isset($park_data[$park])) {
            $park_data[$park] = [
                'time' => ['best' => null, 'worst' => null, 'bestPk' => null, 'worstPk' => null],
                'pos' => ['best' => null, 'worst' => null, 'bestPk' => null, 'worstPk' => null],
                'runs' => []
            ];
        }

        //update overall best/worst
        $overall['time'] = check_bw($overall['time']['best'], $overall['time']['worst'], $overall['time']['bestPk'], $overall['time']['worstPk'], $seconds, $pk);
        $overall['pos'] = check_bw($overall['pos']['best'], $overall['pos']['worst'], $overall['pos']['bestPk'], $overall['pos']['worstPk'], $posDecimal, $pk);

        //update park best/worst
        $park_data[$park]['time'] = check_bw($park_data[$park]['time']['best'], $park_data[$park]['time']['worst'], $park_data[$park]['time']['bestPk'], $park_data[$park]['time']['worstPk'], $seconds, $pk);
        $park_data[$park]['pos'] = check_bw($park_data[$park]['pos']['best'], $park_data[$park]['pos']['worst'], $park_data[$park]['pos']['bestPk'], $park_data[$park]['pos']['worstPk'], $posDecimal, $pk);

        if (in_array($runNumOverall, $milestonesClassic)) {
            $milestoneAchievesClassic[$runNumOverall] = $date;
        }
        if (in_array($runNumOverall, $milestonesNew)) {
            $milestoneAchievesNew[$runNumOverall] = $date;
        }

        $events[$pk] = [
            'type' => 'run',
            'park' => $park,
            'date' => $date,
            'time' => $time,
            'seconds' => $seconds,
            'position' => $pos,
            'pos_out_of' => $out_of,
            'course' => $course,
            'pos_decimal' => $posDecimal,
            'is_overall_running_pb' => $overall['time']['is_best'],
            'is_overall_running_pw' => $overall['time']['is_worst'],
            'run_num_overall' => $runNumOverall,
            'run_num_park' => count($park_data[$park]['runs']) + 1,
            'event_type' => $event_type,
            'streak_lost' => $streak_lost
        ];

        $park_data[$park]['runs'][$pk] = $events[$pk];

        //challenges
        $stopwatchBingo[last_two_digits($time)][] = $pk;
        $positionBingo[last_two_digits($pos)][] = $pk;

        $dateAsDate = DateTime::createFromFormat('d/m/Y', $date);
        if ($latestRunDate == null || $dateAsDate > $latestRunDate) {
            // echo $date;
            $latestRunDate = $dateAsDate;
        }
        $runNumOverall += 1;
    }
}
$runNumOverall -= 1; //to make sure that addition at the end of the loop doesn't add an extra.
$avgTimeOverall = $totalRunTime / $runNumOverall;

function rankByKey(array &$data, string $keyName, string $newKey, bool $descending = true): array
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
    $prevValue = null;
    $adjustedRank = 1;

    foreach ($values as $itemKey => $value) {
        if ($prevValue !== null && $value !== $prevValue) {
            $rank = $adjustedRank;
        }

        $data[$itemKey][$newKey] = $rank;

        $prevValue = $value;
        $adjustedRank++;
    }

    return $data;
}

rankByKey($events, 'seconds', 'time_rank_overall', false);
rankByKey($events, 'pos_decimal', 'pos_rank_overall', false);
foreach ($park_data as $park => &$parkData) {
    rankByKey($parkData['runs'], 'seconds', 'time_rank_parkly', false);
    rankByKey($parkData['runs'], 'pos_decimal', 'pos_rank_parkly', false);
    foreach ($parkData['runs'] as $pk => $run) {
        $events[$pk]['time_rank_parkly'] = $run['time_rank_parkly'];
        $events[$pk]['pos_rank_parkly'] = $run['pos_rank_parkly'];
    }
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
                    // print_r($events);
                    foreach ($events as $pk => $row) {
                        $park = $row['park'];
                        $date = $row['date'];
                        $type = $row['type'];
                        $streak_lost = $row['streak_lost'];

                        if ($streak_lost) {
                            $streak_lost = 'streak-lost';
                        } else {
                            $streak_lost = '';
                        }
                        $special = ($row['event_type'] == "Special" ? " S" : "");

                        if ($type == 'run') {
                            $time = $row['time'];
                            $seconds = $row['seconds'];
                            $pos = $row['position'];
                            $out_of = $row['pos_out_of'];
                            $course = $row['course'];
                            $posDecimal = $row['pos_decimal'];
                            $ispb = $row['is_overall_running_pb'];
                            $ispw = $row['is_overall_running_pw'];
                            $timeRank = $row['time_rank_overall'];
                            $timeRankParkly = $row['time_rank_parkly'];
                            $posRank = $row['pos_rank_overall'];
                            $runNum = $row['run_num_overall'];
                            $runNumPark = $row['run_num_park'];

                            $diff = $seconds - $overall['time']['best'];
                            $diffFormatted = format_to_mmss(secs_to_time($diff));
                            $row['overall_diff_pb'] = $diffFormatted;
                            $diff = $seconds - $park_data[$park]['time']['best'];
                            $diffFormatted = format_to_mmss(secs_to_time($diff));
                            $row['park_diff_pb'] = $diffFormatted;

                            $onClick = json_encode($row);
                            echo "<tr date='$date' onclick='showRunWindow($onClick)' park='$park' class='$streak_lost'>";
                            echo "<td>$runNum$special</td>";
                            echo "<td>$date</td>";
                            echo "<td class='$park'>$park<sub>$course</sub></td>";
                            switch ($pk) {
                                case ($overall['time']['bestPk']):
                                    $time_class = "big-green";
                                    break;
                                case ($overall['time']['worstPk']):
                                    $time_class = "big-red";
                                    break;
                                case ($park_data[$park]['time']['bestPk']):
                                    $time_class = "green";
                                    break;
                                case ($park_data[$park]['time']['worstPk']):
                                    $time_class = "red";
                                    break;
                                default:
                                    $time_class = "";
                            }
                            switch ($pk) {
                                case ($overall['pos']['bestPk']):
                                    $pos_class = "big-green";
                                    break;
                                case ($overall['pos']['worstPk']):
                                    $pos_class = "big-red";
                                    break;
                                case ($park_data[$park]['pos']['bestPk']):
                                    $pos_class = "green";
                                    break;
                                case ($park_data[$park]['pos']['worstPk']):
                                    $pos_class = "red";
                                    break;
                                default:
                                    $pos_class = "";
                            }

                            echo "<td class='$time_class'>" . format_to_mmss($time) . "</td>";
                            echo "<td>$pos</td>";
                            echo "<td>$out_of</td>";
                            echo "<td class='$pos_class'>" . pos_to_percent($posDecimal) . "</td>";
                            echo "<td class='" . ($ispb ? 'green' : 'red') . " mid-cell'>" . ($ispb ? '✔' : '✖') . "</td>";
                            echo "<td class='" . ($ispw ? 'green' : 'red') . " mid-cell'>" . ($ispw ? '✔' : '✖') . "</td>";

                            // echo "<td>$diffFormatted</td>";
                            // echo "<td>$timeRank</td>";
                            // echo "<td>$timeRankParkly</td>";
                            // echo "<td>$runNumPark</td>";
                            // echo "<td>$posRank</td>";
                            echo "</tr>";
                        } else {
                            $role = $row['role'];
                            echo "<tr>";
                            echo "<td>$special</td>";
                            echo "<td>$date</td>";
                            echo "<td class='$park' class='$streak_lost'>$park</td>";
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
                            <?php $date = $events[$overall['time']['bestPk']]['date']; ?>
                            <tr date='<?= $date ?>' class="date-highlighter">
                                <th scope="row">Best Time</th>
                                <td><?= format_to_mmss(secs_to_time($overall['time']['best'])) ?></td>
                                <td><?= $date ?></td>
                                <?php $park = $events[$overall['time']['bestPk']]['park'];
                                echo "<td class='$park'>$park</td>" ?>
                            </tr>

                            <?php $date = $events[$overall['pos']['bestPk']]['date']; ?>
                            <tr date='<?= $date ?>' class="date-highlighter">
                                <th scope="row">Best Position</th>
                                <td><?= pos_to_percent($overall['pos']['best']) ?></td>
                                <td><?= $date ?></td>
                                <?php $park = $events[$overall['pos']['bestPk']]['park'];
                                echo "<td class='$park'>$park</td>" ?>
                            </tr>

                            <?php $date = $events[$overall['time']['worstPk']]['date']; ?>
                            <tr date='<?= $date ?>' class="date-highlighter">
                                <th scope="row">Worst Time</th>
                                <td><?= format_to_mmss(secs_to_time($overall['time']['worst'])) ?></td>
                                <td><?= $date ?></td>
                                <?php $park = $events[$overall['time']['worstPk']]['park'];
                                echo "<td class='$park'>$park</td>" ?>
                            </tr>

                            <?php $date = $events[$overall['pos']['worstPk']]['date']; ?>
                            <tr date='<?= $date ?>' class="date-highlighter">
                                <th scope="row">Worst Position</th>
                                <td><?= pos_to_percent($overall['pos']['worst']) ?></td>
                                <td><?= $date ?></td>
                                <?php $park = $events[$overall['pos']['worstPk']]['park'];
                                echo "<td class='$park'>$park</td>" ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <br>
                <div id="individual-parks">
                    <?php
                    foreach ($park_data as $park => $row) {
                        ?>
                        <table class="styled-table">
                            <thead>
                                <tr>
                                    <?php echo "<td class='$park park-selector' park='$park'>$park</td>"; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $date = $row['runs'][$row['time']['bestPk']]['date']; ?>
                                <tr date='<?= $date ?>' class="date-highlighter">
                                    <th scope="row">Best Time</th>
                                    <td><?= format_to_mmss(secs_to_time($row['time']['best'])) ?></td>
                                    <td><?= $date ?></td>
                                </tr>

                                <?php $date = $row['runs'][$row['pos']['bestPk']]['date']; ?>
                                <tr date='<?= $date ?>' class="date-highlighter">
                                    <th scope="row">Best Position</th>
                                    <td><?= pos_to_percent($row['pos']['best']) ?></td>
                                    <td><?= $date ?></td>
                                </tr>

                                <?php $date = $row['runs'][$row['time']['worstPk']]['date']; ?>
                                <tr date='<?= $date ?>' class="date-highlighter">
                                    <th scope="row">Worst Time</th>
                                    <td><?= format_to_mmss(secs_to_time($row['time']['worst'])) ?></td>
                                    <td><?= $date ?></td>
                                </tr>

                                <?php $date = $row['runs'][$row['pos']['worstPk']]['date']; ?>
                                <tr date='<?= $date ?>' class="date-highlighter">
                                    <th scope="row">Worst Position</th>
                                    <td><?= pos_to_percent($row['pos']['worst']) ?></td>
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
                <?php //error_log(print_r($events, true)); ?>
                <?php //echo '<pre>'.print_r($events,1).'</pre>'; ?>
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
                            echo "<td>" . reset($events)['date'] . "</td>";
                            echo "<td>" . end($events)['date'] . "</td>";
                            echo "<td>" . $runNumOverall . "</td>";

                            echo "<td>" . format_to_mmss(secs_to_time($avgTimeOverall)) . "</td>";

                            echo "<td>" . number_format(avg_of_col($events, 'pos_out_of'), 2) . "</td>"; ?>
                        </tr>
                        <?php
                        foreach ($park_data as $park => $row) {
                            $ParkRuns = $row['runs'];
                            echo "<tr>";
                            echo "<td class='$park'>$park</td>";
                            echo "<td>" . reset($ParkRuns)['date'] . "</td>";
                            echo "<td>" . end($ParkRuns)['date'] . "</td>";
                            echo "<td>" . count($ParkRuns) . "</td>";


                            echo "<td>" . format_to_mmss(secs_to_time(avg_of_col($ParkRuns, 'seconds'))) . "</td>";

                            echo "<td>" . number_format(avg_of_col($ParkRuns, 'pos_out_of'), 2) . "</td>";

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
                            foreach ($longestStreak as $s) {
                                echo "<td>$s</td>";
                            }
                            ?>
                        </tr>
                        <tr>
                            <td>Current</td>
                            <?php
                            foreach ($streak as $s) {
                                echo "<td>$s</td>";
                            }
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
                            <?php foreach ($park_data as $park => $row) {
                                echo "<th class='$park'>$park</th>";
                            } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rangeTableMaxRunCountOverall = 0;
                        $rangeTableMaxRunCountParks = 0;
                        $minSecs = $overall['time']['best'];
                        $maxSecs = $overall['time']['worst'];
                        $minMins = intdiv($minSecs, 60);
                        $maxMins = intdiv($maxSecs, 60);
                        for ($m = $minMins; $m <= $maxMins; $m++) {
                            $rangeLabel = sprintf("%02d &le; t < %02d", $m, $m + 1);

                            // Count overall
                            $overallCount = 0;
                            foreach ($events as $run) {
                                if ($run['type'] == 'run') {
                                    $runMins = intdiv($run['seconds'], 60);
                                    if ($runMins === $m) {
                                        $overallCount++;
                                    }
                                }
                            }
                            $rangeTableMaxRunCountOverall = max($rangeTableMaxRunCountOverall, $overallCount);
                            echo "<tr>";
                            echo "<td>$rangeLabel</td>";
                            //cell should be blank if no runs
                            echo "<td class='overall-col range-cell'>" . ($overallCount > 0 ? $overallCount : "") . "</td>";

                            // Per park
                            foreach ($park_data as $park => $row) {
                                $parkCount = 0;
                                //iterate over every run, per park
                                foreach ($row['runs'] as $run) {
                                    $runMins = intdiv($run['seconds'], 60);
                                    if ($runMins === $m) {
                                        $parkCount++;
                                    }
                                }
                                $rangeTableMaxRunCountParks = max($rangeTableMaxRunCountParks, $parkCount);
                                //cell should be blank if no runs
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
                <p class="challenge-title" style="margin-top:0px;">Stopwatch bingo</p>
                <p class="challenge-desc">Get all of the seconds from 00 to 59 in your parkrun finish time</p>
                <?php
                $barCompleted = count(array_filter($stopwatchBingo, function ($x) {
                    return count($x) > 0;
                }));
                $barMax = 60;
                $barPercent = round(($barCompleted / $barMax) * 100);
                ?>
                <div class="progress-wrapper">
                    <progress value="<?= $barCompleted ?>" max="<?= $barMax ?>"></progress>
                    <span class="percentage"><?= $barPercent ?>%</span>
                </div>

                <p class="challenge-title">Position bingo</p>
                <p class="challenge-desc">Get all finish positions from 00-99</p>
                <?php
                $barCompleted = count(array_filter($positionBingo, function ($x) {
                    return count($x) > 0;
                }));
                $barMax = 100;
                $barPercent = round(($barCompleted / $barMax) * 100);
                ?>
                <div class="progress-wrapper">
                    <progress value="<?= $barCompleted ?>" max="<?= $barMax ?>"></progress>
                    <span class="percentage"><?= $barPercent ?>%</span>
                </div>

                <p class="challenge-title">Single-ton</p>
                <p class="challenge-desc">Attend 100 parkruns at the same location</p>
                <?php
                $barCompleted = max(
                    array_map('count', array_column($park_data, 'runs'))
                );
                $barMax = 100;
                $barPercent = min(100, round(($barCompleted / $barMax) * 100));
                ?>
                <div class="progress-wrapper">
                    <progress value="<?= $barCompleted ?>" max="<?= $barMax ?>"></progress>
                    <span class="percentage"><?= $barPercent ?>%</span>
                </div>

                <!-- <p class="challenge-title">Daily</p>
                <p class="challenge-desc">Attend a parkrun on every day of the week</p> -->
                <p class="challenge-title">Tourist</p>
                <p class="challenge-desc">Attend 20 different parkrun locations</p>
                <?php
                $barCompleted = count($park_data);
                $barMax = 20;
                $barPercent = round(($barCompleted / $barMax) * 100);
                ?>
                <div class="progress-wrapper">
                    <progress value="<?= $barCompleted ?>" max="<?= $barMax ?>"></progress>
                    <span class="percentage"><?= $barPercent ?>%</span>
                </div>
                <p class="challenge-title">Date bingo</p>
                <p class="challenge-desc">Attend a parkrun on every day of the year</p>
                <?php
                $barCompleted = count($dateBingo);
                $barMax = 366;
                $barPercent = round(($barCompleted / $barMax) * 100);
                ?>
                <div class="progress-wrapper">
                    <progress value="<?= $barCompleted ?>" max="<?= $barMax ?>"></progress>
                    <span class="percentage"><?= $barPercent ?>%</span>
                </div>
                <p class="challenge-title">Alphabeteer</p>
                <p class="challenge-desc">Attend a parkrun starting with every letter of the alphabet</p>
                <?php
                $barCompleted = count(array_filter($alphabeteer, function ($x) {
                    return count($x) > 0;
                }));
                $barMax = 26;
                $barPercent = round(($barCompleted / $barMax) * 100);
                ?>
                <div class="progress-wrapper">
                    <progress value="<?= $barCompleted ?>" max="<?= $barMax ?>"></progress>
                    <span class="percentage"><?= $barPercent ?>%</span>
                </div>
                <!-- <p class="challenge-title">Parkrun</p>
            <p class="challenge-desc">Attend a parkrun starting with every letter of the word parkrun</p> -->
                <!-- <p class="challenge-title"></p>
            <p class="challenge-desc"></p> -->

            </div>
            <div class="milestones column">
                <h3>Milestones</h3>
                <?php
                function getSaturdayFromNow($n, $ranToday)
                {
                    $date = new DateTime();
                    if ($ranToday) {
                        $n += 1;
                    }

                    // Find the next Saturday (or today if today is Saturday)
                    if ($date->format('w') != 6) {
                        $date->modify('next Saturday');
                    }

                    // If n is 0, return this Saturday
                    if ($n === 0) {
                        return $date->format('Y-m-d');
                    }

                    // Otherwise, add (n - 1) more weeks
                    $date->modify('+' . ($n - 1) . ' weeks');

                    return $date->format('d/m/Y');
                }

                $ranToday = false;
                if ($latestRunDate->format('Y-m-d') === (new DateTime)->format('Y-m-d')) {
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
                        $colour = $milestoneColours[$milestone] ?? '#4caf50'; // fallback color
                        $percentage = min(100, round(($runNumOverall / $milestone) * 100));
                        echo "<div class='progress-container'>";
                        echo "<div class='progress-label-container'>";
                        echo "<label for='milestone-bar-$milestone'>$milestone runs</label>";
                        if ($percentage < 100) {
                            $needed = $milestone - $runNumOverall;
                            $estimatedDate = getSaturdayFromNow($needed, $ranToday);
                            echo "<p>Estimated: $estimatedDate</p>";
                        } else {
                            $achieved = $milestoneAchievesClassic[$milestone];
                            echo "<p>Achieved: $achieved</p>";
                        }
                        echo "</div>";
                        echo "<div class='progress-wrapper'>";
                        echo "<progress id='milestone-bar-$milestone' value='$runNumOverall' max='$milestone' style='--progress-color: $colour;'></progress>";
                        echo "<span class='percentage'>$percentage%</span>";
                        echo "</div>"; // .progress-wrapper
                        echo "</div>"; // .progress-container
                    }
                    ?>
                </div>
                <div id="new-milestones" hidden>
                    <?php
                    foreach ($milestonesNew as $milestone) {
                        $colour = $milestoneColours[$milestone] ?? '#4caf50'; // fallback color
                        $percentage = min(100, round(($runNumOverall / $milestone) * 100));
                        echo "<div class='progress-container'>";
                        echo "<div class='progress-label-container'>";
                        echo "<label for='milestone-bar-$milestone'>$milestone runs</label>";
                        if ($percentage < 100) {
                            $needed = $milestone - $runNumOverall;
                            $estimatedDate = getSaturdayFromNow($needed, $ranToday);
                            echo "<p>Estimated: $estimatedDate</p>";
                        } else {
                            $achieved = $milestoneAchievesClassic[$milestone];
                            echo "<p>Achieved: $achieved</p>";
                        }
                        echo "</div>";
                        echo "<div class='progress-wrapper'>";
                        echo "<progress id='milestone-bar-$milestone' value='$runNumOverall' max='$milestone' style='--progress-color: $colour;'></progress>";
                        echo "<span class='percentage'>$percentage%</span>";
                        echo "</div>"; // .progress-wrapper
                        echo "</div>"; // .progress-container
                    }
                    ?>
                </div>
                <script>
                    var milestoneSwitch = document.getElementById('milestone-switch');
                    var classicMilestones = document.getElementById('classic-milestones');
                    var newMilestones = document.getElementById('new-milestones');
                    var milestoneLabel = document.getElementById('milestone-switch-label');

                    milestoneSwitch.addEventListener('change', function () {
                        if (this.checked) {
                            console.log("Checkbox is checked..");
                            classicMilestones.hidden = false;
                            newMilestones.hidden = true;
                            milestoneLabel.innerText = 'Classic';
                        } else {
                            console.log("Checkbox is not checked..");
                            classicMilestones.hidden = true;
                            newMilestones.hidden = false;
                            milestoneLabel.innerText = 'New';
                        }
                    });
                </script>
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
            <script>
                function secondsToHMS(seconds) {
                    const h = Math.floor(seconds / 3600);
                    const m = Math.floor((seconds % 3600) / 60);
                    return `${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}`;
                }

                function calculateCumulativeAverage(arr) {
                    const result = [];
                    let sum = 0;

                    for (let i = 0; i < arr.length; i++) {
                        sum += arr[i];
                        result.push(sum / (i + 1));
                    }

                    return result;
                }
                function calculateCumulativeMin(arr) {
                    const result = [];
                    let min = 7200;

                    for (let i = 0; i < arr.length; i++) {
                        if (arr[i] < min) {
                            min = arr[i];
                        }
                        result.push(min);
                    }
                    return result;
                }

                function secondsToMMSS(seconds) {
                    const m = Math.floor(seconds / 60);
                    const s = Math.floor(seconds % 60);
                    return `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
                }
            </script>
            <?php
            $graphedParks = ["All"];
            foreach ($park_data as $park => $parkData2) {
                if (count($parkData2['runs']) > 4) {
                    $graphedParks[] = $park;
                }
            }

            foreach ($graphedParks as $graphingPark):
                $runs2 = [];
                foreach ($events as $run) {
                    if ($run['type'] == 'run' && ($graphingPark == 'All' || $run['park'] == $graphingPark)) {
                        $runs2[] = $run;
                    }
                }

                $plotData = [];
                foreach ($runs2 as $run) {
                    $plotData['x'][] = DateTime::createFromFormat('d/m/Y', $run['date'])->format('Y-m-d');
                    $plotData['y'][] = $run['seconds'];
                    $plotData['type'] = 'scatter';
                    $plotData['mode'] = 'lines+markers';
                    $plotData['name'] = 'Run Time';
                }
                $plotData = [$plotData]; // wrap as array of traces
                $jsonPlotData = json_encode($plotData);

                $backgrounds = [];
                $currentPark = null;
                $startDate = null;
                $prevDate = null;

                // Make sure runs are sorted by date
                // usort($runs2, fn($a, $b) => strtotime($a['date']) <=> strtotime($b['date']));
            
                foreach ($runs2 as $index => $run) {
                    if ($run['park'] !== $currentPark || gap_in_dates($prevDate, $run['date']) > 7) {
                        // Save previous range
                        if ($currentPark !== null && $startDate !== null) {
                            $x0 = DateTime::createFromFormat('d/m/Y', $startDate);
                            $x1 = DateTime::createFromFormat('d/m/Y', $prevDate);

                            $backgrounds[] = [
                                'park' => $currentPark,
                                'x0' => $x0->modify('-3 days -12 hours')->format('Y-m-d'),
                                'x1' => $x1->modify('+3 days +12 hours')->format('Y-m-d')
                            ];
                        }

                        // Start new range
                        $currentPark = $run['park'];
                        $startDate = $run['date'];
                    }

                    $prevDate = $run['date'];
                }

                // Add the last range using the actual last run's date
                $lastDate = $runs2[array_key_last($runs2)]['date'];
                if ($currentPark !== null && $startDate !== null) {
                    $x0 = DateTime::createFromFormat('d/m/Y', $startDate);
                    $x1 = DateTime::createFromFormat('d/m/Y', $lastDate);

                    $backgrounds[] = [
                        'park' => $currentPark,
                        'x0' => $x0->modify('-3 days -12 hours')->format('Y-m-d'),
                        'x1' => $x1->modify('+3 days +12 hours')->format('Y-m-d')
                    ];
                }
                // print_r($backgrounds);
                // print_r(array_column($runs2, 'date'));
            
                foreach ($backgrounds as &$bg) {
                    $bg['color'] = $parkColours[$bg['park']][0] ?? 'rgba(255, 255, 0, 1)';
                }

                $jsonBackgrounds = json_encode($backgrounds);
                ?>

                <div id="graph<?= $graphingPark ?>" style="width: 100%; height: 600px;"></div>
                <script>
                    var plotData = <?php echo $jsonPlotData; ?>;
                    plotData.forEach(trace => {
                        if (trace.name === 'Run Time') {
                            trace.line = trace.line || {};
                            trace.line.color = 'black';
                            trace.line.width = 2;
                        }
                        trace.text = trace.y.map(secondsToMMSS); // Format y-values to MM:SS
                        trace.hovertemplate = 'Date: %{x}<br>Time: %{text}<extra></extra>';
                    });

                    var plotWithAverage = [...plotData];
                    var allY = [];
                    plotData.forEach(trace => {
                        allY = allY.concat(trace.y);
                    });
                    var overallAvg = allY.reduce((a, b) => a + b, 0) / allY.length;

                    plotData.forEach(trace => {
                        var avgY = calculateCumulativeAverage(trace.y);
                        plotWithAverage.push({
                            x: trace.x,
                            y: avgY,
                            type: 'scatter',
                            mode: 'lines',
                            name: `Cumulative Avg.`,
                            line: {
                                dash: 'dot',
                                width: 2,
                                color: 'rgba(100, 100, 100, 0.8)'
                            },
                            showlegend: true,
                            hoverinfo: 'skip'  // disables hover on this trace
                        });
                    });

                    var timeTicks = [
                        720, 780, 840, 900, 960, 1020, 1080, 1140, 1200, 1260, 1320, 1380,
                        1440, 1500, 1560, 1620, 1680, 1740, 1800, 1860, 1920, 1980, 2040, 2100,
                        2160, 2220, 2280, 2340, 2400, 2460, 2520, 2580, 2640, 2700, 2760, 2820,
                        2880, 2940, 3000, 3060, 3120, 3180, 3240, 3300, 3360, 3420, 3480, 3540
                    ];

                    var backgrounds = <?php echo $jsonBackgrounds; ?>;

                    // Generate shape backgrounds
                    var parkShapes = backgrounds.map(bg => ({
                        type: 'rect',
                        xref: 'x',
                        yref: 'paper',
                        x0: bg.x0,
                        x1: bg.x1,
                        y0: 0,
                        y1: 1,
                        fillcolor: bg.color,
                        opacity: 0.3,
                        line: {
                            width: 0,
                        },
                        layer: 'below'
                    }));

                    var layout = {
                        title: '<?= $graphingPark ?>: Time per Run Over Time',
                        xaxis: { title: 'Date', type: 'date' },
                        yaxis: {
                            title: 'Time (mm:ss)',
                            tickmode: 'array',
                            tickvals: timeTicks,
                            ticktext: timeTicks.map(secondsToMMSS)
                        },
                        shapes: [
                            // Background park areas
                            ...parkShapes,
                            // Red average line
                            {
                                type: 'line',
                                xref: 'paper',
                                x0: 0,
                                x1: 1,
                                y0: overallAvg,
                                y1: overallAvg,
                                line: {
                                    color: 'red',
                                    width: 2,
                                    dash: 'dot'
                                }
                            }
                        ],
                        annotations: [
                            {
                                xref: 'paper',
                                x: 1,
                                y: overallAvg,
                                xanchor: 'left',
                                yanchor: 'middle',
                                text: `Overall Avg: ${secondsToMMSS(overallAvg)}`,
                                showarrow: false,
                                font: {
                                    color: 'red'
                                }
                            }
                        ]
                    };
                    Plotly.newPlot('graph<?= $graphingPark ?>', plotWithAverage, layout);
                </script>
            <?php endforeach; ?>
        </div>
    </main>
    <footer>
        <div id="footer-left"></div>
        <div id="footer-mid"></div>
        <div id="footer-right">
            <?php
            $remote = trim((string) shell_exec(
                'git -C ' . escapeshellarg(__DIR__) . ' remote get-url origin'
            ));

            // Handles git@github.com:user/repo.git, ssh://git@github.com/user/repo.git
            // and https://github.com/user/repo.git
            if (preg_match('#github\.com[:/](.+?)(?:\.git)?/?$#', $remote, $m)) {
                $url = 'https://github.com/' . $m[1];
                echo '<a class="image-link" href="' . htmlspecialchars($url) . '">'
                    . '<img src="assets/github-logo.svg" alt="View on GitHub" width="32" height="32">'
                    . 'View on Github</a>';
            }
            ?>
        </div>
    </footer>
</body>
<script>
    function toOrdinal(n) {
        const s = ["th", "st", "nd", "rd"];
        const v = n % 100;
        return n + (s[(v - 20) % 10] || s[v] || s[0]);
    }

    document.querySelectorAll("tr.date-highlighter[date]").forEach(row => {
        row.addEventListener("mouseenter", () => {
            const date = row.getAttribute("date");

            // Clear all highlights first
            document.querySelectorAll("table#main-table tr[date]").forEach(r => {
                r.classList.remove("highlight");
            });

            // Highlight only matching rows
            document.querySelectorAll(`table#main-table tr[date="${date}"]`).forEach(r => {
                r.classList.add("highlight");
            });
        });

        row.addEventListener("mouseleave", () => {
            const date = row.getAttribute("date");
            document.querySelectorAll(`table#main-table tr[date="${date}"]`).forEach(r => {
                r.classList.remove("highlight");
            });
        });
    });

    const rangeTableMaxRunCountOverall = <?= $rangeTableMaxRunCountOverall ?>;
    const rangeTableMaxRunCountParks = <?= $rangeTableMaxRunCountParks ?>;

    document.querySelectorAll('.range-cell.overall-col').forEach(element => {
        var colPart = 255 - (element.textContent / rangeTableMaxRunCountOverall) * 255;
        element.style.backgroundColor = `rgb(${colPart}, 255, ${colPart})`;
    });
    document.querySelectorAll('.range-cell.park-col').forEach(element => {
        var colPart = 255 - (element.textContent / rangeTableMaxRunCountParks) * 255;
        element.style.backgroundColor = `rgb(${colPart}, 255, ${colPart})`;
    });

    function showRunWindow(runData) {
        document.getElementById('runWindow').classList.add('active');
        document.getElementById('run-title').textContent = runData['park'] + " " + runData['date'];
        document.getElementById('run-time').textContent = runData['time'];
        document.getElementById('run-position').textContent = `${runData['position']} out of ${runData['pos_out_of']} (${(runData['pos_decimal'] * 100).toFixed(1)}%)`
        document.getElementById('run-park').textContent = runData['park'];
        document.getElementById('run-parkly-num').textContent = `${toOrdinal(runData['run_num_park'])} run in this park.`;
        document.getElementById('run-parkly-time-rank').textContent = `${toOrdinal(runData['time_rank_parkly'])} fastest run in this park.`;
        document.getElementById('run-parkly-pos-rank').textContent = `${toOrdinal(runData['pos_rank_parkly'])} best position in this park.`;
        document.getElementById('run-overall-num').textContent = `${toOrdinal(runData['run_num_overall'])} run.`;
        document.getElementById('run-overall-time-rank').textContent = `${toOrdinal(runData['time_rank_overall'])} fastest run.`;
        document.getElementById('run-overall-pos-rank').textContent = `${toOrdinal(runData['pos_rank_overall'])} best position.`;
        document.getElementById('run-overall-pb-diff').textContent = `${runData['overall_diff_pb']} off overall PB`;
        document.getElementById('run-parkly-pb-diff').textContent = `${runData['park_diff_pb']} off PB for this park.`;
    }

    // close when clicking outside the content
    document.getElementById('runWindow').addEventListener('click', (e) => {
        if (e.target.id === 'runWindow') {
            document.getElementById('runWindow').classList.remove('active');
        }
    });

    var selectedPark = "";
    function filterRunsByPark() {
        if (selectedPark == "") {
            document.querySelectorAll('table#main-table tbody tr').forEach(row => {
                row.style.display = "";
            })
        } else {
            document.querySelectorAll('table#main-table tbody tr').forEach(row => {
                rowPark = row.getAttribute("park");
                if (rowPark == selectedPark) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            })
        }
    }

    document.querySelectorAll('.park-selector').forEach(element => {
        element.addEventListener("click", () => {
            const park = element.getAttribute("park");
            if (selectedPark == park) {
                selectedPark = "";
            } else {
                selectedPark = park;
            }
            filterRunsByPark();
        })
    });
    document.addEventListener("click", (event) => {
        if (!event.target.closest(".park-selector")
            && !event.target.closest("#main-table")
            && !event.target.closest("#runWindow")) {
            selectedPark = "";
            filterRunsByPark();
        }
    })
</script>

</html>