<?php
/**
 * fonctions_affichage.php
 * Fonctions d'affichage du planning en HTML
 */

/**
 * Affiche le planning sous forme de tableau HTML hebdomadaire.
 * Jours en colonnes, créneaux en lignes.
 * @param array $planning Planning chargé
 * @return string HTML du tableau
 */
function afficher_planning_html($planning) {
    if (empty($planning)) {
        return '<div class="alert alert-warning">📭 Aucun planning disponible. Veuillez générer un planning.</div>';
    }

    // Indexer par créneau
    $grille = [];
    foreach ($planning as $e) {
        if (!isset($grille[$e['creneau']])) {
            $grille[$e['creneau']] = [];
        }
        if (!isset($grille[$e['creneau']][$e['jour']])) {
            $grille[$e['creneau']][$e['jour']] = [];
        }
        $grille[$e['creneau']][$e['jour']][] = $e;
    }

    // Construire le tableau HTML
    $html = '<div class="table-responsive"><table class="planning-table table table-bordered table-sm">';
    $html .= '<thead class="table-dark"><tr><th class="col-2">Créneau</th>';
    
    foreach (JOURS as $jour) {
        $html .= "<th class=\"text-center col-2\">$jour</th>";
    }
    $html .= '</tr></thead><tbody>';

    // Parcourir les créneaux
    $creneaux_codes = ['C1', 'C2'];
    foreach ($creneaux_codes as $code) {
        $html .= '<tr>';
        $html .= '<td class="creneau-label table-light font-weight-bold">'
               . CRENEAUX[$code]['label'] . '</td>';
        
        foreach (JOURS as $jour) {
            $cle = $jour . '_' . $code;
            $html .= '<td class="planning-cell">';
            
            if (isset($grille[$cle][$jour]) && !empty($grille[$cle][$jour])) {
                foreach ($grille[$cle][$jour] as $e) {
                    $badge_class = $e['type'] === 'option' ? 'bg-info' : 'bg-primary';
                    $html .= '<div class="card card-planning mb-1">'
                           . "<div class=\"card-body p-2 $badge_class text-white\">"
                           . '<strong>' . safe($e['cours_nom']) . '</strong><br/>'
                           . '<small>🏛️ ' . safe($e['salle']) . '</small><br/>'
                           . '<small>👥 ' . safe($e['groupe']) . '</small>'
                           . '</div></div>';
                }
            } else {
                $html .= '<div class="text-muted text-center">—</div>';
            }
            $html .= '</td>';
        }
        $html .= '</tr>';
    }

    $html .= '</tbody></table></div>';
    return $html;
}

/**
 * Affiche les statistiques du planning.
 * @param array $planning Planning
 * @param array $salles   Salles
 * @return string HTML des statistiques
 */
function afficher_statistiques($planning, $salles) {
    $stats = get_statistiques($planning, $salles);
    
    $html = '<div class="row mt-4"><div class="col-md-6">';
    $html .= '<div class="card"><div class="card-body">';
    $html .= '<h5 class="card-title">📊 Statistiques</h5>';
    $html .= '<ul class="list-unstyled">';
    $html .= '<li>✅ Total affectations : <strong>' . $stats['total_affectations'] . '</strong></li>';
    $html .= '<li>📦 Total créneaux disponibles : <strong>' . $stats['total_creneaux_dispo'] . '</strong></li>';
    $html .= '<li>📈 Taux de remplissage : <strong>' . $stats['taux_remplissage'] . '%</strong></li>';
    $html .= '</ul></div></div></div>';
    
    // Affichage occupation par salle
    $html .= '<div class="col-md-6">';
    $html .= '<div class="card"><div class="card-body">';
    $html .= '<h5 class="card-title">🏛️ Utilisation des salles</h5>';
    $occupation_salles = compter_occupation_salles($planning, $salles);
    $html .= '<ul class="list-unstyled">';
    foreach ($occupation_salles as $id_salle => $count) {
        $pourcent = round(($count / 10) * 100, 1); // 10 créneaux (5 jours × 2)
        $html .= "<li>$id_salle : <strong>$count/10</strong> créneaux ($pourcent%)</li>";
    }
    $html .= '</ul></div></div></div></div>';
    
    return $html;
}

