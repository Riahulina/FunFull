/* ==========================================================================
   FUNFULL - helper JavaScript bersama (pelanggan, seller, admin)
   - ff.request(): fetch JSON dengan CSRF token Laravel
   - ff.cart: operasi keranjang di server (session)
   - notifikasi navbar & tombol favorit
   ========================================================================== */
(function () {
    'use strict';

    var token = function () {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    };

    function request(url, options) {
        options = options || {};
        var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token() };
        var body = options.body;
        if (body && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }
        return fetch(url, { method: options.method || 'GET', headers: headers, body: body, credentials: 'same-origin' })
            .then(function (res) {
                if (res.status === 401) { window.location.href = '/login'; throw new Error('Silakan masuk terlebih dahulu.'); }
                if (res.status === 419) { throw new Error('Sesi kedaluwarsa, muat ulang halaman.'); }
                return res.json().catch(function () { return {}; }).then(function (data) {
                    if (!res.ok) {
                        var msg = data.message || 'Terjadi kesalahan.';
                        if (data.errors) { var first = Object.values(data.errors)[0]; if (first && first[0]) msg = first[0]; }
                        var err = new Error(msg); err.data = data; err.status = res.status; throw err;
                    }
                    return data;
                });
            });
    }

    var rupiah = function (n) { return 'Rp' + Number(n || 0).toLocaleString('id-ID'); };

    var cart = {
        get: function () { return request('/keranjang/data'); },
        add: function (id, qty) { return request('/keranjang/items', { method: 'POST', body: { product_id: id, qty: qty || 1 } }); },
        set: function (id, qty) { return request('/keranjang/items/' + id, { method: 'PATCH', body: { qty: qty } }); },
        remove: function (id) { return request('/keranjang/items/' + id, { method: 'DELETE' }); }
    };

    function toast(msg, isError) {
        if (typeof window.funfullToast === 'function' && document.getElementById('dsToastWrap')) { window.funfullToast(msg); return; }
        var wrap = document.getElementById('fxFlash');
        if (!wrap) { wrap = document.createElement('div'); wrap.id = 'fxFlash'; wrap.className = 'fx-flash'; document.body.appendChild(wrap); }
        var el = document.createElement('div');
        el.className = 'fx-flash-item ' + (isError ? 'err' : 'ok');
        var span = document.createElement('span'); span.textContent = msg; el.appendChild(span);
        wrap.appendChild(el);
        setTimeout(function () { el.remove(); }, 3200);
    }

    window.ff = { request: request, cart: cart, rupiah: rupiah, toast: toast };

    document.addEventListener('DOMContentLoaded', function () {
        /* ---------- badge keranjang di navbar ---------- */
        document.addEventListener('ff:cart', function (e) {
            document.querySelectorAll('[data-cart-count]').forEach(function (el) {
                el.textContent = e.detail.count;
                el.hidden = !e.detail.count;
            });
        });

        /* ---------- tombol favorit (butuh login) ---------- */
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-favorite]');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();
            if (btn.dataset.auth !== '1') { window.location.href = '/login'; return; }
            request('/favorit/' + btn.dataset.favorite, { method: 'POST' }).then(function (res) {
                btn.classList.toggle('on', res.favorited);
                btn.setAttribute('aria-pressed', res.favorited ? 'true' : 'false');
                var card = btn.closest('[data-favorit]');
                if (card) card.setAttribute('data-favorit', res.favorited ? 'true' : 'false');
                document.dispatchEvent(new CustomEvent('ff:favorite', { detail: { button: btn, favorited: res.favorited } }));
                toast(res.favorited ? 'Ditambahkan ke favorit' : 'Dihapus dari favorit');
            }).catch(function (err) { toast(err.message, true); });
        });

        /* ---------- dropdown notifikasi ---------- */
        var nbtn = document.querySelector('[data-notif-toggle]');
        var panel = document.getElementById('fxNotifPanel');
        if (nbtn && panel) {
            var list = panel.querySelector('[data-notif-list]');
            var render = function (data) {
                list.replaceChildren();
                if (!data.items.length) {
                    var empty = document.createElement('div'); empty.className = 'fx-notif-empty'; empty.textContent = 'Belum ada notifikasi.'; list.appendChild(empty);
                }
                data.items.forEach(function (n) {
                    var a = document.createElement(n.url ? 'a' : 'div');
                    a.className = 'fx-notif-item' + (n.read ? '' : ' unread');
                    if (n.url) a.href = n.url;
                    var t = document.createElement('strong'); t.textContent = n.title; a.appendChild(t);
                    if (n.body) { var b = document.createElement('span'); b.textContent = n.body; a.appendChild(b); a.appendChild(document.createElement('br')); }
                    var s = document.createElement('small'); s.textContent = n.time; a.appendChild(s);
                    list.appendChild(a);
                });
                var dot = nbtn.querySelector('.notification-dot');
                if (dot) dot.hidden = !data.unread;
            };
            nbtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (nbtn.dataset.auth !== '1') { window.location.href = '/login'; return; }
                panel.hidden = !panel.hidden;
                if (!panel.hidden) request('/notifikasi').then(render).catch(function () {});
            });
            panel.querySelector('[data-notif-read]').addEventListener('click', function () {
                request('/notifikasi/baca', { method: 'POST' }).then(function () { return request('/notifikasi'); }).then(render);
            });
            document.addEventListener('click', function (e) { if (!panel.contains(e.target)) panel.hidden = true; });
        }

        /* ---------- countdown flash sale: <span data-countdown="ISO"> ---------- */
        var cds = document.querySelectorAll('[data-countdown]');
        if (cds.length) {
            var tick = function () {
                cds.forEach(function (el) {
                    var left = Math.max(0, Math.floor((new Date(el.dataset.countdown) - new Date()) / 1000));
                    var h = String(Math.floor(left / 3600)).padStart(2, '0');
                    var m = String(Math.floor(left % 3600 / 60)).padStart(2, '0');
                    var s = String(left % 60).padStart(2, '0');
                    var bs = el.querySelectorAll('b');
                    if (bs.length === 3) { bs[0].textContent = h; bs[1].textContent = m; bs[2].textContent = s; } else { el.textContent = h + ':' + m + ':' + s; }
                    if (left === 0 && !el.dataset.done) { el.dataset.done = '1'; var card = el.closest('[data-flash-card]'); if (card) card.style.opacity = '.5'; }
                });
            };
            tick();
            setInterval(tick, 1000);
        }

        /* ---------- tombol "tambah ke keranjang" generik: [data-add-cart="id"] ---------- */
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-add-cart]');
            if (!btn || btn.dataset.custom === '1') return;
            e.preventDefault();
            var qtyInput = btn.dataset.qtyFrom ? document.querySelector(btn.dataset.qtyFrom) : null;
            var qty = qtyInput ? parseInt(qtyInput.value || qtyInput.textContent, 10) || 1 : 1;
            btn.disabled = true;
            cart.add(btn.dataset.addCart, qty).then(function (res) {
                document.dispatchEvent(new CustomEvent('ff:cart', { detail: res }));
                btn.classList.remove('bump'); void btn.offsetWidth; btn.classList.add('bump');
                toast(res.message);
            }).catch(function (err) { toast(err.message, true); }).finally(function () { btn.disabled = false; });
        });
    });
})();
