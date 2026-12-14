<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\Domain;
use App\Entity\EncyclopediaArticle;
use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use App\Enum\AliasKind;
use App\Enum\DomainStatus;
use App\Enum\EpistemicStatus;
use App\Enum\NodeType;
use App\Enum\Origin;
use App\Enum\RelationDirection;
use App\Enum\RelationType;
use App\Enum\Restitution;
use App\Enum\ValidationStatus;
use App\Enum\Visibility;
use App\Repository\KnowledgeNodeRepository;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** Données FICTIVES uniquement. */
final class KnowledgeModelTest extends DatabaseTestCase
{
    private function domain(string $code = 'ZZ'): Domain
    {
        $d = new Domain($code, 'Domaine fictif '.$code, DomainStatus::VALIDATED, 1);
        $this->em->persist($d);

        return $d;
    }

    private function node(string $id, ?Domain $domain = null, Visibility $visibility = Visibility::PRIVATE): KnowledgeNode
    {
        // Fixtures fictives : une reconstruction (REC) ne peut pas être publique (L6), les nœuds publics sont NEW.
        $restitution = Visibility::PUBLIC === $visibility ? Restitution::NEW : Restitution::REC;
        $n = new KnowledgeNode($id, NodeType::KNOWLEDGE, 'Nœud fictif '.$id, strtolower($id), Origin::IA, $restitution, EpistemicStatus::INV);
        $n->setPrimaryDomain($domain);
        $n->setVisibility($visibility);
        $this->em->persist($n);

        return $n;
    }

    private function link(KnowledgeNode $a, KnowledgeNode $b): KnowledgeRelation
    {
        $r = KnowledgeRelation::toNode($a, $b, RelationType::RELATED_TO, RelationDirection::UNSPECIFIED, Origin::IA, EpistemicStatus::HYP);
        $this->em->persist($r);

        return $r;
    }

    public function testPersistAndReloadNodeWithFourAxes(): void
    {
        $g = $this->domain();
        $n = $this->node('FIX-G001', $g);
        $n->setProvenanceRaw(['raw' => 'REC,IA', 'lot' => 'FICTIF']);
        $this->em->flush();
        $this->em->clear();

        $repo = self::getContainer()->get(KnowledgeNodeRepository::class);
        \assert($repo instanceof KnowledgeNodeRepository);
        $reloaded = $repo->findOneBy(['businessId' => 'FIX-G001']);
        self::assertNotNull($reloaded);
        self::assertSame(Origin::IA, $reloaded->getOrigin());
        self::assertSame(Restitution::REC, $reloaded->getRestitution());
        self::assertSame(ValidationStatus::DRAFT, $reloaded->getValidationStatus());
        self::assertSame(EpistemicStatus::INV, $reloaded->getEpistemicStatus());
        self::assertSame(Visibility::PRIVATE, $reloaded->getVisibility());
        self::assertSame('ZZ', $reloaded->getPrimaryDomain()?->getCode());
        self::assertCount(1, $reloaded->getDomains());
    }

    public function testReconstructionCannotBePublic(): void
    {
        $n = $this->node('FIX-R001');
        self::assertSame(Restitution::REC, $n->getRestitution());

        $this->expectException(\DomainException::class);
        $n->setVisibility(Visibility::PUBLIC);
    }

    public function testBusinessIdIsUnique(): void
    {
        $this->node('FIX-A001');
        $this->em->flush();
        $this->node('FIX-A001')->rename('Autre', 'autre-slug');
        $this->expectException(UniqueConstraintViolationException::class);
        $this->em->flush();
    }

    public function testRenameKeepsOldSlugAsAlias(): void
    {
        $n = $this->node('FIX-M022');
        $this->em->flush();
        $n->rename('Nouveau titre fictif', 'nouveau-titre-fictif');
        $this->em->flush();
        $this->em->clear();

        $repo = self::getContainer()->get(KnowledgeNodeRepository::class);
        \assert($repo instanceof KnowledgeNodeRepository);
        $found = $repo->findOneByBusinessIdOrAlias('fix-m022');
        self::assertNotNull($found);
        self::assertSame('FIX-M022', $found->getBusinessId());
        $alias = $found->getAliases()->first();
        self::assertNotFalse($alias);
        self::assertSame(AliasKind::FORMER_SLUG, $alias->getKind());
        self::assertSame('fix-m022', $alias->getAlias());
    }

