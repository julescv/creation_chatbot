# Fiche TP - Ajouter la commande `/context`

**Public :** BTS SIO

## Objectif

Faire évoluer le chatbot pour afficher la taille du contexte actuel avec `/context`.

Le contexte contient :

- la consigne système ;
- les questions de l'utilisateur ;
- les réponses de Gemini.

Chaque nouvelle réponse de Gemini renvoie des informations utiles dans `usageMetadata` :

```json
{
  "usageMetadata": {
    "promptTokenCount": 58,
    "candidatesTokenCount": 24,
    "totalTokenCount": 82
  }
}
```

- `promptTokenCount` : tokens envoyés à Gemini ;
- `candidatesTokenCount` : tokens produits par Gemini ;
- `totalTokenCount` : total de l'appel.

Après un échange, la taille du contexte mémorisée est :

```text
promptTokenCount + candidatesTokenCount
```

## 1. Modifier la réponse de Gemini

La fonction `interrogerGemini()` ne doit plus retourner uniquement une chaîne.

Elle doit retourner un tableau contenant :

```php
[
    'texte' => $texte,
    'entree' => $promptTokenCount,
    'sortie' => $candidatesTokenCount,
]
```

Si `usageMetadata` ou l'un de ses compteurs est absent, utilisez `0`.

Le script principal doit récupérer le texte avec :

```php
$reponse = interrogerGemini($prompt, $historique);
echo $reponse['texte'];
```

## 2. Connaître la limite du modèle

Le programme doit effectuer une fois au démarrage une requête GET vers :

```text
https://generativelanguage.googleapis.com/v1beta/models/{modele}
```

Envoyez la clé API dans l'en-tête :

```text
x-goog-api-key: <cle_api>
```

Créez une fonction `recupererMetadonneesModele()` qui retourne :

```php
[
    'nom_modele' => $modele,
    'limite_contexte' => $limite,
]
```

Le champ utile de la réponse est `inputTokenLimit`.

Si la requête échoue, le programme doit continuer à fonctionner. Affichez seulement un avertissement.

## 3. Suivre le contexte

Dans le script principal, ajoutez deux variables :

```php
$tailleContexte = 0;
$limiteContexte = null;
```

Après une réponse réussie de Gemini :

```php
$tailleContexte =
    $reponse['entree'] + $reponse['sortie'];
```

Ajoutez ensuite la question et la réponse dans l'historique.

Si la réponse échoue, ne modifiez ni l'historique ni `$tailleContexte`.

## 4. Ajouter `/context`

Ajoutez une commande locale insensible à la casse.

Elle doit afficher :

- le nom du modèle ;
- le nombre de messages de l'historique ;
- le nombre d'échanges ;
- la taille du contexte ;
- le pourcentage utilisé si la limite est connue.

Exemple :

```text
Contexte actuel (gemini-3.5-flash-lite) :
  - Messages dans l'historique : 4 (2 échanges)
  - Taille du contexte         : 112 / 1 048 576 tokens (0,01 %)
```

`/context` ne doit pas appeler Gemini et ne doit pas modifier l'historique.

## 5. Réinitialiser avec `/nouveau`

La commande `/nouveau` doit :

- vider l'historique ;
- remettre `$tailleContexte` à `0` ;
- conserver la limite du modèle déjà récupérée.

## Tests à réaliser

1. `/context` affiche `0` message et `0` token au démarrage.
2. Après une question et une réponse, le nombre de messages vaut `2`.
3. Après un second échange, le nombre de messages vaut `4`.
4. `/CONTEXT` affiche les mêmes informations que `/context`.
5. `/nouveau` remet les messages et les tokens à `0`.
6. Une erreur réseau ne modifie pas l'historique ni les tokens mémorisés.
7. Si la limite du modèle ne peut pas être récupérée, `/context` affiche seulement la taille en tokens.

## Règles à respecter

- Utilisez `declare(strict_types=1);`.
- Séparez la communication Gemini du script console.
- Ne relevez les métadonnées du modèle qu'une seule fois au démarrage.
