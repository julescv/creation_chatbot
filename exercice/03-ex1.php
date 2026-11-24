<?php

require_once __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

$client = new Client([
    'base_uri' => 'https://jsonplaceholder.typicode.com',
    'timeout'  => 10,
]);

try {
    $reponse = $client->get('/v1/analyse', [
        'headers' => ['x-api-key' => $cleApi],
        'json'    => $donnees,
    ]);

    $resultat = json_decode(
        (string) $reponse->getBody(),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

} catch (GuzzleException $exception) {
    // Erreur réseau (DNS, timeout...) ou HTTP (400, 401, 403, 429, 500...)
    echo 'Erreur lors de l’appel API : ' . $exception->getMessage();
}