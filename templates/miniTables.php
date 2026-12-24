<div class="mini-tables column">
    <div class="overall-table">
        <table class="styled-table">
            <thead>
                <tr>
                    <td class="Overall">Overall</td>
                </tr>
            </thead>
            <tbody>
                <?php
                foreach (Extremes as $label => [$metric, $which]) {
                    $date = date_to_string($events[$overall[$metric][$which . "Pk"]]["date"]);
                    ?>
                    <tr data-date="<?= $date ?>" class="date-highlighter">
                        <th scope="row"><?= $label ?></th>
                        <td>
                            <?php
                            if ($metric == "time") {
                                echo format_seconds_as_mmss($overall[$metric][$which]);
                            } else {
                                echo position_to_percentile($overall[$metric][$which]);
                            } ?>
                        </td>
                        <td>
                            <?= $date ?>
                        </td>
                        <?php
                        $park = $events[$overall[$metric][$which . "Pk"]]["park"];
                        echo "<td class='$park'>$park</td>";
                        ?>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>
    <br>
    <div id="individual-parks">
        <?php
        foreach ($parkData as $park => $row) {
            ?>
            <table class="styled-table">
                <thead>
                    <tr>
                        <?php echo "<td class='$park park-selector' data-park='$park'>$park</td>"; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach (Extremes as $label => [$metric, $which]) {
                        $date = date_to_string($row["runs"][$row[$metric][$which . "Pk"]]["date"]);
                        ?>
                        <tr data-date="<?= $date ?>" class="date-highlighter">
                            <th scope="row"><?= $label ?></th>
                            <td>
                                <?php
                                if ($metric == "time") {
                                    echo format_seconds_as_mmss($row[$metric][$which]);
                                } else {
                                    echo position_to_percentile($row[$metric][$which]);
                                } ?>
                            </td>
                            <td>
                                <?= $date ?>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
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