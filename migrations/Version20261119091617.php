<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261119091617 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Signature count history table changes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE signature_count_history ADD signature_count_ref_id BINARY(16) DEFAULT NULL');
        $this->addSql('ALTER TABLE signature_count_history ADD CONSTRAINT FK_56FF12E3D55060ED FOREIGN KEY (signature_count_ref_id) REFERENCES signature_count (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_56FF12E3D55060ED ON signature_count_history (signature_count_ref_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE signature_count_history DROP FOREIGN KEY FK_56FF12E3D55060ED');
        $this->addSql('DROP INDEX IDX_56FF12E3D55060ED ON signature_count_history');
        $this->addSql('ALTER TABLE signature_count_history DROP signature_count_ref_id');
    }
}
