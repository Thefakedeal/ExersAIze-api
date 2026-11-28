<?php

test('the login page renders', function () {
    $this->withoutVite();

    $this->get('/login')
        ->assertOk()
        ->assertViewIs('auth.login')
        ->assertSee('Welcome back')
        ->assertSee('Forgot password?')
        ->assertSee('data-auth-mode="login"', false)
        ->assertSee(route('register'));
});

test('the registration page renders', function () {
    $this->withoutVite();

    $this->get('/register')
        ->assertOk()
        ->assertViewIs('auth.register')
        ->assertSee('Create your account')
        ->assertSee('Confirm password')
        ->assertSee('data-auth-mode="register"', false)
        ->assertSee(route('login'));
});

test('the home page provides a logout control', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee('data-auth-nav', false)
        ->assertSee('data-logout-button', false)
        ->assertSee('Log out');
});
