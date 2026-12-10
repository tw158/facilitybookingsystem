<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return [
            'student' => ['student', 403],
            'admin' => ['admin', 200],
        ];
    }

    #[DataProvider('roles')]
    public function test_shared_login_enforces_admin_page_access(string $role, int $status): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/admin/users')->assertStatus($status);
    }

    public function test_admin_can_upgrade_and_downgrade_a_member_without_changing_the_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'student']);
        $url = route('admin.users.show', $member);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->get($url)->assertOk()
            ->assertSee('value="admin"', false)
            ->assertSee('Administrator')
            ->assertSee('Save Changes');

        foreach (['admin', 'student'] as $role) {
            $this->from($url)->patch($url, ['role' => $role, 'status' => 'active'])
                ->assertRedirect($url)->assertSessionHas('success');
            $this->assertDatabaseHas('users', [
                'id' => $member->id, 'role' => $role, 'status' => 'active', 'password' => $member->password,
            ]);
        }

        $this->from($url)->patch($url, ['role' => 'administrator', 'status' => 'invalid'])
            ->assertRedirect($url)->assertSessionHasErrors(['role', 'status']);
        $this->assertSame('student', $member->fresh()->role);
    }

    public function test_member_cannot_change_role_through_profile_or_api(): void
    {
        foreach (['student'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->from('/profile')->patch('/profile', [
                'name' => 'Updated Member',
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => 'admin',
                'status' => 'inactive',
            ])->assertRedirect('/profile')->assertSessionHas('success');

            $uri = '/api/users/'.$user->id.'?requestID='.Str::uuid();
            $this->getJson($uri)->assertUnauthorized();
            $this->patchJson($uri, ['role' => 'admin'])->assertMethodNotAllowed();
            $this->assertDatabaseHas('users', [
                'id' => $user->id, 'name' => 'Updated Member', 'role' => $role, 'status' => 'active',
            ]);
        }
    }

    public function test_last_active_admin_cannot_be_demoted_or_deactivated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $url = route('admin.users.show', $admin);
        $this->actingAs($admin);

        foreach ([
            ['role' => 'student', 'status' => 'active'],
            ['role' => 'admin', 'status' => 'inactive'],
        ] as $input) {
            $this->from($url)->patch($url, $input)->assertSessionHasErrors('role');
            $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin', 'status' => 'active']);
        }
    }

    public function test_lecturer_is_not_an_operational_role_or_admin_choice(): void
    {
        $legacy = User::factory()->create(['role' => 'lecturer']);
        $this->post('/login', ['email'=>$legacy->email, 'password'=>'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $admin = User::factory()->create(['role'=>'admin']);
        $student = User::factory()->create(['role'=>'student']);
        $url = route('admin.users.show', $student);
        $this->actingAs($admin)->get($url)->assertOk()
            ->assertDontSee('value="lecturer"', false);
        $this->from($url)->patch($url, ['role'=>'lecturer', 'status'=>'active'])
            ->assertSessionHasErrors('role');
        $this->assertSame('student', $student->fresh()->role);
        $this->actingAs($legacy)->post(route('bookings.store'), [])->assertRedirect('/login');
    }
}
