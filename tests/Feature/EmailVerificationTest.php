<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\User\VerificationTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithToken(array $overrides = []): array
    {
        $tokenService = app(VerificationTokenService::class);
        $tokenData = $tokenService->generateAndHash();

        $user = User::create(array_merge([
            'employee_id' => 'EMP-' . Str::upper(Str::random(6)) . '-' . rand(1000, 9999) . '-' . rand(100, 999),
            'name' => 'Test User',
            'email' => 'user+' . Str::random(6) . '@example.com',
            'password' => 'TempPass123',
            'status' => 0,
            'type' => 'Head',
            'verification_token' => $tokenData['hashed'],
            'token_expires_at' => now()->addDay(),
            'is_account_setup' => false,
            'email_verified_at' => $overrides['email_verified_at'] ?? null,
        ], $overrides));

        return [$user, $tokenData['raw']];
    }

    public function test_user_can_complete_registration_with_valid_token(): void
    {
        [$user, $token] = $this->createUserWithToken();

        $this->get(route('verify.email', ['token' => $token]))->assertStatus(200);

        $response = $this->post(route('complete.registration'), [
            'token' => $token,
            'password' => 'Password1',
            'password_confirmation' => 'Password1',
        ]);

        $response->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue($user->is_account_setup);
        $this->assertNull($user->verification_token);
        $this->assertTrue(Hash::check('Password1', $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_already_verified_user_can_finish_setup(): void
    {
        [$user, $token] = $this->createUserWithToken([
            'email_verified_at' => now()->subDay(),
        ]);

        $this->get(route('verify.email', ['token' => $token]))->assertStatus(200);

        $this->post(route('complete.registration'), [
            'token' => $token,
            'password' => 'Password1',
            'password_confirmation' => 'Password1',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue($user->is_account_setup);
        $this->assertNull($user->verification_token);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_expired_token_shows_error_page(): void
    {
        [$user, $token] = $this->createUserWithToken([
            'token_expires_at' => now()->subMinute(),
        ]);

        $response = $this->get(route('verify.email', ['token' => $token]));

        $response->assertStatus(200);
        $response->assertSee('expired');

        $user->refresh();
        $this->assertNull($user->email_verified_at);
    }
}
