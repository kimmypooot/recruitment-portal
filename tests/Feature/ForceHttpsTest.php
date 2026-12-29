<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Tests\TestCase;

class ForceHttpsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TrustProxies::flushState();
        parent::tearDown();
    }

    public function test_https_behind_a_trusted_proxy_is_not_redirected_again(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        TrustProxies::at('127.0.0.1');

        $this->get('http://portal.test/up')->assertRedirect('https://portal.test/up');
        $this->get('http://portal.test/up', ['X-Forwarded-Proto' => 'https'])->assertOk();
    }
}
