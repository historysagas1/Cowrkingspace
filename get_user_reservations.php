<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo '<div class="text-center py-8 text-red-500">Non autorisé</div>';
    exit();
}

$email = $_SESSION['user_email'];
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'upcoming';

$sql = "SELECT * FROM reservation WHERE email = '$email' ";
switch($filter) {
    case 'upcoming':
        $sql .= "AND Date_Debut > NOW() ";
        break;
    case 'past':
        $sql .= "AND Date_Debut <= NOW() ";
        break;
}
$sql .= "ORDER BY Date_Debut DESC";

$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    echo '<div class="text-center py-8">';
    echo '<span class="iconify inline-block text-4xl text-slate-400" data-icon="lucide:calendar-x"></span>';
    echo '<h3 class="mt-4 text-base font-medium text-slate-900 dark:text-white">Aucune réservation</h3>';
    echo '<p class="mt-2 text-sm text-slate-600 dark:text-slate-400">';
    echo $filter == 'upcoming' ? 'Vous n\'avez pas de réservation à venir.' : 'Aucune réservation passée.';
    echo '</p>';
    echo '</div>';
    exit();
}

while ($reservation = mysqli_fetch_assoc($result)) {
    $date = new DateTime($reservation['Date_Debut']);
    $end_date = clone $date;
    $end_date->modify('+'.$reservation['dureé'].' hours');
    
    $status_class = '';
    switch($reservation['Statut']) {
        case 'confirmée':
            $status_class = 'text-green-600 dark:text-green-400';
            break;
        case 'en attente':
            $status_class = 'text-orange-500';
            break;
        case 'annulée':
            $status_class = 'text-red-600';
            break;
        default:
            $status_class = 'text-slate-500';
    }
    ?>
    <div class="group p-4 rounded-xl border border-slate-200 dark:border-white/5 bg-white dark:bg-slate-900 hover:border-brand-primary/50 transition-all cursor-pointer">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-500">
                    <?php if ($reservation['espace_type'] == 'Bureau Privé'): ?>
                        <span class="iconify" data-icon="lucide:monitor" data-width="20"></span>
                    <?php elseif ($reservation['espace_type'] == 'Salle Réunion'): ?>
                        <span class="iconify" data-icon="lucide:users" data-width="20"></span>
                    <?php elseif ($reservation['espace_type'] == 'Open Space'): ?>
                        <span class="iconify" data-icon="lucide:briefcase" data-width="20"></span>
                    <?php else: ?>
                        <span class="iconify" data-icon="lucide:home" data-width="20"></span>
                    <?php endif; ?>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-slate-900 dark:text-white"><?php echo htmlspecialchars($reservation['espace_type']); ?></h4>
                    <div class="flex items-center gap-3 mt-1">
                        <span class="text-xs text-slate-500 flex items-center gap-1">
                            <span class="iconify" data-icon="lucide:calendar" data-width="12"></span> 
                            <?php echo $date->format('d M'); ?>
                        </span>
                        <span class="text-xs text-slate-500 flex items-center gap-1">
                            <span class="iconify" data-icon="lucide:clock" data-width="12"></span> 
                            <?php echo $date->format('H:i'); ?> - <?php echo $end_date->format('H:i'); ?>
                        </span>
                        <span class="text-xs text-slate-500 flex items-center gap-1">
                            <span class="iconify" data-icon="lucide:clock" data-width="12"></span> 
                            <?php echo $reservation['dureé']; ?>h
                        </span>
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-between md:justify-end gap-6 flex-1">
                <div class="text-right">
                    <p class="text-sm font-semibold text-slate-900 dark:text-white"><?php echo $reservation['prix']; ?></p>
                    <p class="text-xs <?php echo $status_class; ?>"><?php echo htmlspecialchars($reservation['Statut']); ?></p>
                </div>
                <button onclick="showReservationDetails(<?php echo $reservation['id_reservation']; ?>)" class="text-slate-400 hover:text-brand-primary transition-colors p-2 hover:bg-slate-50 dark:hover:bg-white/5 rounded-lg">
                    <span class="iconify" data-icon="lucide:chevron-right" data-width="18"></span>
                </button>
            </div>
        </div>
    </div>
    <?php
}
?>