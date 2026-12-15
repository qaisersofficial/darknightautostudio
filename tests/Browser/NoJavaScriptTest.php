<?php

test('the home page works without JavaScript', function () {
    visit('/', ['javaScriptEnabled' => false])
        ->assertSee('Car detailing in Winnipeg')
        ->assertSee('Call +1 (431) 688-9189')
        ->assertSee('info@darkknightautostudio.ca');
});
