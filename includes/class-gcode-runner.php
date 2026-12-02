<?php
/**
 * Exécution des bouts de code actifs.
 *
 * PHP : chaque bout de code est écrit dans un fichier à part
 * (uploads/graphin-code/gcode-<id>-<empreinte>.php) puis inclus. Une erreur
 * fatale cite ce fichier : on sait quel bout de code l'a causée et on le coupe.
 * Le dossier est fermé aux visites directes (.htaccess + index.php).
 *
 * Mode secours : constante GRAPHIN_CODE_SAFE_MODE à true dans wp-config.php,
 * ou ?graphin_code_safe=1 dans l'URL pour un administrateur connecté.
 */

if (!defined('ABSPATH')) {
    exit;
}

class GCode_Runner
{
    /** @var array Bouts de code actifs, chargés une fois. */
    private static $active = null;

    public static function init()
    {
        add_action('plugins_loaded', [__CLASS__, 'run_php'], 20);
        add_action('wp_head', [__CLASS__, 'print_head'], 99);
        add_action('wp_footer', [__CLASS__, 'print_footer'], 99);
        add_shortcode('graphin_code', [__CLASS__, 'shortcode']);
        register_shutdown_function([__CLASS__, 'on_shutdown']);
    }

    public static function safe_mode()
    {
        if (defined('GRAPHIN_CODE_SAFE_MODE') && GRAPHIN_CODE_SAFE_MODE) {
            return true;
        }
        return isset($_GET['graphin_code_safe']) && function_exists('current_user_can') && current_user_can('manage_options');
    }

    private static function active()
    {
        if (self::$active === null) {
            self::$active = self::safe_mode() ? [] : GCode_Snippets::active();
        }
        return self::$active;
    }

    /* ── PHP ───────────────────────────────────────────────────────────── */

    public static function dir()
    {
        $up = wp_upload_dir(null, false);
        return trailingslashit($up['basedir']) . 'graphin-code/';
    }

    private static function prepare_dir()
    {
        $dir = self::dir();
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
        }
        if (!file_exists($dir . '.htaccess')) {
            @file_put_contents($dir . '.htaccess', "Require all denied\nDeny from all\n");
        }
        if (!file_exists($dir . 'index.php')) {
            @file_put_contents($dir . 'index.php', "<?php\n// Silence.\n");
        }
        return $dir;
    }

    /** Chemin du fichier d'un bout de code PHP, écrit au besoin. */
    public static function file_for($id, $code)
    {
        $dir  = self::prepare_dir();
        $hash = substr(md5($code . GCODE_VERSION), 0, 12);
        $file = $dir . 'gcode-' . (int) $id . '-' . $hash . '.php';
        if (!file_exists($file)) {
            foreach ((array) glob($dir . 'gcode-' . (int) $id . '-*.php') as $old) {
                @unlink($old);
            }
            $body = "<?php\nif (!defined('ABSPATH')) { exit; }\n" . GCode_Snippets::php_body($code) . "\n";
            if (@file_put_contents($file, $body) === false) {
                return '';
            }
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($file, true);
            }
        }
        return $file;
    }

    public static function run_php()
    {
        $admin = is_admin() && !wp_doing_ajax();
        foreach (self::active() as $s) {
            if ($s['type'] !== 'php') {
                continue;
            }
            if (($s['location'] === 'frontend' && $admin) || ($s['location'] === 'admin' && !$admin)) {
                continue;
            }
            if (!in_array($s['location'], ['everywhere', 'frontend', 'admin'], true)) {
                continue;
            }
            $file = self::file_for($s['id'], $s['code']);
            if ($file === '') {
                continue;
            }
            try {
                include $file;
            } catch (\Throwable $e) {
                GCode_Snippets::disable($s['id'], $e->getMessage() . ' (ligne ' . ($e->getLine() - 2) . ')');
            }
        }
    }

    /** Erreur fatale dans un fichier de bout de code : on le coupe. */
    public static function on_shutdown()
    {
        $err = error_get_last();
        if (!$err || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }
        $hay = $err['file'] . ' ' . $err['message'];
        if (preg_match('/gcode-(\d+)-[a-f0-9]{12}\.php/', $hay, $m) && function_exists('update_post_meta')) {
            GCode_Snippets::disable((int) $m[1], $err['message']);
        }
    }

    /* ── HTML, CSS, JS ─────────────────────────────────────────────────── */

    private static function wrap($s)
    {
        switch ($s['type']) {
            case 'css':
                return '<style id="graphin-code-' . $s['id'] . '">' . "\n" . $s['code'] . "\n</style>\n";
            case 'js':
                return '<script id="graphin-code-' . $s['id'] . '">' . "\n" . $s['code'] . "\n</script>\n";
            case 'html':
                return $s['code'] . "\n";
        }
        return '';
    }

    private static function print_at($where)
    {
        if (is_admin()) {
            return;
        }
        foreach (self::active() as $s) {
            if ($s['type'] !== 'php' && $s['location'] === $where) {
                echo self::wrap($s); // phpcs:ignore -- code saisi par un administrateur
            }
        }
    }

    public static function print_head()
    {
        self::print_at('head');
    }

    public static function print_footer()
    {
        self::print_at('footer');
    }

    public static function shortcode($atts)
    {
        $id = isset($atts['id']) ? (int) $atts['id'] : 0;
        foreach (self::active() as $s) {
            if ($s['id'] === $id && $s['type'] !== 'php') {
                return self::wrap($s);
            }
        }
        return '';
    }
}
