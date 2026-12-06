<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Security\Voter;

use App\Entity\User;
use App\Entity\UserRoles;
use App\Security\Voter\UserActiveVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\AbstractToken;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class UserActiveVoterTest extends TestCase
{
    use ProphecyTrait;

    public static function provideData(): \Generator
    {
        $user = new User();
        $user->setIsActive(true);
        yield [$user, UserActiveVoter::ACTIVE, true, Voter::ACCESS_GRANTED];

        yield [$user, 'foo', null, Voter::ACCESS_ABSTAIN];
        yield [new class {}, UserActiveVoter::ACTIVE, true, Voter::ACCESS_ABSTAIN];
        yield [$user, UserActiveVoter::ACTIVE, false, Voter::ACCESS_DENIED];
        $user2 = new User();
        $user2->setIsActive(false);
        yield [$user2, UserActiveVoter::ACTIVE, true, Voter::ACCESS_DENIED];
    }

    #[DataProvider('provideData')]
    public function testVote(object $subject, string $attribute, ?bool $granted, int $expected): void
    {
        $security = $this->prophesize(Security::class);
        if (UserActiveVoter::ACTIVE === $attribute && $subject instanceof User) {
            $security->isGranted(UserRoles::ROLE_ADMIN->name)
                ->shouldBeCalledOnce()
                ->willReturn($granted);
        }

        $voter = new UserActiveVoter($security->reveal());

        $token = new class extends AbstractToken {};
        if ($subject instanceof User) {
            $token->setUser($subject);
        }

        $this->assertEquals($expected, $voter->vote($token, $subject, [$attribute]));
    }
}
