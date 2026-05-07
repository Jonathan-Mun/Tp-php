<?php
/**
 * fonctions_lecture.php
 * Fonctions de chargement des données depuis les fichiers JSON
 */

/**
 * Charge les salles depuis un fichier JSON.
 * @param string $chemin_fichier Chemin vers salles.json
 * @return array Tableau associatif indexé par id de salle, ou [] en cas d'erreur
 */
function charger_salles($chemin_fichier) {
    if (!file_exists($chemin_fichier)) {
        log_erreur("Fichier introuvable : $chemin_fichier");
        return [];
    }
    $contenu = file_get_contents($chemin_fichier);
    if ($contenu === false) {
        log_erreur("Impossible de lire : $chemin_fichier");
        return [];
    }
    $data = json_decode($contenu, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        log_erreur("JSON malformé dans $chemin_fichier : " . json_last_error_msg());
        return [];
    }
    if (!is_array($data)) {
        log_erreur("Format JSON invalide pour les salles");
        return [];
    }

    $salles = [];
    foreach ($data as $i => $salle) {
        foreach (['id', 'designation', 'capacite'] as $champ) {
            if (!isset($salle[$champ])) {
                log_erreur("Champ '$champ' manquant à l'entrée $i de $chemin_fichier");
                continue 2;
            }
        }
        if (!is_numeric($salle['capacite']) || (int)$salle['capacite'] <= 0) {
            log_erreur("Capacité invalide pour la salle {$salle['id']}");
            continue;
        }
        $salles[$salle['id']] = [
            'id'          => $salle['id'],
            'designation' => trim($salle['designation']),
            'capacite'    => (int)$salle['capacite'],
        ];
    }
    return $salles;
}

/**
 * Charge les promotions depuis un fichier JSON.
 * @param string $chemin_fichier Chemin vers promotions.json
 * @return array Tableau associatif indexé par id de promotion
 */
function charger_promotions($chemin_fichier) {
    if (!file_exists($chemin_fichier)) {
        log_erreur("Fichier introuvable : $chemin_fichier");
        return [];
    }
    $contenu = file_get_contents($chemin_fichier);
    if ($contenu === false) {
        log_erreur("Impossible de lire : $chemin_fichier");
        return [];
    }
    $data = json_decode($contenu, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        log_erreur("JSON malformé dans $chemin_fichier : " . json_last_error_msg());
        return [];
    }
    if (!is_array($data)) {
        log_erreur("Format JSON invalide pour les promotions");
        return [];
    }

    $promotions = [];
    foreach ($data as $i => $p) {
        foreach (['id', 'libelle', 'effectif'] as $champ) {
            if (!isset($p[$champ])) {
                log_erreur("Champ '$champ' manquant à l'entrée $i de $chemin_fichier");
                continue 2;
            }
        }
        if (!is_numeric($p['effectif']) || (int)$p['effectif'] <= 0) {
            log_erreur("Effectif invalide pour la promotion {$p['id']}");
            continue;
        }
        $promotions[$p['id']] = [
            'id'       => $p['id'],
            'libelle'  => trim($p['libelle']),
            'effectif' => (int)$p['effectif'],
        ];
    }
    return $promotions;
}

/**
 * Charge les cours depuis un fichier JSON.
 * @param string $chemin_fichier Chemin vers cours.json
 * @return array Tableau associatif indexé par id de cours
 */
function charger_cours($chemin_fichier) {
    if (!file_exists($chemin_fichier)) {
        log_erreur("Fichier introuvable : $chemin_fichier");
        return [];
    }
    $contenu = file_get_contents($chemin_fichier);
    if ($contenu === false) {
        log_erreur("Impossible de lire : $chemin_fichier");
        return [];
    }
    $data = json_decode($contenu, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        log_erreur("JSON malformé dans $chemin_fichier : " . json_last_error_msg());
        return [];
    }
    if (!is_array($data)) {
        log_erreur("Format JSON invalide pour les cours");
        return [];
    }

    $cours = [];
    foreach ($data as $i => $c) {
        foreach (['id', 'intitule', 'volume_hebdo', 'promotion', 'type'] as $champ) {
            if (!isset($c[$champ])) {
                log_erreur("Champ '$champ' manquant à l'entrée $i de $chemin_fichier");
                continue 2;
            }
        }
        if (!is_numeric($c['volume_hebdo']) || (int)$c['volume_hebdo'] <= 0) {
            log_erreur("Volume hebdo invalide pour le cours {$c['id']}");
            continue;
        }
        $cours[$c['id']] = [
            'id'            => $c['id'],
            'intitule'      => trim($c['intitule']),
            'volume_hebdo'  => (int)$c['volume_hebdo'],
            'promotion'     => $c['promotion'],
            'option'        => $c['option'] ?? null,
            'type'          => $c['type'],
        ];
    }
    return $cours;
}

/**
 * Charge les options depuis un fichier JSON.
 * @param string $chemin_fichier Chemin vers options.json
 * @return array Tableau associatif indexé par id d'option
 */
function charger_options($chemin_fichier) {
    if (!file_exists($chemin_fichier)) {
        log_erreur("Fichier introuvable : $chemin_fichier");
        return [];
    }
    $contenu = file_get_contents($chemin_fichier);
    if ($contenu === false) {
        log_erreur("Impossible de lire : $chemin_fichier");
        return [];
    }
    $data = json_decode($contenu, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        log_erreur("JSON malformé dans $chemin_fichier : " . json_last_error_msg());
        return [];
    }
    if (!is_array($data)) {
        log_erreur("Format JSON invalide pour les options");
        return [];
    }

    $options = [];
    foreach ($data as $i => $o) {
        foreach (['id', 'libelle', 'promotion_parente', 'effectif'] as $champ) {
            if (!isset($o[$champ])) {
                log_erreur("Champ '$champ' manquant à l'entrée $i de $chemin_fichier");
                continue 2;
            }
        }
        if (!is_numeric($o['effectif']) || (int)$o['effectif'] <= 0) {
            log_erreur("Effectif invalide pour l'option {$o['id']}");
            continue;
        }
        $options[$o['id']] = [
            'id'                => $o['id'],
            'libelle'           => trim($o['libelle']),
            'promotion_parente' => $o['promotion_parente'],
            'effectif'          => (int)$o['effectif'],
        ];
    }
    return $options;
}

/**
 * Charge le planning depuis le fichier JSON sauvegardé.
 * @param string $chemin_fichier Chemin vers planning.json
 * @return array Planning ou [] en cas d'erreur
 */
function charger_planning($chemin_fichier) {
    if (!file_exists($chemin_fichier)) {
        return [];
    }
    $contenu = file_get_contents($chemin_fichier);
    if ($contenu === false) {
        log_erreur("Impossible de lire $chemin_fichier");
        return [];
    }
    $data = json_decode($contenu, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        log_erreur("JSON malformé dans planning : " . json_last_error_msg());
        return [];
    }
    return is_array($data) ? $data : [];
}
