<?php
declare(strict_types=1);

namespace Bungalows;

final class Demande
{
    /**
     * Vérifie la demande (R1 pour l'instant).
     *
     * @param array  $d    les champs renvoyés par demande() dans index.php
     * @param string $jour date du jour SIMULÉE, au format AAAA-MM-JJ
     * @return string[]    liste des refus ; [] si tout est bon
     */
    public function valid(array $d, string $jour): array
    {
        // 1) Dates::lire() renvoie null si la date n'existe pas (ex. 2027-02-30).
        $arrivee = Dates::lire($d['arrivee']);
        $depart  = Dates::lire($d['depart']);

        // 2) Date invalide : UN seul refus, et on s'arrête immédiatement.
        if ($arrivee === null || $depart === null) {
            return ['Les deux dates doivent être de vraies dates au format AAAA-MM-JJ.'];
        }

        $erreurs = [];

        // 3) Arrivée pas avant le jour choisi. "Le jour même" est autorisé :
        //    on utilise < et non <=.
        if ($d['arrivee'] < $jour) {
            $erreurs[] = "La date d'arrivée ne peut pas être dans le passé.";
        }

        // 4) Départ STRICTEMENT après l'arrivée : encore <, pas <=.
        if ($d['depart'] <= $d['arrivee']) {
            $erreurs[] = 'La date de départ doit être postérieure à la date d\'arrivée.';
        }

        // R3 (capacité) et R4 (durée / adulte) viendront ici plus tard.

        return $erreurs;
    }
}