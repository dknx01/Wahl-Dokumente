<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Drenso\OidcBundle\Model\OidcTokens;
use Drenso\OidcBundle\Model\OidcUserData;
use Drenso\OidcBundle\Security\UserProvider\OidcUserProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @implements UserProviderInterface<User>
 */
class AppUserProvider implements UserProviderInterface, OidcUserProviderInterface
{
    /** @var string[] */
    private const array ALLOWED_ROLES = ['ROLE_USER', 'ROLE_ADMIN', 'ROLE_SUPERADMIN'];

    /** @var list<string> */
    private readonly array $allowedDomains;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly AuthMode $authMode,
        #[Autowire(env: 'OIDC_DEFAULT_ROLE')]
        private readonly string $defaultRole,
        #[Autowire(env: 'bool:OIDC_AUTO_CREATE_USERS')]
        private readonly bool $autoCreateUsers,
        #[Autowire(env: 'OIDC_ALLOWED_EMAIL_DOMAINS')]
        string $allowedDomains,
    ) {
        if (!\in_array($defaultRole, self::ALLOWED_ROLES, true)) {
            throw new \LogicException(\sprintf('OIDC_DEFAULT_ROLE must be one of %s.', implode(', ', self::ALLOWED_ROLES)));
        }

        $this->allowedDomains = explode(',', $allowedDomains)
                |> (static fn ($x) => array_map(static fn (string $domain): string => mb_strtolower(trim($domain)), $x))
                |> array_filter(...)
                |> array_values(...);
    }

    // ---- OIDC -----------------------------------------------------------

    public function ensureUserExists(string $userIdentifier, OidcUserData $userData, OidcTokens $tokens): void
    {
        $this->assertOidcMode();

        $email = mb_strtolower(trim($userIdentifier));
        if ('' === $email || !filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            throw new UserNotFoundException('The identity provider did not return a valid email address.');
        }

        if (null !== $this->userRepository->findOneBy(['email' => $email])) {
            return;
        }

        if (!$this->autoCreateUsers) {
            throw new UserNotFoundException(\sprintf('No user exists for "%s".', $email));
        }

        if ([] !== $this->allowedDomains && !\in_array(substr(strrchr($email, '@'), 1), $this->allowedDomains, true)) {
            throw new UserNotFoundException(\sprintf('The domain of "%s" is not allowed.', $email));
        }

        $user = new User()
            ->setEmail($email)
            ->setRoles([$this->defaultRole]);
        // unusable random password: this account signs in through OIDC only
        $user->setPassword($this->passwordHasher->hashPassword($user, bin2hex(random_bytes(32))));

        try {
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            // parallel first login of the same user: the other request created it
        }
    }

    public function loadOidcUser(string $userIdentifier): UserInterface
    {
        $this->assertOidcMode();

        return $this->loadUserByIdentifier($userIdentifier);
    }

    // ---- Standard provider ----------------------------------------------

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $user = $this->userRepository->findOneBy(['email' => mb_strtolower(trim($identifier))]);
        if (!$user instanceof User) {
            throw new UserNotFoundException(\sprintf('User "%s" not found.', $identifier));
        }

        return $user;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class || is_subclass_of($class, User::class);
    }

    private function assertOidcMode(): void
    {
        if (!$this->authMode->isOidc()) {
            throw new UserNotFoundException('OIDC login is not enabled.');
        }
    }
}
