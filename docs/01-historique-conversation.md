# TP Évolution — Intégrer l'historique de conversation (contexte)

**Public :** BTS SIO  
**Prérequis :** Version initiale fonctionnelle du chatbot console (cf. [Énoncé du TP initial](../enonce-tp.md)) et [Fiche 1 — Le langage JSON et le format des échanges avec Gemini](../01-json-et-gemini.md).

---

## 1. Constat : un chatbot actuellement « amnésique »

Dans la version initiale du chatbot, chaque question saisie dans le terminal est envoyée seule à l'API Gemini. Si vous posez deux questions qui se suivent, le modèle est incapable de faire le lien entre elles :

- **Vous :** « Explique-moi le rôle d'un serveur DNS. »
- **Gemini :** *(explique le rôle d'un serveur DNS)*
- **Vous :** « Donne-moi un exemple concret. »
- **Gemini :** « Un exemple de quoi ? Pouvez-vous préciser votre demande ? »

### Pourquoi ce comportement ?

Par nature, **un LLM n'a pas de mémoire** : il fonctionne comme une fonction qui reçoit un texte en entrée (le *contexte*) et génère une suite probable en sortie. Une fois sa réponse produite, il ne conserve aucune trace de l'échange.

De plus, l'API REST de Gemini utilisée ici est **sans état (*stateless*)** : le serveur ne stocke pas non plus vos échanges précédents côté Google. Si une interface web comme Gemini ou ChatGPT donne l'impression de « se souvenir » de vous, c'est uniquement parce que l'application conserve l'historique de son côté et le renvoie au LLM à chaque nouveau message.

### Pourquoi intégrer l'historique ?

Pour obtenir un véritable dialogue naturel (appelé conversation **multi-tours**), le LLM a besoin de connaître ce qui a déjà été dit :

- comprendre les références implicites (« explique **ce point** », « reformule **ta réponse** », « donne un exemple ») ;
- retenir des informations fournies plus tôt dans la session (un contexte métier, un niveau de détail souhaité, des données de départ) ;
- permettre un travail progressif (affiner une réponse, corriger un texte, approfondir une notion).

> **Point d'attention :** plus l'historique grandit, plus la requête envoyée au LLM est volumineuse, ce qui augmente la consommation de *tokens* et finit par atteindre la limite de la fenêtre de contexte du modèle. Il est donc également utile de permettre à l'utilisateur de **réinitialiser la conversation** lorsqu'il change de sujet.

---

## 2. Comment fonctionne le contexte entre le chatbot et le LLM ?

Puisqu'un LLM ne possède pas de mémoire propre (et que l'API ne conserve pas de session), **c'est votre application PHP (le client) qui porte la mémoire de la conversation** pendant toute la durée de la session console.

Le principe d'échange repose sur la notion de **contexte cumulatif** : à chaque nouvelle question, le chatbot renvoie au LLM **l'intégralité des échanges précédents dans l'ordre chronologique**, suivie de la nouvelle question.

```text
Tour 1 :
  Chatbot PHP  ──[ Q1 (user) ]──────────────────────────────▶  API Gemini
  Chatbot PHP  ◀──[ R1 (model) ]─────────────────────────────  API Gemini
  (Le chatbot mémorise Q1 puis R1)

Tour 2 :
  Chatbot PHP  ──[ Q1 (user), R1 (model), Q2 (user) ]───────▶  API Gemini
  Chatbot PHP  ◀──[ R2 (model) ]─────────────────────────────  API Gemini
  (Le chatbot mémorise Q2 puis R2)
```

Pour que Gemini distingue qui a dit quoi, la requête utilise le tableau `contents` (vu dans la [Fiche 1](../01-json-et-gemini.md)) :

