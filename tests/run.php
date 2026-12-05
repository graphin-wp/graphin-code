<?php
// Banc minimal : php tests/run.php
define('ABSPATH', __DIR__);
require __DIR__ . '/../includes/class-gcode-snippets.php';
require __DIR__ . '/../includes/class-graphin-gh-updater.php';
$ok = 0; $ko = 0;
function t($name, $cond) { global $ok, $ko; if ($cond) { $ok++; } else { $ko++; echo "ÉCHEC : $name\n"; } }
t('code valide sans balise', GCode_Snippets::lint_php("add_action('init', function(){ echo 1; });") === '');
t('code valide avec balise', GCode_Snippets::lint_php("<?php\n\$a = 1;") === '');
t('code valide avec ?> html <?php', GCode_Snippets::lint_php("function f(){ ?>\n<div>x</div>\n<?php }") === '');
t('erreur détectée', GCode_Snippets::lint_php("function f( {") !== '');
t('php_body retire la balise', GCode_Snippets::php_body("<?php\n\$a=1;") === "\$a=1;");
$U = 'Graphin_GH_Updater_V1';
t('clean_tag v1.2.3', $U::clean_tag(' v1.2.3 ') === '1.2.3');
t('clean_tag sans v', $U::clean_tag('0.2.0') === '0.2.0');
$assets = array(
    array('name' => 'graphin-code.zip.sha256', 'browser_download_url' => 'https://x/sha'),
    array('name' => 'graphin-code.zip', 'browser_download_url' => 'https://x/zip'),
);
t('pick_package trouve le zip', $U::pick_package($assets, 'graphin-code') === 'https://x/zip');
t('pick_package sans zip', $U::pick_package(array(array('name' => 'autre.zip', 'browser_download_url' => 'u')), 'graphin-code') === '');
t('pick_package entrée invalide', $U::pick_package(null, 'graphin-code') === '');
$h = str_repeat('AB', 32);
t('parse_sha hash seul', $U::parse_sha($h . "\n") === strtolower($h));
t('parse_sha hash et nom', $U::parse_sha($h . '  graphin-code.zip') === strtolower($h));
t('parse_sha refuse un hash court', $U::parse_sha('abc123') === '');
t('parse_sha refuse une page HTML', $U::parse_sha('<html>404</html>') === '');
$now = strtotime('2026-12-05T12:00:00Z');
t('is_mature après 24 h', $U::is_mature('2026-12-04T11:59:00Z', $now) === true);
t('is_mature avant 24 h', $U::is_mature('2026-12-04T12:01:00Z', $now) === false);
t('is_mature date vide', !$U::is_mature('', $now));
t('is_newer plus récente', $U::is_newer('0.2.1', '0.2.0') === true);
t('is_newer identique', $U::is_newer('0.2.0', '0.2.0') === false);
t('is_newer plus ancienne', $U::is_newer('0.1.9', '0.2.0') === false);
t('is_newer vide', $U::is_newer('', '0.2.0') === false);
echo "$ok réussis, $ko échecs\n";
exit($ko ? 1 : 0);
