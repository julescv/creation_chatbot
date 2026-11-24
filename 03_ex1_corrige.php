<?php

require_once __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

$client = new Client([
    'base_uri' => 'https://jsonplaceholder.typicode.com',
    'timeout'  => 10,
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