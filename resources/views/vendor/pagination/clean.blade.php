@if ($paginator->hasPages())
    <nav class="ui-pagination" role="navigation" aria-label="Pagination">
        <div class="ui-pagination__meta">
            <span>
                Affichage de {{ $paginator->firstItem() ?? 0 }} à {{ $paginator->lastItem() ?? 0 }}
                sur {{ $paginator->total() }} résultat(s)
            </span>
        </div>

        <div class="ui-pagination__main">
            <div class="ui-pagination__edge">
                @if ($paginator->onFirstPage())
                    <span class="ui-pagination__btn is-disabled" aria-disabled="true">Précédent</span>
                @else
                    <a class="ui-pagination__btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a>
                @endif
            </div>

            <div class="ui-pagination__pages">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="ui-pagination__dots">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="ui-pagination__page is-active" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="ui-pagination__page" href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            <div class="ui-pagination__edge">
                @if ($paginator->hasMorePages())
                    <a class="ui-pagination__btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant</a>
                @else
                    <span class="ui-pagination__btn is-disabled" aria-disabled="true">Suivant</span>
                @endif
            </div>
        </div>
    </nav>
@endif
