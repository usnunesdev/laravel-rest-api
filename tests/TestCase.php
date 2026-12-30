<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (
            ! app()->environment('testing')
            || config('database.default') !== 'pgsql'
            || DB::connection()->getDatabaseName() !== 'demo_catalogo_test'
        ) {
            throw new LogicException('The API tests require the isolated demo_catalogo_test PostgreSQL database.');
        }
    }
}
