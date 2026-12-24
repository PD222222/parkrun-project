<?php
function fetch_park_colours(mysqli $conn, array $alphabeteer): array
{
    $sql = "SELECT name, full_name, colour, colour2 FROM parks";
    $result = $conn->query($sql);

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
        $parkColours[$name] = [
            $colour1,
            $colour2
        ];
        $fullName = $row["full_name"];
        $firstChar = substr($fullName, 0, 1);
        $alphabeteer[$firstChar][] = $fullName;
    }

    $parkCSS .= "</style>";
    return [$parkCSS, $parkColours, $alphabeteer];
}

function fetch_events(mysqli $conn): array
{
    $subjectId = 10632350;
    $sql = $conn->prepare("SELECT pk, date, time, park, position, pos_out_of, course FROM runs WHERE runner=? ORDER BY date");
    $sql->bind_param("s", $subjectId);
    $sql->execute();
    $result = $sql->get_result();

    $fetchedEvents = [];
    while ($row = $result->fetch_assoc()) {
        $fetchedEvents[] = $row;
    }

    $sql = $conn->prepare("SELECT pk, date, role, park FROM volunteers WHERE runner=? ORDER BY date");
    $sql->bind_param("s", $subjectId);
    $sql->execute();
    $result = $sql->get_result();
    while ($row = $result->fetch_assoc()) {
        $fetchedEvents[] = $row;
    }

    return $fetchedEvents;
}