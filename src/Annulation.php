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
        // R13 : arrivée hors haute saison (R14 doublera les seuils si haute saison)
        if ($joursAvant >= 14) {
            return 0;
        }
        if ($joursAvant >= 7) {
            return 30;
        }
        if ($joursAvant >= 2) {
            return 70;
        }
        return 100; // 0, 1, ou arrivée dépassée (joursAvant négatif)
    }
}