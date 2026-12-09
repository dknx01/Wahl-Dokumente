<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\AppUserProvider;
use App\Security\AuthMode;
use App\Tests\FakerTrait;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Drenso\OidcBundle\Model\OidcTokens;
use Drenso\OidcBundle\Model\OidcUserData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\InMemoryUser;

class AppUserProviderTest extends TestCase
{
    use FakerTrait;
    use ProphecyTrait;

    /** @var ObjectProphecy<UserRepository> */
    private ObjectProphecy $userRepository;

    /** @var ObjectProphecy<EntityManagerInterface> */
    private ObjectProphecy $entityManager;

    /** @var ObjectProphecy<UserPasswordHasherInterface> */
    private ObjectProphecy $passwordHasher;

    protected function setUp(): void
    {
        $this->loadFaker();
        $this->userRepository = $this->prophesize(UserRepository::class);
        $this->entityManager = $this->prophesize(EntityManagerInterface::class);
        $this->passwordHasher = $this->prophesize(UserPasswordHasherInterface::class);
    }

    private function createProvider(
        string $mode = AuthMode::OIDC,
        string $defaultRole = 'ROLE_ADMIN',
        bool $autoCreate = true,
        string $allowedDomains = '',
    ): AppUserProvider {
        return new AppUserProvider(
            $this->userRepository->reveal(),
            $this->entityManager->reveal(),
            $this->passwordHasher->reveal(),
            new AuthMode($mode),
            $defaultRole,
            $autoCreate,
            $allowedDomains,
        );
    }

    /**
     * @param list<string> $roles
     */
    private function createUserEntity(string $email, array $roles = ['ROLE_USER']): User
    {
        $user = new User()->setEmail($email)->setRoles($roles);
        $user->setPassword('stored-hash');

        return $user;
    }

    private function oidcData(): OidcUserData
    {
        return new \ReflectionClass(OidcUserData::class)->newInstanceWithoutConstructor();
    }

    private function oidcTokens(): OidcTokens
    {
        return new \ReflectionClass(OidcTokens::class)->newInstanceWithoutConstructor();
    }

    private function ensureUserExists(AppUserProvider $provider, string $identifier): void
    {
        $provider->ensureUserExists($identifier, $this->oidcData(), $this->oidcTokens());
    }

    private function givenNoUserExistsFor(string $email): void
    {
        $this->userRepository->findOneBy(['email' => $email])->willReturn(null);
    }

    private function expectNoUserCreation(): void
    {
        $this->entityManager->persist(Argument::any())->shouldNotBeCalled();
        $this->entityManager->flush()->shouldNotBeCalled();
        $this->passwordHasher->hashPassword(Argument::cetera())->shouldNotBeCalled();
    }

    /**
     * @return \ArrayObject<array-key, User>
     */
    private function expectOneUserCreation(): \ArrayObject
    {
        $persisted = new \ArrayObject();

        $this->passwordHasher
            ->hashPassword(Argument::type(User::class), Argument::type('string'))
            ->willReturn('hashed-secret');
        $this->entityManager
            ->persist(Argument::type(User::class))
            ->will(static function (array $args) use ($persisted): void {
                $persisted[] = $args[0];
            })
            ->shouldBeCalledOnce();
        $this->entityManager->flush()->shouldBeCalledOnce();

        return $persisted;
    }

    public static function allowedRoleProvider(): \Generator
    {
        yield 'user' => ['ROLE_USER'];
        yield 'admin' => ['ROLE_ADMIN'];
        yield 'superadmin' => ['ROLE_SUPERADMIN'];
    }

    #[DataProvider('invalidRoleProvider')]
    public function testConstructorRejectsInvalidDefaultRole(string $role): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIs('OIDC_DEFAULT_ROLE must be one of ROLE_USER, ROLE_ADMIN, ROLE_SUPERADMIN.');

