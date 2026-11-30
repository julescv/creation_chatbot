# TP — Gestion du contexte conversationnel dans le chatbot Gemini (PHP)

**Formation :** BTS SIO 2e année  
**Prérequis :** Version 1 du chatbot fonctionnelle (`main.php` et `gemini.php` en mode question/réponse simple).

---

## 1. Contexte et problématique

Dans la version 1 du chatbot, chaque message saisi par l'utilisateur est envoyé isolément à l'API Gemini. Si vous vous présentez dans un premier message puis demandez votre prénom au message suivant, le modèle ne s'en souvient pas.

Ce comportement est normal : l'API REST de Gemini (`generateContent`) est **sans état (*stateless*)**. Le serveur ne conserve aucune mémoire des requêtes précédentes.

Pour obtenir une véritable conversation suivie, c'est **votre application PHP** qui doit :
1. mémoriser l'historique des échanges de la conversation en cours ;
2. transmettre cet historique à l'API à chaque nouvelle question, afin de fournir le contexte au LLM.

---

## 2. Objectifs pédagogiques

À l'issue de ce TP, vous serez capable de :
- comprendre le fonctionnement d'une conversation multi-tours avec une API de LLM ;
- structurer et maintenir un historique de messages en PHP ;
- adapter un appel REST vers l'API Gemini pour transmettre un contexte conversationnel ;
- implémenter une commande interactive permettant de réinitialiser une session de chat.

---

## 3. Fonctionnalités à mettre en place

### 3.1. Initialisation d'une nouvelle conversation au lancement

- Au démarrage du programme (`main.php`), le chatbot démarre automatiquement une **nouvelle conversation** avec un historique vide.
- Le bandeau d'accueil affiché au lancement doit informer l'utilisateur des commandes disponibles :
  - `/nouveau` : démarrer une nouvelle conversation ;
  - `quitter` : terminer le programme.

### 3.2. Maintien de l'historique et envoi du contexte au LLM

- À chaque échange réussi dans une conversation, l'application doit conserver :
  - le message envoyé par l'utilisateur (rôle `user`) ;
  - la réponse retournée par Gemini (rôle `model`).
- Lors de l'envoi d'un nouveau prompt, la fonction `interrogerGemini()` dans `gemini.php` doit désormais recevoir l'historique de la conversation afin d'envoyer **l'ensemble des échanges précédents suivis du nouveau message utilisateur** dans le champ `contents` de la requête JSON.

> **Rappel — Format attendu par l'API Gemini (`generateContent`)**  
> Le champ `contents` est un tableau chronologique contenant les messages de l'utilisateur (`"role": "user"`) et ceux du modèle (`"role": "model"`), chacun sous la forme :
> ```json
> {
>   "contents": [
>     {
>       "role": "user",
>       "parts": [{ "text": "Premier message de l'utilisateur" }]
>     },
>     {
>       "role": "model",
>       "parts": [{ "text": "Première réponse du modèle" }]
>     },
>     {
>       "role": "user",
>       "parts": [{ "text": "Nouveau message de l'utilisateur" }]
>     }
>   ]
> }
> ```

- **Gestion des erreurs :** si l'appel à l'API Gemini échoue (erreur réseau, quota dépassé, erreur de clé API, etc.), l'historique de la conversation ne doit **pas** être modifié (un message resté sans réponse ne doit pas polluer le contexte).

### 3.3. Commande `/nouveau`

- L'utilisateur peut saisir la commande `/nouveau` à tout moment dans le chat.
- Cette commande doit :
  - être insensible à la casse (`/nouveau`, `/NOUVEAU`, `/Nouveau`) et tolérer les espaces avant/après ;
  - remettre l'historique de la conversation à zéro (tableau vide) ;
  - afficher un message clair confirmant le démarrage d'une nouvelle conversation ;
  - ne déclencher **aucun appel** à l'API Gemini ;
  - permettre à l'utilisateur de poursuivre immédiatement une nouvelle discussion sans relancer le script.

### 3.4. Contraintes techniques et qualité de code

- Conserver `declare(strict_types=1);` dans les fichiers PHP et typer correctement les paramètres et valeurs de retour.
- Respecter la séparation des responsabilités entre les fichiers :
  - `main.php` gère l'interface console, les commandes utilisateur et l'état de la conversation ;
  - `gemini.php` gère la construction de la requête au format attendu par l'API Gemini et la communication HTTP.
- Conserver les comportements existants (ignorer les saisies vides, quitter proprement avec `quitter`, réponses en texte brut via `systemInstruction`).

---

## 4. Exemple de scénario d'exécution

Voici un exemple de session console illustrant le comportement attendu :

```text
====================================
      CHATBOT GEMINI EN PHP
====================================
Commandes disponibles :
  - /nouveau : démarrer une nouvelle conversation
  - quitter  : terminer le programme

Vous > Bonjour, je m'appelle Lucas et je suis en BTS SIO.

Gemini > Bonjour Lucas. C'est un plaisir de faire ta connaissance. Comment puis-je t'aider aujourd'hui dans le cadre de ton BTS SIO ?

Vous > Quel est mon prénom et quelle formation je suis ?

Gemini > Tu t'appelles Lucas et tu es en BTS SIO.

Vous > Donne-moi une idée de projet PHP adaptée à ma formation.

Gemini > En BTS SIO, tu pourrais par exemple développer une application de gestion de tickets d'assistance informatique en PHP avec authentification et base de données relationnelle.

Vous > /nouveau

Nouvelle conversation démarrée (historique réinitialisé).

Vous > Quel est mon prénom ?

Gemini > Je ne connais pas ton prénom, car tu ne me l'as pas encore indiqué. Comment t'appelles-tu ?

Vous > quitter

Au revoir !
```

---

## 5. Tests et critères de validation

Avant de considérer le TP comme terminé, vérifiez chacun des points suivants :

- [x] Au lancement de `php main.php`, aucune erreur ni avertissement PHP n'apparaît.
- [x] En enchaînant au moins 3 messages liés sur un même sujet, le modèle tient bien compte des échanges précédents.
- [x] La commande `/nouveau` réinitialise effectivement la mémoire du chatbot : une question portant sur la conversation précédente montre que le modèle ne s'en souvient plus.
- [x] Les variantes de casse (`/NOUVEAU`, `  /Nouveau  `) fonctionnent correctement.
- [x] Les saisies vides sont ignorées sans envoyer de requête à l'API ni modifier l'historique.
- [x] La commande `quitter` met fin proprement au programme.
- [ ] En cas d'erreur d'appel API (par exemple avec une clé API invalide temporairement), un message d'erreur s'affiche et l'historique reste cohérent.

---

## 6. Pour aller plus loin (bonus facultatif)

Si vous avez terminé en avance, vous pouvez réfléchir à l'une des améliorations suivantes :
1. Ajouter une commande `/historique` permettant d'afficher le nombre d'échanges enregistrés dans la conversation en cours (ou leur contenu).
2. Mettre en place une limite maximale de messages conservés dans l'historique (par exemple les 10 derniers échanges) afin de limiter la taille des requêtes et la consommation de tokens.
