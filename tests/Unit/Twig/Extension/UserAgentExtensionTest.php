<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Twig\Extension;

use App\Twig\Extension\UserAgentExtension;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Psr\Log\NullLogger;
use Symfony\Component\Filesystem\Filesystem;

use function Symfony\Component\String\u;

class UserAgentExtensionTest extends TestCase
{
    private const string CACHE_FILE = __DIR__.'/../../../Data/ua.tmp';

    public function testInvoke(): void
    {
        $fs = new Filesystem();
        $fs->mkdir(u(self::CACHE_FILE)->beforeLast('/')->ensureEnd('/')->toString());
        $fs->touch(self::CACHE_FILE);

        $result = [];
        $extension = new UserAgentExtension(
            __DIR__.'/../../../../data/useragents.conf.json',
            __DIR__.'/../../../Data/ua.tmp',
            new NullLogger()
        );
        foreach ($extension() as $output) {
            $result[] = $output;
        }
        $this->assertNotEmpty($result);
        $this->assertFileExists(self::CACHE_FILE);
    }

    public function testInvokeWithJsonException(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var array<string, array<string, string>> */
            private array $data = [];

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->data[$level][] = ['text' => $message, 'context' => $context];
            }

            /**
             * @return array<string, array<string, string>>
             */
            public function getData(): array
            {
                return $this->data;
            }
        };
        $fs = new Filesystem();
        $extension = new UserAgentExtension(
            realpath(__DIR__.'/../../../Data/useragents.conf.json'),
            __DIR__.'/../../../Data/ua.tmp',
            $logger
        );
        $result = [];
        foreach ($extension() as $output) {
            $result[] = $output;
        }
        $this->assertArraysAreEqual([''], $result);
        $this->assertArraysAreEqual(
            ['error' => [[
                'text' => 'Syntax error',
                'context' => [
                    'task' => 'create robots.txt cache file',
                ],
            ]],
            ],
            $logger->getData()
        );
    }

    protected function setUp(): void
    {
        if (file_exists(self::CACHE_FILE)) {
            unlink(self::CACHE_FILE);
        }
    }

    protected function tearDown(): void
    {
        if (file_exists(self::CACHE_FILE)) {
            unlink(self::CACHE_FILE);
        }
    }
}
