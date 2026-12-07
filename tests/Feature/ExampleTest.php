<?php

it('returns a successful response', function () {
    $respons = $this->get('/');

    $respons->assertStatus(200);
});
