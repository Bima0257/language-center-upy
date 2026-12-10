<?php

namespace Tests;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UjianSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Arr;

abstract class TestCase extends BaseTestCase
{
    public function seed($class = DatabaseSeeder::class)
    {
        parent::seed($class);

        if (in_array(DatabaseSeeder::class, Arr::wrap($class), true)) {
            parent::seed(UjianSeeder::class);
        }

        return $this;
    }
}
