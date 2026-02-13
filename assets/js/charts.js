// Chart.js Configurations and Utilities

// Global chart defaults
Chart.defaults.font.family =
  "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = "#6b7280";
Chart.defaults.borderColor = "#e5e7eb";

// Common chart options
const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: "top",
      labels: {
        usePointStyle: true,
        boxWidth: 6,
        boxHeight: 6,
        padding: 20,
      },
    },
    tooltip: {
      backgroundColor: "rgba(31, 41, 55, 0.9)",
      titleColor: "white",
      bodyColor: "rgba(255, 255, 255, 0.9)",
      borderColor: "rgba(255, 255, 255, 0.1)",
      borderWidth: 1,
      padding: 12,
      cornerRadius: 8,
      displayColors: false,
      callbacks: {
        label: function (context) {
          let label = context.dataset.label || "";
          if (label) {
            label += ": ";
          }
          if (context.parsed.y !== null) {
            label += formatMoney(context.parsed.y);
          }
          return label;
        },
      },
    },
  },
};

// Line chart creator
function createLineChart(canvasId, data, customOptions = {}) {
  const ctx = document.getElementById(canvasId)?.getContext("2d");
  if (!ctx) return null;

  return new Chart(ctx, {
    type: "line",
    data: data,
    options: {
      ...chartOptions,
      scales: {
        y: {
          beginAtZero: true,
          grid: {
            drawBorder: false,
            color: "rgba(0, 0, 0, 0.05)",
          },
          ticks: {
            callback: function (value) {
              return formatMoney(value);
            },
          },
        },
        x: {
          grid: {
            display: false,
          },
        },
      },
      elements: {
        line: {
          tension: 0.4,
          borderWidth: 2,
          borderColor: "rgba(37, 99, 235, 1)",
          backgroundColor: "rgba(37, 99, 235, 0.1)",
          fill: true,
        },
        point: {
          radius: 4,
          hoverRadius: 6,
          backgroundColor: "white",
          borderWidth: 2,
          borderColor: "rgba(37, 99, 235, 1)",
        },
      },
      ...customOptions,
    },
  });
}

// Bar chart creator
function createBarChart(canvasId, data, customOptions = {}) {
  const ctx = document.getElementById(canvasId)?.getContext("2d");
  if (!ctx) return null;

  return new Chart(ctx, {
    type: "bar",
    data: data,
    options: {
      ...chartOptions,
      scales: {
        y: {
          beginAtZero: true,
          grid: {
            drawBorder: false,
          },
          ticks: {
            callback: function (value) {
              return formatMoney(value);
            },
          },
        },
        x: {
          grid: {
            display: false,
          },
        },
      },
      elements: {
        bar: {
          backgroundColor: "rgba(37, 99, 235, 0.8)",
          borderRadius: 6,
          borderSkipped: false,
        },
      },
      ...customOptions,
    },
  });
}

// Pie/Doughnut chart creator
function createDoughnutChart(canvasId, data, customOptions = {}) {
  const ctx = document.getElementById(canvasId)?.getContext("2d");
  if (!ctx) return null;

  return new Chart(ctx, {
    type: "doughnut",
    data: data,
    options: {
      ...chartOptions,
      cutout: "70%",
      plugins: {
        ...chartOptions.plugins,
        tooltip: {
          ...chartOptions.plugins.tooltip,
          callbacks: {
            label: function (context) {
              const label = context.label || "";
              const value = context.raw || 0;
              const total = context.dataset.data.reduce((a, b) => a + b, 0);
              const percentage = ((value / total) * 100).toFixed(1);
              return `${label}: ${formatMoney(value)} (${percentage}%)`;
            },
          },
        },
      },
      ...customOptions,
    },
  });
}

// Area chart creator
function createAreaChart(canvasId, data, customOptions = {}) {
  const ctx = document.getElementById(canvasId)?.getContext("2d");
  if (!ctx) return null;

  return new Chart(ctx, {
    type: "line",
    data: data,
    options: {
      ...chartOptions,
      scales: {
        y: {
          beginAtZero: true,
          grid: {
            drawBorder: false,
          },
        },
        x: {
          grid: {
            display: false,
          },
        },
      },
      elements: {
        line: {
          tension: 0.4,
          borderWidth: 0,
          backgroundColor: "rgba(37, 99, 235, 0.1)",
          fill: true,
        },
        point: {
          radius: 0,
        },
      },
      ...customOptions,
    },
  });
}

// Sparkline creator (mini chart)
function createSparkline(canvasId, values, color = "#2563eb") {
  const ctx = document.getElementById(canvasId)?.getContext("2d");
  if (!ctx) return null;

  return new Chart(ctx, {
    type: "line",
    data: {
      labels: values.map((_, i) => i),
      datasets: [
        {
          data: values,
          borderColor: color,
          borderWidth: 2,
          pointRadius: 0,
          tension: 0.4,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { enabled: false },
      },
      scales: {
        x: { display: false },
        y: { display: false },
      },
      elements: {
        line: { borderWidth: 2 },
      },
    },
  });
}

// Format helpers
function formatMoney(value) {
  return new Intl.NumberFormat("tr-TR", {
    style: "currency",
    currency: "SEK",
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(value);
}

// Color palettes
const chartColors = {
  primary: "#2563eb",
  success: "#10b981",
  warning: "#f59e0b",
  danger: "#ef4444",
  info: "#3b82f6",
  gray: "#6b7280",

  gradient: {
    start: "rgba(37, 99, 235, 0.8)",
    end: "rgba(37, 99, 235, 0.1)",
  },
};

// Update chart data
function updateChartData(chart, newData) {
  if (chart) {
    chart.data = newData;
    chart.update();
  }
}

// Resize handler
window.addEventListener("resize", function () {
  // Redraw charts on resize
  Chart.instances.forEach((chart) => {
    if (chart && chart.canvas && chart.canvas.parentElement) {
      chart.resize();
    }
  });
});
