<?php

use App\Domain\Blog\Models\BlogPost;
use App\Enums\AdminRole;
use App\Filament\Resources\Content\BlogPostResource\Pages\CreateBlogPost;
use App\Filament\Resources\Content\BlogPostResource\Pages\EditBlogPost;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\LaravelUrlAiTransformer\Models\TransformationResult;

beforeEach(function () {
    Http::preventStrayRequests();
});

it('serves only published posts whose publication date has arrived across blog and feed', function () {
    $this->travelTo(now()->startOfSecond());
    $visible = BlogPost::factory()->create(['title' => 'Visible at the boundary', 'published_at' => now()]);
    $draft = BlogPost::factory()->create(['title' => 'Private draft title', 'published' => false]);
    $future = BlogPost::factory()->create(['title' => 'Future title', 'published_at' => now()->addSecond()]);

    foreach (['/blog', '/blog/all', '/feeds/blog', '/'] as $url) {
        $this->get($url)->assertSuccessful()->assertSee($visible->title)->assertDontSee($draft->title)->assertDontSee($future->title);
    }

    $this->get('/blog/'.$draft->slug)->assertNotFound();
    $this->get('/blog/'.$future->slug)->assertNotFound();
    $this->get('/blog/123-'.$visible->slug)->assertRedirect('/blog/'.$visible->slug)->assertStatus(301);
    $this->get('/feeds/blog')->assertSee('<id>'.url($visible->slug).'</id>', false);

    $this->travel(1)->seconds();
    $this->get('/blog/'.$future->slug)->assertSuccessful();
});

it('returns 404 for blog slugs without a post slug', function (string $slug) {
    $this->get("/blog/{$slug}")->assertNotFound();
})->with(['123', '123-', '123-%7Bslug%7D']);

it('edits Markdown in Filament and publishes, previews and unpublishes without stale pages', function (AdminRole $role) {
    $user = $this->actingAsAdmin();
    $user->adminAccess()->update(['role' => $role]);
    Livewire::test(CreateBlogPost::class)->fillForm([
        'title' => 'A local draft', 'slug' => 'a-local-draft',
        'markdown' => "## Hello\n\n```blade\n{{-- inside a view --}}\n```",
        'summary_markdown' => '**Summary**', 'published' => false,
    ])->call('create')->assertHasNoFormErrors();

    $post = BlogPost::query()->sole();
    $document = Dom\HTMLDocument::createFromString($post->html, LIBXML_NOERROR);
    expect(trim($document->querySelector('pre')->textContent))->toBe('{{-- inside a view --}}');
    $this->get('/blog/'.$post->slug)->assertNotFound();
    $this->get(route('blog.preview', $post))->assertSuccessful()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('Hello');

    Livewire::test(EditBlogPost::class, ['record' => $post->id])->fillForm([
        'published' => true, 'published_at' => now()->utc()->subMinute()->toDateTimeString(),
    ])->call('save')->assertHasNoFormErrors();
    $this->get('/blog/'.$post->slug)->assertSuccessful()->assertSee('Hello');
    $this->get('/blog')->assertSee('<strong>Summary</strong>', false);
    $this->get('/feeds/blog')->assertSee('A local draft');

    Livewire::test(EditBlogPost::class, ['record' => $post->id])->fillForm(['published' => false])->call('save')->assertHasNoFormErrors();
    $this->get('/blog/'.$post->slug)->assertNotFound();
    $this->get('/feeds/blog')->assertDontSee('A local draft');
    $this->app['auth']->forgetGuards();
    $this->get(route('blog.preview', $post))->assertRedirect();
})->with(AdminRole::cases());

it('does not register private blog previews as OG screenshot sources', function () {
    $this->actingAsAdmin();
    $post = BlogPost::factory()->create(['published' => false]);

    $this->get(route('blog.preview', $post))->assertOk()
        ->assertDontSee('data-og-image', false)
        ->assertDontSee('property="og:image"', false);

    $post->update(['published' => true, 'published_at' => now()->subMinute()]);

    $this->get(route('blog.preview', $post))->assertOk()
        ->assertDontSee('data-og-image', false)
        ->assertDontSee('property="og:image"', false);

    $response = $this->get(route('blog.show', $post->slug))->assertOk();
    preg_match('/data-og-hash="([a-f0-9]+)"/', $response->getContent(), $matches);

    expect($matches)->toHaveCount(2)
        ->and(Cache::get("og-image:{$matches[1]}")['url'])->toBe(route('blog.show', $post->slug));
});

