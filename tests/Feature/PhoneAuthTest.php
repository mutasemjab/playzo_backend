<?php

namespace Tests\Feature;

use App\Mail\VerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PhoneAuthTest extends TestCase
{
    use RefreshDatabase;

    private const PROFILE = [
        'email' => 'demo@example.org', 'name' => 'Lina', 'phone' => '٠٧٩١٢٣٤٥٦٧',
        'phone_region' => 'JO', 'password' => 'demo-passcode',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['playzo.test_otp' => true]);
    }

    private function challenge(string $purpose): array
    {
        $data = ['purpose' => $purpose, 'email' => self::PROFILE['email']];
        $this->postJson('/api/v1/auth/code', $data)->assertAccepted()->assertJsonMissingPath('code');

        return $this->postJson('/api/v1/auth/verify', $data + ['code' => '1111'])->assertOk()->json();
    }

    public function test_account_requires_verified_email_and_phone_and_logs_in_only_by_phone(): void
    {
        $this->postJson('/api/v1/register', self::PROFILE)->assertUnprocessable();
        $this->assertDatabaseCount('users', 0);
        $ticket = $this->challenge('register')['ticket'];
        $this->postJson('/api/v1/password/reset', self::PROFILE + compact('ticket'))->assertUnprocessable();
        $this->postJson('/api/v1/register', ['phone' => '123', 'ticket' => $ticket] + self::PROFILE)
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson('/api/v1/register', self::PROFILE + compact('ticket'))->assertCreated()
            ->assertJsonPath('data.phone', '+962791234567')->assertJsonPath('data.country', 'JO');
        $this->assertNotNull(User::first()->email_verified_at);
        $this->postJson('/api/v1/register', self::PROFILE + compact('ticket'))->assertUnprocessable();
        $this->postJson('/api/v1/login', ['email' => self::PROFILE['email'], 'password' => self::PROFILE['password']])->assertUnprocessable();
        $this->postJson('/api/v1/login', ['phone' => '00962791234567', 'password' => self::PROFILE['password']])->assertOk();
        Mail::assertSent(VerificationCode::class, fn ($mail) => $mail->code === '1111' && $mail->hasTo(self::PROFILE['email']));
    }

    public function test_reset_revokes_tokens_consumes_code_and_prevents_replacing_a_linked_number(): void
    {
        $user = User::factory()->create(['phone' => '+962791234567', 'email' => self::PROFILE['email']]);
        $user->createToken('phone');
        $user->createToken('tablet');
        $challenge = $this->challenge('reset');
        $this->assertFalse($challenge['needs_phone']);
        $body = ['password' => 'new-passcode', 'phone' => '+14155550123', 'email' => $user->email, 'ticket' => $challenge['ticket']];
        $this->postJson('/api/v1/password/reset', $body)->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/v1/password/reset', $body)->assertUnprocessable();
        $this->postJson('/api/v1/login', ['phone' => $user->phone, 'password' => 'new-passcode'])->assertOk();
        $this->postJson('/api/v1/login', ['phone' => $user->phone, 'password' => 'password'])->assertUnprocessable();
    }

    public function test_legacy_owner_can_link_a_free_number_without_losing_scores(): void
    {
        $user = User::factory()->create(['email' => self::PROFILE['email'], 'xp' => 350, 'email_verified_at' => null]);
        User::factory()->create(['phone' => '+14155550123']);
        $proof = $this->challenge('reset');
        $this->assertTrue($proof['needs_phone']);
        $body = ['email' => $user->email, 'ticket' => $proof['ticket'], 'password' => 'new-password'];
        $this->postJson('/api/v1/password/reset', $body)->assertUnprocessable();
        $this->postJson('/api/v1/password/reset', $body + ['phone' => '+1 415 555 0123'])->assertConflict();
        $this->postJson('/api/v1/password/reset', $body + ['phone' => '+962791234567'])->assertNoContent();
        $this->postJson('/api/v1/login', ['phone' => '+962791234567', 'password' => 'new-password'])
            ->assertOk()->assertJsonPath('data.id', $user->id)->assertJsonPath('data.xp', 350);
    }

    public function test_attempt_budget_cooldown_expiry_and_unknown_accounts(): void
    {
        $data = ['email' => self::PROFILE['email'], 'purpose' => 'register'];
        $this->postJson('/api/v1/auth/code', $data)->assertAccepted();
        $this->postJson('/api/v1/auth/code', $data)->assertStatus(429);
        foreach (['4444', '2222', '0000', '2222', '9999', '1111'] as $code) {
            $this->postJson('/api/v1/auth/verify', $data + compact('code'))->assertUnprocessable();
        }
        $this->travel(65)->seconds();
        $this->postJson('/api/v1/auth/code', $data)->assertAccepted();
        $this->travel(11)->minutes();
        $this->postJson('/api/v1/auth/verify', $data + ['code' => '1111'])->assertUnprocessable();
        $data['purpose'] = 'reset';
        $this->postJson('/api/v1/auth/code', $data)->assertAccepted();
        $this->postJson('/api/v1/auth/verify', $data + ['code' => '1111'])->assertUnprocessable();
        Mail::assertSent(VerificationCode::class, 2);
    }

    public function test_explicit_demo_address_works_for_both_flows_on_a_live_host(): void
    {
        $demo = 'playzo@example.test';
        config(['playzo.demo_email' => $demo, 'playzo.test_otp' => false, 'playzo.send_test_email' => false]);
        $this->app['env'] = 'production';
        $profile = ['email' => $demo] + self::PROFILE;
        foreach (['register', 'reset'] as $purpose) {
            $data = ['email' => $demo, 'purpose' => $purpose];
            $this->postJson('/api/v1/auth/code', $data)->assertAccepted()->assertJsonPath('digits', 4);
            $ticket = $this->postJson('/api/v1/auth/verify', $data + ['code' => '1111'])->assertOk()->json('ticket');
            if ($purpose === 'register') {
                $this->postJson('/api/v1/register', $profile + compact('ticket'))->assertCreated();
            } else {
                $this->postJson('/api/v1/password/reset', $data + compact('ticket') + ['password' => 'new-passcode'])->assertNoContent();
            }
        }
        $this->postJson('/api/v1/login', ['phone' => '+962791234567', 'password' => 'new-passcode'])->assertOk();
        Mail::assertNothingSent();
    }

    public function test_public_app_url_with_development_defaults_does_not_expose_a_common_reset_code(): void
    {
        $this->app['env'] = 'local';
        config(['app.url' => 'https://playzo.mutasemjaber.online', 'mail.default' => 'log']);
        User::factory()->create(['email' => self::PROFILE['email']]);
        $data = ['email' => self::PROFILE['email'], 'purpose' => 'reset'];
        $this->postJson('/api/v1/auth/code', $data)->assertStatus(503);
        config(['mail.default' => 'smtp']);
        $this->postJson('/api/v1/auth/code', $data)->assertAccepted()->assertJsonPath('digits', 6);
        $this->postJson('/api/v1/auth/verify', $data + ['code' => '1111'])->assertUnprocessable();
        Mail::assertSent(VerificationCode::class);
    }

    public function test_production_uses_mailed_otp_even_when_test_flag_enabled(): void
    {
        config(['mail.default' => 'smtp', 'playzo.demo_email' => self::PROFILE['email']]);
        $this->app['env'] = 'production';
        $data = ['email' => self::PROFILE['email'], 'purpose' => 'register'];
        $this->postJson('/api/v1/auth/code', $data)->assertAccepted()->assertJsonPath('digits', 6);
        $code = Mail::sent(VerificationCode::class)->first()->code;
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->postJson('/api/v1/auth/verify', $data + ['code' => '1111'])->assertUnprocessable();
        $ticket = $this->postJson('/api/v1/auth/verify', $data + compact('code'))->assertOk()->json('ticket');
        $this->postJson('/api/v1/auth/verify', $data + compact('code'))->assertUnprocessable();
        $this->travel(11)->minutes();
        $this->postJson('/api/v1/register', self::PROFILE + compact('ticket'))->assertUnprocessable();
        $this->assertDatabaseCount('users', 0);
    }
}
