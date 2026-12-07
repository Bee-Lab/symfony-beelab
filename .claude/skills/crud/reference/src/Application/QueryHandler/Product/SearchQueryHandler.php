<?php

namespace Application\QueryHandler\Product;

use Application\Query\Product\SearchQuery;

final readonly class SearchQueryHandler extends AbstractQueryHandler
{
    /**
     * @return iterable<int, \Domain\Entity\Product>
     */
    public function __invoke(SearchQuery $query): iterable
    {
        return $this->repository->paginate($query->filters, $query->page, $query->max);
    }
}
