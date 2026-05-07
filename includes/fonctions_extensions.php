<?php
/**
 * fonctions_extensions.php
 * Extensions bonus : détection de conflits, rapports, modifications manueelles
 */

// =====================================================================
// B1 – DÉTECTION DE CONFLITS
// =====================================================================

/**
 * Détecte tous les conflits dans le planning :
 * - Même salle, même créneau, groupes différents
 * - Même groupe, même créneau, cours différents
 * @param array $planning Planning chargé
 * @return array Liste des conflits détectés
 */
function detecter_conflits($planning) {
    $conflits = [];
    $index_salle  = [];
    $index_groupe = [];

    foreach ($planning as $i => $e) {
        $cle_salle  = $e['creneau'] . '|' . $e['salle'];
        $cle_groupe = $e['creneau'] . '|' . $e['groupe'];

        if (isset($index_salle[$cle_salle])) {
            $j = $index_salle[$cle_salle];
            $conflits[] = [
                'type'    => 'conflit_salle',
                'message' => "⚠️ CONFLIT SALLE : {$e['salle']} utilisée sur {$e['creneau']} "
                           . "par '{$planning[$j]['cours_nom']}' ({$planning[$j]['groupe']}) "
                           . "ET '{$e['cours_nom']}' ({$e['groupe']})",
            ];
        } else {
            $index_salle[$cle_salle] = $i;
        }

        if (isset($index_groupe[$cle_groupe])) {
            $j = $index_groupe[$cle_groupe];
            $conflits[] = [
                'type'    => 'conflit_groupe',
                'message' => "⚠️ CONFLIT GROUPE : {$e['groupe']} sur {$e['creneau']} "
                           . "a '{$planning[$j]['cours_nom']}' ET '{$e['cours_nom']}'",
            ];
        } else {
            $index_groupe[$cle_groupe] = $i;
        }
    }

    return $conflits;
}

/**
 * Affiche les conflits en HTML.
 * @param array $planning Planning
 * @return string HTML
 */
function afficher_conflits_html($planning) {
    $conflits = detecter_conflits($planning);
    
    if (empty($conflits)) {
        return '<div class="alert alert-success">✅ Aucun conflit détecté !</div>';
    }
    
    $html = '<div class="alert alert-warning"><h4>⚠️ ' . count($conflits) . ' conflit(s) détecté(s)</h4>';
    $html .= '<ul>';
    foreach ($conflits as $c) {
        $html .= '<li>' . $c['message'] . '</li>';
    }
    $html .= '</ul></div>';
    return $html;
}

// =====================================================================
// B2 – RAPPORT D'OCCUPATION DES SALLES
// =====================================================================

/**
 * Génère un rapport d'occupation des salles.
 * @param array  $planning       Planning chargé
 * @param array  $salles         Salles disponibles
 * @return array Données du rapport
 */
function generer_rapport_occupation($planning, $salles) {
    $total_creneaux = count(JOURS) * count(CRENEAUX); // 5 jours × 2 = 10
    $occupation = [];

    foreach ($salles as $id => $salle) {
        $occupation[$id] = [
            'designation'    => $salle['designation'],
            'capacite'       => $salle['capacite'],
            'occupes'        => 0,
            'libres'         => $total_creneaux,
            'taux'           => 0.0,
        ];
    }

    $creneaux_occupe = [];
    foreach ($planning as $e) {
        $id = $e['salle'];
        if (!isset($occupation[$id])) {
            continue;
        }
        $cle = $e['creneau'];
        if (!isset($creneaux_occupe[$id])) {
            $creneaux_occupe[$id] = [];
        }
        if (!in_array($cle, $creneaux_occupe[$id])) {
            $creneaux_occupe[$id][] = $cle;
            $occupation[$id]['occupes']++;
            $occupation[$id]['libres']--;
        }
    }

    foreach ($occupation as $id => &$data) {
        $data['taux'] = $total_creneaux > 0 
            ? round(($data['occupes'] / $total_creneaux) * 100, 1) 
            : 0.0;
    }
    unset($data);

    return $occupation;
}

/**
 * Affiche le rapport d'occupation en HTML.
 * @param array $planning Planning
 * @param array $salles   Salles
 * @return string HTML
 */
