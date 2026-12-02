<?php

use App\Models\Repository;

beforeEach(function () {
    Repository::withoutEvents(function () {
        foreach ([
            ['name' => 'php-example', 'language' => 'PHP', 'type' => 'package', 'stars' => 900],
            ['name' => 'zebra-rust', 'language' => 'Rust', 'type' => 'package', 'stars' => 200],
            ['name' => 'alpha-rust', 'language' => 'Rust', 'type' => 'project', 'stars' => 1],
            ['name' => 'zebra-go', 'language' => 'Go', 'type' => 'package', 'stars' => 400],
            ['name' => 'alpha-go', 'language' => 'Go', 'type' => 'project', 'stars' => 2],
            ['name' => 'javascript-example', 'language' => 'JavaScript', 'type' => 'package', 'stars' => 100],
            ['name' => 'staff-rust', 'language' => 'Rust', 'visibility' => 'staff'],
            ['name' => 'hidden-rust', 'language' => 'Rust', 'visible' => false],
        ] as $attributes) {
            Repository::factory()->create(array_merge(['visible' => true], $attributes));
        }
    });
});

it('offers shareable language filters and labels the catalogue and Packagist totals', function () {
    $this->get('/open-source/packages')->assertOk()
        ->assertSee('Laravel, PHP, Rust, Go and JavaScript Packages')
        ->assertSee('on Packagist!')
        ->assertSee('aria-label="Filter packages by language"', false)
        ->assertSee(route('open-source.packages', ['language' => 'Rust']).'#packages', false)
        ->assertSee(route('open-source.packages', ['language' => 'Go']).'#packages', false)
        ->assertSee('php-example')
        ->assertSee('alpha-rust')
        ->assertSee('javascript-example')
        ->assertDontSee('staff-rust')
        ->assertDontSee('hidden-rust');
});

it('filters by language independently of package type and sorts Rust alphabetically', function () {
    $this->get('/open-source/packages?language=Rust')->assertOk()
        ->assertSeeInOrder(['alpha-rust', 'zebra-rust'])
        ->assertDontSee('php-example')
        ->assertDontSee('javascript-example')
        ->assertDontSee('staff-rust')
        ->assertDontSee('hidden-rust')
        ->assertDontSee('>Featured</h2>', false);

    $this->get('/open-source/packages?language=PHP')->assertOk()
        ->assertSee('php-example')
        ->assertDontSee('alpha-rust');
});

it('ignores unknown or malformed languages', function () {
    foreach (['Unknown', ['Rust']] as $language) {
        $this->get('/open-source/packages?'.http_build_query(['language' => $language]))->assertOk()
            ->assertSee('php-example')
            ->assertSee('alpha-rust');
    }
});

it('filters Go alphabetically and keeps the filter available before the first release', function () {
    $this->get('/open-source/packages?language=Go')->assertOk()
        ->assertSeeInOrder(['alpha-go', 'zebra-go'])
        ->assertDontSee('php-example')
        ->assertDontSee('alpha-rust')
        ->assertDontSee('javascript-example');

    Repository::where('language', 'Go')->delete();

    $this->get('/open-source/packages?language=Go')->assertOk()
        ->assertSee('Go packages')
        ->assertSee('Our first Go packages are on their way.')
        ->assertSee(route('open-source.packages', ['language' => 'Go']).'#packages', false)
        ->assertDontSee('php-example')
        ->assertDontSee('alpha-rust');
});
