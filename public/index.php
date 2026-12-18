<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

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

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
Flight::route('POST /reserver', function() {
    $pdo = Database::connexion();

    $saisie = [
        'client' => (string) Flight::request()->data->client,
        'menu' => (string) Flight::request()->data->menu,
        'couverts' => (string) Flight::request()->data->couverts,
        'date_debut' => (string) Flight::request()->data->date_debut,
        'date_fin' => (string) Flight::request()->data->date_fin,
        'date_jour' => (string) Flight::request()->data->date_jour,
    ];

    $longueur = mb_strlen(trim($saisie['client']));
    if ($longueur < 1 || $longueur > 40) {
        Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => 'R1: Le nom du client doit contenir entre 1 et 40 caracteres.',
        'type' => 'erreur',
        'saisie' => $saisie,
        'dateJour' => $saisie['date_jour'],
    ]);
    return;
    }

    $couvert_entier = ctype_digit($saisie['couverts']) && (int) $saisie['couverts'] >= 1 && (int) $saisie['couverts'];
    if (!$couvert_entier) {
        Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus'        => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message'      => 'R1 : les couverts doivent être un entier de 1 à 50.',
        'type'         => 'erreur',
        'saisie'       => $saisie,
        'dateJour'     => $saisie['date_jour'],
    ]);
    return;
    }

    $date_debut = DateTime::createFromFormat('Y-m-d', $saisie['date_debut']);
    $date_fin = DateTime::createFromFormat('Y-m-d', $saisie['date_fin']);
    $date_jour = DateTime::createFromFormat('Y-m-d', $saisie['date_jour']);
    $messageR2 = null;

    if ($date_debut === false || $date_debut->format('Y-m-d') !== $saisie['date_debut']
        || $date_fin === false || $date_fin->format('Y-m-d') !== $saisie['date_fin']) {
        $messageR2 = 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
    } elseif ($date_fin < $date_debut) {
        $messageR2 = 'R2 : la date de fin ne peut pas être avant la date de début.';
    } elseif ($date_debut->diff($date_fin)->days + 1 > 5) {
        $messageR2 = 'R2 : la durée est de 5 jours au plus.';
    }

    if ($messageR2 !==  null) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus'        => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message'      => $messageR2,
            'type'         => 'erreur',
            'saisie'       => $saisie,
            'dateJour'     => $saisie['date_jour'],
        ]);
        return;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation) 
        VALUES (?, ?, ?, ?, ?, 0, 'confirmee', ?)"
    );

    $stmt->execute([
        $saisie['client'],
        $saisie['menu'],
        $saisie['couverts'],
        $saisie['date_debut'],
        $saisie['date_fin'],
        $saisie['date_jour']
    ]);

        Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => 'Reservation enregistree avec succes.',
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => $saisie['date_jour'],
    ]);   
});

Flight::start();
