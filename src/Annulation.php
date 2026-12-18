<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Annulation
{
    /**
     * @return array{ok:bool, message:string, penalite?:int, remboursement?:int, reste_du?:int}
     */
    public static function appliquer(PDO $db, int $idReservation, string $jour): array
    {
        $stmt = $db->prepare('SELECT * FROM reservation WHERE id = :id');
        $stmt->execute(['id' => $idReservation]);
        $reservation = $stmt->fetch();

        if ($reservation === false) {
            return ['ok' => false, 'message' => 'Réservation inconnue.'];
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return ['ok' => false, 'message' => 'Réservation déjà annulée.'];
        }
        if ($jour >= $reservation['depart']) {
            return ['ok' => false, 'message' => 'Annulation impossible : séjour terminé.'];
        }

        $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
        $pct = self::pourcentagePenalite($joursAvant, $reservation['arrivee']); // R14 modifiera ici

        $net = (int) $reservation['net'];
        $verse = (int) $reservation['verse'];
        $penalite = intdiv($net * $pct + 50, 100);
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        $upd = $db->prepare("UPDATE reservation
            SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :jour
            WHERE id = :id AND statut = 'CONFIRMEE'");
        $upd->execute([
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'jour' => $jour,
            'id' => $idReservation,
        ]);

        return [
            'ok' => true,
            'message' => 'Réservation annulée.',
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }

    private static function pourcentagePenalite(int $joursAvant, string $arrivee): int
    {
        $hauteSaison = Tarif::saison($arrivee) === 150;

        $seuilSansPenalite = 14;
        $seuilPenalite30 = 7;
        $seuilPenalite70 = 2;

        if ($hauteSaison) {
            $seuilSansPenalite = 28;
            $seuilPenalite30 = 14;
            $seuilPenalite70 = 4;
        }

        $pctSansPenalite = 0;
        $pct_n1 = 30;
        $pct_n2 = 70;
        $pct1_nMax = 100;

        if ($joursAvant >= $seuilSansPenalite) { return $pctSansPenalite; }
        if ($joursAvant >= $seuilPenalite30)   { return $pct_n1; }
        if ($joursAvant >= $seuilPenalite70)   { return $pct_n2; }
        return $pct1_nMax;
    }
}