<div class="tab">
    <a href="{{ route('laporan.index', request()->only('dari', 'sampai')) }}" class="{{ request()->routeIs('laporan.index') ? 'aktif' : '' }}">Penjualan & laba</a>
    <a href="{{ route('laporan.barang', request()->only('dari', 'sampai')) }}" class="{{ request()->routeIs('laporan.barang') ? 'aktif' : '' }}">Per barang</a>
    <a href="{{ route('laporan.komisi') }}" class="{{ request()->routeIs('laporan.komisi') ? 'aktif' : '' }}">Komisi tukang</a>
</div>
@isset($dari)
    <form class="filter no-print" method="get" style="margin-bottom:14px">
        <input type="date" name="dari" value="{{ $dari->toDateString() }}"> s/d <input type="date" name="sampai" value="{{ $sampai->toDateString() }}">
        @isset($urut)<input type="hidden" name="urut" value="{{ $urut }}">@endisset
        <button class="btn">Tampilkan</button>
        @php($q = fn ($d, $s) => request()->fullUrlWithQuery(['dari' => $d->toDateString(), 'sampai' => $s->toDateString()]))
        <a class="btn kecil" href="{{ $q(today(), today()) }}">Hari ini</a>
        <a class="btn kecil" href="{{ $q(today()->subDays(6), today()) }}">7 hari</a>
        <a class="btn kecil" href="{{ $q(today()->startOfMonth(), today()) }}">Bulan ini</a>
        <a class="btn kecil" href="{{ $q(today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()) }}">Bulan lalu</a>
        <a class="btn kecil" href="{{ $q(today()->subDays(89), today()) }}">90 hari</a>
        <button type="button" class="btn kecil" onclick="window.print()">🖶 Cetak</button>
    </form>
@endisset
