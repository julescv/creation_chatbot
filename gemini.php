<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Envoie un prompt à Gemini et retourne la réponse textuelle avec ses compteurs.
 *
 * @param array<int, array{role: string, parts: array<int, array{text: string}>}> $historique
 * @return array{texte: string, entree: int, sortie: int, total: int}
 * @throws RuntimeException
 */
function interrogerGemini(string $prompt, array $historique = []): array
{
    $configFile = __DIR__ . '/config/config.local.php';

    if (!file_exists($configFile)) {
        throw new RuntimeException(
            'Fichier de configuration introuvable : ' . $configFile
        );
    }
    

    $config = require $configFile;

    $apiKey = trim($config['gemini_api_key'] ?? '');
    $model = trim($config['gemini_model'] ?? '');
    $verify = $config['ssl_ca_bundle'] ?? ($config['ssl_verify'] ?? true);

    if ($verify === null) {
        $verify = true;
    }

    if ($apiKey === '') {
        throw new RuntimeException('La clé API Gemini n\'est pas configurée.');
    }

    if ($model === '') {
        throw new RuntimeException('Le modèle Gemini n\'est pas configuré.');
    }

    $client = new Client([
        'base_uri' => 'https://generativelanguage.googleapis.com/',
        'timeout'  => 60,
        'verify'   => $verify,
    ]);

    $contents = $historique;
    $contents[] = [
        'role' => 'user',
        'parts' => [
            [
                'text' => $prompt
            ]
        ]
    ];

    $payload = [
        'systemInstruction' => [
            'parts' => [
                [
                    'text' => 'Réponds uniquement en texte brut, sans Markdown.'
                ]
            ]
        ],
        'contents' => $contents
    ];

    try {
        $response = $client->post(
            "v1beta/models/{$model}:generateContent",
            [
                'headers' => [
                    'x-goog-api-key' => $apiKey,
                ],
                'json' => $payload,
            ]
        );
    } catch (GuzzleException $e) {
        throw new RuntimeException(
            'Erreur lors de la communication avec Gemini : ' . $e->getMessage(),
            0,
            $e
        );
    }

    $data = json_decode(
        (string) $response->getBody(),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $parts = $data['candidates'][0]['content']['parts'] ?? null;

    if (!is_array($parts)) {
        throw new RuntimeException(
            'Réponse Gemini invalide : aucun contenu trouvé.'
        );
    }

    $texte = '';

    foreach ($parts as $part) {
        if (isset($part['text'])) {
            $texte .= $part['text'];
        }
    }

    $texte = trim($texte);

    if ($texte === '') {
        throw new RuntimeException(
            'Réponse Gemini vide ou inexploitable.'
        );
    }

    $usage = $data['usageMetadata'] ?? [];

    return [
        'texte' => $texte,
        'entree' => (int) ($usage['promptTokenCount'] ?? 0),
        'sortie' => (int) ($usage['candidatesTokenCount'] ?? 0),
        'total' => (int) ($usage['totalTokenCount'] ?? 0),
    ];
}


function recupererMetadonneesModele(): array
{
    $configFile = __DIR__ . '/config/config.local.php';
    if (!file_exists($configFile)) {
        throw new RuntimeException('Fichier de configuration introuvable.');
    }

    $config = require $configFile;
    $apiKey = trim($config['gemini_api_key'] ?? '');
    $model = trim($config['gemini_model'] ?? '');
    $verify = $config['ssl_ca_bundle'] ?? ($config['ssl_verify'] ?? true);
    $verify = $verify === null ? true : $verify;

    if ($apiKey === '') {
        throw new RuntimeException('La clé API Gemini n\'est pas configurée.');
    }

    if ($model === '') {
        throw new RuntimeException('Le modèle Gemini n\'est pas configuré.');
    }

    $client = new Client([
        'base_uri' => 'https://generativelanguage.googleapis.com/',
        'timeout' => 60,
        'verify' => $verify,
    ]);

    try {
        $response = $client->get(
            "v1beta/models/{$model}",
            ['headers' => ['x-goog-api-key' => $apiKey]]
        );
    } catch (GuzzleException $e) {
        throw new RuntimeException(
            'Erreur lors de la récupération du modèle : ' . $e->getMessage(),
            0,
            $e
        );
    }

    try {
        $data = json_decode(
            (string) $response->getBody(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    } catch (JsonException $e) {
        throw new RuntimeException('Réponse JSON du modèle invalide.', 0, $e);
    }

    $limiteContexte = filter_var(
        $data['inputTokenLimit'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!is_int($limiteContexte) || $limiteContexte <= 0) {
        throw new RuntimeException(
            'La limite de contexte du modèle est absente ou invalide.'
        );
    }

    return [
        'nom_modele' => $model,
        'limite_contexte' => $limiteContexte,
    ];
}
