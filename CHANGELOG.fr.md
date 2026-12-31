<!-- phil-dev source-sha256=2a3494f7d9fa52d540b9543a13d17df0726957ecf96192005bbd02f6a7a472c7 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `phil/spam-protection-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.4.5-alpha - 2026-12-31

### Corrigé

- Symfony Flex n'enlève plus le contrôleur de la preuve de travail de `assets/controllers.json` quand un autre paquet
  est installé : le paquet a le mot-clé `symfony-ux`, auquel Flex reconnaît les paquets qui ont des contrôleurs. Si le
  vôtre a disparu, les formulaires avec une preuve de travail sont retenus : remettez l'entrée comme dans
  [l'installation](doc/fr/installation.md#le-contrôleur-stimulus).
- Avec AssetMapper, le bundle déclare lui-même son dossier `assets/src` sous le nom `@phil/spam-protection-bundle` : une
  application qui avait ajouté ce chemin peut le retirer.

## 0.4.4-alpha - 2026-12-26

### Modifié

- Les dépendances de développement acceptent `phil/rate-limit-bundle` 0.4, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.3.3.
- Accepte `phil/rate-limit` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.3.

## 0.4.3-alpha - 2026-12-22

### Sécurité

- Exige `phil/rate-limit` 0.1.3-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.4.2-alpha - 2026-12-16

### Sécurité

- Exige `symfony/form` et `symfony/http-foundation` en 8.2.2 : les versions de sécurité de Symfony du 2026-12-16
  corrigent les avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `symfony/form`
  `CVE-2026-151734` et `CVE-2026-149616` ; `symfony/http-foundation` `CVE-2026-149603` (élevé), `CVE-2026-149628`
  (élevé), `CVE-2026-151726` (élevé), `CVE-2026-149601`, `CVE-2026-149602`, `CVE-2026-149622`, `CVE-2026-151222` et
  `CVE-2026-150267`.

## 0.4.1-alpha - 2026-12-15

### Sécurité

- `token_expired` pèse toujours le seuil, comme `token_missing`, `token_forged` et `token_replayed`, et la
  configuration refuse un poids pour lui : un jeton périmé n'est jamais revendiqué, de sorte qu'avec un
  `token_expired` plus léger le même jeton était accepté de nouveau à chaque envoi. Une configuration qui pondérait
  `token_expired` est refusée ; retirez ce poids.
- Un jeton envoyé trop vite est revendiqué, comme un jeton à temps : avec un `too_fast` plus léger, le même jeton était
  accepté encore et encore jusqu'à la fin de son délai minimal. Envoyé de nouveau, il lève `token_replayed`.

## 0.4.0-alpha - 2026-12-11

### Ajouté

- La configuration `previous_secrets` : les secrets que `secret` a remplacés, du plus récent au plus ancien, sept au
  plus. Ils lisent encore les jetons signés sous eux, par le `TokenCodec` de `phil/spam-protection` 0.2, pour qu'un
  changement de secret garde les formulaires déjà rendus ; `SubmissionInspector::configured()` les prend en dernier
  argument.
- `ClientKey` prend les secrets précédents après le secret actif, et `ClientKey::former()` donne les clés que le client
  avait sous eux ; `Submission::$formerClients` les porte jusqu'à la limite de débit.
- Avec phil/rate-limit-bundle, un envoi retenu est signalé à son canal d'abus commun comme `spam_protection.refused`,
  avec la portée, les signaux et le score ; le canal nomme le client par son réseau anonymisé.
  `SpamProtectionTypeExtension` prend le rapporteur et la pile de requêtes en derniers arguments.

### Modifié

- `SubmissionRateLimiter::consume()` prend un troisième paramètre, `array $formerClients = []` : un limiteur maison
  l'ajoute. `SymfonySubmissionRateLimiter` lit chaque ancienne clé par une demande de zéro jeton et additionne ce
  qu'elles ont utilisé à ce que la nouvelle clé a utilisé : aucune fenêtre ne laisse passer deux fois la limite d'un
  client à cheval sur un changement de secret. Un envoi refusé par cette seule somme coûte quand même son jeton sous
  la nouvelle clé.
- Le signalement au canal commun d'abus demande `phil/rate-limit-bundle` 0.3, la première version qui a
  `AbuseReporter`.

## 0.3.2-alpha - 2026-12-01

### Sécurité

- Exige `phil/spam-protection` 0.1.2-alpha, qui signe un jeton sous une clé que HKDF dérive du secret, et non plus sous
  le secret lui-même ; les versions antérieures ne sont plus acceptées.

## 0.3.1-alpha - 2026-11-24

### Modifié

- Exige la dernière version mineure de chaque dépendance (`symfony/translation-contracts` 3.8) et de chaque dépendance
  de développement (`doctrine/orm` 3.8, `doctrine/dbal` 4.6).

### Sécurité

- `CacheUsedTokens` ne met plus le nonce en clair dans la clé de son verrou ni de son élément de cache : les deux
  utilisent le SHA-256 du nonce, si bien qu'un stockage de verrous ou un bassin partagé qui journalise ou liste ses clés
  ne voit jamais le nonce d'un jeton.
- La clé par laquelle sont comptées les soumissions d'un client était le HMAC de son réseau sous le secret lui-même,
  `%kernel.secret%` par défaut, la même empreinte que d'autres bundles gardaient pour la même adresse. `ClientKey`
  dérive sa clé par HKDF-SHA256 sous `phil_spam_protection.client_key` (`ClientKey::USAGE`). Les comptes repartent à
  zéro à la mise à jour.

## 0.3.0-alpha - 2026-11-20

Dans l'environnement `prod`, la construction du conteneur échoue sans
`used_tokens.connection` ni `used_tokens.lock_factory`.

### Ajouté

- `PhilSpamProtectionBundle::assertConcurrencySafeStore()` et `PhilSpamProtectionBundle::UNSAFE_STORE`, son message.
- Les refus pondérés : `Application\RefusalPolicy` et la configuration `refusal`, son `threshold` et les `weights` des
  signaux, qui s'additionnent, un score qui atteint le seuil entraînant le refus ; un signal non listé pèse le seuil,
  et `token_missing`, `token_forged` et `token_replayed` le pèsent toujours.
  `PhilSpamProtectionBundle::weighableSignals()`.
- `Verdicts::of()` et `SpamProtectionTypeExtension` reçoivent une `RefusalPolicy` comme dernier argument ; une
  soumission acceptée avec des signaux sous le seuil est journalisée au niveau `info`.

### Modifié

- Dans l'environnement `prod`, le bassin de cache seul est refusé comme stockage des jetons utilisés : la construction
  du conteneur échoue, et l'application ne démarre pas, tant que `used_tokens.connection` ne nomme pas une connexion
  Doctrine ou que `used_tokens.lock_factory` ne nomme pas une fabrique de verrous sur un stockage que partagent tous les
  serveurs web. `single_server` ne lève pas cette exigence. Le bassin seul, en mémoire ou en fichiers, est accepté dans
  tout autre environnement.
- Le journal d'une soumission refusée donne son score et le seuil à côté de ses signaux.
- Les tests Node résolvent `@hotwired/stimulus` vers leur bouchon avec un crochet synchrone donné à
  `module.registerHooks()`, sur le fil de chargement, au lieu de `module.register()`, que Node déclare obsolète
  (DEP0205).

### Sécurité

- Par défaut, les jetons utilisés étaient gardés dans le bassin de cache sans verrou, même en production : deux
  soumissions simultanées d'un même jeton pouvaient passer toutes les deux, comme un formulaire envoyé deux fois par un
  robot qui avait résolu une seule preuve de travail.

## 0.2.0-alpha - 2026-11-17

Dans l'environnement `prod`, un limiteur dont le stockage est local à chaque serveur fait échouer la
construction du conteneur, et un jeton dont le bassin n'a pas gardé la réclamation est refusé.

### Ajouté

- `single_server`, faux par défaut : accepte dans l'environnement `prod` un limiteur dont le stockage est local au
  serveur, pour une application sur un seul serveur.

### Modifié

- `phil/rate-limit` rejoint `require` : le bundle ajoute son `RateLimitGuard` et lui remet le limiteur nommé par
  `rate_limiter`.

### Sécurité

- `CacheUsedTokens` refuse une réclamation que le bassin n'a pas gardée : sous un verrou, la réclamation est ce que
  répond `save()` ; sans verrou, un `save()` qui répond `false`, ou un marqueur qui ne peut pas être relu, refuse le
  jeton. Un bassin qui refusait l'écriture laissait accepter de nouveau le même jeton ; un bassin qui ne garde rien
  refuse maintenant tous les jetons.
- Dans l'environnement `prod`, un limiteur nommé par `rate_limiter` dont le stockage est local à chaque serveur fait
  échouer la construction du conteneur, sauf si `single_server` est vrai : un tel limiteur laissait un client dépenser
  la limite une fois par serveur.

## 0.1.1-alpha - 2026-11-14

### Ajouté

- `Infrastructure\Doctrine\DbalUsedTokens` : les jetons utilisés dans une table, où chaque réclamation est une seule
  insertion atomique sur la clé primaire du nonce, pour que deux soumissions simultanées d'un même jeton ne passent
  jamais toutes les deux ; `purge()` oublie les lignes expirées. Sa table, `Infrastructure\Doctrine\UsedTokensTable`,
  rejoint le schéma que génère l'ORM pour sa connexion par `Infrastructure\Doctrine\UsedTokensSchemaListener`.
- `CacheUsedTokens` reçoit une fabrique de verrous facultative du composant Symfony Lock : si elle est donnée, chaque
  réclamation lit et écrit sous le verrou de son nonce, et est atomique sur un stockage de verrous que partagent tous
  les serveurs web.
- La configuration `used_tokens.connection` et `used_tokens.lock_factory` choisit ces stockages ; le service
  `Application\UsedTokens` est un alias du stockage choisi. La documentation recommande l'un d'eux en production, avec
  la mesure de la fenêtre que laisse le bassin seul.

### Modifié

- `SubmissionInspector` reçoit le stockage par l'alias `Application\UsedTokens` au lieu du service `CacheUsedTokens`.
  Sans `used_tokens`, le stockage et son comportement restent ceux de la 0.1.0-alpha.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `SubmissionInspector`, avec les ports `UsedTokens` et `SubmissionRateLimiter`.
- `Verdicts` : une inspection sous forme de `Verdict` de `phil/bot-detection-bundle`.
- `CacheUsedTokens`, les jetons utilisés dans un bassin PSR-6, qui relit sa réclamation et refuse une réclamation
  qu'une autre soumission a écrasée.
- Un adaptateur du limiteur de débit de Symfony et une clé de client à clé, qui calcule l'empreinte d'une adresse IPv6
  sur son `/64` et d'une adresse IPv4 mappée sur son adresse IPv4, pour que la rotation d'adresses à l'intérieur d'un
  `/64` n'échappe pas à la limite de débit.
- La configuration : `content.maximum_length` (20 000 caractères par défaut, `~` pour aucune borne), avec le signal
  `too_long`, et `content.maximum_links`, où `~` ne fixe aucune limite. Un champ de contenu qui n'est pas en UTF-8
  valide est retenu comme `malformed`, jamais une erreur de serveur.
- L'option `spam_protection` de chaque formulaire ; des messages en anglais et en français. Un formulaire protégé
  affiché de nouveau après une soumission rend le jeton émis pour cette requête, à côté de son défi, et une preuve vide.
- La preuve de travail du navigateur, un contrôleur Stimulus déclaré dans `assets/package.json`, testé avec Node : il
  calcule le SHA-256 de façon synchrone et rend la main au navigateur après chaque trame de travail.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README : la fenêtre restante et les stockages
  atomiques des jetons utilisés, les temps mesurés dans le tableau des difficultés, et un exemple de point d'extension
  qui convertit une inspection avec `Verdicts::of()`.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
