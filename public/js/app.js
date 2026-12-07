/* Fungsi bantu umum (tanpa build step). */
window.TB = (function () {
    const fmt = new Intl.NumberFormat('id-ID');

    function rupiah(n, prefix = true) {
        const s = fmt.format(Math.round(Number(n) || 0));
        return prefix ? 'Rp ' + s : s;
    }

    /** "1.250.000" | "2,5" => number */
    function angka(v) {
        if (typeof v === 'number') return v;
        let s = String(v || '').replace(/Rp|\s/g, '');
        if (s === '') return 0;
        s = s.replace(/\./g, '').replace(',', '.');
        const n = parseFloat(s);
        return isNaN(n) ? 0 : n;
    }

    /** 2.5 => "2,5" ; 1000 => "1.000" */
    function qty(n) {
        n = Number(n) || 0;
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(n);
    }

    function formatInputRupiah(el) {
        const pos = el.value.length - el.selectionStart;
        const n = angka(el.value);
        el.value = el.value.trim() === '' ? '' : fmt.format(Math.round(n));
        try { el.setSelectionRange(el.value.length - pos, el.value.length - pos); } catch (e) {}
    }

    document.addEventListener('input', function (e) {
        if (e.target.matches('[data-rupiah]')) formatInputRupiah(e.target);
    });

    document.addEventListener('click', function (e) {
        const tr = e.target.closest('tr[data-href]');
        if (tr && !e.target.closest('a,button,input,select,label,form')) {
            window.location = tr.dataset.href;
        }
        const burger = e.target.closest('.burger');
        if (burger) document.querySelector('.sidebar').classList.toggle('buka');
        else if (!e.target.closest('.sidebar')) document.querySelector('.sidebar')?.classList.remove('buka');
    });

    document.addEventListener('submit', function (e) {
        const pesan = e.target.dataset.konfirmasi;
        if (pesan && !confirm(pesan)) e.preventDefault();
    });

    document.querySelectorAll('[data-rupiah]').forEach(formatInputRupiah);

    return { rupiah, angka, qty };
})();