function afficher_rapport_occupation_html($planning, $salles) {
    $rapport = generer_rapport_occupation($planning, $salles);
    
    $html = '<div class="table-responsive mt-4"><h3>🏛️ Rapport d\'occupation des salles</h3>';
    $html .= '<table class="table table-sm table-hover"><thead class="table-light"><tr>';
    $html .= '<th>Salle</th><th>Désignation</th><th>Capacité</th><th>Créneaux</th><th>Occupation</th>';
    $html .= '</tr></thead><tbody>';
    
    foreach ($rapport as $id => $data) {
        $couleur = $data['taux'] < 30 ? 'danger' : ($data['taux'] < 70 ? 'warning' : 'success');
        $html .= '<tr>';
        $html .= '<td><strong>' . safe($id) . '</strong></td>';
        $html .= '<td>' . safe($data['designation']) . '</td>';
        $html .= '<td>' . $data['capacite'] . '</td>';
        $html .= '<td>' . $data['occupes'] . '/' . ($data['occupes'] + $data['libres']) . '</td>';
        $html .= '<td><span class="badge bg-' . $couleur . '">' . $data['taux'] . '%</span></td>';
        $html .= '</tr>';
    }
    
    $html .= '</tbody></table></div>';
    return $html;
}

/**
 * Sauvegarde le rapport d'occupation dans un fichier TXT.
 * @param array  $planning     Planning
 * @param array  $salles       Salles
 * @param string $chemin_fichier Chemin du fichier rapport
 * @return bool true si succès
 */
function sauvegarder_rapport_occupation($planning, $salles, $chemin_fichier) {
    $rapport = generer_rapport_occupation($planning, $salles);
    
    $lignes = [
        "╔════════════════════════════════════════════════════════════════════╗",
        "║    RAPPORT D'OCCUPATION DES SALLES – SGA UPC/FSI 2025-2026        ║",
        "╚════════════════════════════════════════════════════════════════════╝",
        "",
        "Généré le : " . date('d/m/Y à H:i:s'),
        "Total créneaux disponibles par salle : " . (count(JOURS) * count(CRENEAUX)),
        "",
        sprintf("%-12s %-35s %8s %8s %8s %7s",
            'SALLE', 'DÉSIGNATION', 'CAP.', 'OCCUPÉS', 'LIBRES', 'TAUX%'),
        str_repeat('─', 80),
    ];

    foreach ($rapport as $id => $data) {
        $lignes[] = sprintf("%-12s %-35s %8d %8d %8d %6.1f%%",
            $id,
            substr($data['designation'], 0, 34),
            $data['capacite'],
            $data['occupes'],
            $data['libres'],
            $data['taux']
        );
    }
    
    $lignes[] = "";
    $lignes[] = str_repeat('─', 80);
    $lignes[] = "✅ Rapport généré par SGA";

    $ok = file_put_contents($chemin_fichier, implode("\n", $lignes));
    return $ok !== false;
}

// =====================================================================
// B3 – MODIFICATION MANUELLE D'UNE AFFECTATION
// =====================================================================

/**
 * Modifie manuellement une affectation dans le planning avec vérification des contraintes.
 * @param array  $planning      Planning actuel (référence)
 * @param int    $index         Index de l'entrée à modifier
 * @param string $nouvelle_salle Nouvelle salle souhaitée
 * @param string $nouveau_creneau Nouveau créneau souhaité (ex: "Mardi_C1")
 * @param array  $salles        Salles disponibles
 * @param array  $promotions    Promotions
 * @param array  $options       Options
 * @return array ['succes'=>bool, 'message'=>string]
 */
