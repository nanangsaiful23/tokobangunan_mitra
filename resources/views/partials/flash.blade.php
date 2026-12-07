@if (session('sukses'))
    <div class="flash sukses">{{ session('sukses') }}</div>
@endif
@if (session('gagal'))
    <div class="flash gagal">{{ session('gagal') }}</div>
@endif
@if ($errors->any())
    <div class="flash gagal">
        <b>Belum bisa disimpan:</b>
        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
