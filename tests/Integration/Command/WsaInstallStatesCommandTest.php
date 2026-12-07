<?php

namespace App\Tests\Integration\Command;

use App\Command\WsaInstallStatesCommand;
use App\Repository\StateRepository;
use App\Tests\Integration\IntegrationTestCase;
use PHPUnit\Framework\TestCase;

class WsaInstallStatesCommandTest extends IntegrationTestCase
{
    public function testWsaInstallStatesCommand(): void
    {
        $result = static::runCommand('wsa:install:states');

        $this->assertCommandIsSuccessful($result);

        $this->assertCount(17, static::getContainer()->get(StateRepository::class)->findAll());
    }
}
