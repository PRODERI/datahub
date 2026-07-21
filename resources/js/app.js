import Chart from 'chart.js/auto';

document.addEventListener('alpine:init', () => {
    Alpine.data('chartWidget', (type, labels, datasets, options = {}) => ({
        chart: null,

        init() {
            this.chart = new Chart(this.$refs.canvas, {
                type,
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    ...options,
                },
            });
        },

        destroy() {
            this.chart?.destroy();
        },
    }));
});
