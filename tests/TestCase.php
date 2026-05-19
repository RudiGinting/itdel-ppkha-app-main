<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config; // Import Config Facade

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        $this->withoutVite(); 

        // 👇 TAMBAHKAN BARIS INI
        // Memberitahu Inertia untuk tidak mengecek apakah file .jsx/.vue ada di disk
        Config::set('inertia.testing.ensure_pages_exist', false);
    }
}