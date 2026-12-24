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
            UniqueDaysOfAYear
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
            render_milestone($classicMilestones, $classicMilestonesAchieved, $runNumberOverall, $ranToday, $milestoneColours);
            ?>
        </div>
        <div id="new-milestones" hidden>
            <?php
            render_milestone($newMilestones, $newMilestonesAchieved, $runNumberOverall, $ranToday, $milestoneColours);
            ?>
        </div>
    </div>
</div>