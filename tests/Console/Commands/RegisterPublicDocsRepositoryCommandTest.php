<?php

use App\Models\Ad;
use App\Models\Repository;
use Illuminate\Support\Facades\Storage;
use Tests\Docs\Support\FakeGitHubDocs;

it('registers and updates public Go packages whose docs can be imported and read', function () {
    Storage::fake('github_ads');
    Storage::fake('docs');
    Storage::fake('docs-assets');
    config(['docs.cache_store' => 'array']);

    $arguments = [
        'name' => 'temporary-directory-go',
        'description' => 'Quickly create, use and delete temporary directories in Go',
        '--language' => 'Go',
    ];

    $this->artisan('docs:register-public', $arguments)->assertSuccessful();
    $this->artisan('docs:register-public', array_merge($arguments, ['description' => 'Updated package description']))->assertSuccessful();

    $repository = Repository::where('name', 'temporary-directory-go')->sole();
    expect($repository->description)->toBe('Updated package description');
    expect($repository->visibility)->toBe('public');
    expect($repository->type)->toBe('package');
    expect($repository->docs_branches)->toBe(['main' => 'v1']);
    expect($repository->docs_category)->toBe('Go');
    expect($repository->documentation_url)->toBe(url('docs/temporary-directory-go/v1/introduction'));

    FakeGitHubDocs::make()->branch('spatie/temporary-directory-go', 'main', FakeGitHubDocs::docsForVersion('v1', 'Create a temporary directory.'));
    $this->artisan('docs:import', ['--repo' => 'spatie/temporary-directory-go'])->assertSuccessful();

    $this->get('/open-source/go')->assertOk()->assertSee('temporary-directory-go');
    $this->get('/open-source/packages?language=Go')->assertOk()->assertSee('temporary-directory-go');
    $this->get('/docs/temporary-directory-go/v1/introduction')->assertOk()->assertSee('Create a temporary directory.');
    $this->get('/docs/temporary-directory-go/v1/basic-usage/taking-backups')->assertOk()->assertSee('Run the backup command.');
});

it('serves an active ad immediately after registration and preserves it on updates', function () {
    Storage::fake('github_ads');
    Ad::factory()->inactive()->create();
    $ad = Ad::factory()->active()->create();
    $arguments = [
        'name' => 'period-go',
        'description' => 'Compare periods in Go',
        '--language' => 'Go',
    ];

    $this->artisan('docs:register-public', $arguments)->assertSuccessful();

    $this->get('/github-ad-image/period-go.jpg')
        ->assertOk()
        ->assertStreamedContent(Storage::disk('github_ads')->get($ad->image));

    $ad->update(['active' => false]);
    Ad::factory()->active()->create();
    $this->artisan('docs:register-public', $arguments)->assertSuccessful();

    expect(Repository::where('name', 'period-go')->sole()->ad_id)->toBe($ad->id);
    $this->get('/github-ad-image/period-go.jpg')
        ->assertOk()
        ->assertStreamedContent(Storage::disk('github_ads')->get($ad->image));
});

it('does not expose an existing restricted repository through public registration', function () {
    Repository::withoutEvents(fn () => Repository::factory()->create(['name' => 'internal-go', 'visibility' => 'staff']));

    $this->artisan('docs:register-public', [
        'name' => 'internal-go',
        'description' => 'A private package',
        '--language' => 'Go',
    ])->assertFailed();

    expect(Repository::where('name', 'internal-go')->sole()->visibility)->toBe('staff');
    $this->get('/open-source/go')->assertOk()->assertDontSee('internal-go');
});
