<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\KnowledgeNode;
use App\Entity\KnowledgeRelation;
use App\Enum\EpistemicStatus;
use App\Enum\NodeType;
use App\Enum\Origin;
use App\Enum\RelationDirection;
use App\Enum\RelationType;
use App\Enum\Restitution;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/** API publique sur le jeu de démonstration FICTIF. */
final class KnowledgeApiTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $kernel = self::$kernel;
        \assert(null !== $kernel);
        $tester = new CommandTester((new Application($kernel))->find('riss:demo:load'));
        self::assertSame(0, $tester->execute([]));
    }

    protected function tearDown(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        \assert($em instanceof EntityManagerInterface);
        $c = $em->getConnection();
        $c->executeStatement("DELETE FROM knowledge_relation WHERE source_id IN (SELECT id FROM knowledge_node WHERE business_id LIKE 'PRIV-%') OR target_node_id IN (SELECT id FROM knowledge_node WHERE business_id LIKE 'PRIV-%')");
        $c->executeStatement("DELETE FROM knowledge_node_domain WHERE knowledge_node_id IN (SELECT id FROM knowledge_node WHERE business_id LIKE 'PRIV-%')");
        $c->executeStatement("DELETE FROM knowledge_node WHERE business_id LIKE 'PRIV-%'");
        parent::tearDown();
    }

    /** @return array<string, mixed> */
    private function getJson(string $url, int $expected = 200): array
    {
        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame($expected);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($data));

        return $data;
    }

    private function addPrivateNeighbour(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        \assert($em instanceof EntityManagerInterface);
        $priv = new KnowledgeNode('PRIV-001', NodeType::KNOWLEDGE, 'Brouillon privé fictif', 'priv-001', Origin::ORI, Restitution::REC, EpistemicStatus::PL);
        $em->persist($priv);
        $demo = $em->getRepository(KnowledgeNode::class)->findOneBy(['businessId' => 'DEMO-G001']);
        \assert(null !== $demo);
        $em->persist(KnowledgeRelation::toNode($demo, $priv, RelationType::RELATED_TO, RelationDirection::UNSPECIFIED, Origin::ORI, EpistemicStatus::HYP));
        $em->flush();
    }

    public function testDomainsListIncludesValidatedAndProposed(): void
    {
        $data = $this->getJson('/api/v1/domains');
        self::assertCount(52, $data['items']);
        self::assertSame(['code' => 'A', 'label' => 'Santé et addictions', 'status' => 'VALIDATED'], $data['items'][0]);
    }

    public function testNodeDetailExposesStatusesButNoInternalProvenance(): void
    {
        $data = $this->getJson('/api/v1/nodes/DEMO-G001');
        self::assertSame('Pollution maritime', $data['title']);
        self::assertSame('G', $data['primaryDomain']);
        self::assertSame('INV', $data['epistemicStatus']);
        self::assertSame('ART-DEMO-G001', $data['article']['id']);
        self::assertArrayNotHasKey('provenanceRaw', $data);
        self::assertArrayNotHasKey('sourceLot', $data);
        self::assertSame('/n/DEMO-G001', $data['links']['permalink']);
        self::assertSame('/a/ART-DEMO-G001', $data['article']['links']['permalink']);
    }

    public function testRelationsOfNodeShowDirectionTypeAndStatus(): void
    {
        $data = $this->getJson('/api/v1/nodes/DEMO-G001/relations');
        $targets = array_column($data['items'], 'target');
        foreach (['DEMO-G002', 'DEMO-G003', 'DEMO-G005', 'DEMO-A001', 'DEMO-K001'] as $expected) {
            self::assertContains($expected, $targets);
        }
        $relation = $data['items'][0];
        foreach (['type', 'direction', 'epistemicStatus', 'justification', 'sources', 'causalClaim'] as $key) {
            self::assertArrayHasKey($key, $relation);
        }
        $one = $this->getJson('/api/v1/relations/'.$relation['id']);
        self::assertSame($relation['id'], $one['id']);
    }

    public function testNeighbourhoodGraphIsBoundedAndExplainsSizeMetric(): void
    {
        $d1 = $this->getJson('/api/v1/graph/neighborhood?node=DEMO-G001&depth=1');
        self::assertSame('DEMO-G001', $d1['focus']);
        self::assertSame('degree', $d1['metric']['size']);
        $ids1 = array_column($d1['nodes'], 'id');
        self::assertContains('DEMO-G004', $ids1);
        self::assertNotContains('DEMO-L001', $ids1); // à 2 sauts
        $d2 = $this->getJson('/api/v1/graph/neighborhood?node=DEMO-G001&depth=2');
        self::assertContains('DEMO-L001', array_column($d2['nodes'], 'id'));
        foreach ($d2['links'] as $l) {
            self::assertContains($l['source'], array_column($d2['nodes'], 'id'));
            self::assertContains($l['target'], array_column($d2['nodes'], 'id'));
        }
    }

    public function testPrivateNodesNeverLeak(): void
    {
        $this->addPrivateNeighbour();
        $this->getJson('/api/v1/nodes/PRIV-001', 404);
        $graph = $this->getJson('/api/v1/graph/neighborhood?node=DEMO-G001&depth=2');
        self::assertNotContains('PRIV-001', array_column($graph['nodes'], 'id'));
        $global = $this->getJson('/api/v1/graph');
        self::assertNotContains('PRIV-001', array_column($global['nodes'], 'id'));
        $rel = $this->getJson('/api/v1/nodes/DEMO-G001/relations');
        self::assertNotContains('PRIV-001', array_column($rel['items'], 'target'));
        $search = $this->getJson('/api/v1/search?q=Brouillon');
        self::assertSame(0, $search['total']);
    }

    public function testGlobalGraphAndDomainFilter(): void
    {
        $all = $this->getJson('/api/v1/graph');
        self::assertGreaterThanOrEqual(22, \count($all['nodes']));
        $g = $this->getJson('/api/v1/graph?domain=G');
        foreach ($g['nodes'] as $n) {
            self::assertSame('G', $n['primaryDomain']);
        }
        $stats = $this->getJson('/api/v1/graph/statistics');
        self::assertSame(40, $stats['domains']);
    }

    public function testSearchByTitleAndId(): void
    {
        $byWord = $this->getJson('/api/v1/search?q=pollution');
        self::assertContains('DEMO-G001', array_column($byWord['items'], 'id'));
        $byId = $this->getJson('/api/v1/search?q=DEMO-G004');
        self::assertSame('DEMO-G004', $byId['items'][0]['id']);
        $this->getJson('/api/v1/search?q=a', 400);
    }

    public function testNodeListPaginationAndValidation(): void
    {
        $page = $this->getJson('/api/v1/nodes?limit=5&page=2');
        self::assertSame(2, $page['page']);
        self::assertCount(5, $page['items']);
        self::assertGreaterThanOrEqual(22, $page['total']);
        $err = $this->getJson('/api/v1/nodes?type=inconnu', 400);
        self::assertSame(400, $err['status']);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
    }

    public function testArticleAndAppendOnlyRevisions(): void
    {
        $a = $this->getJson('/api/v1/articles/ART-DEMO-G001');
        self::assertSame('DEMO-G001', $a['node']);
        self::assertSame('notice', $a['content']['sections'][0]['type']);
        $revs = $this->getJson('/api/v1/articles/ART-DEMO-G001/revisions');
        self::assertSame(1, $revs['items'][0]['number']);
        self::assertArrayNotHasKey('content', $revs['items'][0]);
        $r1 = $this->getJson('/api/v1/articles/ART-DEMO-G001/revisions/1');
        self::assertArrayHasKey('content', $r1);
        $this->getJson('/api/v1/articles/ART-DEMO-G001/revisions/99', 404);
    }

    public function testArticleListIsPublicAndWithoutContent(): void
    {
        $data = $this->getJson('/api/v1/articles?limit=100');
        $ids = array_column($data['items'], 'id');
        self::assertContains('ART-DEMO-G001', $ids);
        foreach ($data['items'] as $item) {
            self::assertArrayNotHasKey('content', $item);
        }
        self::assertGreaterThanOrEqual(1, $data['total']);
    }

    public function testDemoLoadIsIdempotent(): void
    {
        $before = $this->getJson('/api/v1/graph/statistics');
        $kernel = self::$kernel;
        \assert(null !== $kernel);
        (new CommandTester((new Application($kernel))->find('riss:demo:load')))->execute([]);
        self::assertSame($before, $this->getJson('/api/v1/graph/statistics'));
    }

    public function testMethodologiesAreDraft(): void
    {
        $data = $this->getJson('/api/v1/methodologies');
        self::assertContains('PUAL', array_column($data['items'], 'code'));
        foreach ($data['items'] as $m) {
            self::assertSame('DRAFT', $m['validationStatus']);
        }
    }
}
