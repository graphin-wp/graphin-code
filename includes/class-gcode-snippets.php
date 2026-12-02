<?php
/**
 * Stockage des bouts de code : type de contenu privé « graphin_code ».
 * Le code est dans post_content, les réglages en métadonnées.
 */

if (!defined('ABSPATH')) {
    exit;
}

class GCode_Snippets
{
    const CPT = 'graphin_code';

    const TYPES = [
        'php'  => 'PHP',
        'html' => 'HTML',
        'css'  => 'CSS',
        'js'   => 'JavaScript',
    ];

    const LOCATIONS = [
        'everywhere' => 'Partout (PHP exécuté à chaque chargement)',
        'frontend'   => 'Site public seulement (PHP)',
        'admin'      => 'Administration seulement (PHP)',
        'head'       => 'Dans le <head> du site public',
        'footer'     => 'En pied de page du site public',
        'shortcode'  => 'Seulement par shortcode',
    ];

    public static function init()
    {
        add_action('init', [__CLASS__, 'register']);
    }

    public static function register()
    {
        register_post_type(self::CPT, [
            'labels' => [
                'name'          => 'Graph\'in Code',
                'singular_name' => 'Bout de code',
                'add_new'       => 'Ajouter',
                'add_new_item'  => 'Ajouter un bout de code',
                'edit_item'     => 'Modifier le bout de code',
                'all_items'     => 'Tous les bouts de code',
                'menu_name'     => 'Graph\'in Code',
                'not_found'     => 'Aucun bout de code.',
            ],
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'show_in_rest'        => false,
            'exclude_from_search' => true,
            'menu_icon'           => 'dashicons-editor-code',
            'menu_position'       => 81,
            'supports'            => ['title'],
            'capability_type'     => 'post',
            'capabilities'        => [
                'edit_post'          => 'manage_options',
                'read_post'          => 'manage_options',
                'delete_post'        => 'manage_options',
                'edit_posts'         => 'manage_options',
                'edit_others_posts'  => 'manage_options',
                'delete_posts'       => 'manage_options',
                'publish_posts'      => 'manage_options',
                'read_private_posts' => 'manage_options',
                'create_posts'       => 'manage_options',
            ],
            'map_meta_cap'        => false,
        ]);
    }

    /** Réglages d'un bout de code, avec valeurs par défaut. */
    public static function settings($post_id)
    {
        $type = get_post_meta($post_id, '_gcode_type', true);
        $loc  = get_post_meta($post_id, '_gcode_location', true);
        return [
            'type'     => isset(self::TYPES[$type]) ? $type : 'php',
            'location' => isset(self::LOCATIONS[$loc]) ? $loc : 'everywhere',
            'active'   => get_post_meta($post_id, '_gcode_active', true) === '1',
            'priority' => (int) (get_post_meta($post_id, '_gcode_priority', true) ?: 10),
            'note'     => (string) get_post_meta($post_id, '_gcode_note', true),
            'error'    => (string) get_post_meta($post_id, '_gcode_error', true),
        ];
    }

    /** Bouts de code actifs, triés par priorité. */
    public static function active()
    {
        $ids = get_posts([
            'post_type'        => self::CPT,
            'post_status'      => 'publish',
            'numberposts'      => -1,
            'fields'           => 'ids',
            'meta_key'         => '_gcode_active',
            'meta_value'       => '1',
            'suppress_filters' => true,
            'no_found_rows'    => true,
        ]);
        $out = [];
        foreach ($ids as $id) {
            $s         = self::settings($id);
            $s['id']   = $id;
            $s['code'] = (string) get_post_field('post_content', $id, 'raw');
            $out[]     = $s;
        }
        usort($out, static function ($a, $b) {
            return $a['priority'] <=> $b['priority'] ?: $a['id'] <=> $b['id'];
        });
        return $out;
    }

    /** Retire une balise d'ouverture PHP en tête, comme WPCode. */
    public static function php_body($code)
    {
        return preg_replace('/^\s*<\?php\s*/i', '', (string) $code);
    }

    /**
     * Contrôle de syntaxe PHP sans exécuter le code.
     * Rend '' si le code est valide, sinon le message d'erreur.
     */
    public static function lint_php($code)
    {
        try {
            token_get_all('<?php ' . self::php_body($code), TOKEN_PARSE);
        } catch (\ParseError $e) {
            return sprintf('Erreur de syntaxe ligne %d : %s', $e->getLine(), $e->getMessage());
        }
        return '';
    }

    /** Coupe un bout de code et garde la raison. */
    public static function disable($post_id, $reason)
    {
        update_post_meta($post_id, '_gcode_active', '0');
        update_post_meta($post_id, '_gcode_error', wp_strip_all_tags($reason) . ' (' . wp_date('d/m/Y H:i') . ')');
    }
}
