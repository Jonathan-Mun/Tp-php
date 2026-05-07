<?php
/**
 * index.php
 * Page principale du SGA – Affichage et gestion du planning
 */

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/fonctions_lecture.php';
require_once __DIR__ . '/includes/fonctions_contraintes.php';
require_once __DIR__ . '/includes/fonctions_planning.php';
require_once __DIR__ . '/includes/fonctions_affichage.php';
require_once __DIR__ . '/includes/fonctions_extensions.php';

// =====================================================================
// INITIALISATION
// =====================================================================

$messages = ['success' => [], 'warning' => [], 'error' => [], 'info' => []];
$planning = [];
$salles = [];
$promotions = [];
$cours = [];
$options = [];

// Chemins des fichiers
$fichier_planning_json = BASE_DIR . '/planning.json';
$fichier_planning_txt = BASE_DIR . '/planning.txt';
$fichier_rapport = BASE_DIR . '/rapport_occupation.txt';

// =====================================================================
// TRAITER LES ACTIONS (POST)
// =====================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Charger les données
    $salles = charger_salles(DATA_DIR . '/salles.json');
    $promotions = charger_promotions(DATA_DIR . '/promotions.json');
    $cours = charger_cours(DATA_DIR . '/cours.json');
    $options = charger_options(DATA_DIR . '/options.json');
    $planning = charger_planning($fichier_planning_json);
    
    switch ($action) {
        case 'generer':
            // Générer un nouveau planning
            $result = generer_planning($salles, $promotions, $cours, $options);
            $planning = $result['planning'];
            $messages['info'] = $result['erreurs']; // Avertissements
            
            if (!empty($planning)) {
                $result_save = sauvegarder_planning($planning, $fichier_planning_json, $fichier_planning_txt);
                if ($result_save['succes']) {
                    $messages['success'][] = "✅ Planning généré et sauvegardé avec succès !";
                    $messages['success'][] = "Total affectations : " . count($planning);
                } else {
                    $messages['error'][] = $result_save['message'];
                }
            } else {
                $messages['error'][] = "Impossible de générer un planning valide.";
            }
            break;
            
        case 'generer_rapport':
            // Générer le rapport d'occupation
            if (empty($planning)) {
                $planning = charger_planning($fichier_planning_json);
            }
            if (!empty($planning)) {
                $ok = sauvegarder_rapport_occupation($planning, $salles, $fichier_rapport);
                if ($ok) {
                    $messages['success'][] = "✅ Rapport d'occupation généré avec succès !";
                } else {
                    $messages['error'][] = "❌ Erreur lors de la sauvegarde du rapport.";
                }
            } else {
                $messages['warning'][] = "⚠️ Aucun planning disponible pour générer le rapport.";
            }
            break;
            
        case 'modifier_affectation':
            // Modifier une affectation
            $index = (int)($_POST['index'] ?? -1);
            $new_salle = $_POST['salle'] ?? '';
            $new_creneau = $_POST['creneau'] ?? '';
            
            if ($index >= 0 && !empty($new_salle) && !empty($new_creneau)) {
                $result = modifier_affectation($planning, $index, $new_salle, $new_creneau, 
                                               $salles, $promotions, $options);
                if ($result['succes']) {
                    $messages['success'][] = $result['message'];
                    sauvegarder_planning($planning, $fichier_planning_json, $fichier_planning_txt);
                } else {
                    $messages['error'][] = $result['message'];
                }
            } else {
                $messages['error'][] = "❌ Données manquantes pour la modification.";
            }
            break;
            
        case 'supprimer_affectation':
            // Supprimer une affectation
            $index = (int)($_POST['index'] ?? -1);
            if ($index >= 0 && isset($planning[$index])) {
                $cours_nom = $planning[$index]['cours_nom'];
                supprimer_affectation($planning, $index);
                $messages['success'][] = "✅ Affectation '$cours_nom' supprimée.";
                sauvegarder_planning($planning, $fichier_planning_json, $fichier_planning_txt);
            } else {
                $messages['error'][] = "❌ Affectation introuvable.";
            }
            break;
            
        case 'ajouter_affectation':
            // Ajouter une affectation
            $salle = $_POST['salle'] ?? '';
            $creneau = $_POST['creneau'] ?? '';
            $groupe = $_POST['groupe'] ?? '';
            $cours_id = $_POST['cours'] ?? '';
            $type = $_POST['type'] ?? 'tronc_commun';
            
            if (!empty($salle) && !empty($creneau) && !empty($groupe) && !empty($cours_id)) {
                // Récupérer le nom du cours
                $cours_nom = isset($cours[$cours_id]) ? $cours[$cours_id]['intitule'] : "Cours inconnu";
                
                $result = ajouter_affectation($planning, $salle, $creneau, $groupe, 
                                              $cours_id, $cours_nom, $type, $salles, $promotions, $options);
                if ($result['succes']) {
                    $messages['success'][] = $result['message'];
                    sauvegarder_planning($planning, $fichier_planning_json, $fichier_planning_txt);
                } else {
                    $messages['error'][] = $result['message'];
                }
            } else {
                $messages['error'][] = "❌ Données manquantes pour l'ajout.";
            }
            break;
    }
}

