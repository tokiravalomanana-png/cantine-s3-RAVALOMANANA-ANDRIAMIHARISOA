<?php

declare(strict_types=1);

namespace App;

use PDO;

/** R8 : annulation avec remboursement. */
final class Annulation
{
    public static function pourcentage(int $ecart): int
    {
        if ($ecart >= 7) {
            return 100;
        }
        if ($ecart >= 3) {
            return 50;
        }

        return 0;
    }

    /** @return array{erreur: ?string, remboursement?: int, pourcentage?: int} */
    public static function annuler(PDO $pdo, string $id, string $dateJourTexte): array
    {
        $dateJour = Dates::lire(trim($dateJourTexte));
        if ($dateJour === null) {
            return ['erreur' => 'R8 : la date du jour doit être au format AAAA-MM-JJ et exister.'];
        }

        $ligne = false;
        if (preg_match('/^\d{1,9}$/', $id)) {
            $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
            $stmt->execute([':id' => (int) $id]);
            $ligne = $stmt->fetch();
        }
        if ($ligne === false) {
            return ['erreur' => "R8 : la réservation n° $id n'existe pas."];
        }
        if ($ligne['statut'] === 'annulee') {
            return ['erreur' => "R8 : la réservation n° $id est déjà annulée."];
        }

        $debut = Dates::lire($ligne['date_debut']);
        $ecart = Dates::ecart($dateJour, $debut);
        if ($ecart < 0) {
            return ['erreur' => "R8 : la réservation n° $id a déjà commencé, elle ne peut plus être annulée."];
        }

        $pct = self::pourcentage($ecart);
        $remboursement = intdiv((int) $ligne['montant'] * $pct, 100);

        $maj = $pdo->prepare(
            "UPDATE reservations SET statut = 'annulee', date_annulation = :d, remboursement = :r WHERE id = :id"
        );
        $maj->execute([':d' => $dateJour->format('Y-m-d'), ':r' => $remboursement, ':id' => (int) $ligne['id']]);

        return ['erreur' => null, 'remboursement' => $remboursement, 'pourcentage' => $pct];
    }
}
