<?php

it('no longer serves the Rust and Go landing pages', function (string $language) {
    $this->get("/open-source/{$language}")->assertNotFound();
    $this->get("/open-source/{$language}.md")->assertNotFound();
    $this->getJson("/open-source/{$language}")->assertNotFound();
})->with(['rust', 'go']);

it('does not link to removed landing pages in public navigation', function (string $url) {
    $this->get($url)->assertOk()
        ->assertDontSee(url('/open-source/rust'))
        ->assertDontSee(url('/open-source/go'));
})->with(['/', '/open-source', '/open-source/packages', '/open-source/postcards']);
