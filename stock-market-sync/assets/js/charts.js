let chartInstance = null;
let chartLabels = [];
let chartData = [];

document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('marketChart');
    if (!ctx) return;

    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Market Index',
                data: chartData,
                borderColor: '#6378ff',
                backgroundColor: (context) => {
                    const chart = context.chart;
                    const { ctx: c, chartArea } = chart;
                    if (!chartArea) return 'transparent';
                    const gradient = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                    gradient.addColorStop(0, 'rgba(99,120,255,0.25)');
                    gradient.addColorStop(1, 'rgba(99,120,255,0.0)');
                    return gradient;
                },
                borderWidth: 2,
                fill: true,
                tension: 0.45,
                pointRadius: 0,
                pointHoverRadius: 5,
                pointHoverBackgroundColor: '#6378ff',
                pointHoverBorderColor: '#fff',
                pointHoverBorderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(8,12,20,0.95)',
                    borderColor: 'rgba(99,120,255,0.3)',
                    borderWidth: 1,
                    titleColor: '#8892b0',
                    bodyColor: '#f0f4ff',
                    bodyFont: { family: 'JetBrains Mono', size: 13, weight: '600' },
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: (ctx) => `  ₹${ctx.parsed.y.toFixed(2)}`
                    }
                }
            },
            scales: {
                x: { display: false },
                y: {
                    grid: { color: 'rgba(99,120,255,0.06)', drawBorder: false },
                    ticks: {
                        color: '#4a5580',
                        font: { family: 'JetBrains Mono', size: 10 },
                        callback: (v) => '₹' + v.toFixed(0)
                    },
                    border: { display: false }
                }
            },
            animation: { duration: 400, easing: 'easeOutQuart' }
        }
    });
});

window.addEventListener('stockDataUpdated', (e) => {
    if (!chartInstance) return;
    const stocks = e.detail.data;
    let total = 0;
    stocks.forEach(s => total += parseFloat(s.current_price));
    const avg = total / stocks.length;

    const now = new Date();
    const timeStr = now.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

    chartLabels.push(timeStr);
    chartData.push(avg);

    if (chartLabels.length > 30) {
        chartLabels.shift();
        chartData.shift();
    }

    chartInstance.update();
});
