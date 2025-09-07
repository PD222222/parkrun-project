<?php
include "setup.php";

$sql = "SELECT pk, date, time, park, position, pos_out_of FROM runs ORDER BY date";
$result = $conn->query($sql);

function check_bw($b, $w, $bpk, $wpk, $t, $pk)
{
    $isb = false;
    $isw = false;
    if ($b === null) {
        $b = $t;
        $isb = true;
        $bpk = $pk;
    } else if ($b > $t) {
        $b = $t;
        $isb = true;
        $bpk = $pk;
    }
    if ($w === null) {
        $w = $t;
        $isw = true;
        $wpk = $pk;
    } else if ($w < $t) {
        $w = $t;
        $isw = true;
        $wpk = $pk;
    }
    return [$b, $w, $isb, $isw, $bpk, $wpk];
}

function time_to_secs($time)
{
    list($h, $m, $s) = explode(':', $time);
    $seconds = ($h * 3600) + ($m * 60) + $s;
    return $seconds;
}
function secs_to_time($seconds)
{
    $h = floor($seconds / 3600);
    $m = floor(($seconds % 3600) / 60);
    $s = $seconds % 60;
    return sprintf("%02d:%02d:%02d", $h, $m, $s);
}

$runs = [];
$park_data = [];
$overall_running_pb = null;
$overall_running_pw = null;

$overall_final_pb = null;
$overall_final_pw = null;
$overall_final_bpk = null;
$overall_final_wpk = null;

