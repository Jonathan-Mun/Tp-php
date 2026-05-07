# 🏛️ SGA – Système de Gestion des Auditoires

Application web complète de gestion des plannings d'enseignement en **PHP procédural pur**, sans base de données.

## 📋 Table des matières

- [🚀 Démarrage rapide](#démarrage-rapide)
- [📁 Structure du projet](#structure-du-projet)
- [⚙️ Configuration](#configuration)
- [📚 Fonctionnalités](#fonctionnalités)
- [🔧 Architecture](#architecture)
- [⚠️ Contraintes métier](#contraintes-métier)
- [📖 Mode d'emploi](#mode-demploi)

---

## 🚀 Démarrage rapide

### Prérequis

- PHP 7.4+
- Serveur web (Apache/Nginx)
- Accès en écriture au dossier `/data` et `/logs`

### Installation

1. **Placer les fichiers** dans votre répertoire web :
   ```
   /var/www/html/code/
   ```

2. **Accéder à l'application** :
   ```
   http://localhost/code/index.php
   ```

3. **Générer le premier planning** :
   - Cliquer sur le bouton **"✨ Générer un nouveau planning"**

---

## 📁 Structure du projet

```
/code/
├── index.php                    # Page principale (affichage planning)
├── formulaires.php              # Gestion CRUD des données
├── functions.php                # Legacy (peut être supprimé)
│
├── /includes/
│   ├── helpers.php              # Constantes & utilitaires
│   ├── fonctions_lecture.php    # Chargement des données JSON
│   ├── fonctions_contraintes.php # Vérification des contraintes
│   ├── fonctions_planning.php   # Génération & sauvegarde
│   ├── fonctions_affichage.php  # Rendu HTML
│   └── fonctions_extensions.php # Extensions (conflits, rapports)
│
├── /data/                       # Données persistantes (JSON)
│   ├── salles.json
│   ├── promotions.json
│   ├── cours.json
│   └── options.json
│
├── /logs/                       # Journaux d'erreurs
│   └── sga_erreurs.log
│
├── planning.json                # Planning généré (machine-readable)
├── planning.txt                 # Planning généré (human-readable)
├── rapport_occupation.txt       # Rapport d'occupation des salles
│
└── README.md                    # Cette documentation
```

---

## ⚙️ Configuration

### Variables d'environnement

Les chemins sont définis dans `includes/helpers.php` :

```php
define('BASE_DIR', dirname(__DIR__));
define('DATA_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'data');
define('LOGS_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'logs');
```

### Structure des données JSON

#### `salles.json`
```json
[
  {
    "id": "AUD-L1",
    "designation": "Auditoire principal – Licence 1",
    "capacite": 120
  }
]
```

#### `promotions.json`
```json
[
  {
    "id": "L1",
    "libelle": "Licence 1",
    "effectif": 115
  }
]
```

#### `cours.json`
```json
[
  {
    "id": "CL-L1-01",
    "intitule": "Algorithmique & Structures de données",
    "volume_hebdo": 4,
    "promotion": "L1",
    "option": null,
    "type": "tronc_commun"
  },
  {
    "id": "OPT-L3-SEC-01",
    "intitule": "Cryptographie & Sécurité",
    "volume_hebdo": 4,
    "promotion": "L3",
    "option": "OPT-L3-SEC",
    "type": "option"
  }
]
```

#### `options.json`
```json
[
  {
    "id": "OPT-L3-SEC",
    "libelle": "Sécurité Informatique",
    "promotion_parente": "L3",
    "effectif": 20
  }
]
```

---

## 📚 Fonctionnalités

### 1️⃣ Affichage du Planning
- Vue hebdomadaire (Lundi-Vendredi)
- Créneaux : 08h-12h et 13h-17h
- Carte visuelle des cours par salle
- Distinction cours tronc commun vs options

### 2️⃣ Génération Automatique
- Algorithme best-fit pour l'allocation des salles
- Respect de toutes les contraintes métier
- Gestion des cours de tronc commun et options
- Calcul automatique des volumes horaires

### 3️⃣ Gestion des Données
- ➕ Ajouter salles, promotions, cours, options
- 🗑️ Supprimer des entités
- 📊 Vérification des données en temps réel

### 4️⃣ Détection de Conflits
- Conflit de salle (même salle, même créneau)
- Conflit de groupe (même groupe, même créneau)
- Liste complète des anomalies

### 5️⃣ Rapports
- 📊 Occupation des salles (%)
- 📈 Statistiques globales
- 💾 Export en fichiers TXT et JSON

### 6️⃣ Modifications Manuelles
- ✏️ Modifier une affectation
- ❌ Supprimer une séance
- ➕ Ajouter une affectation personnalisée

---

## 🔧 Architecture

### Pattern de code

**PHP procédural pur** : Sans classes, sans frameworks, uniquement des fonctions.

### Organisation des fichiers

1. **helpers.php** : Constantes, chemins, utilitaires
2. **fonctions_lecture.php** : Chargement des données
3. **fonctions_contraintes.php** : Vérification des règles métier
4. **fonctions_planning.php** : Génération et sauvegarde
5. **fonctions_affichage.php** : Rendu HTML/texte
6. **fonctions_extensions.php** : Fonctionnalités bonus

### Flux d'exécution

```
index.php
    ↓
Charger les données (fonctions_lecture.php)
    ↓
Traiter les actions POST
    ↓
Générer planning (fonctions_planning.php)
    ↓
Vérifier contraintes (fonctions_contraintes.php)
    ↓
Sauvegarder (planning.json, planning.txt)
    ↓
Afficher (fonctions_affichage.php + HTML Bootstrap)
```

---

## ⚠️ Contraintes métier

### 1. Capacité des salles
```
effectif_groupe ≤ capacite_salle
```
✅ Vérifié avant chaque affectation

### 2. Disponibilité des salles
```
Une salle ne peut pas être utilisée 2 fois au même créneau
```
✅ Vérification de `salle_disponible()`

### 3. Indisponibilité des groupes
```
Un groupe ne peut pas avoir 2 cours au même créneau
```
✅ Vérification de `creneau_libre_groupe()`

### 4. Volume horaire respecté
```
Heures affectées ≥ Volume hebdomadaire
```
⚠️ Avertissement si non respecté

### 5. Créneaux valides
```
Lundi-Vendredi | 08h-12h et 13h-17h
```
✅ Défini dans les constantes `JOURS` et `CRENEAUX`

---

## 📖 Mode d'emploi

### Générer un planning automatique

1. Accéder à **index.php**
2. Cliquer **"✨ Générer un nouveau planning"**
3. Attendre le calcul (quelques secondes)
4. Consulter les résultats et avertissements

### Afficher le planning

- **Vue HTML** : Tableau interactif dans index.php
- **Fichier TXT** : `planning.txt` (copie texte lisible)
- **Fichier JSON** : `planning.json` (données structurées)

### Modifier manuellement

1. Cliquer sur une affectation dans la vue HTML
2. Changer la salle ou le créneau
3. Sauvegarder la modification
4. Les contraintes sont revérifiées automatiquement

### Gérer les données

1. Accéder à **formulaires.php**
2. Sélectionner l'onglet (Salles, Promotions, Cours, Options)
3. ➕ Ajouter ou 🗑️ Supprimer

### Générer les rapports

1. Cliquer **"📊 Générer le rapport d'occupation"**
2. Consulter l'affichage HTML
3. Télécharger `rapport_occupation.txt`

---

## 🔍 Algorithme de génération

### 1. Tri des salles
Ordre croissant de capacité → **best-fit** (éviter le gaspillage)

### 2. Tri des cours
- Tronc commun en premier
- Par effectif décroissant (grandes promos d'abord)

### 3. Attribution de créneaux
Pour chaque cours :
- Parcourir tous les créneaux (50 créneaux = 5j × 2 tranches)
- Vérifier disponibilité salle + groupe
- Choisir la plus petite salle capable
- Affecter ou continuer au créneau suivant

### 4. Gestion des erreurs
- Avertissements si volume horaire non atteint
- Liste des salles saturées
- Suggestions d'optimisation

---

## 📊 Statistiques et Rapports

### Statistiques du planning
```
✅ Total affectations : 45
📦 Total créneaux disponibles : 50
📈 Taux de remplissage : 90%
```

### Occupation par salle
```
AUD-L1    : 8/10 créneaux (80%)
AUD-L2    : 7/10 créneaux (70%)
SALLE-MACH: 5/10 créneaux (50%)
```

---

## 🛠️ Développement et extension

### Ajouter une nouvelle fonction

1. Créer la fonction dans le fichier `includes/` approprié
2. Inclure le fichier dans `index.php`
3. Appeler la fonction dans le traitement POST

### Exemple : Ajouter une validation personnalisée

```php
// Dans fonctions_contraintes.php
function ma_validation_personnalisee($planning, $salle, $creneau) {
    // Logique de validation
    return true;
}
```

### Modifier le rendu HTML

Éditer les fonctions de `fonctions_affichage.php` pour personnaliser l'apparence.

---

## 📝 Journalisation

Les erreurs sont enregistrées dans `/logs/sga_erreurs.log` :

```
[2025-04-24 14:30:15] ERREUR : Fichier introuvable : /data/cours.json
[2025-04-24 14:30:16] ERREUR : Capacité invalide pour la salle S01
```

---

## ✅ Checklist de validation

- [x] PHP procédural pur (pas d'OOP)
- [x] Pas de base de données
- [x] Persistance via fichiers JSON
- [x] Vérification des 5 contraintes métier
- [x] Génération automatique du planning
- [x] Affichage HTML responsive (Bootstrap 5)
- [x] Détection de conflits
- [x] Rapport d'occupation
- [x] Modifications manuelles
- [x] Gestion CRUD des données

---

## 📞 Support

Pour toute question ou bug, consultez les logs dans `/logs/sga_erreurs.log`.

---

**Développé avec ❤️ en PHP procédural**  
Université Protestante au Congo – Faculté des Sciences Informatiques (UPC/FSI)  
2025-2026
