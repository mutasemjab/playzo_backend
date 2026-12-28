<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_player_opens_without_an_account(): void
    {
        $this->get('/')->assertOk()->assertSee('Playzo');
        $this->get('/admin')->assertRedirect(route('admin.showlogin'));
        $this->get('/api/v1/me')->assertUnauthorized();
    }
}
