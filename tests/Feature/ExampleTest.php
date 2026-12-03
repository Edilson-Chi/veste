<?php

// Laravel's example test: the app answers requests.

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});
