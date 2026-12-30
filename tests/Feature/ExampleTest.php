<?php

test('the home page redirects a guest to the login page', function () {
    $this->get('/')->assertRedirect(route('login'));
});
