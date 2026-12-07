/* Form pembelian (barang masuk dari supplier). */
(function () {
    const D = window.DATA_BELI;
    const { rupiah, angka, qty } = window.TB;
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const st = { kat: null, hasil: [], sorot: 0, items: [] };
    let urut = 0;

    $('chip-kat').innerHTML = '<button type="button" class="aktif" data-id="">Semua</button>' +
        D.kategori.map((k) => `<button type="button" data-id="${k.id}">${esc(k.nama)}</button>`).join('');
    $('chip-kat').addEventListener('click', (e) => {
        const b = e.target.closest('button'); if (!b) return;
        $('chip-kat').querySelectorAll('button').forEach((x) => x.classList.toggle('aktif', x === b));
        st.kat = b.dataset.id ? Number(b.dataset.id) : null; cari();
    });

    const besar = (b) => b.satuan.filter((s) => s.isi > 1 && Number.isInteger(s.isi)).sort((a, c) => c.isi - a.isi)[0] || b.satuan.find((s) => s.isi === 1) || b.satuan[0];
    const label = (b, s) => (s.isi === 1 || s.nama === b.dasar ? s.nama : `${s.nama} (${qty(s.isi)} ${b.dasar})`);

    function cari() {
        const kata = $('cari').value.toLowerCase().replace(/,/g, '.').split(/\s+/).filter(Boolean);
        st.hasil = D.barang.filter((b) => (!st.kat || b.kategori_id === st.kat) &&
            kata.every((k) => `${b.nama} ${b.kode} ${b.merek || ''}`.toLowerCase().replace(/,/g, '.').includes(k))).slice(0, 80);
        st.sorot = 0; renderHasil();
    }
    function renderHasil() {
        $('hasil').innerHTML = st.hasil.map((b, i) => `<div class="brg ${i === st.sorot ? 'sorot' : ''}" data-i="${i}">
            <div><div class="nm">${esc(b.nama)}</div><div class="ket">${esc(b.kode)} · HPP ${rupiah(b.hpp)}/${esc(b.dasar)}</div></div>
            <div><div class="stk ${b.stok <= 0 ? 'habis' : ''}">stok ${qty(b.stok)} ${esc(b.dasar)}</div></div></div>`).join('') || '<div class="kosong">Tidak ditemukan.</div>';
    }
    $('cari').addEventListener('input', cari);
    $('cari').addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); st.sorot = Math.max(0, Math.min(st.hasil.length - 1, st.sorot + (e.key === 'ArrowDown' ? 1 : -1))); renderHasil(); }
        if (e.key === 'Enter') { e.preventDefault(); if (st.hasil[st.sorot]) tambah(st.hasil[st.sorot]); }
    });
    $('hasil').addEventListener('click', (e) => { const r = e.target.closest('.brg'); if (r) tambah(st.hasil[Number(r.dataset.i)]); });

    function tambah(b) {
        const s = besar(b);
        st.items.push({ key: ++urut, b, satuanId: s.id, qty: 1, harga: Math.round(b.hpp * s.isi) });
        render();
        document.querySelector(`[data-key="${urut}"] .in-qty`)?.select();
    }
    function render() {
        $('keranjang').innerHTML = st.items.length ? st.items.map((it) => {
            const s = it.b.satuan.find((x) => x.id === it.satuanId);
            return `<div class="item" data-key="${it.key}">
                <div class="atas"><div class="nm">${esc(it.b.nama)}</div><button type="button" class="hapus">×</button></div>
                <div class="bawah">
                    <input type="text" class="in-qty angka" value="${qty(it.qty)}" inputmode="decimal">
                    <select class="in-satuan">${it.b.satuan.map((x) => `<option value="${x.id}" ${x.id === it.satuanId ? 'selected' : ''}>${esc(label(it.b, x))}</option>`).join('')}</select>
                    <input type="text" class="in-harga angka" value="${rupiah(it.harga, false)}" title="Harga beli per satuan">
                    <div class="sub">${rupiah(it.qty * it.harga)}</div>
                </div>
                <div class="catatan-item redup">masuk stok +${qty(it.qty * s.isi)} ${esc(it.b.dasar)}</div></div>`;
        }).join('') : '<div class="kosong">Pilih barang yang datang dari supplier.</div>';
        hitung();
    }
    const item = (el) => st.items.find((it) => it.key === Number(el.closest('.item').dataset.key));
    $('keranjang').addEventListener('click', (e) => { if (e.target.closest('.hapus')) { const it = item(e.target); st.items = st.items.filter((x) => x !== it); render(); } });
    $('keranjang').addEventListener('change', (e) => {
        const it = item(e.target);
        if (e.target.matches('.in-qty')) it.qty = angka(e.target.value);
        if (e.target.matches('.in-satuan')) { it.satuanId = Number(e.target.value); const s = it.b.satuan.find((x) => x.id === it.satuanId); it.harga = Math.round(it.b.hpp * s.isi); }
        if (e.target.matches('.in-harga')) it.harga = Math.round(angka(e.target.value));
        render();
    });

    function hitung() {
        const sub = st.items.reduce((a, it) => a + Math.round(it.qty * it.harga), 0);
        const total = sub - angka($('diskon').value) + angka($('angkut').value);
        $('subtotal').textContent = rupiah(sub); $('total').textContent = rupiah(total);
        $('wrap-jt').hidden = document.querySelector('input[name=bayar]:checked').value !== 'tempo';
    }
    function isiJatuhTempo() {
        const d = new Date($('tanggal').value || Date.now());
        d.setDate(d.getDate() + Number($('supplier').selectedOptions[0].dataset.tempo || 30));
        $('jatuh_tempo').value = d.toISOString().slice(0, 10);
    }
    ['diskon', 'angkut'].forEach((id) => $(id).addEventListener('input', hitung));
    document.querySelectorAll('input[name=bayar]').forEach((r) => r.addEventListener('change', hitung));
    $('supplier').addEventListener('change', isiJatuhTempo);
    $('tanggal').addEventListener('change', isiJatuhTempo);

    $('btn-simpan').addEventListener('click', async () => {
        const err = $('pesan-error'); err.hidden = true;
        $('btn-simpan').disabled = true;
        const res = await fetch(D.url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({
                supplier_id: $('supplier').value, no_faktur: $('no_faktur').value, tanggal: $('tanggal').value,
                items: st.items.map((it) => ({ barang_satuan_id: it.satuanId, qty: it.qty, harga: it.harga })),
                diskon: angka($('diskon').value), ongkos_angkut: angka($('angkut').value),
                bayar: document.querySelector('input[name=bayar]:checked').value, jatuh_tempo: $('jatuh_tempo').value,
            }),
        });
        const json = await res.json().catch(() => ({}));
        if (res.ok && json.url) { window.location = json.url; return; }
        err.innerHTML = Object.values(json.errors || { e: [json.message || 'Gagal menyimpan.'] }).flat().map(esc).join('<br>');
        err.hidden = false; $('btn-simpan').disabled = false;
    });

    isiJatuhTempo(); cari(); render();
})();
