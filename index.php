<?php
declare(strict_types=1);
require_once "setup.php";
require_once "queries.php";
require_once "src/constants.php";
require_once "src/viewHelpers.php";
require_once "src/calculationHelpers.php";
require_once "src/dateCalculations.php";
require_once "src/formatters.php";

$alphabeteer = [];
$parkrunAlphabet = "abcdefghijklmnopqrstuvwyz";
foreach (str_split($parkrunAlphabet) as $char) {
    $alphabeteer[$char] = [];
}

[$parkCSS, $parkColours, $alphabeteer] = fetch_park_colours($conn, $alphabeteer);

$fetchedEvents = fetch_events($conn);

// initialise tracking
$events = [];
$parkData = [];
$overall = [
    "time" => ["best" => null, "worst" => null, "bestPk" => null, "worstPk" => null],
    "position" => ["best" => null, "worst" => null, "bestPk" => null, "worstPk" => null],
];
$streak = [];
$longestStreak = [];
$classicMilestones = [25, 50, 100, 250, 500, 1000];
$newMilestones = [25, 50, 100, 200, 250, 300, 400, 500, 600, 700, 800, 900, 1000];
$classicMilestonesAchieved = [];
$newMilestonesAchieved = [];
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

        if (in_array($runNumberOverall, $classicMilestones)) {
            $classicMilestonesAchieved[$runNumberOverall] = $date;
        }
        if (in_array($runNumberOverall, $newMilestones)) {
            $newMilestonesAchieved[$runNumberOverall] = $date;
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
            <?php include("templates/bigTables.php"); ?>
            <?php include("templates/miniTables.php"); ?>
        </div>
        <hr id="stats">
        <h2>Assorted Stats</h2>
        <?php include("templates/stats.php"); ?>
        <hr id="achievements">
        <h2>My Achievements</h2>
        <?php include("templates/achievements.php"); ?>
        <?php include("templates/runWindow.php"); ?>
        <hr id="graphs">
        <h2>Graphs</h2>
        <?php include("templates/graphs.php"); ?>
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