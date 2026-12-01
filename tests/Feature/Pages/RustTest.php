<?php

use App\Models\Repository;
use Symfony\Component\DomCrawler\Crawler;

it('lists public Rust packages with Laravel first and links configured documentation', function () {
    Repository::withoutEvents(function () {
        foreach ([
            ['name' => 'browsershot-rust', 'language' => 'Rust'],
            ['name' => 'laravel-permission-rust', 'language' => 'Rust', 'type' => 'project'],
            ['name' => 'laravel-backup-rust', 'language' => 'Rust'],
            ['name' => 'rust-crawler', 'language' => 'Rust', 'docs_branches' => null],
            ['name' => 'rust-project-without-docs', 'language' => 'Rust', 'docs_branches' => null],
            ['name' => 'laravel-permission', 'language' => 'PHP'],
            ['name' => 'staff-rust', 'language' => 'Rust', 'visibility' => 'staff'],
            ['name' => 'hidden-rust', 'language' => 'Rust', 'visible' => false],
        ] as $attributes) {
            Repository::factory()->create(array_merge(['visible' => true, 'docs_branches' => ['main' => 'v1']], $attributes));
        }
    });

    $response = $this->get('/open-source/rust')->assertOk()
        ->assertHeaderMissing('X-Robots-Tag')
        ->assertHeaderMissing('Site-Search-Do-Not-Index')
        ->assertSee('<title>Laravel Rust | Spatie</title>', false)
        ->assertSee('<meta property="og:title" content="Laravel Rust"/>', false)
        ->assertSee("Explore Spatie's Laravel Rust packages and framework-agnostic Rust tools", false)
        ->assertSeeInOrder(['Laravel Rust</h2>', 'laravel-backup-rust', 'laravel-permission-rust', 'Framework-agnostic Rust</h2>', 'browsershot-rust'], false)
        ->assertSee(url('docs/laravel-permission-rust'))
        ->assertSee(url('docs/browsershot-rust'))
        ->assertSee(url('docs/rust-crawler'))
        ->assertSee('https://github.com/spatie/rust-project-without-docs')
        ->assertDontSee(url('docs/rust-project-without-docs'))
        ->assertSee(route('docs').'#rust')
        ->assertSee(route('blog.show', 'weve-brought-our-packages-to-rust'))
        ->assertDontSee('href="'.url('docs/laravel-permission').'"', false)
        ->assertDontSee('staff-rust')
        ->assertDontSee('hidden-rust');

    $page = new Crawler($response->getContent());
    expect($page->filter('#header h1')->html())->toBe('Laravel<br>Rust');
    expect($page->filter('section[aria-labelledby="rust-introduction"] svg, section[aria-labelledby="rust-introduction"] img'))->toHaveCount(0);
    expect($page->filter('a[href="'.route('open-source.rust').'"]')->each(fn (Crawler $link) => $link->text()))
        ->toBe(['Laravel Rust', 'Laravel Rust', 'Laravel Rust']);

    $this->get('/open-source')->assertOk()->assertSee(route('open-source.rust'));
});

it('serves public Rust page variants and includes the page in public navigation', function () {
    foreach (['/open-source/rust', '/open-source/rust.md', '/open-source/rust?'.config('og-image.preview_parameter').'=1'] as $url) {
        $this->get($url)->assertOk()->assertHeaderMissing('Location');
    }

    $this->getJson('/open-source/rust')->assertOk();
    $this->get('/')->assertOk()->assertSee(route('open-source.rust'));
    $this->get('/open-source')->assertOk()->assertSee(route('open-source.rust'));
    $this->get('/open-source/packages')->assertOk()->assertSee(route('open-source.rust'));
});
