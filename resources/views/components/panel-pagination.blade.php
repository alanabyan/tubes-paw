@props(['paginator'])

{{-- Navigasi halaman daftar di panel internal. Tidak tampil bila semuanya muat di satu halaman. --}}
@if ($paginator->hasPages())
    <nav class="panel-pagination" aria-label="Halaman daftar">
        <p>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>
        <div class="panel-pagination__links">
            @if ($paginator->onFirstPage())
                <span class="btn btn--secondary btn--sm" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn--secondary btn--sm" rel="prev">Sebelumnya</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn--secondary btn--sm" rel="next">Berikutnya</a>
            @else
                <span class="btn btn--secondary btn--sm" aria-disabled="true">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
