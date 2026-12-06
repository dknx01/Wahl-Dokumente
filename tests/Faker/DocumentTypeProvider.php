<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Faker;

class DocumentTypeProvider
{
    private const array ELECTIONS = [
        'Bundestagswahl',
        'LTW Baden-Württemberg',
        'LTW Bayern',
        'AGH Berlin',
        'LTW Brandenburg',
        'Bürgerschaftswahl Bremen',
        'Senatswahl Hamburg',
        'LTW Hessen',
        'LTW Mecklenburg-Vorpommern',
        'LTW Niedersachsen',
        'LTW Nordrhein-Westfalen',
        'LTW Rheinland-Pfalz',
        'LTW Saarland',
        'LTW Sachsen',
        'LTW Sachsen-Anhalt',
        'LTW Schleswig-Holstein',
        'LTW Thüringen',
        'Landratswahl Musterkreis',
        'Bürgermeisterwahl Musterstadt',
    ];

    public function documentType(): string
    {
        return self::ELECTIONS[array_rand(self::ELECTIONS)];
    }
}
