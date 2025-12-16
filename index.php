<?php
session_start();
require_once 'config.php';

// Variables pour stocker les erreurs et succès
$errors = [];
$success = '';

// Traitement de l'inscription
if (isset($_POST['register'])) {
    $nom_complet = mysqli_real_escape_string($conn, $_POST['nom_complet']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $telephone = mysqli_real_escape_string($conn, $_POST['telephone']);
    
    // Validation
    if (empty($nom_complet) || empty($email) || empty($password) || empty($telephone)) {
        $errors[] = "Tous les champs sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format d'email invalide.";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        // Vérifier si l'email existe déjà
        $check_email = "SELECT * FROM utilisateur WHERE email = '$email'";
        $result = mysqli_query($conn, $check_email);
        
        if (mysqli_num_rows($result) > 0) {
            $errors[] = "Cet email est déjà utilisé.";
        } else {
            // Hasher le mot de passe
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insérer le nouvel utilisateur
            $sql = "INSERT INTO utilisateur (nom_complet, email, mot_de_passe, telephone) 
                    VALUES ('$nom_complet', '$email', '$hashed_password', '$telephone')";
            
            if (mysqli_query($conn, $sql)) {
                $_SESSION['user_id'] = mysqli_insert_id($conn);
                $_SESSION['user_name'] = $nom_complet;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_phone'] = $telephone;
                $success = "Inscription réussie ! Vous êtes maintenant connecté.";
                
                // Redirection pour fermer le modal
                echo '<script>setTimeout(function(){ window.location.href = "index.php#booking"; }, 1000);</script>';
            } else {
                $errors[] = "Erreur lors de l'inscription : " . mysqli_error($conn);
            }
        }
    }
}

// Traitement de la connexion
if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $errors[] = "Email et mot de passe requis.";
    } else {
        $sql = "SELECT * FROM utilisateur WHERE email = '$email'";
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            
            if (password_verify($password, $user['mot_de_passe'])) {
                $_SESSION['user_id'] = $user['id_utilisateur'];
                $_SESSION['user_name'] = $user['nom_complet'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['telephone'];
                $success = "Connexion réussie !";
                  header("Location: dashboarduser.php");
    exit();
                // Redirection pour fermer le modal
                echo '<script>setTimeout(function(){ window.location.href = "index.php#booking"; }, 1000);</script>';
            } else {
                $errors[] = "Mot de passe incorrect.";
            }
        } else {
            $errors[] = "Email non trouvé.";
        }
    }
}

// Traitement de la réservation
if (isset($_POST['submit_reservation'])) {
    // Récupérer les données du formulaire
    $nom_utilisateur = mysqli_real_escape_string($conn, $_POST['nom_utilisateur']);
    $num_utilisateur = mysqli_real_escape_string($conn, $_POST['num_utilisateur']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $espace_type = mysqli_real_escape_string($conn, $_POST['espace_type']);
    $espace_detail = mysqli_real_escape_string($conn, $_POST['espace_detail']);
    $Date_Debut = mysqli_real_escape_string($conn, $_POST['Date_Debut']);
    $duree = mysqli_real_escape_string($conn, $_POST['duree']);
    $prix = mysqli_real_escape_string($conn, $_POST['prix']);
    $paiement = mysqli_real_escape_string($conn, $_POST['paiement']);
    $Nbr_Participants = isset($_POST['Nbr_Participants']) ? mysqli_real_escape_string($conn, $_POST['Nbr_Participants']) : '1';
    $commentaire = isset($_POST['commentaire']) ? mysqli_real_escape_string($conn, $_POST['commentaire']) : '';
    
    // Validation
    if (empty($nom_utilisateur) || empty($num_utilisateur) || empty($email) || empty($espace_type) || empty($Date_Debut)) {
        $errors[] = "Veuillez remplir tous les champs obligatoires.";
    } else {
        // Calculer la date de fin
        $date_debut_obj = new DateTime($Date_Debut);
        $date_fin_obj = clone $date_debut_obj;
        $date_fin_obj->modify("+$duree hours");
        $date_fin = $date_fin_obj->format('Y-m-d H:i:s');
        
        // Préparer la requête d'insertion
        $sql = "INSERT INTO reservation (
                    nom_utilisateur, 
                    num_utilisateur, 
                    email, 
                    espace_type, 
                    espace_detail, 
                    Date_Réservation, 
                    Date_Debut, 
                    dureé, 
                    date_created, 
                    commentaire, 
                    Nbr_Participants,
                    paiement, 
                    prix, 
                    Statut
                ) VALUES (
                    '$nom_utilisateur',
                    '$num_utilisateur',
                    '$email',
                    '$espace_type',
                    '$espace_detail',
                    NOW(),
                    '$Date_Debut',
                    '$duree',
                    CURDATE(),
                    '$commentaire',
                    '$Nbr_Participants',
                    '$paiement',
                    '$prix',
                    'confirmée'
                )";
        
        if (mysqli_query($conn, $sql)) {
            $reservation_id = mysqli_insert_id($conn);
            $success = "Réservation confirmée ! Votre numéro de réservation est : #$reservation_id";
            
            // Envoyer un email de confirmation (simulé)
            $to = $email;
            $subject = "Confirmation de réservation #$reservation_id - Nexus Coworking";
            $message = "Bonjour $nom_utilisateur,\n\n";
            $message .= "Votre réservation a été confirmée avec succès.\n";
            $message .= "Détails de la réservation :\n";
            $message .= "- Espace : $espace_type ($espace_detail)\n";
            $message .= "- Date et heure : $Date_Debut\n";
            $message .= "- Durée : $duree heure(s)\n";
            $message .= "- Prix : $prix €\n";
            $message .= "- Mode de paiement : $paiement\n";
            $message .= "\nMerci d'avoir choisi Nexus Coworking !\n";
            $headers = "From: reservations@nexus-coworking.com";
            
            // mail($to, $subject, $message, $headers); // Décommentez pour activer l'envoi d'email
            
            // Réinitialiser les données de réservation
            unset($_SESSION['booking_data']);
            
            // Rediriger vers l'étape de confirmation
            echo '<script>setTimeout(function(){ goToStep(5); }, 500);</script>';
        } else {
            $errors[] = "Erreur lors de la réservation : " . mysqli_error($conn);
        }
    }
}

