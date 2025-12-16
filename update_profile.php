<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$user_id = $_SESSION['user_id'];
$nom_complet = mysqli_real_escape_string($conn, $_POST['nom_complet']);
$telephone = mysqli_real_escape_string($conn, $_POST['telephone']);

$sql = "UPDATE utilisateur SET nom_complet = '$nom_complet', telephone = '$telephone' WHERE id_utilisateur = $user_id";

if (mysqli_query($conn, $sql)) {
    $_SESSION['user_name'] = $nom_complet;
    $_SESSION['user_phone'] = $telephone;
    echo json_encode(['success' => true, 'message' => 'Profil mis à jour avec succès']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . mysqli_error($conn)]);
}
?>