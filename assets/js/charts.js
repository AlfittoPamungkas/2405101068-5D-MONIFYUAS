// Grafik Chart.js — semua data diambil dari api/data.php (database, per pengguna).
(function () {
  if (!window.Chart) return;
  var base = document.body.dataset.base || '';
  var dark = document.documentElement.dataset.theme === 'dark';
  var C = {
    inc: dark ? '#6cc197' : '#3f8f66', exp: dark ? '#e07f80' : '#c25455',
    grid: dark ? '#2a2a2a' : '#EFEFEF', tick: dark ? '#A3A3A3' : '#737373', surface: dark ? '#1A1A1A' : '#FFFFFF',
    palette: dark ? ['#F5F5F5', '#D4D4D4', '#A3A3A3', '#7a7a7a', '#555555', '#3f3f3f', '#2f2f2f'] : ['#171717', '#404040', '#737373', '#A3A3A3', '#C4C4C4', '#DADADA', '#EAEAEA']
  };
  Chart.defaults.font.family = "'Plus Jakarta Sans', 'Inter', sans-serif";
  Chart.defaults.color = C.tick;

  var rp = function (n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); };
  var short = function (n) { return n >= 1e6 ? (n / 1e6).toFixed(n % 1e6 ? 1 : 0) + ' jt' : n >= 1e3 ? Math.round(n / 1e3) + ' rb' : n; };
  var get = function (qs) { return fetch(base + '/api/data.php?' + qs, { credentials: 'same-origin' }).then(function (r) { return r.json(); }); };

  var axes = {
    x: { grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 10 } },
    y: { beginAtZero: true, grid: { color: C.grid }, border: { display: false }, ticks: { callback: short } }
  };
  var tooltip = { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + rp(c.parsed.y != null ? c.parsed.y : c.parsed); } } };

  function seriesData(d) {
    return [
      { label: 'Income', data: d.income, borderColor: C.inc, backgroundColor: C.inc, borderRadius: 4, tension: .35, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2 },
      { label: 'Expense', data: d.expense, borderColor: C.exp, backgroundColor: C.exp, borderRadius: 4, tension: .35, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2 }
    ];
  }

  function donut(canvasId, items) {
    var el = document.getElementById(canvasId); if (!el) return;
    var legend = document.getElementById('donutLegend');
    if (el._chart) el._chart.destroy();
    if (!items.length) {
      el.style.display = 'none';
      if (legend) legend.innerHTML = '<li class="muted">Belum ada pengeluaran pada periode ini.</li>';
      return;
    }
    el.style.display = '';
    el._chart = new Chart(el, {
      type: 'doughnut',
      data: { labels: items.map(function (i) { return i.name; }), datasets: [{ data: items.map(function (i) { return i.total; }),
        backgroundColor: items.map(function (_, i) { return C.palette[i % C.palette.length]; }), borderColor: C.surface, borderWidth: 2 }] },
      options: { maintainAspectRatio: false, cutout: '72%', plugins: { legend: { display: false },
        tooltip: { callbacks: { label: function (c) { return ' ' + c.label + ': ' + rp(c.parsed); } } } } }
    });
    if (legend) legend.innerHTML = items.map(function (i, k) {
      return '<li><span class="sw" style="background:' + C.palette[k % C.palette.length] + '"></span><span class="nm"></span>' +
        '<span class="vl">' + rp(i.total) + '</span><span class="pc">' + i.pct + '%</span></li>';
    }).join('');
    if (legend) Array.prototype.forEach.call(legend.querySelectorAll('.nm'), function (n, k) { n.textContent = items[k].name; }); // aman dari XSS
  }

  /* ----- Dashboard ----- */
  var flowEl = document.getElementById('flowChart');
  if (flowEl) {
    var flow;
    var loadFlow = function (range) {
      get('action=flow&range=' + range).then(function (d) {
        if (flow) flow.destroy();
        flow = new Chart(flowEl, { type: range === '7d' ? 'bar' : 'line', data: { labels: d.labels, datasets: seriesData(d) },
          options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales: axes,
            plugins: { legend: { align: 'end', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: tooltip } } });
      });
    };
    document.querySelectorAll('#flowRange button').forEach(function (b) {
      b.addEventListener('click', function () {
        document.querySelectorAll('#flowRange button').forEach(function (x) { x.classList.remove('on'); });
        b.classList.add('on'); loadFlow(b.dataset.range);
      });
    });
    loadFlow('month');
    get('action=donut').then(function (d) { donut('donutChart', d.items); });
  }

  /* ----- Reports ----- */
  var bar = document.getElementById('repBar');
  if (bar) {
    get('action=report&month=' + bar.dataset.month + '&year=' + bar.dataset.year).then(function (d) {
      new Chart(bar, { type: 'bar', data: { labels: ['Bulan ini'], datasets: [
          { label: 'Income', data: [d.totals.income], backgroundColor: C.inc, borderRadius: 6, maxBarThickness: 70 },
          { label: 'Expense', data: [d.totals.expense], backgroundColor: C.exp, borderRadius: 6, maxBarThickness: 70 }] },
        options: { maintainAspectRatio: false, scales: axes, plugins: { legend: { align: 'end', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: tooltip } } });
      donut('repDonut', d.donut);
      new Chart(document.getElementById('repTrend'), { type: 'line', data: { labels: d.trend.labels, datasets: seriesData(d.trend) },
        options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales: axes,
          plugins: { legend: { align: 'end', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: tooltip } } });
    });
  }
})();