- chaque message possède un rôle : `user` (message de l'utilisateur) ou `model` (réponse de Gemini) ;
- les messages doivent être transmis **dans l'ordre chronologique**, en respectant l'alternance `user` / `model` ;
- la requête se termine toujours par le nouveau message `user`.

La consigne système (`systemInstruction`) reste transmise séparément et continue de s'appliquer à l'ensemble de la conversation.

---

## 3. Objectifs du TP

Vous devez faire évoluer votre chatbot console pour :

1. **Conserver l'historique de la conversation** pendant l'exécution du programme afin que Gemini tienne compte des échanges précédents.
2. **Ajouter une commande `/nouveau`** (insensible à la casse) permettant à l'utilisateur de démarrer une nouvelle conversation avec un contexte remis à zéro.

---

## 4. Étapes de mise en place

Réalisez cette évolution en respectant le découpage de votre projet (module de communication Gemini / script principal console).

### Étape 1 — Concevoir le stockage de l'historique

Avant de modifier le code, identifiez comment représenter l'historique dans le script principal :

- Quelle structure de données utiliser en PHP pour stocker une liste ordonnée de messages ?
- Quel format doit avoir chaque entrée pour correspondre directement à ce qu'attend l'API Gemini dans `contents` (appuyez-vous sur la [Fiche 1](../01-json-et-gemini.md), section 4.A et Exercice 3) ?
- Quel est l'état initial de cet historique au lancement du programme ?

### Étape 2 — Faire évoluer le module de communication avec Gemini

Adaptez votre fonction d'appel à Gemini afin qu'elle puisse recevoir l'historique de la conversation en plus du nouveau prompt :

- Rendez ce paramètre **optionnel** (historique vide par défaut) pour préserver la compatibilité avec un appel simple sans contexte.
- Construisez le contenu envoyé à l'API en combinant les échanges déjà présents dans l'historique et le nouveau message de l'utilisateur.
- Vérifiez que le module reste responsable uniquement de la communication HTTP/JSON, sans gérer l'affichage console.

### Étape 3 — Mettre à jour la boucle de conversation

Dans le script principal :

- Transmettez l'historique courant lors de chaque appel à Gemini.
- Enregistrez la question de l'utilisateur (`user`) puis la réponse obtenue (`model`) dans l'historique.
- **Cas d'erreur à anticiper :** que doit-il se passer si l'appel à l'API échoue (coupure réseau, quota atteint, erreur HTTP) ? Veillez à ne pas polluer l'historique avec une question restée sans réponse, afin de conserver une alternance `user` / `model` cohérente pour l'essai suivant.

### Étape 4 — Intégrer la commande `/nouveau`

Dans la boucle de saisie du script principal :

- Mettez à jour le message d'accueil au démarrage pour indiquer à l'utilisateur l'existence de la commande `/nouveau`.
- Interceptez la saisie `/nouveau` (quelle que soit la casse : `/nouveau`, `/NOUVEAU`, `/Nouveau`) avant tout envoi à l'API.
- Réinitialisez l'historique, affichez un message de confirmation clair dans le terminal et reprenez la boucle de saisie.

---

## 5. Exemples de scénarios d'exécution à tester

### Scénario 1 — Maintien du contexte sur plusieurs échanges

```text
Vous > Je prépare un oral de BTS SIO sur le protocole HTTPS.
Gemini > Très bon choix de sujet. Souhaitez-vous travailler le plan, les notions clés ou des questions possibles du jury ?

Vous > Propose-moi 3 notions clés à aborder absolument.
Gemini > Pour votre oral sur HTTPS, vous pouvez aborder :
1. Le chiffrement des échanges via TLS...
2. Les certificats numériques et les autorités de certification...
3. L'authentification du serveur et l'intégrité des données...

Vous > Résume le point 2 en une seule phrase simple.
Gemini > Un certificat numérique, délivré par une autorité de certification reconnue, prouve l'identité d'un site web auprès du navigateur.
```

> **Ce qu'on vérifie :** Gemini comprend « le point 2 » sans que vous ayez à rappeler ni le sujet (HTTPS) ni la liste précédente.

### Scénario 2 — Réinitialisation du contexte avec `/nouveau`

```text
Vous > Retiens que mon projet s'appelle GestStock.
Gemini > C'est noté, votre projet s'appelle GestStock.

Vous > Quel est le nom de mon projet ?
Gemini > Votre projet s'appelle GestStock.

Vous > /nouveau
Nouvelle conversation démarrée (contexte réinitialisé).

Vous > Quel est le nom de mon projet ?
Gemini > Je ne connais pas le nom de votre projet, vous ne me l'avez pas encore indiqué.
```

> **Ce qu'on vérifie :** l'information est mémorisée avant `/nouveau`, puis totalement oubliée après la réinitialisation, sans avoir à relancer le programme.

### Scénario 3 — Erreur temporaire sans perte ni corruption de l'historique

1. Démarrez une conversation en donnant une information (ex. un prénom ou un sujet).
2. Simulez une erreur (par exemple en coupant momentanément la connexion réseau) et envoyez une question : un message d'erreur clair s'affiche sans planter le programme.
3. Rétablissez la connexion et posez une question faisant référence au premier message : le chatbot répond normalement et se souvient toujours du début de la conversation.

---

## 6. Critères de validation

- [x] Le chatbot se souvient des échanges précédents au sein d'une même session console.
- [x] La commande `/nouveau` (insensible à la casse) réinitialise l'historique et affiche une confirmation sans envoyer de requête à l'API.
- [x] L'utilisateur est informé des commandes disponibles (`/nouveau` et `quitter`) dès le démarrage.
- [x] Une erreur lors d'un appel API n'arrête pas le programme et ne corrompt pas l'historique.
- [x] La fonction d'appel à Gemini reste utilisable même sans historique fourni.
- [x] Le code respecte le typage strict (`declare(strict_types=1);`) et la séparation des responsabilités.
