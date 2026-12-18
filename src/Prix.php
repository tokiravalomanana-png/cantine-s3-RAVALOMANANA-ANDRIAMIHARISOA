<?php

declare(strict_types=1);

namespace App;

/** R5, R6, R7 : calcul du montant, en Ariary entiers. Ordre : base, majoration, remise, arrondi. */
final class Prix
{
    public static function calculer(int $prixCouvert, int $couverts, int $jours, int $ecart): int
    {
        $repas = $couverts * $jours;

        // R5 : base + majoration express (écart de 2 à 4 jours)
        $montant = $repas * $prixCouvert;
        if ($ecart >= 2 && $ecart <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        // R6 : remise grand groupe
        if ($repas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        // R7 : centaine supérieure
        return intdiv($montant + 99, 100) * 100;
    }
}
