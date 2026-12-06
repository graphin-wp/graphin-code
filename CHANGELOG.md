# Journal des versions

## 0.2.1 (06/12/2026)

- Version de contrôle du circuit de mise à jour automatique, sans changement de fonctionnement.

## 0.2.0 (05/12/2026)

- Mises à jour depuis les releases GitHub, installées automatiquement 24 h après leur publication.
- Le zip n'est installé que si son empreinte SHA-256 correspond au fichier .sha256 de la release.
- `define('GRAPHIN_AUTOUPDATE', false);` dans wp-config.php coupe l'installation automatique du site.
- Tests de la classe de mise à jour et contrôle PHP à chaque envoi sur GitHub.

## 0.1.0 (02/12/2026)

- Première version : bouts de code PHP, HTML, CSS et JavaScript, emplacements, priorité, shortcode.
- Contrôle de syntaxe PHP avant activation.
- Arrêt automatique d'un bout de code PHP qui provoque une erreur fatale, avec alerte.
- Mode secours par constante ou par paramètre d'URL.
