
<?php

require_once __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

$client = new Client([
    'base_uri' => 'https://httpbin.org',
    'timeout'  => 15,
]);

$donnees = [
    'auteur'  => 'BTS SIO',
    'contenu' => 'Premier test avec Guzzle'
];

try {
    $reponse = $client->post('/post', [
        'headers' => [
            'X-Api-Key' => 'CLE_TEST_123'
        ],
        'json' => $donnees
    ]);

    $resultat = json_decode(
        (string) $reponse->getBody(),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    echo "Clé API reçue : " . $resultat['headers']['X-Api-Key'] . "<br>";
    echo "Contenu reçu : " . $resultat['json']['contenu'];

} catch (GuzzleException $exception) {
    echo "Erreur lors de l'appel API : " . $exception->getMessage();
} catch (JsonException $exception) {
    echo "Erreur lors du décodage JSON : " . $exception->getMessage();
}