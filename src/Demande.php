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
        // ---------- R1 : vraies dates, passé, ordre ----------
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

        // ---------- R4 : durée max et adulte ----------
        // Dates::ecartJours() est sûr ici : R1 a déjà écarté les dates invalides.
        $maxjours = 30;
        if (Dates::ecartJours($d['arrivee'], $d['depart']) > $maxjours) {
            $erreurs[] = 'Le séjour ne peut pas dépasser 30 nuits.';
        }
        if ((int) $d['adultes'] < 1) {
            $erreurs[] = 'Au moins un adulte est nécessaire.';
        }

        // ---------- R3 : bungalow existant + capacité ----------
        $q = $db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $q->execute(['id' => (int) $d['id_bungalow']]);
        $capacite = $q->fetchColumn();

        if ($capacite === false) {
            $erreurs[] = 'Numéro de bungalow inexistant.';
        } else {
            $places = (int) $d['adultes'] + intdiv((int) $d['enfants'] + 1, 2);

            if ($places > (int) $capacite) {
                $erreurs[] = "Capacité dépassée : $places places demandées pour $capacite places.";
            }
        }

        return $erreurs;
    }
}