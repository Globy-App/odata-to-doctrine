<?php

use GlobyApp\OdataToDoctrine\DTO\QueryBuilder\JoinClause;

it('creates a join clause with its configured values', function () {
    $joinClause = new JoinClause(stdClass::class, 'user', 'user.id = post.user_id');

    expect($joinClause->getEntityClass())->toBe(stdClass::class)
        ->and($joinClause->getAlias())->toBe('user')
        ->and($joinClause->getClause())->toBe('user.id = post.user_id')
        ->and($joinClause->useClause())->toBeTrue()
        ->and($joinClause->getReferencedDatatype())->toBeNull();
});
