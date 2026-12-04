<?php

namespace Tests;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Laravel 13 changed PreventRequestForgery::runningUnitTests() to require
     * runningInConsole() which is always false for HTTP test requests.
     * We disable CSRF globally for tests — no test in this suite validates CSRF tokens.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }
}
