<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostTooLargeHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_post_too_large_redirects_back_with_friendly_error(): void
    {
        if (ini_get('post_max_size') === '0') {
            $this->markTestSkipped('PHP post_max_size is unlimited (0).');
        }

        $response = $this->call('POST', '/modules/1', [], [], [], [
            'CONTENT_LENGTH' => (string) (100 * 1024 * 1024),
            'HTTP_REFERER' => '/modules/1/edit',
        ]);

        $response->assertRedirect('/modules/1/edit');
        $response->assertSessionHasErrors('upload');
    }

    public function test_json_post_too_large_returns_413_json_response(): void
    {
        if (ini_get('post_max_size') === '0') {
            $this->markTestSkipped('PHP post_max_size is unlimited (0).');
        }

        $response = $this->call('POST', '/modules/1', [], [], [], [
            'CONTENT_LENGTH' => (string) (100 * 1024 * 1024),
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $response->assertStatus(413);
        $response->assertJsonStructure(['message']);
    }
}
