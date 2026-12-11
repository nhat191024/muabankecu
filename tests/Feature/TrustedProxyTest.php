<?php

it('keeps https addresses behind a proxy that ends HTTPS', function () {
    $response = $this->get('/admin', ['X-Forwarded-Proto' => 'https']);

    expect($response->headers->get('Location'))->toStartWith('https://');
});
