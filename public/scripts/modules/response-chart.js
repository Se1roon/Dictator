// Response-time chart: show the nearest point's time and value under the pointer.

export function initResponseCharts() {
    document.querySelectorAll('[data-chart]').forEach((chart) => {
        const plot = chart.querySelector('[data-chart-plot]');
        const cursor = chart.querySelector('[data-chart-cursor]');
        const dot = chart.querySelector('[data-chart-dot]');
        const tooltip = chart.querySelector('[data-chart-tooltip]');
        const points = JSON.parse(chart.querySelector('[data-chart-points]').textContent);

        if (!plot || points.length === 0)
            return;

        const show = (event) => {
            const box = plot.getBoundingClientRect();
            const pointer = ((event.clientX - box.left) / box.width) * 100;

            let nearest = points[0];
            points.forEach((point) => {
                if (Math.abs(point.left - pointer) < Math.abs(nearest.left - pointer))
                    nearest = point;
            });

            cursor.style.left = `${nearest.left}%`;
            dot.style.left = `${nearest.left}%`;
            dot.style.top = `${nearest.top}%`;
            tooltip.querySelector('[data-chart-tooltip-time]').textContent = nearest.label;
            tooltip.querySelector('[data-chart-tooltip-value]').textContent = `${nearest.value} ms`;

            // Keep the tooltip inside the chart: right of the point, or left of it near the right edge
            const onRight = nearest.left < 70;
            tooltip.style.left = onRight ? `calc(${nearest.left}% + 12px)` : '';
            tooltip.style.right = onRight ? '' : `calc(${100 - nearest.left}% + 12px)`;

            cursor.hidden = false;
            dot.hidden = false;
            tooltip.hidden = false;
        };

        const hide = () => {
            cursor.hidden = true;
            dot.hidden = true;
            tooltip.hidden = true;
        };

        plot.addEventListener('pointermove', show);
        plot.addEventListener('pointerdown', show); // touch: tap to see a value
        plot.addEventListener('pointerleave', hide);
    });
}
