<?php
/*
Plugin Name: KiesDusWijzer – PC & Laptop Finder
Description: Help visitors find the right PC or laptop with a step-by-step quiz.
Version: 3.8.3
Requires at least: 6.5
Requires PHP: 7.4
Author: Tange Computers
Author URI: https://tangecomputers.nl/
Plugin URI: https://kiesduswijzer.nl/
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
Text Domain: kiesduswijzer-pc-laptop-finder
*/
defined('ABSPATH') || exit;
require_once __DIR__ . '/taal.php';

function kiesduswijzer_tca_leads_table() {
    global $wpdb;
    return $wpdb->prefix . (get_option('kiesduswijzer_legacy_followups') ? 'tca_followups' : 'kiesduswijzer_followups');
}
function kiesduswijzer_tca_setup_followups() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = kiesduswijzer_tca_leads_table();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        token_hash char(64) NOT NULL,
        contact_name varchar(255) NOT NULL DEFAULT '',
        email varchar(254) NOT NULL,
        phone varchar(32) NOT NULL DEFAULT '',
        snapshot text,
        consent_at bigint unsigned NOT NULL,
        touched bigint unsigned NOT NULL,
        stage varchar(160) NOT NULL DEFAULT '',
        model varchar(160) NOT NULL DEFAULT '',
        claimed tinyint NOT NULL DEFAULT 0,
        attempts tinyint NOT NULL DEFAULT 0,
        PRIMARY KEY  (token_hash),
        KEY pending (claimed,touched)
    ) $charset;");
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check the schema after dbDelta to confirm the migration.
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table) {
        update_option('kiesduswijzer_tca_followup_version', '3', false);
    }
}
add_filter('cron_schedules',static function ($schedules) {
    $schedules['kiesduswijzer_tca_five_minutes']=array('interval'=>300,'display'=>kiesduswijzer_kdw_local('Elke vijf minuten', 'Every five minutes'));
    return $schedules;
});
add_action('init', static function () {
    if (!has_action('tca_followup_tick')) wp_clear_scheduled_hook('tca_followup_tick');
    if (get_option('kiesduswijzer_tca_followup_version') !== '3') kiesduswijzer_tca_setup_followups();
    if (wp_get_schedule('kiesduswijzer_tca_followup_tick') === 'hourly') wp_clear_scheduled_hook('kiesduswijzer_tca_followup_tick');
    if (!wp_next_scheduled('kiesduswijzer_tca_followup_tick')) wp_schedule_event(time()+300,'kiesduswijzer_tca_five_minutes','kiesduswijzer_tca_followup_tick');
});
register_deactivation_hook(__FILE__, static function () {
    wp_clear_scheduled_hook('kiesduswijzer_tca_followup_tick');
});
require_once __DIR__.'/beheer.php';
require_once __DIR__.'/vragen.php';
require_once __DIR__.'/panelen.php';
require_once __DIR__.'/release34.php';

