<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Integration\Command;

use App\Command\WsaUserPasswordCommand;
use App\Entity\User;
use App\Entity\UserRoles;
use App\Repository\UserRepository;
use App\Tests\Integration\IntegrationTestCase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(WsaUserPasswordCommand::class)]
#[UsesClass(UserRepository::class)]
class WsaUserPasswordCommandTest extends IntegrationTestCase
{
    private const string TARGET_EMAIL = 'target@example.test';
    private const string OLD_PASSWORD = 'old-password-123!';
    private const string NEW_PASSWORD = 'correct-horse-battery-staple-42!';

    protected EntityManagerInterface $em;
    private CommandTester $tester;

    protected function setUp(): void
    {
        // read the scripted answers from the input stream, no terminal tricks for the autocompleter
        if (method_exists(QuestionHelper::class, 'disableStty')) {
            QuestionHelper::disableStty();
        }

        parent::setUp();

        $this->em = static::getContainer()->get('doctrine')->getManager();

        $this->createUser(self::TARGET_EMAIL, self::OLD_PASSWORD);
    }

    protected function tearDown(): void
    {
        $this->em->close();
        parent::tearDown();
    }

    /**
     * @param list<string> $inputs answers for the prompts, in order
     */
    private function runCmd(array $inputs, bool $interactive = true): int
    {
        $this->tester = new CommandTester(static::getContainer()->get(WsaUserPasswordCommand::class));
        $this->tester->setInputs($inputs);

        return $this->tester->execute([], ['interactive' => true]);
    }

