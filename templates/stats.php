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
                    echo "<td>" . format_seconds_as_mmss((int) round($averageTimeOverall)) . "</td>";
                    echo "<td>" . number_format(average_of_column(all_runs($events), "pos_out_of"), 2) . "</td>"; ?>
                </tr>
                <?php
                foreach ($parkData as $park => $row) {
                    $parkRuns = $row["runs"];
                    echo "<tr>";
                    echo "<td class='$park'>$park</td>";
                    echo "<td>" . date_to_string(reset($parkRuns)["date"]) . "</td>";
                    echo "<td>" . date_to_string(end($parkRuns)["date"]) . "</td>";
                    echo "<td>" . count($parkRuns) . "</td>";
                    echo "<td>" . format_seconds_as_mmss((int) round(average_of_column($parkRuns, "seconds"))) . "</td>";
                    echo "<td>" . number_format(average_of_column($parkRuns, "pos_out_of"), 2) . "</td>";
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