<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration\Repository;

use App\Repository\ResetPasswordRequestRepository;
use App\Repository\UserRepository;
use App\Tests\Fixtures\UserFixture;
use App\Tests\Integration\IntegrationTestCase;
use Dknx01\DataFixturesPhpUnit\Attributes\DataFixture;

class ResetPasswordRequestRepositoryTest extends IntegrationTestCase
{
    #[DataFixture(UserFixture::class)]
    public function testCreateResetPasswordRequest(): void
    {
        $this->loadFixtures();
        $user = static::getContainer()->get(UserRepository::class)->findAll()[0];
        $repo = static::getContainer()->get(ResetPasswordRequestRepository::class);
        $expires = new \DateTimeImmutable('+1 hour');
        $request = $repo->createResetPasswordRequest($user, $expires, 'foo', 'bar');

        $this->assertEquals($user, $request->getUser());
        $this->assertEquals($expires, $request->getExpiresAt());
    }
}
