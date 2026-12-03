/* ==========================================================================
   FUNFULL - Panel Admin
   Data & tindakan berasal dari server: GET /admin/api/{modul}, POST /admin/api/{modul}/{id}/aksi.
   Otorisasi & validasi ditegakkan backend (AdminApiController), bukan di sini.
   ========================================================================== */
(() => {
    'use strict';
    const root = document.getElementById('ff-admin-app');
    if (!root) return;

    const module = root.dataset.module;
    const actor = root.dataset.admin || 'Admin';
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = (v) => 'Rp' + Number(v || 0).toLocaleString('id-ID');
    const toast = (t) => (window.funfullToast ? window.funfullToast(t) : alert(t));
    const api = (path, opts) => window.ff.request('/admin/api/' + path, opts);

    const DANGER = ['Nonaktif', 'Ditangguhkan', 'Disembunyikan', 'Ditolak'];
    const btn = (text, attr = '', cls = '') => `<button type="button" class="fa-btn ${cls}" ${attr}>${esc(text)}</button>`;
    const badge = (s) => `<span class="fa-pill ${['Aktif', 'Tayang', 'Selesai', 'Refund disetujui'].includes(s) ? 'good' : ['Nonaktif', 'Ditangguhkan', 'Disembunyikan', 'Ditolak', 'Refund ditolak'].includes(s) ? 'bad' : ''}">${esc(s)}</span>`;
    const card = (title, sub, html) => `<section class="fa-card"><h3>${esc(title)}</h3><div class="fa-muted">${esc(sub)}</div>${html}</section>`;
    const stat = (label, v, sub = '') => `<div class="fa-card fa-stat"><span class="fa-muted">${esc(label)}</span><strong>${esc(v)}</strong>${sub ? `<small>${esc(sub)}</small>` : ''}</div>`;
    const bars = (data, green = false) => `<div class="fa-bars ${green ? 'green' : ''}" role="img" aria-label="${esc(data.map((x) => x.label + ': ' + x.value).join(', '))}">${data.map((x) => `<div class="fa-bar"><b>${x.value}</b><div class="fa-track"><span style="height:${(x.value / Math.max(1, ...data.map((d) => d.value))) * 100}%"></span></div><span>${esc(x.label)}</span></div>`).join('')}</div>`;
    const loading = () => { root.innerHTML = '<section class="fa-card"><div class="fa-muted">Memuat data…</div></section>'; };
    const failed = (err) => { root.innerHTML = `<section class="fa-card"><h3>Gagal memuat data</h3><div class="fa-muted">${esc(err.message)}</div>${btn('Coba lagi', 'data-reload', 'primary')}</section>`; };

    const defs = {
        pelanggan: { label: 'Pelanggan', columns: [['id', 'ID'], ['nama', 'Nama'], ['email', 'Email'], ['tanggal', 'Terdaftar'], ['pesanan', 'Pesanan'], ['status', 'Status']] },
        seller: { label: 'Seller', columns: [['nama', 'Nama toko'], ['pemilik', 'Pemilik'], ['kategori', 'Kategori'], ['email', 'Email'], ['tanggal', 'Terdaftar'], ['status', 'Status']] },
        produk: { label: 'Produk', columns: [['nama', 'Produk'], ['toko', 'Toko'], ['kategori', 'Kategori'], ['harga', 'Harga jual'], ['status', 'Status']] },
        pengaduan: { label: 'Pengaduan', columns: [['id', 'Kode'], ['judul', 'Pengaduan'], ['nama', 'Pelapor'], ['toko', 'Toko'], ['refund', 'Pengajuan refund'], ['status', 'Status']] },
        ulasan: { label: 'Ulasan', columns: [['jenis', 'Jenis'], ['nama', 'Pengulas'], ['toko', 'Toko'], ['rating', 'Rating'], ['komentar', 'Komentar'], ['status', 'Status']] },
        aktivitas: { label: 'Log aktivitas', columns: [['tanggal', 'Waktu'], ['aktor', 'Pengguna'], ['peran', 'Peran'], ['jenis', 'Tindakan'], ['target', 'Target'], ['detail', 'Keterangan']] },
    };
    const labels = {
        nama: 'Nama', email: 'Email', telepon: 'Telepon', tanggal: 'Tanggal', status: 'Status', toko: 'Toko', kategori: 'Kategori',
        harga: 'Harga jual', laporan: 'Laporan', peringatan: 'Peringatan terakhir', profil: 'Profil publik', bukti: 'Isi pengaduan',
        lampiran: 'Lampiran', refund: 'Nominal refund', asal: 'Jenis pelapor', judul: 'Judul', komentar: 'Komentar', alasan: 'Alasan laporan',
        rating: 'Rating', pemilik: 'Pemilik', alamat: 'Alamat', produkCount: 'Jumlah produk', alasanStatus: 'Catatan status',
        pesanan: 'Pesanan', login: 'Login terakhir', ketersediaan: 'Ketersediaan', tautan: 'Halaman publik', tanggapan: 'Tanggapan Seller',
        tanggapanAdmin: 'Tanggapan Admin', refundStatus: 'Pengembalian dana',
        jenis: 'Jenis', produk: 'Menu / judul', balasan: 'Balasan toko', aktor: 'Pengguna', peran: 'Peran', target: 'Target', detail: 'Keterangan', ip: 'Alamat IP',
    };

    let rows = [];
    let query = '';
    let filter = '';
    let page = 1;
    let period = 7;
    const size = 8;
    const statusKey = module === 'aktivitas' ? 'jenis' : 'status';

    function field(r, k) {
        if (k === 'status') return badge(r[k]);
        if (k === 'harga' || k === 'refund') return money(r[k]);
        if (k === 'nama' && r.foto) return `<img class="fa-thumb" src="${esc(r.foto)}" alt="" onerror="this.hidden=true">${esc(r[k])}`;
        if (k === 'rating') return '★ ' + esc(r[k]) + '/5';
        if ((k === 'lampiran' || k === 'tautan') && r[k]) return `<a href="${esc(r[k])}" target="_blank" rel="noopener">Buka</a>`;
        if (k === 'komentar' && String(r[k]).length > 60) return esc(String(r[k]).slice(0, 60)) + '…';
        return esc(r[k]);
    }

    // ---------------------------------------------------------------- LISTING
    function table() {
        const def = defs[module];
        const q = query.toLowerCase();
        const filtered = rows.filter((r) => (!filter || r[statusKey] === filter) && Object.entries(r).filter(([k]) => k !== 'actions').map(([, v]) => v).join(' ').toLowerCase().includes(q));
        const max = Math.max(1, Math.ceil(filtered.length / size));
        page = Math.min(page, max);
        const visible = filtered.slice((page - 1) * size, page * size);
        root.querySelector('#fa-results').innerHTML = `<div class="fa-table-wrap"><table class="fa-table"><thead><tr>${def.columns.map((c) => `<th>${esc(c[1])}</th>`).join('')}<th>Aksi</th></tr></thead><tbody>${visible.map((r) => `<tr>${def.columns.map((c) => `<td>${field(r, c[0])}</td>`).join('')}<td>${btn('Lihat detail', `data-detail="${esc(r.id)}"`)}</td></tr>`).join('') || `<tr><td colspan="${def.columns.length + 1}" class="fa-empty">Tidak ada data sesuai filter.</td></tr>`}</tbody></table></div><div class="fa-pagination"><span class="fa-muted">${filtered.length} data · Halaman ${page} dari ${max}</span><div class="fa-actions">${btn('Sebelumnya', `data-page="-1" ${page === 1 ? 'disabled' : ''}`)}${btn('Berikutnya', `data-page="1" ${page === max ? 'disabled' : ''}`)}</div></div>`;
    }

    function listing() {
        const def = defs[module];
        const statuses = [...new Set(rows.map((r) => r[statusKey]))];
        root.innerHTML = `<div class="fa-grid">${stat('Total ' + def.label, rows.length)}${statuses.slice(0, 3).map((s) => stat(s, rows.filter((r) => r[statusKey] === s).length)).join('')}</div>` +
            card('Daftar ' + def.label, module === 'aktivitas' ? 'Audit aktivitas seluruh pengguna (login, transaksi, moderasi, pengaturan).' : 'Gunakan pencarian dan filter untuk meninjau data.',
                `<div class="fa-toolbar"><input id="fa-search" placeholder="Cari ${esc(def.label.toLowerCase())}…" aria-label="Pencarian"><select id="fa-filter" aria-label="Filter status"><option value="">Semua ${statusKey === 'jenis' ? 'tindakan' : 'status'}</option>${statuses.map((s) => `<option>${esc(s)}</option>`).join('')}</select>${btn('Muat ulang', 'data-reload')}</div><div id="fa-results"></div>`);
        root.querySelector('#fa-search').value = query;
        root.querySelector('#fa-filter').value = filter;
        root.querySelector('#fa-search').addEventListener('input', (e) => { query = e.target.value; page = 1; table(); });
        root.querySelector('#fa-filter').addEventListener('change', (e) => { filter = e.target.value; page = 1; table(); });
        table();
    }

    function dialog(html) {
        const old = document.getElementById('fa-dialog');
        if (old) old.remove();
        const d = document.createElement('dialog');
        d.id = 'fa-dialog';
        d.className = 'fa-dialog';
        d.innerHTML = html + `<div class="fa-actions" style="margin-top:16px">${btn('Tutup', 'data-close')}</div>`;
        root.append(d);
        d.showModal();
        return d;
    }

    function detail(id) {
        const r = rows.find((x) => x.id === id);
        if (!r) return;
        const hidden = ['foto', 'actions'];
        dialog(`<h2>Detail ${esc(defs[module].label)}</h2>${r.foto ? `<img class="fa-thumb" style="width:150px;height:100px" src="${esc(r.foto)}" alt="Foto produk" onerror="this.hidden=true">` : ''}<dl class="fa-detail">${Object.entries(r).filter(([k]) => !hidden.includes(k)).map(([k]) => `<dt>${esc(labels[k] || k)}</dt><dd>${k === 'komentar' || k === 'bukti' ? esc(r[k]) : field(r, k)}</dd>`).join('')}</dl><div class="fa-actions">${(r.actions || []).map(([label, value]) => btn(label, `data-action="${esc(value)}" data-id="${esc(id)}"`, DANGER.includes(value) ? 'danger' : 'primary')).join('')}</div>${module === 'pengaduan' && r.refund > 0 ? '<p class="fa-muted" style="margin-top:10px">Keputusan refund diambil oleh Seller. Admin hanya memantau.</p>' : ''}${module === 'pengaduan' && r.actions && r.actions.length ? '<p class="fa-muted" style="margin-top:10px">Alasan tindakan disimpan sebagai tanggapan Admin dan dikirim ke pelapor.</p>' : ''}`);
    }

    function confirmAction(id, value, label) {
        dialog(`<h2>${esc(label)}</h2><p>Konfirmasi tindakan untuk ${esc(id)}. Perubahan disimpan ke server dan tercatat di log aktivitas.</p><label class="fa-form">Alasan tindakan<textarea id="fa-reason" placeholder="Masukkan alasan tindakan (akan dikirim ke pengguna terkait)" required></textarea></label><div class="fa-actions" style="margin-top:14px">${btn('Konfirmasi', `data-confirm="${esc(value)}" data-id="${esc(id)}"`, DANGER.includes(value) ? 'danger' : 'primary')}</div>`);
    }

    // ---------------------------------------------------------------- DASHBOARD
    function dashboard(d) {
        root.innerHTML = `<div class="fa-hero"><div><div class="fa-tag">Pusat pengawasan marketplace</div><h2>Selamat datang, ${esc(actor)}!</h2><p>Pantau perkembangan pelanggan, mitra toko dan aktivitas Funfull.</p></div><span>${esc(new Date().toLocaleDateString('id-ID', { dateStyle: 'long' }))}</span></div>` +
            `<div class="fa-grid">${stat('Pelanggan terdaftar', d.stats.pelanggan)}${stat('Seller terdaftar', d.stats.seller, d.stats.sellerAktif + ' toko aktif')}${stat('Produk dipublikasikan', d.stats.produk)}${stat('Transaksi platform', d.stats.transaksi, d.platformRating ? 'Rating platform ★ ' + d.platformRating : '')}</div>` +
            `<div class="fa-two">${card('Pertumbuhan pengguna', 'Pelanggan dan Seller baru · 7 hari', bars(d.growth))}${card('Aktivitas transaksi', 'Jumlah transaksi platform · 7 hari', bars(d.transactions, true))}</div>` +
            `<div class="fa-two">${card('Perlu ditinjau', 'Akses cepat pekerjaan pengawasan', `<div class="fa-list">${d.links.map(([n, v, u]) => `<a href="${u}"><span>${esc(n)}</span><b>${v} ›</b></a>`).join('')}</div>`)}${card('Aktivitas terbaru', 'Riwayat aktivitas pengguna', `<div class="fa-list">${d.recent.map(([n, t]) => `<div><span>${esc(n)}</span><small>${esc(t)}</small></div>`).join('') || '<div><span class="fa-muted">Belum ada aktivitas.</span></div>'}</div><p style="margin-top:10px"><a href="/admin/aktivitas">Lihat semua log ›</a></p>`)}</div>`;
    }

    // ---------------------------------------------------------------- LAPORAN
    function report(d) {
        const list = (a) => `<div class="fa-list">${a.map(([n, v]) => `<div><span>${esc(n)}</span><b>${v} transaksi</b></div>`).join('') || '<div><span class="fa-muted">Belum ada data.</span></div>'}</div>`;
        root.innerHTML = `<div class="fa-toolbar"><select id="fa-period" aria-label="Periode"><option value="7">7 hari terakhir</option><option value="14">14 hari terakhir</option><option value="30">30 hari terakhir</option></select><a class="fa-btn primary" href="/admin/laporan/export?period=${period}">Ekspor CSV</a><a class="fa-btn" href="/admin/ringkasan">Ringkasan Platform</a><a class="fa-btn" href="/admin/pesanan">Semua Transaksi</a></div>` +
            `<div class="fa-grid">${stat('Pelanggan baru', d.stats.pelanggan)}${stat('Seller baru', d.stats.seller)}${stat('Transaksi', d.stats.transaksi)}${stat('Nilai transaksi', money(d.stats.nilai))}</div>` +
            `<div class="fa-two">${card('Pertumbuhan pelanggan', 'Pendaftaran per hari', bars(d.customers))}${card('Pertumbuhan Seller', 'Pendaftaran per hari', bars(d.sellers, true))}</div>` +
            card('Transaksi platform', 'Jumlah transaksi per hari (tanpa pesanan batal)', bars(d.transactions)) +
            `<div class="fa-two">${card('Kategori paling diminati', 'Berdasarkan jumlah transaksi', list(d.categories))}${card('Toko terpopuler', 'Berdasarkan transaksi melalui Funfull', list(d.stores))}</div>`;
        root.querySelector('#fa-period').value = String(period);
        root.querySelector('#fa-period').onchange = (e) => { period = Number(e.target.value); load(); };
    }

    // ---------------------------------------------------------------- PENGATURAN
    function settings(s) {
        const input = (k, l, type = 'text', extra = '') => `<label>${l}<input name="${k}" type="${type}" value="${esc(s[k])}" ${extra}></label>`;
        const area = (k, l) => `<label>${l}<textarea name="${k}">${esc(s[k])}</textarea></label>`;
        root.innerHTML = `<form id="fa-settings" class="fa-form"><div class="fa-two">${card('Identitas platform', 'Informasi umum dan bantuan', `<div class="fa-form">${input('nama', 'Nama platform', 'text', 'required')}${area('deskripsi', 'Deskripsi platform')}${input('email', 'Email layanan bantuan', 'email', 'required')}${input('telepon', 'Nomor layanan bantuan', 'tel')}${input('biaya_layanan', 'Biaya layanan per pesanan (Rp)', 'number', 'min="0" required')}${input('batas_bayar_menit', 'Batas waktu pembayaran online (menit, 0 = tanpa batas)', 'number', 'min="0" required')}<label>Logo (PNG/JPG/WebP, maks 500 KB)<input id="fa-logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"><img id="fa-logo-preview" ${s.logo ? `src="${esc(s.logo)}"` : 'hidden'} alt="Pratinjau logo" style="max-height:60px"></label></div>`)}${card('Profil Admin', 'Informasi profil administrator', `<div class="fa-form">${input('profil', 'Nama Admin', 'text', 'required')}${input('emailAdmin', 'Email kontak Admin', 'email')}<p class="fa-muted">Perubahan profil tidak mengubah kredensial login.</p></div>`)}</div>${card('Media sosial', 'Tautan ikon di footer (kosongkan untuk menyembunyikan)', `<div class="fa-form">${input('instagram', 'Instagram (URL)', 'url')}${input('facebook', 'Facebook (URL)', 'url')}${input('tiktok', 'TikTok (URL)', 'url')}</div>`)}${card('Kebijakan platform', 'Kelola informasi kebijakan platform.', `<div class="fa-form">${area('syarat', 'Syarat dan ketentuan')}${area('privasi', 'Kebijakan privasi')}</div>`)}<div class="fa-actions"><button class="fa-btn primary" type="submit">Simpan perubahan</button></div></form>`;
        root.querySelector('#fa-logo').onchange = (e) => {
            const f = e.target.files[0];
            if (!f) return;
            if (f.size > 500000 || !['image/png', 'image/jpeg', 'image/webp'].includes(f.type)) { toast('Pilih PNG/JPG/WebP maksimal 500 KB.'); e.target.value = ''; return; }
            const img = root.querySelector('#fa-logo-preview');
            img.src = URL.createObjectURL(f);
            img.hidden = false;
        };
        root.querySelector('#fa-settings').onsubmit = (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            if (!root.querySelector('#fa-logo').files.length) fd.delete('logo');
            const b = e.target.querySelector('[type=submit]');
            b.disabled = true;
            window.ff.request('/admin/api/pengaturan', { method: 'POST', body: fd })
                .then((res) => { toast(res.message); settings(res); })
                .catch((err) => { toast(err.message); b.disabled = false; });
        };
    }

    // ---------------------------------------------------------------- LOAD
    function load() {
        loading();
        const path = module === 'laporan' ? 'laporan?period=' + period : module;
        api(path).then((d) => {
            if (module === 'dashboard') dashboard(d);
            else if (module === 'laporan') report(d);
            else if (module === 'pengaturan') settings(d);
            else { rows = d.rows; listing(); }
        }).catch(failed);
    }

    root.addEventListener('click', (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        const d = b.dataset;
        if ('close' in d) { const dlg = b.closest('dialog'); dlg.close(); dlg.remove(); }
        else if ('reload' in d) load();
        else if (d.detail) detail(d.detail);
        else if (d.page) { page += Number(d.page); table(); }
        else if (d.action) confirmAction(d.id, d.action, b.textContent);
        else if (d.confirm) {
            const reason = root.querySelector('#fa-reason').value.trim();
            if (!reason) { toast('Isi alasan tindakan terlebih dahulu.'); return; }
            b.disabled = true;
            api(module + '/' + encodeURIComponent(d.id) + '/aksi', { method: 'POST', body: { action: d.confirm, reason } })
                .then((res) => {
                    const dlg = b.closest('dialog'); dlg.close(); dlg.remove();
                    toast(res.message);
                    filter = '';
                    return api(module).then((data) => { rows = data.rows; listing(); });
                })
                .catch((err) => { toast(err.message); b.disabled = false; });
        }
    });

    load();
})();
