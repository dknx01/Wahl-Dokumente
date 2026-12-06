<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Tracking;

use App\Tracking\MatomoFactory;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class MatomoFactoryTest extends TestCase
{
    #[TestWith([null, ''])]
    #[TestWith(['01M8E5JPRA2CJFVQ1Y3JATHQ0W', 'https://thees65vq4.hm'])]
    public function testCreate(?string $authToken, string $apiUrl): void
    {
        $instance = MatomoFactory::getMatomo(1, $authToken, $apiUrl);
        $this->assertEquals(1, $instance->idSite);
        $this->assertEquals($authToken, $instance->token_auth);
        $this->assertEquals($apiUrl, $instance::$URL);
    }
}
