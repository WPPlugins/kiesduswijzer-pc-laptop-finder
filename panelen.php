<?php
defined('ABSPATH') || exit;

function kiesduswijzer_tca33_fields($page){
    return array(
        'name'=>array(kiesduswijzer_kdw_local('Bedrijfsnaam', 'Company name'),sanitize_text_field(get_bloginfo('name'))),
        'email'=>array(kiesduswijzer_kdw_local('Ontvanger aanvragen', 'Request recipient'),kiesduswijzer_tca3_recipient(),'email'),
        'follow_email'=>array(kiesduswijzer_kdw_local('Ontvanger opvolging (leeg gebruikt aanvraagadres)', 'Follow-up recipient (leave blank to use the request address)'),'','email'),
        'follow'=>array(kiesduswijzer_kdw_local('Vraag aan het begin toestemming voor opvolging', 'Ask for follow-up permission at the start'),false),
        'delay'=>array(kiesduswijzer_kdw_local('Wachttijd voor opvolging in minuten', 'Follow-up delay in minutes'),60,'number',5,1440),
        'subject'=>array(kiesduswijzer_kdw_local('Voorvoegsel van mailonderwerpen', 'Email subject prefix'),kiesduswijzer_kdw_local('Computerkeuzehulp', 'PC & Laptop Finder')),
        'intro'=>array(kiesduswijzer_kdw_local('Uitleg bij het startformulier', 'Introductory form text'),kiesduswijzer_kdw_local('Stel je desktop of laptop samen. Wil je hulp als je tussentijds stopt? Vul dan hieronder je contactgegevens in.', 'Find a desktop or laptop. If you would like help after leaving the finder, enter your contact details below.')),
        'consent'=>array(kiesduswijzer_kdw_local('Tekst bij het toestemmingsvinkje', 'Consent checkbox text'),kiesduswijzer_kdw_local('Ja, {bedrijf} mag mij één keer mailen over mijn computerkeuze als ik de keuzehulp niet afmaak.', 'Yes, {bedrijf} may email me once about choosing a computer if I leave before finishing.')),
        'privacy'=>array(kiesduswijzer_kdw_local('Uitleg onder het vinkje', 'Text below the checkbox'),kiesduswijzer_kdw_local('Met je toestemming ontvangt {bedrijf} je contactgegevens en ingevulde keuzes om je te helpen als je de aanvraag niet afrondt.', 'With your permission, {bedrijf} receives your contact details and answers so they can help if you leave before sending a request.')),
        'privacy_url'=>array(kiesduswijzer_kdw_local('Link naar privacyverklaring (optioneel)', 'Privacy policy URL (optional)'),'','url'),
        'transfer_rate'=>array(kiesduswijzer_kdw_local('Uurtarief voor gegevens overzetten inclusief btw', 'Hourly data transfer rate including VAT'),72.60,'decimal',0,9999),
        'transfer_hours'=>array(kiesduswijzer_kdw_local('Geschat aantal uren voor gegevens overzetten', 'Estimated data transfer hours'),3,'decimal',0.25,100),
    );
}

function kiesduswijzer_tca33_config($page){
    $defaults=array_map(static function($field){return $field[1];},kiesduswijzer_tca33_fields($page));
    return array_replace($defaults,kiesduswijzer_kdw_saved_panel($page));
}

add_action('admin_menu',static function(){
    add_submenu_page('kiesduswijzer_tca-computers',kiesduswijzer_kdw_local('Instellingen', 'Settings'),kiesduswijzer_kdw_local('Instellingen', 'Settings'),'manage_options','kiesduswijzer_tca-settings','kiesduswijzer_tca33_panel');
},21);

