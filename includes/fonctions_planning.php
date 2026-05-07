<?php
/**
 * fonctions_planning.php
 * Génération du planning hebdomadaire
 */

/**
 * Génère le planning hebdomadaire sans conflit.
 *
 * Stratégie :
 * - Parcourir les cours par ordre de priorité (promotions grandes d'abord)
 * - Pour chaque cours, assigner les créneaux disponibles
 * - Utiliser l'algorithme "best-fit" : choisir la plus petite salle capable
 * - Vérifier toutes les contraintes
 *
 * @param array $salles      Salles disponibles
 * @param array $promotions  Promotions
 * @param array $cours       Cours (tronc commun + option)
 * @param array $options     Options avec leurs effectifs
 * @return array [
 *     'planning' => [...], Liste d'affectations générées
 *     'erreurs'  => [...], Messages d'erreur/avertissement
 * ]
 */
function generer_planning($salles, $promotions, $cours, $options) {
    $planning = [];
    $erreurs  = [];

    // Construction de la liste de tous les créneaux possibles (Jour_Code)
    $tous_creneaux = get_creneaux_disponibles();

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
        $promo      = $c['promotion'];
        $effectif   = $promotions[$promo]['effectif'] ?? 0;
        $nb_seances = (int)ceil($c['volume_hebdo'] / 4); // 1 créneau = 4h
        $affecte    = 0;

        foreach ($tous_creneaux as $creneau) {
            if ($affecte >= $nb_seances) {
                break;
            }
            if (!creneau_libre_groupe($planning, $promo, $creneau)) {
                continue;
            }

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
                continue; // Aucune salle dispo ce créneau, on essaie le suivant
            }

            [$jour, $code] = explode('_', $creneau, 2);
            $planning[] = [
                'jour'      => $jour,
                'creneau'   => $creneau,
                'debut'     => CRENEAUX[$code]['debut'],
                'fin'       => CRENEAUX[$code]['fin'],
                'salle'     => $salle_choisie,
                'cours_id'  => $c['id'],
                'cours_nom' => $c['intitule'],
                'groupe'    => $promo,
                'type'      => 'tronc_commun',
            ];
            $affecte++;
        }

        if ($affecte < $nb_seances) {
            $manquantes = $nb_seances - $affecte;
            $erreurs[] = "⚠️ Cours '{$c['intitule']}' ($promo) : "
                       . "$affecte/$nb_seances séance(s) affectée(s) ($manquantes manquante(s))";
        }
    }

    // --- Affecter les cours d'option ---
    usort($cours_opt, function($a, $b) use ($options) {
        $ea = $options[$a['option']]['effectif'] ?? 0;
        $eb = $options[$b['option']]['effectif'] ?? 0;
        return $eb <=> $ea;
    });

    foreach ($cours_opt as $c) {
        $opt_id     = $c['option'];
        if (!isset($options[$opt_id])) {
            $erreurs[] = "❌ Option inconnue : $opt_id pour le cours {$c['id']}";
            continue;
        }
        $effectif   = $options[$opt_id]['effectif'];
        $promo      = $c['promotion'];
        $nb_seances = (int)ceil($c['volume_hebdo'] / 4);
        $affecte    = 0;

        foreach ($tous_creneaux as $creneau) {
            if ($affecte >= $nb_seances) {
                break;
            }
            // Le groupe option ne doit pas avoir de cours (option ou TC de sa promo)
            if (!creneau_libre_groupe($planning, $opt_id, $creneau)) {
                continue;
            }
            // La promo parente ne doit pas être en tronc commun sur ce créneau
            if (!creneau_libre_groupe($planning, $promo, $creneau)) {
                continue;
            }

            $salle_choisie = null;
            foreach ($salles_triees as $id_salle => $salle) {
                if (capacite_suffisante($salles, $id_salle, $effectif)
                    && salle_disponible($planning, $id_salle, $creneau)) {
                    $salle_choisie = $id_salle;
                    break;
                }
            }

            if ($salle_choisie === null) {
                continue; // Aucune salle dispo
            }

            [$jour, $code] = explode('_', $creneau, 2);
            $planning[] = [
                'jour'      => $jour,
                'creneau'   => $creneau,
                'debut'     => CRENEAUX[$code]['debut'],
                'fin'       => CRENEAUX[$code]['fin'],
                'salle'     => $salle_choisie,
                'cours_id'  => $c['id'],
                'cours_nom' => $c['intitule'],
                'groupe'    => $opt_id,
                'type'      => 'option',
            ];
            $affecte++;
        }

        if ($affecte < $nb_seances) {
            $manquantes = $nb_seances - $affecte;
            $erreurs[] = "⚠️ Cours option '{$c['intitule']}' ({$options[$opt_id]['libelle']}) : "
                       . "$affecte/$nb_seances séance(s) affectée(s) ($manquantes manquante(s))";
        }
    }

    return ['planning' => $planning, 'erreurs' => $erreurs];
}

/**
 * Sauvegarde le planning dans un fichier JSON et un fichier TXT lisible.
 * @param array  $planning       Planning généré
 * @param string $chemin_json    Chemin vers planning.json
 * @param string $chemin_txt     Chemin vers planning.txt
 * @return array ['succes'=>bool, 'message'=>string]
 */
function sauvegarder_planning($planning, $chemin_json, $chemin_txt) {
    // Sauvegarde JSON (machine-readable)
    $json = json_encode($planning, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $ok_json = file_put_contents($chemin_json, $json);
    if ($ok_json === false) {
        return ['succes' => false, 'message' => "❌ Erreur d'écriture : $chemin_json"];
    }

    // Sauvegarde TXT (human-readable)
    $lignes = [
        "╔════════════════════════════════════════════════════════════════════╗",
        "║          PLANNING HEBDOMADAIRE – SGA UPC/FSI 2025-2026           ║",
        "╚════════════════════════════════════════════════════════════════════╝",
        "",
        "Généré le : " . date('d/m/Y à H:i:s'),
        "Total affectations : " . count($planning),
        "",
        sprintf("%-12s %-18s %-8s %-8s %-12s %-32s %-15s",
            'JOUR', 'CRÉNEAU', 'DÉBUT', 'FIN', 'SALLE', 'COURS', 'GROUPE'),
        str_repeat('─', 115),
    ];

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
        $lignes[] = sprintf("%-12s %-18s %-8s %-8s %-12s %-32s %-15s",
            $e['jour'],
            CRENEAUX[explode('_', $e['creneau'])[1]]['label'] ?? $e['creneau'],
            $e['debut'],
            $e['fin'],
            $e['salle'],
            substr($e['cours_nom'], 0, 31),
            $e['groupe']
        );
    }

    $ok_txt = file_put_contents($chemin_txt, implode("\n", $lignes));
    if ($ok_txt === false) {
        return ['succes' => false, 'message' => "❌ Erreur d'écriture : $chemin_txt"];
    }

    return ['succes' => true, 'message' => "✅ Planning sauvegardé avec succès"];
}
