<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213103935 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'F2 : modèle de données initial (domaines, nœuds, relations, alias, sources, articles et révisions append-only, méthodologies, imports, audit)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE article_revision (id UUID NOT NULL, number INT NOT NULL, title VARCHAR(500) NOT NULL, content JSON NOT NULL, author VARCHAR(200) NOT NULL, comment TEXT DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, article_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_revision_article_number ON article_revision (article_id, number)');
        $this->addSql('CREATE INDEX IDX_388BE1A77294869C ON article_revision (article_id)');
        $this->addSql('CREATE TABLE audit_log (id UUID NOT NULL, action VARCHAR(64) NOT NULL, entity_type VARCHAR(64) NOT NULL, entity_id VARCHAR(64) NOT NULL, actor VARCHAR(200) NOT NULL, payload JSON NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_audit_entity ON audit_log (entity_type, entity_id)');
        $this->addSql('CREATE TABLE domain (id UUID NOT NULL, code VARCHAR(4) NOT NULL, label VARCHAR(255) NOT NULL, status VARCHAR(16) NOT NULL, sort_order INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_domain_code ON domain (code)');
        $this->addSql('CREATE TABLE encyclopedia_article (id UUID NOT NULL, business_id VARCHAR(64) NOT NULL, title VARCHAR(500) NOT NULL, subtitle VARCHAR(500) DEFAULT NULL, slug VARCHAR(200) NOT NULL, language VARCHAR(8) NOT NULL, format VARCHAR(32) NOT NULL, editorial_status VARCHAR(16) NOT NULL, scientific_status VARCHAR(16) NOT NULL, visibility VARCHAR(8) NOT NULL, current_revision_number INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, node_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_article_business_id ON encyclopedia_article (business_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_article_slug_lang ON encyclopedia_article (slug, language)');
        $this->addSql('CREATE INDEX IDX_AE5C8E1D460D9FD7 ON encyclopedia_article (node_id)');
        $this->addSql('CREATE TABLE import_batch (id UUID NOT NULL, schema_version VARCHAR(32) NOT NULL, content_hash VARCHAR(64) NOT NULL, lot_ids JSON NOT NULL, mode VARCHAR(16) NOT NULL, report JSON NOT NULL, actor VARCHAR(200) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_import_content_hash ON import_batch (content_hash)');
        $this->addSql('CREATE TABLE knowledge_node (id UUID NOT NULL, business_id VARCHAR(64) NOT NULL, node_type VARCHAR(32) NOT NULL, title VARCHAR(500) NOT NULL, slug VARCHAR(200) NOT NULL, summary TEXT DEFAULT NULL, investigations TEXT DEFAULT NULL, origin VARCHAR(16) NOT NULL, restitution VARCHAR(16) NOT NULL, validation_status VARCHAR(16) NOT NULL, epistemic_status VARCHAR(8) NOT NULL, visibility VARCHAR(8) NOT NULL, provenance_raw JSON NOT NULL, source_lot VARCHAR(32) DEFAULT NULL, latitude DOUBLE PRECISION DEFAULT NULL, longitude DOUBLE PRECISION DEFAULT NULL, phenomenon_date DATE DEFAULT NULL, publication_date DATE DEFAULT NULL, integrated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, primary_domain_id UUID DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_node_type ON knowledge_node (node_type)');
        $this->addSql('CREATE INDEX idx_node_visibility ON knowledge_node (visibility)');
        $this->addSql('CREATE UNIQUE INDEX uniq_node_business_id ON knowledge_node (business_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_node_slug ON knowledge_node (slug)');
        $this->addSql('CREATE INDEX IDX_EA4AA271DBC4B302 ON knowledge_node (primary_domain_id)');
        $this->addSql('CREATE TABLE knowledge_node_domain (knowledge_node_id UUID NOT NULL, domain_id UUID NOT NULL, PRIMARY KEY (knowledge_node_id, domain_id))');
        $this->addSql('CREATE INDEX IDX_EBD07346394AB158 ON knowledge_node_domain (knowledge_node_id)');
        $this->addSql('CREATE INDEX IDX_EBD07346115F0EE5 ON knowledge_node_domain (domain_id)');
        $this->addSql('CREATE TABLE knowledge_relation (id UUID NOT NULL, type VARCHAR(32) NOT NULL, direction VARCHAR(16) NOT NULL, description TEXT DEFAULT NULL, justification TEXT DEFAULT NULL, origin VARCHAR(16) NOT NULL, epistemic_status VARCHAR(8) NOT NULL, validation_status VARCHAR(16) NOT NULL, active BOOLEAN NOT NULL, suspension_decision VARCHAR(32) DEFAULT NULL, suspension_reason TEXT DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, source_id UUID NOT NULL, target_node_id UUID DEFAULT NULL, target_domain_id UUID DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_relation_source ON knowledge_relation (source_id)');
        $this->addSql('CREATE INDEX idx_relation_target_node ON knowledge_relation (target_node_id)');
        $this->addSql('CREATE INDEX idx_relation_target_domain ON knowledge_relation (target_domain_id)');
        $this->addSql('CREATE TABLE knowledge_relation_source (knowledge_relation_id UUID NOT NULL, source_id UUID NOT NULL, PRIMARY KEY (knowledge_relation_id, source_id))');
        $this->addSql('CREATE INDEX IDX_34E8E798CA3DE9B3 ON knowledge_relation_source (knowledge_relation_id)');
        $this->addSql('CREATE INDEX IDX_34E8E798953C1C61 ON knowledge_relation_source (source_id)');
        $this->addSql('CREATE TABLE methodology (id UUID NOT NULL, code VARCHAR(16) NOT NULL, name VARCHAR(255) NOT NULL, definition TEXT DEFAULT NULL, procedure JSON NOT NULL, limitations TEXT DEFAULT NULL, origin VARCHAR(16) NOT NULL, validation_status VARCHAR(16) NOT NULL, version VARCHAR(16) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_methodology_code ON methodology (code)');
        $this->addSql('CREATE TABLE node_alias (id UUID NOT NULL, alias VARCHAR(200) NOT NULL, kind VARCHAR(32) NOT NULL, decision VARCHAR(32) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, node_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_alias_value_kind ON node_alias (alias, kind)');
        $this->addSql('CREATE INDEX IDX_F8C7F968460D9FD7 ON node_alias (node_id)');
        $this->addSql('CREATE TABLE source (id UUID NOT NULL, title VARCHAR(500) NOT NULL, source_type VARCHAR(32) NOT NULL, authors VARCHAR(500) DEFAULT NULL, year INT DEFAULT NULL, url VARCHAR(1000) DEFAULT NULL, citation TEXT DEFAULT NULL, accessed_at DATE DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE article_revision ADD CONSTRAINT FK_388BE1A77294869C FOREIGN KEY (article_id) REFERENCES encyclopedia_article (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE encyclopedia_article ADD CONSTRAINT FK_AE5C8E1D460D9FD7 FOREIGN KEY (node_id) REFERENCES knowledge_node (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE knowledge_node ADD CONSTRAINT FK_EA4AA271DBC4B302 FOREIGN KEY (primary_domain_id) REFERENCES domain (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE knowledge_node_domain ADD CONSTRAINT FK_EBD07346394AB158 FOREIGN KEY (knowledge_node_id) REFERENCES knowledge_node (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE knowledge_node_domain ADD CONSTRAINT FK_EBD07346115F0EE5 FOREIGN KEY (domain_id) REFERENCES domain (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE knowledge_relation ADD CONSTRAINT FK_1FF19ED6953C1C61 FOREIGN KEY (source_id) REFERENCES knowledge_node (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE knowledge_relation ADD CONSTRAINT FK_1FF19ED68D6526BC FOREIGN KEY (target_node_id) REFERENCES knowledge_node (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE knowledge_relation ADD CONSTRAINT FK_1FF19ED625EB7CC9 FOREIGN KEY (target_domain_id) REFERENCES domain (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE knowledge_relation_source ADD CONSTRAINT FK_34E8E798CA3DE9B3 FOREIGN KEY (knowledge_relation_id) REFERENCES knowledge_relation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE knowledge_relation_source ADD CONSTRAINT FK_34E8E798953C1C61 FOREIGN KEY (source_id) REFERENCES source (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE node_alias ADD CONSTRAINT FK_F8C7F968460D9FD7 FOREIGN KEY (node_id) REFERENCES knowledge_node (id) ON DELETE RESTRICT NOT DEFERRABLE');

        // Une relation vise exactement une cible : un nœud OU un domaine (targetKind entry/domain).
        $this->addSql('ALTER TABLE knowledge_relation ADD CONSTRAINT chk_relation_single_target CHECK ((target_node_id IS NULL) <> (target_domain_id IS NULL))');
        $this->addSql('ALTER TABLE knowledge_relation ADD CONSTRAINT chk_relation_no_self_loop CHECK (target_node_id IS NULL OR target_node_id <> source_id)');
        // Une relation suspendue conserve son motif (ex. décision L7).
        $this->addSql('ALTER TABLE knowledge_relation ADD CONSTRAINT chk_relation_suspension_reason CHECK (active OR suspension_reason IS NOT NULL)');
        // Révisions d'articles et journal d'audit : append-only, garanti par la base.
        $this->addSql(<<<'SQL'
            CREATE FUNCTION riss_forbid_modification() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Table % en ajout seul : % interdit', TG_TABLE_NAME, TG_OP;
            END;
            $$ LANGUAGE plpgsql
            SQL);
        $this->addSql('CREATE TRIGGER trg_article_revision_append_only BEFORE UPDATE OR DELETE ON article_revision FOR EACH ROW EXECUTE FUNCTION riss_forbid_modification()');
        $this->addSql('CREATE TRIGGER trg_audit_log_append_only BEFORE UPDATE OR DELETE ON audit_log FOR EACH ROW EXECUTE FUNCTION riss_forbid_modification()');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TRIGGER IF EXISTS trg_article_revision_append_only ON article_revision');
        $this->addSql('DROP TRIGGER IF EXISTS trg_audit_log_append_only ON audit_log');
        $this->addSql('DROP FUNCTION IF EXISTS riss_forbid_modification()');
        $this->addSql('ALTER TABLE article_revision DROP CONSTRAINT FK_388BE1A77294869C');
        $this->addSql('ALTER TABLE encyclopedia_article DROP CONSTRAINT FK_AE5C8E1D460D9FD7');
        $this->addSql('ALTER TABLE knowledge_node DROP CONSTRAINT FK_EA4AA271DBC4B302');
        $this->addSql('ALTER TABLE knowledge_node_domain DROP CONSTRAINT FK_EBD07346394AB158');
        $this->addSql('ALTER TABLE knowledge_node_domain DROP CONSTRAINT FK_EBD07346115F0EE5');
        $this->addSql('ALTER TABLE knowledge_relation DROP CONSTRAINT FK_1FF19ED6953C1C61');
        $this->addSql('ALTER TABLE knowledge_relation DROP CONSTRAINT FK_1FF19ED68D6526BC');
        $this->addSql('ALTER TABLE knowledge_relation DROP CONSTRAINT FK_1FF19ED625EB7CC9');
        $this->addSql('ALTER TABLE knowledge_relation_source DROP CONSTRAINT FK_34E8E798CA3DE9B3');
        $this->addSql('ALTER TABLE knowledge_relation_source DROP CONSTRAINT FK_34E8E798953C1C61');
        $this->addSql('ALTER TABLE node_alias DROP CONSTRAINT FK_F8C7F968460D9FD7');
        $this->addSql('DROP TABLE article_revision');
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE domain');
        $this->addSql('DROP TABLE encyclopedia_article');
        $this->addSql('DROP TABLE import_batch');
        $this->addSql('DROP TABLE knowledge_node');
        $this->addSql('DROP TABLE knowledge_node_domain');
        $this->addSql('DROP TABLE knowledge_relation');
        $this->addSql('DROP TABLE knowledge_relation_source');
        $this->addSql('DROP TABLE methodology');
        $this->addSql('DROP TABLE node_alias');
        $this->addSql('DROP TABLE source');
    }
}
