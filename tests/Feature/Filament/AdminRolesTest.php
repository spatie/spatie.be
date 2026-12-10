<?php

use App\Domain\Blog\Models\BlogPost;
use App\Enums\AdminRole;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\AdminAccessResource\Pages\ManageAdminAccess;
use App\Filament\Resources\Content\BlogPostResource;
use App\Filament\Resources\Content\BlogPostResource\Pages\EditBlogPost;
use App\Models\AdminAccess;
use App\Models\Member;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('restricts every registered resource and operation to the assigned role', function (AdminRole $role) {
    $user = $this->actingAsAdmin();
    $user->adminAccess()->update(['role' => $role]);

    foreach (Filament::getPanel('admin')->getResources() as $resource) {
        $allowed = $role === AdminRole::FullAccess || $resource === BlogPostResource::class;
        $model = new ($resource::getModel());

        foreach (['viewAny', 'create', 'view', 'update', 'delete', 'deleteAny', 'restore', 'forceDelete', 'reorder'] as $ability) {
            expect($resource::can($ability, $model))->toBe($allowed, "{$role->value}: {$resource} {$ability}");
        }

        if (! $allowed) {
            foreach (array_intersect(['index', 'create'], array_keys($resource::getPages())) as $page) {
                $this->get($resource::getUrl($page))->assertForbidden();
            }
        }
    }

    expect(Dashboard::canAccess())->toBe($role === AdminRole::FullAccess);
    $this->get(BlogPostResource::getUrl())->assertOk();
})->with(AdminRole::cases());

it('lands writers on blog posts without exposing other navigation or staff privileges', function () {
    $user = $this->actingAsAdmin();
    $user->adminAccess()->update(['role' => AdminRole::Writer]);
    Member::factory()->create(['email' => $user->email, 'github' => $user->github_username]);

    $this->get('/admin')->assertRedirect(BlogPostResource::getUrl());
    $response = $this->get(BlogPostResource::getUrl())->assertOk();
    $document = Dom\HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
    $links = array_map(fn ($link) => $link->getAttribute('href'), iterator_to_array($document->querySelectorAll('.fi-sidebar-nav a')));
    expect($links)->toBe([BlogPostResource::getUrl()]);
    expect($user->isAdmin())->toBeFalse();
    expect($user->isSpatieMember())->toBeFalse();
    expect($user->canImpersonate())->toBeFalse();
    $this->getJson('/api/members')->assertUnauthorized();
    $this->postJson('/api/tokens', ['name' => 'writer-token'])->assertUnauthorized();
});

it('lets full-access users assign and change roles but preserves the last full-access address', function () {
    $user = $this->actingAsAdmin();
    $fullAccess = $user->adminAccess()->sole();

    Livewire::test(ManageAdminAccess::class)
        ->callAction('create', data: ['email' => 'writer@spatie.be', 'role' => 'writer'])
        ->assertHasNoActionErrors();
    $writer = AdminAccess::where('email', 'writer@spatie.be')->sole();
    expect($writer->role)->toBe(AdminRole::Writer);

    Livewire::test(ManageAdminAccess::class)
        ->callAction('create', data: ['email' => 'invalid@spatie.be', 'role' => 'super-admin'])
        ->assertHasActionErrors(['role']);
    expect(AdminAccess::where('email', 'invalid@spatie.be')->exists())->toBeFalse();

    Livewire::test(ManageAdminAccess::class)
        ->callAction(TestAction::make('edit')->table($fullAccess), data: ['role' => 'writer'])
        ->assertHasActionErrors(['role']);
    expect(fn () => $fullAccess->revoke())->toThrow(ValidationException::class);
    expect($fullAccess->fresh()->role)->toBe(AdminRole::FullAccess);

    Livewire::test(ManageAdminAccess::class)
        ->callAction(TestAction::make('edit')->table($writer), data: ['role' => 'full-access'])
        ->assertHasNoActionErrors();
    expect($writer->fresh()->role)->toBe(AdminRole::FullAccess);

    Livewire::test(ManageAdminAccess::class)
        ->callAction(TestAction::make('edit')->table($writer), data: ['role' => 'writer'])
        ->assertHasNoActionErrors();
    expect($writer->fresh()->role)->toBe(AdminRole::Writer);

    Livewire::test(ManageAdminAccess::class)
        ->callAction(TestAction::make('delete')->table($writer))->assertHasNoActionErrors();
    expect($writer->fresh())->toBeNull();
});

