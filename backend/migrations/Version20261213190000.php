<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** INBOX minimale privée (V2.0 §29.1, accord du 13/12/2026) : migration additive, aucune donnée. */
final class Version20261213190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Entrées INBOX privées (inbox_item)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE inbox_item (id UUID NOT NULL, provisional_ref VARCHAR(32) NOT NULL, verbatim TEXT NOT NULL, kind VARCHAR(24) NOT NULL, target VARCHAR(16) NOT NULL, target_ref VARCHAR(64) DEFAULT NULL, origin VARCHAR(16) NOT NULL, visibility VARCHAR(16) NOT NULL, triage_status VARCHAR(16) NOT NULL, created_by VARCHAR(120) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_inbox_provisional_ref ON inbox_item (provisional_ref)');
        $this->addSql('CREATE INDEX idx_inbox_created ON inbox_item (created_at)');
        $this->addSql("ALTER TABLE inbox_item ADD CONSTRAINT chk_inbox_private CHECK (visibility = 'PRIVATE')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE inbox_item');
    }
}
