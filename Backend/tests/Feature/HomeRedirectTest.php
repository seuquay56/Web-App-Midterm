<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeRedirectTest extends TestCase
{
    public function test_root_redirects_to_home(): void
    {
        $this->get('/')
            ->assertRedirect('/home');
    }
}
