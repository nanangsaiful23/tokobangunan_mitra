<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul ?? 'Cetak' }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; font-size: 12px; color: #111; margin: 0; background: #e9e7e3; }
        .kertas { background: #fff; margin: 16px auto; padding: 14mm 12mm; width: 148mm; min-height: 200mm; box-shadow: 0 2px 10px rgba(0,0,0,.12); }
        .kertas.lebar { width: 210mm; min-height: 140mm; }
        .kertas.struk { width: 80mm; padding: 5mm 4mm; font-family: ui-monospace, Consolas, monospace; font-size: 11px; min-height: 0; }
        .kop { display: flex; justify-content: space-between; gap: 12px; border-bottom: 2px solid #111; padding-bottom: 8px; margin-bottom: 10px; }
        .kop .toko { font-size: 17px; font-weight: 800; letter-spacing: .02em; }
        .kop .dok { text-align: right; }
        .kop .dok .jenis { font-size: 15px; font-weight: 800; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 5px; text-align: left; vertical-align: top; }
        thead th { border-top: 1px solid #111; border-bottom: 1px solid #111; font-size: 11px; }
        tbody td { border-bottom: 1px dotted #bbb; }
        .r { text-align: right; white-space: nowrap; }
        .c { text-align: center; }
        .info { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 16px; margin-bottom: 10px; }
        .info b { display: inline-block; min-width: 70px; font-weight: 600; }
        .total td { font-weight: 700; }
        .ttd { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; text-align: center; margin-top: 22px; }
        .ttd div { padding-top: 48px; border-bottom: 1px solid #111; }
        .catatan { margin-top: 12px; font-size: 10.5px; color: #333; border-top: 1px dashed #999; padding-top: 6px; }
        .struk .kop { display: block; text-align: center; border-bottom: 1px dashed #111; }
        .struk .kop .dok { text-align: center; margin-top: 4px; }
        .struk hr { border: 0; border-top: 1px dashed #111; margin: 6px 0; }
        .alat { text-align: center; margin: 12px; }
        .alat button { padding: 8px 16px; font: inherit; cursor: pointer; }
        @media print {
            body { background: #fff; }
            .kertas { margin: 0; box-shadow: none; width: auto; min-height: 0; padding: 0; }
            .alat { display: none; }
            @page { size: {{ $kertas ?? 'A5 portrait' }}; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="alat"><button onclick="window.print()">🖶 Cetak</button> <button onclick="window.close()">Tutup</button></div>
    @yield('isi')
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
