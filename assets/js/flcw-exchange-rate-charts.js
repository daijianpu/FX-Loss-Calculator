/**
 * USD/CNY Exchange Rate Charts
 * Renders 4 Chart.js line charts using local DB data.
 */
(function () {
  'use strict';

  var data = window.flcwExchangeRateCharts;
  if (!data || !data.charts) {
    return;
  }

  // Default Chart.js blue/teal palette
  var COLORS = {
    line: 'rgba(37, 99, 235, 0.85)',
    fill: 'rgba(37, 99, 235, 0.08)',
    stale: 'rgba(234, 179, 8, 0.85)',
    grid: 'rgba(0, 0, 0, 0.06)',
  };

  function initChart(canvasId, chartData, labelSuffix) {
    var canvas = document.getElementById(canvasId);
    if (!canvas) {
      return;
    }
    if (chartData.length < 2) {
      return;
    }

    var labels = chartData.map(function (d) { return d.label; });
    var rates = chartData.map(function (d) { return d.rate; });
    var inverseRates = chartData.map(function (d) { return d.inverse_rate; });
    var staleFlags = chartData.map(function (d) { return d.is_stale; });
    var hasStale = staleFlags.some(function (f) { return f; });

    var ctx = canvas.getContext('2d');
    if (!ctx) {
      return;
    }

    new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels,
        datasets: [
          {
            label: data.i18n.usdCny || 'USD/CNY',
            data: rates,
            borderColor: hasStale ? COLORS.stale : COLORS.line,
            backgroundColor: COLORS.fill,
            borderWidth: 2,
            pointRadius: 0,
            pointHitRadius: 6,
            tension: 0.15,
            fill: true,
            spanGaps: true,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: {
          duration: 400,
        },
        interaction: {
          intersect: false,
          mode: 'index',
        },
        plugins: {
          tooltip: {
            callbacks: {
              afterBody: function (items) {
                var idx = items[0].dataIndex;
                var p = chartData[idx];
                var lines = [];
                lines.push((data.i18n.cnyUsd || 'CNY/USD') + ': ' + p.inverse_rate.toFixed(4));
                if (idx > 0) {
                  var prev = chartData[idx - 1].rate;
                  var change = ((p.rate - prev) / prev * 100);
                  var sign = change >= 0 ? '+' : '';
                  lines.push((data.i18n.changePercent || 'Change %') + ': ' + sign + change.toFixed(2) + '%');
                }
                if (p.source) {
                  lines.push('Source: ' + p.source + (p.sourceMethod ? ' / ' + p.sourceMethod : ''));
                }
                if (p.is_stale) {
                  lines.push('⚠ ' + (data.i18n.stale || 'Stale data'));
                }
                return lines;
              },
            },
          },
          legend: {
            display: false,
          },
        },
        scales: {
          x: {
            display: true,
            grid: {
              color: COLORS.grid,
            },
            ticks: {
              maxTicksLimit: 8,
              maxRotation: 0,
            },
          },
          y: {
            display: true,
            grid: {
              color: COLORS.grid,
            },
            ticks: {
              maxTicksLimit: 6,
            },
          },
        },
      },
    });
  }

  // Initialize each chart
  initChart('flcw-chart-hourly24', data.charts.hourly24, '');
  initChart('flcw-chart-daily30', data.charts.daily30, '');
  initChart('flcw-chart-daily360', data.charts.daily360, '');
  initChart('flcw-chart-monthly10y', data.charts.monthly10y, '');

})();