// =====================================================================
// CHARGER LES DONNÉES AU CHARGEMENT DE LA PAGE
// =====================================================================

if (empty($salles)) {
    $salles = charger_salles(DATA_DIR . '/salles.json');
}
if (empty($promotions)) {
    $promotions = charger_promotions(DATA_DIR . '/promotions.json');
}
if (empty($cours)) {
    $cours = charger_cours(DATA_DIR . '/cours.json');
}
if (empty($options)) {
    $options = charger_options(DATA_DIR . '/options.json');
}
if (empty($planning)) {
    $planning = charger_planning($fichier_planning_json);
}

// Valider les données
if (empty($salles) || empty($promotions) || empty($cours)) {
    $messages['error'][] = " Erreur critique : impossible de charger les données.";
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGA – Système de Gestion des Auditoires</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <strong>🏛️ SGA</strong> – Système de Gestion des Auditoires
            </a>
            <span class="navbar-text text-white">
                UPC/FSI – L2 PHP 2025-2026
            </span>
        </div>
    </nav>

    <!-- MAIN CONTAINER -->
    <div class="container-fluid mt-5">
        <div class="main-container">
            <!-- HEADER -->
            <div class="header">
                <h1>Système de Gestion des Auditoires</h1>
                <p>Gestion centralisée du planning hebdomadaire</p>
            </div>

            <!-- MESSAGES -->
            <?php foreach ($messages['success'] as $msg): ?>
                <?php echo afficher_alerte($msg, 'success'); ?>
            <?php endforeach; ?>
            <?php foreach ($messages['error'] as $msg): ?>
                <?php echo afficher_alerte($msg, 'danger'); ?>
            <?php endforeach; ?>
            <?php foreach ($messages['warning'] as $msg): ?>
                <?php echo afficher_alerte($msg, 'warning'); ?>
            <?php endforeach; ?>
            <?php foreach ($messages['info'] as $msg): ?>
                <?php echo afficher_alerte($msg, 'info'); ?>
            <?php endforeach; ?>

            <!-- SECTION ACTIONS -->
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Actions</h5>
                    <form method="POST" class="row g-3">
                        <div class="col-md-6">
                            <button type="submit" name="action" value="generer" class="btn btn-primary btn-action">
                                ✨ Générer un nouveau planning
                            </button>
                        </div>
                        <div class="col-md-6">
                            <button type="submit" name="action" value="generer_rapport" class="btn btn-info btn-action">
                                📊 Générer le rapport d'occupation
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- SECTION PLANNING -->
            <?php if (!empty($planning)): ?>
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">📋 Planning Hebdomadaire</h5>
                        <?php echo afficher_planning_html($planning); ?>
                    </div>
                </div>

                <!-- CONFLITS -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">🔍 Détection de conflits</h5>
                        <?php echo afficher_conflits_html($planning); ?>
                    </div>
                </div>

                <!-- STATISTIQUES -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Statistiques</h5>
                        <?php echo afficher_statistiques($planning, $salles); ?>
                    </div>
                </div>

                <!-- RAPPORT OCCUPATION -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">🏛️ Rapport d'occupation</h5>
                        <?php echo afficher_rapport_occupation_html($planning, $salles); ?>
                    </div>
                </div>

                <!-- VÉRIFICATION COURS -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Vérification des volumes horaires</h5>
                        <?php echo afficher_verification_cours($planning, $cours, $promotions, $options); ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    📭 Aucun planning disponible. Cliquez sur <strong>Générer un nouveau planning</strong> pour commencer.
                </div>
            <?php endif; ?>

            <!-- SECTION FICHIERS -->
            <div class="card mt-4">
                <div class="card-body">
                    <h5 class="card-title">📁 Fichiers générés</h5>
                    <ul class="list-unstyled">
                        <li>
                            <strong>planning.json :</strong>
                            <?php echo file_exists($fichier_planning_json) ? '✅ Existe' : '❌ Non généré'; ?>
                        </li>
                        <li>
                            <strong>planning.txt :</strong>
                            <?php echo file_exists($fichier_planning_txt) ? '✅ Existe' : '❌ Non généré'; ?>
                        </li>
                        <li>
                            <strong>rapport_occupation.txt :</strong>
                            <?php echo file_exists($fichier_rapport) ? '✅ Existe' : '❌ Non généré'; ?>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- SECTION INFOS DONNÉES -->
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="card-title">🏛️ Salles</h6>
                            <h3 class="text-primary"><?php echo count($salles); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="card-title">👥 Promotions</h6>
                            <h3 class="text-success"><?php echo count($promotions); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="card-title">📚 Cours</h6>
                            <h3 class="text-info"><?php echo count($cours); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="card-title">🎓 Options</h6>
                            <h3 class="text-warning"><?php echo count($options); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="text-center text-white mt-5 pb-5">
        <p>© 2025 SGA – Université Protestante au Congo (UPC) – Faculté des Sciences Informatiques</p>
        <p><small>Développé en PHP procédural – Sans base de données</small></p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
