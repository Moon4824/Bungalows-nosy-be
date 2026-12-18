<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Devis
{
    /**
     * Calcule le devis pour une demande.
     *
     * @return array{erreurs?:string[], lignes?:array<int,array{0:string,1:int|string}>, detail?:array<int,array{0:string,1:int}>, reservable?:bool, net?:int, taxe?:int, acompte?:int}
     */
    public function calculer(PDO $db, array $d, string $jour): array
    {
        $erreurs = (new Demande())->valid($db, $d, $jour);
        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'reservable' => false];
        }

        $bungalow = $this->chargerBungalow($db, (int) $d['id_bungalow']);
        if ($bungalow === null) {
            return ['erreurs' => ['Bungalow inexistant.'], 'reservable' => false];
        }

        $nuits = Dates::nuits($d['arrivee'], $d['depart']);
        $nbNuits = count($nuits);

        $erreursSejour = [];
        $minimum = Sejour::minimumNuits($nuits);
        if ($nbNuits < $minimum) {
            $erreursSejour[] = 'Séjour trop court : ' . $minimum . ' nuits minimum pour cette période.';
        }
        if (!Disponibilite::estLibre($db, (int) $d['id_bungalow'], $d['arrivee'], $d['depart'])) {
            $erreursSejour[] = 'Le bungalow est indisponible sur les dates demandées.';
        }
        if ($erreursSejour !== []) {
            return ['erreurs' => $erreursSejour, 'reservable' => false];
        }

        $sousTotal = 0;
        $detail = [];
        $hauteSaison = false;
        $prixBase = (int) $bungalow['prix_base'];

        foreach ($nuits as $nuit) {
            $prix = Tarif::prixNuit($nuit, $prixBase);
            $sousTotal += $prix;
            $detail[] = [$nuit, $prix];
            if (Tarif::saison($nuit) === 150) {
                $hauteSaison = true;
            }
        }

        $nbTermines = Remise::compterTermines($db, (string) $d['email'], $jour);
        $pct = Remise::pourcentage($nbNuits, $nbTermines, $hauteSaison);
        $typeRemise = Remise::type($nbNuits, $nbTermines, $hauteSaison);
        $remise = Remise::montant($sousTotal, $pct);
        $net = $sousTotal - $remise;
        $taxe = Taxe::calculer($nbNuits, (int) $d['adultes']);
        $total = $net + $taxe;
        $acompte = Acompte::calculer($net, $jour, $d['arrivee']);

        $libelleRemise = 'Remise';
        if ($pct > 0) {
            $libelleRemise = 'Remise (' . $pct . ' %, ' . $typeRemise . ')';
        }

        $lignes = [
            ['Nombre de nuits', (string) $nbNuits],
            ['Sous-total', $sousTotal],
            [$libelleRemise, $remise],
            ['Net', $net],
            ['Taxe de séjour', $taxe],
            ['Total', $total],
            ['Acompte à verser', $acompte],
        ];

        return [
            'erreurs' => [],
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => true,
            'net' => $net,
            'taxe' => $taxe,
            'acompte' => $acompte,
        ];
    }

    /**
     * @return array<string,mixed>|null
     */
    private function chargerBungalow(PDO $db, int $idBungalow): ?array
    {
        $stmt = $db->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => $idBungalow]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
}
