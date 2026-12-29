<?php

use GlobyApp\OdataToDoctrine\View\MetadataView;
use GlobyApp\OdataToDoctrine\View\OdataResponseView;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Loader\AttributeLoader;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\Normalizer\BackedEnumNormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

function serializeOdataResponseView(OdataResponseView $view): array
{
    $metadataFactory = new ClassMetadataFactory(new AttributeLoader());
    $serializer = new Serializer(
        [new BackedEnumNormalizer(), new DateTimeNormalizer(), new ObjectNormalizer($metadataFactory)],
        [new JsonEncoder()]
    );

    $json = $serializer->serialize($view, 'json', [
        'groups' => ['odata-response', 'posts:read'],
        AbstractObjectNormalizer::SKIP_NULL_VALUES => true,
    ]);

    return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
}

it('keeps the results and their metadata', function () {
    $post = (object) ['title' => 'A first post'];
    $metadata = new MetadataView(1, 42, 10, 5);

    $view = new OdataResponseView([$post], $metadata);

    expect($view->data)->toBe([$post])
        ->and($view->metadata)->toBe($metadata);
});
