<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration\Repository;

use App\Entity\UserRoles;
use App\Repository\UserRepository;
use App\Tests\Fixtures\UserFixture;
use App\Tests\Integration\IntegrationTestCase;
use Dknx01\DataFixturesPhpUnit\Attributes\DataFixture;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

class UserRepositoryTest extends IntegrationTestCase
{
    #[DataFixture(new UserFixture(data: [['password' => 'bSUraHG2CV8tOq09', 'email' => 'foo@example.test']]))]
    public function testUpgradePassword(): void
    {
        $this->loadFixtures();

        /** @var UserRepository $repo */
        $repo = static::getContainer()->get(UserRepository::class);

        $user = $repo->findOneBy(['email' => 'foo@example.test']);
        $oldPassword = $user->getPassword();

        $newPassword = 'oPWtnTMtt3DWOfAEQk2ZoC';
        $repo->upgradePassword($user, $newPassword);
        $this->assertNotEquals($oldPassword, $user->getPassword());
        $this->assertEquals($newPassword, $user->getPassword());
    }

    #[DataFixture(new UserFixture(data: [['password' => 'bSUraHG2CV8tOq09', 'email' => 'foo@example.test']]))]
    public function testUpgradePasswordForNonUser(): void
    {
        $this->loadFixtures();
        $this->expectException(UnsupportedUserException::class);

        /** @var UserRepository $repo */
        $repo = static::getContainer()->get(UserRepository::class);

        $user = $repo->findOneBy(['email' => 'foo@example.test']);
        $oldPassword = $user->getPassword();

        $newPassword = 'oPWtnTMtt3DWOfAEQk2ZoC';
        $repo->upgradePassword(
            new class implements PasswordAuthenticatedUserInterface {
                public function getPassword(): ?string
                {
                    return null;
                }
            },
            $newPassword);
        $this->assertEquals($oldPassword, $user->getPassword());
    }

    #[DataFixture(new UserFixture(data: [['password' => 'bSUraHG2CV8tOq09', 'email' => 'foo@example.test']]))]
    public function testFindEmailsStartingWith(): void
    {
        $this->loadFixtures();

        /** @var UserRepository $repo */
        $repo = static::getContainer()->get(UserRepository::class);

        $result = $repo->findEmailsStartingWith('foo');
        $this->assertCount(1, $result);
        $this->assertContains('foo@example.test', $result);
    }

    #[DataFixture(new UserFixture(userRoles: UserRoles::ROLE_SUPER_ADMIN))]
    public function testCountSuperAdmins(): void
    {
        $this->loadFixtures();
        $repo = static::getContainer()->get(UserRepository::class);
        $this->assertEquals(1, $repo->countSuperAdmins());
    }
}
