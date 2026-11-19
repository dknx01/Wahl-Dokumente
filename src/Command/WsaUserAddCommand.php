<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Command;

use App\Entity\User;
use App\Entity\UserRoles;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PasswordStrength;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(name: 'wsa:user:add', description: 'Add a new user')]
class WsaUserAddCommand extends Command
{
    public function __construct(
        private readonly ValidatorInterface $validator,
        private readonly UserRepository $userRepository,
        private readonly PasswordHasherFactoryInterface $hasherFactory,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Add a new user');

        $email = $io->ask(
            question: 'Enter the email address',
            validator: function (?string $value): string {
                $value = trim((string) $value);

                $violations = $this->validator->validate($value, [
                    new NotBlank(message: 'The email address must not be empty.'),
                    new Email(message: 'This is not a valid email address.'),
                ]);

                if (\count($violations) > 0) {
                    throw new \RuntimeException($violations->get(0)->getMessage());
                }
                if (null !== $this->userRepository->findOneBy(['email' => $value])) {
                    throw new \RuntimeException(\sprintf('A user with the email address "%s" already exists.', $value));
                }

                return $value;
            },
        );
        $password = $io->askHidden(
            question: 'Enter the password (input is hidden)',
            validator: function (?string $value): string {
                $value = (string) $value;

                $violations = $this->validator->validate($value, [
                    new NotBlank(message: 'The password must not be empty.'),
                    new Length(min: 5, minMessage: 'The password must have at least {{ limit }} characters.'),
                    new PasswordStrength(minScore: PasswordStrength::STRENGTH_MEDIUM),
                ]);

                if (\count($violations) > 0) {
                    throw new \RuntimeException($violations->get(0)->getMessage());
                }

                return $value;
            },
        );

        $io->askHidden(
            question: 'Repeat the password',
            validator: static function (?string $value) use ($password): string {
                if ((string) $value !== $password) {
                    throw new \RuntimeException('The passwords do not match.');
                }

                return (string) $value;
            },
        );
        // hash the password, never store or print the plain text
        $hash = $this->hasherFactory
            ->getPasswordHasher(User::class)   // your user class
            ->hash($password);

        $roles = $io->choice('Select the roles for the user', [UserRoles::ROLE_USER->name, UserRoles::ROLE_ADMIN->name, UserRoles::ROLE_SUPER_ADMIN->name], multiSelect: true);

        $user = new User();
        $user->setEmail($email);
        $user->setPassword($hash);
        $user->setRoles($roles);
        $user->setIsActive(true);
        $this->userRepository->save($user);

        $io->success('The user was successfully added.');

        return Command::SUCCESS;
    }
}
