<?php

namespace Tests\Feature;

use Tests\SeededTestCase;

class ExampleTest extends SeededTestCase
{
    public function test_halaman_utama_dapat_dibuka(): void
    {
        $this->get('/')->assertOk();
    }
}
