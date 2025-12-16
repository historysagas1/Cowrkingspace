<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Récupérer les informations de l'utilisateur
$user_id = $_SESSION['user_id'];
$user_sql = "SELECT * FROM utilisateur WHERE id_utilisateur = $user_id";
$user_result = mysqli_query($conn, $user_sql);

if (!$user_result || mysqli_num_rows($user_result) == 0) {
    session_destroy();
    header("Location: index.php");
    exit();
}

$user = mysqli_fetch_assoc($user_result);

// Récupérer les réservations de l'utilisateur
$email = $_SESSION['user_email'];
$reservations_sql = "SELECT * FROM reservation WHERE email = '$email' ORDER BY Date_Debut DESC";
$reservations_result = mysqli_query($conn, $reservations_sql);

// Calculer les statistiques
$total_reservations = mysqli_num_rows($reservations_result);
mysqli_data_seek($reservations_result, 0); // Réinitialiser le pointeur

$total_depense = 0;
$upcoming_reservations = [];
$past_reservations = [];

$now = new DateTime();
while ($res = mysqli_fetch_assoc($reservations_result)) {
    if (!empty($res['prix'])) {
        $total_depense += floatval(str_replace('€', '', $res['prix']));
    }
    
    // Classer les réservations
    $res_date = new DateTime($res['Date_Debut']);
    if ($res_date > $now) {
        $upcoming_reservations[] = $res;
    } else {
        $past_reservations[] = $res;
    }
}

// Réinitialiser à nouveau pour l'affichage
mysqli_data_seek($reservations_result, 0);

// Déconnexion
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>
<html lang="fr" class="scroll-smooth"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nexus | Mon Espace - <?php echo htmlspecialchars($user['nom_complet']); ?></title>
<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&amp;display=swap" rel="stylesheet">
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<!-- Iconify -->
<script src="https://code.iconify.design/3/3.1.0/iconify.min.js"></script>

