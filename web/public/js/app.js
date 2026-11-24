/* Interaksi kecil SETIA (tanpa build). */
(function () {
    // baris tabel yang bisa diklik
    document.addEventListener('click', function (e) {
        var tr = e.target.closest('tr.link');
        if (tr && !e.target.closest('a,button,input,select')) { window.location = tr.dataset.href; }
    });
    // toast hilang setelah 10 detik
    var t = document.getElementById('toast');
    if (t) { setTimeout(function () { t.style.transition = 'opacity .3s'; t.style.opacity = 0; setTimeout(function () { t.remove(); }, 300); }, 10000); }
})();

var CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content;
function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
function money(v) { return '£ ' + Number(v).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

/** Autocomplete sederhana. render(item) -> html, onPick(item). */
function setiaAutocomplete(input, url, render, onPick) {
    var list = input.parentElement.querySelector('.ac-list'), timer = null, items = [], idx = -1;
    function close() { list.style.display = 'none'; idx = -1; }
    function show() {
        list.innerHTML = items.map(function (it, i) { return '<div data-i="' + i + '">' + render(it) + '</div>'; }).join('') || '<div class="muted">Tidak ditemukan</div>';
        list.style.display = 'block';
    }
    input.addEventListener('input', function () {
        clearTimeout(timer);
        var q = input.value.trim();
        if (q.length < 2 && !/^\d+$/.test(q)) { close(); return; }
        timer = setTimeout(function () {
            fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); }).then(function (d) { items = d; show(); });
        }, 180);
    });
    input.addEventListener('keydown', function (e) {
        if (list.style.display !== 'block') return;
        var nodes = list.querySelectorAll('[data-i]');
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault(); idx = Math.max(0, Math.min(nodes.length - 1, idx + (e.key === 'ArrowDown' ? 1 : -1)));
            nodes.forEach(function (n, i) { n.classList.toggle('on', i === idx); });
        } else if (e.key === 'Enter') { e.preventDefault(); if (idx >= 0) { onPick(items[idx]); close(); } }
        else if (e.key === 'Escape') close();
    });
    list.addEventListener('mousedown', function (e) {
        var d = e.target.closest('[data-i]'); if (d) { e.preventDefault(); onPick(items[+d.dataset.i]); close(); }
    });
    input.addEventListener('blur', function () { setTimeout(close, 150); });
}

