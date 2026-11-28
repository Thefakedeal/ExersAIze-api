<?php

use App\Models\User;

test('the login page renders', function () {
    $this->withoutVite();

    $this->get('/login')
        ->assertOk()
        ->assertViewIs('auth.login')
        ->assertSee('Welcome back')
        ->assertSee('Forgot password?')
        ->assertSee(route('login.store'))
        ->assertSee(route('register'));
});

test('the registration page renders', function () {
    $this->withoutVite();

    $this->get('/register')
        ->assertOk()
        ->assertViewIs('auth.register')
        ->assertSee('Create your account')
        ->assertSee('Confirm password')
        ->assertSee(route('register.store'))
        ->assertSee(route('login'));
});

test('the home page hides the logout control for guests', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Log out');
});

test('the home page shows the logout control for authenticated users', function () {
    $this->withoutVite();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('Log out')
        ->assertSee(route('logout'));
});
