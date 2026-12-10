<?php

beforeEach(function () {
    $this->withoutVite();
});

it('has no Google code until it is configured', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee('gtag', false)
        ->assertDontSee('google-site-verification', false);
});

it('loads Analytics and proves ownership to Search Console once configured', function () {
    configureSite(['ga_measurement_id' => 'G-ABC123', 'gsc_verification' => 'ma_xac-minh']);

    $this->get('/')
        ->assertSee('<script async src="https://www.googletagmanager.com/gtag/js?id=G-ABC123"></script>', false)
        ->assertSee("gtag('config', 'G-ABC123');", false)
        ->assertSee('<meta name="google-site-verification" content="ma_xac-minh">', false);
});

it('leaves Analytics out of the admin panel, including its missing pages', function (string $path) {
    configureSite(['ga_measurement_id' => 'G-ABC123']);

    $this->get($path)->assertDontSee('googletagmanager', false);
})->with(['/admin/login', '/admin/khong-co']);
