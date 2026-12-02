<?php
/**
 * Écran d'édition : réglages, éditeur de code, contrôle de syntaxe,
 * colonnes de la liste et alertes quand un bout de code a été coupé.
 */

if (!defined('ABSPATH')) {
    exit;
}

class GCode_Admin
{
    public static function init()
    {
        add_action('add_meta_boxes_' . GCode_Snippets::CPT, [__CLASS__, 'boxes']);
        add_action('save_post_' . GCode_Snippets::CPT, [__CLASS__, 'save'], 10, 2);
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('admin_notices', [__CLASS__, 'notices']);
        add_filter('manage_' . GCode_Snippets::CPT . '_posts_columns', [__CLASS__, 'columns']);
        add_action('manage_' . GCode_Snippets::CPT . '_posts_custom_column', [__CLASS__, 'column'], 10, 2);
        add_filter('post_updated_messages', [__CLASS__, 'messages']);
    }

    public static function boxes($post)
    {
        add_meta_box('gcode-code', 'Code', [__CLASS__, 'box_code'], null, 'normal', 'high');
        add_meta_box('gcode-settings', 'Réglages', [__CLASS__, 'box_settings'], null, 'side', 'high');
    }

    public static function box_code($post)
    {
        $s = GCode_Snippets::settings($post->ID);
        if ($s['error']) {
            echo '<div class="notice notice-error inline"><p><strong>Coupé automatiquement :</strong> ' . esc_html($s['error']) . '</p></div>';
        }
        echo '<textarea id="gcode-content" name="gcode_content" rows="24" style="width:100%;font-family:monospace">'
            . esc_textarea($post->post_content) . '</textarea>';
        echo '<p class="description">PHP : sans balise d\'ouverture. CSS et JavaScript : sans balise &lt;style&gt; ou &lt;script&gt;, elles sont ajoutées. '
            . 'Shortcode (HTML, CSS, JS) : <code>[graphin_code id="' . (int) $post->ID . '"]</code></p>';
    }

    public static function box_settings($post)
    {
        $s = GCode_Snippets::settings($post->ID);
        wp_nonce_field('gcode_save', 'gcode_nonce');
        echo '<p><label><input type="checkbox" name="gcode_active" value="1" ' . checked($s['active'], true, false) . '> <strong>Actif</strong></label></p>';
        echo '<p><label for="gcode-type">Type</label><br><select id="gcode-type" name="gcode_type" style="width:100%">';
        foreach (GCode_Snippets::TYPES as $k => $v) {
            echo '<option value="' . esc_attr($k) . '" ' . selected($s['type'], $k, false) . '>' . esc_html($v) . '</option>';
        }
        echo '</select></p><p><label for="gcode-location">Emplacement</label><br><select id="gcode-location" name="gcode_location" style="width:100%">';
        foreach (GCode_Snippets::LOCATIONS as $k => $v) {
            echo '<option value="' . esc_attr($k) . '" ' . selected($s['location'], $k, false) . '>' . esc_html($v) . '</option>';
        }
        echo '</select></p>';
        echo '<p><label for="gcode-priority">Priorité (plus petit = plus tôt)</label><br><input id="gcode-priority" type="number" name="gcode_priority" value="' . (int) $s['priority'] . '" style="width:100%"></p>';
        echo '<p><label for="gcode-note">Note</label><br><textarea id="gcode-note" name="gcode_note" rows="3" style="width:100%">' . esc_textarea($s['note']) . '</textarea></p>';
        if (GCode_Runner::safe_mode()) {
            echo '<p style="color:#b32d2e"><strong>Mode secours actif :</strong> aucun bout de code ne s\'exécute.</p>';
        }
    }

    public static function save($post_id, $post)
    {
        if (!isset($_POST['gcode_nonce']) || !wp_verify_nonce($_POST['gcode_nonce'], 'gcode_save')) {
            return;
        }
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('manage_options')) {
            return;
        }
        $type     = sanitize_key($_POST['gcode_type'] ?? 'php');
        $location = sanitize_key($_POST['gcode_location'] ?? 'everywhere');
        $type     = isset(GCode_Snippets::TYPES[$type]) ? $type : 'php';
        $location = isset(GCode_Snippets::LOCATIONS[$location]) ? $location : 'everywhere';
        if ($type === 'php' && in_array($location, ['head', 'footer', 'shortcode'], true)) {
            $location = 'everywhere';
        }
        if ($type !== 'php' && in_array($location, ['everywhere', 'frontend', 'admin'], true)) {
            $location = 'footer';
        }
        $code = isset($_POST['gcode_content']) ? wp_unslash($_POST['gcode_content']) : $post->post_content;

