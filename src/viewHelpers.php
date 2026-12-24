<?php
function highlight_class(string $pk, string $metric, array $overall, array $parkData, string $park): string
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

function render_milestone(array $milestoneList, array $milestonesAchieved): void
{
    global $runNumberOverall;
    global $ranToday;
    global $milestoneColours;
    foreach ($milestoneList as $milestone) {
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
            $achieved = $milestonesAchieved[$milestone];
            echo "<p>Achieved: " . date_to_string($achieved) . "</p>";
        }
        echo "</div>";
        echo "<div class='progress-wrapper'>";
        echo "<progress id='milestone-bar-$milestone' value='$runNumberOverall' max='$milestone' style='--progress-color: $colour;'></progress>";
        echo "<span class='percentage'>$percentage%</span>";
        echo "</div>"; // .progress-wrapper
        echo "</div>"; // .progress-container
    }
}