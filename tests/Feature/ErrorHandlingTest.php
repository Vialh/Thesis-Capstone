<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_limit_returns_to_form_without_flashing_password(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'unknown@example.test', 'password' => 'secret']);
        }
        $this->post('/login', ['email' => 'unknown@example.test', 'password' => 'secret'])
            ->assertStatus(303)->assertRedirect('/login')->assertSessionHasErrors('request')
            ->assertSessionHasInput('email', 'unknown@example.test')->assertSessionMissing('_old_input.password');
        $this->get('/login')->assertOk()->assertSee('request-retry');
        // A different account and a different operation keep their own allowance.
        $this->post('/login', ['email' => 'other@example.test', 'password' => 'secret'])
            ->assertSessionHasErrors('email')->assertStatus(302);
        $this->post('/forgot-password', ['email' => 'unknown@example.test'])
            ->assertSessionHasErrors('email')->assertStatus(302);
    }

    public function test_json_throttle_keeps_status_and_retry_header(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/login', ['email' => 'unknown@example.test', 'password' => 'secret']);
        }
        $this->postJson('/login', ['email' => 'unknown@example.test', 'password' => 'secret'])
            ->assertStatus(429)->assertHeader('Retry-After')->assertJsonStructure(['message', 'retry_after']);
    }

    public function test_expected_errors_have_safe_html_and_json_messages(): void
    {
        foreach ([403, 404, 419, 500, 503] as $status) {
            Route::get('/test-error-'.$status, fn () => abort($status, 'PRIVATE DIAGNOSTIC'));
            $this->get('/test-error-'.$status)->assertStatus($status)->assertDontSee('PRIVATE DIAGNOSTIC')->assertSee('Camayo Magic Touch');
            $this->getJson('/test-error-'.$status)->assertStatus($status)->assertJsonStructure(['message'])->assertDontSee('PRIVATE DIAGNOSTIC');
        }
    }

    public function test_session_lock_timeout_has_a_busy_response(): void
    {
        Route::get('/test-lock', fn () => throw new \Illuminate\Contracts\Cache\LockTimeoutException);
        $this->getJson('/test-lock')->assertStatus(503)->assertJsonPath('message', 'Another update is in progress. Please wait a moment and try again.');
    }
}