function kiesduswijzer_tca_followup_request() {
    global $wpdb;
    check_ajax_referer('kiesduswijzer_tca_followup', 'nonce');
    $p = wp_unslash($_POST);
    $token = $p['token'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) wp_send_json_error(null, 400);
    $hash = hash('sha256', $token);
    $table = kiesduswijzer_tca_leads_table();
    $now = time();
    $op = $p['op'] ?? '';
    $brief = static function ($value, $max) {
        return substr(sanitize_text_field(is_string($value) ? $value : ''), 0, $max);
    };
    if ($op === 'start') {
        if (!kiesduswijzer_tca33_config('settings')['follow']) wp_send_json_error(null,403);
        $raw_email = is_string($p['email'] ?? null) ? trim($p['email']) : '';
        $email = sanitize_email($raw_email);
        if (($p['consent'] ?? '') !== '1' || $email !== $raw_email || !is_email($email) || strlen($email)>254) wp_send_json_error(null, 400);
        $rate = 'kiesduswijzer_tca_rate_' . substr(wp_hash(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''))),0,32);
        $count = (int)get_transient($rate);
        if ($count >= 10) wp_send_json_error(null, 429);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The custom follow-up table holds short-lived contact data and uses current, uncached rows.
        $ok = $wpdb->insert($table, array('token_hash'=>$hash, 'contact_name'=>$brief($p['name'] ?? '',240), 'email'=>$email, 'phone'=>$brief($p['phone'] ?? '',32), 'snapshot'=>'', 'consent_at'=>$now, 'touched'=>$now, 'stage'=>kiesduswijzer_kdw_local('Type computer kiezen', 'Choose a computer type')));
        if (!$ok) wp_send_json_error(null, 503);
        set_transient($rate,$count+1,HOUR_IN_SECONDS);
    } elseif ($op === 'close') {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The custom follow-up table holds short-lived contact data and uses current, uncached rows.
        if (false === $wpdb->delete($table,array('token_hash'=>$hash))) wp_send_json_error(null,503);
    } elseif ($op === 'progress') {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The custom follow-up table holds short-lived contact data and uses current, uncached rows.
        $ok = $wpdb->update($table,array('snapshot'=>sanitize_textarea_field(substr(is_string($p['snapshot'] ?? null)?$p['snapshot']:'',0,16000)),'touched'=>$now,'stage'=>$brief($p['stage'] ?? '',160),'model'=>$brief($p['model'] ?? '',160)),array('token_hash'=>$hash,'claimed'=>0));
        if ($ok === false) wp_send_json_error(null,503);
    } else {
        wp_send_json_error(null,400);
    }
    wp_send_json_success();
}
add_action('wp_ajax_kiesduswijzer_tca_followup','kiesduswijzer_tca_followup_request');
add_action('wp_ajax_nopriv_kiesduswijzer_tca_followup','kiesduswijzer_tca_followup_request');

add_action('kiesduswijzer_tca_followup_tick', static function () {
    global $wpdb;
    $table=kiesduswijzer_tca_leads_table();
    $now=time();
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The custom follow-up table holds short-lived contact data and uses current, uncached rows.
    $wpdb->query($wpdb->prepare("DELETE FROM %i WHERE consent_at < %d",$table,$now-7*DAY_IN_SECONDS));
    $settings=kiesduswijzer_tca33_config('settings');
    if (!$settings['follow']) return;
    $cutoff=$now-$settings['delay']*MINUTE_IN_SECONDS;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The custom follow-up table holds short-lived contact data and uses current, uncached rows.
    $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE claimed=0 AND touched<=%d AND attempts<3 ORDER BY touched LIMIT 50",$table,$cutoff));
    foreach ($rows as $record) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Claim the lead atomically before sending a follow-up.
        $claim=$wpdb->query($wpdb->prepare("UPDATE %i SET claimed=1, attempts=attempts+1 WHERE token_hash=%s AND claimed=0 AND touched<=%d",$table,$record->token_hash,$cutoff));
        if ($claim!==1) continue;
        $reply_email = sanitize_email($record->email);
        $headers = is_email($reply_email) ? array('Reply-To: ' . $reply_email) : array();
        $body=implode("\n",array(kiesduswijzer_kdw_local('Deze klant gaf toestemming voor één persoonlijke e-mail over de computerkeuze en heeft nog geen aanvraag of overlegverzoek verzonden.', 'This customer agreed to one personal follow-up email about choosing a computer and has yet to send a request.'),'',kiesduswijzer_kdw_local('Naam: ', 'Name: ').$record->contact_name,'E-mail: '.$reply_email,kiesduswijzer_kdw_local('Telefoon: ', 'Phone: ').$record->phone,kiesduswijzer_kdw_local('Ingevulde gegevens en keuzes:', 'Details and answers provided:'), $record->snapshot,kiesduswijzer_kdw_local('Laatste stap: ', 'Last step: ').$record->stage,'Model: '.($record->model ?: kiesduswijzer_kdw_local('Nog niet gekozen', 'No selection yet')),kiesduswijzer_kdw_local('Toestemming: ', 'Consent: ').wp_date('d-m-Y H:i',$record->consent_at),kiesduswijzer_kdw_local('Laatste activiteit: ', 'Last activity: ').wp_date('d-m-Y H:i',$record->touched)));
        if (wp_mail($settings['follow_email'] ?: $settings['email'],$settings['subject'].kiesduswijzer_kdw_local(' - klant wil persoonlijke opvolging', ' – Customer requested follow-up'),$body,$headers)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The custom follow-up table holds short-lived contact data and uses current, uncached rows.
            $wpdb->delete($table,array('token_hash'=>$record->token_hash));
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The custom follow-up table holds short-lived contact data and uses current, uncached rows.
            $wpdb->update($table,array('claimed'=>0),array('token_hash'=>$record->token_hash));
        }
    }
});






