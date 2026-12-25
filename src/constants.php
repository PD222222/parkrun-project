<?php
const Extremes = [
    "Best Time" => ["time", "best"],
    "Best Position" => ["position", "best"],
    "Worst Time" => ["time", "worst"],
    "Worst Position" => ["position", "worst"],
];
const MinimumRunsForGraph = 5;
const DaysInAWeek = 7;
const UniqueDaysOfAYear = 366;

const MilestoneColours = [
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
const ClassicMilestones = [25, 50, 100, 250, 500, 1000];
const NewMilestones = [25, 50, 100, 200, 250, 300, 400, 500, 600, 700, 800, 900, 1000];
const ParkrunAlphabet = "abcdefghijklmnopqrstuvwyz";