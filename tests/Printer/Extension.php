<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Printer;

use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

class Extension implements \PHPUnit\Runner\Extension\Extension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $facade->replaceOutput();
        $facade->registerTracer(new Trace\Printer(
            fopen($configuration->outputToStandardErrorStream() ? 'php://stderr' : 'php://stdout', 'wb'),
            $configuration->source(),
            $parameters->has('shortOutput') && $parameters->get('shortOutput') === 'true'
        ));
    }
}
