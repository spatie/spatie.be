<?php

namespace Http\Controllers;

use App\Docs\DocsImporter;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MarkdownResponse\Middleware\RewriteMarkdownUrls;
use Tests\Docs\Support\FakeGitHubDocs;

it('returns 404 for public packages without usable hosted docs', function (array $files) {
    Storage::fake('docs');
    config(['docs.cache_store' => 'array']);

    app(Kernel::class)->prependMiddleware(RewriteMarkdownUrls::class);
    DB::table('repositories')->insert(['name' => 'laravel-csp', 'visibility' => 'public']);

    foreach ($files as $path => $contents) {
        Storage::disk('docs')->put("laravel-csp/{$path}", $contents);
    }

    foreach ([
        '/docs/laravel-csp',
        '/docs/laravel-csp/v3',
        '/docs/laravel-csp/v3/introduction',
        '/docs/laravel-csp/introduction',
        '/docs/laravel-csp/basic-usage/example',
        '/docs/laravel-csp/v3/introduction.md',
    ] as $url) {
        $this->get($url)->assertNotFound()->assertHeaderMissing('Location');
    }

    $this->get('/docs/laravel-csp', ['Accept' => 'text/markdown'])->assertNotFound();
})->with([
    'no imported files' => [[]],
    'repository metadata only' => [['_index.md' => "---\ntitle: laravel-csp\n---\n"]],
    'version metadata without pages' => [[
        '_index.md' => "---\ntitle: laravel-csp\n---\n",
        'v3/_index.md' => "---\ntitle: v3\ngithubUrl: https://github.com/spatie/laravel-csp\nbranch: main\n---\n",
    ]],
]);

it('renders Markdown in HTML alerts without changing raw HTML or code examples', function () {
    Storage::fake('docs');
    Storage::fake('docs-assets');

    config()->set('docs.cache_store', 'array');
    config()->set('markdown.cache_store', 'array');

    $markdown = <<<'MARKDOWN'
<div class="alert -warning">
Be very careful with `--only-db` and `--only-files`. The package **does not** distinguish partial backups.
</div>

<div class="alert -info">
Read the [backup docs](/laravel-backup/v9/introduction).

A second *paragraph*.
</div>

<div class="alert -warning">

An already parsed **warning**.

</div>

<div class="alert -info">
<p>Existing <strong>HTML</strong>.</p>
</div>

<div class="example">
Keep **raw Markdown** untouched.
</div>

```html
<div class="alert -warning">
Keep **example Markdown** untouched.
</div>
```
MARKDOWN;

    FakeGitHubDocs::make()->branch('spatie/laravel-backup', 'main', FakeGitHubDocs::docsForVersion('v9', $markdown));

    app(DocsImporter::class)->import([
        'name' => 'laravel-backup',
        'repository' => 'spatie/laravel-backup',
        'branches' => ['main' => 'v9'],
        'category' => 'Laravel',
    ]);

    $this->get('/docs/laravel-backup/v9/introduction')
        ->assertOk()
        ->assertSee('Be very careful with <code>--only-db</code> and <code>--only-files</code>. The package <strong>does not</strong>', escape: false)
        ->assertSee('href="/docs/laravel-backup/v9/introduction"', escape: false)
        ->assertSee('A second <em>paragraph</em>.', escape: false)
        ->assertSee('An already parsed <strong>warning</strong>.', escape: false)
        ->assertSee('<p>Existing <strong>HTML</strong>.</p>', escape: false)
        ->assertSee('Keep **raw Markdown** untouched.')
        ->assertSee('Keep **example Markdown** untouched.');
});

it('can load the docs', function () {
    $this
        ->get(route('docs'))
        ->assertOk()
        ->assertSee('lighthouse-php')
        ->assertSee('laravel-comments')
        ->assertSee('laravel-backup')
        ->assertSee('laravel-data')
    ;
});

