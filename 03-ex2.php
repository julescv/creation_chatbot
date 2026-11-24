<?php

require_once __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

$client = new Client([
    'base_uri' => 'https://httpbin.org/post',
    'timeout'  => 10,
    'headers' => [
        'x-api-key' => 'CLE_TEST_123',
    ],
]);

try {
    $reponse = $client->get('/users/1');

    $codeHttp = $reponse->getStatusCode();

    $resultat = json_decode(
        (string) $reponse->getBody(),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    echo "Code HTTP : " . $codeHttp . "<br>";
    echo "Nom : " . $resultat['name'] . "<br>";
    echo "Email : " . $resultat['email'];

} catch (GuzzleException $exception) {
    echo "Erreur lors de l'appel API : " . $exception->getMessage();
}

$donnees = [
    'message' => 'Bonjour',
    'langue'  => 'fr',
];

$reponse = $client->post('/v1/analyse', [
    'headers' => [
        'x-api-key' => 'MA_CLE_SECRETE',
    ],
    'json' => $donnees,
]);