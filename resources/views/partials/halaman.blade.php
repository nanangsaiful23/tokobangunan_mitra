@if ($p->hasPages())
    <div class="halaman">
        <small class="redup" style="margin-right:auto">Menampilkan {{ $p->firstItem() }}–{{ $p->lastItem() }} dari {{ number_format($p->total(), 0, ',', '.') }}</small>
        @if ($p->onFirstPage())<span class="mati">‹ Sebelumnya</span>@else<a href="{{ $p->previousPageUrl() }}">‹ Sebelumnya</a>@endif
        <span class="aktif">{{ $p->currentPage() }}</span>
        @if ($p->hasMorePages())<a href="{{ $p->nextPageUrl() }}">Berikutnya ›</a>@else<span class="mati">Berikutnya ›</span>@endif
    </div>
@endif
