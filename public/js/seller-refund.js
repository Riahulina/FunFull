/* Pengajuan refund Seller — data dari server (/seller/refund/data), keputusan via POST /seller/refund/{kode}.
   Tidak ada transfer dana: keputusan hanya dicatat sampai payment gateway terpasang. */
(() => {
    'use strict';
    const root = document.getElementById('seller-refund');
    if (!root) return;

    const $ = (id) => document.getElementById(id);
    const money = (n) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n);
    let rows = [];
    let selected = null;

    function load() {
        ff.request('/seller/refund/data').then((res) => { rows = res.rows; render(); }).catch((err) => window.funfullToast?.(err.message));
    }

    function render() {
        const q = $('refund-search').value.toLowerCase();
        const f = $('refund-filter').value;
        const body = $('refund-rows');
        body.replaceChildren();
        for (const r of rows.filter((r) => `${r.id} ${r.order} ${r.customer}`.toLowerCase().includes(q) && (!f || r.status === f))) {
            const tr = document.createElement('tr');
            for (const v of [r.id, r.order, r.customer, r.reason, r.amount ? money(r.amount) : '— (tanpa refund)', r.status]) {
                const td = document.createElement('td');
                td.textContent = v;
                tr.append(td);
            }
            const td = document.createElement('td');
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'ds-btn ds-btn-outline ds-btn-sm';
            b.textContent = 'Lihat Detail';
            b.onclick = () => detail(r);
            td.append(b);
            tr.append(td);
            body.append(tr);
        }
        if (!body.children.length) {
            const tr = body.insertRow();
            const td = tr.insertCell();
            td.colSpan = 7;
            td.textContent = 'Tidak ada pengajuan refund.';
        }
    }

    function detail(r) {
        selected = r;
        const info = $('refund-info');
        info.replaceChildren();
        for (const [k, v] of [['Kode', r.id], ['Tanggal', r.date], ['Pesanan', r.order], ['Pelanggan', r.customer], ['Alasan pengajuan', r.reason], ['Kronologi', r.description], ['Nominal', r.amount ? money(r.amount) : 'Tanpa refund'], ['Status', r.status], ...(r.refund_status ? [['Pengembalian dana', r.refund_status]] : []), ['Tanggapan Seller', r.response || '—']]) {
            const p = document.createElement('p');
            p.style.marginBottom = '10px';
            p.textContent = k + ': ' + v;
            info.append(p);
        }
        if (r.evidence) {
            const a = document.createElement('a');
            a.href = r.evidence; a.target = '_blank'; a.rel = 'noopener';
            a.textContent = 'Buka lampiran bukti';
            a.style.cssText = 'display:inline-block;margin-bottom:10px;font-weight:700;color:#F97316';
            info.append(a);
        }
        const open = r.status === 'Menunggu keputusan';
        $('refund-form').hidden = !open;
        // pengaduan tanpa nominal refund cukup ditandai selesai
        $('refund-form').querySelectorAll('button[value^="Refund"]').forEach((b) => { b.hidden = !r.amount; });
        $('refund-done').hidden = !!r.amount;
        $('refund-reason').value = '';
        $('refund-detail').showModal();
    }

    $('refund-form').onsubmit = (e) => {
        e.preventDefault();
        if (!selected) return;
        const alasan = $('refund-reason').value.trim();
        const status = e.submitter?.value;
        if (!alasan || !status) return;
        ff.request('/seller/refund/' + encodeURIComponent(selected.id), { method: 'POST', body: { status, alasan } })
            .then((res) => { $('refund-detail').close(); window.funfullToast?.(res.message); load(); })
            .catch((err) => window.funfullToast?.(err.message));
    };
    $('refund-close').onclick = () => $('refund-detail').close();
    $('refund-search').oninput = render;
    $('refund-filter').onchange = render;
    load();
})();