it('lists Rust docs in their own category and serves the configured version', function () {
    Storage::fake('docs');
    Storage::fake('docs-assets');

    $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
        ->prependMiddleware(\Spatie\MarkdownResponse\Middleware\RewriteMarkdownUrls::class);

    config()->set('docs.cache_store', 'array');
    config()->set('markdown.cache_store', 'array');

    $repository = collect(config('docs.repositories'))->firstWhere('name', 'rust-crawler');

    $files = [
        '_index.md' => "---\ntitle: v1\nslogan: Crawl the web using Rust\ngithubUrl: https://github.com/spatie/rust-crawler\nbranch: main\n---\n",
        'introduction.md' => "---\ntitle: Introduction\nweight: 1\n---\n\n[Setup](installation-setup.md)\n",
        'installation-setup.md' => "---\ntitle: Installation & setup\nweight: 2\n---\n\n```rust,no_run\nlet crawler = Crawler::new();\n```\n",
        'basic-usage/_index.md' => "---\ntitle: Basic usage\nweight: 3\n---\n",
        'basic-usage/first-crawl.md' => "---\ntitle: First crawl\nweight: 1\n---\n\n[Setup](../installation-setup.md#library)\n[Next](next.md?example=1#code)\n[Source](https://github.com/spatie/rust-crawler/blob/main/README.md)\n",
    ];

    $gitHub = FakeGitHubDocs::make()->branch('spatie/rust-crawler', 'main', $files);

    app(DocsImporter::class)->import($repository);

    $gitHub->branch('spatie/image-optimizer-rust', 'main', [
        '_index.md' => "---\ntitle: v1\nslogan: Optimize images from Rust\ngithubUrl: https://github.com/spatie/image-optimizer-rust\nbranch: main\n---\n",
        'introduction.md' => "---\ntitle: Introduction\nweight: 1\n---\n\nRun native image optimizers from Rust.\n",
    ]);

    app(DocsImporter::class)->import(collect(config('docs.repositories'))->firstWhere('name', 'image-optimizer-rust'));

    foreach (['laravel-backup', 'crawler', 'image'] as $name) {
        $phpRepository = collect(config('docs.repositories'))->firstWhere('name', $name);
        $version = $phpRepository['branches']['main'];
        $gitHub->branch($phpRepository['repository'], 'main', FakeGitHubDocs::docsForVersion($version));
        $phpRepository['branches'] = ['main' => $version];
        app(DocsImporter::class)->import($phpRepository);
    }

    $this->get('/docs')
        ->assertOk()
        ->assertSeeInOrder(['Laravel packages', 'laravel-backup', 'PHP packages', 'crawler', 'image', 'Rust packages', 'image-optimizer-rust', 'rust-crawler', 'Other packages'])
        ->assertSee('id="rust"', escape: false)
        ->assertSee('Crawl the web using Rust')
        ->assertSee('Optimize images from Rust')
        ->assertDontSee('temporary-directory-rust')
        ->assertSee('href="'.url('/docs/image-optimizer-rust').'"', escape: false)
        ->assertSee('href="'.url('/docs/rust-crawler').'"', escape: false);

    $this->get('/docs/image-optimizer-rust')
        ->assertRedirect('/docs/image-optimizer-rust/v1/introduction');

    $this->get('/docs/image-optimizer-rust/v1/introduction')
        ->assertOk()
        ->assertSee('Run native image optimizers from Rust.');

    $this->get('/docs/rust-crawler')
        ->assertRedirect('/docs/rust-crawler/v1/introduction');

    $this->get('/docs/rust-crawler/v1/introduction')
        ->assertOk()
        ->assertSee('href="installation-setup"', escape: false);

    $this->get('/docs/rust-crawler/v1/installation-setup')
        ->assertOk()
        ->assertSee('data-lang="rust"', escape: false)
        ->assertSee('tabindex="0"', escape: false)
        ->assertSee('<span class="hl-keyword">let</span> crawler = <span class="hl-type">Crawler</span>::<span class="hl-property">new</span>();', escape: false);

    $this->get('/docs/rust-crawler/v1/basic-usage/first-crawl')
        ->assertOk()
        ->assertSee('href="../installation-setup#library"', escape: false)
        ->assertSee('href="next?example=1#code"', escape: false)
        ->assertSee('href="https://github.com/spatie/rust-crawler/blob/main/README.md"', escape: false);

    foreach (['rust-crawler', 'image-optimizer-rust'] as $name) {
        foreach (['v0', 'v0.2'] as $version) {
            foreach (['introduction', 'installation-setup', 'basic-usage/first-crawl', 'introduction.md'] as $page) {
                $this->get("/docs/{$name}/{$version}/{$page}")
                    ->assertMovedPermanently("/docs/{$name}/v1/{$page}");
            }

            $this->get("/docs/{$name}/{$version}")
                ->assertMovedPermanently("/docs/{$name}/v1/introduction");
        }
    }
});

