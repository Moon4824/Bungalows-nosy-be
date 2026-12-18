<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Demande
{
    /**
     * @param PDO    $db   connexion SQLite (fournie par Base::ouvrir())
     * @param array  $d    champs du formulaire
     * @param string $jour date du jour simulée, AAAA-MM-JJ
     * @return string[]    liste des refus ; [] si tout est bon
     */
    public function valid(PDO $db, array $d, string $jour): array
    {
        // ---------- R1 (déjà écrit) ----------
        $arrivee = Dates::lire($d['arrivee']);
        $depart  = Dates::lire($d['depart']);

        if ($arrivee === null || $depart === null) {
            return ['Les deux dates doivent être de vraies dates au format AAAA-MM-JJ.'];
        }

        $erreurs = [];

        if ($d['arrivee'] < $jour) {
            $erreurs[] = "La date d'arrivée ne peut pas être dans le passé.";
        }
        if ($d['depart'] <= $d['arrivee']) {
            $erreurs[] = 'La date de départ doit être postérieure à la date d\'arrivée.';
        }

        // ---------- R3 : bungalow existant + capacité ----------
        $q = $db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $q->execute(['id' => (int) $d['id_bungalow']]);
        $capacite = $q->fetchColumn();

        if ($capacite === false) {
            $erreurs[] = 'Numéro de bungalow inexistant.';
        } else {
            // ceil(enfants / 2) en entiers : 2 enfants = 1 place
            $places = (int) $d['adultes'] + intdiv((int) $d['enfants'] + 1, 2);

            if ($places > (int) $capacite) {
                $erreurs[] = "Capacité dépassée : $places places demandées pour $capacite places.";
            }
        }

        return $erreurs;
    }
}