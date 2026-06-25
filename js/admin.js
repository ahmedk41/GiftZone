/**
 * GiftZone - Admin JavaScript
 * Chart.js initialization and admin-specific interactions
 */

$(document).ready(function () {

    // ================================================
    // CHART.JS — Revenue Chart
    // ================================================
    if ($('#revenueChart').length && window.chartData) {
        var ctx = document.getElementById('revenueChart').getContext('2d');

        var labels = window.chartData.revenue.map(function (item) { return item.label; });
        var revenueData = window.chartData.revenue.map(function (item) { return item.revenue; });
        var ordersData = window.chartData.revenue.map(function (item) { return item.orders; });

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Revenue (KWD)',
                        data: revenueData,
                        borderColor: '#6C63FF',
                        backgroundColor: 'rgba(108, 99, 255, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#6C63FF',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Orders',
                        data: ordersData,
                        borderColor: '#4ECDC4',
                        backgroundColor: 'rgba(78, 205, 196, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#4ECDC4',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        labels: {
                            color: '#94A3B8',
                            font: { family: 'Inter', size: 12 },
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1A1F35',
                        titleColor: '#F1F5F9',
                        bodyColor: '#94A3B8',
                        borderColor: 'rgba(148, 163, 184, 0.1)',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        titleFont: { family: 'Inter', weight: '600' },
                        bodyFont: { family: 'Inter' }
                    }
                },
                scales: {
                    x: {
                        ticks: { color: '#64748B', font: { family: 'Inter', size: 11 } },
                        grid: { color: 'rgba(148, 163, 184, 0.08)' }
                    },
                    y: {
                        position: 'left',
                        ticks: {
                            color: '#64748B',
                            font: { family: 'Inter', size: 11 },
                            callback: function (value) { return value.toFixed(3) + ' KD'; }
                        },
                        grid: { color: 'rgba(148, 163, 184, 0.08)' }
                    },
                    y1: {
                        position: 'right',
                        ticks: {
                            color: '#64748B',
                            font: { family: 'Inter', size: 11 },
                            stepSize: 1
                        },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // ================================================
    // CHART.JS — Category Distribution (Doughnut)
    // ================================================
    if ($('#categoryChart').length && window.chartData) {
        var ctx2 = document.getElementById('categoryChart').getContext('2d');

        var catLabels = window.chartData.categories.map(function (item) { return item.name; });
        var catData = window.chartData.categories.map(function (item) { return item.count; });
        var catColors = ['#6C63FF', '#FF6B9D', '#4ECDC4', '#FFB347', '#45B7D1', '#96CEB4', '#FFEAA7', '#DDA0DD'];

        new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: catLabels,
                datasets: [{
                    data: catData,
                    backgroundColor: catColors.slice(0, catLabels.length),
                    borderColor: '#111827',
                    borderWidth: 3,
                    hoverBorderWidth: 0,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#94A3B8',
                            font: { family: 'Inter', size: 11 },
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 16
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1A1F35',
                        titleColor: '#F1F5F9',
                        bodyColor: '#94A3B8',
                        borderColor: 'rgba(148, 163, 184, 0.1)',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        titleFont: { family: 'Inter', weight: '600' },
                        bodyFont: { family: 'Inter' },
                        callbacks: {
                            label: function (context) {
                                return context.label + ': ' + context.parsed + ' cards';
                            }
                        }
                    }
                }
            }
        });
    }

});
