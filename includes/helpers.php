<?php
/**
 * helpers.php
 * Utilitaires et constantes du système SGA
 */

// =====================================================================
// CONSTANTES GLOBALES
// =====================================================================

define('BASE_DIR', dirname(__DIR__));
define('DATA_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'data');
define('LOGS_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'logs');

define('JOURS', ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi']);
define('CRENEAUX', [
    'C1' => ['debut' => '08:00', 'fin' => '12:00', 'label' => '08h00 – 12h00'],
    'C2' => ['debut' => '13:00', 'fin' => '17:00', 'label' => '13h00 – 17h00'],
]);

// =====================================================================
// UTILITAIRES
// =====================================================================

/**
 * Enregistre un message d'erreur dans le fichier log.
 * @param string $msg Message d'erreur
 */
function log_erreur($msg) {
    $logs_file = LOGS_DIR . DIRECTORY_SEPARATOR . 'sga_erreurs.log';
    $ligne = "[" . date('Y-m-d H:i:s') . "] ERREUR : $msg\n";
    
    // Créer le dossier logs s'il n'existe pas
    if (!is_dir(LOGS_DIR)) {
        @mkdir(LOGS_DIR, 0755, true);
    }
    
    file_put_contents($logs_file, $ligne, FILE_APPEND | LOCK_EX);
}

/**
 * Retourne les créneaux disponibles sous forme de liste.
 * @return array Liste des créneaux "Jour_Code"
 */
function get_creneaux_disponibles() {
    $creneaux = [];
    foreach (JOURS as $jour) {
        foreach (array_keys(CRENEAUX) as $code) {
            $creneaux[] = $jour . '_' . $code;
        }
    }
    return $creneaux;
}

/**
 * Retourne les statistiques globales du planning.
 * @param array $planning Planning
 * @param array $salles   Salles
 * @return array Statistiques
 */
function get_statistiques($planning, $salles) {
    $total_creneaux = count(JOURS) * count(CRENEAUX) * count($salles);
    $utilises = count($planning);
    return [
        'total_affectations'   => $utilises,
        'taux_remplissage'     => $total_creneaux > 0 ? round($utilises / $total_creneaux * 100, 1) : 0,
        'total_creneaux_dispo' => $total_creneaux,
    ];
}

/**
 * Formate une date au format français.
 * @param string $format Format de date
 * @return string Date formatée
 */
function date_fr($format = 'd/m/Y H:i:s') {
    return strftime(str_replace(['Y', 'm', 'd'], ['%Y', '%m', '%d'], $format), time());
}

/**
 * Affiche un message d'alerte HTML.
 * @param string $message   Message à afficher
 * @param string $type      Type d'alerte (success, warning, danger, info)
 * @return string HTML de l'alerte
 */
function afficher_alerte($message, $type = 'info') {
    $classes = [
        'success' => 'alert alert-success',
        'warning' => 'alert alert-warning',
        'danger'  => 'alert alert-danger',
        'info'    => 'alert alert-info',
    ];
    $classe = $classes[$type] ?? 'alert alert-info';
    return "<div class=\"$classe\" role=\"alert\">$message</div>";
}

/**
 * Échappe le HTML et retourne une chaîne sûre.
 * @param string $str Chaîne à échapper
 * @return string Chaîne échappée
 */
function safe($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