/**
 * Compte le nombre de créneaux occupés par salle.
 * @param array $planning Planning
 * @param array $salles   Salles
 * @return array Compteur par salle
 */
function compter_occupation_salles($planning, $salles) {
    $occupation = array_fill_keys(array_keys($salles), 0);
    $salles_creneaux = [];
    
    foreach ($planning as $e) {
        $cle = $e['salle'] . '_' . $e['creneau'];
        if (!isset($salles_creneaux[$cle])) {
            $salles_creneaux[$cle] = true;
            $occupation[$e['salle']]++;
        }
    }
    
    return $occupation;
}

/**
 * Affiche un tableau des cours avec le nombre de séances affectées.
 * @param array $planning   Planning
 * @param array $cours      Cours
 * @param array $promotions Promotions
 * @param array $options    Options
 * @return string HTML du tableau
 */
function afficher_verification_cours($planning, $cours, $promotions, $options) {
    $html = '<div class="table-responsive mt-4"><h3>📚 Vérification des volumes horaires</h3>';
    $html .= '<table class="table table-sm table-hover"><thead class="table-light"><tr>';
    $html .= '<th>Cours</th><th>Type</th><th>Groupe</th><th>Volume</th><th>Affecté</th><th>Statut</th>';
    $html .= '</tr></thead><tbody>';
    
    foreach ($cours as $c) {
        $effectif = 0;
        if ($c['type'] === 'tronc_commun') {
            $effectif = $promotions[$c['promotion']]['effectif'] ?? 0;
        } else {
            $effectif = $options[$c['option']]['effectif'] ?? 0;
        }
        
        $nb_seances_attendues = (int)ceil($c['volume_hebdo'] / 4);
        $seances_affectees = 0;
        
        $id_groupe = ($c['type'] === 'tronc_commun') ? $c['promotion'] : $c['option'];
        
        foreach ($planning as $e) {
            if ($e['cours_id'] === $c['id'] && $e['groupe'] === $id_groupe) {
                $seances_affectees++;
            }
        }
        
        $heures_affectees = $seances_affectees * 4;
        $statut = ($heures_affectees >= $c['volume_hebdo']) ? '✅' : '⚠️';
        
        $html .= '<tr>';
        $html .= '<td>' . safe($c['intitule']) . '</td>';
        $html .= '<td>' . ucfirst($c['type']) . '</td>';
        $html .= '<td>' . safe($id_groupe) . '</td>';
        $html .= '<td>' . $c['volume_hebdo'] . 'h</td>';
        $html .= '<td>' . $heures_affectees . 'h</td>';
        $html .= '<td>' . $statut . '</td>';
        $html .= '</tr>';
    }
    
    $html .= '</tbody></table></div>';
    return $html;
}

/**
 * Affiche le planning au format texte brut (console).
 * @param array $planning Planning
 * @return string Texte du planning
 */
function afficher_planning_texte($planning) {
    if (empty($planning)) {
        return "Aucun planning disponible.\n";
    }
    
    $txt = "PLANNING HEBDOMADAIRE – SGA UPC/FSI\n";
    $txt .= str_repeat('=', 120) . "\n";
    $txt .= sprintf("%-12s %-18s %-8s %-8s %-12s %-32s %-15s\n",
        'JOUR', 'CRÉNEAU', 'DÉBUT', 'FIN', 'SALLE', 'COURS', 'GROUPE');
    $txt .= str_repeat('-', 120) . "\n";
    
    $planning_triee = $planning;
    usort($planning_triee, function($a, $b) {
        $jours = JOURS;
        $idx_a = array_search($a['jour'], $jours);
        $idx_b = array_search($b['jour'], $jours);
        if ($idx_a !== $idx_b) {
            return $idx_a <=> $idx_b;
        }
        return strtotime($a['debut']) <=> strtotime($b['debut']);
    });
    
    foreach ($planning_triee as $e) {
        $txt .= sprintf("%-12s %-18s %-8s %-8s %-12s %-32s %-15s\n",
            $e['jour'],
            CRENEAUX[explode('_', $e['creneau'])[1]]['label'],
            $e['debut'],
            $e['fin'],
            $e['salle'],
            substr($e['cours_nom'], 0, 31),
            $e['groupe']
        );
    }
    
    return $txt;
}
