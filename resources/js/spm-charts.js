import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
);

const whiteBackgroundPlugin = {
    id: 'spmWhiteBackground',
    beforeDraw(chart) {
        const { ctx, width, height } = chart;
        ctx.save();
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);
        ctx.restore();
    },
};

const verticalTargetLinePlugin = {
    id: 'spmVerticalTargetLine',
    afterDatasetsDraw(chart, _args, pluginOptions) {
        const targetValue = Number(pluginOptions?.value);
        if (!Number.isFinite(targetValue) || targetValue <= 0) {
            return;
        }

        const xScale = chart.scales.x;
        const chartArea = chart.chartArea;
        if (!xScale || !chartArea) {
            return;
        }

        const xPos = xScale.getPixelForValue(targetValue);
        if (xPos < chartArea.left || xPos > chartArea.right) {
            return;
        }

        const { ctx } = chart;
        ctx.save();
        ctx.beginPath();
        ctx.setLineDash([6, 4]);
        ctx.lineWidth = 2;
        ctx.strokeStyle = '#141313';
        ctx.moveTo(xPos, chartArea.top);
        ctx.lineTo(xPos, chartArea.bottom);
        ctx.stroke();
        ctx.setLineDash([]);

        const label = pluginOptions?.label || `Target ${targetValue}%`;
        ctx.font = '600 11px Manrope, sans-serif';
        const textWidth = ctx.measureText(label).width;
        const boxWidth = textWidth + 12;
        const boxHeight = 20;
        const boxX = Math.min(
            Math.max(xPos - boxWidth / 2, chartArea.left),
            chartArea.right - boxWidth,
        );
        const boxY = Math.max(0, chartArea.top - boxHeight - 4);

        ctx.fillStyle = '#141313';
        ctx.beginPath();
        ctx.roundRect(boxX, boxY, boxWidth, boxHeight, 6);
        ctx.fill();

        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(label, boxX + boxWidth / 2, boxY + boxHeight / 2);
        ctx.restore();
    },
};

Chart.defaults.font.family = "'Manrope', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = '#4a4f53';

