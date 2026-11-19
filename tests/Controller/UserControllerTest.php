<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class UserControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();
        $client->request('GET', '/user');

        self::assertResponseIsSuccessful();
    }
}
