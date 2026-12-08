<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration\Command;

use App\Repository\StateRepository;
use App\Tests\Integration\IntegrationTestCase;

class WsaInstallStatesCommandTest extends IntegrationTestCase
{
    public function testWsaInstallStatesCommand(): void
    {
        $result = static::runCommand('wsa:install:states');

        $this->assertCommandIsSuccessful($result);

        $this->assertCount(17, static::getContainer()->get(StateRepository::class)->findAll());
    }
}
