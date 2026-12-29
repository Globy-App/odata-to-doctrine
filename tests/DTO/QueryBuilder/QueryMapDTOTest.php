<?php

use GlobyApp\OdataQueryParser\Datatype\FilterClause;
use GlobyApp\OdataQueryParser\Datatype\OrderByClause;
use GlobyApp\OdataQueryParser\Enum\FilterOperator;
use GlobyApp\OdataQueryParser\Enum\OrderDirection;
use GlobyApp\OdataQueryParser\OdataQuery;
use GlobyApp\OdataToDoctrine\DTO\ODataURLDTO;
use GlobyApp\OdataToDoctrine\DTO\QueryBuilder\MapEntry;
use GlobyApp\OdataToDoctrine\DTO\QueryBuilder\QueryMapDTO;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validation;

function validateQueryMapAndReturnErrors(QueryMapDTO $dto): ConstraintViolationListInterface
{
    return Validation::createValidatorBuilder()
        ->enableAttributeMapping()
        ->getValidator()
        ->validate($dto);
}

it('keeps the query and its field map', function () {
    $query = new ODataURLDTO(new OdataQuery(['title']));
    $entry = new MapEntry('post.title', [], []);
    $map = ['title' => $entry];

    $dto = new QueryMapDTO($query, $map);

    expect($dto->query)->toBe($query)
        ->and($dto->map)->toBe($map);
});

it('accepts null query and map values', function () {
    $dto = new QueryMapDTO(null, null);

    expect($dto->query)->toBeNull()
        ->and($dto->map)->toBeNull();
});

it('accepts mapped properties across all query operations', function () {
    $query = new OdataQuery(
        ['title', 'author'],
        true,
        20,
        0,
        [new OrderByClause('title', OrderDirection::ASC)],
        [new FilterClause('author', FilterOperator::EQUALS, 'Ada')]
    );
    $dto = new QueryMapDTO(
        new ODataURLDTO($query, 'database', ['title', 'author']),
        [
            'title' => new MapEntry('post.title', [], []),
            'author' => new MapEntry('author.name', [], []),
        ]
    );

    expect(validateQueryMapAndReturnErrors($dto))->toHaveCount(0);
});

it('accepts an empty query and an empty map', function () {
    $dto = new QueryMapDTO(new ODataURLDTO(new OdataQuery()), []);

    expect(validateQueryMapAndReturnErrors($dto))->toHaveCount(0);
});

it('reports unknown properties in each query operation', function (ODataURLDTO $query, string $path, string $unknown) {
    $dto = new QueryMapDTO($query, ['title' => new MapEntry('post.title', [], [])]);

    $violations = validateQueryMapAndReturnErrors($dto);

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->getPropertyPath())->toBe($path)
        ->and($violations[0]->getCode())->toBe(Choice::NO_SUCH_CHOICE_ERROR)
        ->and($violations[0]->getMessage())->toContain($unknown);
})->with([
    'select' => [
        new ODataURLDTO(new OdataQuery(['title', 'unknownSelect'])),
        'select',
        'unknownSelect',
    ],
    'order by' => [
        new ODataURLDTO(new OdataQuery(orderBy: [
            new OrderByClause('title', OrderDirection::ASC),
            new OrderByClause('unknownOrder', OrderDirection::DESC),
        ])),
        'orderBy',
        'unknownOrder',
    ],
    'filter' => [
        new ODataURLDTO(new OdataQuery(filter: [
            new FilterClause('title', FilterOperator::EQUALS, 'Hello'),
            new FilterClause('unknownFilter', FilterOperator::EQUALS, 'value'),
        ])),
        'filter',
        'unknownFilter',
    ],
    'search fields' => [
        new ODataURLDTO(new OdataQuery(), 'hello', ['title', 'unknownSearch']),
        'searchFields',
        'unknownSearch',
    ],
]);

it('reports every unknown property across the query', function () {
    $query = new OdataQuery(
        ['missingTitle', 'title', 'missingAuthor'],
        orderBy: [new OrderByClause('missingOrder', OrderDirection::DESC)],
        filter: [new FilterClause('missingFilter', FilterOperator::EQUALS, 'value')]
    );
    $dto = new QueryMapDTO(
        new ODataURLDTO($query, 'hello', ['missingSearch']),
        ['title' => new MapEntry('post.title', [], [])]
    );

    $violations = validateQueryMapAndReturnErrors($dto);

    expect($violations)->toHaveCount(5);

    $messages = [];
    foreach ($violations as $violation) {
        expect($violation->getCode())->toBe(Choice::NO_SUCH_CHOICE_ERROR);
        $messages[$violation->getPropertyPath()][] = $violation->getMessage();
    }

    expect($messages['select'])->toHaveCount(2)
        ->toContain('Unknown property in select: missingTitle', 'Unknown property in select: missingAuthor')
        ->and($messages['orderBy'])->toBe(['Unknown property in order by: missingOrder'])
        ->and($messages['filter'])->toBe(['Unknown property in filter: missingFilter'])
        ->and($messages['searchFields'])->toHaveCount(1)
        ->and($messages['searchFields'][0])->toContain('missingSearch');
});

it('validates against map keys rather than query labels', function () {
    $dto = new QueryMapDTO(
        new ODataURLDTO(new OdataQuery(['post.title'])),
        ['title' => new MapEntry('post.title', [], [])]
    );

    $violations = validateQueryMapAndReturnErrors($dto);

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->getPropertyPath())->toBe('select')
        ->and($violations[0]->getCode())->toBe(Choice::NO_SUCH_CHOICE_ERROR)
        ->and($violations[0]->getMessage())->toContain('post.title');
});

it('rejects requested properties when the map is empty', function () {
    $dto = new QueryMapDTO(new ODataURLDTO(new OdataQuery(['title'])), []);

    $violations = validateQueryMapAndReturnErrors($dto);

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->getPropertyPath())->toBe('select')
        ->and($violations[0]->getCode())->toBe(Choice::NO_SUCH_CHOICE_ERROR)
        ->and($violations[0]->getMessage())->toContain('title');
});

it('reports missing required query or map without validating query properties', function (?ODataURLDTO $query, ?array $map, array $paths) {
    $violations = validateQueryMapAndReturnErrors(new QueryMapDTO($query, $map));

    expect($violations)->toHaveCount(count($paths));
    $actualPaths = [];
    foreach ($violations as $violation) {
        expect($violation->getCode())->toBe(NotNull::IS_NULL_ERROR);
        $actualPaths[] = $violation->getPropertyPath();
    }
    sort($actualPaths);
    sort($paths);
    expect($actualPaths)->toBe($paths);
})->with([
    'missing query' => [null, ['title' => new MapEntry('post.title', [], [])], ['query']],
    'missing map' => [new ODataURLDTO(new OdataQuery(['unknown'])), null, ['map']],
    'missing both' => [null, null, ['query', 'map']],
]);
