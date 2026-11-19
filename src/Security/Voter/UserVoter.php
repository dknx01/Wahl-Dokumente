<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Security\Voter;

use App\Entity\User;
use App\Entity\UserRoles;
use App\Repository\UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, User>
 */
class UserVoter extends Voter
{
    public const string EDIT = 'USER_EDIT';
    public const string DELETE = 'USER_DELETE';

    public function __construct(
        private readonly Security $security,
        private readonly UserRepository $userRepository,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::EDIT, self::DELETE], true) && $subject instanceof User;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $actor = $token->getUser();
        if (!$actor instanceof User || !$this->security->isGranted(UserRoles::ROLE_ADMIN->name)) {
            return false;
        }

        $targetIsSuperAdmin = \in_array(UserRoles::ROLE_SUPER_ADMIN->name, $subject->getRoles(), true);

        // only superadmins may manage superadmins
        if ($targetIsSuperAdmin && !$this->security->isGranted(UserRoles::ROLE_SUPER_ADMIN->name)) {
            return false;
        }

        if (self::DELETE === $attribute) {
            if ($subject->getUserIdentifier() === $actor->getUserIdentifier()) {
                return false;   // not yourself
            }
            if ($targetIsSuperAdmin && $this->userRepository->countSuperAdmins() <= 1) {
                return false;   // never remove the last superadmin
            }
        }

        return true;
    }
}
