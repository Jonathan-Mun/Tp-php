<?php
/**
 * functions.php
 * Bibliothèque de fonctions du Système de Gestion des Auditoires (SGA)
 * Université Protestante au Congo – FSI – L2 PHP 2025-2026
 */

// =====================================================================
// CONSTANTES GLOBALES
// =====================================================================
define('JOURS', ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi']);
define('CRENEAUX', [
    'C1' => ['debut' => '08:00', 'fin' => '12:00', 'label' => '08h00 – 12h00'],
    'C2' => ['debut' => '13:00', 'fin' => '17:00', 'label' => '13h00 – 17h00'],
]);

// =====================================================================
// PARTIE I – LECTURE DES FICHIERS DE DONNÉES (Q5)
// =====================================================================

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
            'id'      => $p['id'],
            'libelle' => trim($p['libelle']),
            'effectif'=> (int)$p['effectif'],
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
    $cours = [];
    foreach ($data as $i => $c) {
        foreach (['id', 'intitule', 'volume_hebdo', 'promotion', 'type'] as $champ) {
            if (!isset($c[$champ])) {
                log_erreur("Champ '$champ' manquant à l'entrée $i de $chemin_fichier");
                continue 2;
            }
        }
        $cours[$c['id']] = [
            'id'           => $c['id'],
            'intitule'     => trim($c['intitule']),
            'volume_hebdo' => (int)$c['volume_hebdo'],
            'promotion'    => $c['promotion'],
            'option'       => $c['option'] ?? null,
            'type'         => $c['type'],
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
    $options = [];
    foreach ($data as $i => $o) {
        foreach (['id', 'libelle', 'promotion_parente', 'effectif'] as $champ) {
            if (!isset($o[$champ])) {
                log_erreur("Champ '$champ' manquant à l'entrée $i de $chemin_fichier");
                continue 2;
            }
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

// =====================================================================
// PARTIE II – VÉRIFICATION DES CONTRAINTES (Q6)
// =====================================================================

/**
 * Vérifie si une salle est disponible sur un créneau donné.
 * @param array  $planning  Planning en cours de construction
 * @param string $id_salle  Identifiant de la salle
 * @param string $creneau   Clé unique "Jour_CodeCreneau" ex: "Lundi_C1"
 * @return bool true si la salle est libre, false sinon
 */
function salle_disponible($planning, $id_salle, $creneau) {
    foreach ($planning as $entree) {
        if ($entree['salle'] === $id_salle && $entree['creneau'] === $creneau) {
            return false;
        }
    }
    return true;
}

/**
 * Vérifie si la capacité d'une salle est suffisante pour un groupe.
 * @param array  $salles   Tableau des salles chargées
 * @param string $id_salle Identifiant de la salle
 * @param int    $effectif Nombre d'étudiants du groupe
 * @return bool true si capacite >= effectif, false sinon
 */
function capacite_suffisante($salles, $id_salle, $effectif) {
    if (!isset($salles[$id_salle])) {
        return false;
    }
    return $salles[$id_salle]['capacite'] >= $effectif;
}

/**
 * Vérifie si un groupe est libre sur un créneau donné.
 * @param array  $planning   Planning en cours
 * @param string $id_groupe  Identifiant du groupe (promotion ou option)
 * @param string $creneau    Clé "Jour_CodeCreneau"
 * @return bool true si le groupe n'a aucun cours sur ce créneau
 */
function creneau_libre_groupe($planning, $id_groupe, $creneau) {
    foreach ($planning as $entree) {
        if ($entree['groupe'] === $id_groupe && $entree['creneau'] === $creneau) {
            return false;
        }
    }
    return true;
}

// =====================================================================
// PARTIE III – GÉNÉRATION DU PLANNING (Q7)
// =====================================================================

/**
 * Génère le planning hebdomadaire sans conflit.
 *
 * Stratégie : Priorité aux groupes les plus chargés en effectif (grandes promos d'abord),
 * puis pour chaque cours, on parcourt les créneaux disponibles et on sélectionne
 * la salle la plus petite ayant une capacité suffisante (best-fit) afin de ne pas
 * gaspiller les grandes salles pour de petits groupes.
 *
 * @param array $salles      Salles disponibles
 * @param array $promotions  Promotions
 * @param array $cours       Cours (tronc commun + option)
 * @param array $options     Options avec leurs effectifs
 * @param array $creneaux_disponibles Créneaux (jours × tranches horaires)
 * @return array Planning généré (liste d'affectations) + tableau d'erreurs
 */
function generer_planning($salles, $promotions, $cours, $options, $creneaux_disponibles) {
    $planning = [];
    $erreurs   = [];

    // Construction de la liste de tous les créneaux possibles (Jour_Code)
    $tous_creneaux = [];
    foreach (JOURS as $jour) {
        foreach (array_keys(CRENEAUX) as $code) {
            $tous_creneaux[] = $jour . '_' . $code;
        }
    }

    // Trier les salles par capacité croissante pour le best-fit
    $salles_triees = $salles;
    uasort($salles_triees, fn($a, $b) => $a['capacite'] <=> $b['capacite']);

    // Séparer tronc commun et cours d'option
    $cours_tc  = array_filter($cours, fn($c) => $c['type'] === 'tronc_commun');
    $cours_opt = array_filter($cours, fn($c) => $c['type'] === 'option');

    // --- Affecter les cours de tronc commun ---
    // Trier par effectif décroissant (grandes promos en premier)
    usort($cours_tc, function($a, $b) use ($promotions) {
        $ea = $promotions[$a['promotion']]['effectif'] ?? 0;
        $eb = $promotions[$b['promotion']]['effectif'] ?? 0;
        return $eb <=> $ea;
    });

    foreach ($cours_tc as $c) {
        $promo   = $c['promotion'];
        $effectif = $promotions[$promo]['effectif'] ?? 0;
        $nb_seances = (int)ceil($c['volume_hebdo'] / 4); // 1 créneau = 4h
        $affecte = 0;

        foreach ($tous_creneaux as $creneau) {
            if ($affecte >= $nb_seances) break;
            if (!creneau_libre_groupe($planning, $promo, $creneau)) continue;

            // Best-fit : chercher la plus petite salle suffisante
            $salle_choisie = null;
            foreach ($salles_triees as $id_salle => $salle) {
                if (capacite_suffisante($salles, $id_salle, $effectif)
                    && salle_disponible($planning, $id_salle, $creneau)) {
                    $salle_choisie = $id_salle;
                    break;
                }
            }

            if ($salle_choisie === null) {
                $erreurs[] = "Aucune salle disponible pour {$c['intitule']} ($promo) sur le créneau $creneau";
                continue;
            }

            [$jour, $code] = explode('_', $creneau, 2);
            $planning[] = [
                'jour'       => $jour,
                'creneau'    => $creneau,
                'debut'      => CRENEAUX[$code]['debut'],
                'fin'        => CRENEAUX[$code]['fin'],
                'salle'      => $salle_choisie,
                'cours_id'   => $c['id'],
                'cours_nom'  => $c['intitule'],
                'groupe'     => $promo,
                'type'       => 'tronc_commun',
            ];
            $affecte++;
        }

        if ($affecte < $nb_seances) {
            $erreurs[] = "Cours '{$c['intitule']}' ($promo) : seulement $affecte/$nb_seances séance(s) planifiée(s)";
        }
    }

    // --- Affecter les cours d'option ---
    foreach ($cours_opt as $c) {
        $opt_id   = $c['option'];
        if (!isset($options[$opt_id])) {
            $erreurs[] = "Option inconnue : $opt_id pour le cours {$c['id']}";
            continue;
        }
        $effectif   = $options[$opt_id]['effectif'];
        $promo      = $c['promotion'];
        $nb_seances = (int)ceil($c['volume_hebdo'] / 4);
        $affecte    = 0;

        foreach ($tous_creneaux as $creneau) {
            if ($affecte >= $nb_seances) break;
            // Le groupe option ne doit pas avoir de cours (option ou TC de sa promo)
            if (!creneau_libre_groupe($planning, $opt_id, $creneau)) continue;
            // La promo parente ne doit pas être en tronc commun sur ce créneau
            if (!creneau_libre_groupe($planning, $promo, $creneau)) continue;

            $salle_choisie = null;
            foreach ($salles_triees as $id_salle => $salle) {
                if (capacite_suffisante($salles, $id_salle, $effectif)
                    && salle_disponible($planning, $id_salle, $creneau)) {
                    $salle_choisie = $id_salle;
                    break;
                }
            }

            if ($salle_choisie === null) {
                $erreurs[] = "Aucune salle pour {$c['intitule']} ({$options[$opt_id]['libelle']}) sur $creneau";
                continue;
            }

            [$jour, $code] = explode('_', $creneau, 2);
            $planning[] = [
                'jour'       => $jour,
                'creneau'    => $creneau,
                'debut'      => CRENEAUX[$code]['debut'],
                'fin'        => CRENEAUX[$code]['fin'],
                'salle'      => $salle_choisie,
                'cours_id'   => $c['id'],
                'cours_nom'  => $c['intitule'],
                'groupe'     => $opt_id,
                'type'       => 'option',
            ];
            $affecte++;
        }

        if ($affecte < $nb_seances) {
            $erreurs[] = "Cours option '{$c['intitule']}' : seulement $affecte/$nb_seances séance(s) planifiée(s)";
        }
    }

    return ['planning' => $planning, 'erreurs' => $erreurs];
}

// =====================================================================
// PARTIE IV – SAUVEGARDE ET RECHARGEMENT (Q8 & Q9)
// =====================================================================

/**
 * Sauvegarde le planning dans un fichier JSON et un fichier TXT lisible.
 * @param array  $planning        Planning généré
 * @param string $chemin_fichier  Chemin de base (sans extension)
 * @return bool true si succès
 */
function sauvegarder_planning($planning, $chemin_fichier) {
    // Sauvegarde JSON (machine-readable)
    $json = json_encode($planning, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $ok_json = file_put_contents($chemin_fichier . '.json', $json);
    if ($ok_json === false) {
        log_erreur("Impossible d'écrire " . $chemin_fichier . '.json');
        return false;
    }

    // Sauvegarde TXT (human-readable)
    $lignes = ["PLANNING HEBDOMADAIRE – SGA UPC/FSI", str_repeat('=', 70), ""];
    $lignes[] = sprintf("%-10s %-18s %-8s %-8s %-12s %-28s %-15s",
        'JOUR', 'CRÉNEAU', 'DÉBUT', 'FIN', 'SALLE', 'COURS', 'GROUPE');
    $lignes[] = str_repeat('-', 100);

    foreach ($planning as $e) {
        $lignes[] = sprintf("%-10s %-18s %-8s %-8s %-12s %-28s %-15s",
            $e['jour'],
            CRENEAUX[explode('_', $e['creneau'])[1]]['label'] ?? $e['creneau'],
            $e['debut'],
            $e['fin'],
            $e['salle'],
            mb_substr($e['cours_nom'], 0, 27),
            $e['groupe']
        );
    }

    $ok_txt = file_put_contents($chemin_fichier . '.txt', implode("\n", $lignes));
    if ($ok_txt === false) {
        log_erreur("Impossible d'écrire " . $chemin_fichier . '.txt');
        return false;
    }
    return true;
}

/**
 * Charge le planning depuis le fichier JSON sauvegardé.
 * @param string $chemin_fichier Chemin vers planning.json
 * @return array Planning ou [] en cas d'erreur
 */
function charger_planning($chemin_fichier) {
    if (!file_exists($chemin_fichier)) {
        log_erreur("Fichier planning introuvable : $chemin_fichier");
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
    return $data;
}

/**
 * Affiche le planning sous forme de tableau HTML hebdomadaire.
 * Jours en colonnes, créneaux en lignes.
 * @param array $planning Planning chargé
 * @return string HTML du tableau
 */
function afficher_planning_html($planning) {
    if (empty($planning)) {
        return '<div class="alert alert-warning">Aucun planning disponible.</div>';
    }

    // Indexer par creneau → jour
    $grille = [];
    foreach ($planning as $e) {
        $grille[$e['creneau']][$e['jour']][] = $e;
    }

    $html = '<div class="table-responsive"><table class="planning-table"><thead><tr>';
    $html .= '<th>Créneau</th>';
    foreach (JOURS as $jour) {
        $html .= "<th>$jour</th>";
    }
    $html .= '</tr></thead><tbody>';

    foreach (CRENEAUX as $code => $info) {
        foreach (['C' . substr($code, 1)] as $_) {}
        $html .= '<tr>';
        $html .= "<td class=\"creneau-label\">{$info['label']}</td>";
        foreach (JOURS as $jour) {
            $cle = $jour . '_' . $code;
            $html .= '<td class="planning-cell">';
            if (isset($grille[$cle][$jour])) {
                foreach ($grille[$cle][$jour] as $e) {
                    $badge = $e['type'] === 'option' ? 'badge-option' : 'badge-tc';
                    $html .= "<div class=\"cours-card $badge\">";
                    $html .= "<span class=\"cours-nom\">" . htmlspecialchars($e['cours_nom']) . "</span>";
                    $html .= "<span class=\"cours-meta\">🏛 " . htmlspecialchars($e['salle']) . "</span>";
                    $html .= "<span class=\"cours-meta\">👥 " . htmlspecialchars($e['groupe']) . "</span>";
                    $html .= "</div>";
                }
            } else {
                $html .= '<span class="libre">—</span>';
            }
            $html .= '</td>';
        }
        $html .= '</tr>';
    }

    $html .= '</tbody></table></div>';
    return $html;
}

// =====================================================================
// BONUS B1 – DÉTECTION DE CONFLITS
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
                'message' => "⚠ SALLE DOUBLE : {$e['salle']} — {$e['creneau']} "
                           . "utilisée par '{$planning[$j]['cours_nom']}' ({$planning[$j]['groupe']}) "
                           . "ET '{$e['cours_nom']}' ({$e['groupe']})",
            ];
        } else {
            $index_salle[$cle_salle] = $i;
        }

        if (isset($index_groupe[$cle_groupe])) {
            $j = $index_groupe[$cle_groupe];
            $conflits[] = [
                'type'    => 'conflit_groupe',
                'message' => "⚠ GROUPE DOUBLE : {$e['groupe']} — {$e['creneau']} "
                           . "a '{$planning[$j]['cours_nom']}' ET '{$e['cours_nom']}' en même temps",
            ];
        } else {
            $index_groupe[$cle_groupe] = $i;
        }
    }

    return $conflits;
}

// =====================================================================
// BONUS B2 – RAPPORT D'OCCUPATION DES SALLES
// =====================================================================

/**
 * Génère un rapport d'occupation des salles et le sauvegarde dans un fichier.
 * @param array  $planning         Planning chargé
 * @param array  $salles           Salles disponibles
 * @param string $chemin_rapport   Chemin du fichier rapport
 * @return array Données du rapport
 */
function generer_rapport_occupation($planning, $salles, $chemin_rapport) {
    $total_creneaux = count(JOURS) * count(CRENEAUX); // 5 jours × 2 = 10
    $occupation = [];

    foreach ($salles as $id => $salle) {
        $occupation[$id] = [
            'designation'    => $salle['designation'],
            'capacite'       => $salle['capacite'],
            'occupes'        => 0,
            'libres'         => $total_creneaux,
            'taux'           => 0.0,
            'creneaux_detail'=> [],
        ];
    }

    foreach ($planning as $e) {
        $id = $e['salle'];
        if (!isset($occupation[$id])) continue;
        $cle = $e['creneau'];
        if (!in_array($cle, $occupation[$id]['creneaux_detail'])) {
            $occupation[$id]['occupes']++;
            $occupation[$id]['libres']--;
            $occupation[$id]['creneaux_detail'][] = $cle;
        }
    }

    foreach ($occupation as $id => &$data) {
        $data['taux'] = round(($data['occupes'] / $total_creneaux) * 100, 1);
    }
    unset($data);

    // Écriture du fichier rapport
    $lignes = [
        "RAPPORT D'OCCUPATION DES SALLES – SGA UPC/FSI",
        str_repeat('=', 70),
        "Généré le : " . date('d/m/Y à H:i:s'),
        "Total créneaux disponibles par salle : $total_creneaux",
        "",
        sprintf("%-12s %-35s %8s %8s %8s %6s",
            'SALLE', 'DÉSIGNATION', 'CAP.', 'OCCUPÉS', 'LIBRES', 'TAUX%'),
        str_repeat('-', 80),
    ];

    foreach ($occupation as $id => $data) {
        $lignes[] = sprintf("%-12s %-35s %8d %8d %8d %5.1f%%",
            $id,
            mb_substr($data['designation'], 0, 34),
            $data['capacite'],
            $data['occupes'],
            $data['libres'],
            $data['taux']
        );
    }

    file_put_contents($chemin_rapport, implode("\n", $lignes));
    return $occupation;
}

// =====================================================================
// BONUS B3 – MODIFICATION MANUELLE D'UNE AFFECTATION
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
function modifier_affectation(&$planning, $index, $nouvelle_salle, $nouveau_creneau, $salles, $promotions, $options) {
    if (!isset($planning[$index])) {
        return ['succes' => false, 'message' => "Entrée $index introuvable dans le planning."];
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
        return ['succes' => false, 'message' => "Groupe '$groupe' inconnu."];
    }

    // Vérifier salle valide
    if (!isset($salles[$nouvelle_salle])) {
        return ['succes' => false, 'message' => "Salle '$nouvelle_salle' inconnue."];
    }

    // Vérifier créneau valide
    $parts = explode('_', $nouveau_creneau, 2);
    if (count($parts) < 2 || !in_array($parts[0], JOURS) || !isset(CRENEAUX[$parts[1]])) {
        return ['succes' => false, 'message' => "Créneau '$nouveau_creneau' invalide."];
    }

    // Vérifier capacité
    if (!capacite_suffisante($salles, $nouvelle_salle, $effectif)) {
        return ['succes' => false,
                'message' => "Capacité insuffisante : {$salles[$nouvelle_salle]['capacite']} < $effectif étudiants."];
    }

    // Construire un planning temporaire sans l'entrée actuelle
    $planning_temp = array_values(array_filter($planning, fn($k) => $k !== $index, ARRAY_FILTER_USE_KEY));

    // Vérifier disponibilité salle et groupe sur le nouveau créneau
    if (!salle_disponible($planning_temp, $nouvelle_salle, $nouveau_creneau)) {
        return ['succes' => false, 'message' => "La salle '$nouvelle_salle' est déjà occupée sur '$nouveau_creneau'."];
    }
    if (!creneau_libre_groupe($planning_temp, $groupe, $nouveau_creneau)) {
        return ['succes' => false, 'message' => "Le groupe '$groupe' a déjà un cours sur '$nouveau_creneau'."];
    }

    // Appliquer la modification
    [$jour, $code] = $parts;
    $planning[$index]['salle']   = $nouvelle_salle;
    $planning[$index]['creneau'] = $nouveau_creneau;
    $planning[$index]['jour']    = $jour;
    $planning[$index]['debut']   = CRENEAUX[$code]['debut'];
    $planning[$index]['fin']     = CRENEAUX[$code]['fin'];

    return ['succes' => true, 'message' => "Affectation modifiée avec succès."];
}

// =====================================================================
// UTILITAIRES
// =====================================================================

/**
 * Enregistre un message d'erreur dans le fichier log.
 * @param string $msg Message d'erreur
 */
function log_erreur($msg) {
    $ligne = "[" . date('Y-m-d H:i:s') . "] ERREUR : $msg\n";
    file_put_contents(__DIR__ . '/../logs/sga_erreurs.log', $ligne, FILE_APPEND | LOCK_EX);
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
        'total_affectations'  => $utilises,
        'taux_remplissage'    => $total_creneaux > 0 ? round($utilises / $total_creneaux * 100, 1) : 0,
        'total_creneaux_dispo'=> $total_creneaux,
    ];
}
