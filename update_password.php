<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$user_id = $_SESSION['user_id'];
$current_password = $_POST['current_password'];
$new_password = $_POST['new_password'];
$confirm_password = $_POST['confirm_password'];

// Vérifier les mots de passe
if ($new_password !== $confirm_password) {
    echo json_encode(['success' => false, 'message' => 'Les mots de passe ne correspondent pas']);
    exit();
}

if (strlen($new_password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Le mot de passe doit contenir au moins 6 caractères']);
    exit();
}

// Vérifier le mot de passe actuel
$sql = "SELECT mot_de_passe FROM utilisateur WHERE id_utilisateur = $user_id";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);

if (!password_verify($current_password, $user['mot_de_passe'])) {
    echo json_encode(['success' => false, 'message' => 'Mot de passe actuel incorrect']);
    exit();
}

// Mettre à jour le mot de passe
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
$update_sql = "UPDATE utilisateur SET mot_de_passe = '$hashed_password' WHERE id_utilisateur = $user_id";

if (mysqli_query($conn, $update_sql)) {
    echo json_encode(['success' => true, 'message' => 'Mot de passe changé avec succès']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . mysqli_error($conn)]);
}
?>