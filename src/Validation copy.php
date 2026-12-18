<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Contrôles R1 à R4, dans cet ordre. Le premier refus est renvoyé seul.
 */
final class Validation
{
    /**
     * @param array<string,string> $saisie client, menu, couverts, date_debut, date_fin, date_jour
     * @return array{erreur: ?string, couverts?: int, debut?: \DateTime, fin?: \DateTime, jours?: int, ecart?: int}
     */
    public static function controler(PDO $pdo, array $saisie): array
    {
        // R1 : saisies correctes
        $client = trim($saisie['client']);
        $longueur = mb_strlen($client);
        if ($longueur < 1 || $longueur > 40) {
            return ['erreur' => 'R1 : le nom du client doit compter de 1 à 40 caractères.'];
        }

        $texteCouverts = trim($saisie['couverts']);
        if (!preg_match('/^\d{1,3}$/', $texteCouverts) || (int) $texteCouverts < 1 || (int) $texteCouverts > 50) {
            return ['erreur' => 'R1 : le nombre de couverts par jour doit être un entier de 1 à 50.'];
        }
        $couverts = (int) $texteCouverts;

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $saisie['menu']]);
        if ((int) $stmt->fetchColumn() === 0) {
            return ['erreur' => 'R1 : ce menu n\'existe pas.'];
        }

        // R2 : dates correctes
        $dateJour = Dates::lire(trim($saisie['date_jour']));
        $debut = Dates::lire(trim($saisie['date_debut']));
        $fin = Dates::lire(trim($saisie['date_fin']));
        if ($dateJour === null) {
            return ['erreur' => 'R2 : la date du jour doit être au format AAAA-MM-JJ et exister.'];
        }
        if ($debut === null || $fin === null) {
            return ['erreur' => 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.'];
        }
        if ($fin < $debut) {
            return ['erreur' => 'R2 : la date de fin ne peut pas être avant la date de début.'];
        }
        $jours = Dates::ecart($debut, $fin) + 1;
        if ($jours > 5) {
            return ['erreur' => "R2 : la durée est de $jours jours, le maximum est de 5 jours."];
        }

        // R3 : délai de préparation d'au moins 2 jours
        $ecart = Dates::ecart($dateJour, $debut);
        if ($ecart < 2) {
            return ['erreur' => 'R3 : le premier jour doit tomber au moins 2 jours après la date du jour.'];
        }

        // R4 : disponibilité
        $complet = Disponibilite::premierJourComplet($pdo, $debut, $fin, $couverts);
        if ($complet !== null) {
            return ['erreur' => "R4 : plus assez de places le $complet (maximum " . Disponibilite::CAPACITE_JOUR . ' couverts par jour).'];
        }

        // B1 (bonus) : pas de chevauchement pour un même client (réservations confirmées, nom sans tenir compte de la casse)
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM reservations
             WHERE statut = 'confirmee' AND LOWER(client) = LOWER(:client)
               AND date_debut <= :fin AND date_fin >= :debut"
        );
        $stmt->execute([':client' => $client, ':debut' => $debut->format('Y-m-d'), ':fin' => $fin->format('Y-m-d')]);
        if ((int) $stmt->fetchColumn() > 0) {
            return ['erreur' => 'B1 : ce client a déjà une réservation confirmée qui chevauche cette période.'];
        }

        return ['erreur' => null, 'couverts' => $couverts, 'debut' => $debut, 'fin' => $fin, 'jours' => $jours, 'ecart' => $ecart];
    }
}
