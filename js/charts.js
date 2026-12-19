function initRunCharts() {
    document.querySelectorAll('.run-chart').forEach((element) => {
        const { plotData, backgrounds } = JSON.parse(element.dataset.chart);
        renderRunTimeChart(element, element.dataset.title, plotData, backgrounds);
    });
}

function renderRunTimeChart(element, title, plotData, backgrounds) {
    console.log(plotData);
    plotData.forEach(trace => {
        if (trace.name === 'Run Time') {
            trace.line = trace.line || {};
            trace.line.color = 'black';
            trace.line.width = 2;
        }
        trace.text = trace.y.map(secondsToMMSS); // Format y-values to MM:SS
        trace.hovertemplate = 'Date: %{x}<br>Time: %{text}<extra></extra>';
    });

    var plotWithAverage = [...plotData];
    var allY = [];
    plotData.forEach(trace => {
        allY = allY.concat(trace.y);
    });
    var overallAvg = allY.reduce((a, b) => a + b, 0) / allY.length;

    plotData.forEach(trace => {
        var avgY = calculateCumulativeAverage(trace.y);
        plotWithAverage.push({
            x: trace.x,
            y: avgY,
            type: 'scatter',
            mode: 'lines',
            name: 'Cumulative Avg.',
            line: {
                dash: 'dot',
                width: 2,
                color: 'rgba(100, 100, 100, 0.8)'
            },
            showlegend: true,
            hoverinfo: 'skip'  // disables hover on this trace
        });
    });

    var timeTicks = [
        720, 780, 840, 900, 960, 1020, 1080, 1140, 1200, 1260, 1320, 1380,
        1440, 1500, 1560, 1620, 1680, 1740, 1800, 1860, 1920, 1980, 2040, 2100,
        2160, 2220, 2280, 2340, 2400, 2460, 2520, 2580, 2640, 2700, 2760, 2820,
        2880, 2940, 3000, 3060, 3120, 3180, 3240, 3300, 3360, 3420, 3480, 3540
    ];

    // Generate shape backgrounds
    var parkShapes = backgrounds.map(bg => ({
        type: 'rect',
        xref: 'x',
        yref: 'paper',
        x0: bg.x0,
        x1: bg.x1,
        y0: 0,
        y1: 1,
        fillcolor: bg.color,
        opacity: 0.3,
        line: {
            width: 0,
        },
        layer: 'below'
    }));

    var layout = {
        title: title + ': Time per Run Over Time',
        xaxis: { title: 'Date', type: 'date' },
        yaxis: {
            title: 'Time (mm:ss)',
            tickmode: 'array',
            tickvals: timeTicks,
            ticktext: timeTicks.map(secondsToMMSS)
        },
        shapes: [
            // Background park areas
            ...parkShapes,
            // Red average line
            {
                type: 'line',
                xref: 'paper',
                x0: 0,
                x1: 1,
                y0: overallAvg,
                y1: overallAvg,
                line: {
                    color: 'red',
                    width: 2,
                    dash: 'dot'
                }
            }
        ],
        annotations: [
            {
                xref: 'paper',
                x: 1,
                y: overallAvg,
                xanchor: 'left',
                yanchor: 'middle',
                text: `Overall Avg: ${secondsToMMSS(overallAvg)}`,
                showarrow: false,
                font: {
                    color: 'red'
                }
            }
        ]
    };
    Plotly.newPlot(element, plotWithAverage, layout);
}

initRunCharts();
