@if ($paginator->hasPages())
    <nav class="ui-pagination ui-pagination--simple" role="navigation" aria-label="Pagination">
        <div class="ui-pagination__main">
            <div class="ui-pagination__edge">
                @if ($paginator->onFirstPage())
                    <span class="ui-pagination__btn is-disabled" aria-disabled="true">Précédent</span>
                @else
                    <a class="ui-pagination__btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a>
                @endif
            </div>

            <div class="ui-pagination__meta">
                <span>Page {{ $paginator->currentPage() }}</span>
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
