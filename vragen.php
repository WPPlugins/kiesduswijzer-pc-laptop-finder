<?php
defined('ABSPATH') || exit;

add_action('admin_menu', static function(){
    add_submenu_page('kiesduswijzer_tca-computers', kiesduswijzer_kdw_local('Vragen', 'Questions'),kiesduswijzer_kdw_local('Vragen', 'Questions'), 'manage_options', 'kiesduswijzer_tca-questions', 'kiesduswijzer_tca32_admin');
}, 20);


function kiesduswijzer_tca32_admin() {
    if (!current_user_can('manage_options')) return;
    echo '<div class="wrap tca3"><h1>' . esc_html(kiesduswijzer_kdw_local('Vragen', 'Questions')) . '</h1>';
    if (kiesduswijzer_query('saved') !== '') echo '<div class="notice notice-success"><p>' . esc_html(kiesduswijzer_kdw_local('Wijzigingen opgeslagen.', 'Changes saved.')) . '</p></div>';
    kiesduswijzer_tca33_standard_form();
    echo '</div>';
}
