<?php

declare (strict_types = 1);

require_once __DIR__ . '/gemini.php';
require_once __DIR__ . "/vendor/autoload.php";

$climate = new \League\CLImate\CLImate;



$climate->blue("====================================\n");
$climate->blue("      CHATBOT GEMINI EN PHP\n");
$climate->blue("====================================\n");
$climate->blue("Commandes disponibles :\n");
$climate->out("  - <green>/nouveau</green> : démarrer une nouvelle conversation\n");
$climate->out("  - <red>/quitter</red> : terminer le programme\n");
$climate->out("  - <blue>/historique</blue> : afficher l'historique de la conversation\n");
$climate->out("  - <yellow>/token</yellow> : afficher le nombre de tokens utilisés dans la conversation\n");

/** @var array<int, array{role: string, parts: array<int, array{text: string}>}> $historique */
$historique = [];

while (true) {
    $climate->inline("\n<light_blue>Vous</light_blue> > ");
    $saisie = readline();

    if ($saisie === false) {
        echo "\nAu revoir !\n";
        break;
    }

    $prompt = trim($saisie);

    if ($prompt === '') {
        continue;
    }

    if (strtolower($prompt) === 'quitter') {
        $climate->red("\nAu revoir !\n");
        break;
    }

    if (strtolower($prompt) === '/nouveau') {
        $historique = [];
        $climate->green("\nNouvelle conversation démarrée (historique réinitialisé).\n\n");
        continue;
    }

    if (strtolower($prompt) === '/historique') {
        $progress = $climate->progress()->total(100);

        for ($i = 0; $i <= 100; $i++) {
        $progress->current($i);

        // Simulate something happening
        usleep(15000);
        }

        $climate->blue("\nHistorique de la conversation :\n\n");
        foreach ($historique as $message) {

            $climate->Magenta("{$message['role']} > {$message['parts'][0]['text']}\n");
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

        $progress = $climate->progress()->total(100);

        for ($i = 0; $i <= 100; $i++) {
        $progress->current($i);

        // Simulate something happening
        usleep(min($tokenCount * 50, 20000));
        }

        $climate->yellow("\nNombre de tokens utilisés dans la conversation : {$tokenCount}");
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
        
        $climate->out("\n<light_blue>Gemini</light_blue> > " . $response);
    } catch (Throwable $e) {
        $climate->red("Erreur : " . $e->getMessage() . "\n\n");
    }
}

