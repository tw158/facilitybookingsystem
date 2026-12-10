<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function fakeEmptyBookingHistory(): void
    {
        $this->configureBookingHistoryToken();
        Http::fake(fn ($request) => Http::response([
            'status' => 'S', 'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'requestID' => $request['requestID'], 'data' => [],
        ]));
    }

    private function configureBookingHistoryToken(): void
    {
        $credential = str_repeat('test-user-booking-token-', 2);
        config(['user_management.user_booking_token' => $credential,
            'user_management.user_api_clients.user' => hash('sha256', $credential)]);
    }

    private function registration(array $overrides = []): array
    {
        return array_merge([
            'university_id' => '24TEST001',
            'name' => 'Test Student',
            'email' => 'student@example.test',
            'phone' => '0123456789',
            'password' => 'Example-Pass2026',
            'password_confirmation' => 'Example-Pass2026',
        ], $overrides);
    }

    public function test_registration_form_and_successful_registration(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create your account');
        $this->post('/register', $this->registration(['phone' => null]))
            ->assertRedirect('/login')->assertSessionHas('success');
        $user = User::where('email', 'student@example.test')->firstOrFail();
        $this->assertSame('student', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertNull($user->phone);
        $this->assertTrue(Hash::check('Example-Pass2026', $user->password));
        $this->assertGuest();
    }

    public function test_registration_keeps_server_control_of_role_and_status(): void
    {
        $this->post('/register', $this->registration(['role' => 'admin', 'status' => 'inactive']))
            ->assertRedirect('/login');
        $this->assertDatabaseHas('users', ['email' => 'student@example.test', 'role' => 'student', 'status' => 'active']);
        $this->post('/register', $this->registration(['university_id'=>'24TEST002',
            'email'=>'another@example.test', 'role'=>'lecturer']))->assertRedirect('/login');
        $this->assertDatabaseHas('users', ['email'=>'another@example.test', 'role'=>'student']);
    }

    public function test_registration_rejects_duplicate_id_and_email(): void
    {
        User::factory()->create(['university_id' => '24TEST001', 'email' => 'student@example.test']);
        $this->from('/register')->post('/register', $this->registration(['university_id' => '24test001', 'email' => 'STUDENT@example.test']))
            ->assertRedirect('/register')->assertSessionHasErrors(['university_id', 'email']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_validates_required_fields_and_confirmation(): void
    {
        $this->from('/register')->post('/register', $this->registration([
            'name' => '', 'email' => 'invalid', 'university_id' => '', 'phone' => 'invalid', 'password_confirmation' => 'different',
        ]))->assertRedirect('/register')->assertSessionHasErrors(['name', 'email', 'university_id', 'phone', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_dashboard_and_logout(): void
    {
        $user = User::factory()->create();
        $this->get('/login')->assertOk()->assertSee('Welcome back');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->fakeEmptyBookingHistory();
        $this->get('/dashboard')->assertOk()->assertSee($user->name);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_validates_credentials_and_account_status(): void
    {
        $active = User::factory()->create();
        $inactive = User::factory()->create(['status' => 'inactive']);
        $this->from('/login')->post('/login', ['email' => $active->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->from('/login')->post('/login', ['email' => $inactive->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_rate_limit(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        }
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_redirect_and_inactive_account_access(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
        $inactive = User::factory()->create(['status' => 'inactive']);
        $this->actingAs($inactive)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_profile_display_and_edit(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee($user->university_id);
        $this->from('/profile')->patch('/profile', [
            'name' => 'Updated Name', 'email' => 'updated@example.test', 'phone' => '01112345678',
        ])->assertRedirect('/profile')->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated Name', 'email' => 'updated@example.test', 'role' => 'student', 'email_verified_at' => null]);
    }

    public function test_profile_cannot_reuse_another_email(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->from('/profile')->patch('/profile', [
            'name' => 'Updated Name', 'email' => $other->email,
        ])->assertSessionHasErrors('email');
        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_password_change_requires_current_password_and_hashes_new_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->from('/profile')->patch('/profile/password', [
            'current_password' => 'wrong', 'password' => 'Changed-Pass2026', 'password_confirmation' => 'Changed-Pass2026',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->from('/profile')->patch('/profile/password', [
            'current_password' => 'password', 'password' => 'Changed-Pass2026', 'password_confirmation' => 'Changed-Pass2026',
        ])->assertRedirect('/profile')->assertSessionHas('success');
        $this->assertTrue(Hash::check('Changed-Pass2026', $user->fresh()->password));
        $this->get('/profile')->assertOk();
    }

    public function test_member_roles_have_own_profile_and_booking_access_but_not_administration(): void
    {
        $target = User::factory()->create();
        $this->fakeEmptyBookingHistory();
        foreach (['student'] as $role) {
            $member = User::factory()->create(['role' => $role]);
            $this->actingAs($member)->get('/profile')->assertOk();
            $this->get('/admin/users')->assertForbidden();
            $this->patch('/admin/users/'.$target->id, ['role' => 'admin', 'status' => 'inactive'])->assertForbidden();
            $this->get('/my-bookings')->assertOk()->assertSee('Book a facility')->assertDontSee('Submit request');
        }
        $this->assertSame('student', $target->fresh()->role);
    }

    public function test_administrator_search_details_and_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['name' => 'Target Student', 'university_id' => 'TESTTARGET1']);
        $this->actingAs($admin)->get('/admin/users?search=TESTTARGET1')->assertOk()->assertSee('Target Student');
        $this->get('/admin/users/'.$member->id)->assertOk()->assertSee('Target Student');
        $this->from('/admin/users/'.$member->id)->patch('/admin/users/'.$member->id, [
            'role' => 'student', 'status' => 'inactive',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $member->id, 'role' => 'student', 'status' => 'inactive']);
        $this->from('/admin/users/'.$member->id)->patch('/admin/users/'.$member->id, [
            'role' => 'student', 'status' => 'active',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $member->id, 'status' => 'active']);
    }

    public function test_administrator_cannot_disable_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->from('/admin/users/'.$admin->id)->patch('/admin/users/'.$admin->id, [
            'role' => 'student', 'status' => 'inactive',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin', 'status' => 'active']);
    }

    public function test_local_admin_promotion_command(): void
    {
        $user = User::factory()->create();
        $this->artisan('users:promote-admin', ['email' => $user->email])->expectsConfirmation('Grant administrator permissions to this existing account?', 'yes')->assertExitCode(0);
        $this->assertSame('admin', $user->fresh()->role);
    }

    public function test_user_service_protects_data_and_returns_ifa_envelope(): void
    {
        $user = User::factory()->create();
        $requestId = (string) Str::uuid();
        $uri = '/api/users/'.$user->id.'?requestID='.$requestId;
        $this->getJson($uri)->assertUnauthorized()->assertJsonPath('status', 'F')->assertJsonStructure(['timeStamp', 'requestID']);
        config(['user_management.user_api_clients.booking' => hash('sha256', 'fixture-service-token')]);
        $this->getJson($uri, ['Authorization' => 'Bearer fixture-service-token'])
            ->assertOk()->assertJsonPath('status', 'S')->assertJsonPath('requestID', $requestId)
            ->assertJsonPath('data.userId', $user->id)->assertJsonStructure(['timeStamp', 'data' => ['userName', 'role', 'accountStatus']])
            ->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.email')->assertJsonMissingPath('data.remember_token');
    }

    public function test_user_service_validates_tracking_id_and_reports_missing_user(): void
    {
        config(['user_management.user_api_clients.booking' => hash('sha256', 'fixture-service-token')]);
        $headers = ['Authorization' => 'Bearer fixture-service-token'];
        $this->getJson('/api/users/123', $headers)->assertUnprocessable()->assertJsonPath('status', 'F');
        $this->getJson('/api/users/123?requestID='.Str::uuid(), $headers)->assertNotFound()->assertJsonPath('status', 'F')->assertJsonStructure(['timeStamp']);
    }

    public function test_booking_client_reports_unavailable_without_valid_http_response(): void
    {
        Http::fake();
        config(['user_management.booking_endpoint' => null, 'user_management.user_booking_token' => null]);
        $this->assertSame('unavailable', app(\App\Services\BookingApiClient::class)->forUser(User::factory()->create())['state']);
        Http::assertNothingSent();
    }

    public function test_booking_client_handles_proposed_shape_with_mocked_service_only(): void
    {
        $user = User::factory()->create();
        $this->configureBookingHistoryToken();
        config(['user_management.booking_endpoint' => 'https://booking.example.test/api/bookings']);
        Http::fake(function ($request) use ($user) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
            $this->assertSame((string) $user->id, $query['userId']);
            $this->assertTrue(Str::isUuid($query['requestID']));
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.config('user_management.user_booking_token')));
            $this->assertSame(\App\Support\UserBookingProof::sign($user->id, $query['requestID'], (int) $query['issuedAt'], config('user_management.user_booking_token')), $query['userProof']);
            return Http::response([
                'status' => 'S', 'timeStamp' => '2026-12-02 00:00:00', 'requestID' => $query['requestID'],
                'data' => [['bookingId' => 10, 'userId' => $user->id, 'facilityName' => 'Example Court', 'assignedUnitLabel' => 'Court 1', 'startTime' => '2026-12-02T09:00:00+08:00', 'endTime' => '2026-12-02T10:00:00+08:00', 'bookingStatus' => 'approved']],
            ]);
        });
        $result = app(\App\Services\BookingApiClient::class)->forUser($user);
        $this->assertSame('success', $result['state']);
        $this->assertSame('Example Court', $result['records'][0]['facilityName']);
        Http::assertSentCount(1);
    }

    public function test_booking_client_reports_service_failure(): void
    {
        $this->configureBookingHistoryToken();
        config(['user_management.booking_endpoint' => 'https://booking.example.test/api/bookings']);
        Http::fake(['https://booking.example.test/*' => Http::response([], 503)]);
        $this->assertSame('unavailable', app(\App\Services\BookingApiClient::class)->forUser(User::factory()->create())['state']);
    }

    public function test_booking_client_does_not_display_records_for_a_different_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->configureBookingHistoryToken();
        config(['user_management.booking_endpoint' => 'https://booking.example.test/api/bookings']);
        Http::fake(function ($request) use ($other) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
            return Http::response([
                'status' => 'S', 'timeStamp' => '2026-12-02 00:00:00', 'requestID' => $query['requestID'],
                'data' => [['bookingId' => 10, 'userId' => $other->id, 'facilityName' => 'Other Account Court', 'assignedUnitLabel' => 'Court 1', 'startTime' => '2026-12-02T09:00:00+08:00', 'endTime' => '2026-12-02T10:00:00+08:00', 'bookingStatus' => 'approved']],
            ]);
        });
        $result = app(\App\Services\BookingApiClient::class)->forUser($user);
        $this->assertSame('unavailable', $result['state']);
        $this->assertSame([], $result['records']);
    }
}