    /**
     * @param list<string> $roles
     */
    private function createUser(string $email, string $plainPassword, array $roles = []): User
    {
        $user = new User()
            ->setEmail($email)
            ->setRoles([] === $roles ? [UserRoles::ROLE_USER->name] : $roles);
        $user->setPassword(password_hash($plainPassword, \PASSWORD_BCRYPT, ['cost' => 4]));
        $user->setIsActive(true);

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function findUser(string $email): User
    {
        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        $this->assertInstanceOf(User::class, $user);

        return $user;
    }

    private function assertPasswordIs(string $plain, string $email = self::TARGET_EMAIL): void
    {
        $this->assertTrue(
            password_verify($plain, (string) $this->findUser($email)->getPassword()),
            \sprintf('The stored hash of %s does not match the expected password.', $email),
        );
    }

    private function assertPasswordIsNot(string $plain, string $email = self::TARGET_EMAIL): void
    {
        $this->assertFalse(
            password_verify($plain, (string) $this->findUser($email)->getPassword()),
            \sprintf('The stored hash of %s still matches the password "%s".', $email, $plain),
        );
    }

    public function testChangesThePasswordOfTheSelectedUser(): void
    {
        $exitCode = $this->runCmd(['yes', self::TARGET_EMAIL, self::NEW_PASSWORD, self::NEW_PASSWORD]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('Set a new password for a user', $this->tester->getDisplay());
        $this->assertStringContainsString(
            \sprintf('Password for user "%s" was changed.', self::TARGET_EMAIL),
            $this->tester->getDisplay(),
        );

        $this->assertPasswordIs(self::NEW_PASSWORD);
        $this->assertPasswordIsNot(self::OLD_PASSWORD);
    }

    public function testStoresAHashAndNeverThePlainPassword(): void
    {
        $this->runCmd(['yes', self::TARGET_EMAIL, self::NEW_PASSWORD, self::NEW_PASSWORD]);

        $stored = (string) $this->findUser(self::TARGET_EMAIL)->getPassword();

        $this->assertNotSame(self::NEW_PASSWORD, $stored);
        $this->assertStringNotContainsString(self::NEW_PASSWORD, $stored);
        $this->assertNotNull(password_get_info($stored)['algo'], 'the stored value must be a password hash');
    }

    public function testPlainPasswordIsNeverPrinted(): void
    {
        $this->runCmd(['yes', self::TARGET_EMAIL, self::NEW_PASSWORD, self::NEW_PASSWORD]);

        $this->assertStringNotContainsString(self::NEW_PASSWORD, $this->tester->getDisplay());
        $this->assertStringNotContainsString(self::OLD_PASSWORD, $this->tester->getDisplay());
    }

    public function testOnlyThePasswordIsChanged(): void
    {
        $before = $this->findUser(self::TARGET_EMAIL);
        $roles = $before->getRoles();
        $id = (string) $before->getId();

        $this->runCmd(['yes', self::TARGET_EMAIL, self::NEW_PASSWORD, self::NEW_PASSWORD]);

        $after = $this->findUser(self::TARGET_EMAIL);
        $this->assertSame($id, (string) $after->getId());
        $this->assertSame(self::TARGET_EMAIL, $after->getEmail());
        $this->assertSame($roles, $after->getRoles());
        $this->assertTrue($after->isActive());
    }

    public function testOtherUsersKeepTheirPasswords(): void
    {
        $this->createUser('bystander@example.test', 'bystander-password-1!');
        $bystanderHash = $this->findUser('bystander@example.test')->getPassword();

        $this->runCmd(['yes', self::TARGET_EMAIL, self::NEW_PASSWORD, self::NEW_PASSWORD]);

        $this->assertSame($bystanderHash, $this->findUser('bystander@example.test')->getPassword());
        $this->assertPasswordIs('bystander-password-1!', 'bystander@example.test');
    }

    #[DataProvider('cancelAnswerProvider')]
    public function testNothingChangesWithoutAConfirmation(string $answer): void
    {
        $exitCode = $this->runCmd([$answer]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('Cancelled. Nothing was changed.', $this->tester->getDisplay());
        $this->assertStringNotContainsString('Users email address', $this->tester->getDisplay(), 'no further prompt after cancelling');
        $this->assertPasswordIs(self::OLD_PASSWORD);
    }

    public static function cancelAnswerProvider(): \Generator
    {
        yield 'no' => ['no'];
        yield 'n' => ['n'];
        yield 'empty answer uses the default (no)' => [''];
        yield 'anything that does not start with y' => ['maybe'];
    }

    #[DataProvider('confirmAnswerProvider')]
    public function testAcceptedConfirmationAnswers(string $answer): void
    {
        $this->runCmd([$answer, self::TARGET_EMAIL, self::NEW_PASSWORD, self::NEW_PASSWORD]);

        $this->assertPasswordIs(self::NEW_PASSWORD);
    }

    public static function confirmAnswerProvider(): \Generator
    {
        yield 'yes' => ['yes'];
        yield 'y' => ['y'];
        yield 'uppercase' => ['YES'];
    }

    public function testNonInteractiveRunCancelsSafely(): void
    {
        $exitCode = $this->runCmd([], interactive: false);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('Cancelled. Nothing was changed.', $this->tester->getDisplay());
        $this->assertPasswordIs(self::OLD_PASSWORD);
    }

    public function testEmailIsTrimmedAndCaseInsensitive(): void
    {
        $this->runCmd(['yes', '   Target@Example.TEST  ', self::NEW_PASSWORD, self::NEW_PASSWORD]);

        $this->assertPasswordIs(self::NEW_PASSWORD);
    }

    public function testEmptyEmailIsRejectedAndAskedAgain(): void
    {
        $this->runCmd(['yes', '', self::TARGET_EMAIL, self::NEW_PASSWORD, self::NEW_PASSWORD]);

        $this->assertStringContainsString('E-mail address must not be empty.', $this->tester->getDisplay());
        $this->assertPasswordIs(self::NEW_PASSWORD);
    }

    public function testUnknownEmailIsRejectedAndAskedAgain(): void
    {
        $this->runCmd(['yes', 'nobody@example.test', self::TARGET_EMAIL, self::NEW_PASSWORD, self::NEW_PASSWORD]);

        $this->assertStringContainsString('No user found with e-mail address', $this->tester->getDisplay());
        $this->assertStringContainsString('nobody@example.test', $this->tester->getDisplay());
        $this->assertPasswordIs(self::NEW_PASSWORD);
    }

    public function testAbortsAfterFiveUnknownEmailsAndChangesNothing(): void
    {
        $inputs = ['yes'];
        for ($i = 1; $i <= 5; ++$i) {
            $inputs[] = \sprintf('nobody%d@example.test', $i);
        }

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('#^No user found with e-mail address.+$#');

        try {
            $this->runCmd($inputs);
        } finally {
            $this->assertPasswordIs(self::OLD_PASSWORD);
        }
    }

    #[DataProvider('invalidPasswordProvider')]
    public function testInvalidPasswordIsRejectedAndAskedAgain(string $badPassword, string $expectedMessage): void
    {
        $this->runCmd(['yes', self::TARGET_EMAIL, $badPassword, self::NEW_PASSWORD, self::NEW_PASSWORD]);

        $this->assertStringContainsString($expectedMessage, $this->tester->getDisplay());
        $this->assertPasswordIs(self::NEW_PASSWORD);
        $this->assertPasswordIsNot($badPassword);
    }

    public static function invalidPasswordProvider(): \Generator
    {
        yield 'empty' => ['', 'Password must not be empty.'];
        yield 'too short' => ['abc', 'at least 5 characters'];
        yield 'too weak' => ['abcdef', 'Das Passwort ist zu schwach'];
    }

    public function testPasswordMismatchIsRejectedAndAskedAgain(): void
    {
        $this->runCmd(['yes', self::TARGET_EMAIL, self::NEW_PASSWORD, 'something-else-entirely', self::NEW_PASSWORD]);

        $this->assertStringContainsString('Password does not match.', $this->tester->getDisplay());
        $this->assertPasswordIs(self::NEW_PASSWORD);
        $this->assertPasswordIsNot('something-else-entirely');
    }

    public function testEmailSuggestionsAreSortedAndMatchThePrefix(): void
    {
        foreach (['alpha@example.test', 'alpine@example.test', 'beta@example.test', 'alp.x@example.test'] as $email) {
            $this->createUser($email, 'some-password-1!');
        }

        /** @var UserRepository $repository */
        $repository = $this->em->getRepository(User::class);

        $this->assertSame(
            ['alp.x@example.test', 'alpha@example.test', 'alpine@example.test'],
            $repository->findEmailsStartingWith('alp'),
        );
        $this->assertSame([self::TARGET_EMAIL], $repository->findEmailsStartingWith('tar'));
        $this->assertSame([], $repository->findEmailsStartingWith('zzz'));
    }

    public function testEmailSuggestionsAreLimited(): void
    {
        for ($i = 1; $i <= 12; ++$i) {
            $this->createUser(\sprintf('many%02d@example.test', $i), 'some-password-1!');
        }

        /** @var UserRepository $repository */
        $repository = $this->em->getRepository(User::class);

        $this->assertCount(10, $repository->findEmailsStartingWith('many'));
        $this->assertCount(3, $repository->findEmailsStartingWith('many', 3));
    }

    public function testEmailSuggestionsTreatWildcardsLiterally(): void
    {
        /** @var UserRepository $repository */
        $repository = $this->em->getRepository(User::class);

        $this->assertSame([], $repository->findEmailsStartingWith('%'));
        $this->assertSame([], $repository->findEmailsStartingWith('_'));
    }
}