    public function testRelationToDomainAndToNode(): void
    {
        $g = $this->domain();
        $a = $this->node('FIX-A001');
        $b = $this->node('FIX-A002');
        $this->link($a, $b);
        $this->em->persist(KnowledgeRelation::toDomain($a, $g, RelationType::RELATED_TO, Origin::IA, EpistemicStatus::HYP));
        $this->em->flush();

        $count = $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM knowledge_relation WHERE source_id = ?', [$a->getId()->toRfc4122()]);
        self::assertSame(2, (int) $count);
    }

    public function testDatabaseRejectsRelationWithTwoTargets(): void
    {
        $g = $this->domain();
        $a = $this->node('FIX-A001');
        $b = $this->node('FIX-A002');
        $r = $this->link($a, $b);
        $this->em->flush();

        $this->expectException(DriverException::class);
        $this->em->getConnection()->executeStatement(
            'UPDATE knowledge_relation SET target_domain_id = ? WHERE id = ?',
            [$g->getId()->toRfc4122(), $r->getId()->toRfc4122()],
        );
    }

    public function testDatabaseRejectsSelfLoop(): void
    {
        $a = $this->node('FIX-A001');
        $b = $this->node('FIX-A002');
        $r = $this->link($a, $b);
        $this->em->flush();

        $this->expectException(DriverException::class);
        $this->em->getConnection()->executeStatement(
            'UPDATE knowledge_relation SET target_node_id = source_id WHERE id = ?',
            [$r->getId()->toRfc4122()],
        );
    }

    public function testValidatorRejectsSelfLoopAndUnjustifiedCausalFact(): void
    {
        $a = $this->node('FIX-A001');
        $b = $this->node('FIX-A002');
        $validator = self::getContainer()->get(ValidatorInterface::class);
        \assert($validator instanceof ValidatorInterface);

        $loop = KnowledgeRelation::toNode($a, $a, RelationType::RELATED_TO, RelationDirection::UNSPECIFIED, Origin::IA, EpistemicStatus::HYP);
        self::assertCount(1, $validator->validate($loop));

        $causal = KnowledgeRelation::toNode($a, $b, RelationType::CAUSES, RelationDirection::DIRECTED, Origin::IA, EpistemicStatus::FE);
        self::assertCount(1, $validator->validate($causal));
        $causal->setJustification('Justification fictive avec sources.');
        self::assertCount(0, $validator->validate($causal));
    }

    public function testCannotDeleteNodeThatStillHasRelations(): void
    {
        $a = $this->node('FIX-A001');
        $b = $this->node('FIX-A002');
        $this->link($a, $b);
        $this->em->flush();

        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->em->getConnection()->executeStatement('DELETE FROM knowledge_node WHERE id = ?', [$b->getId()->toRfc4122()]);
    }