it('renders Rust doctest examples without their hidden setup', function (string $language) {
    Storage::fake('docs');
    Storage::fake('docs-assets');

    config()->set('docs.cache_store', 'array');
    config()->set('markdown.cache_store', 'array');

    $source = <<<'RUST'
# use example::Builder;
#
    # let setup = Builder::new();
    #
#[derive(Debug)]
#![allow(dead_code)]
let text = r##"
## visible hash
    ## indented hash
###
##
#not_hidden
#	tab_after_hash
"##;
let literal = r#"a # literal"#;
let html = "<html><head></head><body>Example</body></html>";
# Ok::<(), Box<dyn std::error::Error>>(())
RUST;

    $expected = <<<'RUST'
#[derive(Debug)]
#![allow(dead_code)]
let text = r##"
# visible hash
    # indented hash
##
#
#not_hidden
#	tab_after_hash
"##;
let literal = r#"a # literal"#;
let html = "<html><head></head><body>Example</body></html>";
RUST;

    $php = "# a PHP comment\n## another PHP comment\n#\n#[Attribute]\n";
    $markdown = "```{$language}\n{$source}\n```\n\n```php\n{$php}```\n\n`{rust}# inline code`\n";

    FakeGitHubDocs::make()->branch('spatie/laravel-backup', 'main', FakeGitHubDocs::docsForVersion('v9', $markdown));

    app(DocsImporter::class)->import([
        'name' => 'laravel-backup',
        'repository' => 'spatie/laravel-backup',
        'branches' => ['main' => 'v9'],
        'category' => 'Laravel',
    ]);

    $response = $this->get('/docs/laravel-backup/v9/introduction')->assertOk();

    preg_match_all('~<pre\b[^>]*>(.*?)</pre>~s', $response->getContent(), $blocks);

    $code = array_map(fn (string $html) => html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5), $blocks[1]);

    expect($code)->toBe([$expected."\n", $php]);
    expect(html_entity_decode(strip_tags($response->getContent()), ENT_QUOTES | ENT_HTML5))->toContain('# inline code');

    $this->get('/docs/laravel-backup/v9/introduction', ['Accept' => 'text/markdown'])
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
        ->assertSee("```\n{$expected}\n```", escape: false)
        ->assertSee("```\n{$php}```", escape: false)
        ->assertDontSee('# use example::Builder;', escape: false)
        ->assertDontSee('# let setup', escape: false);
})->with(['rust', 'rs', 'rust,no_run', 'rs,ignore']);

