<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

/** R4 : disponibilité de la cuisine. */
final class Disponibilite
{
    public const CAPACITE_JOUR = 120;

    /** Couverts déjà réservés un jour donné (réservations confirmées uniquement : les annulées ne comptent pas). */
    public static function couvertsReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0) FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour"
        );
        $stmt->execute([':jour' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    /** Premier jour en dépassement, ou null si tous les jours passent. */
    public static function premierJourComplet(PDO $pdo, DateTime $debut, DateTime $fin, int $couverts): ?string
    {
        for ($j = clone $debut; $j <= $fin; $j->modify('+1 day')) {
            $jour = $j->format('Y-m-d');
            if (self::couvertsReserves($pdo, $jour) + $couverts > self::CAPACITE_JOUR) {
                return $jour;
            }
        }

        return null;
    }
}
