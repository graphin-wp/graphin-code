# Graph'in Code

Bouts de code maison gérés depuis l'administration WordPress, pour remplacer WPCode sur les sites Graph'in.

## Ce que fait l'extension

- Menu **Graph'in Code** : un bout de code par fiche (titre, code, réglages).
- Types : PHP, HTML, CSS, JavaScript.
- Emplacements : PHP partout, site public seulement ou administration seulement ; HTML, CSS et JS dans le `<head>`, en pied de page ou par shortcode `[graphin_code id="123"]`.
- Priorité d'exécution réglable.
- Le PHP est vérifié avant activation : un code avec une erreur de syntaxe est enregistré mais reste inactif.
- Chaque bout de code PHP tourne depuis son propre fichier (`uploads/graphin-code/`, fermé aux visites directes). Si une erreur fatale se produit, le bout de code fautif est coupé tout seul et une alerte s'affiche dans l'administration.
- Mode secours : `define('GRAPHIN_CODE_SAFE_MODE', true);` dans `wp-config.php`, ou `?graphin_code_safe=1` dans l'URL quand un administrateur est connecté. Aucun bout de code ne s'exécute.

## Droits

Seuls les comptes avec la capacité `manage_options` voient et modifient les bouts de code.

## Publication

Chaque push sur `main` avec une nouvelle version dans l'en-tête de `graphin-code.php` publie une release GitHub avec le zip (voir `.github/workflows/release.yml`). La console Graph'in déploie depuis ces releases.

## Tests

`php tests/run.php`
