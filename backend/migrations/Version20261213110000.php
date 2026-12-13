<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Données de référence : domaines A–AN (validés, libellés V1.3 avec L1 et L2) et AO–AZ (proposés),
 * registre initial des méthodologies (codes et noms seulement, sans contenu de corpus).
 */
final class Version20261213110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'F2 : domaines de référence et registre initial des méthodologies';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            INSERT INTO domain (id, code, label, status, sort_order)
            SELECT gen_random_uuid(), v.code, v.label, v.status, v.sort_order
            FROM (VALUES
                ('A', 'Santé et addictions', 'VALIDATED', 1),
                ('B', 'Logement et conditions d’existence', 'VALIDATED', 2),
                ('C', 'Sécurité et coexistence sociale', 'VALIDATED', 3),
                ('D', 'Famille et sexualité', 'VALIDATED', 4),
                ('E', 'Croyances et pratiques spirituelles', 'VALIDATED', 5),
                ('F', 'Immigration et déséquilibres internationaux', 'VALIDATED', 6),
                ('G', 'Environnement, propreté et industrie', 'VALIDATED', 7),
                ('H', 'Éducation, économie et travail', 'VALIDATED', 8),
                ('I', 'Transactions financières', 'VALIDATED', 9),
                ('J', 'Corruption', 'VALIDATED', 10),
                ('K', 'Critique des lois', 'VALIDATED', 11),
                ('L', 'Biologie, procréation, sexe et genre', 'VALIDATED', 12),
                ('M', 'Transports terrestres et maritimes', 'VALIDATED', 13),
                ('N', 'Aviation et aéronautique', 'VALIDATED', 14),
                ('O', 'Activités spatiales et pollution spatiale', 'VALIDATED', 15),
                ('P', 'Incendies et dégradation environnementale', 'VALIDATED', 16),
                ('Q', 'Guerres, génocides et conflits', 'VALIDATED', 17),
                ('R', 'Rayonnements, ondes et pollutions invisibles', 'VALIDATED', 18),
                ('S', 'Nucléaire et pollution radioactive', 'VALIDATED', 19),
                ('T', 'Microbiologie, épidémies et zoonoses', 'VALIDATED', 20),
                ('U', 'Phénomènes naturels et habitabilité', 'VALIDATED', 21),
                ('V', 'Exploitation et trafics animaliers', 'VALIDATED', 22),
                ('W', 'Traite humaine et trafic d''organes', 'VALIDATED', 23),
                ('X', 'Disparitions, enlèvements et homicides', 'VALIDATED', 24),
                ('Y', 'Consommation et gaspillage', 'VALIDATED', 25),
                ('Z', 'Crédit, intérêts et surendettement', 'VALIDATED', 26),
                ('AA', 'Vieillissement, handicap et fin de vie', 'VALIDATED', 27),
                ('AB', 'Santé mentale', 'VALIDATED', 28),
                ('AC', 'Justice pénale et pénitentiaire', 'VALIDATED', 29),
                ('AD', 'Discriminations', 'VALIDATED', 30),
                ('AE', 'Gouvernance et exercice du pouvoir', 'VALIDATED', 31),
                ('AF', 'Intelligence artificielle et informatique', 'VALIDATED', 32),
                ('AG', 'Sciences, intégrité historique et savoir', 'VALIDATED', 33),
                ('AH', 'Activités politiques et réseaux d''influence', 'VALIDATED', 34),
                ('AI', 'Armées, mercenariat et opérations secrètes', 'VALIDATED', 35),
                ('AJ', 'Violences d''État et abus institutionnels', 'VALIDATED', 36),
                ('AK', 'Production et concentration des richesses', 'VALIDATED', 37),
                ('AL', 'Détournement et captation des richesses', 'VALIDATED', 38),
                ('AM', 'Misère, pauvreté et famines', 'VALIDATED', 39),
                ('AN', 'Volonté politique et éradication de la misère', 'VALIDATED', 40),
                ('AO', 'Agriculture et alimentation', 'PROPOSED', 41),
                ('AP', 'Eau et océans', 'PROPOSED', 42),
                ('AQ', 'Énergie', 'PROPOSED', 43),
                ('AR', 'Industrie pharmaceutique et système médical', 'PROPOSED', 44),
                ('AS', 'Enfance et parentalité', 'PROPOSED', 45),
                ('AT', 'Médias et information', 'PROPOSED', 46),
                ('AU', 'Travail et exploitation', 'PROPOSED', 47),
                ('AV', 'Urbanisme et infrastructures', 'PROPOSED', 48),
                ('AW', 'Culture, arts, loisirs et sports', 'PROPOSED', 49),
                ('AX', 'Démographie', 'PROPOSED', 50),
                ('AY', 'Colonialisme et héritages', 'PROPOSED', 51),
                ('AZ', 'Philosophie et éthique', 'PROPOSED', 52)
            ) AS v(code, label, status, sort_order)
            ON CONFLICT (code) DO NOTHING
            SQL);
        $this->addSql(<<<'SQL'
            INSERT INTO methodology (id, code, name, definition, procedure, limitations, origin, validation_status, version)
            VALUES
                (gen_random_uuid(), 'PUAL', 'Protocole universel d''audit des lois', NULL, '[]', 'Instrument de travail non validé scientifiquement (prompt §12).', 'ORI', 'DRAFT', '0.1'),
                (gen_random_uuid(), 'RIRC', 'Recherche itérative récursive convergente', NULL, '[]', 'Instrument de travail non validé scientifiquement (prompt §12).', 'ORI', 'DRAFT', '0.1'),
                (gen_random_uuid(), 'SRP', 'Synthèse des recherches parallèles', NULL, '[]', 'Instrument de travail non validé scientifiquement (prompt §12).', 'ORI', 'DRAFT', '0.1'),
                (gen_random_uuid(), 'PSR', 'Principe de subsidiarité reproductive', NULL, '[]', 'Instrument de travail non validé scientifiquement (prompt §12).', 'ORI', 'DRAFT', '0.1'),
                (gen_random_uuid(), 'ACV', 'Analyse du cycle de vie', NULL, '[]', 'Instrument de travail non validé scientifiquement (prompt §12).', 'IA', 'DRAFT', '0.1'),
                (gen_random_uuid(), 'OIP', 'Obsolescence institutionnelle positive', NULL, '[]', 'Instrument de travail non validé scientifiquement (prompt §12).', 'ORI', 'DRAFT', '0.1'),
                (gen_random_uuid(), 'FUIE', 'Fiche universelle d''investigation événementielle', NULL, '[]', 'Instrument de travail non validé scientifiquement (prompt §12).', 'ORI', 'DRAFT', '0.1'),
                (gen_random_uuid(), 'TCS', 'Test de couverture sociétale', NULL, '[]', 'Instrument de travail non validé scientifiquement (prompt §12).', 'ORI', 'DRAFT', '0.1')
            ON CONFLICT (code) DO NOTHING
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM methodology WHERE code IN ('PUAL', 'RIRC', 'SRP', 'PSR', 'ACV', 'OIP', 'FUIE', 'TCS')");
        $this->addSql('DELETE FROM domain WHERE id NOT IN (SELECT primary_domain_id FROM knowledge_node WHERE primary_domain_id IS NOT NULL)');
    }
}
