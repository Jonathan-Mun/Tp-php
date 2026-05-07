<?php
/**
 * formulaires.php
 * Formulaires de gestion des données (CRUD)
 */

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/fonctions_lecture.php';

// =====================================================================
// INITIALISATION
// =====================================================================

$messages = ['success' => [], 'error' => [], 'warning' => []];
$action = $_GET['action'] ?? '';
$type = $_GET['type'] ?? '';

$salles = charger_salles(DATA_DIR . '/salles.json');
$promotions = charger_promotions(DATA_DIR . '/promotions.json');
$cours = charger_cours(DATA_DIR . '/cours.json');
$options = charger_options(DATA_DIR . '/options.json');

// =====================================================================
// TRAITEMENT DES FORMULAIRES
// =====================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['form_action'] ?? '';
    
    if ($action === 'ajouter_salle') {
        $id = trim($_POST['id'] ?? '');
        $designation = trim($_POST['designation'] ?? '');
        $capacite = (int)($_POST['capacite'] ?? 0);
        
        if (empty($id) || empty($designation) || $capacite <= 0) {
            $messages['error'][] = "❌ Veuillez remplir tous les champs correctement.";
        } elseif (isset($salles[$id])) {
            $messages['error'][] = "❌ Cette salle existe déjà.";
        } else {
            $salles[$id] = [
                'id' => $id,
                'designation' => $designation,
                'capacite' => $capacite,
            ];
            $ok = file_put_contents(DATA_DIR . '/salles.json', 
                json_encode(array_values($salles), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            if ($ok) {
                $messages['success'][] = "✅ Salle '$designation' ajoutée avec succès.";
            } else {
                $messages['error'][] = "❌ Erreur lors de la sauvegarde.";
            }
        }
    } elseif ($action === 'ajouter_promotion') {
        $id = trim($_POST['id'] ?? '');
        $libelle = trim($_POST['libelle'] ?? '');
        $effectif = (int)($_POST['effectif'] ?? 0);
        
        if (empty($id) || empty($libelle) || $effectif <= 0) {
            $messages['error'][] = "❌ Veuillez remplir tous les champs correctement.";
        } elseif (isset($promotions[$id])) {
            $messages['error'][] = "❌ Cette promotion existe déjà.";
        } else {
            $promotions[$id] = [
                'id' => $id,
                'libelle' => $libelle,
                'effectif' => $effectif,
            ];
            $ok = file_put_contents(DATA_DIR . '/promotions.json', 
                json_encode(array_values($promotions), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            if ($ok) {
                $messages['success'][] = "✅ Promotion '$libelle' ajoutée avec succès.";
            } else {
                $messages['error'][] = "❌ Erreur lors de la sauvegarde.";
            }
        }
    } elseif ($action === 'ajouter_cours') {
        $id = trim($_POST['id'] ?? '');
        $intitule = trim($_POST['intitule'] ?? '');
        $volume = (int)($_POST['volume_hebdo'] ?? 0);
        $promotion = trim($_POST['promotion'] ?? '');
        $type_cours = $_POST['type'] ?? 'tronc_commun';
        $option = ($_POST['option'] ?? '') ? trim($_POST['option']) : null;
        
        if (empty($id) || empty($intitule) || $volume <= 0 || empty($promotion)) {
            $messages['error'][] = "❌ Veuillez remplir tous les champs requis.";
        } elseif (!isset($promotions[$promotion])) {
            $messages['error'][] = "❌ La promotion sélectionnée n'existe pas.";
        } elseif ($type_cours === 'option' && (!$option || !isset($options[$option]))) {
            $messages['error'][] = "❌ Veuillez sélectionner une option valide.";
        } elseif (isset($cours[$id])) {
            $messages['error'][] = "❌ Ce cours existe déjà.";
        } else {
            $cours[$id] = [
                'id' => $id,
                'intitule' => $intitule,
                'volume_hebdo' => $volume,
                'promotion' => $promotion,
                'type' => $type_cours,
                'option' => $option,
            ];
            $ok = file_put_contents(DATA_DIR . '/cours.json', 
                json_encode(array_values($cours), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            if ($ok) {
                $messages['success'][] = "✅ Cours '$intitule' ajouté avec succès.";
            } else {
                $messages['error'][] = "❌ Erreur lors de la sauvegarde.";
            }
        }
    } elseif ($action === 'ajouter_option') {
        $id = trim($_POST['id'] ?? '');
        $libelle = trim($_POST['libelle'] ?? '');
        $promo_parente = trim($_POST['promotion_parente'] ?? '');
        $effectif = (int)($_POST['effectif'] ?? 0);
        
        if (empty($id) || empty($libelle) || empty($promo_parente) || $effectif <= 0) {
            $messages['error'][] = "❌ Veuillez remplir tous les champs correctement.";
        } elseif (!isset($promotions[$promo_parente])) {
            $messages['error'][] = "❌ La promotion parente n'existe pas.";
        } elseif (isset($options[$id])) {
            $messages['error'][] = "❌ Cette option existe déjà.";
        } else {
            $options[$id] = [
                'id' => $id,
                'libelle' => $libelle,
                'promotion_parente' => $promo_parente,
                'effectif' => $effectif,
            ];
            $ok = file_put_contents(DATA_DIR . '/options.json', 
                json_encode(array_values($options), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            if ($ok) {
                $messages['success'][] = "✅ Option '$libelle' ajoutée avec succès.";
            } else {
                $messages['error'][] = "❌ Erreur lors de la sauvegarde.";
            }
        }
    } elseif ($action === 'supprimer_salle') {
        $id = $_POST['salle_id'] ?? '';
        if (isset($salles[$id])) {
            unset($salles[$id]);
            $ok = file_put_contents(DATA_DIR . '/salles.json', 
                json_encode(array_values($salles), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            if ($ok) {
                $messages['success'][] = "✅ Salle supprimée avec succès.";
            }
        }
    } elseif ($action === 'supprimer_promotion') {
        $id = $_POST['promo_id'] ?? '';
        if (isset($promotions[$id])) {
            unset($promotions[$id]);
            $ok = file_put_contents(DATA_DIR . '/promotions.json', 
                json_encode(array_values($promotions), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            if ($ok) {
                $messages['success'][] = "✅ Promotion supprimée avec succès.";
            }
        }
    }
    
    // Recharger les données
    $salles = charger_salles(DATA_DIR . '/salles.json');
    $promotions = charger_promotions(DATA_DIR . '/promotions.json');
    $cours = charger_cours(DATA_DIR . '/cours.json');
    $options = charger_options(DATA_DIR . '/options.json');
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGA – Gestion des données</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <strong>🏛️ SGA</strong> – Gestion des données
            </a>
            <a href="index.php" class="btn btn-light btn-sm">Retour au planning</a>
        </div>
    </nav>

    <!-- MAIN CONTAINER -->
    <div class="container-fluid mt-5">
        <div class="main-container">
            <!-- HEADER -->
            <div class="header">
                <h1>Gestion des données</h1>
                <p>Ajoutez ou supprimez des salles, promotions et cours</p>
            </div>

            <!-- MESSAGES -->
            <?php foreach ($messages['success'] as $msg): ?>
                <div class="alert alert-success">✅ <?php echo $msg; ?></div>
            <?php endforeach; ?>
            <?php foreach ($messages['error'] as $msg): ?>
                <div class="alert alert-danger">❌ <?php echo $msg; ?></div>
            <?php endforeach; ?>

            <!-- TABS -->
            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#salles"> Salles</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#promotions">Promotions</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#cours">Cours</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#options">Options</a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- SALLES -->
                <div id="salles" class="tab-pane fade show active">
                    <div class="card mt-3">
                        <div class="card-body">
                            <h5 class="card-title">Ajouter une salle</h5>
                            <form method="POST">
                                <input type="hidden" name="form_action" value="ajouter_salle">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <input type="text" name="id" class="form-control" placeholder="ID (ex: AUD-L5)" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <input type="text" name="designation" class="form-control" placeholder="Désignation" required>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <input type="number" name="capacite" class="form-control" placeholder="Capacité" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">Ajouter</button>
                            </form>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-body">
                            <h5 class="card-title">Salles existantes</h5>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Désignation</th>
                                            <th>Capacité</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($salles as $salle): ?>
                                            <tr>
                                                <td><strong><?php echo safe($salle['id']); ?></strong></td>
                                                <td><?php echo safe($salle['designation']); ?></td>
                                                <td><?php echo $salle['capacite']; ?> places</td>
                                                <td>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="form_action" value="supprimer_salle">
                                                        <input type="hidden" name="salle_id" value="<?php echo safe($salle['id']); ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr ?')">🗑️</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PROMOTIONS -->
                <div id="promotions" class="tab-pane fade">
                    <div class="card mt-3">
                        <div class="card-body">
                            <h5 class="card-title">Ajouter une promotion</h5>
                            <form method="POST">
                                <input type="hidden" name="form_action" value="ajouter_promotion">
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <input type="text" name="id" class="form-control" placeholder="ID (ex: L3)" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <input type="text" name="libelle" class="form-control" placeholder="Libellé" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <input type="number" name="effectif" class="form-control" placeholder="Effectif" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">Ajouter</button>
                            </form>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-body">
                            <h5 class="card-title">Promotions existantes</h5>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Libellé</th>
                                            <th>Effectif</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($promotions as $promo): ?>
                                            <tr>
                                                <td><strong><?php echo safe($promo['id']); ?></strong></td>
                                                <td><?php echo safe($promo['libelle']); ?></td>
                                                <td><?php echo $promo['effectif']; ?> étudiants</td>
                                                <td>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="form_action" value="supprimer_promotion">
                                                        <input type="hidden" name="promo_id" value="<?php echo safe($promo['id']); ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr ?')">🗑️</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COURS -->
                <div id="cours" class="tab-pane fade">
                    <div class="card mt-3">
                        <div class="card-body">
                            <h5 class="card-title">Ajouter un cours</h5>
                            <form method="POST">
                                <input type="hidden" name="form_action" value="ajouter_cours">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <input type="text" name="id" class="form-control" placeholder="ID cours" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <input type="text" name="intitule" class="form-control" placeholder="Intitulé" required>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <input type="number" name="volume_hebdo" class="form-control" placeholder="Volume" required>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <select name="promotion" class="form-select" required>
                                            <option>Promotion</option>
                                            <?php foreach ($promotions as $p): ?>
                                                <option value="<?php echo safe($p['id']); ?>"><?php echo safe($p['id']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <select name="type" class="form-select" onchange="document.querySelector('[name=option]').style.display = this.value === 'option' ? 'block' : 'none'" required>
                                            <option value="tronc_commun">Tronc commun</option>
                                            <option value="option">Option</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <select name="option" class="form-select" style="display:none;">
                                            <option>Option</option>
                                            <?php foreach ($options as $o): ?>
                                                <option value="<?php echo safe($o['id']); ?>"><?php echo safe($o['libelle']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">Ajouter</button>
                            </form>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-body">
                            <h5 class="card-title">Cours existants</h5>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Intitulé</th>
                                            <th>Volume</th>
                                            <th>Promo</th>
                                            <th>Type</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cours as $c): ?>
                                            <tr>
                                                <td><strong><?php echo safe($c['id']); ?></strong></td>
                                                <td><?php echo safe($c['intitule']); ?></td>
                                                <td><?php echo $c['volume_hebdo']; ?>h</td>
                                                <td><?php echo safe($c['promotion']); ?></td>
                                                <td><?php echo ucfirst(str_replace('_', ' ', $c['type'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- OPTIONS -->
                <div id="options" class="tab-pane fade">
                    <div class="card mt-3">
                        <div class="card-body">
                            <h5 class="card-title">Ajouter une option</h5>
                            <form method="POST">
                                <input type="hidden" name="form_action" value="ajouter_option">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <input type="text" name="id" class="form-control" placeholder="ID (ex: OPT-L3-DATA)" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <input type="text" name="libelle" class="form-control" placeholder="Libellé" required>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <select name="promotion_parente" class="form-select" required>
                                            <option>Promotion</option>
                                            <?php foreach ($promotions as $p): ?>
                                                <option value="<?php echo safe($p['id']); ?>"><?php echo safe($p['id']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <input type="number" name="effectif" class="form-control" placeholder="Effectif" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">Ajouter</button>
                            </form>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-body">
                            <h5 class="card-title">Options existantes</h5>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm">
                                    <thead class="table-light">Gestion
                                        <tr>
                                            <th>ID</th>
                                            <th>Libellé</th>
                                            <th>Promotion parente</th>
                                            <th>Effectif</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($options as $o): ?>
                                            <tr>
                                                <td><strong><?php echo safe($o['id']); ?></strong></td>
                                                <td><?php echo safe($o['libelle']); ?></td>
                                                <td><?php echo safe($o['promotion_parente']); ?></td>
                                                <td><?php echo $o['effectif']; ?> étudiants</td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
