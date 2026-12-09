<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration\Command;

use App\Command\WsaUserAddCommand;
use App\Entity\User;
use App\Entity\UserRoles;
use App\Tests\Integration\IntegrationTestCase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class WsaUserAddCommandTest extends IntegrationTestCase
{
    private const string EMAIL = 'new.user@example.test';
    private const string PASSWORD = 'correct-horse-battery-staple-42!';

    protected EntityManagerInterface $em;
    private CommandTester $tester;

    protected function tearDown(): void
    {
        $this->em->close();
        parent::tearDown();
    }

    /**
     * @param list<string> $inputs answers for the prompts, in order
     */
    private function runCmd(array $inputs): int
    {
        $this->tester = new CommandTester(static::getContainer()->get(WsaUserAddCommand::class));
        $this->tester->setInputs($inputs);

        return $this->tester->execute([], ['interactive' => true]);
    }

    private function findUser(string $email): ?User
    {
        $this->em->clear();

        return $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    private function countUsers(): int
    {
        $this->em->clear();

        return $this->em->getRepository(User::class)->count([]);
    }

    private function createExistingUser(string $email): void
    {
        $user = new User()->setEmail($email)->setRoles([UserRoles::ROLE_USER->name]);
        $user->setPassword('existing-hash');
        $user->setIsActive(true);
        $this->em->persist($user);
        $this->em->flush();
    }

    public function testCreatesAnActiveUserWithHashedPassword(): void
    {
        $exitCode = $this->runCmd([self::EMAIL, self::PASSWORD, self::PASSWORD, UserRoles::ROLE_USER->name]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('Add a new user', $this->tester->getDisplay());
        $this->assertStringContainsString('The user was successfully added.', $this->tester->getDisplay());

        $user = $this->findUser(self::EMAIL);
        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue($user->isActive());
        $this->assertContains(UserRoles::ROLE_USER->name, $user->getRoles());

        $this->assertNotSame(self::PASSWORD, $user->getPassword(), 'the plain password must never be stored');
        $this->assertTrue(password_verify(self::PASSWORD, (string) $user->getPassword()), 'the stored hash must match the entered password');
    }

    public function testPlainPasswordIsNeverPrinted(): void
    {
        $this->runCmd([self::EMAIL, self::PASSWORD, self::PASSWORD, UserRoles::ROLE_USER->name]);

        $this->assertStringNotContainsString(self::PASSWORD, $this->tester->getDisplay());
    }

    /**
     * @param list<string> $expectedRoles
     */
    #[DataProvider('roleSelectionProvider')]
    public function testStoresTheSelectedRoles(string $answer, array $expectedRoles): void
    {
        $this->runCmd([self::EMAIL, self::PASSWORD, self::PASSWORD, $answer]);

        $user = $this->findUser(self::EMAIL);
        $this->assertInstanceOf(User::class, $user);

        foreach ($expectedRoles as $role) {
            $this->assertContains($role, $user->getRoles());
        }
    }

    public static function roleSelectionProvider(): \Generator
    {
        yield 'user only' => [UserRoles::ROLE_USER->name, [UserRoles::ROLE_USER->name]];
        yield 'admin only' => [UserRoles::ROLE_ADMIN->name, [UserRoles::ROLE_ADMIN->name]];
        yield 'super admin only' => [UserRoles::ROLE_SUPER_ADMIN->name, [UserRoles::ROLE_SUPER_ADMIN->name]];
        yield 'user and admin' => [
            UserRoles::ROLE_USER->name.','.UserRoles::ROLE_ADMIN->name,
            [UserRoles::ROLE_USER->name, UserRoles::ROLE_ADMIN->name],
        ];
        yield 'all three' => [
            implode(',', [UserRoles::ROLE_USER->name, UserRoles::ROLE_ADMIN->name, UserRoles::ROLE_SUPER_ADMIN->name]),
            [UserRoles::ROLE_USER->name, UserRoles::ROLE_ADMIN->name, UserRoles::ROLE_SUPER_ADMIN->name],
        ];
    }

    public function testSelectingAdminDoesNotGrantSuperAdmin(): void
    {
        $this->runCmd([self::EMAIL, self::PASSWORD, self::PASSWORD, UserRoles::ROLE_ADMIN->name]);

        $this->assertNotContains(UserRoles::ROLE_SUPER_ADMIN->name, $this->findUser(self::EMAIL)->getRoles());
    }

    public function testEmailIsTrimmed(): void
    {
        $this->runCmd(['   '.self::EMAIL.'  ', self::PASSWORD, self::PASSWORD, UserRoles::ROLE_USER->name]);

        $this->assertInstanceOf(User::class, $this->findUser(self::EMAIL));
    }

    #[DataProvider('invalidEmailProvider')]
    public function testInvalidEmailIsRejectedAndAskedAgain(string $badEmail, string $expectedMessage): void
    {
        $this->runCmd([$badEmail, self::EMAIL, self::PASSWORD, self::PASSWORD, UserRoles::ROLE_USER->name]);

        $this->assertStringContainsString($expectedMessage, $this->tester->getDisplay());
        $this->assertSame(1, $this->countUsers(), 'only the valid second attempt creates a user');
        $this->assertInstanceOf(User::class, $this->findUser(self::EMAIL));
    }

    public static function invalidEmailProvider(): \Generator
    {
        yield 'empty' => ['', 'The email address must not be empty.'];
        yield 'no at sign' => ['plainstring', 'This is not a valid email address.'];
        yield 'no domain' => ['user@', 'This is not a valid email address.'];
        yield 'no local part' => ['@example.test', 'This is not a valid email address.'];
    }

    public function testExistingEmailIsRejectedAndAskedAgain(): void
    {
        $this->createExistingUser('taken@example.test');

        $this->runCmd(['taken@example.test', self::EMAIL, self::PASSWORD, self::PASSWORD, UserRoles::ROLE_USER->name]);

        $this->assertStringContainsString(
            'A user with the email address "taken@example.test" already exists.',
            $this->tester->getDisplay(),
        );
        $this->assertSame(2, $this->countUsers(), 'the existing user plus the new one');
        $this->assertInstanceOf(User::class, $this->findUser(self::EMAIL));
    }

    #[DataProvider('invalidPasswordProvider')]
    public function testInvalidPasswordIsRejectedAndAskedAgain(string $badPassword, string $expectedMessage): void
    {
        $this->runCmd([self::EMAIL, $badPassword, self::PASSWORD, self::PASSWORD, UserRoles::ROLE_USER->name]);

        $this->assertStringContainsString($expectedMessage, $this->tester->getDisplay());

        $user = $this->findUser(self::EMAIL);
        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue(
            password_verify(self::PASSWORD, (string) $user->getPassword()),
            'the stored hash comes from the valid second attempt, not from the rejected one',
        );
    }

    public static function invalidPasswordProvider(): \Generator
    {
        yield 'empty' => ['', 'The password must not be empty.'];
        yield 'too short' => ['abc', 'at least 5 characters'];
        yield 'too weak' => ['abcdef', 'Das Passwort ist zu schwach'];
    }

    public function testPasswordMismatchIsRejectedAndAskedAgain(): void
    {
        $this->runCmd([self::EMAIL, self::PASSWORD, 'something-else-entirely', self::PASSWORD, UserRoles::ROLE_USER->name]);

        $this->assertStringContainsString('The passwords do not match.', $this->tester->getDisplay());

        $user = $this->findUser(self::EMAIL);
        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue(password_verify(self::PASSWORD, (string) $user->getPassword()));
    }

    public function testNoUserIsCreatedWhenInputRunsOutDuringValidation(): void
    {
        // the prompt keeps asking for a valid email, until the scripted input is used up
        try {
            $this->runCmd(['not-an-email']);
            $this->fail('The command must abort when no valid input is left.');
        } catch (\Throwable) {
            // expected: the console aborts because there is no more input
        }

        $this->assertSame(0, $this->countUsers());
    }
}