it('highlights Go examples and preserves their source including generics and literals', function (string $language) {
    Storage::fake('docs');
    Storage::fake('docs-assets');

    config()->set('docs.cache_store', 'array');
    config()->set('markdown.cache_store', 'array');

    $source = <<<'GO'
package example

// Query[T] should not be highlighted inside comments.
func Find[T any](input string) ([]T, error) {
    /* return nil, nil */
    text := "escaped \"string\" and // not a comment"
    raw := `<html>
func NotCode[T any]() {}
</html>`
    letter := 'é'
    quote := '\''
    return querybuilder.For(model.Query[T](), input).Get(r)
}
GO;

    $markdown = "```{$language}\n{$source}\n```\n";

    FakeGitHubDocs::make()->branch('spatie/laravel-backup', 'main', FakeGitHubDocs::docsForVersion('v9', $markdown));

    app(DocsImporter::class)->import([
        'name' => 'laravel-backup',
        'repository' => 'spatie/laravel-backup',
        'branches' => ['main' => 'v9'],
        'category' => 'Laravel',
    ]);

    $response = $this->get('/docs/laravel-backup/v9/introduction')
        ->assertOk()
        ->assertSee('data-lang="go"', escape: false)
        ->assertSee('<span class="hl-keyword">func</span>', escape: false)
        ->assertSee('<span class="hl-property">Find</span>', escape: false)
        ->assertSee('<span class="hl-property">Query</span>[<span class="hl-type">T</span>]', escape: false)
        ->assertSee('<span class="hl-type">any</span>', escape: false)
        ->assertSee('<span class="hl-comment">// Query[T] should not be highlighted inside comments.</span>', escape: false)
        ->assertSee('<span class="hl-value">`&lt;html&gt;'."\nfunc NotCode[T any]() {}\n".'&lt;/html&gt;`</span>', escape: false);

    preg_match('~<pre\b[^>]*>(.*?)</pre>~s', $response->getContent(), $block);

    expect(html_entity_decode(strip_tags($block[1]), ENT_QUOTES | ENT_HTML5))->toBe($source."\n");
})->with(['go', 'golang']);

it('preserves inline placeholders while highlighting recognized language prefixes', function () {
    Storage::fake('docs');
    Storage::fake('docs-assets');

    config()->set('docs.cache_store', 'array');
    config()->set('markdown.cache_store', 'array');

    $examples = [
        '{relation}_{function}_{column}' => '{relation}_{function}_{column}',
        '{resource}.{action}.{target}' => '{resource}.{action}.{target}',
        '{php}$value' => '$value',
        '{js}const value = 42;' => 'const value = 42;',
        '{rust}let value: Vec<String> = vec![];' => 'let value: Vec<String> = vec![];',
        '{rs}let value = 42;' => 'let value = 42;',
        '{txt}<literal>' => '<literal>',
        '{text}<literal>' => '<literal>',
        '{unknown}<literal>' => '{unknown}<literal>',
    ];
    $markdown = implode("\n\n", array_map(fn (string $code) => "`{$code}`", array_keys($examples)));

    FakeGitHubDocs::make()->branch('spatie/laravel-backup', 'main', FakeGitHubDocs::docsForVersion('v9', $markdown));

    app(DocsImporter::class)->import([
        'name' => 'laravel-backup',
        'repository' => 'spatie/laravel-backup',
        'branches' => ['main' => 'v9'],
        'category' => 'Laravel',
    ]);

    $response = $this->get('/docs/laravel-backup/v9/introduction')->assertOk();
    preg_match_all('~<code>(.*?)</code>~s', $response->getContent(), $codes);

    expect(array_map(fn (string $html) => html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5), $codes[1]))
        ->toBe(array_values($examples));
    expect($codes[1][2])->toContain('class="hl-variable"');

    $response = $this->get('/docs/laravel-backup/v9/introduction', ['Accept' => 'text/markdown'])->assertOk();

    foreach ($examples as $expected) {
        $response->assertSee("`{$expected}`", escape: false);
    }
});

it('shows a docs page while only loading the docs of its repository', function () {
    Storage::fake('docs');
    Storage::fake('docs-assets');

    config()->set('docs.cache_store', 'array');

    FakeGitHubDocs::make()->branch('spatie/laravel-backup', 'main', FakeGitHubDocs::docsForVersion('v9'));

    app(DocsImporter::class)->import([
        'name' => 'laravel-backup',
        'repository' => 'spatie/laravel-backup',
        'branches' => ['main' => 'v9'],
        'category' => 'Laravel',
    ]);

    $this
        ->get('/docs/laravel-backup/v9/basic-usage/taking-backups')
        ->assertOk()
        ->assertHeader('Link', '<'.url('/docs/laravel-backup/v9/basic-usage/taking-backups.md').'>; rel="alternate"; type="text/markdown"')
        ->assertSee('Taking backups')
        ->assertSee('Run the backup command.')
        ->assertDontSee('Introduction text');

    expect(Cache::store('array')->has('docs.pages.laravel-medialibrary'))->toBeFalse();
});

