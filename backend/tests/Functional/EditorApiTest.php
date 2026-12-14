<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Espace de rédaction : authentification, rôles, CSRF, révisions.
 * Chaque test s'exécute dans une transaction annulée (révisions en ajout seul : aucune suppression possible).
 * Comptes et mots de passe fictifs, propres aux tests.
 */
final class EditorApiTest extends WebTestCase
{
    private const PASSWORD = 'mot-de-passe-de-test-fictif';

    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        // Compteurs de tentatives de connexion remis à zéro : chaque test part d'un état propre.
        $limiterCache = self::getContainer()->get('cache.rate_limiter');
        \assert($limiterCache instanceof CacheItemPoolInterface);
        $limiterCache->clear();
        $kernel = self::$kernel;
        \assert(null !== $kernel);
        $tester = new CommandTester((new Application($kernel))->find('riss:demo:load'));
        self::assertSame(0, $tester->execute([]));

        $em = self::getContainer()->get(EntityManagerInterface::class);
        \assert($em instanceof EntityManagerInterface);
        $this->em = $em;
        $this->em->getConnection()->beginTransaction();

        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        \assert($hasher instanceof UserPasswordHasherInterface);
        foreach ([['editeur@example.invalid', ['ROLE_EDITOR']], ['relecteur@example.invalid', ['ROLE_REVIEWER']]] as [$email, $roles]) {
            $user = new User($email, 'Compte de test', $roles);
            $user->setPassword($hasher->hashPassword($user, self::PASSWORD));
            $this->em->persist($user);
        }
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $connection = $this->em->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        parent::tearDown();
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string>     $headers
     *
     * @return array<string, mixed>
     */
    private function json(string $method, string $url, ?array $body = null, int $expected = 200, array $headers = []): array
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        foreach ($headers as $k => $v) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        $this->client->request($method, $url, [], [], $server, null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame($expected);
        $content = (string) $this->client->getResponse()->getContent();
        if ('' === $content) {
            return [];
        }
        $data = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($data));