        // Le code est écrit tel quel : pas de filtre kses sur du code saisi par un administrateur.
        global $wpdb;
        $wpdb->update($wpdb->posts, ['post_content' => $code], ['ID' => $post_id]);
        clean_post_cache($post_id);

        update_post_meta($post_id, '_gcode_type', $type);
        update_post_meta($post_id, '_gcode_location', $location);
        update_post_meta($post_id, '_gcode_priority', (int) ($_POST['gcode_priority'] ?? 10));
        update_post_meta($post_id, '_gcode_note', sanitize_textarea_field(wp_unslash($_POST['gcode_note'] ?? '')));

        $active = !empty($_POST['gcode_active']);
        $lint   = $type === 'php' ? GCode_Snippets::lint_php($code) : '';
        if ($active && $lint) {
            GCode_Snippets::disable($post_id, $lint);
            set_transient('gcode_lint_' . get_current_user_id(), $lint, 60);
            return;
        }
        update_post_meta($post_id, '_gcode_active', $active ? '1' : '0');
        if ($active) {
            delete_post_meta($post_id, '_gcode_error');
        }
    }

    public static function assets($hook)
    {
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== GCode_Snippets::CPT || !in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }
        $type = isset($_GET['post']) ? GCode_Snippets::settings((int) $_GET['post'])['type'] : 'php';
        $mime = ['php' => 'text/x-php', 'html' => 'text/html', 'css' => 'text/css', 'js' => 'text/javascript'][$type];
        $settings = wp_enqueue_code_editor(['type' => $mime, 'codemirror' => ['indentUnit' => 4, 'lineWrapping' => true]]);
        if ($settings !== false) {
            wp_add_inline_script('code-editor', 'jQuery(function(){wp.codeEditor.initialize("gcode-content",' . wp_json_encode($settings) . ');});');
        }
    }

    public static function notices()
    {
        $lint = get_transient('gcode_lint_' . get_current_user_id());
        if ($lint) {
            delete_transient('gcode_lint_' . get_current_user_id());
            echo '<div class="notice notice-error"><p><strong>Graph\'in Code :</strong> code enregistré mais laissé inactif. ' . esc_html($lint) . '</p></div>';
        }
        if (!current_user_can('manage_options')) {
            return;
        }
        $broken = get_posts([
            'post_type'   => GCode_Snippets::CPT,
            'numberposts' => 20,
            'meta_key'    => '_gcode_error',
            'meta_compare'=> '!=',
            'meta_value'  => '',
        ]);
        foreach ($broken as $p) {
            $s = GCode_Snippets::settings($p->ID);
            if ($s['active'] || !$s['error']) {
                continue;
            }
            echo '<div class="notice notice-warning"><p><strong>Graph\'in Code :</strong> « ' . esc_html($p->post_title) . ' » a été coupé. '
                . esc_html($s['error']) . ' <a href="' . esc_url(get_edit_post_link($p->ID)) . '">Ouvrir</a></p></div>';
        }
    }

    public static function columns($cols)
    {
        return [
            'cb'              => $cols['cb'],
            'title'           => 'Titre',
            'gcode_active'    => 'État',
            'gcode_type'      => 'Type',
            'gcode_location'  => 'Emplacement',
            'gcode_shortcode' => 'Shortcode',
            'date'            => $cols['date'],
        ];
    }

    public static function column($col, $id)
    {
        $s = GCode_Snippets::settings($id);
        switch ($col) {
            case 'gcode_active':
                echo $s['active'] ? '<span style="color:#008a20">Actif</span>' : ($s['error'] ? '<span style="color:#b32d2e">Coupé</span>' : 'Inactif');
                break;
            case 'gcode_type':
                echo esc_html(GCode_Snippets::TYPES[$s['type']]);
                break;
            case 'gcode_location':
                echo esc_html(GCode_Snippets::LOCATIONS[$s['location']]);
                break;
            case 'gcode_shortcode':
                echo $s['type'] === 'php' ? '' : '<code>[graphin_code id="' . (int) $id . '"]</code>';
                break;
        }
    }

    public static function messages($m)
    {
        $m[GCode_Snippets::CPT] = [1 => 'Bout de code mis à jour.', 4 => 'Bout de code mis à jour.', 6 => 'Bout de code enregistré.', 7 => 'Bout de code enregistré.'];
        return $m;
    }
}
