<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ExampleTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_login_page_is_accessible(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_registration_page_is_accessible(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_guest_cannot_access_user_management(): void
    {
        $response = $this->get('/workspace/users');

        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_scholarship_programs(): void
    {
        $response = $this->get('/workspace/programs');

        $response->assertRedirect(route('login'));
    }
}