it('blocks stale Livewire access-management writes immediately after demotion', function (bool $demote) {
    $user = $this->actingAsAdmin();
    AdminAccess::create(['email' => 'other@spatie.be']);
    $response = $this->get(route('filament.admin.resources.admin-accesses.index'))->assertOk();
    $document = Dom\HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
    $snapshot = $document->querySelector('[wire\\:snapshot*="ManageAdminAccess"]')->getAttribute('wire:snapshot');
    Livewire::flushState();

    $mounted = $this->postJson(Livewire::getUpdateUri(), ['components' => [[
        'snapshot' => $snapshot, 'updates' => [],
        'calls' => [['method' => 'mountAction', 'params' => ['create']]],
    ]]], ['X-Livewire' => 'true'])->assertOk();

    if ($demote) {
        $user->adminAccess()->sole()->changeRole(AdminRole::Writer);
    }

    Livewire::flushState();
    $result = $this->postJson(Livewire::getUpdateUri(), ['components' => [[
        'snapshot' => $mounted->json('components.0.snapshot'),
        'updates' => ['mountedActions.0.data.email' => 'escalated@spatie.be', 'mountedActions.0.data.role' => 'full-access'],
        'calls' => [['method' => 'callMountedAction', 'params' => []]],
    ]]], ['X-Livewire' => 'true']);

    $demote ? $result->assertForbidden() : $result->assertOk();
    expect(AdminAccess::where('email', 'escalated@spatie.be')->exists())->toBe(! $demote);
})->with([false, true]);

it('blocks stale dashboard requests after demotion', function (bool $demote) {
    $user = $this->actingAsAdmin();
    $response = $this->get('/admin')->assertOk();
    $document = Dom\HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
    $snapshot = $document->querySelector('[wire\\:snapshot*="Dashboard"]')->getAttribute('wire:snapshot');

    if ($demote) {
        $user->adminAccess()->update(['role' => AdminRole::Writer]);
    }

    Livewire::flushState();
    $result = $this->postJson(Livewire::getUpdateUri(), ['components' => [[
        'snapshot' => $snapshot, 'updates' => [],
        'calls' => [['method' => '$refresh', 'params' => []]],
    ]]], ['X-Livewire' => 'true']);

    $demote ? $result->assertForbidden() : $result->assertOk();
})->with([false, true]);

it('lets a writer delete a blog post through its actual editor action', function () {
    $user = $this->actingAsAdmin();
    $user->adminAccess()->update(['role' => AdminRole::Writer]);
    $post = BlogPost::factory()->create();

    Livewire::test(EditBlogPost::class, ['record' => $post->id])
        ->callAction('delete')->assertHasNoActionErrors();

    $this->assertSoftDeleted($post);
    $this->get(route('blog.show', $post->slug))->assertNotFound();
});

it('migrates existing approvals to full access without adding approvals', function () {
    $originalConnection = DB::getDefaultConnection();
    config()->set('database.connections.role_migration', ['driver' => 'sqlite', 'database' => ':memory:']);
    DB::setDefaultConnection('role_migration');

    try {
        Schema::create('admin_accesses', function ($table) {
            $table->id();
            $table->string('email');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('google_id')->nullable();
        });
        DB::table('admin_accesses')->insert([
            ['email' => 'bound@spatie.be', 'user_id' => 42, 'google_id' => 'bound-google'],
            ['email' => 'pending@spatie.be', 'user_id' => null, 'google_id' => null],
        ]);

        (require database_path('migrations/2026_12_10_100000_add_role_to_admin_accesses_table.php'))->up();

        expect(DB::table('admin_accesses')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all())->toBe([
            ['id' => 1, 'email' => 'bound@spatie.be', 'user_id' => 42, 'google_id' => 'bound-google', 'role' => 'full-access'],
            ['id' => 2, 'email' => 'pending@spatie.be', 'user_id' => null, 'google_id' => null, 'role' => 'full-access'],
        ]);
    } finally {
        DB::setDefaultConnection($originalConnection);
        DB::purge('role_migration');
    }
});