/** Form invoice baru: pelanggan, baris produk, total, rekomendasi. */
function setiaInvoiceForm(cfg) {
    var tbody = document.querySelector('#items tbody'), empty = document.getElementById('items-empty');
    var cust = document.getElementById('cust'), custId = document.getElementById('customer_id'), info = document.getElementById('cust-info');
    var newCust = document.getElementById('new_customer'), countryField = document.getElementById('country-field');
    var n = 0, recTimer = null;

    function toggleNew() { var on = newCust.checked; countryField.style.display = on ? '' : 'none'; cust.disabled = on; if (on) { custId.value = ''; info.textContent = 'Pelanggan baru akan dibuat dengan ID berikutnya.'; } }
    newCust.addEventListener('change', toggleNew); toggleNew();

    setiaAutocomplete(cust, cfg.lookupCustomer,
        function (c) { return '#' + c.id + ' <small>' + esc(c.country) + (c.segment ? ' · ' + c.segment + ' · ' + c.urgency : '') + '</small>'; },
        function (c) { cust.value = c.id; custId.value = c.id; info.textContent = 'Pelanggan #' + c.id + ' · ' + c.country + (c.segment ? ' · saat ini ' + c.segment + ' · urgensi ' + c.urgency : ''); });
    cust.addEventListener('input', function () { custId.value = /^\d+$/.test(cust.value.trim()) ? cust.value.trim() : ''; });

    function recalc() {
        var total = 0;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            var q = Math.min(+tr.querySelector('.q').value || 0, Math.floor(cfg.cap.Quantity));
            var p = Math.min(+tr.querySelector('.p').value || 0, cfg.cap.Price);
            tr.querySelector('.sub').textContent = money(q * p); total += q * p;
        });
        document.getElementById('total').textContent = money(total);
        empty.style.display = tbody.children.length ? 'none' : '';
        clearTimeout(recTimer); recTimer = setTimeout(loadRecs, 250);
    }
    function addItem(p, qty) {
        var exists = Array.from(tbody.querySelectorAll('input.sc')).find(function (i) { return i.value === p.stock_code; });
        if (exists) { var q = exists.closest('tr').querySelector('.q'); q.value = +q.value + 1; recalc(); return; }
        var i = n++, tr = document.createElement('tr');
        tr.innerHTML = '<td><b class="strong">' + esc(p.description) + '</b><br><span class="caption">' + esc(p.stock_code) + '</span>' +
            '<input type="hidden" class="sc" name="items[' + i + '][stock_code]" value="' + esc(p.stock_code) + '">' +
            '<input type="hidden" class="ds" name="items[' + i + '][description]" value="' + esc(p.description) + '"></td>' +
            '<td class="num"><input class="input q" type="number" min="1" step="1" name="items[' + i + '][quantity]" value="' + (qty || 1) + '" style="width:80px;text-align:right"></td>' +
            '<td class="num"><input class="input p" type="number" min="0.01" step="0.01" name="items[' + i + '][unit_price]" value="' + (+p.unit_price || 1).toFixed(2) + '" style="width:96px;text-align:right"></td>' +
            '<td class="num sub"></td><td><button type="button" class="btn btn-ghost btn-sm" aria-label="hapus">×</button></td>';
        tr.querySelector('button').addEventListener('click', function () { tr.remove(); recalc(); });
        tr.querySelectorAll('input').forEach(function (x) { x.addEventListener('input', recalc); });
        tbody.appendChild(tr); recalc();
    }
    var prod = document.getElementById('prod');
    setiaAutocomplete(prod, cfg.lookupProduct,
        function (p) { return esc(p.description) + ' <small>' + esc(p.stock_code) + ' · ' + money(p.unit_price || 0) + '</small>'; },
        function (p) { addItem(p); prod.value = ''; });
    (cfg.old || []).forEach(function (o) { addItem({ stock_code: o.stock_code, description: o.description, unit_price: o.unit_price }, o.quantity); });

    function loadRecs() {
        var items = Array.from(tbody.querySelectorAll('input.ds')).map(function (i) { return i.value; });
        var box = document.getElementById('recs');
        if (!items.length) { box.innerHTML = '<p class="muted">Tambahkan produk untuk melihat rekomendasi dari association rules.</p>'; return; }
        fetch(cfg.recsUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify({ items: items }) })
            .then(function (r) { return r.json(); }).then(function (d) {
                if (!d.items || !d.items.length) { box.innerHTML = '<p class="muted">Belum ada rekomendasi.</p>'; return; }
                box.innerHTML = d.items.map(function (r) {
                    return '<div class="cart-item"><span><b class="strong">' + esc(r.product) + '</b><br><span class="caption">' +
                        (r.source === 'association_rule' ? 'lift ' + r.lift.toFixed(1) + '× · karena ' + esc(r.because_of.join(' + ')) : 'produk terlaris') + '</span></span>' +
                        '<button type="button" class="btn btn-secondary btn-sm" data-p="' + esc(r.product) + '">Tambah</button></div>';
                }).join('') + (d.source === 'db' ? '<p class="caption" style="margin-top:8px">Cadangan DB: ML service offline.</p>' : '');
                box.querySelectorAll('[data-p]').forEach(function (b) {
                    b.addEventListener('click', function () {
                        fetch(cfg.lookupProduct + '?q=' + encodeURIComponent(b.dataset.p), { headers: { Accept: 'application/json' } })
                            .then(function (r) { return r.json(); }).then(function (ps) {
                                var p = ps.find(function (x) { return x.description === b.dataset.p; }) || ps[0];
                                if (p) addItem(p);
                            });
                    });
                });
            });
    }
    document.getElementById('invoice-form').addEventListener('submit', function () {
        var b = document.getElementById('save-btn'); b.disabled = true; b.textContent = 'Menyimpan & menghitung ulang…';
    });
    recalc();
}

