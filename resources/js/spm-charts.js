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

function readTtdkToken(varName, fallback) {
    if (typeof window === 'undefined' || !document.documentElement) {
        return fallback;
    }

    const value = getComputedStyle(document.documentElement).getPropertyValue(varName).trim();

    return value || fallback;
}

function getChartTheme() {
    return {
        surface: readTtdkToken('--ttdk-bg-card', '#ffffff'),
        inkPrimary: readTtdkToken('--ttdk-text-icon-primary', '#141313'),
        inkInverse: readTtdkToken('--ttdk-text-icon-inverse', '#ffffff'),
        inkMuted: readTtdkToken('--ttdk-color-neutral-700', '#4a4f53'),
        grid: readTtdkToken('--ttdk-color-neutral-50', '#f1f2f3'),
        neutralBar: readTtdkToken('--ttdk-color-neutral-200', '#cacccf'),
        neutralLine: readTtdkToken('--ttdk-color-neutral-600', '#62686f'),
        brand500: readTtdkToken('--ttdk-brand-500', '#16b3ac'),
        brand600: readTtdkToken('--ttdk-brand-600', '#128f8a'),
        brand700: readTtdkToken('--ttdk-brand-700', '#0d6b67'),
        coral500: readTtdkToken('--ttdk-color-coral-500', '#ec7303'),
    };
}

