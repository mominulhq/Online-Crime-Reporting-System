/**
 * Charts for the public statistics page and the officer dashboard.
 *
 * Reads the initial numbers from <script id="statsData">, draws every chart whose
 * element exists on the page, and re-draws when the period or division filter changes
 * (fetching api/stats.php). Every chart has a "Table" view with the same numbers.
 *
 * Colour use: categories take a fixed, colour-blind-checked order (a category keeps its
 * colour on every chart); statuses use reserved status colours and are always labelled.
 */
(function () {
    'use strict';

    const root = document.getElementById('statsRoot');
    const dataEl = document.getElementById('statsData');
    if (!root || !dataEl || typeof Chart === 'undefined') return;

    // ---- Palette -----------------------------------------------------------------------
    const CATEGORY_COLORS = {
        general_crime: '#257de0',   // blue
        missing_person: '#f47230',  // orange
        missing_vehicle: '#00b894', // aqua
        lost_item: '#f2a600',       // yellow
        cyber_crime: '#ee7fac',     // magenta
        other: '#008a17',           // green
    };
    const STATUS_COLORS = {
        pending: '#fbb315',
        in_progress: '#257de0',
        resolved: '#0aac23',
        rejected: '#dc3c3d',
    };
    const STATUS_LABELS = { pending: 'Pending', in_progress: 'In progress', resolved: 'Resolved', rejected: 'Rejected' };
    const SEQ = ['#cce3fd', '#9dc8f7', '#6aabf1', '#338ced', '#2370cd', '#1757ac', '#0e3d7e']; // blue, light to dark
    const INK = '#191919', INK_2 = '#666666', GRID = '#e7e7e7', AXIS = '#c2c2c2';

    Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = INK_2;
    Chart.defaults.borderColor = GRID;
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.animation.duration = 400;
    Object.assign(Chart.defaults.plugins.tooltip, {
        backgroundColor: '#191919', titleColor: '#fff', bodyColor: '#efefef', padding: 10,
        cornerRadius: 6, boxPadding: 4, usePointStyle: true,
    });
    Object.assign(Chart.defaults.plugins.legend.labels, { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, boxHeight: 10, color: INK_2 });

    const fmt = new Intl.NumberFormat('en-US');

    /** Writes the value at the end of each horizontal bar (single-series bar charts only). */
    const barValueLabels = {
        id: 'barValueLabels',
        afterDatasetsDraw(chart, _args, opts) {
            if (!opts || !opts.enabled) return;
            const { ctx } = chart;
            const meta = chart.getDatasetMeta(0);
            ctx.save();
            ctx.font = '600 12px ' + Chart.defaults.font.family;
            ctx.fillStyle = INK;
            ctx.textBaseline = 'middle';
            meta.data.forEach((bar, i) => {
                const v = chart.data.datasets[0].data[i];
                if (v === null || v === undefined) return;
                ctx.fillText(opts.format ? opts.format(v) : fmt.format(v), bar.x + 6, bar.y);
            });
            ctx.restore();
        },
    };
    Chart.register(barValueLabels);

    const charts = {};
    const tables = {};

    function draw(id, config) {
        const el = document.getElementById(id);
        if (!el) return;
        if (charts[id]) charts[id].destroy();
        charts[id] = new Chart(el, config);
    }

    function axes({ horizontal = false, stacked = false, beginAtZero = true } = {}) {
        const value = {
            beginAtZero, stacked, grid: { color: GRID, drawTicks: false }, border: { display: false },
            ticks: { padding: 8, precision: 0, callback: (v) => fmt.format(v) },
        };
        const category = { stacked, grid: { display: false }, border: { color: AXIS }, ticks: { padding: 6, color: INK_2 } };
        return horizontal ? { x: value, y: category } : { x: category, y: value };
    }

    // ---- Charts ------------------------------------------------------------------------
    function trendChart(d) {
        const m = d.monthly;
        draw('chartTrend', {
            type: 'line',
            data: {
                labels: m.labels,
                datasets: [
                    { label: 'Filed', data: m.filed, borderColor: '#257de0', backgroundColor: 'rgba(37,125,224,0.08)', fill: true },
                    { label: 'Resolved', data: m.resolved, borderColor: '#f47230', backgroundColor: '#f47230', fill: false },
                ].map((s) => Object.assign(s, {
                    borderWidth: 2, tension: 0.3, pointRadius: 0, pointHoverRadius: 5, pointHitRadius: 12,
                    // the last month is not over yet: draw its segment dashed
                    segment: { borderDash: (ctx) => (ctx.p1DataIndex === m.labels.length - 1 ? [5, 4] : undefined) },
                })),
            },
            options: {
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'top', align: 'end' } },
                scales: axes(),
            },
        });
        tables.chartTrend = { head: ['Month', 'Filed', 'Resolved'], rows: m.labels.map((l, i) => [l, m.filed[i], m.resolved[i]]) };
    }

    function categoryMonthlyChart(d) {
        const m = d.monthly;
        draw('chartCategoryMonthly', {
            type: 'bar',
            data: {
                labels: m.labels,
                datasets: m.by_category.map((c) => ({
                    label: c.label, data: c.data, backgroundColor: CATEGORY_COLORS[c.key],
                    borderColor: '#ffffff', borderWidth: { top: 2 }, borderSkipped: 'bottom', maxBarThickness: 34,
                })),
            },
            options: {
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', align: 'start' },
                    tooltip: { itemSort: (a, b) => b.datasetIndex - a.datasetIndex,
                        footer: (items) => 'Total: ' + fmt.format(items.reduce((s, it) => s + it.parsed.y, 0)) },
                },
                scales: axes({ stacked: true }),
            },
        });
        tables.chartCategoryMonthly = {
            head: ['Month'].concat(m.by_category.map((c) => c.label), ['Total']),
            rows: m.labels.map((l, i) => [l].concat(m.by_category.map((c) => c.data[i]), [m.filed[i]])),
        };
    }

    function categoryChart(d) {
        const cats = d.categories;
        draw('chartCategory', {
            type: 'bar',
            data: {
                labels: cats.map((c) => c.label),
                datasets: [{
                    label: 'Reports', data: cats.map((c) => c.count),
                    backgroundColor: cats.map((c) => CATEGORY_COLORS[c.key]),
                    borderRadius: 4, borderSkipped: 'start', maxBarThickness: 26,
                }],
            },
            options: {
                indexAxis: 'y',
                layout: { padding: { right: 44 } },
                plugins: { legend: { display: false }, barValueLabels: { enabled: true } },
                scales: axes({ horizontal: true }),
            },
        });
        tables.chartCategory = { head: ['Category', 'Reports', 'Resolved'], rows: cats.map((c) => [c.label, c.count, c.resolved]) };
    }

    function divisionChart(d, stackedByStatus) {
        const divs = d.divisions;
        if (!divs.length) return;
        const datasets = stackedByStatus
            ? Object.keys(STATUS_LABELS).map((s) => ({
                label: STATUS_LABELS[s], data: divs.map((v) => v[s]), backgroundColor: STATUS_COLORS[s],
                borderColor: '#ffffff', borderWidth: { right: 2 }, borderSkipped: 'left', maxBarThickness: 26,
            }))
            : [{
                label: 'Reports', data: divs.map((v) => v.total), backgroundColor: '#257de0',
                borderRadius: 4, borderSkipped: 'start', maxBarThickness: 26,
            }];
        draw('chartDivision', {
            type: 'bar',
            data: { labels: divs.map((v) => v.division), datasets },
            options: {
                indexAxis: 'y',
                layout: { padding: { right: stackedByStatus ? 8 : 44 } },
                interaction: stackedByStatus ? { mode: 'index', intersect: false, axis: 'y' } : undefined,
                plugins: {
                    legend: { display: stackedByStatus, position: 'top', align: 'start' },
                    barValueLabels: { enabled: !stackedByStatus },
                },
                scales: axes({ horizontal: true, stacked: stackedByStatus }),
            },
        });
        tables.chartDivision = {
            head: ['Division', 'Total'].concat(Object.values(STATUS_LABELS)),
            rows: divs.map((v) => [v.division, v.total].concat(Object.keys(STATUS_LABELS).map((s) => v[s]))),
        };
    }

    function resolutionChart(d) {
        const cats = d.categories.filter((c) => c.avg_days !== null).sort((a, b) => b.avg_days - a.avg_days);
        draw('chartResolution', {
            type: 'bar',
            data: {
                labels: cats.map((c) => c.label),
                datasets: [{
                    label: 'Average days', data: cats.map((c) => c.avg_days),
                    backgroundColor: cats.map((c) => CATEGORY_COLORS[c.key]),
                    borderRadius: 4, borderSkipped: 'start', maxBarThickness: 26,
                }],
            },
            options: {
                indexAxis: 'y',
                layout: { padding: { right: 52 } },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (it) => ` ${it.parsed.x} days on average` } },
                    barValueLabels: { enabled: true, format: (v) => v + ' d' },
                },
                scales: (() => { const s = axes({ horizontal: true }); s.x.ticks.precision = undefined; return s; })(),
            },
        });
        tables.chartResolution = { head: ['Category', 'Average days to resolve', 'Resolved reports'], rows: cats.map((c) => [c.label, c.avg_days, c.resolved]) };
    }

    function heatmap(d) {
        const el = document.getElementById('heatmap');
        if (!el) return;
        const { days, grid } = d.heatmap;
        const max = Math.max(1, ...grid.flat());
        const step = (v) => (v === 0 ? -1 : Math.min(SEQ.length - 1, Math.floor((v / max) * SEQ.length)));
        let html = '<div class="hm-grid" style="--cols:24">';
        html += '<span></span>';
        for (let h = 0; h < 24; h++) html += `<span class="hm-hour">${h % 3 === 0 ? String(h).padStart(2, '0') : ''}</span>`;
        grid.forEach((row, di) => {
            html += `<span class="hm-day">${days[di]}</span>`;
            row.forEach((v, h) => {
                const s = step(v);
                const bg = s < 0 ? '#f3f4f6' : SEQ[s];
                const label = `${days[di]} ${String(h).padStart(2, '0')}:00–${String((h + 1) % 24).padStart(2, '0')}:00 · ${fmt.format(v)} report${v === 1 ? '' : 's'}`;
                html += `<span class="hm-cell" style="background:${bg}" title="${label}" data-tip="${label}"></span>`;
            });
        });
        html += '</div>';
        html += '<div class="hm-legend"><span>Fewer</span>' + SEQ.map((c) => `<i style="background:${c}"></i>`).join('') + `<span>More (max ${fmt.format(max)})</span></div>`;
        el.innerHTML = html;
        tables.heatmap = {
            head: ['Day'].concat([...Array(24).keys()].map((h) => String(h).padStart(2, '0'))),
            rows: grid.map((row, i) => [days[i]].concat(row)),
        };
    }

    // ---- KPI tiles ---------------------------------------------------------------------
    function kpis(d) {
        const s = d.summary;
        const set = (key, text) => root.querySelectorAll(`[data-kpi="${key}"]`).forEach((n) => { n.textContent = text; });
        set('total', fmt.format(s.total));
        set('pending', fmt.format(s.pending));
        set('in_progress', fmt.format(s.in_progress));
        set('resolved', fmt.format(s.resolved));
        set('resolution_rate', s.resolution_rate + '%');
        set('avg_days', s.avg_days === null ? '—' : s.avg_days);
        set('this_month', fmt.format(s.this_month));
        root.querySelectorAll('[data-kpi-note="period"]').forEach((n) => { n.textContent = `last ${d.months} months${d.division ? ', ' + d.division : ''}`; });
        root.querySelectorAll('[data-kpi-note="month_delta"]').forEach((n) => {
            const prev = s.last_month_to_date;
            if (!prev) { n.textContent = 'no reports at this point last month'; n.className = 'kpi-note'; return; }
            const pct = Math.round(((s.this_month - prev) / prev) * 100);
            const arrow = pct > 0 ? '▲' : pct < 0 ? '▼' : '■';
            n.textContent = `${arrow} ${Math.abs(pct)}% vs. same point last month`;
            n.className = 'kpi-note';
        });
    }

    // ---- Table views -------------------------------------------------------------------
    function renderTable(id) {
        const t = tables[id];
        const box = document.getElementById(id + '-table');
        if (!t || !box) return;
        const esc = (v) => String(v === null || v === undefined ? '—' : v).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        box.innerHTML = '<div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr>'
            + t.head.map((h) => `<th scope="col">${esc(h)}</th>`).join('') + '</tr></thead><tbody>'
            + t.rows.map((r) => '<tr>' + r.map((c, i) => (i === 0 ? `<th scope="row">${esc(c)}</th>` : `<td>${esc(typeof c === 'number' ? fmt.format(c) : c)}</td>`)).join('') + '</tr>').join('')
            + '</tbody></table></div>';
    }

    document.addEventListener('click', (ev) => {
        const btn = ev.target.closest('[data-table-toggle]');
        if (!btn) return;
        const id = btn.getAttribute('data-table-toggle');
        const box = document.getElementById(id + '-table');
        const visual = box.previousElementSibling;
        const show = box.hidden;
        if (show) renderTable(id);
        box.hidden = !show;
        visual.hidden = show;
        btn.setAttribute('aria-pressed', String(show));
        btn.innerHTML = show ? '<i class="bi bi-bar-chart"></i> Chart' : '<i class="bi bi-table"></i> Table';
    });

    // ---- Wiring ------------------------------------------------------------------------
    const stackedDivision = document.getElementById('chartDivision')?.dataset.stacked === 'status'
        || root.dataset.divisionStacked === 'status';

    function renderAll(d) {
        kpis(d);
        trendChart(d);
        categoryMonthlyChart(d);
        categoryChart(d);
        divisionChart(d, stackedDivision);
        resolutionChart(d);
        heatmap(d);
        Object.keys(tables).forEach((id) => {
            const box = document.getElementById(id + '-table');
            if (box && !box.hidden) renderTable(id);
        });
        const gen = root.querySelector('[data-generated]');
        if (gen && d.generated_at) gen.textContent = new Date(d.generated_at).toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' });
    }

    renderAll(JSON.parse(dataEl.textContent));

    const form = document.getElementById('statsFilters');
    if (form) {
        const status = form.querySelector('.filter-status');
        form.addEventListener('change', async () => {
            const params = new URLSearchParams(new FormData(form));
            [...params.keys()].forEach((k) => { if (!params.get(k)) params.delete(k); });
            status.textContent = 'Updating…';
            try {
                const res = await fetch(root.dataset.api + '?' + params.toString(), { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error(res.statusText);
                renderAll(await res.json());
                history.replaceState(null, '', '?' + params.toString());
                status.textContent = '';
            } catch (e) {
                status.textContent = 'Could not load the figures. Please try again.';
            }
        });
    }
})();
