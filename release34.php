<?php
defined('ABSPATH') || exit;

function kiesduswijzer_kdw_style(){
    return array_replace(array('accent'=>'#ff994b','device'=>'all'),array_intersect_key((array)get_option('kiesduswijzer_kdw_style',array()),array('accent'=>true,'device'=>true)));
}
add_action('init',static function(){
    add_shortcode('kiesduswijzer',static function(){return kiesduswijzer_tca3_shortcode();});
},31);
add_action('admin_menu',static function(){
    add_submenu_page('kiesduswijzer_tca-computers',kiesduswijzer_kdw_local('Aan de slag', 'Getting started'),kiesduswijzer_kdw_local('Aan de slag', 'Getting started'),'manage_options','kiesduswijzer_kdw-start','kiesduswijzer_kdw_start');
    add_submenu_page('kiesduswijzer_tca-computers',kiesduswijzer_kdw_local('Thema’s', 'Themes'),kiesduswijzer_kdw_local('Thema’s', 'Themes'),'manage_options','kiesduswijzer_kdw-themes','kiesduswijzer_kdw_themes');
},30);
add_action('admin_enqueue_scripts',static function(){
    if (kiesduswijzer_query('page')!=='kiesduswijzer_kdw-themes') return;
    wp_enqueue_style('kiesduswijzer_kdw-style',plugins_url('stijl34.css',__FILE__),array(),'3.8.2');
    wp_enqueue_script('kiesduswijzer_kdw-themes',plugins_url(kiesduswijzer_kdw_local_asset('thema34.js'),__FILE__),array(),'3.8.2',true);
});
add_action('admin_post_kiesduswijzer_kdw_save',static function(){
    if(!current_user_can('manage_options')) wp_die(esc_html(kiesduswijzer_kdw_local('Geen toegang.', 'Access denied.')));
    check_admin_referer('kiesduswijzer_kdw_save');
    $page=kiesduswijzer_tca3_input('screen');
    $style=kiesduswijzer_kdw_style();
    if($page==='kiesduswijzer_kdw-start'){
        $email=kiesduswijzer_tca3_input('email');
        $name=kiesduswijzer_tca3_input('company');
        if(!is_email($email)||$name==='') wp_die(esc_html(kiesduswijzer_kdw_local('Vul de bedrijfsnaam en een geldig e-mailadres in.', 'Enter your company name and a valid email address.')));
        $settings=(array)get_option('kiesduswijzer_tca33_settings',array());
        $settings['name']=$name;
        $settings['email']=$email;
        update_option('kiesduswijzer_tca33_settings',$settings,false);
        update_option('kiesduswijzer_tca3_email',$email,false);
        $device=kiesduswijzer_tca3_input('device');
        $style['device']=in_array($device,array('laptop','desktop'),true)?$device:'all';
        update_option('kiesduswijzer_kdw_setup_done',true,false);
    } elseif($page!=='kiesduswijzer_kdw-themes') {
        wp_die(esc_html(kiesduswijzer_kdw_local('Onbekend scherm.', 'Unknown screen.')));
    }
    $style['accent']=sanitize_hex_color(kiesduswijzer_tca3_input('accent')) ?: '#ff994b';
    update_option('kiesduswijzer_kdw_style',$style,false);
    wp_safe_redirect(admin_url('admin.php?page='.$page.'&saved=1'));
    exit;
});
function kiesduswijzer_kdw_form($page){
    if(kiesduswijzer_query('saved') !== '') echo '<div class="notice notice-success"><p>' . esc_html(kiesduswijzer_kdw_local('Wijzigingen opgeslagen.', 'Changes saved.')) . '</p></div>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="kiesduswijzer_kdw_save"><input type="hidden" name="screen" value="'.esc_attr($page).'">';
    wp_nonce_field('kiesduswijzer_kdw_save');
}
function kiesduswijzer_kdw_start(){
    if(!current_user_can('manage_options')) return;
    $style=kiesduswijzer_kdw_style();
    $settings=kiesduswijzer_tca33_config('settings');
    echo '<div class="wrap"><h1>' . esc_html(kiesduswijzer_kdw_local('Aan de slag met KiesDusWijzer', 'Getting started with KiesDusWijzer')) . '</h1><p>' . esc_html(kiesduswijzer_kdw_local('Wij wijzen je de weg. Jij kiest wijzer.', 'We guide you to a smarter choice.')) . '</p><h2>' . esc_html(kiesduswijzer_kdw_local('1. Stel je winkel in', '1. Set up your store')) . '</h2>';
    kiesduswijzer_kdw_form('kiesduswijzer_kdw-start');
    echo '<p><label>' . esc_html(kiesduswijzer_kdw_local('Bedrijfsnaam ', 'Company name ')) . '<input required name="company" value="'.esc_attr($settings['name']).'"></label></p>
    <p><label>' . esc_html(kiesduswijzer_kdw_local('E-mailadres voor aanvragen ', 'Request email address ')) . '<input required type="email" name="email" value="'.esc_attr($settings['email']).'"></label></p>
    <p><label>' . esc_html(kiesduswijzer_kdw_local('Accentkleur ', 'Accent colour ')) . '<input type="color" name="accent" value="'.esc_attr($style['accent']).'"></label></p>';
    echo '<p><label>' . esc_html(kiesduswijzer_kdw_local('Aanbod ', 'Catalogue ')) . '<select name="device">';
    foreach(array('all'=>kiesduswijzer_kdw_local('Laptops en desktops', 'Laptops and desktops'),'laptop'=>'Laptops','desktop'=>'Desktops') as $id=>$label) echo '<option value="'.esc_attr($id).'" '.selected($style['device'],$id,false).'>'.esc_html($label).'</option>';
    echo '</select></label></p>';
    echo '<p><button class="button button-primary">' . esc_html(kiesduswijzer_kdw_local('Basisinstellingen opslaan', 'Save basic settings')) . '</button></p></form><h2>' . esc_html(kiesduswijzer_kdw_local('2. Probeer de keuzehulp', '2. Try the finder')) . '</h2><p>' . esc_html(kiesduswijzer_kdw_local('Deze demo gebruikt voorbeeldcomputers en verstuurt geen mail.', 'This demo uses sample computers and sends no email.')) . '</p>';
    echo wp_kses(kiesduswijzer_tca3_shortcode(false,'demo'), array(
        'iframe' => array('class'=>true, 'title'=>true, 'data-tca'=>true, 'data-tca-config'=>true, 'data-tca-questions'=>true, 'style'=>true, 'src'=>true),
    ));
    echo '<h2>' . esc_html(kiesduswijzer_kdw_local('3. Publiceer met je eigen voorraad', '3. Publish with your own stock')) . '</h2><p><a href="'.esc_url(kiesduswijzer_tca3_url()).'">' . esc_html(kiesduswijzer_kdw_local('Beheer je computers', 'Manage your computers')) . '</a>' . esc_html(kiesduswijzer_kdw_local(' en verberg voorbeeldmodellen die je niet aanbiedt. Plaats ', ' and hide sample models you do not sell. Insert ')) . '<code>[kiesduswijzer]</code>' . esc_html(kiesduswijzer_kdw_local(' in een Shortcode-blok.', ' in a Shortcode block.')) . '</p>';
    echo '<p><a href="'.esc_url(admin_url('admin.php?page=kiesduswijzer_kdw-themes')).'">' . esc_html(kiesduswijzer_kdw_local('Thema’s bekijken', 'View themes')) . '</a></p></div>';
}
function kiesduswijzer_kdw_themes(){
    if(!current_user_can('manage_options')) return;
    $style=kiesduswijzer_kdw_style();
    echo '<div class="wrap kdw-theme-admin"><h1>' . esc_html(kiesduswijzer_kdw_local('Thema’s', 'Themes')) . '</h1><p>' . esc_html(kiesduswijzer_kdw_local('Bekijk de vormgeving op desktop of mobiel. Je kleur geldt voor de keuzehulp.', 'Preview the layout on desktop or mobile. Your colour applies to the finder.')) . '</p>';
    kiesduswijzer_kdw_form('kiesduswijzer_kdw-themes');
    echo '<p><button type="button" class="button" id="kdw-preview-size" aria-pressed="false">' . esc_html(kiesduswijzer_kdw_local('Mobiele preview', 'Mobile preview')) . '</button></p><div class="kiesduswijzer_kdw-themes">';
    echo '<div class="kdw-theme-card"><strong>' . esc_html(kiesduswijzer_kdw_local('Basisthema', 'Basic theme')) . '</strong><div class="kdw-preview"><p>' . esc_html(kiesduswijzer_kdw_local('Wat doe je op je computer?', 'What do you use your computer for?')) . '</p><div class="kdw-mini-choice">' . esc_html(kiesduswijzer_kdw_local('Werken en leren', 'Work and study')) . '</div><div class="kdw-mini-product"><img alt="" src="'.esc_url(plugins_url('beelden/keuze-laptop.png',__FILE__)).'"><strong>Refurbished laptop</strong></div><span class="kdw-primary">' . esc_html(kiesduswijzer_kdw_local('Bekijk advies', 'View recommendations')) . '</span></div></div>';
    echo '</div><p><label>' . esc_html(kiesduswijzer_kdw_local('Accentkleur ', 'Accent colour ')) . '<input type="color" name="accent" value="'.esc_attr($style['accent']).'"></label></p>';
    echo '<p><button class="button button-primary">' . esc_html(kiesduswijzer_kdw_local('Thema opslaan', 'Save theme')) . '</button></p></form></div>';
}
add_action('admin_notices',static function(){
    if(!current_user_can('manage_options')||get_option('kiesduswijzer_kdw_setup_done')||kiesduswijzer_query('page')==='kiesduswijzer_kdw-start') return;
    if(!in_array(kiesduswijzer_query('page'),array('kiesduswijzer_tca-computers','kiesduswijzer_tca-new'),true)) return;
    echo '<div class="notice notice-info"><p><a href="'.esc_url(admin_url('admin.php?page=kiesduswijzer_kdw-start')).'">' . esc_html(kiesduswijzer_kdw_local('Aan de slag met KiesDusWijzer', 'Getting started with KiesDusWijzer')) . '</a>' . esc_html(kiesduswijzer_kdw_local(' om je winkel in te stellen en de demo te proberen.', ' to set up your store and try the demo.')) . '</p></div>';
});
