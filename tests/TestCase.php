<?php

namespace Tests;

use App\Models\User;
use App\Services\DeviceTokens;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function guest(): User
    {
        return User::factory()->create();
    }

    /** Raw device token from a response's (encrypted) cookie. */
    protected function deviceTokenFrom(TestResponse $response): ?string
    {
        return $response->getCookie(DeviceTokens::COOKIE)?->getValue();
    }
}
