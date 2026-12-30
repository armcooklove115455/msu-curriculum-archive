<?php

test('the home route redirects visitors to public curricula', function () {
    $this->get('/')
        ->assertRedirect(route('public.curricula.index'));
});