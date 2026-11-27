<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Twig\Extension;

use Psr\Log\LoggerInterface;
use Twig\Attribute\AsTwigFunction;

readonly class UserAgentExtension
{
    public function __construct(
        private string $filePath,
        private string $cachePath,
        private LoggerInterface $logger,
    ) {
    }

    #[AsTwigFunction('user_agents')]
    public function __invoke(): \Generator
    {
        if (!file_exists($this->cachePath)) {
            $this->createCache();
        }
        $file = @fopen($this->cachePath, 'r');
        if ($file) {
            while (($line = fgets($file)) !== false) {
                yield $line;
            }
            fclose($file);
        }
        yield '';
    }

    private function createCache(): void
    {
        $cacheFile = fopen($this->cachePath, 'ab+');
        if (file_exists($this->cachePath)) {
            try {
                foreach (json_decode(file_get_contents($this->filePath), true, 512, \JSON_THROW_ON_ERROR) as $userAgent => $data) {
                    fwrite($cacheFile, $userAgent."\n");
                }
            } catch (\JsonException $e) {
                $this->logger->error($e->getMessage(), ['task' => 'create robots.txt cache file']);
                @unlink($this->cachePath);
            }
        }
        fclose($cacheFile);
    }
}
