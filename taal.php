<?php
defined('ABSPATH') || exit;

function kiesduswijzer_kdw_language() {
    $language = $GLOBALS['kiesduswijzer_request_language'] ?? '';
    if (in_array($language, array('en', 'nl'), true)) {
        return $language;
    }
    $locale = determine_locale();
    return preg_match('/^nl(?:[_-]|$)/i', $locale) ? 'nl' : 'en';
}

function kiesduswijzer_kdw_local($dutch, $english) {
    return kiesduswijzer_kdw_language() === 'nl' ? $dutch : $english;
}

function kiesduswijzer_kdw_local_asset($file) {
    if (kiesduswijzer_kdw_language() === 'nl') {
        return $file;
    }
    return preg_replace('/\.(js|html|json)$/', '.en.$1', $file);
}

function kiesduswijzer_kdw_text_option($name) {
    return kiesduswijzer_kdw_language() === 'nl' ? $name : $name . '_en';
}

function kiesduswijzer_kdw_local_fields($page) {
    return $page === 'settings' ? array('subject', 'intro', 'consent', 'privacy') :
        array('title', 'intro', 'quote', 'amount', 'total', 'estimate', 'contact', 'contact_text', 'note', 'order', 'consult', 'copy', 'footer');
}

function kiesduswijzer_kdw_saved_panel($page) {
    $base = 'kiesduswijzer_tca33_' . $page;
    $shared = (array) get_option($base, array());
    if (kiesduswijzer_kdw_language() === 'nl') {
        return $shared;
    }
    $text = array_fill_keys(kiesduswijzer_kdw_local_fields($page), true);
    return array_replace(array_diff_key($shared, $text), array_intersect_key((array) get_option($base . '_en', array()), $text));
}

function kiesduswijzer_kdw_save_panel($page, $values) {
    $base = 'kiesduswijzer_tca33_' . $page;
    $text = array_fill_keys(kiesduswijzer_kdw_local_fields($page), true);
    if (kiesduswijzer_kdw_language() === 'en') {
        update_option($base . '_en', array_intersect_key($values, $text), false);
    }
    $saved = (array) get_option($base, array());
    $shared = array_replace($saved, kiesduswijzer_kdw_language() === 'nl' ? $values : array_diff_key($values, $text));
    update_option($base, $shared, false);
}

function kiesduswijzer_query($key) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation and status indicators, with capabilities checked by the admin screen.
    return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
}

function kiesduswijzer_migrate_options() {
    if (get_option('kiesduswijzer_option_schema') === '382') return;
    foreach (array('tca_delivery', 'tca3_catalog', 'tca3_email', 'tca33_settings', 'tca33_settings_en', 'tca33_summary', 'tca33_summary_en', 'tca33_standard', 'tca33_standard_en', 'tca32_questions', 'kdw_setup_done', 'kdw_style', 'kdw_license_client') as $old_key) {
        $old_value = get_option($old_key, null);
        if ($old_value !== null) add_option('kiesduswijzer_' . $old_key, $old_value, '', false);
    }
    // Upgrades keep using the existing lead table so in-progress enquiries still work.
    if (get_option('tca_followup_version') === '3') {
        add_option('kiesduswijzer_legacy_followups', true, '', false);
        add_option('kiesduswijzer_tca_followup_version', '3', '', false);
    }
    update_option('kiesduswijzer_option_schema', '382', false);
}
add_action('plugins_loaded', 'kiesduswijzer_migrate_options', 5);
