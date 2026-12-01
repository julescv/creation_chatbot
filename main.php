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
$climate->out("  - <yellow>/context</yellow> : afficher la taille actuelle du contexte\n");

$historique = [];
$tailleContexte = 0;
$nomModele = null;
$limiteContexte = null;

try {
    $metadonnees = recupererMetadonneesModele();
    $nomModele = $metadonnees['nom_modele'];
    $limiteContexte = $metadonnees['limite_contexte'];
} catch (Throwable $e) {
    $climate->yellow(
        "\nAvertissement : limite du modèle indisponible - "
        . $e->getMessage()
        . "\n"
    );
}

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

    switch (strtolower($prompt)) {
        case '/quitter':
            $climate->red("\nAu revoir !\n");
            exit(0);
        case '/nouveau':
            $historique = [];
            $tailleContexte = 0;
            $climate->green("\nNouvelle conversation démarrée (historique réinitialisé).\n\n");
            continue 2;
        case '/context':
            $messages = count($historique);
            $echanges = intdiv($messages, 2);
            $titre = $nomModele !== null ? " ($nomModele)" : '';

            $climate->blue("\nContexte actuel$titre :");
            $resume = $echanges === 0
                ? 'aucun échange'
                : $echanges . ($echanges === 1 ? ' échange' : ' échanges');
            $climate->out("  - Messages dans l'historique : $messages ($resume)");

            if ($limiteContexte !== null) {
                $pourcentage = $limiteContexte > 0
                    ? ($tailleContexte / $limiteContexte) * 100
                    : 0;

                $pourcentageAffiche = $tailleContexte > 0
                    && $pourcentage > 0
                    && $pourcentage < 0.01
                    ? '< 0,01 %'
                    : number_format($pourcentage, 2, ',', ' ') . ' %';

                $tailleTexte = number_format($tailleContexte, 0, ',', ' ');
                $limiteTexte = number_format($limiteContexte, 0, ',', ' ');
                $climate->out(
                    "  - Taille du contexte         : $tailleTexte / "
                    . "$limiteTexte tokens ($pourcentageAffiche)"
                );
            } else {
                $tailleTexte = number_format($tailleContexte, 0, ',', ' ');
                $libelle = $tailleContexte === 1 ? 'token' : 'tokens';
                $climate->out(
                    "  - Taille du contexte         : $tailleTexte $libelle"
                );
            }
            continue 2;
        case '/historique':
            $progress = $climate->progress()->total(100);

            for ($i = 0; $i <= 100; $i++) {
                $progress->current($i);
                usleep(15000);
            }

            $climate->blue("\nHistorique de la conversation :\n\n");
            foreach ($historique as $message) {
                $climate->Magenta("{$message['role']} > {$message['parts'][0]['text']}\n");
            }
            echo "\n";
            continue 2;
        case '/token':
            $tokenCount = 0;
            foreach ($historique as $message) {
                foreach ($message['parts'] as $part) {
                    $tokenCount += str_word_count($part['text']);
                }
            }

            $progress = $climate->progress()->total(100);

            for ($i = 0; $i <= 100; $i++) {
                $progress->current($i);
                usleep(min($tokenCount * 50, 20000));
            }

            $climate->yellow("\nNombre de tokens utilisés dans la conversation : {$tokenCount}");
            continue 2;
    }

    
    try {
        $response = interrogerGemini($prompt, $historique);
        $historique[] = [
            'role' => 'user',
            'parts' => [
                ['text' => $prompt]
            ]
        ];
        $historique[] = [
            'role' => 'model',
            'parts' => [
                ['text' => $response['texte']]
            ]
        ];
        $tailleContexte =
            $response['entree'] + $response['sortie'];

        $climate->out("\n<light_blue>Gemini</light_blue> > " . $response['texte']);
    } catch (Throwable $e) {
        $climate->red("Erreur : " . $e->getMessage() . "\n\n");
    }
}

