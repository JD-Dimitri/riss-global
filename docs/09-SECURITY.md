# 09 — Sécurité (F9, MVP01)

État au 13/12/2026. Ce document décrit ce qui est **implémenté et testé** ; les points ouverts sont listés à la fin. Aucun déploiement n'a eu lieu.

## Données et confidentialité

| Mesure | Implémentation | Preuve |
|---|---|---|
| L'API publique n'expose que des contenus PUBLIC ; un contenu privé répond 404, comme un contenu inexistant | `KnowledgeController::publicNode`, filtres de visibilité du graphe, de la recherche et des articles | `KnowledgeApiTest::testPrivateNodesNeverLeak`, `testArticleListIsPublicAndWithoutContent` |
| Champs internes jamais exposés (`provenanceRaw`, `sourceLot`) | Liste blanche dans `Api\Presenter` | `testNodeDetailExposesStatusesButNoInternalProvenance` |
| Reconstructions (REC) jamais publiques, sans lien ni QR (L6) | Garde dans `KnowledgeNode::setVisibility`, QR masqué côté client | `KnowledgeModelTest::testReconstructionCannotBePublic`, test Vitest L6 |
| Corpus hors dépôt (L9) | `.gitignore`, import par chemin externe, tests sur l'exemple fictif uniquement | test Python de fuite (`git ls-files`) |
| Import sans promotion | Refus de FE et de tout statut non DRAFT ; tout importé en PRIVATE | `CorpusImporterTest` |
| Erreurs sans fuite interne | problem+json ; 500 générique | `ApiProblemSubscriber` |
| Entrées INBOX toujours privées (V2.0 §29.1) : rédaction seulement, jamais publiques ni exportées ; le journal d'audit n'enregistre pas le verbatim, seulement sa taille | `InboxItem` sans mutateur de visibilité, contrainte SQL `chk_inbox_private`, `EditorController::createInboxItem` | `EditorApiTest::testEditorAddsPrivateInboxItemWithTracedTarget`, `testReviewerCannotUseEditor` |

## Authentification et sessions

| Mesure | Implémentation |
|---|---|
| Mots de passe hachés (algorithme `auto` de Symfony) ; saisie masquée ou variable d'environnement, jamais en argument | `riss:user:create` |
| Aucun compte créé par les migrations ni par le dépôt | migration `Version20261213120000` |
| Session par cookie `RISSSESSID`, HttpOnly, SameSite=Lax, Secure automatique en HTTPS | `framework.yaml` |
| Jeton CSRF exigé sur toute requête d'écriture de l'API (hors connexion), en-tête `X-CSRF-Token` | `CsrfHeaderSubscriber` |
| Déconnexion en POST uniquement, avec jeton | `CsrfHeaderSubscriber` |
| Message d'échec unique, que l'adresse existe ou non | `JsonLoginHandler` |
| 5 tentatives de connexion par tranche de 15 minutes, puis 429 | `login_throttling` |
| Comptes désactivables | `UserChecker` |
| Rôles : ROLE_EDITOR (rédaction), ROLE_REVIEWER, ROLE_ADMIN (hérite des deux) | `security.yaml` |
| Concurrence d'édition : `baseRevision` obligatoire, conflit 409 | `EditorController::update` |
| Révisions et journal d'audit en ajout seul (déclencheurs SQL) | migration `Version20261213103935` |
| Contenu d'article validé (types de section, longueurs, nombre d'éléments) ; affiché comme texte, jamais comme HTML | `ArticleContentValidator`, rendu React |
| Retour après connexion limité aux chemins internes (pas de redirection ouverte) | `LoginPage::safeNext` |

Tests : `EditorApiTest` (8 cas : session anonyme, 401, message générique, cookie HttpOnly, CSRF, rôle insuffisant, limitation, déconnexion), tests Vitest de l'espace de rédaction.

## En-têtes HTTP (API)

`Content-Security-Policy: default-src 'none'; frame-ancestors 'none'`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Cross-Origin-Resource-Policy: same-site`, `Permissions-Policy`, `X-Robots-Tag: noindex` (`SecurityHeadersSubscriber`). CORS limité à `CORS_ALLOW_ORIGIN`, sans `allow_credentials`.

## Dépendances

`composer audit` et `npm audit` tournent dans la CI à chaque commit.

## Points ouverts

1. **Circuit de publication (Q18)** : une nouvelle révision d'un article déjà public est visible immédiatement. Décision du fondateur attendue.
2. **CSP du frontend** : en développement, le frontend est servi par Vite. La configuration de production préparée (`infrastructure/docker/production/nginx.conf`, non déployée) pose `default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; object-src 'none'; frame-ancestors 'none'`. `style-src 'unsafe-inline'` reste nécessaire pour les attributs `style` de React (couleurs de légende). Le job CI « Configuration de production » vérifie ces en-têtes ; HSTS n'est envoyé que derrière HTTPS (`X-Forwarded-Proto`).
3. **HTTPS, HSTS, sauvegardes, journalisation centralisée** : relèvent du déploiement, non autorisé à ce stade.
4. **Création de comptes** : uniquement en console ; pas de réinitialisation de mot de passe en libre-service.
5. **Revue de sécurité externe** : non réalisée.
