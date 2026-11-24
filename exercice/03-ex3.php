<?php

require_once __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

$client = new Client([
    'base_uri' => 'https://generativelanguage.googleapis.com',
    'timeout'  => 60,
]);

try {
    $reponse = $client->post(
        '/v1beta/models/gemini-3.5-flash-lite:generateContent',
        [
            'headers' => [
                'x-goog-api-key' => $cleApi
            ],
            'json' => [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            [
                                'text' => $prompt
                            ]
                        ]
                    ]
                ]
            ]
        ]
    );

    $resultat = json_decode(
        (string) $reponse->getBody(),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    echo $resultat['candidates'][0]['content']['parts'][0]['text'];

} catch (GuzzleException $exception) {
    echo "Erreur lors de l'appel API : " . $exception->getMessage();
} catch (JsonException $exception) {
    echo "Erreur lors du décodage JSON : " . $exception->getMessage();
}