<?php

use App\Models\Repository;

it('lists public Go packages with Laravel first and links configured documentation', function () {
    Repository::withoutEvents(function () {
        foreach ([
            ['name' => 'browsershot-go', 'language' => 'Go'],
            ['name' => 'laravel-permission-go', 'language' => 'Go', 'type' => 'project'],
            ['name' => 'laravel-backup-go', 'language' => 'Go'],
            ['name' => 'crawler-go', 'language' => 'Go', 'docs_branches' => null],
            ['name' => 'laravel-permission', 'language' => 'PHP'],
            ['name' => 'staff-go', 'language' => 'Go', 'visibility' => 'staff'],
            ['name' => 'hidden-go', 'language' => 'Go', 'visible' => false],
        ] as $attributes) {
            Repository::factory()->create(array_merge(['visible' => true, 'docs_branches' => ['main' => 'v1']], $attributes));
        }
    });

    $this->get('/open-source/go')->assertOk()
        ->assertHeaderMissing('X-Robots-Tag')
        ->assertHeaderMissing('Site-Search-Do-Not-Index')
        ->assertSee('<title>Laravel Go | Spatie</title>', false)
        ->assertSee('<meta property="og:title" content="Laravel Go"/>', false)
        ->assertSeeInOrder(['Laravel Go</h2>', 'laravel-backup-go', 'laravel-permission-go', 'Framework-agnostic Go</h2>', 'browsershot-go', 'crawler-go'], false)
        ->assertSee(url('docs/laravel-permission-go'))
        ->assertSee(url('docs/browsershot-go'))
        ->assertSee('https://github.com/spatie/crawler-go')
        ->assertDontSee(url('docs/crawler-go'))
        ->assertDontSee('href="'.url('docs/laravel-permission').'"', false)
        ->assertDontSee('staff-go')
        ->assertDontSee('hidden-go');
});

it('serves an empty Go page and public variants linked from public navigation', function () {
    foreach (['/open-source/go', '/open-source/go.md', '/open-source/go?'.config('og-image.preview_parameter').'=1'] as $url) {
        $this->get($url)->assertOk()->assertHeaderMissing('Location');
    }

    $this->get('/open-source/go')->assertSee('The first packages in this group are on their way.');
    $this->getJson('/open-source/go')->assertOk();

    foreach (['/', '/open-source', '/open-source/packages', '/open-source/rust'] as $url) {
        $this->get($url)->assertOk()->assertSee(route('open-source.go'));
    }
});