    public function testSuspendedRelationKeepsTraceAndLeavesNeighbourhood(): void
    {
        $a = $this->node('FIX-B008');
        $b = $this->node('FIX-W001');
        $r = $this->link($a, $b);
        $this->em->flush();

        $repo = self::getContainer()->get(KnowledgeNodeRepository::class);
        \assert($repo instanceof KnowledgeNodeRepository);
        self::assertCount(2, $repo->neighbourhoodDepths($a->getId(), 1, false));

        $r->suspend('L7', 'Lien fictif suspendu en attente de justification.');
        $this->em->flush();
        self::assertSame([$a->getId()->toRfc4122() => 0], $repo->neighbourhoodDepths($a->getId(), 1, false));
        self::assertSame(1, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM knowledge_relation WHERE active = false'));
    }

    public function testNeighbourhoodDepthIsBoundedAndHandlesCycles(): void
    {
        $n = [];
        foreach (range(1, 6) as $i) {
            $n[$i] = $this->node(sprintf('FIX-C%03d', $i), null, Visibility::PUBLIC);
        }
        foreach (range(1, 5) as $i) {
            $this->link($n[$i], $n[$i + 1]);
        }
        $this->link($n[6], $n[1]); // cycle
        $this->em->flush();

        $repo = self::getContainer()->get(KnowledgeNodeRepository::class);
        \assert($repo instanceof KnowledgeNodeRepository);
        $depth1 = $repo->neighbourhoodDepths($n[1]->getId(), 1, true);
        self::assertCount(3, $depth1); // lui-même, C002, C006 (cycle)
        $depth2 = $repo->neighbourhoodDepths($n[1]->getId(), 2, true);
        self::assertCount(5, $depth2);
        self::assertSame(2, $depth2[$n[3]->getId()->toRfc4122()]);
        $capped = $repo->neighbourhoodDepths($n[1]->getId(), 99, true);
        self::assertCount(6, $capped); // profondeur plafonnée à MAX_DEPTH, cycle sans boucle infinie
    }

    public function testNeighbourhoodHidesPrivateNodesForPublicQueries(): void
    {
        $pub = $this->node('FIX-P001', null, Visibility::PUBLIC);
        $priv = $this->node('FIX-P002');
        $this->link($pub, $priv);
        $this->em->flush();

        $repo = self::getContainer()->get(KnowledgeNodeRepository::class);
        \assert($repo instanceof KnowledgeNodeRepository);
        self::assertCount(1, $repo->neighbourhoodDepths($pub->getId(), 2, true));
        self::assertCount(2, $repo->neighbourhoodDepths($pub->getId(), 2, false));
    }

    public function testArticleRevisionsAreAppendOnly(): void
    {
        $node = $this->node('FIX-G007');
        $article = new EncyclopediaArticle('ART-FIX-G007', $node, 'Article fictif', 'article-fictif');
        $article->revise(['sections' => [['type' => 'summary', 'text' => 'Version 1 fictive']]], 'auteur fictif');
        $article->revise(['sections' => [['type' => 'summary', 'text' => 'Version 2 fictive']]], 'auteur fictif', 'correction');
        $this->em->persist($article);
        $this->em->flush();

        self::assertSame(2, $article->getCurrentRevisionNumber());
        self::assertSame('Version 2 fictive', $article->getCurrentRevision()?->getContent()['sections'][0]['text'] ?? null);
        $first = $article->getRevisions()->first();
        self::assertNotFalse($first);
        self::assertSame('Version 1 fictive', $first->getContent()['sections'][0]['text']);

        $this->expectException(DriverException::class);
        $this->em->getConnection()->executeStatement("UPDATE article_revision SET title = 'écrasé' WHERE number = 1");
    }

    public function testReferenceDomainsAreSeeded(): void
    {
        $conn = $this->em->getConnection();
        self::assertSame(40, (int) $conn->fetchOne("SELECT COUNT(*) FROM domain WHERE status = 'VALIDATED'"));
        self::assertSame(12, (int) $conn->fetchOne("SELECT COUNT(*) FROM domain WHERE status = 'PROPOSED'"));
        self::assertSame('Logement et conditions d’existence', $conn->fetchOne("SELECT label FROM domain WHERE code = 'B'"));
        self::assertSame('Sécurité et coexistence sociale', $conn->fetchOne("SELECT label FROM domain WHERE code = 'C'"));
        self::assertSame('DRAFT', $conn->fetchOne("SELECT validation_status FROM methodology WHERE code = 'PUAL'"));
    }

    public function testAuditLogIsAppendOnly(): void
    {
        $this->em->persist(new \App\Entity\AuditLog('create', 'KnowledgeNode', 'FIX-1', 'test'));
        $this->em->flush();

        $this->expectException(DriverException::class);
        $this->em->getConnection()->executeStatement('DELETE FROM audit_log');
    }
}
