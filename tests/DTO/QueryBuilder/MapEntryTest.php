<?php

use GlobyApp\OdataToDoctrine\DTO\QueryBuilder\JoinClause;
use GlobyApp\OdataToDoctrine\DTO\QueryBuilder\MapEntry;

it('keeps the query label, required joins and groups', function () {
    $author = new JoinClause(stdClass::class, 'author', 'post.author = author.id');
    $profile = new JoinClause(stdClass::class, 'profile', 'author.profile = profile.id');
    $entry = new MapEntry('profile.displayName', [$author, $profile], ['public', 'detail']);

    expect($entry->getQueryLabel())->toBe('profile.displayName')
        ->and($entry->getRequiredJoins())->toBe([$author, $profile])
        ->and($entry->getGroups())->toBe(['public', 'detail']);
});

it('accepts a field with no joins or groups', function () {
    $entry = new MapEntry('post.title', [], []);

    expect($entry->getQueryLabel())->toBe('post.title')
        ->and($entry->getRequiredJoins())->toBe([])
        ->and($entry->getGroups())->toBe([]);
});
