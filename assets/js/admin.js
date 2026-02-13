// Admin Panel JavaScript

document.addEventListener("DOMContentLoaded", function () {
  // Initialize admin components
  initAdminTooltips();
  initDataTables();
  initCharts();
  initFileUploads();
  initBulkActions();

  // Toggle sidebar on mobile
  const sidebarToggle = document.querySelector(".sidebar-toggle");
  if (sidebarToggle) {
    sidebarToggle.addEventListener("click", function () {
      document.querySelector(".admin-sidebar").classList.toggle("show");
    });
  }

  // Auto-refresh dashboard data
  if (document.getElementById("dashboard-stats")) {
    setInterval(refreshDashboardStats, 30000); // Every 30 seconds
  }
});

function initAdminTooltips() {
  const tooltips = document.querySelectorAll("[data-tooltip]");
  tooltips.forEach((el) => {
    el.addEventListener("mouseenter", showTooltip);
    el.addEventListener("mouseleave", hideTooltip);
  });
}

function showTooltip(e) {
  const tooltip = document.createElement("div");
  tooltip.className = "admin-tooltip";
  tooltip.textContent = e.target.dataset.tooltip;
  tooltip.style.position = "absolute";
  tooltip.style.background = "var(--dark)";
  tooltip.style.color = "white";
  tooltip.style.padding = "6px 12px";
  tooltip.style.borderRadius = "4px";
  tooltip.style.fontSize = "12px";
  tooltip.style.zIndex = "9999";
  tooltip.style.pointerEvents = "none";

  document.body.appendChild(tooltip);

  const rect = e.target.getBoundingClientRect();
  tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + "px";
  tooltip.style.left =
    rect.left + rect.width / 2 - tooltip.offsetWidth / 2 + "px";

  e.target._tooltip = tooltip;
}

function hideTooltip(e) {
  if (e.target._tooltip) {
    e.target._tooltip.remove();
    e.target._tooltip = null;
  }
}

function initDataTables() {
  const tables = document.querySelectorAll(".data-table");
  tables.forEach((table) => {
    // Add search functionality
    const searchInput = document.createElement("input");
    searchInput.type = "text";
    searchInput.placeholder = "Search...";
    searchInput.className = "form-control";
    searchInput.style.marginBottom = "20px";
    searchInput.style.maxWidth = "300px";

    table.parentNode.insertBefore(searchInput, table);

    searchInput.addEventListener("keyup", function () {
      const search = this.value.toLowerCase();
      const rows = table.querySelectorAll("tbody tr");

      rows.forEach((row) => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(search) ? "" : "none";
      });
    });

    // Add sorting
    const headers = table.querySelectorAll("th");
    headers.forEach((header, index) => {
      header.style.cursor = "pointer";
      header.addEventListener("click", function () {
        sortTable(table, index);
      });
    });
  });
}

function sortTable(table, column) {
  const tbody = table.querySelector("tbody");
  const rows = Array.from(tbody.querySelectorAll("tr"));

  const isAscending = table.dataset.sortOrder !== "asc";
  table.dataset.sortOrder = isAscending ? "asc" : "desc";

  rows.sort((a, b) => {
    const aValue = a.children[column].textContent.trim();
    const bValue = b.children[column].textContent.trim();

    if (isAscending) {
      return aValue.localeCompare(bValue, undefined, { numeric: true });
    } else {
      return bValue.localeCompare(aValue, undefined, { numeric: true });
    }
  });

  rows.forEach((row) => tbody.appendChild(row));
}

