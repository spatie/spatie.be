<?php

use App\Domain\Blog\Models\BlogPost;
use App\Models\Repository;

it('lists public Rust packages with Laravel first and links every package to its docs', function () {
    Repository::withoutEvents(function () {
        foreach ([
            ['name' => 'browsershot-rust', 'language' => 'Rust'],
            ['name' => 'laravel-permission-rust', 'language' => 'Rust', 'type' => 'project'],
            ['name' => 'laravel-backup-rust', 'language' => 'Rust'],
            ['name' => 'laravel-permission', 'language' => 'PHP'],
            ['name' => 'staff-rust', 'language' => 'Rust', 'visibility' => 'staff'],
            ['name' => 'hidden-rust', 'language' => 'Rust', 'visible' => false],
        ] as $attributes) {
            Repository::factory()->create(array_merge(['visible' => true], $attributes));
        }
    });

    $this->get('/open-source/rust')->assertOk()
        ->assertSeeInOrder(['Laravel Rust</h2>', 'laravel-backup-rust', 'laravel-permission-rust', 'Framework-agnostic Rust</h2>', 'browsershot-rust'], false)
        ->assertSee(url('docs/laravel-permission-rust'))
        ->assertSee(url('docs/browsershot-rust'))
        ->assertSee(route('docs').'#rust')
        ->assertDontSee('href="'.url('docs/laravel-permission').'"', false)
        ->assertDontSee('staff-rust')
        ->assertDontSee('hidden-rust');

    $this->get('/open-source')->assertOk()->assertSee(route('open-source.rust'));
});

it('links the announcement only while it is published and not scheduled for the future', function () {
    $this->freezeTime();
    $post = BlogPost::factory()->create([
        'slug' => 'weve-brought-our-packages-to-rust',
        'published' => false,
        'published_at' => now(),
    ]);
    $url = route('blog.show', $post->slug);

    $this->get('/open-source/rust')->assertOk()->assertDontSee($url);

    $post->update(['published' => true, 'published_at' => now()->addDay()]);
    $this->get('/open-source/rust')->assertOk()->assertDontSee($url);

    $post->update(['published_at' => now()]);
    $this->get('/open-source/rust')->assertOk()->assertSee($url);

    $post->delete();
    $this->get('/open-source/rust')->assertOk()->assertDontSee($url);
});