it('stores a header on the media disk and serves it with responsive sources', function () {
    Storage::fake('medialibrary');
    $this->actingAsAdmin();
    $post = BlogPost::factory()->create();
    TransformationResult::create([
        'url' => route('blog.show', $post->slug),
        'type' => 'ldJson',
        'result' => '{"image":"https://content.spatie.be/assets/old-cover.png"}',
    ]);
    TransformationResult::create([
        'url' => url('/').'/',
        'type' => 'ldJson',
        'result' => '{"name":"Homepage structured data"}',
    ]);

    Livewire::test(EditBlogPost::class, ['record' => $post->id])
        ->fillForm(['header' => [UploadedFile::fake()->image('Laravel Cloud Cover.png', 1200, 800)]])
        ->call('save')->assertHasNoFormErrors();

    $post->refresh();
    $media = $post->headerMedia();
    expect($media)->not->toBeNull();
    expect($media->disk)->toBe('medialibrary');
    expect($media->file_name)->toMatch('/^laravel-cloud-cover-[a-z0-9]{6}\.png$/');
    Storage::disk('medialibrary')->assertExists($media->getPathRelativeToRoot());
    $this->get('/blog/'.$post->slug)->assertSuccessful()->assertSee($media->getUrl())
        ->assertSee('BlogPosting')->assertDontSee('content.spatie.be/assets/old-cover.png');
    $this->get('/')->assertSuccessful()->assertSee('Homepage structured data');

    Livewire::test(EditBlogPost::class, ['record' => $post->id])
        ->fillForm(['header' => [UploadedFile::fake()->image('replacement.png', 800, 600)]])
        ->call('save')->assertHasNoFormErrors();

    expect($post->refresh()->headerMedia()->id)->not->toBe($media->id);
    Storage::disk('medialibrary')->assertExists($media->getPathRelativeToRoot());
    expect($media->refresh()->collection_name)->toBe('attachments');

    Livewire::test(EditBlogPost::class, ['record' => $post->id])
        ->fillForm(['header' => []])->call('save')->assertHasNoFormErrors();

    expect($post->refresh()->header_image)->toBeNull();
    expect($post->media()->count())->toBe(2);
});

it('lets writers upload images before creating a draft and keeps them through validation', function () {
    Storage::fake('medialibrary');
    $user = $this->actingAsAdmin();
    $user->adminAccess()->update(['role' => AdminRole::Writer]);
    $page = Livewire::test(CreateBlogPost::class);
    $urls = [];

    ob_start();
    imageavif(imagecreatetruecolor(32, 16));
    $avif = UploadedFile::fake()->createWithContent('diagram.avif', ob_get_clean());

    foreach ([UploadedFile::fake()->image('cover.png', 120, 60), $avif, UploadedFile::fake()->image('removed.jpg')] as $file) {
        $page->set('componentFileAttachments.data.markdown', $file)
            ->call('callSchemaComponentMethod', 'form.markdown', 'saveUploadedFileAttachmentAndGetUrl')
            ->assertReturned(fn ($url) => is_string($url) && str_contains($url, 'signature=') && str_ends_with($url, '.'.$file->guessExtension()));
        $urls[] = $page->effects['returns'][0];
    }

    expect(BlogPost::count())->toBe(0);
    expect(Storage::disk('medialibrary')->allFiles())->toBeEmpty();

    $page->fillForm([
        'title' => 'Images before saving', 'slug' => 'all', 'published' => false,
        'markdown' => "![Cover]({$urls[0]})\n\n![Diagram]({$urls[1]})",
    ])->call('create')->assertHasFormErrors(['slug']);
    expect(BlogPost::count())->toBe(0);

    $page->fillForm(['slug' => 'images-before-saving'])->call('create')->assertHasNoFormErrors();
    $post = BlogPost::query()->sole();
    $media = $post->getMedia('attachments');

    expect($post->published)->toBeFalse();
    expect($media)->toHaveCount(2);
    expect($media->pluck('mime_type')->all())->toBe(['image/png', 'image/avif']);
    expect($post->markdown)->toBe("![Cover]({$media[0]->getUrl()})\n\n![Diagram]({$media[1]->getUrl()})");
    expect($post->html)->not->toContain('signature=');

    foreach ($media as $image) {
        Storage::disk('medialibrary')->assertExists($image->getPathRelativeToRoot());
    }

    $this->get(route('blog.preview', $post))->assertOk()->assertSee($media[0]->getUrl())->assertSee($media[1]->getUrl());
    $this->get(route('blog.show', $post->slug))->assertNotFound();
});

it('rejects invalid images before creating a draft', function (string $kind) {
    Storage::fake('medialibrary');
    $user = $this->actingAsAdmin();
    $user->adminAccess()->update(['role' => AdminRole::Writer]);
    $file = $kind === 'oversized'
        ? UploadedFile::fake()->image('large.png')->size(12289)
        : UploadedFile::fake()->createWithContent('unsafe.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

    Livewire::test(CreateBlogPost::class)
        ->set('componentFileAttachments.data.markdown', $file)
        ->call('callSchemaComponentMethod', 'form.markdown', 'saveUploadedFileAttachmentAndGetUrl')
        ->assertReturned(null);

    expect(BlogPost::count())->toBe(0);
    expect(Storage::disk('medialibrary')->allFiles())->toBeEmpty();
})->with(['oversized', 'unsupported']);

it('rejects reserved blog routes in the editor', function (string $slug) {
    $this->actingAsAdmin();
    Livewire::test(CreateBlogPost::class)->fillForm([
        'title' => 'Reserved', 'slug' => $slug, 'markdown' => 'Body',
    ])->call('create')->assertHasFormErrors(['slug']);
    expect(BlogPost::count())->toBe(0);
})->with(['all', 'authors']);
