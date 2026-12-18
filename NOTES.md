# Notes du binôme

**Binôme :** RAZAFIMANANTSOA Rojovola Salomon et RAKOTONDRAMANANA Andriantsoa Iantran'ny Avo
**Groupe / classe :** P18 B , S5

## Répartition du travail

| Niveau | Personne A | Personne B |
| ------ | ---------- | ---------- |
| 1      |            |            |
| 2      |            |            |
| 3      |            |            |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
| --- | -------- | ---------- | --------------- | ----------------- |
| 1   |          |            |                 |                   |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
| ---------------------- | ----------------- | ------------ |
|                        |                   |              |

## Réponses aux questions
1. Deux segments se chevauchent ssi le début du premier est **strictement avant** la fin du deuxième **et** le début du deuxième est **strictement avant** la fin du premier. Avec `<=` à la place de `<`, un départ le jour J et une arrivée le jour J seraient comptés comme conflictuels (piège de l'annexe).

2. Le client qui part libère le bungalow le matin ; le suivant arrive l'après-midi, il n'y a pas de nuit commune. Exemple de la vie réelle : un locataire rend les clés à 10 h, le suivant prend possession à 15 h le même jour.


## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
