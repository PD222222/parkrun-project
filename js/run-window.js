function showRunWindow(runData) {
    document.getElementById('runWindow').classList.add('active');
    document.getElementById('run-title').textContent = runData['park'] + " " + runData['formatted_date'];
    document.getElementById('run-time').textContent = runData['time'];
    document.getElementById('run-position').textContent = `${runData['position']} out of ${runData['pos_out_of']} (${(runData['pos_decimal'] * 100).toFixed(1)}%)`
    document.getElementById('run-park').textContent = runData['park'];
    document.getElementById('run-parkly-num').textContent = `${toOrdinal(runData['run_num_park'])} run in this park.`;
    document.getElementById('run-parkly-time-rank').textContent = `${toOrdinal(runData['time_rank_parkly'])} fastest run in this park.`;
    document.getElementById('run-parkly-pos-rank').textContent = `${toOrdinal(runData['pos_rank_parkly'])} best position in this park.`;
    document.getElementById('run-overall-num').textContent = `${toOrdinal(runData['run_num_overall'])} run.`;
    document.getElementById('run-overall-time-rank').textContent = `${toOrdinal(runData['time_rank_overall'])} fastest run.`;
    document.getElementById('run-overall-pos-rank').textContent = `${toOrdinal(runData['pos_rank_overall'])} best position.`;
    document.getElementById('run-overall-pb-diff').textContent = `${runData['overall_diff_pb']} off overall PB`;
    document.getElementById('run-parkly-pb-diff').textContent = `${runData['park_diff_pb']} off PB for this park.`;
}

// close when clicking outside the content
document.getElementById('runWindow').addEventListener('click', (e) => {
    if (e.target.id === 'runWindow') {
        document.getElementById('runWindow').classList.remove('active');
    }
});
