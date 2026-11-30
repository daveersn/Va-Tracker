<?php

it('keeps the existing health check available', function () {
    $this->get('/up')->assertOk();
});

it('does not expose the former development login endpoint', function () {
    $this->postJson('/laravel-login-link-login')->assertNotFound();
});
