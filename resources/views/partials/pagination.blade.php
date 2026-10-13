{{-- Custom Accessible & CSP-safe Tabbed Pagination Component --}}
@if ($paginator->hasPages())
    <nav class="pagination-wrap" role="navigation" aria-label="Navigasi Halaman">
        <div class="pagination-info">
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong>&ndash;<strong>{{ $paginator->lastItem() }}</strong> dari <strong>{{ $paginator->total() }}</strong> transaksi
        </div>

        <div class="pagination-tabs">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span class="pagination-tab disabled" aria-disabled="true" aria-label="Sebelumnya">
                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="pagination-tab" rel="prev" aria-label="Sebelumnya">
                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <span class="pagination-tab-dots" aria-disabled="true">{{ $element }}</span>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pagination-tab active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="pagination-tab" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="pagination-tab" rel="next" aria-label="Selanjutnya">
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </a>
            @else
                <span class="pagination-tab disabled" aria-disabled="true" aria-label="Selanjutnya">
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </span>
            @endif
        </div>
    </nav>
@elseif ($paginator->total() > 0)
    <div class="pagination-wrap">
        <div class="pagination-info">
            Menampilkan semua <strong>{{ $paginator->total() }}</strong> transaksi
        </div>
    </div>
@endif
