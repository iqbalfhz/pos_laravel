<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PosPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_page_renders_for_super_admin(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::create(['name' => 'super_admin']);
        $panelUserRole = Role::create(['name' => 'panel_user']);
        $user = User::factory()->create();
        $user->assignRole([$role, $panelUserRole]);

        config()->set('app.env', 'local');
        Gate::before(static fn () => true);

        Filament::setCurrentPanel('admin');

        $this->actingAs($user)
            ->get('/admin/p-o-s')
            ->assertStatus(200);
    }
}
