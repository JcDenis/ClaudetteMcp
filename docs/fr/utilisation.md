# ClaudetteMcp : guide d'utilisation

ClaudetteMcp permet à un assistant IA (Claude ou tout client MCP) de travailler sur votre blog Dotclear.
L'assistant utilise des outils : lire les billets, en créer, téléverser des médias, modérer les commentaires.
Il n'a pas besoin de navigateur ni de votre mot de passe : il utilise une clé.

## Sommaire

* [Avant de commencer](#avant-de-commencer)
* [Activer l'API sur le blog](#activer-lapi-sur-le-blog)
* [Créer une clé](#créer-une-clé)
* [Connecter votre assistant](#connecter-votre-assistant)
* [Ce que l'assistant peut faire](#ce-que-lassistant-peut-faire)
* [Gérer et révoquer les clés](#gérer-et-révoquer-les-clés)
* [Sécurité](#sécurité)

## Avant de commencer

Il vous faut :

* Dotclear 2.40 et PHP 8.3 ou plus récent ;
* le plugin ApiServer, installé et activé ;
* un utilisateur avec la permission « Client de l'API » ;
* un blog joignable depuis Internet en HTTPS, car l'assistant se connecte de l'extérieur.

## Activer l'API sur le blog

Ouvrez les paramètres du blog. Dans le bloc « Dotclear public API », cochez « Activer l'API public pour ce blog ».
Enregistrez.

![Le bloc de l'API dans les paramètres du blog](img/api-actif.png)

Sans cela, la page du plugin affiche un avertissement et aucune clé ne fonctionne.

## Créer une clé

Ouvrez le menu « Blog », puis « Claudette MCP ».
Au début, la liste des clés est vide.

![La page du plugin, sans clé](img/page-vide.png)

Remplissez le formulaire « Créer une clé » :

* **Libellé** : un nom pour reconnaître la clé, par exemple le nom de l'assistant ;
* **Lecture seule** : l'assistant peut lire le blog, mais rien y écrire ;
* **Outils donnés à l'assistant** : les familles d'outils que la clé donne, toutes cochées au départ
  (billets et pages, catégories et mots-clés, médias, commentaires, annexes du blog, suivi et statistiques, administration, autres).
  Décochez celles dont l'assistant n'a pas besoin : il ne les verra même pas. Les informations du blog sont toujours données ;
* **N'accepter la clé que dans l'en-tête de requête** : recommandé, la clé n'est pas acceptée dans l'adresse ;
* **Expiration** : jamais, ou dans 30, 90 ou 365 jours.

![Le formulaire de création d'une clé](img/creer-cle.png)

Cliquez sur « Créer une clé ».
La page affiche alors trois valeurs.

![La clé créée](img/cle-creee.png)

**Copiez-les tout de suite : la clé n'est affichée qu'une seule fois.**
Si vous la perdez, révoquez-la et créez-en une autre.

## Connecter votre assistant

Dans votre assistant, ajoutez un connecteur personnalisé (serveur MCP distant) :

1. Adresse : la valeur « Adresse du connecteur ».
2. Authentification : aucune connexion (« No sign-in »).
3. En-tête de requête : le nom `X-Api-Key`, avec la clé comme valeur.

Avec Claude, le connecteur s'ajoute à la main dans les réglages des connecteurs.
Après l'ajout, validez les outils proposés.

## Ce que l'assistant peut faire

Avec une clé en lecture seule :

* `get_blog` : les informations du blog et vos permissions ;
* `list_posts` et `get_post` : lister et lire les billets ;
* `list_categories` et `list_tags` : les catégories et les mots-clés ;
* `list_media` : la médiathèque ;
* `list_comments` : les commentaires ;
* `list_links` : les liens du blogroll (plugin Blogroll et sa permission) ;
* `get_compatibility_audit` : le dernier audit de compatibilité de DotclearWatch, pour préparer une mise à jour de Dotclear
  (super administrateur ; l'audit se lance depuis la page de DotclearWatch).

Avec une clé en lecture et écriture, en plus :

* `create_post` : créer un billet. Il n'est jamais publié, il reste non publié ;
* `update_post` : modifier un billet ;
* `set_post_status` : publier ou dépublier, si vous avez la permission de publier ;
* `create_category` et `update_category` : créer une catégorie, la renommer, changer sa description ou la déplacer
  (son adresse ne change pas) ;
* `rename_tag` : renommer un mot-clé sur tous les billets, ou le fusionner avec un autre (administrateur de contenu) ;
* `set_link` : ajouter ou modifier un lien du blogroll, ou le mettre hors ligne ;
* `upload_media`, `attach_media` et `detach_media` : téléverser un média et le lier à un billet. Un fichier SVG
  (schéma, croquis) peut être envoyé directement en texte, et tout SVG est nettoyé avant d'être enregistré (scripts,
  réactions aux clics, liens vers d'autres fichiers retirés) : l'assistant est prévenu de ce qui a été retiré ;
* `create_media_upload` : envoyer une image ou un autre fichier sans le recopier dans la conversation. Certains
  assistants (Claude avec son espace de travail, par exemple) savent envoyer eux-mêmes une requête web : l'outil leur
  donne une adresse et un ticket, valable une seule fois, pendant 10 minutes, pour ce seul nom de fichier et ce dossier.
  L'assistant envoie alors le fichier directement au blog. Les contrôles sont les mêmes qu'avec `upload_media`.
  Si la clé est révoquée entre-temps, le ticket ne sert plus à rien ;
* `update_media` : changer le titre, le texte alternatif, la description d'un média ou le rendre privé ;
* `set_comment_status` : modérer un commentaire.

Les pages ne sont accessibles que si le plugin Pages est actif et que vous avez sa permission.
De même, un outil qui dépend d'un plugin (Tags, Blogroll, DotclearWatch) n'est proposé que si ce plugin est installé
et activé, même s'il est livré avec Dotclear.
Les outils des billets ne voient que les billets et les pages : les billets d'autres types, comme ceux d'un dépôt de
modules, restent gérés par leur plugin, sauf si ce plugin les ouvre lui-même aux outils.
D'autres plugins peuvent ajouter leurs propres outils. ClaudetteMcp en apporte aussi pour quelques plugins d'autres
auteurs : le média à la une de featuredMedia, et les séries de billets du plugin Series (lister les séries et leurs billets,
ranger un billet dans une série).

Voici un billet créé par l'assistant, puis publié sur demande :

![Le billet créé dans la liste des billets](img/billet-cree.png)

L'assistant ne supprime jamais de contenu.
Il ne touche pas aux réglages du blog, aux utilisateurs, aux plugins ni aux clés.

## Gérer et révoquer les clés

La liste « Vos clés pour ce blog » montre pour chaque clé son libellé, son accès, la façon dont elle est envoyée, sa date de création et son expiration.

![La liste des clés](img/liste-cles.png)

Pour retirer l'accès à un assistant, cliquez sur « Révoquer » en face de sa clé.
Il est refusé aussitôt.
Une clé expirée cesse aussi de fonctionner.

## Sécurité

* Une clé ne donne jamais plus que vos permissions Dotclear.
* La clé elle-même n'est pas conservée : le blog ne garde que son empreinte (SHA-256), qui permet de la reconnaître mais pas de la retrouver.
* Toute personne qui connaît la clé peut agir sur le blog avec vos permissions. Gardez-la secrète.
* Préférez l'en-tête de requête : dans l'adresse, la clé peut se retrouver dans les journaux du serveur web.
* Sans clé valide, le serveur ne répond qu'aux demandes d'initialisation.
