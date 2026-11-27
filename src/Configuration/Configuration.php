<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Configuration;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

use function Symfony\Component\String\u;

class Configuration
{
    private const string VERSION = 'Wahldokumente 0.3';
    private const string HOME_FAQ_DEFAULT = 'home/faq-default';
    private const string HOME_FAQ_CUSTOM = 'custom/';
    private ConfigurationItem $config;

    public function __construct(
        private readonly CacheInterface $cache,
        #[Autowire('%kernel.project_dir%/wsa.config.php')] string $configPath,
        #[Autowire('%kernel.project_dir%')] string $basePath,
        #[Autowire('%kernel.environment%')] private readonly string $env,
    ) {
        $this->config = $this->cache->get(
            'wsa_configuration',
            fn (ItemInterface $item) => $this->getConfig($configPath, $basePath),
        );
    }

    private function getConfig(string $configPath, string $basePath): ConfigurationItem
    {
        $config = require $configPath;
        $config['impress'] = u($config['impress'])->replace('\n', '')->toString();
        $config['logoPath'] = $this->cleanupNonStream($basePath.'/'.$config['logoPath']);
        $config['organisationLogoPath'] = $this->cleanupNonStream($basePath.'/'.$config['organisationLogoPath']);
        $config['uuHelpWk'] = $this->cleanupNonStream($basePath.'/'.$config['uuHelpWk']);
        $config['uuHelpLl'] = $this->cleanupNonStream($basePath.'/'.$config['uuHelpLl']);
        $config['rsl'] = new Rsl(
            copyrightType: $config['rsl']['copyrightType'] ?? null,
            copyrightName: $config['rsl']['copyrightName'] ?? null,
            copyrightContactUrl: $config['rsl']['copyrightContactUrl'] ?? null,
            terms: $config['rsl']['terms'] ?? null,
        );
        $config['version'] = self::VERSION;
        $config['faqFile'] = $config['faq'] ?? null;
        unset($config['faq']);

        return new ConfigurationItem(...$config);
    }

    public function getImpress(): string
    {
        return $this->config->impress;
    }

    public function getOrganisationLogo(): string
    {
        return (string) file_get_contents($this->config->organisationLogoPath);
    }

    public function getLogo(): string
    {
        return (string) file_get_contents($this->config->logoPath);
    }

    public function getPageTitle(): string
    {
        return $this->config->pageTitle;
    }

    public function getUuWkAsBase64(): string
    {
        return \sprintf('data:%s;base64,%s', 'image/png', base64_encode((string) file_get_contents($this->config->uuHelpWk)));
    }

    public function getUuLLAsBase64(): string
    {
        return \sprintf('data:%s;base64,%s', 'image/png', base64_encode((string) file_get_contents($this->config->uuHelpLl)));
    }

    public function getUuHelp(string $type): string
    {
        return match ($type) {
            'wk' => $this->getUuWkAsBase64(),
            'll' => $this->getUuLlAsBase64(),
            default => 'data:image/png;base64,',
        };
    }

    public function getPrivacy(): string
    {
        return $this->config->privacy;
    }

    public function rsl(): Rsl
    {
        return $this->config->rsl;
    }

    public function resultsAsStart(): bool
    {
        if (null === $this->config->resultAsStart) {
            return false;
        }

        return \in_array($this->env, $this->config->resultAsStart, true);
    }

    private function cleanupNonStream(string $string): string
    {
        return preg_match('#^[a-z]+://.+$#', $string) ? $string : realpath($string);
    }

    public function getVersion(): string
    {
        return $this->config->version;
    }

    public function faqFile(): string
    {
        $file = match (!empty($this->config->faqFile)) {
            true => u(self::HOME_FAQ_CUSTOM.$this->config->faqFile),
            default => u(self::HOME_FAQ_DEFAULT),
        };

        return $file->ensureStart('/')->ensureEnd('.html.twig')->toString();
    }
}
