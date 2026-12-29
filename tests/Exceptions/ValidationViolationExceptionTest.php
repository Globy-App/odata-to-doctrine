<?php

use GlobyApp\OdataToDoctrine\Exceptions\ValidationViolationException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

it('uses the violation message when there is one validation error', function () {
    $violation = new ConstraintViolation(
        'Unknown property in select: missingTitle',
        null,
        [],
        null,
        'select',
        'missingTitle'
    );
    $violations = new ConstraintViolationList([$violation]);

    $exception = new ValidationViolationException($violations);

    expect($exception)->toBeInstanceOf(Exception::class)
        ->and($exception->getMessage())->toBe('Unknown property in select: missingTitle')
        ->and($exception->getViolations())->toBe($violations)
        ->and($exception->getViolations()->get(0))->toBe($violation);
});

it('keeps all validation errors when several properties are invalid', function () {
    $selectViolation = new ConstraintViolation(
        'Unknown property in select: missingTitle',
        null,
        [],
        null,
        'select',
        'missingTitle'
    );
    $filterViolation = new ConstraintViolation(
        'Unknown property in filter: missingAuthor',
        null,
        [],
        null,
        'filter',
        'missingAuthor'
    );
    $violations = new ConstraintViolationList([$selectViolation, $filterViolation]);

    $exception = new ValidationViolationException($violations);

    expect($exception->getMessage())->toBe('Multiple constraints have been violated')
        ->and($exception->getViolations())->toBe($violations)
        ->and($exception->getViolations())->toHaveCount(2)
        ->and($exception->getViolations()->get(0))->toBe($selectViolation)
        ->and($exception->getViolations()->get(1))->toBe($filterViolation);
});