        $this->createProvider(defaultRole: $role);
    }

    public static function invalidRoleProvider(): \Generator
    {
        yield 'unknown role' => ['ROLE_FOO'];
        yield 'empty' => [''];
        yield 'lowercase' => ['role_admin'];
        yield 'with spaces' => [' ROLE_ADMIN '];
    }

    public function testEnsureUserExistsFailsWhenOidcIsDisabled(): void
    {
        $this->userRepository->findOneBy(Argument::any())->shouldNotBeCalled();
        $this->expectNoUserCreation();

        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessageIs('OIDC login is not enabled.');

        $this->ensureUserExists($this->createProvider(mode: AuthMode::FORM), $this->faker->safeEmail());
    }

    #[DataProvider('invalidEmailProvider')]
    public function testEnsureUserExistsRejectsInvalidEmails(string $identifier): void
    {
        $this->userRepository->findOneBy(Argument::any())->shouldNotBeCalled();
        $this->expectNoUserCreation();

        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessageIs('The identity provider did not return a valid email address.');

        $this->ensureUserExists($this->createProvider(), $identifier);
    }

    public static function invalidEmailProvider(): \Generator
    {
        yield 'empty' => [''];
        yield 'only spaces' => ['   '];
        yield 'no at sign' => ['plainstring'];
        yield 'no local part' => ['@example.test'];
        yield 'no domain' => ['user@'];
        yield 'two at signs' => ['two@@example.test'];
    }

    public function testEnsureUserExistsKeepsExistingUserUntouched(): void
    {
        $existing = $this->createUserEntity('existing@example.test', ['ROLE_USER']);
        $this->userRepository->findOneBy(['email' => 'existing@example.test'])
            ->willReturn($existing)
            ->shouldBeCalledOnce();
        $this->expectNoUserCreation();

        $this->ensureUserExists($this->createProvider(), '  Existing@Example.TEST ');

        $this->assertSame(['ROLE_USER'], $existing->getRoles(), 'roles stay as in the user table');
    }

    public function testEnsureUserExistsRejectsUnknownUserWhenAutoCreateIsOff(): void
    {
        $this->givenNoUserExistsFor('unknown@example.test');
        $this->expectNoUserCreation();

        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessageIs('No user exists for "unknown@example.test".');

        $this->ensureUserExists($this->createProvider(autoCreate: false), 'unknown@example.test');
    }

    public function testEnsureUserExistsCreatesUserWithNormalizedEmailAndDefaultRole(): void
    {
        $this->givenNoUserExistsFor('new.user@example.test');
        $persisted = $this->expectOneUserCreation();

        $this->ensureUserExists($this->createProvider(), '  New.User@Example.TEST ');

        $this->assertCount(1, $persisted);
        $this->assertSame('new.user@example.test', $persisted[0]->getEmail());
        $this->assertContains('ROLE_ADMIN', $persisted[0]->getRoles(), 'ROLE_ADMIN is the default');
        $this->assertSame('hashed-secret', $persisted[0]->getPassword());
    }

    #[DataProvider('allowedRoleProvider')]
    public function testEnsureUserExistsAssignsTheConfiguredDefaultRole(string $role): void
    {
        $email = strtolower($this->faker->safeEmail());
        $this->givenNoUserExistsFor($email);
        $persisted = $this->expectOneUserCreation();

        $this->ensureUserExists($this->createProvider(defaultRole: $role), $email);

        $this->assertCount(1, $persisted);
        $this->assertContains($role, $persisted[0]->getRoles());
    }

    public function testCreatedUsersGetDifferentUnusableRandomPasswords(): void
    {
        $firstEmail = 'first@example.test';
        $secondEmail = 'second@example.test';
        $this->givenNoUserExistsFor($firstEmail);
        $this->givenNoUserExistsFor($secondEmail);

        $plainPasswords = [];
        $this->passwordHasher
            ->hashPassword(Argument::type(User::class), Argument::type('string'))
            ->will(static function (array $args) use (&$plainPasswords): string {
                $plainPasswords[] = $args[1];

                return 'hash-'.\count($plainPasswords);
            })
            ->shouldBeCalledTimes(2);
        $this->entityManager->persist(Argument::type(User::class))->shouldBeCalledTimes(2);
        $this->entityManager->flush()->shouldBeCalledTimes(2);

        $provider = $this->createProvider();
        $this->ensureUserExists($provider, $firstEmail);
        $this->ensureUserExists($provider, $secondEmail);

        $this->assertCount(2, $plainPasswords);
        foreach ($plainPasswords as $plain) {
            $this->assertSame(64, \strlen($plain), '32 random bytes as hex');
            $this->assertTrue(ctype_xdigit($plain));
        }
        $this->assertNotSame($plainPasswords[0], $plainPasswords[1]);
    }

    #[DataProvider('permittedEmailProvider')]
    public function testAllowedDomainsPermitMatchingEmails(string $allowedDomains, string $identifier, string $expectedEmail): void
    {
        $this->givenNoUserExistsFor($expectedEmail);
        $persisted = $this->expectOneUserCreation();

        $this->ensureUserExists($this->createProvider(allowedDomains: $allowedDomains), $identifier);

        $this->assertCount(1, $persisted);
        $this->assertSame($expectedEmail, $persisted[0]->getEmail());
    }

    public static function permittedEmailProvider(): \Generator
    {
        yield 'first domain' => ['example.test,example.org', 'a@example.test', 'a@example.test'];
        yield 'second domain' => ['example.test,example.org', 'b@example.org', 'b@example.org'];
        yield 'whitespace and case in config' => ['  Example.TEST , Example.ORG ', 'c@example.org', 'c@example.org'];
        yield 'case in the email' => ['example.org', 'D@EXAMPLE.ORG', 'd@example.org'];
    }

    #[DataProvider('rejectedEmailProvider')]
    public function testAllowedDomainsRejectOtherDomains(string $identifier, string $normalized): void
    {
        $this->givenNoUserExistsFor($normalized);
        $this->expectNoUserCreation();

        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessageMatches('/^.+ is not allowed.$/');

        $this->ensureUserExists($this->createProvider(allowedDomains: 'example.test,example.org'), $identifier);
    }

    public static function rejectedEmailProvider(): \Generator
    {
        yield 'other domain' => ['x@other.test', 'x@other.test'];
        yield 'subdomain is not the domain' => ['x@sub.example.test', 'x@sub.example.test'];
        yield 'domain only as suffix' => ['x@notexample.test', 'x@notexample.test'];
    }

    #[DataProvider('emptyDomainListProvider')]
    public function testEmptyDomainListMeansNoRestriction(string $allowedDomains): void
    {
        $email = 'anyone@whatever.test';
        $this->givenNoUserExistsFor($email);
        $persisted = $this->expectOneUserCreation();

        $this->ensureUserExists($this->createProvider(allowedDomains: $allowedDomains), $email);

        $this->assertCount(1, $persisted);
    }

    public static function emptyDomainListProvider(): \Generator
    {
        yield 'empty string' => [''];
        yield 'only separators' => [' , ,, '];
    }

    public function testDomainFilterDoesNotApplyToExistingUsers(): void
    {
        $existing = $this->createUserEntity('old@other.test');
        $this->userRepository->findOneBy(['email' => 'old@other.test'])->willReturn($existing);
        $this->expectNoUserCreation();

        $this->ensureUserExists($this->createProvider(allowedDomains: 'example.test'), 'old@other.test');

        $this->addToAssertionCount(1);   // reaching this line means: no exception
    }

    public function testParallelFirstLoginIsIgnored(): void
    {
        $email = 'race@example.test';
        $this->givenNoUserExistsFor($email);
        $this->passwordHasher
            ->hashPassword(Argument::type(User::class), Argument::type('string'))
            ->willReturn('hashed-secret');
        $this->entityManager->persist(Argument::type(User::class))->shouldBeCalledOnce();
        $this->entityManager->flush()
            ->willThrow((new \ReflectionClass(UniqueConstraintViolationException::class))->newInstanceWithoutConstructor())
            ->shouldBeCalledOnce();

        $this->ensureUserExists($this->createProvider(), $email);

        $this->addToAssertionCount(1);   // the unique violation must not surface
    }

    public function testLoadOidcUserReturnsTheUserInOidcMode(): void
    {
        $user = $this->createUserEntity('oidc@example.test');
        $this->userRepository->findOneBy(['email' => 'oidc@example.test'])->willReturn($user);

        $this->assertSame($user, $this->createProvider()->loadOidcUser('oidc@example.test'));
    }

    public function testLoadOidcUserFailsWhenOidcIsDisabled(): void
    {
        $this->userRepository->findOneBy(Argument::any())->shouldNotBeCalled();

        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessageIs('OIDC login is not enabled.');

        $this->createProvider(mode: AuthMode::FORM)->loadOidcUser('oidc@example.test');
    }

    public function testLoadOidcUserFailsForUnknownUser(): void
    {
        $this->givenNoUserExistsFor('missing@example.test');

        $this->expectException(UserNotFoundException::class);

        $this->createProvider()->loadOidcUser('missing@example.test');
    }

    public function testLoadUserByIdentifierNormalizesTheIdentifier(): void
    {
        $user = $this->createUserEntity('login@example.test');
        $this->userRepository->findOneBy(['email' => 'login@example.test'])
            ->willReturn($user)
            ->shouldBeCalledOnce();

        $provider = $this->createProvider(mode: AuthMode::FORM);

        $this->assertSame($user, $provider->loadUserByIdentifier('  Login@Example.TEST '));
    }

    public function testLoadUserByIdentifierThrowsForUnknownUser(): void
    {
        $this->givenNoUserExistsFor('ghost@example.test');

        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessageIs('User "ghost@example.test" not found.');

        $this->createProvider()->loadUserByIdentifier('ghost@example.test');
    }

    public function testRefreshUserReloadsTheUserFromTheRepository(): void
    {
        $stored = $this->createUserEntity('refresh@example.test');
        $fresh = $this->createUserEntity('refresh@example.test', ['ROLE_ADMIN']);
        $this->userRepository->findOneBy(['email' => 'refresh@example.test'])
            ->willReturn($fresh)
            ->shouldBeCalledOnce();

        $refreshed = $this->createProvider()->refreshUser($stored);

        $this->assertSame($fresh, $refreshed);
        $this->assertNotSame($stored, $refreshed);
    }

    public function testRefreshUserFailsWhenTheUserWasDeleted(): void
    {
        $stored = $this->createUserEntity('deleted@example.test');
        $this->givenNoUserExistsFor('deleted@example.test');

        $this->expectException(UserNotFoundException::class);

        $this->createProvider()->refreshUser($stored);
    }

    public function testRefreshUserRejectsForeignUserClasses(): void
    {
        $this->userRepository->findOneBy(Argument::any())->shouldNotBeCalled();

        $this->expectException(UnsupportedUserException::class);

        $this->createProvider()->refreshUser(new InMemoryUser('someone', 'secret'));
    }

    public function testSupportsClass(): void
    {
        $provider = $this->createProvider();

        $this->assertTrue($provider->supportsClass(User::class));
        $this->assertFalse($provider->supportsClass(InMemoryUser::class));
        $this->assertFalse($provider->supportsClass(\stdClass::class));
    }
}
