<?php

use GlobyApp\OdataQueryParser\Datatype\FilterClause;
use GlobyApp\OdataQueryParser\Datatype\OrderByClause;
use GlobyApp\OdataQueryParser\Enum\FilterOperator;
use GlobyApp\OdataQueryParser\Enum\OrderDirection;
use GlobyApp\OdataQueryParser\OdataQuery;
use GlobyApp\OdataToDoctrine\DTO\ODataURLDTO;

it('copies the query and keeps the search settings', function () {
    $orderBy = new OrderByClause('title', OrderDirection::ASC);
    $filter = new FilterClause('published', FilterOperator::EQUALS, true);
    $query = new OdataQuery(['title', 'author'], false, 25, 0, [$orderBy], [$filter]);

    $dto = new ODataURLDTO($query, 'doctrine', ['title', 'author']);

    expect($dto->getSelect())->toBe(['title', 'author'])
        ->and($dto->getCount())->toBeFalse()
        ->and($dto->getTop())->toBe(25)
        ->and($dto->getSkip())->toBe(0)
        ->and($dto->getOrderBy())->toBe([$orderBy])
        ->and($dto->getFilter())->toBe([$filter])
        ->and($dto->search)->toBe('doctrine')
        ->and($dto->searchFields)->toBe(['title', 'author']);
});

it('defaults to no search and preserves an empty query', function () {
    $dto = new ODataURLDTO(new OdataQuery());

    expect($dto->getSelect())->toBe([])
        ->and($dto->getCount())->toBeNull()
        ->and($dto->getTop())->toBeNull()
        ->and($dto->getSkip())->toBeNull()
        ->and($dto->getOrderBy())->toBe([])
        ->and($dto->getFilter())->toBe([])
        ->and($dto->search)->toBeNull()
        ->and($dto->searchFields)->toBe([]);
});
