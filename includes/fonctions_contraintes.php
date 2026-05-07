<?php
/**
 * fonctions_contraintes.php
 * Vérification des contraintes métier
 */

/**
 * Vérifie si une salle est disponible sur un créneau donné.
 * Contraint 2 : Une salle ne peut pas être utilisée deux fois au même créneau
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
 * Contraint 1 : Une salle ne peut contenir que si effectif ≤ capacité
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
 * Contraint 3 : Un groupe ne peut pas avoir deux cours simultanément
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

/**
 * Vérifie qu'un créneau est valide (lundi-vendredi, 08-12 ou 13-17).
 * Contraint 5 : Créneaux valides
 * @param string $jour Jour de la semaine
 * @param string $code Code de créneau (C1 ou C2)
 * @return bool true si valide
 */
function creneau_valide($jour, $code) {
    return in_array($jour, JOURS) && isset(CRENEAUX[$code]);
}

/**
 * Valide une affectation en vérifiant toutes les contraintes.
 * @param array  $planning   Planning actuel
 * @param array  $salles     Salles disponibles
 * @param string $id_salle   Salle proposée
 * @param string $creneau    Créneau proposé
 * @param string $id_groupe  Groupe (promotion ou option)
 * @param int    $effectif   Effectif du groupe
 * @return array ['valide'=>bool, 'raison'=>string]
 */
function valider_affectation($planning, $salles, $id_salle, $creneau, $id_groupe, $effectif) {
    // Vérifier créneau valide
    $parts = explode('_', $creneau);
    if (count($parts) !== 2) {
        return ['valide' => false, 'raison' => "Créneau '$creneau' invalide (format attendu: Jour_Code)"];
    }
    list($jour, $code) = $parts;
    if (!creneau_valide($jour, $code)) {
        return ['valide' => false, 'raison' => "Créneau '$creneau' invalide (jour ou heure invalide)"];
    }

    // Vérifier salle valide
    if (!isset($salles[$id_salle])) {
        return ['valide' => false, 'raison' => "Salle '$id_salle' inconnue"];
    }

    // Vérifier capacité suffisante
    if (!capacite_suffisante($salles, $id_salle, $effectif)) {
        $capacite = $salles[$id_salle]['capacite'];
        return ['valide' => false, 'raison' => "Capacité insuffisante : $capacite < $effectif"];
    }

    // Vérifier salle disponible
    if (!salle_disponible($planning, $id_salle, $creneau)) {
        return ['valide' => false, 'raison' => "Salle '$id_salle' déjà occupée sur '$creneau'"];
    }

    // Vérifier groupe libre
    if (!creneau_libre_groupe($planning, $id_groupe, $creneau)) {
        return ['valide' => false, 'raison' => "Groupe '$id_groupe' a déjà un cours sur '$creneau'"];
    }

    return ['valide' => true, 'raison' => ''];
}

/**
 * Compte le nombre de heures affectées à un groupe pour un cours.
 * @param array  $planning   Planning
 * @param string $id_cours   ID du cours
 * @param string $id_groupe  ID du groupe
 * @return int Nombre de créneaux affectés (en unités de 4h)
 */
function compter_heures_affectees($planning, $id_cours, $id_groupe) {
    $count = 0;
    foreach ($planning as $e) {
        if ($e['cours_id'] === $id_cours && $e['groupe'] === $id_groupe) {
            $count++;
        }
    }
    return $count * 4; // Chaque créneau = 4h
}