function modifier_affectation(&$planning, $index, $nouvelle_salle, $nouveau_creneau, 
                              $salles, $promotions, $options) {
    if (!isset($planning[$index])) {
        return ['succes' => false, 'message' => "❌ Entrée $index introuvable dans le planning."];
    }

    $entree   = $planning[$index];
    $groupe   = $entree['groupe'];
    $cours_id = $entree['cours_id'];

    // Déterminer l'effectif du groupe
    $effectif = 0;
    if (isset($promotions[$groupe])) {
        $effectif = $promotions[$groupe]['effectif'];
    } elseif (isset($options[$groupe])) {
        $effectif = $options[$groupe]['effectif'];
    } else {
        return ['succes' => false, 'message' => "❌ Groupe '$groupe' inconnu."];
    }

    // Vérifier salle valide
    if (!isset($salles[$nouvelle_salle])) {
        return ['succes' => false, 'message' => "❌ Salle '$nouvelle_salle' inconnue."];
    }

    // Vérifier créneau valide
    $parts = explode('_', $nouveau_creneau, 2);
    if (count($parts) < 2 || !in_array($parts[0], JOURS) || !isset(CRENEAUX[$parts[1]])) {
        return ['succes' => false, 'message' => "❌ Créneau '$nouveau_creneau' invalide."];
    }

    // Vérifier capacité
    if (!capacite_suffisante($salles, $nouvelle_salle, $effectif)) {
        $cap = $salles[$nouvelle_salle]['capacite'];
        return ['succes' => false,
                'message' => "❌ Capacité insuffisante : $cap places < $effectif étudiants."];
    }

    // Construire un planning temporaire sans l'entrée actuelle
    $planning_temp = [];
    foreach ($planning as $k => $v) {
        if ($k !== $index) {
            $planning_temp[] = $v;
        }
    }

    // Vérifier disponibilité salle et groupe sur le nouveau créneau
    if (!salle_disponible($planning_temp, $nouvelle_salle, $nouveau_creneau)) {
        return ['succes' => false, 'message' => "❌ Salle '$nouvelle_salle' déjà occupée sur '$nouveau_creneau'."];
    }
    if (!creneau_libre_groupe($planning_temp, $groupe, $nouveau_creneau)) {
        return ['succes' => false, 'message' => "❌ Groupe '$groupe' a déjà un cours sur '$nouveau_creneau'."];
    }

    // Appliquer la modification
    [$jour, $code] = $parts;
    $planning[$index]['salle']   = $nouvelle_salle;
    $planning[$index]['creneau'] = $nouveau_creneau;
    $planning[$index]['jour']    = $jour;
    $planning[$index]['debut']   = CRENEAUX[$code]['debut'];
    $planning[$index]['fin']     = CRENEAUX[$code]['fin'];

    return ['succes' => true, 'message' => "✅ Affectation modifiée avec succès."];
}

/**
 * Supprime une affectation du planning.
 * @param array $planning Planning (référence)
 * @param int   $index    Index de l'entrée à supprimer
 * @return bool true si succès
 */
function supprimer_affectation(&$planning, $index) {
    if (isset($planning[$index])) {
        unset($planning[$index]);
        $planning = array_values($planning); // Ré-indexer
        return true;
    }
    return false;
}

/**
 * Ajoute une nouvelle affectation au planning.
 * @param array  $planning    Planning (référence)
 * @param string $salle_id    ID salle
 * @param string $creneau     Créneau "Jour_Code"
 * @param string $groupe_id   ID groupe (promo ou option)
 * @param string $cours_id    ID cours
 * @param string $cours_nom   Nom du cours
 * @param string $type        Type (tronc_commun ou option)
 * @param array  $salles      Salles
 * @param array  $promotions  Promotions
 * @param array  $options     Options
 * @return array ['succes'=>bool, 'message'=>string]
 */
function ajouter_affectation(&$planning, $salle_id, $creneau, $groupe_id, 
                             $cours_id, $cours_nom, $type, $salles, $promotions, $options) {
    
    // Déterminer l'effectif
    $effectif = 0;
    if ($type === 'tronc_commun' && isset($promotions[$groupe_id])) {
        $effectif = $promotions[$groupe_id]['effectif'];
    } elseif ($type === 'option' && isset($options[$groupe_id])) {
        $effectif = $options[$groupe_id]['effectif'];
    } else {
        return ['succes' => false, 'message' => "❌ Groupe ou type invalide."];
    }
    
    // Valider l'affectation
    $validation = valider_affectation($planning, $salles, $salle_id, $creneau, $groupe_id, $effectif);
    if (!$validation['valide']) {
        return ['succes' => false, 'message' => "❌ " . $validation['raison']];
    }
    
    [$jour, $code] = explode('_', $creneau);
    $planning[] = [
        'jour'      => $jour,
        'creneau'   => $creneau,
        'debut'     => CRENEAUX[$code]['debut'],
        'fin'       => CRENEAUX[$code]['fin'],
        'salle'     => $salle_id,
        'cours_id'  => $cours_id,
        'cours_nom' => $cours_nom,
        'groupe'    => $groupe_id,
        'type'      => $type,
    ];
    
    return ['succes' => true, 'message' => "✅ Affectation ajoutée avec succès."];
}