<style>
body {
font-feature-settings: "cv02", "cv03", "cv04", "cv11";
-webkit-font-smoothing: antialiased;
}
/* Custom Scrollbar */
::-webkit-scrollbar { width: 4px; height: 4px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 2px; }
.dark ::-webkit-scrollbar-thumb { background: #334155; }
/* Hide default checkbox/radio */
.custom-toggle-input { display: none; }
/* Custom Toggle Switch */
.custom-toggle-label {
position: relative;
display: inline-block;
width: 36px;
height: 20px;
background-color: #e2e8f0;
border-radius: 9999px;
transition: all 0.2s ease;
cursor: pointer;
}
.dark .custom-toggle-label { background-color: #334155; }
.custom-toggle-label::after {
content: '';
position: absolute;
width: 16px;
height: 16px;
border-radius: 50%;
background-color: white;
top: 2px;
left: 2px;
transition: all 0.2s cubic-bezier(0.4, 0.0, 0.2, 1);
box-shadow: 0 1px 2px rgba(0,0,0,0.2);
}
.custom-toggle-input:checked + .custom-toggle-label {
background-color: #4f49ab;
}
.custom-toggle-input:checked + .custom-toggle-label::after {
transform: translateX(16px);
}
/* Tab Transitions */
.tab-content {
display: none;
opacity: 0;
transform: translateY(4px);
transition: opacity 0.3s ease, transform 0.3s ease;
}
.tab-content.active {
display: block;
opacity: 1;
transform: translateY(0);
}
/* Chart Bars Animation */
@keyframes growBar {
from { height: 0; }
to { height: var(--h); }
}
.chart-bar {
animation: growBar 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
</style></head>
<body class="text-slate-600 dark:text-slate-400 font-sans selection:bg-brand-primary selection:text-white bg-slate-50 dark:bg-[#020617] transition-colors duration-300 h-screen overflow-hidden flex">

    <!-- Sidebar (Desktop) -->
    <aside class="w-64 border-r border-slate-200 dark:border-white/5 bg-white dark:bg-[#020617] hidden md:flex flex-col z-20">
        <!-- Brand -->
        <div class="h-16 flex items-center px-6 border-b border-slate-100 dark:border-white/5">
            <a href="index.php" class="flex items-center gap-2 group cursor-pointer">
                <div class="w-6 h-6 rounded bg-brand-primary flex items-center justify-center text-white shadow-glow">
                    <span class="iconify" data-icon="lucide:box" data-width="14"></span>
                </div>
                <span class="text-sm font-semibold tracking-tight text-slate-900 dark:text-white">NEXUS</span>
            </a>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-3 py-6 space-y-1">
            <button onclick="switchTab('overview')" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-all text-brand-primary bg-brand-primary/5 dark:bg-brand-primary/10" data-target="overview">
                <span class="iconify" data-icon="lucide:layout-dashboard" data-width="18"></span>
                Vue d'ensemble
            </button>
            <button onclick="switchTab('reservations')" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-all text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white" data-target="reservations">
                <span class="iconify" data-icon="lucide:calendar-clock" data-width="18"></span>
                Réservations
            </button>
            <button onclick="switchTab('stats')" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-all text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white" data-target="stats">
                <span class="iconify" data-icon="lucide:bar-chart-3" data-width="18"></span>
                Statistiques
            </button>
        </nav>

        <!-- Bottom Actions -->
        <div class="p-3 border-t border-slate-100 dark:border-white/5 space-y-1">
            <button onclick="switchTab('settings')" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-all text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white" data-target="settings">
                <span class="iconify" data-icon="lucide:settings" data-width="18"></span>
                Paramètres
            </button>
            <div class="pt-2 mt-2 border-t border-slate-100 dark:border-white/5">
                <div class="flex items-center gap-3 px-3 py-2">
                    <div class="w-8 h-8 rounded-full bg-brand-primary flex items-center justify-center text-white text-sm font-bold">
                        <?php echo substr($user['nom_complet'], 0, 1); ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-medium text-slate-900 dark:text-white truncate"><?php echo htmlspecialchars($user['nom_complet']); ?></p>
                        <p class="text-xs text-slate-500 truncate"><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    <a href="?logout=true" class="text-slate-400 hover:text-red-600 dark:hover:text-red-400">
                        <span class="iconify" data-icon="lucide:log-out" data-width="16"></span>
                    </a>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-full relative overflow-hidden">
        <!-- Header -->
        <header class="h-16 flex items-center justify-between px-6 border-b border-slate-200 dark:border-white/5 bg-white/80 dark:bg-[#020617]/80 backdrop-blur-sm z-10">
            <div class="flex items-center gap-4">
                <button id="mobileMenuToggle" class="md:hidden text-slate-500 hover:text-slate-900 dark:hover:text-white">
                    <span class="iconify" data-icon="lucide:menu" data-width="20"></span>
                </button>
                <div class="flex flex-col">
                    <span class="text-xs text-slate-500 font-medium">Espace Membre</span>
                    <h1 id="page-title" class="text-sm font-semibold text-slate-900 dark:text-white tracking-tight">Vue d'ensemble</h1>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <button id="themeToggle" class="w-8 h-8 rounded-full hover:bg-slate-100 dark:hover:bg-white/5 flex items-center justify-center text-slate-500 transition-colors">
                    <span class="iconify block dark:hidden" data-icon="lucide:moon" data-width="16"></span>
                    <span class="iconify hidden dark:block" data-icon="lucide:sun" data-width="16"></span>
                </button>
                <a href="index.php#booking" class="flex items-center gap-2 px-3 py-1.5 bg-brand-primary text-white text-xs font-medium rounded-md hover:bg-brand-light transition-colors">
                    <span class="iconify" data-icon="lucide:plus" data-width="14"></span>
                    Nouvelle Réservation
                </a>
            </div>
        </header>

        <!-- Scrollable Area -->
        <div class="flex-1 overflow-y-auto p-6 md:p-8 relative">
            
            <!-- OVERVIEW TAB -->
            <div id="overview" class="tab-content active max-w-5xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                    <!-- Stat Card -->
                    <div class="p-5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/5 shadow-sm">
                        <div class="flex items-start justify-between mb-4">
                            <div class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-brand-primary">
                                <span class="iconify" data-icon="lucide:calendar" data-width="20"></span>
                            </div>
                            <?php if ($total_reservations > 0): ?>
                            <span class="text-xs font-medium text-green-600 bg-green-50 dark:bg-green-500/10 dark:text-green-400 px-2 py-0.5 rounded-full">Active</span>
                            <?php else: ?>
                            <span class="text-xs font-medium text-slate-400 px-2 py-0.5 rounded-full">Aucune</span>
                            <?php endif; ?>
                        </div>
                        <div class="space-y-1">
                            <p class="text-xs font-medium text-slate-500">Réservations</p>
                            <h3 class="text-2xl font-semibold text-slate-900 dark:text-white tracking-tight"><?php echo $total_reservations; ?></h3>
                        </div>
                    </div>
                    <!-- Stat Card -->
                    <div class="p-5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/5 shadow-sm">
                        <div class="flex items-start justify-between mb-4">
                            <div class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-brand-primary">
                                <span class="iconify" data-icon="lucide:credit-card" data-width="20"></span>
                            </div>
                            <span class="text-xs font-medium text-slate-400">Total</span>
                        </div>
                        <div class="space-y-1">
                            <p class="text-xs font-medium text-slate-500">Dépenses totales</p>
                            <h3 class="text-2xl font-semibold text-slate-900 dark:text-white tracking-tight"><?php echo number_format($total_depense, 2); ?> €</h3>
                        </div>
                    </div>
                    <!-- Stat Card -->
                    <div class="p-5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/5 shadow-sm">
                        <div class="flex items-start justify-between mb-4">
                            <div class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-brand-primary">
                                <span class="iconify" data-icon="lucide:clock" data-width="20"></span>
                            </div>
                        </div>
                        <div class="space-y-1">
                            <p class="text-xs font-medium text-slate-500">Prochaine réservation</p>
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white tracking-tight">
                                <?php 
                                if (!empty($upcoming_reservations)) {
                                    $next = reset($upcoming_reservations);
                                    $date = new DateTime($next['Date_Debut']);
                                    echo $date->format('d/m/Y H:i');
                                } else {
                                    echo 'Aucune';
                                }
                                ?>
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Next Reservation Detailed -->
                    <?php if (!empty($upcoming_reservations)): 
                        $next_reservation = reset($upcoming_reservations);
                        $res_date = new DateTime($next_reservation['Date_Debut']);
                        $res_end = clone $res_date;
                        $res_end->modify('+'.$next_reservation['dureé'].' hours');
                    ?>
                    <div class="lg:col-span-2 p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/5 shadow-sm">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Prochaine Session</h3>
                            <button onclick="switchTab('reservations')" class="text-xs font-medium text-brand-primary hover:text-brand-light transition-colors">Voir détails</button>
                        </div>
                        
                        <div class="flex flex-col md:flex-row gap-6 items-start">
                            <div class="w-full md:w-48 h-32 rounded-lg bg-slate-100 dark:bg-slate-800 bg-cover bg-center flex items-center justify-center">
                                <?php if ($next_reservation['espace_type'] == 'Bureau Privé'): ?>
                                    <span class="iconify text-slate-400" data-icon="lucide:monitor" data-width="48"></span>
                                <?php elseif ($next_reservation['espace_type'] == 'Salle Réunion'): ?>
                                    <span class="iconify text-slate-400" data-icon="lucide:users" data-width="48"></span>
                                <?php else: ?>
                                    <span class="iconify text-slate-400" data-icon="lucide:briefcase" data-width="48"></span>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 space-y-4">
                                <div>
                                    <h4 class="text-base font-medium text-slate-900 dark:text-white"><?php echo htmlspecialchars($next_reservation['espace_type']); ?> - <?php echo htmlspecialchars($next_reservation['espace_detail']); ?></h4>
                                    <p class="text-xs text-slate-500">Nexus Coworking • Lyon Part-Dieu</p>
                                </div>
                                <div class="flex flex-wrap gap-4">
                                    <div class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                        <span class="iconify" data-icon="lucide:calendar" data-width="14"></span>
                                        <span><?php echo $res_date->format('d M Y'); ?></span>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                        <span class="iconify" data-icon="lucide:clock" data-width="14"></span>
                                        <span><?php echo $res_date->format('H:i'); ?> - <?php echo $res_end->format('H:i'); ?> (<?php echo $next_reservation['dureé']; ?>h)</span>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                        <span class="iconify" data-icon="lucide:credit-card" data-width="14"></span>
                                        <span><?php echo $next_reservation['prix']; ?></span>
                                    </div>
                                </div>
                                <div class="flex gap-2 pt-1">
                                    <span class="px-2 py-1 rounded text-xxs font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-white/10">Wifi Haut Débit</span>
                                    <span class="px-2 py-1 rounded text-xxs font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-white/10">Café Inclus</span>
                                    <span class="px-2 py-1 rounded text-xxs font-medium bg-green-100 dark:bg-green-500/20 text-green-600 dark:text-green-400 border border-green-200 dark:border-green-500/20">
                                        <?php echo htmlspecialchars($next_reservation['Statut']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="lg:col-span-2 p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/5 shadow-sm">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Prochaine Session</h3>
                        </div>
                        <div class="text-center py-8">
                            <span class="iconify inline-block text-4xl text-slate-400" data-icon="lucide:calendar-x"></span>
                            <h3 class="mt-4 text-base font-medium text-slate-900 dark:text-white">
                                Aucune réservation à venir
                            </h3>
                            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                Vous n'avez pas de réservation prévue.
                            </p>
                            <a href="index.php#booking" class="mt-4 inline-block bg-brand-primary text-white px-4 py-2 rounded-lg hover:bg-brand-dark transition-colors text-sm">
                                Réserver maintenant
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Quick Actions -->
                    <div class="p-6 rounded-xl bg-gradient-to-br from-[#4f49ab] to-[#36327a] text-white shadow-glow">
                        <h3 class="text-sm font-semibold mb-1">Besoin d'espace ?</h3>
                        <p class="text-xs text-indigo-200 mb-6">Réservez votre prochain bureau en quelques clics.</p>
                        <a href="index.php#booking" class="block w-full py-2.5 bg-white text-brand-dark font-medium text-sm rounded-lg hover:bg-indigo-50 transition-colors shadow-sm mb-3 text-center">
                            Nouvelle Réservation
                        </a>
                        <button onclick="switchTab('reservations')" class="w-full py-2.5 bg-indigo-500/30 border border-white/10 text-white font-medium text-sm rounded-lg hover:bg-indigo-500/40 transition-colors">
                            Voir mes réservations
                        </button>
                    </div>
                </div>

                <!-- Recent Reservations Preview -->
                <div class="mt-8">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-4">Dernières Réservations</h3>
                    <?php if ($total_reservations > 0): ?>
                    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-white/5 bg-white dark:bg-slate-900">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 dark:bg-white/5 border-b border-slate-200 dark:border-white/5">
                                <tr>
                                    <th class="px-6 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider">Réservation</th>
                                    <th class="px-6 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider">Espace</th>
                                    <th class="px-6 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider text-right">Montant</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                <?php 
                                $count = 0;
                                mysqli_data_seek($reservations_result, 0);
                                while ($reservation = mysqli_fetch_assoc($reservations_result) && $count < 5): 
                                    $count++;
                                    $date = new DateTime($reservation['Date_Debut']);
                                ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition-colors">
                                    <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">#<?php echo $reservation['id_reservation']; ?></td>
                                    <td class="px-6 py-4 text-slate-500"><?php echo htmlspecialchars($reservation['espace_type']); ?></td>
                                    <td class="px-6 py-4 text-slate-500"><?php echo $date->format('d/m/Y H:i'); ?></td>
                                    <td class="px-6 py-4 text-right font-medium text-slate-900 dark:text-white"><?php echo $reservation['prix']; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-8 border border-slate-200 dark:border-white/5 bg-white dark:bg-slate-900 rounded-xl">
                        <span class="iconify inline-block text-4xl text-slate-400" data-icon="lucide:calendar-x"></span>
                        <h3 class="mt-4 text-base font-medium text-slate-900 dark:text-white">
                            Aucune réservation
                        </h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            Vous n'avez pas encore effectué de réservation.
                        </p>
                        <a href="index.php#booking" class="mt-4 inline-block bg-brand-primary text-white px-4 py-2 rounded-lg hover:bg-brand-dark transition-colors text-sm">
                            Réserver maintenant
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RESERVATIONS TAB -->
            <div id="reservations" class="tab-content max-w-5xl mx-auto">
                 <div class="flex justify-between items-center mb-6">
                    <div class="flex gap-2">
                        <button id="tab-upcoming" class="px-3 py-1.5 text-xs font-medium rounded-md bg-slate-900 text-white dark:bg-white dark:text-slate-900" onclick="showReservations('upcoming')">À venir</button>
                        <button id="tab-past" class="px-3 py-1.5 text-xs font-medium rounded-md text-slate-500 hover:bg-slate-100 dark:hover:bg-white/5" onclick="showReservations('past')">Passées</button>
                        <button id="tab-all" class="px-3 py-1.5 text-xs font-medium rounded-md text-slate-500 hover:bg-slate-100 dark:hover:bg-white/5" onclick="showReservations('all')">Toutes</button>
                    </div>
                    <a href="index.php#booking" class="flex items-center gap-2 px-3 py-1.5 bg-brand-primary text-white text-xs font-medium rounded-md hover:bg-brand-light transition-colors">
                        <span class="iconify" data-icon="lucide:plus" data-width="14"></span>
                        Réserver
                    </a>
                </div>

                <div id="reservations-container" class="space-y-4">
                    <!-- Les réservations seront chargées ici via JavaScript -->
                </div>
            </div>

            <!-- STATS TAB -->
            <div id="stats" class="tab-content max-w-5xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Graph 1 -->
                    <div class="p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/5">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-6">Vos Réservations</h3>
                        <div class="h-48 flex items-center justify-center">
                            <div class="text-center">
                                <div class="text-4xl font-bold text-slate-900 dark:text-white mb-2"><?php echo $total_reservations; ?></div>
                                <p class="text-sm text-slate-500">Réservations au total</p>
                                <p class="text-xs text-slate-400 mt-1"><?php echo count($upcoming_reservations); ?> à venir, <?php echo count($past_reservations); ?> passées</p>
                            </div>
                        </div>
                    </div>

                    <!-- Graph 2 -->
                    <div class="p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/5">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-6">Dépenses totales</h3>
                        <div class="h-48 flex items-center justify-center">
                            <div class="text-center">
                                <div class="text-4xl font-bold text-green-600 dark:text-green-400 mb-2"><?php echo number_format($total_depense, 2); ?>€</div>
                                <p class="text-sm text-slate-500">Montant total dépensé</p>
                                <p class="text-xs text-slate-400 mt-1">Moyenne: <?php echo $total_reservations > 0 ? number_format($total_depense / $total_reservations, 2) : '0'; ?>€/réservation</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Detailed Statistics -->
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-white/5 p-6">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-6">Détails par type d'espace</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 dark:bg-white/5">
                                <tr>
                                    <th class="px-4 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider">Type d'espace</th>
                                    <th class="px-4 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider text-center">Nombre</th>
                                    <th class="px-4 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider text-right">Total dépensé</th>
                                    <th class="px-4 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider text-right">Moyenne</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                <?php
                                // Calculer les statistiques par type d'espace
                                $space_stats = [];
                                mysqli_data_seek($reservations_result, 0);
                                while ($res = mysqli_fetch_assoc($reservations_result)) {
                                    $type = $res['espace_type'];
                                    $price = floatval(str_replace('€', '', $res['prix']));
                                    
                                    if (!isset($space_stats[$type])) {
                                        $space_stats[$type] = ['count' => 0, 'total' => 0];
                                    }
                                    $space_stats[$type]['count']++;
                                    $space_stats[$type]['total'] += $price;
                                }
                                
                                foreach ($space_stats as $type => $stats):
                                ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-white/5">
                                    <td class="px-4 py-3 font-medium text-slate-900 dark:text-white"><?php echo htmlspecialchars($type); ?></td>
                                    <td class="px-4 py-3 text-center text-slate-600 dark:text-slate-400"><?php echo $stats['count']; ?></td>
                                    <td class="px-4 py-3 text-right font-medium text-slate-900 dark:text-white"><?php echo number_format($stats['total'], 2); ?>€</td>
                                    <td class="px-4 py-3 text-right text-slate-600 dark:text-slate-400">
                                        <?php echo number_format($stats['total'] / $stats['count'], 2); ?>€
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- SETTINGS TAB -->
            <div id="settings" class="tab-content max-w-3xl mx-auto">
                <div class="space-y-6">
                    <!-- Profile Section -->
                    <div class="p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/5">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-1">Informations personnelles</h3>
                        <p class="text-xs text-slate-500 mb-6">Gérez vos informations de base et coordonnées.</p>

                        <form id="profileForm" method="POST" action="update_profile.php">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nom complet</label>
                                    <input type="text" name="nom_complet" value="<?php echo htmlspecialchars($user['nom_complet']); ?>" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-1 focus:ring-brand-primary focus:border-brand-primary outline-none transition-all text-slate-900 dark:text-white" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Téléphone</label>
                                    <input type="tel" name="telephone" value="<?php echo htmlspecialchars($user['telephone']); ?>" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-1 focus:ring-brand-primary focus:border-brand-primary outline-none transition-all text-slate-900 dark:text-white">
                                </div>
                            </div>
                            <div class="mb-6">
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                                <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-1 focus:ring-brand-primary focus:border-brand-primary outline-none transition-all text-slate-900 dark:text-white" disabled>
                                <p class="text-xs text-slate-500 mt-1">L'email ne peut pas être modifié. Contactez le support pour toute modification.</p>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 bg-brand-primary text-white text-xs font-medium rounded-lg hover:bg-brand-dark transition-colors">
                                    Enregistrer les modifications
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Change Password -->
                    <div class="p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/5">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-1">Changer le mot de passe</h3>
                        <p class="text-xs text-slate-500 mb-6">Mettez à jour votre mot de passe régulièrement.</p>

                        <form id="passwordForm" method="POST" action="update_password.php">
                            <div class="space-y-4 mb-6">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mot de passe actuel</label>
                                    <input type="password" name="current_password" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-1 focus:ring-brand-primary focus:border-brand-primary outline-none transition-all text-slate-900 dark:text-white" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nouveau mot de passe</label>
                                    <input type="password" name="new_password" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-1 focus:ring-brand-primary focus:border-brand-primary outline-none transition-all text-slate-900 dark:text-white" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Confirmer le nouveau mot de passe</label>
                                    <input type="password" name="confirm_password" class="w-full px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm focus:ring-1 focus:ring-brand-primary focus:border-brand-primary outline-none transition-all text-slate-900 dark:text-white" required>
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 bg-brand-primary text-white text-xs font-medium rounded-lg hover:bg-brand-dark transition-colors">
                                    Changer le mot de passe
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Security Section -->
                    <div class="p-6 rounded-xl border border-red-200 dark:border-red-900/30 bg-red-50/50 dark:bg-red-900/10">
                        <h3 class="text-sm font-semibold text-red-600 dark:text-red-400 mb-1">Zone de danger</h3>
                        <p class="text-xs text-red-400/80 mb-4">Ces actions sont irréversibles.</p>
                        <button onclick="confirmDelete()" class="px-4 py-2 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 text-xs font-medium rounded-lg hover:bg-red-100 dark:hover:bg-red-900/20 transition-colors bg-white dark:bg-transparent">
                            Supprimer mon compte
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Mobile Sidebar -->
    <div id="mobileSidebar" class="fixed inset-0 z-50 flex md:hidden transform -translate-x-full transition-transform duration-300">
        <div class="w-64 bg-white dark:bg-[#020617] h-full border-r border-slate-200 dark:border-white/5">
            <div class="h-16 flex items-center justify-between px-6 border-b border-slate-100 dark:border-white/5">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded bg-brand-primary flex items-center justify-center text-white shadow-glow">
                        <span class="iconify" data-icon="lucide:box" data-width="14"></span>
                    </div>
                    <span class="text-sm font-semibold tracking-tight text-slate-900 dark:text-white">NEXUS</span>
                </div>
                <button id="closeMobileMenu" class="text-slate-500 hover:text-slate-900 dark:hover:text-white">
                    <span class="iconify" data-icon="lucide:x" data-width="20"></span>
                </button>
            </div>
            <nav class="px-3 py-6 space-y-1">
                <button onclick="switchTab('overview')" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-all text-brand-primary bg-brand-primary/5 dark:bg-brand-primary/10" data-target="overview">
                    <span class="iconify" data-icon="lucide:layout-dashboard" data-width="18"></span>
                    Vue d'ensemble
                </button>
                <button onclick="switchTab('reservations')" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-all text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white" data-target="reservations">
                    <span class="iconify" data-icon="lucide:calendar-clock" data-width="18"></span>
                    Réservations
                </button>
                <button onclick="switchTab('stats')" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-all text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white" data-target="stats">
                    <span class="iconify" data-icon="lucide:bar-chart-3" data-width="18"></span>
                    Statistiques
                </button>
                <button onclick="switchTab('settings')" class="nav-item w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-all text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white" data-target="settings">
                    <span class="iconify" data-icon="lucide:settings" data-width="18"></span>
                    Paramètres
                </button>
            </nav>
        </div>
        <div class="flex-1 bg-black/50" onclick="closeMobileMenu()"></div>
    </div>

    <script>
        // Theme Toggle Logic
        const themeToggleBtn = document.getElementById('themeToggle');
        
        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            }
        }

        // Init theme
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
        themeToggleBtn.addEventListener('click', toggleTheme);

        // Tab Switching Logic (SPA feel)
        function switchTab(tabId) {
            // Update Sidebar State
            document.querySelectorAll('.nav-item').forEach(el => {
                if(el.dataset.target === tabId) {
                    el.classList.remove('text-slate-600', 'dark:text-slate-400', 'hover:bg-slate-50', 'dark:hover:bg-white/5', 'hover:text-slate-900');
                    el.classList.add('text-brand-primary', 'bg-brand-primary/5', 'dark:bg-brand-primary/10');
                } else {
                    el.classList.add('text-slate-600', 'dark:text-slate-400', 'hover:bg-slate-50', 'dark:hover:bg-white/5', 'hover:text-slate-900');
                    el.classList.remove('text-brand-primary', 'bg-brand-primary/5', 'dark:bg-brand-primary/10');
                }
            });

            // Update Content Visibility
            document.querySelectorAll('.tab-content').forEach(el => {
                el.classList.remove('active');
            });
            const activeTab = document.getElementById(tabId);
            activeTab.classList.add('active');

            // Update Header Title
            const titles = {
                'overview': "Vue d'ensemble",
                'reservations': 'Mes Réservations',
                'stats': 'Statistiques',
                'settings': 'Paramètres du compte'
            };
            document.getElementById('page-title').textContent = titles[tabId];
            
            // Load reservations if on reservations tab
            if (tabId === 'reservations') {
                showReservations('upcoming');
            }
            
            // Close mobile menu if open
            closeMobileMenu();
        }

        // Mobile menu functions
        document.getElementById('mobileMenuToggle').addEventListener('click', function() {
            document.getElementById('mobileSidebar').classList.remove('-translate-x-full');
        });
        
        document.getElementById('closeMobileMenu').addEventListener('click', closeMobileMenu);
        
        function closeMobileMenu() {
            document.getElementById('mobileSidebar').classList.add('-translate-x-full');
        }

        // Reservation filtering
        let currentReservationFilter = 'upcoming';
        
        function showReservations(filter) {
            currentReservationFilter = filter;
            
            // Update button states
            document.getElementById('tab-upcoming').className = 'px-3 py-1.5 text-xs font-medium rounded-md text-slate-500 hover:bg-slate-100 dark:hover:bg-white/5';
            document.getElementById('tab-past').className = 'px-3 py-1.5 text-xs font-medium rounded-md text-slate-500 hover:bg-slate-100 dark:hover:bg-white/5';
            document.getElementById('tab-all').className = 'px-3 py-1.5 text-xs font-medium rounded-md text-slate-500 hover:bg-slate-100 dark:hover:bg-white/5';
            
            document.getElementById('tab-' + filter).className = 'px-3 py-1.5 text-xs font-medium rounded-md bg-slate-900 text-white dark:bg-white dark:text-slate-900';
            
            // Load reservations
            fetch('get_user_reservations.php?filter=' + filter)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('reservations-container').innerHTML = html;
                })
                .catch(error => {
                    console.error('Error loading reservations:', error);
                    document.getElementById('reservations-container').innerHTML = '<div class="text-center py-8 text-red-500">Erreur de chargement des réservations</div>';
                });
        }

        // Load initial reservations if on reservations tab
        if (document.getElementById('reservations').classList.contains('active')) {
            showReservations('upcoming');
        }

        // Form submission
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('update_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Profil mis à jour avec succès!');
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erreur de connexion');
            });
        });

        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('update_password.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Mot de passe changé avec succès!');
                    this.reset();
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erreur de connexion');
            });
        });

        function confirmDelete() {
            if (confirm('Êtes-vous sûr de vouloir supprimer votre compte ? Cette action est irréversible.')) {
                fetch('delete_account.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Compte supprimé avec succès');
                        window.location.href = 'index.php';
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Erreur de connexion');
                });
            }
        }
    </script>

</body>
</html>