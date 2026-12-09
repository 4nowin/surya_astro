<?php

namespace Tests\Feature;

use App\Mail\EmailVerificationOtpMail;
use App\Models\Admin;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use Google_Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthOtpAndGoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    public function test_consumer_registration_requires_otp_before_login_and_applies_referral_on_verify(): void
    {
        Mail::fake();

        $referrer = User::create([
            'name' => 'Referrer User',
            'email' => 'referrer@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('secret123'),
            'wallet_balance' => 50,
            'referral_code' => 'REF12345',
            'status' => 'active',
            'role' => 'free',
        ]);

        // 1. Register
        $regResponse = $this->postJson('/api/en/register', [
            'name' => 'New Consumer',
            'email' => 'consumer@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'referred_by' => 'REF12345',
        ]);

        $regResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'requires_verification' => true,
                'email' => 'consumer@example.com',
            ])
            ->assertJsonMissingPath('token');

        $capturedOtp = null;
        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;
            return $mail->hasTo('consumer@example.com') && $mail->userType === 'user';
        });
        $this->assertNotNull($capturedOtp);
        $this->assertSame(6, strlen($capturedOtp));

        // Referral bonus should NOT be credited before verification
        $this->assertEquals(50, (float) $referrer->fresh()->wallet_balance);

        // 2. Login before verification is blocked with 403 email_not_verified
        $blockedLogin = $this->postJson('/api/en/login', [
            'email' => 'consumer@example.com',
            'password' => 'secret123',
        ]);

        $blockedLogin->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error_code' => 'email_not_verified',
                'email' => 'consumer@example.com',
            ]);

        // 3. Verify OTP
        $verifyResponse = $this->postJson('/api/en/auth/verify-email-otp', [
            'email' => 'consumer@example.com',
            'otp' => $capturedOtp,
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token', 'user' => ['id', 'email', 'name']]);

        $this->assertNotNull(User::where('email', 'consumer@example.com')->first()->email_verified_at);
        $this->assertEquals(60, (float) $referrer->fresh()->wallet_balance);

        // 4. Login after verification succeeds
        $loginResponse = $this->postJson('/api/en/login', [
            'email' => 'consumer@example.com',
            'password' => 'secret123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token', 'user']);
    }

    public function test_consumer_resend_otp_cooldown_and_max_attempts(): void
    {
        Mail::fake();

        $this->postJson('/api/en/register', [
            'name' => 'Cooldown User',
            'email' => 'cooldown@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertStatus(201);

        // Immediate resend blocked by 60s cooldown
        $this->postJson('/api/en/auth/resend-email-otp', [
            'email' => 'cooldown@example.com',
        ])->assertStatus(429)
            ->assertJsonPath('error_code', 'cooldown_active');

        // Advance time by 61 seconds -> resend succeeds
        $this->travel(61)->seconds();

        $this->postJson('/api/en/auth/resend-email-otp', [
            'email' => 'cooldown@example.com',
        ])->assertStatus(200)
            ->assertJsonPath('success', true);

        // 5 wrong attempts -> 6th attempt returns 429 max_attempts
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/en/auth/verify-email-otp', [
                'email' => 'cooldown@example.com',
                'otp' => '000000',
            ])->assertStatus(422)
                ->assertJsonPath('error_code', 'invalid_otp');
        }

        $this->postJson('/api/en/auth/verify-email-otp', [
            'email' => 'cooldown@example.com',
            'otp' => '000000',
        ])->assertStatus(429)
            ->assertJsonPath('error_code', 'max_attempts');
    }

    public function test_astrologer_registration_requires_otp_before_login(): void
    {
        Mail::fake();

        // 1. Register astrologer
        $regResponse = $this->postJson('/api/astrologer/astro-register', [
            'name' => 'Acharya Test',
            'email' => 'acharya@example.com',
            'password' => 'password123',
        ]);

        $regResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'requires_verification' => true,
                'email' => 'acharya@example.com',
            ])
            ->assertJsonMissingPath('token');

        $capturedOtp = null;
        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;
            return $mail->hasTo('acharya@example.com') && $mail->userType === 'admin';
        });
        $this->assertNotNull($capturedOtp);

        // 2. Login before verification returns 403 email_not_verified
        $this->postJson('/api/astrologer/astro-login', [
            'email' => 'acharya@example.com',
            'password' => 'password123',
        ])->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error_code' => 'email_not_verified',
                'email' => 'acharya@example.com',
            ]);

        // 3. Verify OTP
        $verifyResponse = $this->postJson('/api/astrologer/auth/verify-email-otp', [
            'email' => 'acharya@example.com',
            'otp' => $capturedOtp,
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJsonStructure(['message', 'token', 'admin' => ['id', 'email', 'name'], 'data']);

        $admin = Admin::where('email', 'acharya@example.com')->first();
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue($admin->hasRole('Astrologer', 'admin'));

        // 4. Login succeeds
        $this->postJson('/api/astrologer/astro-login', [
            'email' => 'acharya@example.com',
            'password' => 'password123',
        ])->assertStatus(200)
            ->assertJsonStructure(['token', 'admin', 'data']);
    }

    public function test_astrologer_resend_otp_cooldown(): void
    {
        Mail::fake();

        $this->postJson('/api/astrologer/astro-register', [
            'name' => 'Pandit Cooldown',
            'email' => 'pandit.cooldown@example.com',
            'password' => 'password123',
        ])->assertStatus(201);

        $this->postJson('/api/astrologer/auth/resend-email-otp', [
            'email' => 'pandit.cooldown@example.com',
        ])->assertStatus(429)
            ->assertJsonPath('error_code', 'cooldown_active');

        $this->travel(61)->seconds();

        $this->postJson('/api/astrologer/auth/resend-email-otp', [
            'email' => 'pandit.cooldown@example.com',
        ])->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_pandit_setu_google_sign_in_creates_and_verifies_astrologer(): void
    {
        $mockClient = Mockery::mock(Google_Client::class);
        $mockClient->shouldReceive('verifyIdToken')
            ->once()
            ->with('valid-google-id-token')
            ->andReturn([
                'sub' => 'google-sub-999',
                'email' => 'google.pandit@example.com',
                'name' => 'Pandit Google',
            ]);

        $this->app->instance(Google_Client::class, $mockClient);

        $response = $this->postJson('/api/astrologer/auth/google', [
            'id_token' => 'valid-google-id-token',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['message', 'token', 'admin' => ['id', 'email', 'name'], 'data']);

        $admin = Admin::where('email', 'google.pandit@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertSame('google-sub-999', $admin->google_id);
        $this->assertTrue($admin->hasRole('Astrologer', 'admin'));
    }

    public function test_pandit_setu_google_sign_in_rejects_invalid_token(): void
    {
        $mockClient = Mockery::mock(Google_Client::class);
        $mockClient->shouldReceive('verifyIdToken')
            ->once()
            ->with('bad-token')
            ->andReturn(false);

        $this->app->instance(Google_Client::class, $mockClient);

        $this->postJson('/api/astrologer/auth/google', [
            'id_token' => 'bad-token',
        ])->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid Google ID token',
            ]);
    }
}
