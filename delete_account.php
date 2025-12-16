<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Supprimer les réservations de l'utilisateur d'abord
$delete_reservations = "DELETE FROM reservation WHERE email = '{$_SESSION['user_email']}'";
mysqli_query($conn, $delete_reservations);

// Supprimer l'utilisateur
$delete_user = "DELETE FROM utilisateur WHERE id_utilisateur = $user_id";

if (mysqli_query($conn, $delete_user)) {
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Compte supprimé avec succès']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . mysqli_error($conn)]);
}
?>