window.spmVisualisasi = function spmVisualisasi(payload) {
    return {
        payload,
        charts: {},
        selectedTrendIndikator: 'all',
        presentationMode: false,
        activeSlide: 'all',

        init() {
            this.$nextTick(() => {
                this.renderAllCharts();
            });
        },

        destroy() {
            this.destroyAllCharts();
        },

        destroyAllCharts() {
            Object.values(this.charts).forEach((chart) => {
                if (chart && typeof chart.destroy === 'function') {
                    chart.destroy();
                }
            });
            this.charts = {};
        },

        renderAllCharts() {
            this.destroyAllCharts();
            this.renderIndikatorChart();
            this.renderTrendChart();
            this.renderStatusDonut();
            this.renderKlasterChart();
            this.renderGapChart();
        },

        renderIndikatorChart() {
            const canvas = this.$refs.indikatorCanvas;
            const data = this.payload.indikator_chart;
            if (!canvas || !data || !data.labels.length) {
                return;
            }

            const maxVal = Math.max(100, ...data.values, data.target_proporsional_persen || 0);
            const suggestedMax = maxVal > 100 ? Math.ceil(maxVal / 10) * 10 : 105;

            this.charts.indikator = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: data.full_labels,
                    datasets: [
                        {
                            label: 'Capaian YTD (%)',
                            data: data.values,
                            backgroundColor: data.colors,
                            borderRadius: 6,
                            barThickness: 18,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    devicePixelRatio: Math.max(window.devicePixelRatio || 1, 2),
                    layout: {
                        padding: { top: 26, right: 16, left: 4, bottom: 4 },
                    },
                    plugins: {
                        legend: { display: false },
                        spmVerticalTargetLine: {
                            value: data.target_proporsional_persen,
                            label: `Acuan ${Number(data.target_proporsional_persen).toLocaleString('id-ID')}%`,
                        },
                        tooltip: {
                            callbacks: {
                                label(ctx) {
                                    const idx = ctx.dataIndex;
                                    const rawPct = data.raw_persen_ytd[idx];
                                    const pctText = rawPct === null
                                        ? 'Belum ada target'
                                        : `${Number(rawPct).toLocaleString('id-ID')}%`;
                                    const ytd = Number(data.capaian_ytd[idx] || 0).toLocaleString('id-ID');
                                    const target = Number(data.target_tahunan[idx] || 0).toLocaleString('id-ID');
                                    const status = data.kategori_labels[idx] || '';

                                    return [
                                        `Capaian YTD: ${pctText} (${status})`,
                                        `Dilayani: ${ytd} / Target: ${target}`,
                                    ];
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            min: 0,
                            suggestedMax,
                            grid: { color: '#f1f2f3' },
                            ticks: {
                                callback: (val) => `${val}%`,
                            },
                        },
                        y: {
                            grid: { display: false },
                            ticks: {
                                font: { size: 11, weight: '600' },
                                callback(_val, index) {
                                    const label = data.full_labels[index] || '';
                                    return label.length > 44 ? `${label.slice(0, 41)}...` : label;
                                },
                            },
                        },
                    },
                },
                plugins: [whiteBackgroundPlugin, verticalTargetLinePlugin],
            });
        },

        renderTrendChart() {
            const canvas = this.$refs.trendCanvas;
            const data = this.payload.trend_chart;
            if (!canvas || !data) {
                return;
            }

            const selectedId = this.selectedTrendIndikator;
            const actualValues = selectedId === 'all'
                ? data.puskesmas_avg_ytd
                : (data.per_indikator[selectedId] || data.puskesmas_avg_ytd);

            const selectedLabel = selectedId === 'all'
                ? 'Rata-rata SPM Puskesmas (%)'
                : (data.indikator_options.find((opt) => opt.id === selectedId)?.label || 'Indikator Terpilih (%)');

            this.charts.trend = new Chart(canvas, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: selectedLabel,
                            data: actualValues,
                            borderColor: '#16b3ac',
                            backgroundColor: 'rgba(22, 179, 172, 0.12)',
                            fill: true,
                            tension: 0.28,
                            borderWidth: 3,
                            pointRadius: 4,
                            pointBackgroundColor: '#128f8a',
                        },
                        {
                            label: 'Target Linier Ideal (100%)',
                            data: data.ideal_line,
                            borderColor: '#62686f',
                            borderDash: [6, 5],
                            borderWidth: 2,
                            pointRadius: 0,
                            fill: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    devicePixelRatio: Math.max(window.devicePixelRatio || 1, 2),
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { usePointStyle: true, boxWidth: 8 },
                        },
                        tooltip: {
                            callbacks: {
                                label(ctx) {
                                    const val = ctx.parsed.y;
                                    const formatted = val === null
                                        ? 'Belum ada target'
                                        : `${Number(val).toLocaleString('id-ID')}%`;
                                    return `${ctx.dataset.label}: ${formatted}`;
                                },
                            },
                        },
                    },
                    scales: {
                        y: {
                            min: 0,
                            suggestedMax: 105,
                            grid: { color: '#f1f2f3' },
                            ticks: {
                                callback: (val) => `${val}%`,
                            },
                        },
                        x: {
                            grid: { display: false },
                        },
                    },
                },
                plugins: [whiteBackgroundPlugin],
            });
        },

        updateTrendChart() {
            if (this.charts.trend) {
                this.charts.trend.destroy();
                delete this.charts.trend;
            }
            this.renderTrendChart();
        },

        renderStatusDonut() {
            const canvas = this.$refs.statusCanvas;
            const data = this.payload.status_donut;
            if (!canvas || !data) {
                return;
            }

            this.charts.status = new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            data: data.values,
                            backgroundColor: data.colors,
                            borderColor: '#ffffff',
                            borderWidth: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    devicePixelRatio: Math.max(window.devicePixelRatio || 1, 2),
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { usePointStyle: true, boxWidth: 10 },
                        },
                    },
                },
                plugins: [whiteBackgroundPlugin],
            });
        },

        renderKlasterChart() {
            const canvas = this.$refs.klasterCanvas;
            const data = this.payload.klaster_chart;
            if (!canvas || !data || !data.labels.length) {
                return;
            }

            this.charts.klaster = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Rata-rata Capaian YTD (%)',
                            data: data.values,
                            backgroundColor: '#128f8a',
                            borderRadius: 8,
                            maxBarThickness: 56,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    devicePixelRatio: Math.max(window.devicePixelRatio || 1, 2),
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label(ctx) {
                                    const idx = ctx.dataIndex;
                                    const val = Number(ctx.parsed.y || 0).toLocaleString('id-ID');
                                    const ok = data.tercapai_counts[idx] || 0;
                                    const tot = data.total_counts[idx] || 0;
                                    return [
                                        `Rata-rata YTD: ${val}%`,
                                        `Indikator sesuai target: ${ok} dari ${tot}`,
                                    ];
                                },
                            },
                        },
                    },
                    scales: {
                        y: {
                            min: 0,
                            suggestedMax: 100,
                            grid: { color: '#f1f2f3' },
                            ticks: {
                                callback: (val) => `${val}%`,
                            },
                        },
                        x: {
                            grid: { display: false },
                            ticks: {
                                font: { size: 11, weight: '600' },
                            },
                        },
                    },
                },
                plugins: [whiteBackgroundPlugin],
            });
        },

        renderGapChart() {
            const canvas = this.$refs.gapCanvas;
            const data = this.payload.gap_chart;
            if (!canvas || !data || !data.labels.length) {
                return;
            }

            this.charts.gap = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: data.full_labels,
                    datasets: [
                        {
                            label: 'Sisa Sasaran (Gap)',
                            data: data.values,
                            backgroundColor: '#ec7303',
                            borderRadius: 6,
                            barThickness: 18,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    devicePixelRatio: Math.max(window.devicePixelRatio || 1, 2),
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label(ctx) {
                                    return `Sisa Sasaran: ${Number(ctx.parsed.x || 0).toLocaleString('id-ID')}`;
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            min: 0,
                            grid: { color: '#f1f2f3' },
                        },
                        y: {
                            grid: { display: false },
                            ticks: {
                                font: { size: 11, weight: '600' },
                                callback(_val, index) {
                                    const label = data.full_labels[index] || '';
                                    return label.length > 42 ? `${label.slice(0, 39)}...` : label;
                                },
                            },
                        },
                    },
                },
                plugins: [whiteBackgroundPlugin],
            });
        },

        exportChart(chartKey, filename) {
            const chart = this.charts[chartKey];
            if (!chart) {
                return;
            }

            const dataUrl = chart.toBase64Image('image/png', 1.0);
            const link = document.createElement('a');
            link.href = dataUrl;
            link.download = `${filename}.png`;
            document.body.appendChild(link);
            link.click();
            link.remove();
        },

        enterPresentationMode() {
            this.presentationMode = true;
            this.activeSlide = 1;
            const el = this.$refs.presentationRoot;
            if (el && typeof el.requestFullscreen === 'function' && !document.fullscreenElement) {
                el.requestFullscreen().catch(() => {});
            }
            this.$nextTick(() => {
                Object.values(this.charts).forEach((chart) => chart?.resize());
            });
        },

        exitPresentationMode() {
            this.presentationMode = false;
            this.activeSlide = 'all';
            if (document.fullscreenElement && typeof document.exitFullscreen === 'function') {
                document.exitFullscreen().catch(() => {});
            }
            this.$nextTick(() => {
                Object.values(this.charts).forEach((chart) => chart?.resize());
            });
        },

        setSlide(slide) {
            this.activeSlide = slide;
            this.$nextTick(() => {
                Object.values(this.charts).forEach((chart) => chart?.resize());
            });
        },

        nextSlide() {
            if (!this.presentationMode) {
                return;
            }
            const current = typeof this.activeSlide === 'number' ? this.activeSlide : 1;
            this.setSlide(current >= 4 ? 1 : current + 1);
        },

        prevSlide() {
            if (!this.presentationMode) {
                return;
            }
            const current = typeof this.activeSlide === 'number' ? this.activeSlide : 1;
            this.setSlide(current <= 1 ? 4 : current - 1);
        },

        isSlideVisible(slideNum) {
            return !this.presentationMode || this.activeSlide === 'all' || this.activeSlide === slideNum;
        },
    };
};
