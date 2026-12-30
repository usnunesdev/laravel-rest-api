<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class TokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_writer_can_issue_read_and_write_token_and_revoke_only_the_current_device(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('demonstracao-local'),
            'access_level' => 'writer',
        ]);

        $first = $this->postJson('/api/v1/auth/tokens', [
            'email' => $user->email,
            'password' => 'demonstracao-local',
            'device_name' => 'laptop',
            'abilities' => ['*'],
        ])->assertCreated()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.abilities', ['catalog:read', 'catalog:write']);

        $plainTextToken = $first->json('data.token');
        $storedToken = PersonalAccessToken::query()->where('tokenable_id', $user->id)->firstOrFail();
        $this->assertNotSame($plainTextToken, $storedToken->token);

        $second = $this->postJson('/api/v1/auth/tokens', [
            'email' => $user->email,
            'password' => 'demonstracao-local',
            'device_name' => 'desktop',
        ])->assertCreated();

        $this->withToken($plainTextToken)->get('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.access_level', 'writer');

        $this->withToken($plainTextToken)->delete('/api/v1/auth/tokens/current')->assertNoContent();
        Auth::forgetGuards();
        $this->withToken($plainTextToken)->get('/api/v1/me')->assertUnauthorized();
        $this->withToken($second->json('data.token'))->get('/api/v1/me')->assertOk();
    }

    public function test_reader_receives_only_read_abilities(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('demonstracao-local'),
            'access_level' => 'reader',
        ]);

        $response = $this->postJson('/api/v1/auth/tokens', [
            'email' => $user->email,
            'password' => 'demonstracao-local',
            'device_name' => 'consulta',
        ])->assertCreated()
            ->assertJsonPath('data.abilities', ['catalog:read']);

        $this->withToken($response->json('data.token'))->get('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.abilities', ['catalog:read']);
    }

    public function test_invalid_credentials_return_the_same_generic_error(): void
    {
        User::factory()->create(['password' => Hash::make('different-password')]);

        $this->postJson('/api/v1/auth/tokens', [
            'email' => 'missing@example.test',
            'password' => 'wrong',
            'device_name' => 'test',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'E-mail ou senha inválidos.')
            ->assertJsonPath('code', 'unauthenticated');
    }

    public function test_token_expiration_is_enforced(): void
    {
        config(['sanctum.expiration' => 60]);
        $this->travelTo(now()->startOfSecond());
        $user = User::factory()->create(['password' => Hash::make('demonstracao-local')]);

        $token = $this->postJson('/api/v1/auth/tokens', [
            'email' => $user->email,
            'password' => 'demonstracao-local',
            'device_name' => 'temporary',
        ])->assertCreated()->json('data.token');

        $this->travel(61)->minutes();

        $this->withToken($token)->get('/api/v1/me')->assertUnauthorized();
    }

    public function test_token_issue_is_rate_limited_by_email_and_ip(): void
    {
        $key = 'token-issue:'.hash('sha256', 'reader@example.test|127.0.0.1');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/auth/tokens', [
                'email' => 'reader@example.test',
                'password' => 'wrong',
                'device_name' => 'test',
            ])->assertUnauthorized();

            $this->assertSame($attempt, RateLimiter::attempts($key));
        }

        $this->assertTrue(RateLimiter::tooManyAttempts($key, 5));

        $this->postJson('/api/v1/auth/tokens', [
            'email' => 'reader@example.test',
            'password' => 'wrong',
            'device_name' => 'test',
        ])->assertTooManyRequests()
            ->assertJsonPath('code', 'rate_limited')
            ->assertHeader('X-RateLimit-Limit', '5')
            ->assertHeader('X-RateLimit-Remaining', '0');
    }

    public function test_unknown_api_route_is_json_even_without_accept_header(): void
    {
        $this->call('GET', '/api/v1/not-a-route')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('code', 'not_found');
    }
}
