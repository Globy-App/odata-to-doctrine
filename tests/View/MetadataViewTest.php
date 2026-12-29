<?php

use GlobyApp\OdataToDoctrine\View\MetadataView;

it('keeps the pagination information for a page of results', function () {
    $metadata = new MetadataView(3, 42, 10, 5);

    expect($metadata->currentPageResults)->toBe(3)
        ->and($metadata->totalResultCount)->toBe(42)
        ->and($metadata->skip)->toBe(10)
        ->and($metadata->top)->toBe(5);
});
