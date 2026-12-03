/* Mengirim kata kunci pencarian Katalog ke server (setelah berhenti mengetik 1,2 detik) untuk Analitik Pengunjung. */
(function () {
    var input = document.getElementById('mnSearch');
    if (!input || !window.fetch) return;

    var timer = null, last = '';
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            var q = input.value.trim().toLowerCase();
            if (q.length < 2 || q === last) return;
            last = q;
            fetch('/track/search', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ keyword: q }),
                credentials: 'same-origin',
                keepalive: true
            }).catch(function () {});
        }, 1200);
    });
})();
