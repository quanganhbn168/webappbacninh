<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContributorTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_admin_guard_roles_grant_access_and_shield_controls_permissions(): void
    {
        $panel = filament()->getPanel('admin');
        $user = User::factory()->create();
        $this->assertFalse($user->canAccessPanel($panel));
        $user->assignRole(Role::findOrCreate('customer', 'web'));
        $this->assertFalse($user->canAccessPanel($panel));
        $role = Role::findOrCreate('editor-'.Str::random(8), 'admin');
        $user->assignRole($role);
        $this->assertTrue($user->canAccessPanel($panel));
        $this->actingAs($user, 'admin')->get('/admin')->assertRedirect(filament()->getProfileUrl());
        $this->assertFalse(PostResource::canAccess());
        $role->givePermissionTo(Permission::findOrCreate('ViewAny:Post', 'admin'));
        $this->get('/admin/posts')->assertOk();
        $this->assertFalse(PostResource::canCreate());
        $role->givePermissionTo(Permission::findOrCreate('Create:Post', 'admin'));
        $this->assertTrue(PostResource::canCreate());
        $role->revokePermissionTo('Create:Post');
        $this->assertFalse(PostResource::canCreate());
    }

    public function test_admin_manages_contributor_and_only_their_drafts_are_editable(): void
    {
        $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail();
        $email = Str::random(12).'@example.org';
        $password = Str::random(20);
        $role = Role::findOrCreate('writer-'.Str::random(8), 'admin');
        foreach (['ViewAny:Post', 'View:Post', 'Create:Post', 'Update:Post'] as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'admin'));
        }
        $data = ['name' => 'Writer', 'email' => $email, 'password' => $password];
        $roleCount = Role::count();
        Livewire::actingAs($admin, 'admin')->test(ManageUsers::class)
            ->callAction('create', $data)
            ->assertHasActionErrors(['admin_roles' => 'required']);
        $this->assertDatabaseMissing('users', ['email' => $email]);
        Livewire::test(ManageUsers::class)
            ->callAction('create', $data + ['admin_roles' => [$role->name]])
            ->assertHasNoActionErrors();
        $writer = User::whereEmail($email)->firstOrFail();
        $this->assertSame($roleCount, Role::count());
        $this->assertSame([$role->name], $writer->getRoleNames()->all());
        $this->assertTrue(Hash::check($password, $writer->password));
        Livewire::test(ManageUsers::class)->callTableAction('edit', $writer, ['name' => 'New name', 'password' => ''])
            ->assertHasNoTableActionErrors();
        $this->assertSame('New name', $writer->refresh()->name);
        $this->assertTrue(Hash::check($password, $writer->password));

        $this->actingAs($writer, 'admin')->get('/admin')->assertRedirect(PostResource::getUrl());
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/posts')->assertOk();
        foreach (filament()->getResources() as $resource) {
            $this->assertSame($resource === PostResource::class, $resource::canAccess(), $resource);
        }
        $this->get('/admin/settings')->assertForbidden();
        $this->post('/create-tenant')->assertForbidden();
        $title = Str::random(24);
        Livewire::actingAs($writer, 'admin')->test(CreatePost::class)
            ->fillForm(['title' => $title, 'content' => '<p>Draft</p>'])
            ->set('data.is_published', true)->call('create')->assertHasNoFormErrors();
        $draft = Post::whereTitle($title)->firstOrFail();
        $this->assertFalse($draft->is_published);
        $this->assertEquals($writer->id, $draft->user_id);
        $this->assertFalse($writer->can('delete', $draft));
        Livewire::test(EditPost::class, ['record' => $draft->id])
            ->set('data.is_published', true)->call('save')->assertHasNoFormErrors();
        $this->assertFalse($draft->refresh()->is_published);
        $other = Post::create(['title' => Str::random(20), 'content' => 'Other', 'user_id' => $admin->id, 'is_published' => false]);
        $this->get($other->url)->assertNotFound();
        $this->assertFalse($writer->can('update', $other));
        $draft->update(['is_published' => true]);
        $this->assertFalse($writer->can('update', $draft));
        $this->assertFalse(PostResource::getEloquentQuery()->exists());

        $editor = Role::findOrCreate('editor-'.Str::random(8), 'admin');
        Livewire::actingAs($admin, 'admin')->test(ManageUsers::class)
            ->callTableAction('edit', $writer, ['admin_roles' => [$editor->name]])
            ->assertHasNoTableActionErrors();
        $this->assertTrue($writer->refresh()->hasRole($editor));
        $this->assertFalse($writer->hasRole($role));
        Livewire::test(ManageUsers::class)->callTableAction('revoke', $writer);
        $this->assertFalse($writer->refresh()->canAccessPanel(filament()->getPanel('admin')));
    }
}