/** Keranjang di halaman Rekomendasi. */
function setiaCartForm() {
    var prod = document.getElementById('prod'), cart = document.getElementById('cart');
    function bind(row) { row.querySelector('[data-remove]').addEventListener('click', function () { row.remove(); }); }
    cart.querySelectorAll('.cart-item').forEach(bind);
    setiaAutocomplete(prod, prod.dataset.lookup, function (p) { return esc(p.description) + ' <small>' + esc(p.stock_code) + '</small>'; },
        function (p) {
            var row = document.createElement('div'); row.className = 'cart-item';
            row.innerHTML = '<span>' + esc(p.description) + '</span><input type="hidden" name="items[]" value="' + esc(p.description) + '"><button type="button" class="btn btn-ghost btn-sm" data-remove>Hapus</button>';
            cart.appendChild(row); bind(row); prod.value = '';
        });
}

var SETIA_CHART = { font: { family: 'Poppins', size: 12 }, color: '#667085', grid: '#ECEEF2' };
function setiaBaseOptions() {
    Chart.defaults.font.family = SETIA_CHART.font.family; Chart.defaults.font.size = 12; Chart.defaults.color = SETIA_CHART.color;
    return { responsive: true, maintainAspectRatio: false, animation: { duration: 300 }, plugins: { legend: { display: false } } };
}

/** Riwayat peluang churn satu pelanggan. */
function setiaHistoryChart(id, data) {
    var o = setiaBaseOptions();
    o.scales = { y: { min: 0, max: 100, ticks: { callback: function (v) { return v + ' %'; } }, grid: { color: SETIA_CHART.grid } }, x: { grid: { display: false } } };
    o.plugins.tooltip = { callbacks: { label: function (c) { return 'Peluang churn ' + c.parsed.y.toLocaleString('id-ID') + ' %'; } } };
    new Chart(document.getElementById(id), {
        type: 'line', options: o,
        data: { labels: data.map(function (d) { return d.t; }), datasets: [{ data: data.map(function (d) { return d.p; }), borderColor: '#2350BD', backgroundColor: '#2350BD', pointRadius: 3, tension: 0 }] }
    });
}

/** Porsi pelanggan vs pendapatan per segmen (bar horizontal berpasangan, label langsung). */
function setiaShareChart(id, rows) {
    var o = setiaBaseOptions();
    o.indexAxis = 'y';
    o.plugins.legend = { display: true, position: 'top', align: 'end', labels: { boxWidth: 12, boxHeight: 12 } };
    o.scales = { x: { min: 0, max: 100, ticks: { callback: function (v) { return v + ' %'; } }, grid: { color: SETIA_CHART.grid } }, y: { grid: { display: false } } };
    o.plugins.tooltip = { callbacks: { label: function (c) { return c.dataset.label + ': ' + c.parsed.x.toLocaleString('id-ID') + ' %'; } } };
    var labelPlugin = { id: 'vals', afterDatasetsDraw: function (ch) {
        var ctx = ch.ctx; ctx.save(); ctx.font = '500 12px Poppins'; ctx.fillStyle = '#3A4354'; ctx.textBaseline = 'middle';
        ch.data.datasets.forEach(function (ds, i) { ch.getDatasetMeta(i).data.forEach(function (bar, j) { ctx.fillText(ds.data[j].toLocaleString('id-ID') + ' %', bar.x + 6, bar.y); }); });
        ctx.restore();
    } };
    new Chart(document.getElementById(id), {
        type: 'bar', options: o, plugins: [labelPlugin],
        data: { labels: rows.map(function (r) { return r.code; }), datasets: [
            { label: 'Porsi pelanggan', data: rows.map(function (r) { return r.cust; }), backgroundColor: '#C5CBD5', barPercentage: .8, categoryPercentage: .7 },
            { label: 'Porsi pendapatan', data: rows.map(function (r) { return r.rev; }), backgroundColor: rows.map(function (r) { return r.color; }), barPercentage: .8, categoryPercentage: .7 }
        ] }
    });
}
