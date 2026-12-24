<div>
    <?php
    $graphedParks = ["All"];
    foreach ($parkData as $park => $thisParkData) {
        if (count($thisParkData["runs"]) >= MinimumRunsForGraph) {
            $graphedParks[] = $park;
        }
    }

    foreach ($graphedParks as $graphingPark):
        $graphingRuns = [];
        foreach ($events as $run) {
            if ($run["type"] == "run" && ($graphingPark == "All" || $run["park"] == $graphingPark)) {
                $graphingRuns[] = $run;
            }
        }

        $plotData = [];
        foreach ($graphingRuns as $run) {
            $plotData["x"][] = $run["date"]->format("Y-m-d");
            $plotData["y"][] = $run["seconds"];
            $plotData["type"] = "scatter";
            $plotData["mode"] = "lines+markers";
            $plotData["name"] = "Run Time";
        }
        $plotData = [$plotData]; // wrap as array of traces
    
        $backgrounds = [];
        $currentPark = null;
        $startDate = null;
        $previousDate = null;

        // Make sure runs are sorted by date
        // usort($runs2, fn($a, $b) => strtotime($a["date"]) <=> strtotime($b["date"]));
    
        foreach ($graphingRuns as $index => $run) {
            if ($run["park"] !== $currentPark || gap_in_dates($previousDate, $run["date"]) > DaysInAWeek) {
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
        $lastDate = $graphingRuns[array_key_last($graphingRuns)]["date"];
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
        <div id="graph<?= $graphingPark ?>" class="run-chart" data-title="<?= $graphingPark ?>" data-chart="<?= htmlspecialchars(json_encode([
                'plotData' => $plotData,
                'backgrounds' => $backgrounds,
            ], JSON_THROW_ON_ERROR)) ?>">
        </div>
    <?php endforeach; ?>
</div>