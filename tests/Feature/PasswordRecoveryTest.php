<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\User;
use App\Notifications\PlainTextPasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        RateLimiter::clear('password-reset:ip:'.hash('sha256', '127.0.0.1'));
        parent::tearDown();
    }

    public function test_reset_link_and_token_are_single_use_and_preserve_role(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'lecturer', 'password' => Hash::make('OldPassword123!'),
            'remember_token' => 'previous-remember-token']);
        $this->get(route('login'))->assertOk()->assertSee('Forgot Password?');
        $this->get(route('password.request'))->assertOk()->assertSee('Back to Login');
        $this->post(route('password.email'), ['email' => strtoupper($user->email)])
            ->assertSessionHas('success');

        $token = null;
        Notification::assertSentTo($user, PlainTextPasswordReset::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return is_string($token) && strlen($token) > 20;
        });
        $this->assertNotSame($token, \Illuminate\Support\Facades\DB::table('password_reset_tokens')
            ->where('email', $user->email)->value('token'));
        \Illuminate\Support\Facades\DB::table('sessions')->insert(['id' => 'old-authenticated-session',
            'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'Test',
            'payload' => '', 'last_activity' => time()]);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()->assertSee('Reset Password')->assertSee($user->email);

        $payload = ['token' => $token, 'email' => $user->email,
            'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'];
        $this->post(route('password.update'), array_replace($payload,
            ['password_confirmation' => 'different']))->assertSessionHasErrors('password');
        config(['session.driver' => 'database']);
        $this->post(route('password.update'), $payload)->assertRedirect(route('login'));
        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
        $this->assertFalse(Hash::check('OldPassword123!', $user->password));
        $this->assertNotSame('previous-remember-token', $user->remember_token);
        $this->assertSame('lecturer', $user->role);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-authenticated-session']);
        $this->post(route('password.update'), $payload)->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'OldPassword123!'])
            ->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'NewPassword123!'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_unknown_email_is_generic_and_invalid_tokens_and_weak_passwords_fail(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $message = 'If an account exists with this email address, password reset instructions have been generated.';
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('success', $message);
        $this->post(route('password.email'), ['email' => 'unknown@example.test'])->assertSessionHas('success', $message);
        $this->post(route('password.update'), ['token' => 'invalid-token', 'email' => $user->email,
            'password' => 'StrongPassword123!', 'password_confirmation' => 'StrongPassword123!'])
            ->assertSessionHasErrors('email');
        $this->post(route('password.update'), ['token' => 'invalid-token', 'email' => $user->email,
            'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
    }

    public function test_reset_link_requests_are_limited_by_email_and_ip(): void
    {
        Notification::fake();
        $email = 'rate-limited@example.test';
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('password.email'), ['email' => $email])->assertSessionHas('success');
        }
        $this->post(route('password.email'), ['email' => $email])->assertStatus(429);
    }

    public function test_expired_and_mismatched_user_tokens_cannot_reset_passwords(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->post(route('password.email'), ['email' => $owner->email])->assertSessionHas('success');
        $token = null;
        Notification::assertSentTo($owner, PlainTextPasswordReset::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });
        $input = ['token' => $token, 'password' => 'Replacement123!',
            'password_confirmation' => 'Replacement123!'];
        $this->post(route('password.update'), $input + ['email' => $other->email])
            ->assertSessionHasErrors('email');
        $this->travel(61)->minutes();
        $this->post(route('password.update'), $input + ['email' => $owner->email])
            ->assertSessionHasErrors('email');
        $this->assertFalse(Hash::check('Replacement123!', $owner->fresh()->password));
        $this->assertFalse(Hash::check('Replacement123!', $other->fresh()->password));
    }

    public function test_log_mail_transport_writes_a_reset_notification_to_a_disposable_log(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'reset-mail-test-');
        $this->assertNotFalse($path);
        config(['mail.default' => 'log', 'mail.mailers.log.channel' => 'password_reset_test',
            'logging.channels.password_reset_test' => ['driver' => 'single', 'path' => $path, 'level' => 'debug']]);
        Mail::purge('log');
        try {
            $user = User::factory()->create();
            $this->post(route('password.email'), ['email' => $user->email])
                ->assertSessionHas('success');
            $contents = file_get_contents($path);
            $this->assertIsString($contents);
            $this->assertStringContainsString('/reset-password/', $contents);
            $this->assertStringContainsString($user->email, $contents);
            $this->assertStringContainsString('PASSWORD RESET REQUEST', $contents);
            $this->assertStringContainsString('Expires in: 60 minutes', $contents);
            $this->assertStringNotContainsString('<html', $contents);
            $this->assertStringNotContainsString('<table', $contents);
            $this->assertStringNotContainsString('<style', $contents);
        } finally {
            unlink($path);
        }
    }

    public function test_admin_detail_route_and_return_are_authorized_without_opening_member_catalogue(): void
    {
        Http::fake(fn ($request) => Http::response(['status' => 'S',
            'requestID' => $request['requestID'], 'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'data' => []]));
        $facility = Facility::create(['name' => 'Review Room', 'type' => 'Meeting room',
            'capacity' => 4, 'location' => 'Review Block', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $this->actingAs($admin)->get(route('admin.facilities.index'))->assertOk()
            ->assertSee(route('admin.facilities.show', $facility), false);
        $this->get(route('admin.facilities.show', $facility))->assertOk()
            ->assertSee('Return to Facility Management')->assertSee(route('admin.facilities.index'), false);
        // This checkout already grants browse-facilities to admins; the dedicated
        // admin route still keeps its return link and navigation in the admin area.
        $this->get(route('facilities.show', $facility))->assertOk();
        foreach ([$student, $lecturer] as $member) {
            $this->actingAs($member)->get(route('admin.facilities.show', $facility))->assertForbidden();
            $this->get(route('facilities.show', $facility))->assertOk()
                ->assertSee(route('facilities.index'), false)->assertSee('Close availability');
            $this->get(route('facilities.show', $facility))->assertOk()
                ->assertSee('data-slot-panel="availability" hidden', false)
                ->assertSee('data-slot-panel="booking" hidden', false)
                ->assertSee('View Available Time Slot')
                ->assertSee('View Booking Time Slot');
        }
    }
}
