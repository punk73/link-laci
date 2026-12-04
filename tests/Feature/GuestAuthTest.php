<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\User;
use App\Services\DeviceTokens;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuestAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_visitor_is_sent_to_the_welcome_screen(): void
    {
        $this->get('/')->assertRedirect('/masuk');

        $this->get('/masuk')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('auth.user', null));
    }

    public function test_try_without_login_creates_a_guest_and_a_device_cookie(): void
    {
        $response = $this->post('/tamu');

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $user = User::sole();
        $this->assertTrue($user->is_guest);

        $raw = $this->deviceTokenFrom($response);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $raw);
        $response->assertSessionHas('device_token', $raw); // handed to the page for localStorage

        $cookie = $response->getCookie(DeviceTokens::COOKIE);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', strtolower($cookie->getSameSite()));
        $this->assertGreaterThan(now()->addYear()->getTimestamp(), $cookie->getExpiresTime());

        // Only the hash is stored.
        $token = DeviceToken::sole();
        $this->assertSame(hash('sha256', $raw), $token->token_hash);
        $this->assertNotSame($raw, $token->token_hash);
        $this->assertSame($user->id, $token->user_id);
    }

    public function test_device_cookie_alone_logs_the_same_guest_back_in(): void
    {
        $raw = $this->deviceTokenFrom($this->post('/tamu'));
        $userId = User::sole()->id;

        // New browser session: no session cookie, only the device cookie.
        $this->flushSession();
        auth()->logout();

        $this->withCookie(DeviceTokens::COOKIE, $raw)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Library')
                ->where('auth.user.id', $userId)
                ->where('auth.user.is_guest', true));

        $this->assertSame(1, User::count(), 'no second guest was created');
    }

    public function test_unknown_device_cookie_is_ignored_and_cleared(): void
    {
        $this->withCookie(DeviceTokens::COOKIE, str_repeat('a', 64))
            ->get('/')
            ->assertRedirect('/masuk')
            ->assertCookieExpired(DeviceTokens::COOKIE);

        $this->assertGuest();
    }

    public function test_restore_from_local_storage_token(): void
    {
        $raw = $this->deviceTokenFrom($this->post('/tamu'));
        $userId = User::sole()->id;
        $this->flushSession();
        auth()->logout();

        $response = $this->postJson('/perangkat/pulihkan', ['token' => $raw]);

        $response->assertOk()->assertJson(['ok' => true]);
        $this->assertSame($raw, $this->deviceTokenFrom($response), 'cookie is re-issued');
        $this->assertAuthenticatedAs(User::find($userId));
    }

    public function test_restore_rejects_bad_tokens(): void
    {
        $this->postJson('/perangkat/pulihkan', ['token' => str_repeat('b', 64)])->assertStatus(422);
        $this->postJson('/perangkat/pulihkan', ['token' => 'not-a-token'])->assertStatus(422);
        $this->postJson('/perangkat/pulihkan', [])->assertStatus(422);
        $this->assertGuest();
    }

    public function test_logged_in_user_visiting_try_again_does_not_create_another_guest(): void
    {
        $this->post('/tamu');
        $this->post('/tamu')->assertRedirect('/');

        $this->assertSame(1, User::count());
    }

    public function test_logout_revokes_the_device_token(): void
    {
        $user = User::factory()->google()->create();
        $raw = app(DeviceTokens::class)->issue($user, request());

        $this->actingAs($user)
            ->withCookie(DeviceTokens::COOKIE, $raw)
            ->post('/keluar')
            ->assertRedirect('/masuk')
            ->assertSessionHas('clear_device_token', true)
            ->assertCookieExpired(DeviceTokens::COOKIE);

        $this->assertSame(0, DeviceToken::count());
        $this->assertGuest();
    }

    public function test_last_seen_is_updated(): void
    {
        $user = $this->guest();
        $raw = app(DeviceTokens::class)->issue($user, request());
        DeviceToken::query()->update(['last_seen_at' => now()->subDays(3)]);

        $this->withCookie(DeviceTokens::COOKIE, $raw)->get('/')->assertOk();

        $this->assertTrue(DeviceToken::sole()->last_seen_at->isAfter(now()->subMinute()));
    }
}
