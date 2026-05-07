# 📌 Notes de Configuration

## Apache / Nginx

### Apache (.htaccess)

Le fichier `.htaccess` contient les configurations suivantes :
- ✅ Réécriture d'URLs via mod_rewrite
- ✅ Compression des réponses (mod_deflate)
- ✅ Headers de sécurité
- ✅ Blocage de l'accès direct aux fichiers JSON

### Nginx

Pour Nginx, ajouter dans la configuration du serveur :

```nginx
location / {
    try_files $uri $uri/ /index.php?$args;
}

location ~ /data/ {
    deny all;
}

location ~ /logs/ {
    deny all;
}

location ~ \.php$ {
    fastcgi_pass unix:/run/php-fpm.sock;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

## Sécurité

### Recommandations

1. **Permissions des fichiers**
   ```bash
   chmod 755 /var/www/html/code/
   chmod 644 /var/www/html/code/*.php
   chmod 775 /var/www/html/code/data/
   chmod 775 /var/www/html/code/logs/
   chmod 644 /var/www/html/code/data/*.json
   ```

2. **Bloquer l'accès direct aux données**
   - Les fichiers JSON ne doivent pas être accessibles en HTTP
   - Le `.htaccess` bloque déjà cet accès

3. **Logs et debugging**
   - Les logs sont dans `/logs/sga_erreurs.log`
   - Vérifier régulièrement le fichier log

4. **Sauvegarde**
   - Sauvegarder régulièrement le dossier `/data/`
   - C'est la seule source de données

## Performance

### Optimisations activées

- ✅ Compression GZIP (via mod_deflate)
- ✅ Cache des fichiers statiques
- ✅ Headers de contrôle de cache
- ✅ Minification du JSON dans le planning

### Limitations connues

- La génération du planning peut prendre quelques secondes
- Pas de paginationpour les gros plannings
- Pas de base de données (plus lent que MySQL)

## Dépannage

### Erreur 500
Vérifier le log Apache/PHP :
```bash
tail -f /var/log/apache2/error.log
```

### Fichiers non trouvés
Vérifier que mod_rewrite est activé :
```bash
a2enmod rewrite
systemctl restart apache2
```

### Permission denied
```bash
chown -R www-data:www-data /var/www/html/code/
chmod -R 775 /var/www/html/code/data/
chmod -R 775 /var/www/html/code/logs/
```

## Déploiement en production

### Avant le déploiement

1. Tester localement : `php test.php`
2. Vérifier la configuration : `php check.php`
3. Générer un planning de test : `php init.php`
4. Vérifier les logs : `cat logs/sga_erreurs.log`

### Sur le serveur

1. Copier les fichiers
2. Configurer les permissions
3. Configurer le serveur web (Apache/Nginx)
4. Créer les dossiers /data et /logs si nécessaire
5. Tester l'application

### Monitoring

- Vérifier régulièrement les logs
- S'assurer que les fichiers JSON ne sont pas corrompus
- Sauvegarder les données régulièrement

## Support multilingue

L'interface est actuellement en français. Pour supporter d'autres langues :

1. Extraire les chaînes statiques
2. Créer des fichiers de traduction (i18n)
3. Modifier `includes/helpers.php`

## Extensions futures possibles

- [ ] Base de données MySQL
- [ ] Authentification utilisateurs
- [ ] Exportation Excel/PDF
- [ ] API REST
- [ ] Vue mobile améliorée
- [ ] Planning drag-and-drop
- [ ] Notifications d'erreurs
- [ ] Synchronisation multi-utilisateurs

---

**Documentation mise à jour : 24/04/2025**
