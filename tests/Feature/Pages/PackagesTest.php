<?php

use App\Models\Repository;
use Symfony\Component\DomCrawler\Crawler;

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

    $crawler = new Crawler($this->get('/open-source/packages')->getContent());

    expect($crawler->filter('#packages nav[aria-label="Filter packages by language"]')->count())->toBe(1);
    expect($crawler->filter('#packages nav a')->each(fn (Crawler $link) => $link->text()))
        ->toBe(['All', 'Go', 'PHP', 'Rust']);
});

it('filters by language independently of package type and sorts Rust alphabetically', function () {
    $response = $this->get('/open-source/packages?language=Rust')->assertOk()
        ->assertSee('php-example')
        ->assertSee('javascript-example')
        ->assertDontSee('staff-rust')
        ->assertDontSee('hidden-rust')
        ->assertDontSee('>Featured</h2>', false);

    $crawler = new Crawler($response->getContent());

    expect($crawler->filter('#packages [data-name].flex')->extract(['data-name']))
        ->toBe(['alpha-rust', 'zebra-rust']);

    $response = $this->get('/open-source/packages?language=PHP')->assertOk();
    $crawler = new Crawler($response->getContent());

    expect($crawler->filter('#packages [data-name].flex')->extract(['data-name']))
        ->toBe(['php-example']);
});

it('ignores unknown or malformed languages', function () {
    foreach (['Unknown', 'JavaScript', ['Rust']] as $language) {
        $this->get('/open-source/packages?'.http_build_query(['language' => $language]))->assertOk()
            ->assertViewHas('language', null)
            ->assertSee('php-example')
            ->assertSee('alpha-rust');
    }
});

it('filters Go alphabetically and keeps the filter available before the first release', function () {
    $response = $this->get('/open-source/packages?language=Go')->assertOk();
    $crawler = new Crawler($response->getContent());

    expect($crawler->filter('#packages [data-name].flex')->extract(['data-name']))
        ->toBe(['alpha-go', 'zebra-go']);

    Repository::where('language', 'Go')->delete();

    $response = $this->get('/open-source/packages?language=Go')->assertOk()
        ->assertSee('Go packages')
        ->assertSee('Our first Go packages are on their way.')
        ->assertSee(route('open-source.packages', ['language' => 'Go']).'#packages', false);

    $crawler = new Crawler($response->getContent());

    expect($crawler->filter('#packages [data-name].flex')->count())->toBe(0);
});
