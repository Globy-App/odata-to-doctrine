<?php

use GlobyApp\OdataToDoctrine\DTO\QueryBuilder\JoinClause;

it('keeps the configured join and its defaults', function () {
    $join = new JoinClause(stdClass::class, 'author', 'post.author = author.id');

    expect($join->getEntityClass())->toBe(stdClass::class)
        ->and($join->getAlias())->toBe('author')
        ->and($join->getClause())->toBe('post.author = author.id')
        ->and($join->useClause())->toBeTrue()
        ->and($join->getReferencedDatatype())->toBeNull();
});

it('keeps a join without a clause and its referenced datatype', function () {
    $join = new JoinClause(stdClass::class, 'author', 'post.author', false, DateTimeImmutable::class);

    expect($join->getEntityClass())->toBe(stdClass::class)
        ->and($join->getAlias())->toBe('author')
        ->and($join->getClause())->toBe('post.author')
        ->and($join->useClause())->toBeFalse()
        ->and($join->getReferencedDatatype())->toBe(DateTimeImmutable::class);
});