        /** @var array<string, mixed> $data */
        return $data;
    }

    private function login(string $email = 'editeur@example.invalid'): string
    {
        $session = $this->json('POST', '/api/v1/auth/login', ['email' => $email, 'password' => self::PASSWORD]);
        self::assertTrue($session['authenticated']);
        self::assertIsString($session['csrfToken']);

        return $session['csrfToken'];
    }

    /** @return array<string, mixed> */
    private function articleInput(): array
    {
        return [
            'node' => 'DEMO-G002',
            'title' => 'Article de test',
            'subtitle' => null,
            'comment' => 'Création par le test',
            'content' => ['sections' => [
                ['type' => 'notice', 'text' => 'Contenu fictif de test.'],
                ['type' => 'hypotheses', 'title' => 'Hypothèses', 'items' => ['Une', '  ', 'Deux']],
            ]],
        ];
    }

    public function testAnonymousSessionAndProtectedEditor(): void
    {
        $session = $this->json('GET', '/api/v1/auth/session');
        self::assertFalse($session['authenticated']);
        self::assertNull($session['csrfToken']);
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));

        $problem = $this->json('GET', '/api/v1/editor/articles/ART-DEMO-G001', null, 401);
        self::assertSame('Authentification requise.', $problem['detail']);
    }

    public function testWrongPasswordGivesGenericMessage(): void
    {
        $problem = $this->json('POST', '/api/v1/auth/login', ['email' => 'editeur@example.invalid', 'password' => 'faux'], 401);
        self::assertSame('Identifiants invalides.', $problem['detail']);
        $unknown = $this->json('POST', '/api/v1/auth/login', ['email' => 'inconnu@example.invalid', 'password' => 'faux'], 401);
        self::assertSame($problem['detail'], $unknown['detail']);
    }

    public function testLoginIsThrottledAfterRepeatedFailures(): void
    {
        $email = 'relecteur@example.invalid';
        for ($i = 0; $i < 5; ++$i) {
            $this->json('POST', '/api/v1/auth/login', ['email' => $email, 'password' => 'faux-'.$i], 401);
        }
        // Même avec le bon mot de passe, la connexion reste bloquée pendant l'intervalle.
        $problem = $this->json('POST', '/api/v1/auth/login', ['email' => $email, 'password' => self::PASSWORD], 429);
        self::assertSame('Trop de tentatives de connexion. Réessayez plus tard.', $problem['detail']);
    }

    public function testLoginExposesRolesAndSessionCookieIsHttpOnly(): void
    {
        $this->login();
        // En test, la session est simulée (cookie MOCKSESSID) mais garde les attributs configurés.
        $cookie = $this->client->getCookieJar()->get('MOCKSESSID');
        self::assertNotNull($cookie);
        self::assertTrue($cookie->isHttpOnly());
        $options = self::getContainer()->getParameter('session.storage.options');
        self::assertIsArray($options);
        self::assertSame('RISSSESSID', $options['name']);
        self::assertTrue($options['cookie_httponly']);
        self::assertSame('lax', $options['cookie_samesite']);
        $session = $this->json('GET', '/api/v1/auth/session');
        self::assertIsArray($session['user']);
        self::assertContains('ROLE_EDITOR', $session['user']['roles']);
    }

    public function testWritesRequireCsrfToken(): void
    {
        $this->login();
        $problem = $this->json('POST', '/api/v1/editor/articles', $this->articleInput(), 403);
        self::assertSame('Jeton CSRF absent ou invalide.', $problem['detail']);
        $this->json('POST', '/api/v1/editor/articles', $this->articleInput(), 403, ['X-CSRF-Token' => 'faux']);
    }

    public function testReviewerCannotUseEditor(): void
    {
        $csrf = $this->login('relecteur@example.invalid');
        $this->json('GET', '/api/v1/editor/articles/ART-DEMO-G001', null, 403);
        $this->json('POST', '/api/v1/editor/articles', $this->articleInput(), 403, ['X-CSRF-Token' => $csrf]);
        $this->json('POST', '/api/v1/editor/relations', ['source' => 'DEMO-H001', 'target' => 'DEMO-B002', 'type' => 'RELATED_TO'], 403, ['X-CSRF-Token' => $csrf]);
        $this->json('POST', '/api/v1/editor/inbox', ['verbatim' => 'x'], 403, ['X-CSRF-Token' => $csrf]);
        $this->json('GET', '/api/v1/editor/inbox', null, 403);
        $this->json('GET', '/api/v1/editor/export', null, 403);
    }

    public function testPublicExportIsEditorOnlyAndContainsNoPrivateData(): void
    {
        $this->json('GET', '/api/v1/editor/export', null, 401);

        $this->login();
        $export = $this->json('GET', '/api/v1/editor/export');
        self::assertSame('riss.corpus.export', $export['schema']);
        self::assertSame('public', $export['scope']);
        self::assertArrayNotHasKey('confidentiality', $export);
        self::assertStringContainsString('attachment', (string) $this->client->getResponse()->headers->get('Content-Disposition'));
        self::assertIsArray($export['nodes']);
        self::assertNotEmpty($export['nodes']);
        $ids = [];
        foreach ($export['nodes'] as $node) {
            \assert(\is_array($node));
            self::assertSame('PUBLIC', $node['visibility']);
            self::assertArrayNotHasKey('provenanceRaw', $node);
            self::assertArrayNotHasKey('lotId', $node);
            $ids[] = $node['id'];
        }
        self::assertIsArray($export['relations']);
        foreach ($export['relations'] as $relation) {
            \assert(\is_array($relation));
            self::assertContains($relation['source'], $ids);
            if ('entry' === $relation['targetKind']) {
                self::assertContains($relation['target'], $ids);
            }
        }
    }

    public function testEditorCreatesDraftRelationWithGuards(): void
    {
        $relation = ['source' => 'DEMO-H001', 'target' => 'DEMO-B002', 'type' => 'RELATED_TO', 'description' => 'Piste fictive de test.'];
        // Écriture anonyme : refusée dès le contrôle CSRF.
        $this->json('POST', '/api/v1/editor/relations', $relation, 403);

        $csrf = $this->login();
        $this->json('POST', '/api/v1/editor/relations', $relation, 403);
        $created = $this->json('POST', '/api/v1/editor/relations', $relation, 201, ['X-CSRF-Token' => $csrf]);
        self::assertSame('DEMO-H001', $created['source']);
        self::assertSame('DEMO-B002', $created['target']);
        self::assertSame('HYP', $created['epistemicStatus']);
        self::assertSame('DRAFT', $created['validationStatus']);
        self::assertSame('COLLABORATIVE', $created['origin']);

        // Doublon, boucle, FE, causalité sans justification, cible inconnue.
        $this->json('POST', '/api/v1/editor/relations', $relation, 409, ['X-CSRF-Token' => $csrf]);
        $this->json('POST', '/api/v1/editor/relations', ['target' => 'DEMO-H001'] + $relation, 422, ['X-CSRF-Token' => $csrf]);
        $this->json('POST', '/api/v1/editor/relations', ['epistemicStatus' => 'FE'] + $relation, 422, ['X-CSRF-Token' => $csrf]);
        $problem = $this->json('POST', '/api/v1/editor/relations', ['type' => 'CAUSES'] + $relation, 422, ['X-CSRF-Token' => $csrf]);
        self::assertStringContainsString('justification', (string) $problem['detail']);
        $this->json('POST', '/api/v1/editor/relations', ['target' => 'DEMO-ZZZZ'] + $relation, 422, ['X-CSRF-Token' => $csrf]);

        $toDomain = $this->json('POST', '/api/v1/editor/relations', ['targetKind' => 'domain', 'target' => 'AM', 'type' => 'BELONGS_TO', 'source' => 'DEMO-H001'], 201, ['X-CSRF-Token' => $csrf]);
        self::assertSame('domain', $toDomain['targetKind']);
        $causal = $this->json('POST', '/api/v1/editor/relations', ['type' => 'IMPACTS', 'justification' => 'Justification fictive.', 'epistemicStatus' => 'INV'] + $relation, 201, ['X-CSRF-Token' => $csrf]);
        self::assertTrue($causal['causalClaim']);
    }

    public function testEditorAddsPrivateInboxItemWithTracedTarget(): void
    {
        $this->json('POST', '/api/v1/editor/inbox', ['verbatim' => 'x'], 403);
        $csrf = $this->login();
        $h = ['X-CSRF-Token' => $csrf];
        // Verbatim conservé à l'identique, espaces compris (INB-DEC-02).
        $verbatim = "  Idée fictive de test :\nà vérifier.  ";
        $item = $this->json('POST', '/api/v1/editor/inbox', ['verbatim' => $verbatim], 201, $h);
        self::assertMatchesRegularExpression('/^INB-P-[0-9A-F]{10}$/', $item['id']);
        self::assertSame($verbatim, $item['verbatim']);
        self::assertSame(['INBOX', null, 'IDEA', 'ORI', 'PRIVATE', 'RECEIVED'], [$item['target'], $item['targetRef'], $item['kind'], $item['origin'], $item['visibility'], $item['triageStatus']]);

        $toDomain = $this->json('POST', '/api/v1/editor/inbox', ['verbatim' => 'Situation fictive.', 'kind' => 'GENERIC_SITUATION', 'target' => 'DOMAIN', 'targetRef' => 'AM'], 201, $h);
        self::assertSame(['DOMAIN', 'AM'], [$toDomain['target'], $toDomain['targetRef']]);
        $toNode = $this->json('POST', '/api/v1/editor/inbox', ['verbatim' => 'Source fictive.', 'kind' => 'SOURCE', 'origin' => 'SOURCE', 'target' => 'NODE', 'targetRef' => 'DEMO-H001'], 201, $h);
        self::assertSame(['NODE', 'DEMO-H001'], [$toNode['target'], $toNode['targetRef']]);

        $this->json('POST', '/api/v1/editor/inbox', ['verbatim' => '   '], 422, $h);
        $this->json('POST', '/api/v1/editor/inbox', ['verbatim' => 'x', 'origin' => 'IA'], 422, $h);
        $this->json('POST', '/api/v1/editor/inbox', ['verbatim' => 'x', 'target' => 'DOMAIN', 'targetRef' => 'ZZZ'], 422, $h);
        $this->json('POST', '/api/v1/editor/inbox', ['verbatim' => 'x', 'target' => 'NODE'], 422, $h);
        $this->json('POST', '/api/v1/editor/inbox', ['verbatim' => 'x', 'kind' => 'FACT'], 422, $h);

        $list = $this->json('GET', '/api/v1/editor/inbox');
        self::assertCount(3, $list['items']);
        self::assertSame($toNode['id'], $list['items'][0]['id']);
        // Rien de l'INBOX n'apparaît dans l'API publique ni dans l'export public.
        $export = $this->json('GET', '/api/v1/editor/export');
        self::assertStringNotContainsString('INB-P-', (string) json_encode($export));
        $search = $this->json('GET', '/api/v1/search?q=fictive');
        self::assertStringNotContainsString('INB-P-', (string) json_encode($search));
    }

    public function testCreateReviseAndConflict(): void
    {
        $csrf = $this->login();
        $created = $this->json('POST', '/api/v1/editor/articles', $this->articleInput(), 201, ['X-CSRF-Token' => $csrf]);
        self::assertSame('ART-DEMO-G002', $created['id']);
        self::assertSame(1, $created['revision']);
        self::assertSame('PRIVATE', $created['visibility']);
        // Éléments vides retirés à la normalisation.
        self::assertSame(['Une', 'Deux'], $created['content']['sections'][1]['items']);
        // Un article privé reste invisible dans l'API publique.
        $this->json('GET', '/api/v1/articles/ART-DEMO-G002', null, 404);
        // Un seul article par nœud.
        $this->json('POST', '/api/v1/editor/articles', $this->articleInput(), 409, ['X-CSRF-Token' => $csrf]);

        $update = ['baseRevision' => 1, 'title' => 'Article de test révisé', 'comment' => 'Relecture', 'content' => ['sections' => [['type' => 'summary', 'title' => 'Résumé', 'text' => 'Texte révisé fictif.']]]];
        $revised = $this->json('PUT', '/api/v1/editor/articles/ART-DEMO-G002', $update, 200, ['X-CSRF-Token' => $csrf]);
        self::assertSame(2, $revised['revision']);
        self::assertSame('Article de test révisé', $revised['title']);

        // Modification concurrente : la révision de base n'est plus la courante.
        $this->json('PUT', '/api/v1/editor/articles/ART-DEMO-G002', $update, 409, ['X-CSRF-Token' => $csrf]);
    }

    public function testInvalidContentIsRejected(): void
    {
        $csrf = $this->login();
        $input = $this->articleInput();
        $input['content'] = ['sections' => [['type' => 'script', 'text' => 'x']]];
        $problem = $this->json('POST', '/api/v1/editor/articles', $input, 422, ['X-CSRF-Token' => $csrf]);
        self::assertSame('Section 1 : type inconnu.', $problem['detail']);
    }

    public function testLogoutRequiresCsrfAndEndsSession(): void
    {
        $csrf = $this->login();
        $this->json('GET', '/api/v1/auth/logout', null, 405);
        $before = $this->json('GET', '/api/v1/auth/session');
        self::assertTrue($before['authenticated']);
        $this->json('POST', '/api/v1/auth/logout', null, 403);
        $this->json('POST', '/api/v1/auth/logout', null, 204, ['X-CSRF-Token' => $csrf]);
        $session = $this->json('GET', '/api/v1/auth/session');
        self::assertFalse($session['authenticated']);
    }
}
