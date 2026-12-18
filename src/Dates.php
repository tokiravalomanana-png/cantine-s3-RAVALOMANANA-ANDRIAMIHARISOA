<?php

declare(strict_types=1);

namespace App;

use DateTime;

/**
 * Outils de dates. Aucune lecture de l'horloge : la date du jour est toujours passée en paramètre.
 */
final class Dates
{
    /** Renvoie la date si elle est au format AAAA-MM-JJ et existe vraiment, sinon null. */
    public static function lire(string $texte): ?DateTime
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $texte)) {
            return null;
        }
        $d = DateTime::createFromFormat('!Y-m-d', $texte);

        return ($d !== false && $d->format('Y-m-d') === $texte) ? $d : null;
    }

    /** Nombre de jours de $a à $b (négatif si $b est avant $a). */
    public static function ecart(DateTime $a, DateTime $b): int
    {
        return (int) $a->diff($b)->format('%r%a');
    }
}
