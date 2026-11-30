<?php

declare (strict_types = 1);

require_once __DIR__ . '/gemini.php';

echo "====================================\n";
echo "      CHATBOT GEMINI EN PHP\n";
echo "====================================\n";
echo "Commandes disponibles :\n";
echo "  - /nouveau : démarrer une nouvelle conversation\n";
echo "  - quitter : terminer le programme\n\n";
echo "  - /historique : afficher l'historique de la conversation\n";
echo "  - /token : afficher le nombre de tokens utilisés dans la conversation\n";

/** @var array<int, array{role: string, parts: array<int, array{text: string}>}> $historique */
$historique = [];

while (true) {
    $saisie = readline("Vous > ");

    if ($saisie === false) {
        echo "\nAu revoir !\n";
        break;
    }

    $prompt = trim($saisie);

    if ($prompt === '') {
        continue;
    }

    if (strtolower($prompt) === 'quitter') {
        echo "Au revoir !\n";
        break;
    }

    if (strtolower($prompt) === '/nouveau') {
        $historique = [];
        echo "\nNouvelle conversation démarrée (historique réinitialisé).\n\n";
        continue;
    }

    if (strtolower($prompt) === '/historique') {
        echo "\nHistorique de la conversation :\n";
        foreach ($historique as $message) {

            echo "{$message['role']} > {$message['parts'][0]['text']}\n";
        }
        echo "\n";
        continue;
    }

    if (strtolower($prompt) === '/token') {
        $tokenCount = 0;
        foreach ($historique as $message) {
            foreach ($message['parts'] as $part) {
                $tokenCount += str_word_count($part['text']);
            }
        }
        echo "\nNombre de tokens utilisés dans la conversation : {$tokenCount}\n\n";
        continue;
    }

    try {
        $response = interrogerGemini($prompt, $historique);
        $historique[] = [
            'role' => 'user',
            'parts' => [
                ['text' => $prompt]
            ]
        ];
        if (count($historique) > 10) {
           
            array_shift($historique);
        }
        $historique[] = [
            'role' => 'model',
            'parts' => [
                ['text' => $response]
            ]
        ];
        if (count($historique) > 10) {
           
            array_shift($historique);
        }
        
        echo "\nGemini > " . $response . "\n\n";
    } catch (Throwable $e) {
        echo "Erreur : " . $e->getMessage() . "\n\n";
    }
}

