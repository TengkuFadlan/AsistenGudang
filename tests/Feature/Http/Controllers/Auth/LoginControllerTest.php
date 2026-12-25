<?php

use App\Models\User;
use App\Models\Warehouse;

describe('login form', function () {
    it('renders the login page for guests', function () {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSeeText('Masuk');
    });

    it('redirects authenticated users from home and login routes to dashboard', function (string $routeName) {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route($routeName));

        $response->assertRedirect(route('dashboard'));
    })->with([
        'home route' => ['home'],
        'login route' => ['login'],
    ]);
});

describe('login submission', function () {
    it('authenticates valid credentials and ensures a warehouse exists for the user', function () {
        $user = User::factory()->create([
            'name' => 'Fadlan',
            'email' => 'fadlan@example.com',
            'password' => 'rahasia123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'fadlan@example.com',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('warehouses', [
            'user_id' => $user->id,
            'name' => 'Gudang Fadlan',
        ]);
        expect(Warehouse::whereBelongsTo($user)->count())->toBe(1);
    });

    it('rejects invalid credentials without authenticating', function () {
        User::factory()->create([
            'email' => 'fadlan@example.com',
            'password' => 'rahasia123',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'fadlan@example.com',
            'password' => 'salah123',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Email atau password salah.',
            ]);
        $this->assertGuest();
    });

    it('rejects empty login credentials with required field errors', function () {
        $response = $this->from(route('login'))->post(route('login.store'), []);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Email wajib diisi.',
                'password' => 'Password wajib diisi.',
            ]);
        $this->assertGuest();
    });

    it('rate limits repeated login attempts after 5 requests per minute', function () {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), [
                'email' => 'fadlan@example.com',
                'password' => 'salah123',
            ]);
        }

        $response = $this->post(route('login.store'), [
            'email' => 'fadlan@example.com',
            'password' => 'salah123',
        ]);

        $response->assertTooManyRequests();
    });
});

describe('logout', function () {
    it('logs out the authenticated user and redirects to login', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    });
});