function kiesduswijzer_tca33_panel(){
    if (!current_user_can('manage_options')) return;
    $page='settings';
    $fields=kiesduswijzer_tca33_fields($page);
    $settings=kiesduswijzer_tca33_config($page);
    echo '<div class="wrap tca3"><h1>'.($page==='summary'?esc_html(kiesduswijzer_kdw_local('Samenvatting', 'Summary')):esc_html(kiesduswijzer_kdw_local('Instellingen', 'Settings'))).'</h1>';
    if (kiesduswijzer_query('saved') !== '') echo '<div class="notice notice-success"><p>' . esc_html(kiesduswijzer_kdw_local('Wijzigingen opgeslagen.', 'Changes saved.')) . '</p></div>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="kiesduswijzer_tca33_save"><input type="hidden" name="panel" value="'.esc_attr($page).'">';
    wp_nonce_field('kiesduswijzer_tca33_save_'.$page);
    echo '<div class="tca3-panel">';
    foreach($fields as $key=>$field){
        echo '<p><label>';
        if (is_bool($field[1])){
            echo '<input type="checkbox" name="'.esc_attr($key).'" value="1" '.checked($settings[$key],true,false).'> '.esc_html($field[0]);
        } else {
            $type=$field[2] ?? 'text';
            echo esc_html($field[0]).'<br><input class="large-text" type="'.esc_attr($type==='decimal'?'number':$type).'" name="'.esc_attr($key).'" value="'.esc_attr($settings[$key]).'" maxlength="600"';
            if (in_array($type, array('number','decimal'), true)) {
                echo ' min="' . esc_attr($field[3]) . '" max="' . esc_attr($field[4]) . '" required';
            }
            if ($type === 'decimal') echo ' step="0.01"';
            echo '>';
        }
        echo '</label></p>';
    }
    if ($page==='settings') echo '<p>' . esc_html(kiesduswijzer_kdw_local('Gebruik ', 'Use ')) . '<code>{bedrijf}</code>' . esc_html(kiesduswijzer_kdw_local(' in de toestemmings- en privacytekst om de bedrijfsnaam in te voegen. Shortcode ', ' in the consent and privacy text to insert your company name. Shortcode ')) . '<code>[kiesduswijzer]</code>.</p>';
    echo '</div><p><button class="button button-primary">' . esc_html(kiesduswijzer_kdw_local('Wijzigingen opslaan', 'Save changes')) . '</button></p></form></div>';
}

add_action('admin_post_kiesduswijzer_tca33_save',static function(){
    if (!current_user_can('manage_options')) wp_die(esc_html(kiesduswijzer_kdw_local('Geen toegang.', 'Access denied.')));
    $page=kiesduswijzer_tca3_input('panel');
    if ($page!=='settings') wp_die(esc_html(kiesduswijzer_kdw_local('Onbekend scherm.', 'Unknown screen.')));
    check_admin_referer('kiesduswijzer_tca33_save_'.$page);
    $settings=array();
    foreach(kiesduswijzer_tca33_fields($page) as $key=>$field){
        $type=$field[2] ?? 'text';
        $value=kiesduswijzer_tca3_input($key);
        if (is_bool($field[1])) $value=$value==='1';
        elseif ($type==='number') $value=kiesduswijzer_tca3_number($key,$field[3],$field[4]);
        elseif ($type==='decimal') $value=kiesduswijzer_tca3_number($key,$field[3],$field[4],2);
        elseif ($type==='email' && ($key==='email'||$value!=='') && !is_email($value)) wp_die(esc_html(kiesduswijzer_kdw_local('Vul een geldig e-mailadres in.', 'Enter a valid email address.')));
        elseif ($type==='url') $value=esc_url_raw($value,array('http','https'));
        elseif ($value==='') $value=$field[1];
        $settings[$key]=$value;
    }
    if ($page==='settings') update_option('kiesduswijzer_tca3_email',$settings['email'],false);
    kiesduswijzer_kdw_save_panel($page,$settings);
    wp_safe_redirect(admin_url('admin.php?page=kiesduswijzer_tca-'.$page.'&saved=1'));
    exit;
});

function kiesduswijzer_kdw361_standard_overrides(){
    $standard=(array)get_option(kiesduswijzer_kdw_text_option('kiesduswijzer_tca33_standard'),array());
    if (($standard['warranty']['options']['basis']['title']??'')==='3 maanden servicegarantie') {
        unset($standard['warranty']['options']['basis']['title']);
    }
    return $standard;
}

