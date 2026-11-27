<?php

namespace App\Tests\Unit\Tracking;

use App\Tracking\MatomoConfig;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class MatomoConfigTest extends TestCase
{
    #[TestWith([true])]
    #[TestWith([false])]
    public function testMatomoConfig(bool $enabled): void
    {
        $config = new MatomoConfig($enabled);
        $this->assertEquals($enabled, $config->enabled);
        $this->assertEquals('', $config->matomoDomain);
        $this->assertEquals('', $config->siteId);
        $this->assertTrue($config->serverSide);
    }
}
