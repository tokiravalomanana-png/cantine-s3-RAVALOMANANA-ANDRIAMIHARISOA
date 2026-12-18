<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Annulation;
use App\Database;
use App\Prix;
use App\Validation;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

/** Réaffiche la page avec un message (mêmes variables que GET /). */
function afficher(string $message, string $type, array $saisie, string $dateJour): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

// T1 + T2 + T3 + T5 : réservation (R1 à R7).
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();
    $saisie = [];
    foreach (['client', 'menu', 'couverts', 'date_debut', 'date_fin', 'date_jour'] as $champ) {
        $saisie[$champ] = (string) ($donnees[$champ] ?? '');
    }
    $dateJour = $saisie['date_jour'];

    $pdo = Database::connexion();
    $res = Validation::controler($pdo, $saisie);
    if ($res['erreur'] !== null) {
        afficher($res['erreur'], 'erreur', $saisie, $dateJour);
        return;
    }

    $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $stmt->execute([':code' => $saisie['menu']]);
    $montant = Prix::calculer((int) $stmt->fetchColumn(), $res['couverts'], $res['jours'], $res['ecart']);

    $ins = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour)"
    );
    $ins->execute([
        ':client' => trim($saisie['client']),
        ':menu' => $saisie['menu'],
        ':couverts' => $res['couverts'],
        ':debut' => $res['debut']->format('Y-m-d'),
        ':fin' => $res['fin']->format('Y-m-d'),
        ':montant' => $montant,
        ':jour' => trim($dateJour),
    ]);

    afficher(
        'Réservation n° ' . $pdo->lastInsertId() . ' confirmée. Montant : ' . number_format($montant, 0, '', ' ') . ' Ar.',
        'succes',
        [],
        $dateJour
    );
});

// T6 : annulation (R8).
Flight::route('POST /annuler/@id', function (string $id) {
    $dateJour = (string) (Flight::request()->data->getData()['date_jour'] ?? '');
    $res = Annulation::annuler(Database::connexion(), $id, $dateJour);

    if ($res['erreur'] !== null) {
        afficher($res['erreur'], 'erreur', [], $dateJour);
        return;
    }
    afficher(
        "Réservation n° $id annulée. Remboursement : " . number_format($res['remboursement'], 0, '', ' ')
        . " Ar ({$res['pourcentage']} %).",
        'succes',
        [],
        $dateJour
    );
});

Flight::start();
