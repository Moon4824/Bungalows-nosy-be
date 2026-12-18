-- Bonus B : la base se défend elle-même
-- Déclencheur SQLite : refuse l'insertion d'une réservation CONFIRMEE
-- qui chevauche une autre réservation CONFIRMEE sur le même bungalow.
-- Message d'erreur : CHEVAUCHEMENT

DROP TRIGGER IF EXISTS refus_chevauchement_reservation;

CREATE TRIGGER refus_chevauchement_reservation
BEFORE INSERT ON reservation
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT')
    WHERE EXISTS (
        SELECT 1
        FROM reservation r
        WHERE r.id_bungalow = NEW.id_bungalow
          AND r.statut = 'CONFIRMEE'
          AND r.arrivee < NEW.depart
          AND NEW.arrivee < r.depart
    );
END;

-- Démonstration (à exécuter sur une base neuve) :
--   rm -f data/bungalows.sqlite && php -r "require 'vendor/autoload.php'; Bungalows\Base::ouvrir();"
--   sqlite3 data/bungalows.sqlite < bonus-declencheur.sql
--
-- Le 1er INSERT passe, le 2e est refusé par le déclencheur.

INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
VALUES (2, 'Client A', 'a@exemple.mg', '2027-04-10', '2027-04-13', 2, 0, 'CONFIRMEE', 540000, 12000, 162000, '2026-12-18');

INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
VALUES (2, 'Client B', 'b@exemple.mg', '2027-04-10', '2027-04-13', 2, 0, 'CONFIRMEE', 540000, 12000, 162000, '2026-12-18');
