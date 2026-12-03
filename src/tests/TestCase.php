<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Candado de seguridad: RefreshDatabase borra y recrea todas las tablas.
     * Si por configuración las pruebas apuntan a una base que no termina en
     * «_test», se detienen antes de tocarla.
     */
    protected function setUpTraits()
    {
        if (in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            $base = (string) DB::connection()->getDatabaseName();

            if (! str_ends_with($base, '_test')) {
                throw new RuntimeException("Pruebas detenidas: apuntan a la base «{$base}», que no es de pruebas (*_test).");
            }
        }

        return parent::setUpTraits();
    }
}