function kiesduswijzer_tca_submit_request() {
    check_ajax_referer('kiesduswijzer_tca_followup','nonce');
    $p=wp_unslash($_POST);
    $GLOBALS['kiesduswijzer_request_language'] = sanitize_key(is_string($p['kdw_language'] ?? null) ? $p['kdw_language'] : '');
    $read=static function ($key) use ($p) {return isset($p[$key]) && is_string($p[$key]) ? trim($p[$key]) : '';};
    $name=sanitize_text_field($read('name'));
    $email = sanitize_email($read('email'));
    $phone=sanitize_text_field(substr($read('phone'),0,32));
    $summary=sanitize_textarea_field($read('summary'));
    $kind=$read('kind');
    $id=$read('request_id');
    if (strlen($name)>512 || $email !== $read('email') || !is_email($email) || strlen($email)>254 || !$summary || strlen($summary)>10000 || !in_array($kind,array('order','consult'),true) || !preg_match('/^[a-f0-9]{32}$/D',$id)) wp_send_json_error(null,400);
    $key='kiesduswijzer_tca_request_'.hash('sha256',$id);
    $state=get_option($key);
    if ($state==='sent') wp_send_json_success();
    $legacy_state = get_option('tca_request_' . hash('sha256', $id));
    if ($legacy_state === 'sent') wp_send_json_success();
    if ($legacy_state === 'pending') wp_send_json_error(null, 409);
    $rate='kiesduswijzer_tca_submit_'.substr(wp_hash(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''))),0,32);
    $count=(int)get_transient($rate);
    if ($count>=8) wp_send_json_error(null,429);
    if (!add_option($key,'pending','','no')) wp_send_json_error(null,409);
    wp_schedule_single_event(time()+DAY_IN_SECONDS,'kiesduswijzer_tca_forget_request',array($key));
    set_transient($rate,$count+1,HOUR_IN_SECONDS);
    $title=$kind==='order'?kiesduswijzer_kdw_local('Beschikbaarheid opgevraagd', 'Availability requested'):kiesduswijzer_kdw_local('Keuze voorgelegd voor overleg', 'Advice requested');
    $body=$title.kiesduswijzer_kdw_local("\n\nNaam: ", "\n\nName: ").$name.kiesduswijzer_kdw_local("\nE-mailadres: ", "\nEmail address: ").$email.kiesduswijzer_kdw_local("\nTelefoon: ", "\nPhone: ").$phone.kiesduswijzer_kdw_local("\n\nSamenstelling van de klant\n", "\n\nCustomer setup\n").$summary;
    if (!wp_mail(kiesduswijzer_tca33_config('settings')['email'],kiesduswijzer_tca33_config('settings')['subject'].' - '.$title,$body,array('Reply-To: '.$email))) {
        delete_option($key);
        wp_send_json_error(null,503);
    }
    if (preg_match('/^[a-f0-9]{64}$/D',$read('lead'))) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The custom follow-up table holds short-lived contact data and uses current, uncached rows.
        $wpdb->delete(kiesduswijzer_tca_leads_table(),array('token_hash'=>hash('sha256',$read('lead'))));
    }
    update_option($key,'sent',false);
    wp_send_json_success();
}
add_action('wp_ajax_kiesduswijzer_tca_submit_request','kiesduswijzer_tca_submit_request');
add_action('wp_ajax_nopriv_kiesduswijzer_tca_submit_request','kiesduswijzer_tca_submit_request');
add_action('kiesduswijzer_tca_forget_request',static function ($key) {
    if (is_string($key) && preg_match('/^kiesduswijzer_tca_request_[a-f0-9]{64}$/D',$key)) delete_option($key);
});

// Let scheduled cleanup jobs from 3.8.1 remove their short-lived replay keys.
add_action('tca_forget_request', static function ($key) {
    if (is_string($key) && preg_match('/^tca_request_[a-f0-9]{64}$/D', $key)) delete_option($key);
});

