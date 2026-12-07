/* Layar kasir toko bangunan. Data awal dari window.DATA_KASIR. */
(function () {
    const D = window.DATA_KASIR;
    const { rupiah, angka, qty } = window.TB;
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const barangById = new Map(D.barang.map((b) => [b.id, b]));
    const pelangganById = new Map(D.pelanggan.map((p) => [p.id, p]));

    const st = {
        kategoriBarang: null,
        sorot: 0,
        hasil: [],
        pelanggan: null,
        kategori: 'umum',
        items: [], // {key, barang, satuanId, qty, harga, manual}
    };

    // ------------------------------------------------------------ pencarian barang
    const chip = $('chip-kat');
    chip.innerHTML = '<button type="button" class="aktif" data-id="">Semua</button>' +
        D.kategori.map((k) => `<button type="button" data-id="${k.id}">${esc(k.nama)}</button>`).join('');
    chip.addEventListener('click', (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        chip.querySelectorAll('button').forEach((x) => x.classList.toggle('aktif', x === b));
        st.kategoriBarang = b.dataset.id ? Number(b.dataset.id) : null;
        cari();
        $('cari').focus();
    });

    function satuanUtama(b) {
        return b.satuan.find((s) => s.utama) || b.satuan[0];
    }

    function labelSatuan(b, s) {
        return s.isi === 1 || s.nama === b.dasar ? s.nama : `${s.nama} (${qty(s.isi)} ${b.dasar})`;
    }

    function cari() {
        const kata = $('cari').value.toLowerCase().replace(/,/g, '.').split(/\s+/).filter(Boolean);
        st.hasil = D.barang.filter((b) => {
            if (st.kategoriBarang && b.kategori_id !== st.kategoriBarang) return false;
            const teks = `${b.nama} ${b.kode} ${b.merek || ''} ${b.kategori}`.toLowerCase().replace(/,/g, '.');
            return kata.every((k) => teks.includes(k));
        }).slice(0, 80);
        st.sorot = 0;
        renderHasil();
    }

    function renderHasil() {
        const el = $('hasil');
        if (!st.hasil.length) {
            el.innerHTML = '<div class="kosong">Barang tidak ditemukan.</div>';
            return;
        }
        el.innerHTML = st.hasil.map((b, i) => {
            const s = satuanUtama(b);
            const kelas = b.tersedia <= 0 ? 'habis' : (b.tersedia < s.isi * 5 ? 'tipis' : '');
            return `<div class="brg ${i === st.sorot ? 'sorot' : ''}" data-i="${i}">
                <div><div class="nm">${esc(b.nama)}</div>
                    <div class="ket">${esc(b.kode)}${b.merek ? ' · ' + esc(b.merek) : ''}${b.ket ? ' · ' + esc(b.ket) : ''}</div></div>
                <div><div class="hrg">${rupiah(s.harga[st.kategori])}<small class="redup">/${esc(s.nama)}</small></div>
                    <div class="stk ${kelas}">stok ${qty(b.tersedia)} ${esc(b.dasar)}</div></div>
            </div>`;
        }).join('');
    }

    $('hasil').addEventListener('click', (e) => {
        const row = e.target.closest('.brg');
        if (row) tambah(st.hasil[Number(row.dataset.i)]);
    });
    $('cari').addEventListener('input', cari);
    $('cari').addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            st.sorot = Math.max(0, Math.min(st.hasil.length - 1, st.sorot + (e.key === 'ArrowDown' ? 1 : -1)));
            renderHasil();
            $('hasil').querySelector('.sorot')?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (st.hasil[st.sorot]) tambah(st.hasil[st.sorot]);
        }
    });

    // ------------------------------------------------------------ keranjang
    let urut = 0;
    function tambah(b, satuanId = null, jumlah = 1) {
        const s = satuanId ? b.satuan.find((x) => x.id === satuanId) : satuanUtama(b);
        const ada = st.items.find((it) => it.barang.id === b.id && it.satuanId === s.id);
        if (ada) {
            ada.qty += jumlah;
        } else {
            st.items.push({ key: ++urut, barang: b, satuanId: s.id, qty: jumlah, harga: s.harga[st.kategori], manual: false });
        }
        render();
        const key = ada ? ada.key : urut;
        const inp = document.querySelector(`[data-key="${key}"] .in-qty`);
        if (inp) { inp.focus(); inp.select(); }
    }

    function satuanItem(it) {
        return it.barang.satuan.find((s) => s.id === it.satuanId);
    }

    function cekItem(it) {
        const s = satuanItem(it);
        const normal = s.harga[st.kategori];
        const hpp = it.barang.hpp * s.isi;
        const batas = Math.max(hpp, normal * (1 - D.batasNego / 100));
        const butuh = it.qty * s.isi;
        const cara = document.querySelector('input[name=cara]:checked').value;
        const pesan = [];
        let bahaya = false;
        if (it.harga < batas - 0.5) {
            if (D.pemilik) {
                pesan.push(`<span style="color:var(--kuning)">Di bawah batas nego (min ${rupiah(Math.ceil(batas))}) — disetujui pemilik.</span>`);
            } else {
                pesan.push(`<span style="color:var(--merah)">Di bawah batas nego (min ${rupiah(Math.ceil(batas))}). Perlu login pemilik.</span>`);
                bahaya = true;
            }
        }
        if (cara === 'ambil' && butuh > it.barang.stok + 0.0005) {
            pesan.push(`<span style="color:var(--merah)">Stok gudang hanya ${qty(it.barang.stok)} ${esc(it.barang.dasar)} — pilih "Dikirim" / "Titip" bila menunggu barang.</span>`);
            bahaya = true;
        } else if (butuh > it.barang.tersedia + 0.0005) {
            pesan.push(`<span style="color:var(--kuning)">Stok bebas ${qty(it.barang.tersedia)} ${esc(it.barang.dasar)} (sebagian sudah dipesan pelanggan lain).</span>`);
        }
        return { normal, pesan, bahaya, s };
    }

    function render() {
        const el = $('keranjang');
        if (!st.items.length) {
            el.innerHTML = '<div class="kosong">Keranjang kosong. Cari barang di sebelah kiri lalu tekan Enter.</div>';
        } else {
            el.innerHTML = st.items.map((it) => {
                const c = cekItem(it);
                const m2 = (it.barang.ket || '').match(/=\s*([\d.,]+)\s*m²/);
                const opsi = it.barang.satuan.map((s) =>
                    `<option value="${s.id}" ${s.id === it.satuanId ? 'selected' : ''}>${esc(labelSatuan(it.barang, s))}</option>`).join('');
                return `<div class="item ${c.bahaya ? 'peringatan' : ''}" data-key="${it.key}">
                    <div class="atas"><div class="nm">${esc(it.barang.nama)}<small class="redup" style="display:block;font-weight:400">${esc(it.barang.kode)}${it.barang.ket ? ' · ' + esc(it.barang.ket) : ''}</small></div>
                        <button type="button" class="hapus" title="Hapus">×</button></div>
                    <div class="bawah">
                        <input type="text" class="in-qty angka" inputmode="decimal" value="${qty(it.qty)}" title="Jumlah">
                        <select class="in-satuan" title="Satuan">${opsi}</select>
                        <div style="display:flex;align-items:center;gap:4px">
                            ${it.harga < c.normal - 0.5 ? `<span class="coret">${rupiah(c.normal, false)}</span>` : ''}
                            <input type="text" class="in-harga angka" inputmode="numeric" value="${rupiah(it.harga, false)}" title="Harga per satuan (bisa dinego)">
                        </div>
                        <div class="sub">${rupiah(it.qty * it.harga)}</div>
                    </div>
                    ${m2 ? `<div class="catatan-item"><a href="#" class="hitung-luas">Hitung dari luas lantai/dinding (m²)</a></div>` : ''}
                    ${c.pesan.length ? `<div class="catatan-item">${c.pesan.join('<br>')}</div>` : ''}
                </div>`;
            }).join('');
        }
        hitung();
    }

    function itemDari(el) {
        const key = Number(el.closest('.item').dataset.key);
        return st.items.find((it) => it.key === key);
    }

    $('keranjang').addEventListener('click', (e) => {
        if (e.target.closest('.hapus')) {
            const it = itemDari(e.target);
            st.items = st.items.filter((x) => x !== it);
            render();
        }
        if (e.target.closest('.hitung-luas')) {
            e.preventDefault();
            const it = itemDari(e.target);
            const m2 = parseFloat(it.barang.ket.match(/=\s*([\d.,]+)\s*m²/)[1].replace(',', '.'));
            const luas = angka(prompt('Luas area yang dipasang (m²)? Sudah termasuk cadangan potong 5%.', '20'));
            if (luas > 0) {
                const dus = it.barang.satuan.find((s) => s.nama === 'dus');
                if (dus) { it.satuanId = dus.id; if (!it.manual) it.harga = dus.harga[st.kategori]; }
                it.qty = Math.ceil(luas * 1.05 / m2);
                render();
            }
        }
    });
    $('keranjang').addEventListener('change', (e) => {
        const it = itemDari(e.target);
        if (!it) return;
        if (e.target.matches('.in-qty')) it.qty = Math.max(0, angka(e.target.value));
        if (e.target.matches('.in-satuan')) {
            it.satuanId = Number(e.target.value);
            it.harga = satuanItem(it).harga[st.kategori];
            it.manual = false;
        }
        if (e.target.matches('.in-harga')) {
            it.harga = Math.round(angka(e.target.value));
            it.manual = it.harga !== satuanItem(it).harga[st.kategori];
        }
        render();
    });
    $('keranjang').addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('input')) {
            e.preventDefault();
            e.target.dispatchEvent(new Event('change', { bubbles: true }));
            $('cari').focus();
            $('cari').select();
        }
    });

    // ------------------------------------------------------------ pelanggan
    function isiPelanggan() {
        const grup = {};
        D.pelanggan.forEach((p) => (grup[p.kategori] = grup[p.kategori] || []).push(p));
        let html = '<option value="">Pelanggan Umum (eceran, tanpa nama)</option>';
        Object.entries(D.kategoriLabel).forEach(([k, label]) => {
            if (!grup[k]) return;
            html += `<optgroup label="${esc(label)}">` + grup[k].map((p) => `<option value="${p.id}">${esc(p.nama)}</option>`).join('') + '</optgroup>';
        });
        $('pelanggan').innerHTML = html;
        $('tukang').innerHTML = '<option value="">— tidak ada —</option>' +
            (grup.tukang || []).map((p) => `<option value="${p.id}">${esc(p.nama)}</option>`).join('');
    }

    function gantiPelanggan() {
        const p = pelangganById.get(Number($('pelanggan').value)) || null;
        st.pelanggan = p;
        st.kategori = p ? p.kategori : 'umum';
        st.items.forEach((it) => { if (!it.manual) it.harga = satuanItem(it).harga[st.kategori]; });

        let info = `Harga: <b>${esc(D.kategoriLabel[st.kategori])}</b>`;
        if (p) {
            info += p.limit > 0
                ? ` · Limit kredit ${rupiah(p.limit)} · piutang berjalan <b>${rupiah(p.piutang)}</b> · tempo ${p.tempo} hari`
                : ' · tidak ada fasilitas tempo';
            info += ` · <a href="/pelanggan/${p.id}" target="_blank">profil</a>`;
        }
        $('info-pelanggan').innerHTML = info;

        const proyek = p ? p.proyek : [];
        $('wrap-proyek').hidden = !proyek.length;
        $('proyek').innerHTML = '<option value="">— tanpa proyek —</option>' + proyek.map((r) => `<option value="${r.id}">${esc(r.nama)}</option>`).join('');
        if (proyek.length === 1) $('proyek').value = proyek[0].id;
        if (p && p.kategori === 'tukang') $('tukang').value = '';
        isiAlamat();
        renderHasil();
        render();
    }

    function isiAlamat() {
        const p = st.pelanggan;
        const r = p && p.proyek.find((x) => x.id === Number($('proyek').value));
        $('alamat').value = r ? r.alamat : (p ? p.alamat || '' : '');
    }

    $('pelanggan').addEventListener('change', gantiPelanggan);
    $('proyek').addEventListener('change', isiAlamat);

    // ------------------------------------------------------------ total & pembayaran
    function metode() { return document.querySelector('input[name=metode]:checked').value; }
    function cara() { return document.querySelector('input[name=cara]:checked').value; }

    function hitung() {
        const sub = st.items.reduce((a, it) => a + Math.round(it.qty * it.harga), 0);
        const diskon = Math.min(sub, angka($('diskon').value));
        const ongkir = angka($('ongkir').value);
        const total = sub - diskon + ongkir;
        $('subtotal').textContent = rupiah(sub);
        $('total').textContent = rupiah(total);

        const m = metode();
        $('wrap-tunai').hidden = m !== 'tunai';
        $('wrap-tempo').hidden = m !== 'tempo';
        $('wrap-alamat').hidden = cara() !== 'kirim';
        const uang = angka($('uang').value);
        $('kembalian').textContent = uang ? rupiah(uang - total) : 'Rp 0';
        $('kembalian').style.color = uang && uang < total ? 'var(--merah)' : '';

        let infoTempo = '';
        if (m === 'tempo') {
            const p = st.pelanggan;
            if (!p) {
                infoTempo = '<span style="color:var(--merah)">Tempo hanya untuk pelanggan terdaftar. Pilih pelanggan dulu.</span>';
            } else {
                if (!$('jatuh_tempo').value) {
                    const d = new Date();
                    d.setDate(d.getDate() + (p.tempo || 14));
                    $('jatuh_tempo').value = d.toISOString().slice(0, 10);
                }
                const jadi = p.piutang + total - angka($('dp').value);
                const lewat = jadi > p.limit;
                infoTempo = `Piutang ${esc(p.nama)} menjadi <b>${rupiah(jadi)}</b> dari limit ${rupiah(p.limit)}` +
                    (lewat ? (D.pemilik ? ' — <b style="color:var(--kuning)">melebihi limit, disetujui pemilik</b>'
                        : ' — <b style="color:var(--merah)">melebihi limit, perlu persetujuan pemilik</b>') : '');
            }
        }
        $('info-tempo').innerHTML = infoTempo;
        $('btn-simpan').textContent = m === 'tempo' ? 'Simpan (tempo)' : 'Bayar & simpan  ' + rupiah(total);
        return total;
    }

    ['diskon', 'ongkir', 'uang', 'dp'].forEach((id) => $(id).addEventListener('input', hitung));
    document.querySelectorAll('input[name=metode]').forEach((r) => r.addEventListener('change', hitung));
    document.querySelectorAll('input[name=cara]').forEach((r) => r.addEventListener('change', () => {
        if (cara() === 'kirim' && !$('alamat').value) isiAlamat();
        render();
    }));

    // ------------------------------------------------------------ simpan
    async function simpan(jenis) {
        const err = $('pesan-error');
        err.hidden = true;
        if (!st.items.length) {
            err.innerHTML = 'Keranjang masih kosong.';
            err.hidden = false;
            return;
        }
        const m = metode();
        const total = hitung();
        if (jenis === 'penjualan' && m === 'tunai' && $('uang').value && angka($('uang').value) < total) {
            err.innerHTML = 'Uang diterima kurang dari total.';
            err.hidden = false;
            return;
        }
        const body = {
            jenis,
            pelanggan_id: st.pelanggan ? st.pelanggan.id : null,
            proyek_id: $('proyek').value || null,
            tukang_id: $('tukang').value || null,
            items: st.items.map((it) => ({ barang_satuan_id: it.satuanId, qty: it.qty, harga: it.harga })),
            diskon: angka($('diskon').value),
            ongkir: angka($('ongkir').value),
            cara_ambil: cara(),
            alamat_kirim: $('alamat').value,
            catatan: $('catatan').value,
            bayar: { metode: m, jumlah: angka($('dp').value), jatuh_tempo: $('jatuh_tempo').value, metode_dp: 'tunai' },
        };
        const tombol = [$('btn-simpan'), $('btn-penawaran')];
        tombol.forEach((b) => (b.disabled = true));
        try {
            const res = await fetch(D.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify(body),
            });
            const json = await res.json().catch(() => ({}));
            if (res.ok && json.url) {
                window.location = json.url;
                return;
            }
            const pesan = json.errors ? Object.values(json.errors).flat() : [json.message || 'Gagal menyimpan.'];
            err.innerHTML = '<b>Belum bisa disimpan:</b><ul>' + pesan.map((p) => `<li>${esc(p)}</li>`).join('') + '</ul>';
            err.hidden = false;
        } catch (e) {
            err.innerHTML = 'Koneksi bermasalah, coba lagi.';
            err.hidden = false;
        }
        tombol.forEach((b) => (b.disabled = false));
    }

    $('btn-simpan').addEventListener('click', () => simpan('penjualan'));
    $('btn-penawaran').addEventListener('click', () => simpan('penawaran'));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'F9') { e.preventDefault(); simpan('penjualan'); }
        if (e.key === 'F2') { e.preventDefault(); $('cari').focus(); $('cari').select(); }
    });

    // ------------------------------------------------------------ mulai
    isiPelanggan();
    if (D.pelangganAwal) $('pelanggan').value = D.pelangganAwal;
    gantiPelanggan();
    cari();
})();
