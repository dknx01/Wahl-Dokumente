<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PasswordStrength;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(name: 'wsa:user:set-password', description: 'Set a new user passwort')]
class WsaUserPasswordCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Set a new password for a user');

        if (!$io->confirm('Do you really want to change the users password?', false)) {
            $io->warning('Cancelled. Nothing was changed.');

            return Command::SUCCESS;
        }

        $user = null;

        $emailQuestion = new Question('Users email address (Tab for suggestions)');
        $emailQuestion->setAutocompleterCallback(
            fn (string $userInput): array => $this->userRepository->findEmailsStartingWith(trim($userInput))
        );
        $emailQuestion->setValidator(function (?string $value) use (&$user): string {
            $value = mb_strtolower(trim((string) $value));

            if ('' === $value) {
                throw new \RuntimeException('E-mail address must not be empty.');
            }

            $user = $this->userRepository->findOneBy(['email' => $value]);
            if (!$user instanceof User) {
                throw new \RuntimeException(\sprintf('No user found with e-mail address "%s" gefunden.', $value));
            }

            return $value;
        });
        $emailQuestion->setMaxAttempts(5);

        $email = $io->askQuestion($emailQuestion);

        // 3. Neues Passwort (versteckt) mit Wiederholung
        $password = $io->askHidden(
            question: 'New password (input hidddenn)',
            validator: function (?string $value): string {
                $value = (string) $value;

                $violations = $this->validator->validate($value, [
                    new NotBlank(message: 'Password must not be empty.'),
                    new Length(min: 5, minMessage: 'Password must have at least {{ limit }} characters.'),
                    new PasswordStrength(minScore: PasswordStrength::STRENGTH_MEDIUM),
                ]);

                if (\count($violations) > 0) {
                    throw new \RuntimeException($violations->get(0)->getMessage());
                }

                return $value;
            },
        );

        $io->askHidden(
            question: 'Repeat password',
            validator: static function (?string $value) use ($password): string {
                if ((string) $value !== $password) {
                    throw new \RuntimeException('Password does not match.');
                }

                return (string) $value;
            },
        );

        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->flush();

        $io->success(\sprintf('Password for user "%s" was changed.', $email));

        return Command::SUCCESS;
    }
}
