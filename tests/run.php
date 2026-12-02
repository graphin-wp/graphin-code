<?php
// Banc minimal : php tests/run.php
define('ABSPATH', __DIR__);
require __DIR__ . '/../includes/class-gcode-snippets.php';
$ok = 0; $ko = 0;
function t($name, $cond) { global $ok, $ko; if ($cond) { $ok++; } else { $ko++; echo "ÉCHEC : $name\n"; } }
t('code valide sans balise', GCode_Snippets::lint_php("add_action('init', function(){ echo 1; });") === '');
t('code valide avec balise', GCode_Snippets::lint_php("<?php\n\$a = 1;") === '');
t('code valide avec ?> html <?php', GCode_Snippets::lint_php("function f(){ ?>\n<div>x</div>\n<?php }") === '');
t('erreur détectée', GCode_Snippets::lint_php("function f( {") !== '');
t('php_body retire la balise', GCode_Snippets::php_body("<?php\n\$a=1;") === "\$a=1;");
echo "$ok réussis, $ko échecs\n";
exit($ko ? 1 : 0);
