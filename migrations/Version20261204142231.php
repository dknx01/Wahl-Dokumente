<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204142231 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adding oidc user columns';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user ADD oidc TINYINT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user DROP oidc');
    }
}