function hexToRgba(hex, alpha) {
    const clean = String(hex || '').replace('#', '');
    if (clean.length !== 6) {
        return `rgba(22, 179, 172, ${alpha})`;
    }
    const r = parseInt(clean.slice(0, 2), 16);
    const g = parseInt(clean.slice(2, 4), 16);
    const b = parseInt(clean.slice(4, 6), 16);

    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

function getAccessibleInkColor(bgHex, darkInk, lightInk) {
    const clean = String(bgHex || '').replace('#', '');
    if (clean.length !== 6) {
        return darkInk;
    }

    const channels = [0, 2, 4].map((offset) => {
        const srgb = parseInt(clean.slice(offset, offset + 2), 16) / 255;
        return srgb <= 0.03928 ? srgb / 12.92 : ((srgb + 0.055) / 1.055) ** 2.4;
    });
    const luminance = 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
    const contrastWithWhite = (1.05) / (luminance + 0.05);

    return contrastWithWhite >= 4.5 ? lightInk : darkInk;
}

function prefersReducedMotion() {
    return typeof window !== 'undefined'
        && typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

const whiteBackgroundPlugin = {
    id: 'spmWhiteBackground',
    beforeDraw(chart) {
        const { ctx, width, height } = chart;
        const theme = getChartTheme();
        ctx.save();
        ctx.fillStyle = theme.surface;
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
        const theme = getChartTheme();
        ctx.save();
        ctx.beginPath();
        ctx.setLineDash([6, 4]);
        ctx.lineWidth = 2;
        ctx.strokeStyle = theme.inkPrimary;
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

        ctx.fillStyle = theme.inkPrimary;
        ctx.beginPath();
        ctx.roundRect(boxX, boxY, boxWidth, boxHeight, 6);
        ctx.fill();

        ctx.fillStyle = theme.inkInverse;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(label, boxX + boxWidth / 2, boxY + boxHeight / 2);
        ctx.restore();
    },
};

const valueLabelsPlugin = {
    id: 'spmValueLabels',
    afterDatasetsDraw(chart, _args, pluginOptions) {
        if (pluginOptions === false) {
            return;
        }

        const { ctx, chartArea } = chart;
        if (!chartArea) {
            return;
        }

        const suffix = pluginOptions?.suffix ?? '';
        const allowedDatasets = Array.isArray(pluginOptions?.datasetIndices)
            ? pluginOptions.datasetIndices
            : null;
        const chartType = chart.config.type;
        const isHorizontalBar = chartType === 'bar' && chart.options.indexAxis === 'y';
        const theme = getChartTheme();

        ctx.save();
        ctx.font = '700 11px Manrope, sans-serif';

        chart.data.datasets.forEach((dataset, datasetIndex) => {
            if (allowedDatasets && !allowedDatasets.includes(datasetIndex)) {
                return;
            }
            if (!chart.isDatasetVisible(datasetIndex)) {
                return;
            }

            const meta = chart.getDatasetMeta(datasetIndex);
            if (!meta || meta.hidden) {
                return;
            }

            meta.data.forEach((element, index) => {
                const rawVal = dataset.data[index];
                if (rawVal === null || rawVal === undefined || Number.isNaN(Number(rawVal))) {
                    return;
                }

                const numericVal = Number(rawVal);
                const label = `${numericVal.toLocaleString('id-ID')}${suffix}`;

                if (chartType === 'doughnut') {
                    if (numericVal <= 0) {
                        return;
                    }
                    const pos = element.tooltipPosition();
                    const bgColor = Array.isArray(dataset.backgroundColor)
                        ? dataset.backgroundColor[index]
                        : dataset.backgroundColor;

                    ctx.fillStyle = getAccessibleInkColor(bgColor, theme.inkPrimary, theme.inkInverse);
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(label, pos.x, pos.y);
                    return;
                }

                ctx.fillStyle = theme.inkPrimary;

                if (isHorizontalBar) {
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'middle';
                    const x = element.x + 6;
                    ctx.fillText(label, x, element.y);
                    return;
                }

                if (chartType === 'bar') {
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';
                    const y = Math.max(element.y - 5, 14);
                    ctx.fillText(label, element.x, y);
                    return;
                }

                if (chartType === 'line') {
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';
                    const y = Math.max(element.y - 8, 14);
                    ctx.fillText(label, element.x, y);
                }
            });
        });

        ctx.restore();
    },
};

Chart.defaults.font.family = "'Manrope', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = getChartTheme().inkMuted;

window.spmVisualisasi = function spmVisualisasi(payload) {
    return {
        payload,
        charts: {},
        chartsReady: false,
        displayMode: 'persen',
        selectedTrendIndikator: 'all',
        presentationMode: false,
        activeSlide: 'all',
        _onFullscreenChange: null,

        init() {
            this._onFullscreenChange = () => {
                if (!document.fullscreenElement && this.presentationMode) {
                    this.presentationMode = false;
                    this.activeSlide = 'all';
                    this.$nextTick(() => {
                        Object.values(this.charts).forEach((chart) => chart?.resize());
                    });
                }
            };
            document.addEventListener('fullscreenchange', this._onFullscreenChange);

            this.$nextTick(() => {
                this.renderAllCharts();
                this.chartsReady = true;
            });
        },

        destroy() {
            if (this._onFullscreenChange) {
                document.removeEventListener('fullscreenchange', this._onFullscreenChange);
            }
            this.destroyAllCharts();
        },

        setDisplayMode(mode) {
            const nextMode = mode === 'angka' ? 'angka' : 'persen';
            if (this.displayMode === nextMode) {
                return;
            }

            this.displayMode = nextMode;
            this.$nextTick(() => {
                ['indikator', 'trend', 'klaster'].forEach((key) => {
                    if (this.charts[key] && typeof this.charts[key].destroy === 'function') {
                        this.charts[key].destroy();
                        delete this.charts[key];
                    }
                });
                this.renderIndikatorChart();
                this.renderTrendChart();
                this.renderKlasterChart();
            });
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

            const isAngka = this.displayMode === 'angka';

            if (isAngka) {
                this.charts.indikator = new Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: data.full_labels,
                        datasets: [
                            {
                                label: 'Jumlah Dilayani (YTD)',
                                data: data.capaian_ytd || [],
                                backgroundColor: data.colors,
                                borderRadius: 5,
                                barThickness: 11,
                            },
                            {
                                label: 'Target Sasaran Tahunan',
                                data: data.target_tahunan || [],
                                backgroundColor: getChartTheme().neutralBar,
                                borderRadius: 5,
                                barThickness: 11,
                            },
                        ],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        devicePixelRatio: window.devicePixelRatio || 1,
                    animation: prefersReducedMotion() ? false : undefined,
                        layout: {
                            padding: { top: 8, right: 56, left: 4, bottom: 4 },
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'bottom',
                                labels: { usePointStyle: true, boxWidth: 8 },
                            },
                            spmValueLabels: { suffix: '' },
                            tooltip: {
                                callbacks: {
                                    label(ctx) {
                                        const idx = ctx.dataIndex;
                                        const satuan = data.satuan_sasaran?.[idx] || '';
                                        const suffix = satuan ? ` ${satuan}` : '';
                                        const value = Number(ctx.parsed.x || 0).toLocaleString('id-ID');

                                        return `${ctx.dataset.label}: ${value}${suffix}`;
                                    },
                                    afterBody(items) {
                                        if (!items.length) {
                                            return [];
                                        }
                                        const idx = items[0].dataIndex;
                                        const satuan = data.satuan_sasaran?.[idx] || '';
                                        const suffix = satuan ? ` ${satuan}` : '';
                                        const bulanIni = Number(data.capaian_bulan?.[idx] || 0).toLocaleString('id-ID');
                                        const status = data.kategori_labels?.[idx] || '';

                                        return [
                                            `Dilayani Bulan Ini: ${bulanIni}${suffix}`,
                                            `Status: ${status}`,
                                        ];
                                    },
                                },
                            },
                        },
                        scales: {
                            x: {
                                min: 0,
                                grid: { color: getChartTheme().grid },
                                ticks: {
                                    callback: (val) => Number(val).toLocaleString('id-ID'),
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
                    plugins: [whiteBackgroundPlugin, valueLabelsPlugin],
                });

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
                    devicePixelRatio: window.devicePixelRatio || 1,
                    animation: prefersReducedMotion() ? false : undefined,
                    layout: {
                        padding: { top: 26, right: 56, left: 4, bottom: 4 },
                    },
                    plugins: {
                        legend: { display: false },
                        spmValueLabels: { suffix: '%' },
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
                            grid: { color: getChartTheme().grid },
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
                plugins: [whiteBackgroundPlugin, verticalTargetLinePlugin, valueLabelsPlugin],
            });
        },

        renderTrendChart() {
            const canvas = this.$refs.trendCanvas;
            const data = this.payload.trend_chart;
            if (!canvas || !data) {
                return;
            }

            const isAngka = this.displayMode === 'angka';
            const selectedId = this.selectedTrendIndikator;

            if (isAngka) {
                const actualValues = selectedId === 'all'
                    ? (data.puskesmas_total_ytd || [])
                    : (data.per_indikator_angka?.[selectedId] || []);

                const monthlyValues = selectedId === 'all'
                    ? (data.puskesmas_total_bulanan || [])
                    : (data.per_indikator_bulanan?.[selectedId] || []);

                const idealValues = selectedId === 'all'
                    ? (data.ideal_line_angka || [])
                    : (data.per_indikator_ideal_angka?.[selectedId] || []);

                const satuan = selectedId === 'all'
                    ? ''
                    : (data.per_indikator_satuan?.[selectedId] || '');
                const suffix = satuan ? ` ${satuan}` : '';

                const selectedLabel = selectedId === 'all'
                    ? 'Total Dilayani Kumulatif (Semua Indikator)'
                    : `${data.indikator_options.find((opt) => opt.id === selectedId)?.label || 'Indikator Terpilih'} (Kumulatif)`;

                this.charts.trend = new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: data.labels,
                        datasets: [
                            {
                                label: selectedLabel,
                                data: actualValues,
                                borderColor: getChartTheme().brand500,
                                backgroundColor: hexToRgba(getChartTheme().brand500, 0.12),
                                fill: true,
                                tension: 0.28,
                                borderWidth: 3,
                                pointRadius: 4,
                                pointBackgroundColor: getChartTheme().brand600,
                            },
                            {
                                label: 'Target Linier Kumulatif (Sasaran)',
                                data: idealValues,
                                borderColor: getChartTheme().neutralLine,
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
                        devicePixelRatio: window.devicePixelRatio || 1,
                    animation: prefersReducedMotion() ? false : undefined,
                        layout: {
                            padding: { top: 24, right: 16, left: 4, bottom: 4 },
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { usePointStyle: true, boxWidth: 8 },
                            },
                            spmValueLabels: { suffix: '', datasetIndices: [0] },
                            tooltip: {
                                callbacks: {
                                    label(ctx) {
                                        const val = ctx.parsed.y;
                                        const formatted = val === null
                                            ? 'Belum ada target'
                                            : `${Number(val).toLocaleString('id-ID')}${suffix}`;

                                        return `${ctx.dataset.label}: ${formatted}`;
                                    },
                                    afterBody(items) {
                                        if (!items.length) {
                                            return [];
                                        }
                                        const monthIdx = items[0].dataIndex;
                                        const monthlyVal = Number(monthlyValues[monthIdx] || 0).toLocaleString('id-ID');

                                        return [`Dilayani Bulan Ini: ${monthlyVal}${suffix}`];
                                    },
                                },
                            },
                        },
                        scales: {
                            y: {
                                min: 0,
                                grid: { color: getChartTheme().grid },
                                ticks: {
                                    callback: (val) => Number(val).toLocaleString('id-ID'),
                                },
                            },
                            x: {
                                grid: { display: false },
                            },
                        },
                    },
                    plugins: [whiteBackgroundPlugin, valueLabelsPlugin],
                });

                return;
            }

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
                            borderColor: getChartTheme().brand500,
                            backgroundColor: hexToRgba(getChartTheme().brand500, 0.12),
                            fill: true,
                            tension: 0.28,
                            borderWidth: 3,
                            pointRadius: 4,
                            pointBackgroundColor: getChartTheme().brand600,
                        },
                        {
                            label: 'Target Linier Ideal (100%)',
                            data: data.ideal_line,
                            borderColor: getChartTheme().neutralLine,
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
                    devicePixelRatio: window.devicePixelRatio || 1,
                    animation: prefersReducedMotion() ? false : undefined,
                    layout: {
                        padding: { top: 24, right: 16, left: 4, bottom: 4 },
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { usePointStyle: true, boxWidth: 8 },
                        },
                        spmValueLabels: { suffix: '%', datasetIndices: [0] },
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
                            grid: { color: getChartTheme().grid },
                            ticks: {
                                callback: (val) => `${val}%`,
                            },
                        },
                        x: {
                            grid: { display: false },
                        },
                    },
                },
                plugins: [whiteBackgroundPlugin, valueLabelsPlugin],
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
                            borderColor: getChartTheme().surface,
                            borderWidth: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    devicePixelRatio: window.devicePixelRatio || 1,
                    animation: prefersReducedMotion() ? false : undefined,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { usePointStyle: true, boxWidth: 10 },
                        },
                        spmValueLabels: { suffix: '' },
                    },
                },
                plugins: [whiteBackgroundPlugin, valueLabelsPlugin],
            });
        },

        renderKlasterChart() {
            const canvas = this.$refs.klasterCanvas;
            const data = this.payload.klaster_chart;
            if (!canvas || !data || !data.labels.length) {
                return;
            }

            const isAngka = this.displayMode === 'angka';

            if (isAngka) {
                this.charts.klaster = new Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: data.labels,
                        datasets: [
                            {
                                label: 'Total Dilayani (YTD)',
                                data: data.capaian_ytd || [],
                                backgroundColor: getChartTheme().brand600,
                                borderRadius: 6,
                                maxBarThickness: 36,
                            },
                            {
                                label: 'Total Sasaran Tahunan',
                                data: data.target_sasaran || [],
                                backgroundColor: getChartTheme().neutralBar,
                                borderRadius: 6,
                                maxBarThickness: 36,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        devicePixelRatio: window.devicePixelRatio || 1,
                    animation: prefersReducedMotion() ? false : undefined,
                        layout: {
                            padding: { top: 24, right: 8, left: 4, bottom: 4 },
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'bottom',
                                labels: { usePointStyle: true, boxWidth: 8 },
                            },
                            spmValueLabels: { suffix: '' },
                            tooltip: {
                                callbacks: {
                                    label(ctx) {
                                        const val = Number(ctx.parsed.y || 0).toLocaleString('id-ID');
                                        return `${ctx.dataset.label}: ${val}`;
                                    },
                                    afterBody(items) {
                                        if (!items.length) {
                                            return [];
                                        }
                                        const idx = items[0].dataIndex;
                                        const ok = data.tercapai_counts[idx] || 0;
                                        const tot = data.total_counts[idx] || 0;
                                        return [`Indikator sesuai target: ${ok} dari ${tot}`];
                                    },
                                },
                            },
                        },
                        scales: {
                            y: {
                                min: 0,
                                grid: { color: getChartTheme().grid },
                                ticks: {
                                    callback: (val) => Number(val).toLocaleString('id-ID'),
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
                    plugins: [whiteBackgroundPlugin, valueLabelsPlugin],
                });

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
                            backgroundColor: getChartTheme().brand600,
                            borderRadius: 8,
                            maxBarThickness: 56,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    devicePixelRatio: window.devicePixelRatio || 1,
                    animation: prefersReducedMotion() ? false : undefined,
                    layout: {
                        padding: { top: 24, right: 8, left: 4, bottom: 4 },
                    },
                    plugins: {
                        legend: { display: false },
                        spmValueLabels: { suffix: '%' },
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
                            grid: { color: getChartTheme().grid },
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
                plugins: [whiteBackgroundPlugin, valueLabelsPlugin],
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
                            backgroundColor: getChartTheme().coral500,
                            borderRadius: 6,
                            barThickness: 18,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    devicePixelRatio: window.devicePixelRatio || 1,
                    animation: prefersReducedMotion() ? false : undefined,
                    layout: {
                        padding: { top: 4, right: 56, left: 4, bottom: 4 },
                    },
                    plugins: {
                        legend: { display: false },
                        spmValueLabels: { suffix: '' },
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
                            grid: { color: getChartTheme().grid },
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
                plugins: [whiteBackgroundPlugin, valueLabelsPlugin],
            });
        },

        exportChart(chartKey, filename) {
            const chart = this.charts[chartKey];
            if (!chart) {
                return;
            }

            const modeSuffix = this.displayMode === 'angka' && ['indikator', 'trend', 'klaster'].includes(chartKey)
                ? '-angka'
                : '';
            const dataUrl = chart.toBase64Image('image/png', 1.0);
            const link = document.createElement('a');
            link.href = dataUrl;
            link.download = `${filename}${modeSuffix}.png`;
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