$overall_final_bpos = null;
$overall_final_wpos = null;
$overall_final_bpospk = null;
$overall_final_wpospk = null;
while ($row = $result->fetch_assoc()) {
    $pk = $row['pk'];
    $park = $row['park'];
    $date = date("d/m/Y", strtotime($row['date']));
    $time = $row['time'];
    $pos = $row['position'];
    $out_of = $row['pos_out_of'];
    $pos2decimal = $pos / $out_of;
    $pos2 = round($pos2decimal * 100) . '%';

    $seconds = time_to_secs($time);

    if (!isset($park_data[$park])) {
        $park_data[$park] = [
            'final_pb' => null,
            'final_pw' => null,
            'final_bpk' => null,
            'final_wpk' => null,
            'final_bpos' => null,
            'final_wpos' => null,
            'final_bpospk' => null,
            'final_wpospk' => null,
            'runs' => [],
        ];
    }

    $overall_running_bw = check_bw($overall_running_pb, $overall_running_pw, null, null, $time, null);
    $overall_running_pb = $overall_running_bw[0];
    $overall_running_pw = $overall_running_bw[1];

    $overall_final_bw = check_bw(
        $overall_final_pb,
        $overall_final_pw,
        $overall_final_bpk,
        $overall_final_wpk,
        $time,
        $pk
    );
    $overall_final_pb = $overall_final_bw[0];
    $overall_final_pw = $overall_final_bw[1];
    $overall_final_bpk = $overall_final_bw[4];
    $overall_final_wpk = $overall_final_bw[5];

    $overall_final_bwpos = check_bw(
        $overall_final_bpos,
        $overall_final_wpos,
        $overall_final_bpospk,
        $overall_final_wpospk,
        $pos2decimal,
        $pk
    );
    $overall_final_bpos = $overall_final_bwpos[0];
    $overall_final_wpos = $overall_final_bwpos[1];
    $overall_final_bpospk = $overall_final_bwpos[4];
    $overall_final_wpospk = $overall_final_bwpos[5];


    $park_final_bw = check_bw(
        $park_data[$park]['final_pb'],
        $park_data[$park]['final_pw'],
        $park_data[$park]['final_bpk'],
        $park_data[$park]['final_wpk'],
        $time,
        $pk
    );
    $park_final_bwpos = check_bw(
        $park_data[$park]['final_bpos'],
        $park_data[$park]['final_wpos'],
        $park_data[$park]['final_bpospk'],
        $park_data[$park]['final_wpospk'],
        $pos2decimal,
        $pk
    );
    $park_data[$park] = array_merge($park_data[$park], [
        'final_pb' => $park_final_bw[0],
        'final_pw' => $park_final_bw[1],
        'final_bpk' => $park_final_bw[4],
        'final_wpk' => $park_final_bw[5],
        'final_bpos' => $park_final_bwpos[0],
        'final_wpos' => $park_final_bwpos[1],
        'final_bpospk' => $park_final_bwpos[4],
        'final_wpospk' => $park_final_bwpos[5],
    ]);
    $as_assoc = [
        'park' => $park,
        'date' => $date,
        'time' => $time,
        'position' => $pos,
        'pos_out_of' => $out_of,
        'pos2' => $pos2,
        'is_overall_running_pb' => $overall_running_bw[2],
        'is_overall_running_pw' => $overall_running_bw[3],
        'seconds' => $seconds
    ];

    $runs[$pk] = $as_assoc;
    // echo "<script>console.log('adding to {$park_data[$park]['runs']}');</script>";
    $park_data[$park]['runs'][$pk] = $as_assoc;


}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parkruns</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="divisor">
        <div class="big-table">
            <table class="styled-table">
                <thead>
                    <tr>
                        <th rowspan="2">PK</th>
                        <th rowspan="2">Date</th>
                        <th rowspan="2">Park</th>
                        <th rowspan="2">Time</th>
                        <th colspan="3">Position</th>
                        <th rowspan="2">PB</th>
                        <th rowspan="2">PW</th>
                        <th rowspan="2">Off PB</th>
                    </tr>
                    <tr>
                        <th>Pos</th>
                        <th>Out Of</th>
                        <th>%</th>
                    </tr>
                </thead>
                <?php


                foreach ($runs as $pk => $row) {
                    echo "<tr>";
                    $park = $row['park'];
                    $date = $row['date'];
                    $time = $row['time'];
                    $pos = $row['position'];
                    $out_of = $row['pos_out_of'];
                    $pos2 = $row['pos2'];
                    $ispb = $row['is_overall_running_pb'];
                    $ispw = $row['is_overall_running_pw'];

                    echo "<td>$pk</td>";
                    echo "<td>$date</td>";
                    echo "<td class='$park'>$park</td>";
                    switch ($pk) {
                        case ($overall_final_bpk):
                            $time_class = "big-green";
                            break;
                        case ($overall_final_wpk):
                            $time_class = "big-red";
                            break;
                        case ($park_data[$park]['final_bpk']):
                            $time_class = "green";
                            break;
                        case ($park_data[$park]['final_wpk']):
                            $time_class = "red";
                            break;
                        default:
                            $time_class = "";
                    }
                    switch ($pk) {
                        case ($overall_final_bpospk):
                            $pos_class = "big-green";
                            break;
                        case ($overall_final_wpospk):
                            $pos_class = "big-red";
                            break;
                        case ($park_data[$park]['final_bpospk']):
                            $pos_class = "green";
                            break;
                        case ($park_data[$park]['final_wpospk']):
                            $pos_class = "red";
                            break;
                        default:
                            $pos_class = "";
                    }

                    list($hours, $minutes, $seconds) = explode(':', $time);
                    $totalMinutes = ($hours * 60) + $minutes;


                    echo "<td class='$time_class'>" . sprintf("%02d:%02d", $totalMinutes, $seconds) . "</td>";
                    echo "<td>$pos</td>";
                    echo "<td>$out_of</td>";
                    echo "<td class='$pos_class'>$pos2</td>";
                    echo "<td class='" . ($ispb ? 'green' : 'red') . " mid-cell'>" . ($ispb ? '✔' : '✖') . "</td>";
                    echo "<td class='" . ($ispw ? 'green' : 'red') . " mid-cell'>" . ($ispw ? '✔' : '✖') . "</td>";
                    $diff = strtotime($time) - strtotime($overall_final_pb);
                    $diffFormatted = gmdate("i:s", $diff);
                    echo "<td>{$diffFormatted}</td>";

                    echo "</tr>";
                }
                ?>
            </table>
        </div>
        <div class="individual-parks">
            <?php
            foreach ($park_data as $park => $row) {
                // print_r($row['runs']);
                // echo $row['final_bpk'];
                ?>

                <table class="styled-table">
                    <thead>
                        <tr>
                            <?php echo "<td class='$park'>$park</td>"; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row">Best Time</th>
                            <td><?= $row['final_pb'] ?></td>
                            <td><?= $row['runs'][$row['final_bpk']]['date'] ?></td>
                        </tr>
                        <tr>
                            <th scope="row">Best Position</th>
                            <td><?= round($row['final_bpos'] * 100) . '%'; ?></td>
                            <td><?= $row['runs'][$row['final_bpospk']]['date'] ?></td>
                        </tr>
                        <tr>
                            <th scope="row">Worst Time</th>
                            <td><?= $row['final_pw'] ?></td>
                            <td><?= $row['runs'][$row['final_wpk']]['date'] ?></td>
                        </tr>
                        <tr>
                            <th scope="row">Worst Position</th>
                            <td><?= round($row['final_wpos'] * 100) . '%'; ?></td>
                            <td><?= $row['runs'][$row['final_wpospk']]['date'] ?></td>
                        </tr>
                    </tbody>

                </table>
                <?php
            }
            ?>
        </div>
        <div class="park-stats">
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
                    <?php
                    function avg_of_col($array, $col)
                    {
                        $columns = array_column($array, $col);
                        $avg = array_sum($columns) / count($array);
                        return $avg;
                    }

                    foreach ($park_data as $park => $row) {
                        $runs = $row['runs'];
                        echo "<tr>";
                        echo "<td class='$park'>$park</td>";
                        echo "<td>" . reset($runs)['date'] . "</td>";
                        echo "<td>" . end($runs)['date'] . "</td>";
                        echo "<td>" . sizeof($runs) . "</td>";


                        echo "<td>" . secs_to_time(avg_of_col($runs, 'seconds')) . "</td>";

                        echo "<td>" . number_format(avg_of_col($runs, 'pos_out_of'), 2) . "</td>";

                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
            <br>
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Range</th>
                        <th>Overall</th>
                        <?php foreach ($park_data as $park => $row) {
                            echo "<th class='$park'>$park</th>";
                        } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($park_data as $park => $row) {
                        echo "<th class='$park'>$park</th>";
                    } ?>
                </tbody>

            </table>

        </div>
    </div>

</body>

</html>