<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261118085251 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE signature_count (id BINARY(16) NOT NULL, amount INT UNSIGNED NOT NULL, recorded_at DATETIME NOT NULL, comment LONGTEXT DEFAULT NULL, confirmed TINYINT DEFAULT 0 NOT NULL, document_id BINARY(16) NOT NULL, recorded_by_id INT NOT NULL, INDEX idx_signature_count_recorded_at (recorded_at), INDEX idx_signature_count_confirmed (confirmed), INDEX IDX_D8EB639C33F7837 (document_id), INDEX IDX_D8EB639D05A957B (recorded_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE signature_count_history (id BINARY(16) NOT NULL, signature_count_id BINARY(16) NOT NULL, action VARCHAR(10) NOT NULL, old_values JSON NOT NULL, changes JSON NOT NULL, changed_at DATETIME NOT NULL, changed_by_identifier VARCHAR(180) NOT NULL, changed_by_id INT DEFAULT NULL, INDEX idx_sc_history_signature_count (signature_count_id), INDEX idx_sc_history_changed_at (changed_at), INDEX IDX_56FF12E3828AD0A0 (changed_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE signature_count ADD CONSTRAINT FK_D8EB639C33F7837 FOREIGN KEY (document_id) REFERENCES document (id)');
        $this->addSql('ALTER TABLE signature_count ADD CONSTRAINT FK_D8EB639D05A957B FOREIGN KEY (recorded_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE signature_count_history ADD CONSTRAINT FK_56FF12E3828AD0A0 FOREIGN KEY (changed_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE document_type ADD year INT NOT NULL, ADD signature_threshold INT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE signature_count DROP FOREIGN KEY FK_D8EB639C33F7837');
        $this->addSql('ALTER TABLE signature_count DROP FOREIGN KEY FK_D8EB639D05A957B');
        $this->addSql('ALTER TABLE signature_count_history DROP FOREIGN KEY FK_56FF12E3828AD0A0');
        $this->addSql('DROP TABLE signature_count');
        $this->addSql('DROP TABLE signature_count_history');
        $this->addSql('ALTER TABLE document_type DROP year, DROP signature_threshold');
    }
}
