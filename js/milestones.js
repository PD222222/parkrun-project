var milestoneSwitch = document.getElementById("milestone-switch");
var classicMilestones = document.getElementById("classic-milestones");
var newMilestones = document.getElementById("new-milestones");
var milestoneLabel = document.getElementById("milestone-switch-label");

milestoneSwitch.addEventListener("change", function () {
    if (this.checked) {
        console.log("Checkbox is checked..");
        classicMilestones.hidden = false;
        newMilestones.hidden = true;
        milestoneLabel.innerText = "Classic";
    } else {
        console.log("Checkbox is not checked..");
        classicMilestones.hidden = true;
        newMilestones.hidden = false;
        milestoneLabel.innerText = "New";
    }
});