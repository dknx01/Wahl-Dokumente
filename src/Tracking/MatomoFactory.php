<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Tracking;

class MatomoFactory
{
    public static function getMatomo(int $siteId, ?string $authToken, string $apiUrl = ''): \MatomoTracker
    {
        $instance = new \MatomoTracker(
            $siteId,
            $apiUrl
        );
        $instance->token_auth = $authToken;

        return $instance;
    }
}
