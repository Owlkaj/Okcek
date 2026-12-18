<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pastikan tes tetap berjalan di lingkungan instalasi bersih sebelum aset Vite dibangun.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (! file_exists(public_path('build/manifest.json')) && ! file_exists(public_path('hot'))) {
            $this->withoutVite();
        }
    }
}