function initCharts() {
  // Initialize any admin charts
  if (typeof Chart !== "undefined") {
    // Revenue chart
    const revenueCtx = document.getElementById("revenueChart");
    if (revenueCtx) {
      new Chart(revenueCtx, {
        type: "line",
        data: {
          labels: JSON.parse(revenueCtx.dataset.labels || "[]"),
          datasets: [
            {
              label: "Revenue (SEK)",
              data: JSON.parse(revenueCtx.dataset.values || "[]"),
              borderColor: "rgba(37, 99, 235, 1)",
              backgroundColor: "rgba(37, 99, 235, 0.1)",
              tension: 0.4,
              fill: true,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: false,
            },
          },
        },
      });
    }

    // User growth chart
    const userCtx = document.getElementById("userChart");
    if (userCtx) {
      new Chart(userCtx, {
        type: "bar",
        data: {
          labels: JSON.parse(userCtx.dataset.labels || "[]"),
          datasets: [
            {
              label: "New Users",
              data: JSON.parse(userCtx.dataset.values || "[]"),
              backgroundColor: "rgba(16, 185, 129, 0.8)",
              borderRadius: 6,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
        },
      });
    }
  }
}

function initFileUploads() {
  const uploadAreas = document.querySelectorAll(".upload-area");

  uploadAreas.forEach((area) => {
    ["dragenter", "dragover", "dragleave", "drop"].forEach((eventName) => {
      area.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
      e.preventDefault();
      e.stopPropagation();
    }

    ["dragenter", "dragover"].forEach((eventName) => {
      area.addEventListener(eventName, highlight, false);
    });

    ["dragleave", "drop"].forEach((eventName) => {
      area.addEventListener(eventName, unhighlight, false);
    });

    function highlight() {
      area.style.borderColor = "var(--primary)";
      area.style.background = "rgba(37, 99, 235, 0.05)";
    }

    function unhighlight() {
      area.style.borderColor = "var(--border)";
      area.style.background = "#f8fafc";
    }

    area.addEventListener("drop", handleDrop, false);

    function handleDrop(e) {
      const dt = e.dataTransfer;
      const files = dt.files;
      const input = area.querySelector('input[type="file"]');

      if (input) {
        input.files = files;
        const event = new Event("change", { bubbles: true });
        input.dispatchEvent(event);
      }
    }
  });
}

function initBulkActions() {
  const selectAll = document.getElementById("select-all");
  if (selectAll) {
    selectAll.addEventListener("change", function () {
      const checkboxes = document.querySelectorAll(".select-item");
      checkboxes.forEach((cb) => (cb.checked = this.checked));
    });
  }

  const bulkActionBtn = document.getElementById("bulk-action-btn");
  if (bulkActionBtn) {
    bulkActionBtn.addEventListener("click", function () {
      const action = document.getElementById("bulk-action").value;
      const selected = Array.from(
        document.querySelectorAll(".select-item:checked"),
      ).map((cb) => cb.value);

      if (selected.length === 0) {
        alert("Please select at least one item");
        return;
      }

      if (action === "delete") {
        if (confirm(`Delete ${selected.length} item(s)?`)) {
          performBulkAction(action, selected);
        }
      } else {
        performBulkAction(action, selected);
      }
    });
  }
}

function performBulkAction(action, ids) {
  fetch("/api/admin/bulk-action.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({ action, ids }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        location.reload();
      } else {
        alert("Error: " + data.message);
      }
    });
}

function refreshDashboardStats() {
  fetch("/api/get-stats.php?period=today")
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        updateStatCards(data.stats);
      }
    });
}

function updateStatCards(stats) {
  // Update stat cards with new data
  Object.keys(stats).forEach((key) => {
    const el = document.getElementById(`stat-${key}`);
    if (el) {
      if (key.includes("amount") || key.includes("volume")) {
        el.textContent = formatMoney(stats[key], "SEK");
      } else {
        el.textContent = stats[key];
      }
    }
  });
}

function exportTableToCSV(tableId, filename) {
  const table = document.getElementById(tableId);
  const rows = table.querySelectorAll("tr");
  const csv = [];

  rows.forEach((row) => {
    const rowData = [];
    row.querySelectorAll("th, td").forEach((cell) => {
      rowData.push('"' + cell.innerText.replace(/"/g, '""') + '"');
    });
    csv.push(rowData.join(","));
  });

  const csvFile = new Blob([csv.join("\n")], { type: "text/csv" });
  const link = document.createElement("a");
  link.download =
    filename + "_" + new Date().toISOString().split("T")[0] + ".csv";
  link.href = window.URL.createObjectURL(csvFile);
  link.click();
}

function printReport(elementId) {
  const printContent = document.getElementById(elementId).innerHTML;
  const originalContent = document.body.innerHTML;

  document.body.innerHTML = `
        <div class="print-only" style="padding: 40px;">
            ${printContent}
        </div>
    `;

  window.print();
  document.body.innerHTML = originalContent;
  location.reload();
}

// Format helpers
function formatMoney(amount, currency = "SEK") {
  return new Intl.NumberFormat("tr-TR", {
    style: "currency",
    currency: currency,
    minimumFractionDigits: 2,
  }).format(amount);
}

function formatDate(dateString) {
  const date = new Date(dateString);
  return (
    date.toLocaleDateString("tr-TR") +
    " " +
    date.toLocaleTimeString("tr-TR", { hour: "2-digit", minute: "2-digit" })
  );
}
