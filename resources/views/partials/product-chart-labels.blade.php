{{-- Wrap category labels to keep long product names inside the canvas. --}}
ticks: {
    autoSkip: false,
    align: 'center',
    crossAlign: 'near',
    padding: 10,
    font: { size: 12, lineHeight: 1.2 },
    callback: function(value) {
        const label = String(this.getLabelForValue(value));
        const maxWidth = Math.max(60, Math.min(180, this.chart.width * 0.42));
        const context = this.chart.ctx;
        const lines = [];
        let line = '';

        context.save();
        context.font = '12px ' + Chart.defaults.font.family;
        for (const word of label.split(/\s+/)) {
            const candidate = line ? line + ' ' + word : word;
            if (context.measureText(candidate).width <= maxWidth) {
                line = candidate;
                continue;
            }
            if (line) lines.push(line);
            line = '';
            // Also fit names containing a single unusually long word.
            for (const character of word) {
                if (line && context.measureText(line + character).width > maxWidth) {
                    lines.push(line);
                    line = '';
                }
                line += character;
            }
        }
        if (line) lines.push(line);
        // Keep rows compact; the bar tooltip retains the complete product name.
        if (lines.length > 2) {
            let lastLine = lines[1];
            while (lastLine && context.measureText(lastLine + '…').width > maxWidth) {
                lastLine = lastLine.slice(0, -1);
            }
            lines.splice(1, lines.length - 1, lastLine.trimEnd() + '…');
        }
        context.restore();
        return lines;
    }
},