// Déconnexion
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nexus | Espaces de Coworking Premium</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&amp;display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Iconify -->
    <script src="https://code.iconify.design/3/3.1.0/iconify.min.js"></script>

    <script>
      tailwind.config = {
          darkMode: 'class',
          theme: {
              extend: {
                  fontFamily: {
                      sans: ['Inter', 'sans-serif'],
                  },
                  colors: {
                      brand: {
                          primary: '#4f49ab',
                          light: '#6d67ce',
                          dark: '#36327a',
                          darker: '#242055',
                          surface: '#ffffff',
                      }
                  },
                  boxShadow: {
                      'glow': '0 0 40px -10px rgba(79, 73, 171, 0.4)',
                      'card': '0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.02)',
                      'card-hover': '0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.01)',
                      'inner-light': 'inset 0 1px 0 0 rgba(255, 255, 255, 0.05)',
                  },
                  animation: {
                      'fade-in': 'fadeIn 0.5s ease-out forwards',
                      'fade-in-up': 'fadeInUp 0.5s ease-out forwards',
                      'pulse-slow': 'pulse 4s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                  },
                  keyframes: {
                      fadeIn: {
                          '0%': { opacity: '0' },
                          '100%': { opacity: '1' },
                      },
                      fadeInUp: {
                          '0%': { opacity: '0', transform: 'translateY(10px)' },
                          '100%': { opacity: '1', transform: 'translateY(0)' },
                      }
                  }
              }
          }
      }
    </script>

    <style>
      body {
          font-feature-settings: "cv02", "cv03", "cv04", "cv11";
          -webkit-font-smoothing: antialiased;
      }

      /* Modal States */
      .modal {
          visibility: hidden;
          opacity: 0;
          transition: all 0.2s ease-in-out;
          pointer-events: none;
      }
      .modal.active {
          visibility: visible;
          opacity: 1;
          pointer-events: auto;
      }
      .modal.active .modal-content {
          transform: scale(1);
          opacity: 1;
      }
      .modal-content {
          transform: scale(0.95);
          opacity: 0;
          transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
      }

      /* Booking Wizard Logic */
      .booking-step {
          display: none;
          animation: fadeIn 0.4s ease-out;
      }
      .booking-step.active {
          display: block;
      }

      /* Hero Slider */
      .hero-slide {
          position: absolute;
          inset: 0;
          opacity: 0;
          transition: opacity 1.5s ease-in-out;
          background-size: cover;
          background-position: center;
      }
      .hero-slide.active {
          opacity: 1;
      }

      /* Step Indicators */
      .step.active .step-icon {
          background-color: #4f49ab;
          color: white;
          border-color: #4f49ab;
          box-shadow: 0 0 0 4px rgba(79, 73, 171, 0.1);
      }
      .step.completed .step-icon {
          background-color: #36327a;
          color: white;
          border-color: #36327a;
      }
      .step.active .step-label {
          color: #4f49ab;
          font-weight: 600;
      }

      /* Selection States */
      .service-option.selected,
      .auth-option.selected,
      .payment-option.selected,
      .duration-option.selected {
          border-color: #4f49ab;
          background-color: rgba(79, 73, 171, 0.03);
          box-shadow: 0 0 0 1px #4f49ab inset;
      }
      .dark .service-option.selected,
      .dark .auth-option.selected,
      .dark .payment-option.selected,
      .dark .duration-option.selected {
          background-color: rgba(79, 73, 171, 0.15);
          border-color: #6d67ce;
          box-shadow: 0 0 0 1px #6d67ce inset;
      }

      .service-option.selected .icon-box,
      .auth-option.selected .icon-box,
      .payment-option.selected .icon-box {
          color: #4f49ab;
      }
      .duration-option.selected {
          color: #4f49ab;
          font-weight: 600;
      }
      .dark .service-option.selected .icon-box,
      .dark .auth-option.selected .icon-box,
      .dark .payment-option.selected .icon-box,
      .dark .duration-option.selected {
          color: #818cf8;
      }

      /* Calendar Styles */
      .calendar-day {
          transition: all 0.2s ease;
      }
      .calendar-day:hover:not(.disabled):not(.selected):not(.in-range) {
          background-color: #f1f5f9;
          color: #4f49ab;
      }
      .dark .calendar-day:hover:not(.disabled):not(.selected):not(.in-range) {
          background-color: #1e293b;
          color: #818cf8;
      }
      .calendar-day.selected {
          background-color: #4f49ab;
          color: white;
          box-shadow: 0 4px 6px -1px rgba(79, 73, 171, 0.3);
          z-index: 10;
          position: relative;
      }
      .calendar-day.in-range {
          background-color: rgba(79, 73, 171, 0.1);
          color: #4f49ab;
      }
      .dark .calendar-day.in-range {
          background-color: rgba(79, 73, 171, 0.25);
          color: #a5b4fc;
      }
      .calendar-day.today {
          border: 1px solid #4f49ab;
          color: #4f49ab;
      }
      .calendar-day.disabled {
          color: #cbd5e1;
          cursor: not-allowed;
          background-color: transparent;
      }
      .dark .calendar-day.disabled {
          color: #334155;
      }

      /* Time Slot Styles */
      .time-slot:hover:not(.disabled):not(.selected) {
          border-color: #4f49ab;
          color: #4f49ab;
      }
      .dark .time-slot:hover:not(.disabled):not(.selected) {
          border-color: #6d67ce;
          color: #818cf8;
      }
      .time-slot.selected {
          background-color: #4f49ab;
          color: white;
          border-color: #4f49ab;
      }

      /* Gallery Overlay */
      .gallery-item .overlay {
          opacity: 0;
          transform: translateY(10px);
          transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
          background: linear-gradient(to top, rgba(0,0,0,0.8), rgba(0,0,0,0));
      }
      .gallery-item:hover .overlay {
          opacity: 1;
          transform: translateY(0);
      }
      .gallery-item img {
          transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
      }
      .gallery-item:hover img {
          transform: scale(1.05);
      }

      /* Ambient Background */
      .ambient-light {
          position: fixed;
          top: 0;
          left: 0;
          right: 0;
          height: 100vh;
          pointer-events: none;
          z-index: 0;
          overflow: hidden;
      }
      .blob {
          position: absolute;
          filter: blur(80px);
          opacity: 0.4;
          border-radius: 50%;
      }

      /* Custom Scrollbar */
      ::-webkit-scrollbar { width: 6px; }
      ::-webkit-scrollbar-track { background: transparent; }
      ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
      ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
      .dark ::-webkit-scrollbar-thumb { background: #334155; }
      .dark ::-webkit-scrollbar-thumb:hover { background: #475569; }

      @keyframes fadeIn {
          from { opacity: 0; transform: translateY(5px); }
          to { opacity: 1; transform: translateY(0); }
      }
    </style>
    <style>
      .calendar-day.selected.today { color: white !important; }
      .alert-success { 
          background-color: #d1fae5; 
          border-color: #10b981; 
          color: #065f46; 
          padding: 12px; 
          border-radius: 8px; 
          margin-bottom: 16px;
      }
      .alert-error { 
          background-color: #fee2e2; 
          border-color: #ef4444; 
          color: #991b1b; 
          padding: 12px; 
          border-radius: 8px; 
          margin-bottom: 16px;
      }
    </style>
  </head>
  <body class="text-slate-600 dark:text-slate-400 font-sans selection:bg-brand-primary selection:text-white flex flex-col min-h-screen bg-slate-50 dark:bg-[#020617] transition-colors duration-300 relative">
    <!-- Ambient Background -->
    <div class="ambient-light">
      <div class="blob bg-brand-primary/20 w-96 h-96 top-0 left-0 -translate-x-1/2 -translate-y-1/2"></div>
      <div class="blob bg-brand-light/10 w-[500px] h-[500px] bottom-0 right-0 translate-x-1/3 translate-y-1/3"></div>
    </div>

    <!-- Header -->
    <header id="header" class="fixed top-0 left-0 right-0 z-50 transition-all duration-300 bg-[#4f49ab]/90 dark:bg-[#020617]/80 backdrop-blur-md border-b border-white/10 dark:border-white/5">
      <div class="max-w-7xl mx-auto px-6 h-16 flex items-center justify-between">
        <a href="#" class="flex items-center gap-2 group">
          <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-brand-primary shadow-lg shadow-white/10 group-hover:scale-105 transition-transform">
            <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="18" height="18" viewBox="0 0 24 24" data-icon="lucide:box" data-width="18" data-stroke-width="1.5" class="iconify iconify--lucide">
              <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                <path d="m3.3 7l8.7 5l8.7-5M12 22V12"></path>
              </g>
            </svg>
          </div>
          <span class="text-lg tracking-tight font-semibold text-white group-hover:opacity-90 transition-opacity">
            NEXUS
          </span>
        </a>

        <nav class="hidden md:flex items-center gap-8">
          <a href="#home" class="text-xs font-medium text-white/70 hover:text-white transition-colors">
            Accueil
          </a>
          <a href="#features" class="text-xs font-medium text-white/70 hover:text-white transition-colors">
            Espaces
          </a>
          <a href="#pricing" class="text-xs font-medium text-white/70 hover:text-white transition-colors">
            Tarifs
          </a>
          <a href="#gallery" class="text-xs font-medium text-white/70 hover:text-white transition-colors">
            Galerie
          </a>
          <a href="#contact" class="text-xs font-medium text-white/70 hover:text-white transition-colors">
            Contact
          </a>
        </nav>

        <div class="hidden md:flex items-center gap-4">
          <button id="themeToggle" class="text-white/70 hover:text-white transition-colors mr-2">
            <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="20" height="20" viewBox="0 0 24 24" data-icon="lucide:moon" data-width="20" data-stroke-width="1.5" class="iconify block dark:hidden iconify--lucide">
              <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401"></path>
            </svg>
            <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="20" height="20" viewBox="0 0 24 24" data-icon="lucide:sun" data-width="20" data-stroke-width="1.5" class="iconify hidden dark:block iconify--lucide">
              <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                <circle cx="12" cy="12" r="4"></circle>
                <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
              </g>
            </svg>
          </button>
          
          <?php if(isset($_SESSION['user_id'])): ?>
            <div class="flex items-center gap-3">
              <span class="text-xs font-medium text-white">
                Bienvenue, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
              </span>
              <a href="?logout=true" class="text-xs font-medium text-white hover:text-white/80 transition-colors bg-red-500 hover:bg-red-600 px-3 py-1 rounded">
                Déconnexion
              </a>
            </div>
          <?php else: ?>
            <button id="loginBtn" class="text-xs font-medium text-white hover:text-white/80 transition-colors">
              Connexion
            </button>
            <button id="signupBtn" class="bg-white hover:bg-slate-50 text-brand-primary text-xs font-semibold px-4 py-2 rounded-md transition-all shadow-glow hover:shadow-lg transform hover:-translate-y-0.5">
              S'inscrire
            </button>
          <?php endif; ?>
        </div>

        <div class="flex items-center gap-4 md:hidden">
          <button id="themeToggleMobile" class="text-white/70 hover:text-white transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="20" height="20" viewBox="0 0 24 24" data-icon="lucide:moon" data-width="20" data-stroke-width="1.5" class="iconify block dark:hidden iconify--lucide">
              <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401"></path>
            </svg>
            <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="20" height="20" viewBox="0 0 24 24" data-icon="lucide:sun" data-width="20" data-stroke-width="1.5" class="iconify hidden dark:block iconify--lucide">
              <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                <circle cx="12" cy="12" r="4"></circle>
                <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
              </g>
            </svg>
          </button>
          <button id="mobileToggle" class="text-white p-2">
            <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:menu" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
              <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5h16M4 12h16M4 19h16"></path>
            </svg>
          </button>
        </div>
      </div>
    </header>

    <!-- Mobile Navigation -->
    <div id="nav" class="fixed inset-y-0 right-0 w-full sm:w-80 bg-[#4f49ab] dark:bg-slate-900 z-[60] p-6 shadow-2xl flex flex-col md:hidden transform translate-x-full transition-transform duration-300">
      <div class="flex justify-between items-center mb-8">
        <span class="text-lg font-semibold tracking-tight text-white">
          Menu
        </span>
        <button id="closeNav" class="text-white/70 hover:text-white">
          <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:x" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
            <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 6L6 18M6 6l12 12"></path>
          </svg>
        </button>
      </div>
      <ul class="space-y-6">
        <li>
          <a href="#home" class="text-lg font-medium text-white block">
            Accueil
          </a>
        </li>
        <li>
          <a href="#features" class="text-lg font-medium text-white block">
            Espaces
          </a>
        </li>
        <li>
          <a href="#pricing" class="text-lg font-medium text-white block">
            Tarifs
          </a>
        </li>
        <li>
          <a href="#booking" class="text-lg font-medium text-white block">
            Réserver
          </a>
        </li>
        <li>
          <a href="#contact" class="text-lg font-medium text-white block">
            Contact
          </a>
        </li>
        <?php if(isset($_SESSION['user_id'])): ?>
        <li>
          <a href="?logout=true" class="text-lg font-medium text-white block">
            Déconnexion
          </a>
        </li>
        <?php endif; ?>
      </ul>
    </div>

    <!-- Modals (Login/Signup) -->
    <div id="loginModal" class="modal fixed inset-0 z-[70] flex items-center justify-center p-4 bg-[#242055]/60 dark:bg-black/80 backdrop-blur-sm">
      <div class="modal-content bg-white dark:bg-slate-900 w-full max-w-md rounded-2xl shadow-2xl p-8 relative border border-slate-200 dark:border-slate-800">
        <button class="close-modal absolute top-4 right-4 text-slate-400 hover:text-slate-900 dark:hover:text-white">
          <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="20" height="20" viewBox="0 0 24 24" data-icon="lucide:x" data-width="20" class="iconify iconify--lucide">
            <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 6L6 18M6 6l12 12"></path>
          </svg>
        </button>
        <h3 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-white mb-6 text-center">
          Connexion
        </h3>

        <!-- Affichage des erreurs et succès -->
        <?php if (!empty($errors) && isset($_POST['login'])): ?>
            <div class="alert-error">
                <?php foreach($errors as $error): ?>
                    <p class="text-sm"><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success && isset($_POST['login'])): ?>
            <div class="alert-success">
                <p class="text-sm"><?php echo $success; ?></p>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
          <div class="space-y-4">
            <div>
              <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                Email
              </label>
              <input type="email" name="email" placeholder="votre@email.com" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary outline-none transition-all" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                Mot de passe
              </label>
              <input type="password" name="password" placeholder="Votre mot de passe" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary outline-none transition-all" required>
            </div>
            <button type="submit" name="login" class="w-full py-2.5 bg-brand-primary text-white rounded-lg text-sm font-medium hover:bg-brand-dark transition-colors">
              Se connecter
            </button>
          </div>
        </form>
        
        <div class="mt-4 text-center">
          <p class="text-xs text-slate-500">
            Pas encore de compte ? 
            <a href="#" id="switchToSignup" class="text-brand-primary hover:underline">
              S'inscrire
            </a>
          </p>
        </div>
      </div>
    </div>

    <div id="signupModal" class="modal fixed inset-0 z-[70] flex items-center justify-center p-4 bg-[#242055]/60 dark:bg-black/80 backdrop-blur-sm">
      <div class="modal-content bg-white dark:bg-slate-900 w-full max-w-md rounded-2xl shadow-2xl p-8 relative border border-slate-200 dark:border-slate-800">
        <button class="close-modal absolute top-4 right-4 text-slate-400 hover:text-slate-900 dark:hover:text-white">
          <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="20" height="20" viewBox="0 0 24 24" data-icon="lucide:x" data-width="20" class="iconify iconify--lucide">
            <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 6L6 18M6 6l12 12"></path>
          </svg>
        </button>
        <h3 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-white mb-6 text-center">
          Créer un compte
        </h3>

        <!-- Affichage des erreurs et succès -->
        <?php if (!empty($errors) && isset($_POST['register'])): ?>
            <div class="alert-error">
                <?php foreach($errors as $error): ?>
                    <p class="text-sm"><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success && isset($_POST['register'])): ?>
            <div class="alert-success">
                <p class="text-sm"><?php echo $success; ?></p>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
          <div class="space-y-4">
            <div>
              <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                Nom complet
              </label>
              <input type="text" name="nom_complet" placeholder="Jean Dupont" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary outline-none transition-all" required value="<?php echo isset($_POST['nom_complet']) ? htmlspecialchars($_POST['nom_complet']) : ''; ?>">
            </div>
            
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                  Email
                </label>
                <input type="email" name="email" placeholder="votre@email.com" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary outline-none transition-all" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                  Téléphone
                </label>
                <input type="tel" name="telephone" placeholder="06 12 34 56 78" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary outline-none transition-all" required value="<?php echo isset($_POST['telephone']) ? htmlspecialchars($_POST['telephone']) : ''; ?>">
              </div>
            </div>
            
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                  Mot de passe
                </label>
                <input type="password" name="password" placeholder="Min. 6 caractères" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary outline-none transition-all" required>
              </div>
              <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                  Confirmer
                </label>
                <input type="password" name="confirm_password" placeholder="Répétez le mot de passe" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary outline-none transition-all" required>
              </div>
            </div>
            
            <button type="submit" name="register" class="w-full py-2.5 bg-brand-primary text-white rounded-lg text-sm font-medium hover:bg-brand-dark transition-colors">
              S'inscrire
            </button>
          </div>
        </form>
        
        <div class="mt-4 text-center">
          <p class="text-xs text-slate-500">
            Déjà un compte ? 
            <a href="#" id="switchToLogin" class="text-brand-primary hover:underline">
              Se connecter
            </a>
          </p>
        </div>
      </div>
    </div>

    <main class="flex-grow relative z-10">
      <!-- Hero Section with Slider -->
      <section id="home" class="relative pt-32 pb-40 overflow-hidden bg-[#4f49ab] dark:bg-slate-900">
        <!-- Slider Backgrounds -->
        <div class="absolute inset-0 z-0">
          <div class="hero-slide active" style="background-image: url('https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&amp;fit=crop&amp;w=2000&amp;q=80')"></div>
          <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1593642532400-2682810df593?auto=format&amp;fit=crop&amp;w=2000&amp;q=80')"></div>
          <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1497215728101-856f4ea42174?auto=format&amp;fit=crop&amp;w=2000&amp;q=80')"></div>
          <!-- Dark Overlay for readability -->
          <div class="absolute inset-0 bg-gradient-to-r from-brand-darker/95 via-brand-dark/80 to-brand-primary/40 mix-blend-multiply dark:from-black dark:via-slate-900/90 dark:to-slate-800/60"></div>
          <div class="absolute inset-0 bg-black/20"></div>
        </div>

        <div class="max-w-7xl mx-auto px-6 relative z-10 text-center">
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 shadow-sm mb-8 backdrop-blur-sm animate-fade-in-up">
            <span class="flex h-2 w-2 relative">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
              <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
            </span>
            <span class="text-xs font-medium text-white">
              Nouveaux bureaux à Lyon Part-Dieu
            </span>
          </div>

          <h1 class="text-5xl md:text-7xl font-semibold tracking-tighter text-white mb-6 max-w-4xl mx-auto leading-[1.1] drop-shadow-sm">
            Espaces de travail pour
            <br>
            <span class="text-indigo-200">l'ambition moderne.</span>
          </h1>

          <p class="text-lg md:text-xl text-indigo-100 mb-10 max-w-2xl mx-auto font-light leading-relaxed drop-shadow-sm">
            Une architecture pensée pour la productivité. Une communauté pour
            l'inspiration.
          </p>

          <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <button onclick="document.getElementById('booking').scrollIntoView()" class="h-12 px-8 rounded-lg bg-white text-brand-primary font-semibold hover:bg-indigo-50 transition-all shadow-glow hover:-translate-y-1 w-full sm:w-auto flex items-center justify-center gap-2 group">
              Réserver maintenant
              <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="18" height="18" viewBox="0 0 24 24" data-icon="lucide:arrow-right" data-width="18" data-stroke-width="1.5" class="iconify group-hover:translate-x-1 transition-transform iconify--lucide">
                <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-7-7l7 7l-7 7"></path>
              </svg>
            </button>
            <button class="h-12 px-8 rounded-lg bg-transparent border border-white/20 text-white font-medium hover:bg-white/10 transition-all w-full sm:w-auto backdrop-blur-sm">
              Découvrir les offres
            </button>
          </div>
        </div>
      </section>

      <!-- Booking Section (Moved Up to Replace Trusted By) -->
      <section id="booking" class="relative pb-24 px-6 z-20 -mt-24">
        <div class="max-w-6xl mx-auto">
          <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-xl shadow-brand-darker/10 dark:shadow-black/50 overflow-hidden border border-slate-200 dark:border-slate-800 flex flex-col transition-colors">
            <!-- Progress Header -->
            <div class="dark:border-slate-800 dark:bg-slate-900 bg-white border-slate-100 border-b pt-6 pr-8 pl-8 pb-10">
              <div class="flex max-w-3xl mr-auto ml-auto relative items-center justify-between">
                <div class="absolute top-1/2 left-0 right-0 h-0.5 bg-slate-100 dark:bg-slate-800 -z-0"></div>
                <div id="progressFill" class="absolute top-1/2 left-0 h-0.5 bg-[#4f49ab] -z-0 transition-all duration-500" style="width: 0%"></div>

                <!-- Steps -->
                <div class="step active relative z-10 flex flex-col items-center gap-2 cursor-default" id="step1">
                  <div class="step-icon w-8 h-8 rounded-full border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 flex items-center justify-center text-xs font-semibold text-slate-400 transition-all">
                    1
                  </div>
                  <span class="step-label text-xs font-medium text-slate-400 absolute -bottom-6 whitespace-nowrap hidden md:block">
                    Service
                  </span>
                </div>
                <div class="step relative z-10 flex flex-col items-center gap-2 cursor-default" id="step2">
                  <div class="step-icon w-8 h-8 rounded-full border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 flex items-center justify-center text-xs font-semibold text-slate-400 transition-all">
                    2
                  </div>
                  <span class="step-label text-xs font-medium text-slate-400 absolute -bottom-6 whitespace-nowrap hidden md:block">
                    Compte
                  </span>
                </div>
                <div class="step relative z-10 flex flex-col items-center gap-2 cursor-default" id="step3">
                  <div class="step-icon w-8 h-8 rounded-full border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 flex items-center justify-center text-xs font-semibold text-slate-400 transition-all">
                    3
                  </div>
                  <span class="step-label text-xs font-medium text-slate-400 absolute -bottom-6 whitespace-nowrap hidden md:block">
                    Date
                  </span>
                </div>
                <div class="step relative z-10 flex flex-col items-center gap-2 cursor-default" id="step4">
                  <div class="step-icon w-8 h-8 rounded-full border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 flex items-center justify-center text-xs font-semibold text-slate-400 transition-all">
                    4
                  </div>
                  <span class="step-label text-xs font-medium text-slate-400 absolute -bottom-6 whitespace-nowrap hidden md:block">
                    Paiement
                  </span>
                </div>
                <div class="step relative z-10 flex flex-col items-center gap-2 cursor-default" id="step5">
                  <div class="step-icon w-8 h-8 rounded-full border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 flex items-center justify-center text-xs font-semibold text-slate-400 transition-all">
                    5
                  </div>
                  <span class="step-label text-xs font-medium text-slate-400 absolute -bottom-6 whitespace-nowrap hidden md:block">
                    Fin
                  </span>
                </div>
              </div>
            </div>

            <div class="flex flex-col lg:flex-row min-h-[500px]">
              <!-- Booking Content Area -->
              <div class="flex-grow p-8 md:p-10 relative text-slate-600 dark:text-slate-400 bg-white dark:bg-slate-900">
                <!-- Step 1: Service -->
                <div class="booking-step active" id="step1-content">
                  <h2 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">
                    Choisissez votre espace
                  </h2>
                  <p class="text-sm text-slate-500 mb-8">
                    Un environnement adapté à chaque besoin.
                  </p>

                  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="service-option p-6 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-brand-light hover:shadow-card-hover transition-all cursor-pointer bg-slate-50 dark:bg-slate-800/40 group" data-service="Bureau Privé" data-price="25€" data-detail="Espace calme avec bureau personnel">
                      <div class="icon-box text-slate-400 mb-4 group-hover:text-brand-primary transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="32" height="32" viewBox="0 0 24 24" data-icon="lucide:monitor" data-width="32" data-stroke-width="1.5" class="iconify iconify--lucide">
                          <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                            <rect width="20" height="14" x="2" y="3" rx="2"></rect>
                            <path d="M8 21h8m-4-4v4"></path>
                          </g>
                        </svg>
                      </div>
                      <h5 class="font-semibold text-slate-900 dark:text-white mb-1 text-sm">
                        Bureau Privé
                      </h5>
                      <p class="text-xs text-slate-500 dark:text-slate-400">
                        Pour une concentration maximale.
                      </p>
                      <div class="mt-2 text-sm font-bold text-brand-primary">
                        25€/jour
                      </div>
                    </div>
                    <div class="service-option p-6 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-brand-light hover:shadow-card-hover transition-all cursor-pointer bg-slate-50 dark:bg-slate-800/40 group" data-service="Open Space" data-price="15€" data-detail="Espace collaboratif avec wifi">
                      <div class="icon-box text-slate-400 mb-4 group-hover:text-brand-primary transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="32" height="32" viewBox="0 0 24 24" data-icon="lucide:users" data-width="32" data-stroke-width="1.5" class="iconify iconify--lucide">
                          <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M16 3.128a4 4 0 0 1 0 7.744M22 21v-2a4 4 0 0 0-3-3.87"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                          </g>
                        </svg>
                      </div>
                      <h5 class="font-semibold text-slate-900 dark:text-white mb-1 text-sm">
                        Open Space
                      </h5>
                      <p class="text-xs text-slate-500 dark:text-slate-400">
                        Ambiance collaborative.
                      </p>
                      <div class="mt-2 text-sm font-bold text-brand-primary">
                        15€/jour
                      </div>
                    </div>
                    <div class="service-option p-6 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-brand-light hover:shadow-card-hover transition-all cursor-pointer bg-slate-50 dark:bg-slate-800/40 group" data-service="Salle Réunion" data-price="40€" data-detail="Salle équipée pour 4-10 personnes">
                      <div class="icon-box text-slate-400 mb-4 group-hover:text-brand-primary transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="32" height="32" viewBox="0 0 24 24" data-icon="lucide:presentation" data-width="32" data-stroke-width="1.5" class="iconify iconify--lucide">
                          <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2 3h20m-1 0v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V3m4 18l5-5l5 5"></path>
                        </svg>
                      </div>
                      <h5 class="font-semibold text-slate-900 dark:text-white mb-1 text-sm">
                        Salle Réunion
                      </h5>
                      <p class="text-xs text-slate-500 dark:text-slate-400">
                        Équipée pour vos équipes.
                      </p>
                      <div class="mt-2 text-sm font-bold text-brand-primary">
                        40€/heure
                      </div>
                    </div>
                  </div>

                  <div class="mt-8 flex justify-end">
                    <button id="step1-next" class="px-6 py-2.5 bg-brand-primary text-white text-sm font-medium rounded-lg hover:bg-brand-dark transition-colors disabled:opacity-50 disabled:cursor-not-allowed" disabled="">
                      Continuer
                    </button>
                  </div>
                </div>

                <!-- Step 2: Auth -->
                <div class="booking-step" id="step2-content">
                  <h2 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">
                    Identification
                  </h2>
                  <p class="text-sm text-slate-500 mb-8">
                    Pour gérer votre réservation.
                  </p>

                  <div id="auth-choices" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="auth-option p-6 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-brand-primary transition-all cursor-pointer text-center bg-slate-50 dark:bg-slate-800/40 hover:shadow-card-hover" data-action="guest">
                      <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:user" data-width="24" data-stroke-width="1.5" class="iconify mx-auto mb-3 text-slate-400 icon-box iconify--lucide">
                        <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                          <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                          <circle cx="12" cy="7" r="4"></circle>
                        </g>
                      </svg>
                      <h5 class="font-medium text-slate-900 dark:text-white text-sm">
                        Invité
                      </h5>
                      <p class="text-xs text-slate-400 mt-1">
                        Réservation rapide
                      </p>
                    </div>
                    <div class="auth-option p-6 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-brand-primary transition-all cursor-pointer text-center bg-slate-50 dark:bg-slate-800/40 hover:shadow-card-hover" onclick="document.getElementById('loginBtn').click()">
                      <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:log-in" data-width="24" data-stroke-width="1.5" class="iconify mx-auto mb-3 text-slate-400 icon-box iconify--lucide">
                        <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m10 17l5-5l-5-5m5 5H3m12-9h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                      </svg>
                      <h5 class="font-medium text-slate-900 dark:text-white text-sm">
                        Connexion
                      </h5>
                      <p class="text-xs text-slate-400 mt-1">
                        J'ai déjà un compte
                      </p>
                    </div>
                    <div class="auth-option p-6 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-brand-primary transition-all cursor-pointer text-center bg-slate-50 dark:bg-slate-800/40 hover:shadow-card-hover" onclick="document.getElementById('signupBtn').click()">
                      <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:user-plus" data-width="24" data-stroke-width="1.5" class="iconify mx-auto mb-3 text-slate-400 icon-box iconify--lucide">
                        <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                          <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                          <circle cx="9" cy="7" r="4"></circle>
                          <path d="M19 8v6m3-3h-6"></path>
                        </g>
                      </svg>
                      <h5 class="font-medium text-slate-900 dark:text-white text-sm">
                        Créer un compte
                      </h5>
                      <p class="text-xs text-slate-400 mt-1">
                        Pour les avantages
                      </p>
                    </div>
                  </div>

                  <div id="guest-form" class="hidden animate-fade-in">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 max-w-2xl">
                      <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                          Nom complet
                        </label>
                        <input type="text" id="guest-name" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary outline-none transition-all" placeholder="Jean Dupont" value="<?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : ''; ?>">
                      </div>
                      <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                          Email
                        </label>
                        <input type="email" id="guest-email" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary outline-none transition-all" placeholder="jean@exemple.com" value="<?php echo isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : ''; ?>">
                      </div>
                      <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                          Téléphone
                        </label>
                        <input type="tel" id="guest-phone" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-brand-primary/20 focus:border-brand-primary outline-none transition-all" placeholder="06 12 34 56 78" value="<?php echo isset($_SESSION['user_phone']) ? htmlspecialchars($_SESSION['user_phone']) : ''; ?>">
                      </div>
                    </div>
                  </div>

                  <div class="mt-8 flex justify-between items-center">
                    <button class="prev-step px-6 py-2.5 text-slate-600 dark:text-slate-400 text-sm font-medium hover:text-slate-900 dark:hover:text-white">
                      Retour
                    </button>
                    <button id="step2-next" class="px-6 py-2.5 bg-brand-primary text-white text-sm font-medium rounded-lg hover:bg-brand-dark transition-colors disabled:opacity-50 disabled:cursor-not-allowed" disabled="">
                      Continuer
                    </button>
                  </div>
                </div>

                <!-- Step 3: Date & Time -->
                <div class="booking-step" id="step3-content">
                  <h2 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">
                    Date et Heure
                  </h2>
                  <p class="text-sm text-slate-500 mb-6">
                    Disponibilités en temps réel.
                  </p>
                  <div class="grid grid-cols-2 gap-4 mb-6">
                    <div id="sel-start" class="p-3 rounded-lg border-2 border-brand-primary bg-brand-primary/5 cursor-pointer transition-all">
                      <span class="text-xs text-brand-primary font-semibold block mb-1">
                        Arrivée
                      </span>
                      <div id="val-start" class="text-sm font-medium text-slate-900 dark:text-white">
                        Sélectionner date & heure
                      </div>
                    </div>
                    <div id="sel-end" class="p-3 rounded-lg border border-slate-200 dark:border-slate-700 cursor-pointer transition-all hover:border-brand-light">
                      <span class="text-xs text-slate-500 block mb-1">
                        Départ
                      </span>
                      <div id="val-end" class="text-sm font-medium text-slate-900 dark:text-white">
                        Sélectionner date & heure
                      </div>
                    </div>
                  </div>
                  <div class="flex flex-col md:flex-row gap-8">
                    <div class="flex-1">
                      <div class="bg-slate-50 dark:bg-slate-800/40 rounded-xl border border-slate-200 dark:border-slate-700 p-6">
                        <div class="flex justify-between items-center mb-6">
                          <button id="prevMonth" class="text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-700 p-1 rounded transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="1em" height="1em" viewBox="0 0 24 24" data-icon="lucide:chevron-left" class="iconify iconify--lucide">
                              <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 18l-6-6l6-6"></path>
                            </svg>
                          </button>
                          <span id="currentMonth" class="text-sm font-semibold text-slate-900 dark:text-white">
                            Décembre 2025
                          </span>
                          <button id="nextMonth" class="text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-700 p-1 rounded transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="1em" height="1em" viewBox="0 0 24 24" data-icon="lucide:chevron-right" class="iconify iconify--lucide">
                              <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 18l6-6l-6-6"></path>
                            </svg>
                          </button>
                        </div>
                        <div class="grid grid-cols-7 text-center mb-2 text-[10px] text-slate-400 uppercase font-medium">
                          <div>Dim</div>
                          <div>Lun</div>
                          <div>Mar</div>
                          <div>Mer</div>
                          <div>Jeu</div>
                          <div>Ven</div>
                          <div>Sam</div>
                        </div>
                        <div id="calendar-grid" class="grid grid-cols-7 gap-1 text-sm">
                          <!-- Generated by JS -->
                        </div>
                      </div>
                    </div>
                    <div id="time-slots-wrapper" class="md:w-64 border-l border-slate-100 dark:border-slate-800 md:pl-6 animate-fade-in">
                      <h5 class="text-sm font-medium text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="16" height="16" viewBox="0 0 24 24" data-icon="lucide:clock" data-width="16" data-stroke-width="1.5" class="iconify text-brand-primary iconify--lucide">
                          <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                            <path d="M12 6v6l4 2"></path>
                            <circle cx="12" cy="12" r="10"></circle>
                          </g>
                        </svg>
                        <span id="selected-date-label"></span>
                      </h5>
                      <div id="slots-container" class="space-y-2 max-h-[300px] overflow-y-auto pr-2 custom-scrollbar"></div>
                    </div>
                  </div>
                  <div class="mt-8 flex justify-between">
                    <button class="prev-step px-6 py-2.5 text-slate-600 dark:text-slate-400 text-sm font-medium hover:text-slate-900 dark:hover:text-white">
                      Retour
                    </button>
                    <button id="step3-next" class="px-6 py-2.5 bg-brand-primary text-white text-sm font-medium rounded-lg hover:bg-brand-dark transition-colors disabled:opacity-50 disabled:cursor-not-allowed" disabled="">
                      Continuer
                    </button>
                  </div>
                </div>

                <!-- Step 4: Payment -->
                <div class="booking-step" id="step4-content">
                  <h2 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">
                    Règlement
                  </h2>
                  <p class="text-sm text-slate-500 mb-8">Paiement sécurisé.</p>
                  <div class="space-y-4 max-w-lg">
                    <div class="payment-option flex items-center gap-4 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer bg-slate-50 dark:bg-slate-800/40 hover:shadow-md transition-all" data-method="card">
                      <div class="icon-box text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:credit-card" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
                          <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                            <rect width="20" height="14" x="2" y="5" rx="2"></rect>
                            <path d="M2 10h20"></path>
                          </g>
                        </svg>
                      </div>
                      <div>
                        <h5 class="font-medium text-slate-900 dark:text-white text-sm">
                          Carte Bancaire
                        </h5>
                        <p class="text-xs text-slate-500">
                          Sécurisé via Stripe
                        </p>
                      </div>
                    </div>
                    <div class="payment-option flex items-center gap-4 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer bg-slate-50 dark:bg-slate-800/40 hover:shadow-md transition-all" data-method="transfer">
                      <div class="icon-box text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:landmark" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
                          <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 18v-7m1.12-8.802a2 2 0 0 1 1.76.006l7.866 3.847c.476.233.31.949-.22.949H3.474c-.53 0-.695-.716-.22-.949zM14 18v-7m4 7v-7M3 22h18M6 18v-7"></path>
                        </svg>
                      </div>
                      <div>
                        <h5 class="font-medium text-slate-900 dark:text-white text-sm">
                          Virement
                        </h5>
                        <p class="text-xs text-slate-500">
                          Délai de traitement 24h
                        </p>
                      </div>
                    </div>
                    <div class="payment-option flex items-center gap-4 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer bg-slate-50 dark:bg-slate-800/40 hover:shadow-md transition-all" data-method="paypal">
                      <div class="icon-box text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:wallet" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
                          <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                            <path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"></path>
                            <path d="M3 5v14a2 2 0 0 0 2 2h16v-5"></path>
                            <path d="M18 12a2 2 0 0 0 0 4h4v-4Z"></path>
                          </g>
                        </svg>
                      </div>
                      <div>
                        <h5 class="font-medium text-slate-900 dark:text-white text-sm">
                          PayPal
                        </h5>
                        <p class="text-xs text-slate-500">Rapide et sécurisé</p>
                      </div>
                    </div>
                    <div class="payment-option flex items-center gap-4 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer bg-slate-50 dark:bg-slate-800/40 hover:shadow-md transition-all" data-method="onsite">
                      <div class="icon-box text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:store" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
                          <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                            <path d="m2 7l4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"></path>
                            <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"></path>
                            <path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"></path>
                            <path d="M2 7h20"></path>
                            <path d="M22 7v3a2 2 0 0 1-2 2v0a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12v0a2 2 0 0 1-2-2V7"></path>
                          </g>
                        </svg>
                      </div>
                      <div>
                        <h5 class="font-medium text-slate-900 dark:text-white text-sm">
                          Paiement sur place
                        </h5>
                        <p class="text-xs text-slate-500">Carte ou espèces</p>
                      </div>
                    </div>
                  </div>
                  <div class="mt-8 flex justify-between">
                    <button class="prev-step px-6 py-2.5 text-slate-600 dark:text-slate-400 text-sm font-medium hover:text-slate-900 dark:hover:text-white">
                      Retour
                    </button>
                    <button id="step4-next" class="px-6 py-2.5 bg-brand-primary text-white text-sm font-medium rounded-lg hover:bg-brand-dark transition-colors disabled:opacity-50 disabled:cursor-not-allowed" disabled="">
                      Confirmer
                    </button>
                  </div>
                </div>

                <!-- Step 5: Success -->
                <div class="booking-step" id="step5-content">
                  <div class="text-center py-12">
                    <div class="w-20 h-20 bg-green-50 dark:bg-green-900/20 text-green-600 dark:text-green-400 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg shadow-green-500/10 animate-bounce">
                      <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="40" height="40" viewBox="0 0 24 24" data-icon="lucide:check" data-width="40" data-stroke-width="2" class="iconify iconify--lucide">
                        <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 6L9 17l-5-5"></path>
                      </svg>
                    </div>
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white mb-2">
                      Réservation Confirmée !
                    </h2>
                    <p class="text-slate-500 text-sm mb-8">
                      Un email récapitulatif a été envoyé à votre adresse.
                    </p>
                    <button onclick="location.reload()" class="text-brand-primary font-medium text-sm hover:underline hover:text-brand-dark transition-colors">
                      Effectuer une autre réservation
                    </button>
                  </div>
                </div>
              </div>

              <!-- Sidebar Summary (UX Improvement) -->
              <div id="booking-sidebar" class="w-full lg:w-80 bg-slate-50 dark:bg-slate-950/50 border-t lg:border-t-0 lg:border-l border-slate-200 dark:border-slate-800 p-8 flex flex-col">
                <h4 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-6">
                  Récapitulatif
                </h4>

                <div class="space-y-6 flex-grow">
                  <div>
                    <span class="text-[10px] text-slate-400 block mb-1">
                      Service
                    </span>
                    <div id="summary-service" class="text-sm font-medium text-slate-900 dark:text-white flex items-center gap-2">
                      <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                      <span class="italic text-slate-400">En attente...</span>
                    </div>
                  </div>
                  <div>
                    <span class="text-[10px] text-slate-400 block mb-1">
                      Date & Heure
                    </span>
                    <div id="summary-date" class="text-sm font-medium text-slate-900 dark:text-white flex items-center gap-2">
                      <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                      <span class="italic text-slate-400">--/--</span>
                    </div>
                  </div>
                  <div id="summary-duration-container" class="hidden">
                     <span class="text-[10px] text-slate-400 block mb-1">
                      Durée
                    </span>
                    <div id="summary-duration" class="text-sm font-medium text-slate-900 dark:text-white">
                      
                    </div>
                  </div>
                  <div>
                    <span class="text-[10px] text-slate-400 block mb-1">
                      Total estimé
                    </span>
                    <div id="summary-price" class="text-xl font-bold text-slate-900 dark:text-white">
                      0€
                    </div>
                  </div>
                </div>

                <div class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-800">
                  <div class="flex items-start gap-2 text-[10px] text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="1em" height="1em" viewBox="0 0 24 24" data-icon="lucide:shield-check" class="iconify mt-0.5 flex-shrink-0 iconify--lucide">
                      <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                        <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>
                        <path d="m9 12l2 2l4-4"></path>
                      </g>
                    </svg>
                    <p>Annulation gratuite jusqu'à 24h avant le rendez-vous.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Features Grid -->
      <section id="features" class="py-24 bg-white dark:bg-transparent transition-colors">
        <div class="max-w-7xl mx-auto px-6">
          <!-- Header -->
          <div class="text-center mb-16 max-w-3xl mx-auto">
            <h2 class="text-3xl md:text-4xl font-semibold tracking-tight text-slate-900 dark:text-white mb-4">
              L'excellence au quotidien
            </h2>
            <p class="text-slate-500 dark:text-slate-400 text-lg leading-relaxed">
              Nous avons pensé à tous les détails pour que vous n'ayez qu'à vous
              soucier de votre travail. Tout est inclus.
            </p>
          </div>

          <!-- Grid -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <!-- Feature Items (Loop) -->
            <div class="p-8 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 hover:border-brand-primary/50 transition-all duration-300 group hover:shadow-card-hover">
              <div class="w-12 h-12 rounded-lg bg-white dark:bg-slate-800 flex items-center justify-center text-brand-primary shadow-sm mb-6 group-hover:scale-110 transition-transform">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:wifi" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
                  <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 20h.01M2 8.82a15 15 0 0 1 20 0M5 12.859a10 10 0 0 1 14 0m-10.5 3.57a5 5 0 0 1 7 0"></path>
                </svg>
              </div>
              <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">
                Fibre Optique
              </h3>
              <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                Connexion sécurisée très haut débit garantie avec ligne de
                secours.
              </p>
            </div>
            
            <div class="p-8 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 hover:border-brand-primary/50 transition-all duration-300 group hover:shadow-card-hover">
              <div class="w-12 h-12 rounded-lg bg-white dark:bg-slate-800 flex items-center justify-center text-brand-primary shadow-sm mb-6 group-hover:scale-110 transition-transform">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:lock" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
                  <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                  </g>
                </svg>
              </div>
              <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">
                Sécurité & Casiers
              </h3>
              <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                Accès sécurisé 24/7 et casiers personnels pour vos affaires.
              </p>
            </div>

            <div class="p-8 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 hover:border-brand-primary/50 transition-all duration-300 group hover:shadow-card-hover">
              <div class="w-12 h-12 rounded-lg bg-white dark:bg-slate-800 flex items-center justify-center text-brand-primary shadow-sm mb-6 group-hover:scale-110 transition-transform">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:coffee" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
                  <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 2v2m4-2v2m2 4a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1M6 2v2"></path>
                </svg>
              </div>
              <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">
                Café & Snacks
              </h3>
              <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                Boissons chaudes à volonté et cuisine équipée conviviale.
              </p>
            </div>

            <div class="p-8 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 hover:border-brand-primary/50 transition-all duration-300 group hover:shadow-card-hover">
              <div class="w-12 h-12 rounded-lg bg-white dark:bg-slate-800 flex items-center justify-center text-brand-primary shadow-sm mb-6 group-hover:scale-110 transition-transform">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:car" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
                  <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                    <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"></path>
                    <circle cx="7" cy="17" r="2"></circle>
                    <path d="M9 17h6"></path>
                    <circle cx="17" cy="17" r="2"></circle>
                  </g>
                </svg>
              </div>
              <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">
                Parking
              </h3>
              <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                Places de parking disponibles à proximité immédiate.
              </p>
            </div>

            <div class="p-8 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 hover:border-brand-primary/50 transition-all duration-300 group hover:shadow-card-hover">
              <div class="w-12 h-12 rounded-lg bg-white dark:bg-slate-800 flex items-center justify-center text-brand-primary shadow-sm mb-6 group-hover:scale-110 transition-transform">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:armchair" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
                  <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                    <path d="M19 9V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v3"></path>
                    <path d="M3 16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v1.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V11a2 2 0 0 0-4 0zm2 2v2m14-2v2"></path>
                  </g>
                </svg>
              </div>
              <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">
                Espaces Détente
              </h3>
              <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                Des zones lounge confortables pour laisser votre esprit
                respirer.
              </p>
            </div>

            <div class="p-8 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 hover:border-brand-primary/50 transition-all duration-300 group hover:shadow-card-hover">
              <div class="w-12 h-12 rounded-lg bg-white dark:bg-slate-800 flex items-center justify-center text-brand-primary shadow-sm mb-6 group-hover:scale-110 transition-transform">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="24" height="24" viewBox="0 0 24 24" data-icon="lucide:printer" data-width="24" data-stroke-width="1.5" class="iconify iconify--lucide">
                  <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"></path>
                    <rect width="12" height="8" x="6" y="14" rx="1"></rect>
                  </g>
                </svg>
              </div>
              <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">
                Services Pro
              </h3>
              <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                Imprimantes, scanners et fournitures de bureau à disposition.
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- Footer -->
    <footer class="bg-[#242055] dark:bg-[#0f172a] text-white pt-16 pb-8 border-t border-white/5 relative z-10">
      <div class="max-w-7xl mx-auto px-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">
          <div class="col-span-1 md:col-span-1">
            <div class="flex items-center gap-2 mb-4">
              <div class="w-6 h-6 rounded bg-white flex items-center justify-center text-brand-darker">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="14" height="14" viewBox="0 0 24 24" data-icon="lucide:box" data-width="14" data-stroke-width="1.5" class="iconify iconify--lucide">
                  <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                    <path d="m3.3 7l8.7 5l8.7-5M12 22V12"></path>
                  </g>
                </svg>
              </div>
              <span class="text-lg font-bold tracking-tighter">NEXUS</span>
            </div>
            <p class="text-xs text-indigo-200 leading-relaxed max-w-xs mb-6">
              Redéfinir l'avenir du travail avec des espaces conçus pour
              l'humain et la technologie.
            </p>
            <div class="flex gap-4 text-indigo-300">
              <a href="#" class="hover:text-white transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="16" height="16" viewBox="0 0 24 24" data-icon="lucide:twitter" data-width="16" data-stroke-width="1.5" class="iconify iconify--lucide">
                  <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6c2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4c-.9-4.2 4-6.6 7-3.8c1.1 0 3-1.2 3-1.2"></path>
                </svg>
              </a>
              <a href="#" class="hover:text-white transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="16" height="16" viewBox="0 0 24 24" data-icon="lucide:instagram" data-width="16" data-stroke-width="1.5" class="iconify iconify--lucide">
                  <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                    <rect width="20" height="20" x="2" y="2" rx="5" ry="5"></rect>
                    <path d="M16 11.37A4 4 0 1 1 12.63 8A4 4 0 0 1 16 11.37m1.5-4.87h.01"></path>
                  </g>
                </svg>
              </a>
              <a href="#" class="hover:text-white transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="16" height="16" viewBox="0 0 24 24" data-icon="lucide:linkedin" data-width="16" data-stroke-width="1.5" class="iconify iconify--lucide">
                  <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                    <path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2a2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6M2 9h4v12H2z"></path>
                    <circle cx="4" cy="4" r="2"></circle>
                  </g>
                </svg>
              </a>
            </div>
          </div>

          <div>
            <h4 class="text-sm font-semibold mb-4">Espaces</h4>
            <ul class="space-y-2 text-xs text-indigo-300">
              <li>
                <a href="#" class="hover:text-white transition-colors">
                  Bureaux Privés
                </a>
              </li>
              <li>
                <a href="#" class="hover:text-white transition-colors">
                  Open Space
                </a>
              </li>
              <li>
                <a href="#" class="hover:text-white transition-colors">
                  Salles de Réunion
                </a>
              </li>
              <li>
                <a href="#" class="hover:text-white transition-colors">
                  Événements
                </a>
              </li>
            </ul>
          </div>

          <div>
            <h4 class="text-sm font-semibold mb-4">Entreprise</h4>
            <ul class="space-y-2 text-xs text-indigo-300">
              <li>
                <a href="#" class="hover:text-white transition-colors">
                  À propos
                </a>
              </li>
              <li>
                <a href="#" class="hover:text-white transition-colors">
                  Carrières
                </a>
              </li>
              <li>
                <a href="#" class="hover:text-white transition-colors">Blog</a>
              </li>
              <li>
                <a href="#" class="hover:text-white transition-colors">
                  Presse
                </a>
              </li>
            </ul>
          </div>

          <div>
            <h4 class="text-sm font-semibold mb-4">Newsletter</h4>
            <p class="text-xs text-indigo-300 mb-4">
              Recevez nos actualités et offres exclusives.
            </p>
            <div class="flex gap-2">
              <input type="email" placeholder="Votre email" class="bg-white/5 border border-white/10 rounded text-xs px-3 py-2 text-white placeholder:text-white/20 focus:outline-none focus:border-white/30 w-full">
              <button class="bg-white/10 hover:bg-white/20 text-white rounded px-3 py-2 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img" width="14" height="14" viewBox="0 0 24 24" data-icon="lucide:arrow-right" data-width="14" class="iconify iconify--lucide">
                  <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-7-7l7 7l-7 7"></path>
                </svg>
              </button>
            </div>
          </div>
        </div>

        <div class="border-t border-white/10 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
          <p class="text-[10px] text-indigo-400">
            © 2023 Nexus Coworking. Tous droits réservés.
          </p>
          <div class="flex gap-6 text-[10px] text-indigo-400">
            <a href="#" class="hover:text-white transition-colors">
              Mentions légales
            </a>
            <a href="#" class="hover:text-white transition-colors">
              Politique de confidentialité
            </a>
            <a href="#" class="hover:text-white transition-colors">CGV</a>
          </div>
        </div>
      </div>
    </footer>
    </main>

    <!-- Formulaire caché pour la réservation -->
    <form id="reservationForm" method="POST" action="" style="display: none;">
        <input type="hidden" name="nom_utilisateur" id="reservation_nom">
        <input type="hidden" name="num_utilisateur" id="reservation_phone">
        <input type="hidden" name="email" id="reservation_email">
        <input type="hidden" name="espace_type" id="reservation_espace">
        <input type="hidden" name="espace_detail" id="reservation_espace_detail">
        <input type="hidden" name="Date_Debut" id="reservation_date_debut">
        <input type="hidden" name="duree" id="reservation_duree">
        <input type="hidden" name="prix" id="reservation_prix">
        <input type="hidden" name="paiement" id="reservation_paiement">
        <input type="hidden" name="Nbr_Participants" id="reservation_participants" value="1">
        <input type="hidden" name="commentaire" id="reservation_commentaire" value="">
        <input type="submit" name="submit_reservation" id="submitReservationBtn">
    </form>

    <script>
      document.addEventListener('DOMContentLoaded', () => {
          /* --- Dark Mode Logic --- */
          const themeToggleBtn = document.getElementById('themeToggle');
          const mobileThemeToggleBtn = document.getElementById('themeToggleMobile');

          function toggleTheme() {
              if (document.documentElement.classList.contains('dark')) {
                  document.documentElement.classList.remove('dark');
                  localStorage.theme = 'light';
              } else {
                  document.documentElement.classList.add('dark');
                  localStorage.theme = 'dark';
              }
          }

          // Check preference on load
          if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
              document.documentElement.classList.add('dark');
          } else {
              document.documentElement.classList.remove('dark');
          }

          themeToggleBtn.addEventListener('click', toggleTheme);
          mobileThemeToggleBtn.addEventListener('click', toggleTheme);

          /* --- Hero Slider Logic --- */
          const slides = document.querySelectorAll('.hero-slide');
          let currentSlide = 0;
          setInterval(() => {
              slides[currentSlide].classList.remove('active');
              currentSlide = (currentSlide + 1) % slides.length;
              slides[currentSlide].classList.add('active');
          }, 5000);

          /* --- Navigation Logic --- */
          const nav = document.getElementById('nav');
          const openBtn = document.getElementById('mobileToggle');
          const closeBtn = document.getElementById('closeNav');

          function toggleNav() {
              nav.classList.toggle('translate-x-full');
          }
          openBtn.addEventListener('click', toggleNav);
          closeBtn.addEventListener('click', toggleNav);

          // Header Scroll Effect
          const header = document.getElementById('header');
          window.addEventListener('scroll', () => {
              if(window.scrollY > 20) {
                  header.classList.add('shadow-md');
              } else {
                  header.classList.remove('shadow-md');
              }
          });

          /* --- Modals Logic --- */
          const loginModal = document.getElementById('loginModal');
          const signupModal = document.getElementById('signupModal');

          document.getElementById('loginBtn').addEventListener('click', (e) => {
              e.preventDefault();
              loginModal.classList.add('active');
          });

          document.getElementById('signupBtn').addEventListener('click', (e) => {
              e.preventDefault();
              signupModal.classList.add('active');
          });

          // Switch between login and signup modals
          document.getElementById('switchToSignup').addEventListener('click', (e) => {
              e.preventDefault();
              loginModal.classList.remove('active');
              signupModal.classList.add('active');
          });

          document.getElementById('switchToLogin').addEventListener('click', (e) => {
              e.preventDefault();
              signupModal.classList.remove('active');
              loginModal.classList.add('active');
          });

          document.querySelectorAll('.close-modal, .modal').forEach(el => {
              el.addEventListener('click', (e) => {
                  if(e.target === el || el.classList.contains('close-modal') || el.closest('.close-modal')) {
                      document.querySelectorAll('.modal').forEach(m => m.classList.remove('active'));
                  }
              });
          });

          /* --- Booking Wizard & Summary Logic --- */
          let currentStep = 1;
          const totalSteps = 5;
          const bookingData = {
              service: null,
              serviceDetail: null,
              price: 0,
              auth: null,
              start: { date: null, time: null },
              end: { date: null, time: null },
              payment: null
          };
          let selectionMode = 'start'; // 'start' or 'end'

          // Helper to combine date and time string into Date object
          function getDateTime(d, t) {
            if (!d || !t) return null;
            const [hours, minutes] = t.split(':').map(Number);
            const newDate = new Date(d);
            newDate.setHours(hours, minutes, 0, 0);
            return newDate;
          }

          // Helper to format duration
          function formatDuration(start, end) {
              const diffMs = end - start;
              const diffHrs = Math.floor(diffMs / (1000 * 60 * 60));
              
              if (diffHrs < 24) {
                  return `Durée : ${diffHrs} ${diffHrs > 1 ? 'heures' : 'heure'}`;
              }

              const days = Math.floor(diffHrs / 24);
              const remainingHrs = diffHrs % 24;
              let months = 0;
              
              // Simplistic month calculation for display
              let tempDays = days;
              if (tempDays >= 30) {
                  months = Math.floor(tempDays / 30);
                  tempDays = tempDays % 30;
              }

              let parts = [];
              if (months > 0) parts.push(`${months} mois`);
              if (tempDays > 0) parts.push(`${tempDays} ${tempDays > 1 ? 'jours' : 'jour'}`);
              if (remainingHrs > 0) parts.push(`${remainingHrs} ${remainingHrs > 1 ? 'heures' : 'heure'}`);
              
              return parts.join(', ');
          }

          // Helper to update summary
          function updateSummary() {
              const serviceEl = document.getElementById('summary-service');
              const dateEl = document.getElementById('summary-date');
              const priceEl = document.getElementById('summary-price');
              const durationContainer = document.getElementById('summary-duration-container');
              const durationEl = document.getElementById('summary-duration');

              // Update Service
              if(bookingData.service) {
                  serviceEl.innerHTML = `<span class="text-slate-900 dark:text-white font-semibold">${bookingData.service}</span>`;
                  priceEl.textContent = bookingData.price;
              }

              // Update Date
              if(bookingData.start.date && bookingData.start.time) {
                  const startStr = `${bookingData.start.date.toLocaleDateString('fr-FR', {day: 'numeric', month: 'short'})} ${bookingData.start.time}`;
                  let endStr = '...';
                  if(bookingData.end.date && bookingData.end.time) {
                       endStr = `${bookingData.end.date.toLocaleDateString('fr-FR', {day: 'numeric', month: 'short'})} ${bookingData.end.time}`;
                       
                       // Calculate duration
                       const startDT = getDateTime(bookingData.start.date, bookingData.start.time);
                       const endDT = getDateTime(bookingData.end.date, bookingData.end.time);
                       
                       if (startDT && endDT && endDT > startDT) {
                           durationContainer.classList.remove('hidden');
                           const diffMs = endDT - startDT;
                           const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
                           durationEl.textContent = `Durée : ${diffHours} heure(s)`;
                       } else {
                           durationContainer.classList.add('hidden');
                       }
                  } else {
                      durationContainer.classList.add('hidden');
                  }
                  dateEl.innerHTML = `<div class="flex flex-col gap-1"><span class="text-xs">Du ${startStr}</span><span class="text-xs">Au ${endStr}</span></div>`;
              }
          }

          function goToStep(step) {
              // Update Indicators
              document.querySelectorAll('.step').forEach((el, idx) => {
                  const stepNum = idx + 1;
                  el.classList.remove('active', 'completed');

                  if(stepNum < step) {
                      el.classList.add('completed');
                      el.querySelector('.step-icon').innerHTML = '<span class="iconify" data-icon="lucide:check" data-width="14"></span>';
                  } else if(stepNum === step) {
                      el.classList.add('active');
                      el.querySelector('.step-icon').textContent = stepNum;
                  } else {
                      el.querySelector('.step-icon').textContent = stepNum;
                  }
              });

              // Update Progress Bar
              document.getElementById('progressFill').style.width = `${((step - 1) / (totalSteps - 1)) * 100}%`;

              // Show Content
              document.querySelectorAll('.booking-step').forEach(el => el.classList.remove('active'));
              document.getElementById(`step${step}-content`).classList.add('active');

              currentStep = step;
          }

          // Step 1: Service Logic
          const step1NextBtn = document.getElementById('step1-next');

          function validateStep1() {
              const service = document.querySelector('.service-option.selected');
              step1NextBtn.disabled = !service;
          }

          document.querySelectorAll('.service-option').forEach(opt => {
              opt.addEventListener('click', () => {
                  document.querySelectorAll('.service-option').forEach(o => o.classList.remove('selected'));
                  opt.classList.add('selected');
                  bookingData.service = opt.dataset.service;
                  bookingData.serviceDetail = opt.dataset.detail;
                  bookingData.price = opt.dataset.price;
                  
                  updateSummary();
                  validateStep1();
              });
          });

          step1NextBtn.addEventListener('click', () => goToStep(2));

          // Step 2: Auth Logic
          const authChoices = document.getElementById('auth-choices');
          const guestForm = document.getElementById('guest-form');
          const step2Next = document.getElementById('step2-next');

          // Handle Guest Click
          document.querySelector('[data-action="guest"]').addEventListener('click', () => {
              // Text updates
              document.querySelector('#step2-content h2').textContent = 'Vos coordonnées';
              document.querySelector('#step2-content p').textContent = 'Veuillez saisir vos informations pour la réservation.';

              authChoices.classList.add('hidden');
              guestForm.classList.remove('hidden');
              bookingData.auth = 'guest';
              validateGuestForm();
          });

          function validateGuestForm() {
              const name = document.getElementById('guest-name').value;
              const email = document.getElementById('guest-email').value;
              const phone = document.getElementById('guest-phone').value;
              if(name && email && phone && bookingData.auth === 'guest') {
                  step2Next.disabled = false;
              } else {
                  step2Next.disabled = true;
              }
          }

          ['guest-name', 'guest-email', 'guest-phone'].forEach(id => {
              document.getElementById(id).addEventListener('input', validateGuestForm);
          });

          step2Next.addEventListener('click', () => goToStep(3));

          // Step 3: Calendar & Range
          const date = new Date();
          const monthNames = ["Janvier", "Février", "Mars", "Avril", "Mai", "Juin", "Juillet", "Août", "Septembre", "Octobre", "Novembre", "Décembre"];
          const selStartBtn = document.getElementById('sel-start');
          const selEndBtn = document.getElementById('sel-end');
          const valStart = document.getElementById('val-start');
          const valEnd = document.getElementById('val-end');

          function updateSelectionUI() {
              if(selectionMode === 'start') {
                  selStartBtn.className = "p-3 rounded-lg border-2 border-brand-primary bg-brand-primary/5 cursor-pointer transition-all";
                  selStartBtn.querySelector('span').className = "text-xs text-brand-primary font-semibold block mb-1";
                  selEndBtn.className = "p-3 rounded-lg border border-slate-200 dark:border-slate-700 cursor-pointer transition-all hover:border-brand-light";
                  selEndBtn.querySelector('span').className = "text-xs text-slate-500 block mb-1";
              } else {
                  selEndBtn.className = "p-3 rounded-lg border-2 border-brand-primary bg-brand-primary/5 cursor-pointer transition-all";
                  selEndBtn.querySelector('span').className = "text-xs text-brand-primary font-semibold block mb-1";
                  selStartBtn.className = "p-3 rounded-lg border border-slate-200 dark:border-slate-700 cursor-pointer transition-all hover:border-brand-light";
                  selStartBtn.querySelector('span').className = "text-xs text-slate-500 block mb-1";
              }
              renderCalendar();
              // Show slots for current selection if date exists
              if(bookingData[selectionMode].date) {
                  showSlots(bookingData[selectionMode].date);
              } else {
                  showSlots(null);
              }
          }

          selStartBtn.addEventListener('click', () => { selectionMode = 'start'; updateSelectionUI(); });
          selEndBtn.addEventListener('click', () => { selectionMode = 'end'; updateSelectionUI(); });

          function renderCalendar() {
              const grid = document.getElementById('calendar-grid');
              grid.innerHTML = '';
              document.getElementById('currentMonth').textContent = `${monthNames[date.getMonth()]} ${date.getFullYear()}`;

              const firstDay = new Date(date.getFullYear(), date.getMonth(), 1).getDay();
              const daysInMonth = new Date(date.getFullYear(), date.getMonth() + 1, 0).getDate();
              const today = new Date();
              today.setHours(0,0,0,0);

              for(let i=0; i<firstDay; i++) grid.appendChild(document.createElement('div'));

              for(let i=1; i<=daysInMonth; i++) {
                  const el = document.createElement('div');
                  el.className = 'calendar-day w-full aspect-square flex items-center justify-center rounded-lg cursor-pointer';
                  el.textContent = i;

                  const d = new Date(date.getFullYear(), date.getMonth(), i);
                  d.setHours(0,0,0,0);

                  // Disable logic
                  let isDisabled = d < today;
                  
                  // Logic: End date cannot be before Start date
                  if (selectionMode === 'end' && bookingData.start.date) {
                      const startDate = new Date(bookingData.start.date);
                      startDate.setHours(0,0,0,0);
                      if (d < startDate) isDisabled = true;
                  }

                  if(isDisabled) {
                      el.classList.add('disabled');
                  } else {
                      // Check selection
                      const isStart = bookingData.start.date && d.getTime() === new Date(bookingData.start.date).setHours(0,0,0,0);
                      const isEnd = bookingData.end.date && d.getTime() === new Date(bookingData.end.date).setHours(0,0,0,0);

                      // Range Highlight
                      if (bookingData.start.date && bookingData.end.date) {
                          const s = new Date(bookingData.start.date).setHours(0,0,0,0);
                          const e = new Date(bookingData.end.date).setHours(0,0,0,0);
                          if (d > s && d < e) {
                              el.classList.add('in-range');
                          }
                      }

                      if(isStart || isEnd) el.classList.add('selected');

                      el.addEventListener('click', () => {
                          if (selectionMode === 'start') {
                              // If selecting start and it's after current end, reset end
                              if (bookingData.end.date && d > new Date(bookingData.end.date).setHours(0,0,0,0)) {
                                  bookingData.end.date = null;
                                  bookingData.end.time = null;
                                  updateLabel(null, null, 'end');
                              }
                          }
                          
                          bookingData[selectionMode].date = d;
                          bookingData[selectionMode].time = null; // Reset time on date change
                          renderCalendar();
                          showSlots(d);
                          updateLabel(d, null);
                          checkStep3Completion();
                      });
                      if(d.getTime() === today.getTime()) el.classList.add('today');
                  }
                  grid.appendChild(el);
              }
          }

          function showSlots(dateObj) {
              const container = document.getElementById('slots-container');
              container.innerHTML = '';

              if(!dateObj) {
                  document.getElementById('selected-date-label').textContent = "Sélectionnez une date";
                  return;
              }

              document.getElementById('selected-date-label').textContent = dateObj.toLocaleDateString('fr-FR', {weekday: 'long', day: 'numeric'});

              ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '20:00'].forEach(time => {
                  const btn = document.createElement('button');
                  btn.className = 'time-slot w-full text-left px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-sm transition-colors mb-2 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
                  btn.textContent = time;

                  // Validation: User cannot select departure date/time before arrival
                  let disabled = false;
                  if (selectionMode === 'end' && bookingData.start.date && bookingData.start.time) {
                      const startDT = getDateTime(bookingData.start.date, bookingData.start.time);
                      const currentDT = getDateTime(dateObj, time);
                      if (currentDT <= startDT) {
                          disabled = true;
                          btn.classList.add('opacity-30', 'cursor-not-allowed', 'disabled');
                      }
                  }

                  if (bookingData[selectionMode].time === time) btn.classList.add('selected');

                  if (!disabled) {
                      btn.addEventListener('click', () => {
                          document.querySelectorAll('.time-slot').forEach(b => b.classList.remove('selected'));
                          btn.classList.add('selected');
                          bookingData[selectionMode].time = time;
                          updateLabel(bookingData[selectionMode].date, time);
                          checkStep3Completion();
                      });
                  }
                  container.appendChild(btn);
              });
          }

          function updateLabel(d, t, mode = selectionMode) {
              const str = d ? d.toLocaleDateString('fr-FR', {day: 'numeric', month: 'short'}) : '';
              const timeStr = t ? t : '--:--';
              const el = mode === 'start' ? valStart : valEnd;
              el.textContent = d ? `${str} à ${timeStr}` : 'Sélectionner date & heure';
              updateSummary();
          }

          function checkStep3Completion() {
              const complete = bookingData.start.date && bookingData.start.time && bookingData.end.date && bookingData.end.time;
              document.getElementById('step3-next').disabled = !complete;

              // Auto switch to end if start is done and end is empty
              if(selectionMode === 'start' && bookingData.start.date && bookingData.start.time && !bookingData.end.date) {
                  setTimeout(() => {
                      selectionMode = 'end';
                      updateSelectionUI();
                  }, 400);
              }
          }

          document.getElementById('prevMonth').addEventListener('click', () => { date.setMonth(date.getMonth()-1); renderCalendar(); });
          document.getElementById('nextMonth').addEventListener('click', () => { date.setMonth(date.getMonth()+1); renderCalendar(); });
          document.getElementById('step3-next').addEventListener('click', () => goToStep(4));

          // Init Calendar logic
          renderCalendar();
          showSlots(null);

          // Step 4: Payment
          const step4NextBtn = document.getElementById('step4-next');

          function validateStep4() {
              const paymentSelected = document.querySelector('.payment-option.selected');
              step4NextBtn.disabled = !paymentSelected;
          }

          document.querySelectorAll('.payment-option').forEach(opt => {
              opt.addEventListener('click', () => {
                  document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
                  opt.classList.add('selected');
                  bookingData.payment = opt.dataset.method;
                  validateStep4();
              });
          });

          step4NextBtn.addEventListener('click', () => {
              // Collect all reservation data
              const reservationData = {
                  nom_utilisateur: bookingData.auth === 'guest' ? 
                      document.getElementById('guest-name').value : 
                      '<?php echo isset($_SESSION["user_name"]) ? addslashes($_SESSION["user_name"]) : ""; ?>',
                  num_utilisateur: bookingData.auth === 'guest' ? 
                      document.getElementById('guest-phone').value : 
                      '<?php echo isset($_SESSION["user_phone"]) ? addslashes($_SESSION["user_phone"]) : ""; ?>',
                  email: bookingData.auth === 'guest' ? 
                      document.getElementById('guest-email').value : 
                      '<?php echo isset($_SESSION["user_email"]) ? addslashes($_SESSION["user_email"]) : ""; ?>',
                  espace_type: bookingData.service,
                  espace_detail: bookingData.serviceDetail,
                  Date_Debut: bookingData.start.date && bookingData.start.time ? 
                      bookingData.start.date.toISOString().split('T')[0] + ' ' + bookingData.start.time + ':00' : 
                      '',
                  duree: calculateDuration(),
                  prix: bookingData.price ? bookingData.price.replace('€', '').trim() : '0',
                  paiement: bookingData.payment
              };

              // Fill the hidden form
              document.getElementById('reservation_nom').value = reservationData.nom_utilisateur;
              document.getElementById('reservation_phone').value = reservationData.num_utilisateur;
              document.getElementById('reservation_email').value = reservationData.email;
              document.getElementById('reservation_espace').value = reservationData.espace_type;
              document.getElementById('reservation_espace_detail').value = reservationData.espace_detail;
              document.getElementById('reservation_date_debut').value = reservationData.Date_Debut;
              document.getElementById('reservation_duree').value = reservationData.duree;
              document.getElementById('reservation_prix').value = reservationData.prix;
              document.getElementById('reservation_paiement').value = reservationData.paiement;

              // Show processing state
              const originalText = step4NextBtn.innerText;
              step4NextBtn.disabled = true;
              step4NextBtn.innerHTML = '<span class="iconify animate-spin inline-block mr-2" data-icon="lucide:loader-2"></span> Traitement...';
              
              // Submit the form
              setTimeout(() => {
                  document.getElementById('submitReservationBtn').click();
              }, 1000);
          });

          // Function to calculate duration
          function calculateDuration() {
              if (!bookingData.start.date || !bookingData.start.time || 
                  !bookingData.end.date || !bookingData.end.time) {
                  return 0;
              }
              
              const startDT = getDateTime(bookingData.start.date, bookingData.start.time);
              const endDT = getDateTime(bookingData.end.date, bookingData.end.time);
              
              const diffMs = endDT - startDT;
              const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
              
              return diffHours;
          }

          /* --- General Navigation (Previous Buttons) --- */
          document.querySelectorAll('.prev-step').forEach(btn => {
              btn.addEventListener('click', (e) => {
                  e.preventDefault();
                  if(currentStep > 1) {
                      goToStep(currentStep - 1);
                  }
              });
          });

          // Auto-fill guest form if user is logged in
          <?php if(isset($_SESSION['user_id'])): ?>
          document.addEventListener('DOMContentLoaded', function() {
              // Pre-fill the guest form with session data
              document.getElementById('guest-name').value = '<?php echo addslashes($_SESSION["user_name"]); ?>';
              document.getElementById('guest-email').value = '<?php echo addslashes($_SESSION["user_email"]); ?>';
              document.getElementById('guest-phone').value = '<?php echo isset($_SESSION["user_phone"]) ? addslashes($_SESSION["user_phone"]) : ""; ?>';
              
              // If user is logged in, automatically select guest option
              setTimeout(function() {
                  const guestOption = document.querySelector('[data-action="guest"]');
                  if (guestOption) {
                      guestOption.click();
                  }
              }, 500);
          });
          <?php endif; ?>

      });
    </script>
  
</body>
</html>