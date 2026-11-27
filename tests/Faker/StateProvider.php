<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Tests\Faker;

class StateProvider
{
    private const array STATES = [
        'Bundesrepublik',
        'Baden-Württemberg',
        'Bayern',
        'Berlin',
        'Brandenburg',
        'Bremen',
        'Hamburg',
        'Hessen',
        'Mecklenburg-Vorpommern',
        'Niedersachsen',
        'Nordrhein-Westfalen',
        'Rheinland-Pfalz',
        'Saarland',
        'Sachsen',
        'Sachsen-Anhalt',
        'Schleswig-Holstein',
        'Thüringen',
    ];

    /**
     * @return array|string[]
     */
    public function allStates(): array
    {
        return self::STATES;
    }

    public function state(): string
    {
        return self::STATES[array_rand(self::STATES)];
    }
}
