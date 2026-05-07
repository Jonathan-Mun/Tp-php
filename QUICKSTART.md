# 🚀 Guide de Démarrage Rapide – SGA

## ✅ Prérequis

- PHP 7.4 ou supérieur
- Serveur web (Apache avec mod_rewrite ou Nginx)
- Accès en écriture à `/var/www/html/code/`

## 📦 Installation

### 1. Placer les fichiers

Les fichiers doivent être dans :
```
/var/www/html/code/
```

### 2. Vérifier les permissions

```bash
chmod -R 755 /var/www/html/code/
chmod -R 775 /var/www/html/code/data/
chmod -R 775 /var/www/html/code/logs/
```

### 3. Initialiser l'application (optionnel)

Exécuter le script d'initialisation :
```bash
php /var/www/html/code/init.php
```

Ou simplement accéder à `http://localhost/code/index.php`

## 🎯 Utilisation

### 📋 Page principale (index.php)

URL : `http://localhost/code/index.php`

**Actions disponibles :**
- **✨ Générer un nouveau planning** : Crée automatiquement le planning
- **📊 Générer le rapport** : Crée le rapport d'occupation

### ⚙️ Gestion des données (formulaires.php)

URL : `http://localhost/code/formulaires.php`

**Onglets :**
- **🏛️ Salles** : Ajouter/supprimer des salles
- **👥 Promotions** : Ajouter/supprimer des promotions
- **📚 Cours** : Ajouter/supprimer des cours
- **🎓 Options** : Ajouter/supprimer des options

## 📂 Structure des fichiers

```
code/
├── index.php                    # Page principale
├── formulaires.php              # Gestion CRUD
├── init.php                     # Script d'initialisation
├── test.php                     # Tests unitaires
│
├── includes/
│   ├── helpers.php              # Constantes & utilitaires
│   ├── fonctions_lecture.php    # Chargement des données
│   ├── fonctions_contraintes.php # Vérification des contraintes
│   ├── fonctions_planning.php   # Génération du planning
│   ├── fonctions_affichage.php  # Rendu HTML
│   └── fonctions_extensions.php # Extensions (conflits, rapports)
│
├── data/                        # Données persistantes
│   ├── salles.json
│   ├── promotions.json
│   ├── cours.json
│   └── options.json
│
├── logs/                        # Journaux d'erreurs
│   └── sga_erreurs.log
│
├── planning.json                # Planning généré
├── planning.txt                 # Planning en texte
├── rapport_occupation.txt       # Rapport d'occupation
│
├── README.md                    # Documentation complète
├── QUICKSTART.md                # Ce fichier
├── .htaccess                    # Réécriture d'URLs
└── .gitignore                   # Exclusions Git
```

## 🔍 Vérifier que tout fonctionne

### 1. Tester les données
```bash
php /var/www/html/code/test.php
```

### 2. Générer un planning
Accéder à `http://localhost/code/index.php` et cliquer sur "Générer un nouveau planning"

### 3. Vérifier les fichiers créés
```bash
ls -la /var/www/html/code/*.json
ls -la /var/www/html/code/*.txt
ls -la /var/www/html/code/logs/
```

## ⚠️ Dépannage

### Erreur 404
→ Vérifier que `.htaccess` est activé et que `mod_rewrite` est actif

### Erreur "Permission denied"
→ Exécuter : `chmod -R 775 /var/www/html/code/data/ /var/www/html/code/logs/`

### Le planning ne se génère pas
→ Vérifier les logs : `cat /var/www/html/code/logs/sga_erreurs.log`

### Les données JSON ne se chargent pas
→ Vérifier que les fichiers existent dans `/var/www/html/code/data/`

## 🔧 Configuration

Les constantes sont définies dans `includes/helpers.php` :

```php
define('BASE_DIR', dirname(__DIR__));
define('DATA_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'data');
define('LOGS_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'logs');
```

Vous pouvez les modifier si nécessaire.

## 📚 Documentation complète

Voir [README.md](README.md) pour la documentation détaillée.

## 💡 Exemples d'utilisation

### Générer un planning automatique
1. Accéder à `http://localhost/code/index.php`
2. Cliquer sur "✨ Générer un nouveau planning"
3. Attendre le calcul
4. Consulter le tableau des créneaux

### Ajouter une salle
1. Accéder à `http://localhost/code/formulaires.php`
2. Onglet "🏛️ Salles"
3. Remplir le formulaire et valider

### Générer un rapport
1. D'abord générer un planning
2. Cliquer sur "📊 Générer le rapport"
3. Consulter `rapport_occupation.txt`

## ✅ Checklist de validation

- [x] Application fonctionnelle
- [x] Planning généré correctement
- [x] Détection des conflits active
- [x] Rapports disponibles
- [x] Interface web réactive

## 📞 Support

En cas de problème, consultez :
1. Les logs : `/var/www/html/code/logs/sga_erreurs.log`
2. La documentation complète : [README.md](README.md)
3. Exécuter les tests : `php test.php`

---

**Bon scheduling ! 📅**
