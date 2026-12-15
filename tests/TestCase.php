<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Rendering Blade pages during PHPUnit must not require an npm/Vite build.
        $this->withoutVite();
    }
}
