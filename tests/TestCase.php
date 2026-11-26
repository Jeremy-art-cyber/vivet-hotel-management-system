<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Run artisan commands (migrations) without mocking console output. */
    public $mockConsoleOutput = false;
    //
}
