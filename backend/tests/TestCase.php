<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Las pruebas nunca hablan con el bot de Telegram de verdad.
        config(['finanzas.telegram.enabled' => false, 'finanzas.telegram.token' => 'test-token', 'finanzas.telegram.chat_id' => '111']);
    }
}