it('returns 404 for docs URLs containing route placeholders', function () {
    Storage::fake('docs');
    Storage::fake('docs-assets');

    config()->set('docs.cache_store', 'array');

    FakeGitHubDocs::make()->branch('spatie/laravel-backup', 'main', FakeGitHubDocs::docsForVersion('v9'));

    app(DocsImporter::class)->import([
        'name' => 'laravel-backup',
        'repository' => 'spatie/laravel-backup',
        'branches' => ['main' => 'v9'],
        'category' => 'Laravel',
    ]);

    foreach ([
        '/docs/laravel-backup/{alias}',
        '/docs/laravel-backup/v%7Bmajor%7D/introduction',
        '/docs/laravel-backup/v99/{slug}',
    ] as $url) {
        $this->get($url)->assertNotFound();
    }
});

it('handles a markdown head request for a docs page', function () {
    Storage::fake('docs');
    Storage::fake('docs-assets');

    config()->set('docs.cache_store', 'array');

    FakeGitHubDocs::make()->branch('spatie/laravel-backup', 'main', FakeGitHubDocs::docsForVersion('v9'));

    app(DocsImporter::class)->import([
        'name' => 'laravel-backup',
        'repository' => 'spatie/laravel-backup',
        'branches' => ['main' => 'v9'],
        'category' => 'Laravel',
    ]);

    $this
        ->call('HEAD', '/docs/laravel-backup/v9/basic-usage/taking-backups', server: ['HTTP_ACCEPT' => 'text/markdown'])
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
        ->assertHeaderMissing('Content-Signal');
});

it('links the images of a docs page to the bucket when the assets are stored in a bucket', function () {
    Storage::fake('docs');
    Storage::fake('docs-assets');

    config()->set('docs.cache_store', 'array');

    $introduction = implode("\n\n", [
        '![Header](/docs/laravel-backup/v9/images/header.png)',
        '<img src="/docs/laravel-backup/v9/images/my%20image.png">',
        '<img src="/docs/laravel-backup/v9/images/../../../medialibrary/1/image.png">',
        '<img src="/docs/laravel-medialibrary/v9/images/header.jpg">',
    ]);

    FakeGitHubDocs::make()->branch('spatie/laravel-backup', 'main', FakeGitHubDocs::docsForVersion('v9', $introduction));

    app(DocsImporter::class)->import([
        'name' => 'laravel-backup',
        'repository' => 'spatie/laravel-backup',
        'branches' => ['main' => 'v9'],
        'category' => 'Laravel',
    ]);

    storeDiskInPublicBucket('docs-assets', 'docs');

    $this
        ->get('/docs/laravel-backup/v9/introduction')
        ->assertOk()
        ->assertSee('src="https://public-bucket.example.com/docs/laravel-backup/v9/images/header.png"', escape: false)
        ->assertSee('src="https://public-bucket.example.com/docs/laravel-backup/v9/images/my%20image.png"', escape: false)
        ->assertSee('src="/docs/laravel-backup/v9/images/../../../medialibrary/1/image.png"', escape: false)
        ->assertSee('src="/docs/laravel-medialibrary/v9/images/header.jpg"', escape: false);
});

it('keeps the images of a docs page on the site when the assets are stored locally', function () {
    Storage::fake('docs');
    Storage::fake('docs-assets');

    config()->set('docs.cache_store', 'array');

    FakeGitHubDocs::make()->branch('spatie/laravel-backup', 'main', FakeGitHubDocs::docsForVersion('v9', '![Header](/docs/laravel-backup/v9/images/header.png)'));

    app(DocsImporter::class)->import([
        'name' => 'laravel-backup',
        'repository' => 'spatie/laravel-backup',
        'branches' => ['main' => 'v9'],
        'category' => 'Laravel',
    ]);

    $this
        ->get('/docs/laravel-backup/v9/introduction')
        ->assertOk()
        ->assertSee('src="/docs/laravel-backup/v9/images/header.png"', escape: false);
});
