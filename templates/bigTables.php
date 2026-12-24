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
                $payload = [];
                $time = $row["time"];
                $seconds = $row["seconds"];
                $position = $row["position"];
                $positionOutOf = $row["pos_out_of"];
                $course = $row["course"];
                $decimalPosition = $row["pos_decimal"];
                $ispb = $row["is_overall_running_pb"];
                $ispw = $row["is_overall_running_pw"];
                $runNum = $row["run_num_overall"];

                $payload = [
                    "park" => $park,
                    "time" => $time,
                    "date" => $date,
                    "position" => $position,
                    "pos_out_of" => $positionOutOf,
                    "pos_decimal" => $decimalPosition,
                    "run_num_park" => $row["run_num_park"],
                    "run_num_overall" => $runNum,
                    "time_rank_parkly" => $row["time_rank_parkly"],
                    "pos_rank_parkly" => $row["pos_rank_parkly"],
                    "time_rank_overall" => $row["time_rank_overall"],
                    "pos_rank_overall" => $row["pos_rank_overall"],
                    "park_diff_pb" => get_time_difference($seconds, $parkData[$park]["time"]["best"]),
                    "overall_diff_pb" => get_time_difference($seconds, $overall["time"]["best"]),
                ];
                $onClick = json_encode($payload);

                echo "<tr data-date='$date' onclick='showRunWindow($onClick)' data-park='$park' class='$streakLost'>";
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
                echo "<tr data-date='$date' data-park='$park' class='$streakLost'>";
                echo "<td>$special</td>";
                echo "<td>$date</td>";
                echo "<td class='$park $streakLost'>$park</td>";
                echo "<td colspan=6><b>Volunteered As: </b>$role</td></tr>";
            }
        }
        ?>
    </table>
</div>