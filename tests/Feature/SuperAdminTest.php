<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\ServiceGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_super_admin_needs_no_permission_rows_but_cannot_add_or_remove_fixed_pages(): void
    {
        // A freshly deployed section: nobody has run shield:generate for it.
        Permission::query()->where('name', 'like', '%:ServiceGroup')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $admin = User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();

        $this->actingAs($admin, 'admin')->get('/admin/service-groups')->assertOk();
        $this->assertTrue($admin->can('create', ServiceGroup::class));

        $page = Page::query()->firstOrFail();
        $this->assertTrue($admin->can('update', $page));
        $this->assertFalse($admin->can('create', Page::class));
        $this->assertFalse($admin->can('delete', $page));

        $this->assertFalse(User::factory()->create()->can('create', ServiceGroup::class));
    }
}
