<?php

use App\Models\Repository;
use App\Models\User;

it('lists public Rust packages with Laravel first and links configured documentation', function () {
    $this->actingAsAdmin();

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

    $this->get('/open-source/rust')->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Site-Search-Do-Not-Index', '1')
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

    $this->get('/open-source')->assertOk()->assertSee(route('open-source.rust'));
});

it('hides the Rust page and its navigation from visitors without verified admin access', function (string $visitor) {
    if ($visitor === 'customer') {
        $this->actingAs(User::factory()->create(['email' => 'customer@example.com']));
    }

    if ($visitor === 'staff without an admin grant') {
        $this->actingAs(User::factory()->create(['email' => 'not-an-admin@spatie.be']));
    }

    if ($visitor === 'admin without Google verification') {
        $this->actingAsSpatie();
    }

    foreach (['/open-source/rust', '/open-source/rust.md', '/open-source/rust?'.config('og-image.preview_parameter').'=1'] as $url) {
        $this->get($url)->assertNotFound()->assertHeaderMissing('Location');
    }

    $this->getJson('/open-source/rust')->assertNotFound();
    $this->get('/open-source')->assertOk()->assertDontSee(route('open-source.rust'));
    $this->get('/open-source/packages')->assertOk()->assertDontSee(route('open-source.rust'));
})->with(['guest', 'customer', 'staff without an admin grant', 'admin without Google verification']);