function kiesduswijzer_tca33_public(){
    $settings=kiesduswijzer_tca33_config('settings');
    unset($settings['email'],$settings['follow_email'],$settings['delay'],$settings['subject']);
    return array('settings'=>$settings,'standard'=>kiesduswijzer_kdw361_standard_overrides());
}

function kiesduswijzer_tca33_standard(){
    return json_decode(file_get_contents(__DIR__.'/'.kiesduswijzer_kdw_local_asset('standaard-vragen.json')),true);
}

function kiesduswijzer_tca33_standard_form(){
    $values=kiesduswijzer_kdw361_standard_overrides();
    echo '<h2>' . esc_html(kiesduswijzer_kdw_local('Standaardvragen', 'Standard questions')) . '</h2><p>' . esc_html(kiesduswijzer_kdw_local('Pas de tekst van de ingebouwde vragen en antwoorden aan. Bij RAM en SSD komen de beschikbare antwoorden uit de computerspecificaties.', 'Edit the built-in questions and answers. Available RAM and SSD answers come from the computer specifications.')) . '</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="kiesduswijzer_tca33_standard">';
    wp_nonce_field('kiesduswijzer_tca33_standard');
    $input=static function($key,$label,$value){
        echo '<p><label>'.esc_html($label).'<br><input class="large-text" name="'.esc_attr($key).'" value="'.esc_attr($value).'" maxlength="600" required></label></p>';
    };
    foreach(kiesduswijzer_tca33_standard() as $id=>$row){
        echo '<details class="tca3-panel"><summary><strong>'.esc_html($row['label']).'</strong></summary>';
        $prefix='texts['.$id.']';
        $saved=$values[$id] ?? array();
        if ($id!=='contact_end') $input($prefix.'[heading]',kiesduswijzer_kdw_local('Vraag of titel', 'Question or heading'),$saved['heading'] ?? $row['heading']);
        foreach($row['options'] as $key=>$option){
            $base=$prefix.'[options]['.$key.']';
            $input($base.'[title]',kiesduswijzer_kdw_local('Antwoord of veld', 'Answer or field'), $saved['options'][$key]['title'] ?? $option['title']);
            if ($option['description']!=='') $input($base.'[description]',kiesduswijzer_kdw_local('Toelichting', 'Description'),$saved['options'][$key]['description'] ?? $option['description']);
        }
        echo '</details>';
    }
    echo '<p><button class="button button-primary">' . esc_html(kiesduswijzer_kdw_local('Standaardvragen opslaan', 'Save standard questions')) . '</button></p></form>';
}

add_action('admin_post_kiesduswijzer_tca33_standard',static function(){
    if (!current_user_can('manage_options')) wp_die(esc_html(kiesduswijzer_kdw_local('Geen toegang.', 'Access denied.')));
    check_admin_referer('kiesduswijzer_tca33_standard');
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each allowed question field is sanitized individually below.
    $raw = wp_unslash($_POST['texts'] ?? array());
    if (!is_array($raw)) wp_die(esc_html(kiesduswijzer_kdw_local('Controleer de vragen.', 'Check the questions.')));
    $saved=array();
    $store=static function($value,$default){
        $value=is_string($value)?sanitize_text_field($value):'';
        return $value!=='' && $value!==$default ? $value : null;
    };
    foreach(kiesduswijzer_tca33_standard() as $id=>$row){
        $input=$raw[$id] ?? array();
        $heading=$store($input['heading'] ?? null,$row['heading']);
        if ($heading!==null && $id!=='contact_end') $saved[$id]['heading']=$heading;
        foreach($row['options'] as $key=>$option){
            foreach($option as $field=>$default){
                if ($field==='description' && $default==='') continue;
                $value=$store($input['options'][$key][$field] ?? null,$default);
                if ($value!==null) $saved[$id]['options'][$key][$field]=$value;
            }
        }
    }
    update_option(kiesduswijzer_kdw_text_option('kiesduswijzer_tca33_standard'),$saved,false);
    wp_safe_redirect(admin_url('admin.php?page=kiesduswijzer_tca-questions&saved=1'));
    exit;
});
