<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Tests;

use Faker\Factory;
use Faker\Generator;
use Faker\Provider\Base;

trait FakerTrait
{
    protected Generator $faker;

    protected function loadFaker(): void
    {
        $this->faker = Factory::create();
        /*
         * Registers all valid providers on the generator and returns it.
         */
        foreach ($this->discover() as $providerClass) {
            $this->faker->addProvider(new $providerClass($this->faker));
        }
    }

    /**
     * @return list<class-string<Base>>
     */
    private function discover(): array
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator('/var/www/html/tests/Faker', \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        $classes = [];
        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if (!$file->isFile() || 'php' !== $file->getExtension()) {
                continue;
            }

            $class = $this->classNameFor($file);
            if ($this->isProvider($class, $file)) {
                $classes[] = $class;
            }
        }

        sort($classes);

        return $classes;
    }

    private function classNameFor(\SplFileInfo $file): string
    {
        $relativePath = substr($file->getRealPath(), \strlen('/var/www/html/tests/Faker') + 1, -\strlen('.php'));

        return 'App\Tests\\'.str_replace(\DIRECTORY_SEPARATOR, '\\', $relativePath);
    }

    /**
     * @phpstan-assert-if-true class-string<Base> $class
     */
    private function isProvider(string $class, \SplFileInfo $file): bool
    {
        if (!class_exists($class)) {
            return false;
        }

        $reflection = new \ReflectionClass($class);

        // the autoloaded class must really come from this file
        if ($reflection->getFileName() !== $file->getRealPath()) {
            return false;
        }

        if (!$reflection->isInstantiable() || !$reflection->isSubclassOf(Base::class)) {
            return false;
        }

        // providers are created with the generator as the only argument
        $constructor = $reflection->getConstructor();

        return null === $constructor || $constructor->getNumberOfRequiredParameters() <= 1;
    }
}
