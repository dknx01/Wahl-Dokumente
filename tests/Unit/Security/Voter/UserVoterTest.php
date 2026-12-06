<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Security\Voter;

use App\Entity\User;
use App\Entity\UserRoles;
use App\Repository\UserRepository;
use App\Security\Voter\UserVoter;
use App\Tests\FakerTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\AbstractToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class UserVoterTest extends TestCase
{
    use FakerTrait;
    use ProphecyTrait;

    public static function provideSupports(): \Generator
    {
        yield [new User(), 'foo'];
        yield [new \stdClass(), UserVoter::EDIT];
        yield [null, UserVoter::DELETE];
    }

    #[DataProvider('provideSupports')]
    public function testSupportsFailed(?object $subject, string $attribute): void
    {
        $voter = new UserVoter(
            $this->prophesize(Security::class)->reveal(),
            $this->prophesize(UserRepository::class)->reveal(),
        );
        $token = new class extends AbstractToken {};
        if ($subject instanceof User) {
            $token->setUser($subject);
        }
        $this->assertEquals(VoterInterface::ACCESS_ABSTAIN, $voter->vote($token, $subject, [$attribute]));
    }

    public static function provideVote(): \Generator
    {
        yield 'No Admin role' => [
            static function (UserVoterTest $voterTest) {
                $security = $voterTest->prophesize(Security::class);
                $security->isGranted(UserRoles::ROLE_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(false);
                $userRepository = $voterTest->prophesize(UserRepository::class);
                $user = new User();
                $token = new class extends AbstractToken {};
                $token->setUser($user);

                return [$token, $userRepository, $security, $user, UserVoter::EDIT];
            },
            VoterInterface::ACCESS_DENIED,
        ];
        yield 'No user in token' => [
            static function (UserVoterTest $voterTest) {
                $security = $voterTest->prophesize(Security::class);
                $security->isGranted(UserRoles::ROLE_ADMIN->name)
                    ->shouldNotBeCalled();
                $userRepository = $voterTest->prophesize(UserRepository::class);
                $user = new User();
                $token = new class extends AbstractToken {};

                return [$token, $userRepository, $security, $user, UserVoter::EDIT];
            },
            VoterInterface::ACCESS_DENIED,
        ];
        yield 'User has no Admin role' => [
            static function (UserVoterTest $voterTest) {
                $security = $voterTest->prophesize(Security::class);
                $security->isGranted(UserRoles::ROLE_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(false);
                $userRepository = $voterTest->prophesize(UserRepository::class);
                $user = new User();
                $user->setRoles([UserRoles::ROLE_ADMIN->name]);
                $token = new class extends AbstractToken {};
                $token->setUser($user);

                return [$token, $userRepository, $security, $user, UserVoter::EDIT];
            },
            VoterInterface::ACCESS_DENIED,
        ];
        yield 'User has no Super-Admin role' => [
            static function (UserVoterTest $voterTest) {
                $security = $voterTest->prophesize(Security::class);
                $security->isGranted(UserRoles::ROLE_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(true);
                $security->isGranted(UserRoles::ROLE_SUPER_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(false);
                $userRepository = $voterTest->prophesize(UserRepository::class);
                $user = new User();
                $user->setRoles([UserRoles::ROLE_SUPER_ADMIN->name]);
                $token = new class extends AbstractToken {};
                $token->setUser($user);

                return [$token, $userRepository, $security, $user, UserVoter::EDIT];
            },
            VoterInterface::ACCESS_DENIED,
        ];
        yield 'granted' => [
            static function (UserVoterTest $voterTest) {
                $security = $voterTest->prophesize(Security::class);
                $security->isGranted(UserRoles::ROLE_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(true);
                $security->isGranted(UserRoles::ROLE_SUPER_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(true);
                $userRepository = $voterTest->prophesize(UserRepository::class);
                $user = new User();
                $user->setRoles([UserRoles::ROLE_SUPER_ADMIN->name]);
                $token = new class extends AbstractToken {};
                $token->setUser($user);

                return [$token, $userRepository, $security, $user, UserVoter::EDIT];
            },
            VoterInterface::ACCESS_GRANTED,
        ];
        yield 'Delete Action granted' => [
            static function (UserVoterTest $voterTest) {
                $security = $voterTest->prophesize(Security::class);
                $security->isGranted(UserRoles::ROLE_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(true);
                $security->isGranted(UserRoles::ROLE_SUPER_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(true);
                $userRepository = $voterTest->prophesize(UserRepository::class);
                $userRepository->countSuperAdmins()->shouldBeCalledOnce()
                    ->willReturn(2);
                $user = new User();
                $user->setEmail($voterTest->faker->safeEmail());

                $token = new class extends AbstractToken {};
                $token->setUser($user);

                $subject = new User();
                $subject->setRoles([UserRoles::ROLE_SUPER_ADMIN->name]);

                return [$token, $userRepository, $security, $subject, UserVoter::DELETE];
            },
            VoterInterface::ACCESS_GRANTED,
        ];
        yield 'Delete Action denied, same user' => [
            static function (UserVoterTest $voterTest) {
                $security = $voterTest->prophesize(Security::class);
                $security->isGranted(UserRoles::ROLE_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(true);
                $security->isGranted(UserRoles::ROLE_SUPER_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(true);
                $userRepository = $voterTest->prophesize(UserRepository::class);
                $userRepository->countSuperAdmins()->shouldNotBeCalled();
                $user = new User();
                $user->setEmail($voterTest->faker->safeEmail());

                $token = new class extends AbstractToken {};
                $token->setUser($user);

                $user->setRoles([UserRoles::ROLE_SUPER_ADMIN->name]);

                return [$token, $userRepository, $security, $user, UserVoter::DELETE];
            },
            VoterInterface::ACCESS_DENIED,
        ];
        yield 'Delete Action denied, last super admin' => [
            static function (UserVoterTest $voterTest) {
                $security = $voterTest->prophesize(Security::class);
                $security->isGranted(UserRoles::ROLE_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(true);
                $security->isGranted(UserRoles::ROLE_SUPER_ADMIN->name)
                    ->shouldBeCalledOnce()
                    ->willReturn(true);
                $userRepository = $voterTest->prophesize(UserRepository::class);
                $userRepository->countSuperAdmins()->shouldBeCalledOnce()
                    ->willReturn(1);
                $user = new User();
                $user->setEmail($voterTest->faker->safeEmail());

                $token = new class extends AbstractToken {};
                $token->setUser($user);

                $subject = new User();
                $subject->setRoles([UserRoles::ROLE_SUPER_ADMIN->name]);

                return [$token, $userRepository, $security, $subject, UserVoter::DELETE];
            },
            VoterInterface::ACCESS_DENIED,
        ];
    }

    #[DataProvider('provideVote')]
    public function testVote(callable $callable, int $expected): void
    {
        $this->loadFaker();
        [$token, $userRepository, $security, $user, $attribute] = $callable($this);
        $voter = new UserVoter($security->reveal(), $userRepository->reveal());

        $this->assertEquals($expected, $voter->vote($token, $user, [$attribute]));
    }
}
