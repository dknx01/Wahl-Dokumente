<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Fixtures;

use App\Entity\User;
use App\Entity\UserRoles;
use App\Tests\Faker\CustomFaker;
use Dknx01\DataFixturesPhpUnit\Contract\FakerAware;
use Doctrine\Common\DataFixtures\FixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Generator;

class UserFixture implements FixtureInterface, FakerAware
{
    /**
     * @param array{
     *     'email'?: string|null,
     *     'roles'?: string|null,
     *     'password'?: string|null,
     *     'active'?: bool|null
     * }[] $data
     */
    public function __construct(
        private readonly UserRoles $userRoles = UserRoles::ROLE_ADMIN,
        private readonly int $numbers = 1,
        private readonly array $data = [],
    ) {
    }
    /** @var Generator&CustomFaker */
    private Generator $faker;

    /**
     * @param Generator&CustomFaker $faker
     */
    public function setFaker(Generator $faker): void
    {
        $this->faker = $faker;
    }

    public function load(ObjectManager $manager): void
    {
        for ($i = 0; $i < $this->numbers; ++$i) {
            $user = new User();
            $user->setEmail($this->getValue($i, 'email') ?: $this->faker->unique()->safeEmail());
            $user->setIsActive($this->getValue($i, 'active') ?: true);
            $user->setRoles($this->getValue($i, 'roles') ?: [$this->userRoles->name]);
            $user->setPassword($this->getValue($i, 'password') ?: $this->faker->password(12));
            $manager->persist($user);
            $manager->flush();
        }
    }

    private function getValue(int $index, string $key): ?string
    {
        if (\array_key_exists($index, $this->data)) {
            return $this->data[$index][$key] ?? null;
        }

        return null;
    }
}
