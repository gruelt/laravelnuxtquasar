<?php

test('the root url redirects to the frontend', function () {
    $response = $this->get('/');

    $response->assertRedirect(config('app.frontend_url'));
});
