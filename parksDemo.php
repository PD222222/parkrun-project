<?php
include "setup.php";

$sql = "SELECT name, full_name, colour, colour2 FROM parks";
$result = $conn->query($sql);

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

}
echo "</style>";
?>

<head>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <table class="styled-table">
        <thead></thead>
        <tbody>
            <?php
            foreach ($parkColours as $park => $colours) {
                echo "<tr><td class='$park'>$park</td></tr>";
            }
            ?>
        </tbody>
    </table>
</body>
<p>test</p>