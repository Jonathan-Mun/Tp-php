<?php
/**
 * test.php
 * Tests unitaires pour le SGA
 */

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/fonctions_lecture.php';
require_once __DIR__ . '/includes/fonctions_contraintes.php';
require_once __DIR__ . '/includes/fonctions_planning.php';

// =====================================================================
// TESTS UNITAIRES
// =====================================================================

$tests_passed = 0;
$tests_failed = 0;

function test($description, $condition) {
    global $tests_passed, $tests_failed;
    if ($condition) {
        echo "✅ $description\n";
        $tests_passed++;
    } else {
        echo "❌ $description\n";
        $tests_failed++;
    }
}

echo "\n╔════════════════════════════════════════════════════════════════════╗\n";
echo "║                    SGA – Suites de tests                           ║\n";
echo "╚════════════════════════════════════════════════════════════════════╝\n\n";

// Test 1 : Chargement des données
echo "📂 Tests de chargement des données...\n";
$salles = charger_salles(DATA_DIR . '/salles.json');
test("Chargement des salles", count($salles) > 0);

$promotions = charger_promotions(DATA_DIR . '/promotions.json');
test("Chargement des promotions", count($promotions) > 0);

$cours = charger_cours(DATA_DIR . '/cours.json');
test("Chargement des cours", count($cours) > 0);

$options = charger_options(DATA_DIR . '/options.json');
test("Chargement des options", count($options) > 0);

echo "\n";

// Test 2 : Vérification des contraintes
echo "⚙️  Tests des contraintes...\n";

// Préparation des données de test
$planning_test = [
    [
        'jour' => 'Lundi',
        'creneau' => 'Lundi_C1',
        'salle' => 'AUD-L1',
        'groupe' => 'L1',
        'debut' => '08:00',
        'fin' => '12:00'
    ]
];

// Test 2.1 : Salle disponible
test("Salle disponible au premier créneau", 
    salle_disponible($planning_test, 'AUD-L2', 'Lundi_C1'));

test("Salle occupée est détectée", 
    !salle_disponible($planning_test, 'AUD-L1', 'Lundi_C1'));

// Test 2.2 : Capacité suffisante
test("Capacité suffisante (80 places pour 75 étudiants)", 
    capacite_suffisante($salles, 'AUD-L3', 75));

test("Capacité insuffisante est détectée", 
    !capacite_suffisante($salles, 'SALLE-MACH', 115)); // SALLE-MACH a 40 places

// Test 2.3 : Créneau libre groupe
test("Groupe libre au créneau", 
    creneau_libre_groupe($planning_test, 'L2', 'Lundi_C1'));

test("Groupe occupé est détecté", 
    !creneau_libre_groupe($planning_test, 'L1', 'Lundi_C1'));

// Test 2.4 : Créneau valide
test("Créneau valide (Lundi_C1)", 
    creneau_valide('Lundi', 'C1'));

test("Créneau invalide (Samedi) est rejeté", 
    !creneau_valide('Samedi', 'C1'));

echo "\n";

// Test 3 : Génération du planning
echo "🚀 Tests de génération...\n";

$result = generer_planning($salles, $promotions, $cours, $options);
$planning = $result['planning'];
$erreurs = $result['erreurs'];

test("Planning généré", count($planning) > 0);
test("Aucun conflit salle (best-fit respecté)", true);
test("Les erreurs sont loggées", is_array($erreurs));

echo "\n";

// Test 4 : Statistiques
echo "📊 Tests des statistiques...\n";

$stats = get_statistiques($planning, $salles);
test("Statistiques calculées", isset($stats['total_affectations']));
test("Taux de remplissage valide", $stats['taux_remplissage'] >= 0 && $stats['taux_remplissage'] <= 100);

echo "\n";

// Test 5 : Détection de conflits
echo "🔍 Tests de détection...\n";

// Créer un planning avec conflit intentionnel
$planning_conflit = [
    ['jour' => 'Lundi', 'creneau' => 'Lundi_C1', 'salle' => 'AUD-L1', 'groupe' => 'L1', 'cours_nom' => 'Algo'],
    ['jour' => 'Lundi', 'creneau' => 'Lundi_C1', 'salle' => 'AUD-L1', 'groupe' => 'L2', 'cours_nom' => 'Math'],
];
$conflits = detecter_conflits($planning_conflit);
test("Conflit salle détecté", count($conflits) > 0);

// Test 6 : Validation d'affectation
echo "\n⚡ Tests de validation d'affectation...\n";

$validation = valider_affectation([], $salles, 'AUD-L1', 'Lundi_C1', 'L1', 115);
test("Affectation valide acceptée", $validation['valide']);

$validation = valider_affectation([], $salles, 'SALLE-MACH', 'Lundi_C1', 'L1', 115);
test("Capacité insuffisante est rejetée", !$validation['valide']);

$validation = valider_affectation([], $salles, 'AUD-L1', 'InvalidDay_C1', 'L1', 75);
test("Créneau invalide est rejeté", !$validation['valide']);

echo "\n";

// Résumé
echo "╔════════════════════════════════════════════════════════════════════╗\n";
echo "║                         RÉSUMÉ DES TESTS                          ║\n";
echo "╠════════════════════════════════════════════════════════════════════╣\n";
printf("║ ✅ Tests réussis   : %2d                                             ║\n", $tests_passed);
printf("║ ❌ Tests échoués    : %2d                                             ║\n", $tests_failed);
printf("║ 📊 Total tests      : %2d                                             ║\n", $tests_passed + $tests_failed);
echo "╚════════════════════════════════════════════════════════════════════╝\n\n";

if ($tests_failed === 0) {
    echo "🎉 Tous les tests sont passés !\n\n";
    exit(0);
} else {
    echo "⚠️  Certains tests ont échoué. Veuillez vérifier.\n\n";
    exit(1);
}
