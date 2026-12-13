<?php

test('public homepage exposes crawlable search metadata', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('<title>PhantomTrades | Crypto Markets &amp; Fixed-Time Trading</title>', false)
        ->assertSee('name="robots" content="index, follow, max-image-preview:large"', false)
        ->assertSee('rel="canonical" href="https://phantomtrades.co/"', false)
        ->assertSee('application/ld+json', false);
});

test('xml sitemap lists only the public homepage', function () {
    $response = $this->get('/sitemap.xml');

    $response->assertOk()
        ->assertHeader('content-type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>https://phantomtrades.co/</loc>', false)
        ->assertDontSee('/dashboard', false)
        ->assertDontSee('/login', false)
        ->assertDontSee('/register', false);
});
