<?php
defined('ABSPATH') || exit;

function kiesduswijzer_tca3_catalog(){
    $data=get_option('kiesduswijzer_tca3_catalog',false);
    if (is_array($data)) return $data;
    $data=json_decode(file_get_contents(__DIR__.'/start.json'),true);
    if (!is_array($data)) return array();
    $dates=get_option('kiesduswijzer_tca_delivery',array());
    foreach ($data as $id=>$row) {
        $data[$id]['date']=$dates[$id] ?? '';
        $data[$id]['active']=false;
    }
    add_option('kiesduswijzer_tca3_catalog',$data,'',false);
    return $data;
}
function kiesduswijzer_tca3_recipient(){
    return get_option('kiesduswijzer_tca3_email',get_option('admin_email'));
}
function kiesduswijzer_tca3_image($r){
    $url=$r['photo'] ? wp_get_attachment_image_url($r['photo'],'large') : false;
    return $url ?: plugins_url('beelden/keuze-'.($r['type']==='desktop'?'desktop':'laptop').'.png',__FILE__);
}
function kiesduswijzer_tca3_shortcode($catalogue=false,$mode='live'){
    // WordPress passes shortcode attributes as the first argument.
    if ($catalogue===true) return '';
    $style=kiesduswijzer_kdw_style();
    $config=kiesduswijzer_tca33_public();
    $config['style']=$style;
    $config['mode']=$mode;
    $data=$mode==='demo'?json_decode(file_get_contents(__DIR__.'/start.json'),true):kiesduswijzer_tca3_catalog();
    if($mode!=='live') $config['settings']['follow']=false;
    $rows=array();
    foreach($data as $id=>$r){
        if($mode!=='demo' && $style['device']!=='all' && $style['device']!==$r['type']) continue;
        if (!$r['active'] || $r['price']<=0) continue;
        $r['id']=$id;
        $r['image']=esc_url_raw(kiesduswijzer_tca3_image($r));
        unset($r['asset'],$r['photo']);
        $rows[]=$r;
    }
    wp_enqueue_script('kiesduswijzer-embed',plugins_url('embed.js',__FILE__),array(),'3.8.2',true);
    $cfg=$mode==='live'?http_build_query(array('ajax'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('kiesduswijzer_tca_followup'))):'';
    $url=plugins_url(kiesduswijzer_kdw_local_asset('keuzehulp.html'),__FILE__).'?v=3.8.2';
    $url.='#'.$cfg;
    return '<iframe class="tca-embed" title="KiesDusWijzer Computeradvies" data-tca="'.esc_attr(wp_json_encode($rows,JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG)).'" src="'.esc_url($url).'" data-tca-config="'.esc_attr(wp_json_encode($config)).'" style="display:block;width:100%;height:680px;border:0;margin:24px auto"></iframe>';
}
add_action('init',static function(){
    foreach(array('tc_pc_configurator','tange_computeradvies') as $tag) add_shortcode($tag,static function(){return kiesduswijzer_tca3_shortcode();});
},30);

function kiesduswijzer_tca3_url($args=array()){
    return add_query_arg(array_merge(array('page'=>'kiesduswijzer_tca-computers'),$args),admin_url('admin.php'));
}
function kiesduswijzer_tca3_features(){
    return array('laptop'=>array('touch'=>'Touchscreen','light'=>kiesduswijzer_kdw_local('Verlicht toetsenbord', 'Backlit keyboard'),'num'=>kiesduswijzer_kdw_local('Numeriek toetsenbord', 'Numeric keypad'),'usb'=>kiesduswijzer_kdw_local('Opladen via USB-C', 'USB-C charging'),'finger'=>kiesduswijzer_kdw_local('Vingerafdruklezer', 'Fingerprint reader'),'mat'=>kiesduswijzer_kdw_local('Mat scherm', 'Matte display')),
        'desktop'=>array('wifi'=>'Wifi','compact'=>kiesduswijzer_kdw_local('Compacte behuizing', 'Compact case'),'dual'=>kiesduswijzer_kdw_local('Twee schermen', 'Dual monitors'),'expand'=>kiesduswijzer_kdw_local('Uitbreidbaar', 'Upgradeable')));
}
function kiesduswijzer_tca3_levels(){
    return array(kiesduswijzer_kdw_local('Dagelijks gebruik en Office', 'Everyday use and Office'),kiesduswijzer_kdw_local('Ook veel tabbladen en fotobewerking', 'Many browser tabs and photo editing'),kiesduswijzer_kdw_local('Ook videobewerking', 'Video editing'));
}
add_action('admin_menu',static function(){
    add_menu_page('KiesDusWijzer','KiesDusWijzer','manage_options','kiesduswijzer_tca-computers','kiesduswijzer_tca3_admin','dashicons-desktop',26);
    add_submenu_page('kiesduswijzer_tca-computers','Computers','Computers','manage_options','kiesduswijzer_tca-computers','kiesduswijzer_tca3_admin');
    add_submenu_page('kiesduswijzer_tca-computers',kiesduswijzer_kdw_local('Nieuwe computer', 'New computer'),kiesduswijzer_kdw_local('Nieuwe computer', 'New computer'),'manage_options','kiesduswijzer_tca-new','kiesduswijzer_tca3_admin');
});
add_action('admin_enqueue_scripts',static function($hook){
    if (!preg_match('/_page_kiesduswijzer_tca-(computers|new)$/',$hook)) return;
    wp_enqueue_media();
    wp_enqueue_script('kiesduswijzer_tca3-admin',plugins_url(kiesduswijzer_kdw_local_asset('beheer.js'),__FILE__),array('jquery'),'3.8.2',true);
    wp_enqueue_style('kiesduswijzer_tca3-admin',plugins_url('beheer.css',__FILE__),array(),'3.8.2');
});
function kiesduswijzer_tca3_input($key){
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- This helper is called from admin handlers after check_admin_referer().
    return isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
}
function kiesduswijzer_tca3_number($key,$min,$max,$decimals=0){
    $v=str_replace(',','.',kiesduswijzer_tca3_input($key));
    if (!preg_match('/^[0-9]+(?:\.[0-9]+)?$/D',$v) || $v<$min || $v>$max || round((float)$v,$decimals)!==(float)$v) wp_die(esc_html(kiesduswijzer_kdw_local('Controleer het getal bij ', 'Check the number for ')).esc_html($key).esc_html(kiesduswijzer_kdw_local('. Ga terug en probeer opnieuw.', '. Go back and try again.')));
    return $decimals ? (float)$v : (int)$v;
}
add_action('admin_post_kiesduswijzer_tca3_save',static function(){
    if (!current_user_can('manage_options')) wp_die(esc_html(kiesduswijzer_kdw_local('Geen toegang.', 'Access denied.')));
    check_admin_referer('kiesduswijzer_tca3_save');
    $op=kiesduswijzer_tca3_input('op');
    $id=kiesduswijzer_tca3_input('id');
    $data=kiesduswijzer_tca3_catalog();
    if ($op==='email'){
        $email=kiesduswijzer_tca3_input('email');
        if (!is_email($email)) wp_die(esc_html(kiesduswijzer_kdw_local('Vul een geldig e-mailadres in.', 'Enter a valid email address.')));
        update_option('kiesduswijzer_tca3_email',$email,false);
    } else {
        if ($id!=='' && !isset($data[$id])) wp_die(esc_html(kiesduswijzer_kdw_local('Deze computer bestaat niet meer.', 'This computer no longer exists.')));
        if ($op==='quick' && $id!==''){
            $name=kiesduswijzer_tca3_input('name');
            if ($name==='') wp_die(esc_html(kiesduswijzer_kdw_local('Vul de modelnaam in.', 'Enter the model name.')));
            $price=kiesduswijzer_tca3_input('price')===''?0:kiesduswijzer_tca3_number('price',0,999999,2);
            $data[$id]['name']=$name;
            $data[$id]['price']=$price;
            $data[$id]['active']=isset($_POST['active'])&&$price>0;
            $data[$id]['preferred']=isset($_POST['preferred']);
        } elseif ($op==='delete' && $id!==''){
            unset($data[$id]);
        } elseif ($op==='save'){
            $type=kiesduswijzer_tca3_input('type');
            $name=kiesduswijzer_tca3_input('name');
            $cpu=kiesduswijzer_tca3_input('cpu');
            if (!in_array($type,array('laptop','desktop'),true) || $name==='' || $cpu==='') wp_die(esc_html(kiesduswijzer_kdw_local('Vul type, model en processor in.', 'Enter the type, model and processor.')));
            $laptop=$type==='laptop';
            $surface=$laptop && (isset($_POST['surface']) || preg_match('/^Microsoft Surface Laptop\b/i',$name));
            $flags=array();
            foreach(kiesduswijzer_tca3_features()[$type] as $key=>$label) if (isset($_POST['f_'.$key]) || ($surface && $key==='touch')) $flags[]=$key;
            $date=kiesduswijzer_tca3_input('date');
            if ($date!=='' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$m) || !checkdate($m[2],$m[3],$m[1]) || $date>current_time('Y-m-d'))) wp_die(esc_html(kiesduswijzer_kdw_local('Controleer de laatste leverdatum.', 'Check the last shipment date.')));
            $price=kiesduswijzer_tca3_input('price')==='' ? 0 : kiesduswijzer_tca3_number('price',0,999999,2);
            $ram=kiesduswijzer_tca3_number('ram',1,4096);
            $ssd=kiesduswijzer_tca3_number('ssd',1,65536);
            $maxram=$surface ? $ram : kiesduswijzer_tca3_number('maxram',$ram,4096);
            $maxssd=kiesduswijzer_tca3_number('maxssd',$ssd,65536);
            $photo=absint(kiesduswijzer_tca3_input('photo'));
            if ($photo && !wp_attachment_is_image($photo)) wp_die(esc_html(kiesduswijzer_kdw_local('Kies een afbeelding uit de mediabibliotheek.', 'Choose an image from the Media Library.')));
            $asset=($data[$id]['type']??'')===$type ? $data[$id]['asset'] : '';
            if ($id==='') $id='pc-'.wp_generate_uuid4();
            $data[$id]=array('name'=>$name,'cpu'=>$cpu,'type'=>$type,'surface'=>(bool)$surface,'size'=>$laptop?kiesduswijzer_tca3_number('size',7,25,2):0,
                'ram'=>$ram,'ssd'=>$ssd,'maxram'=>$maxram,'maxssd'=>$maxssd,'price'=>$price,'gpu'=>kiesduswijzer_tca3_input('gpu'),
                'tier'=>kiesduswijzer_tca3_number('tier',0,2),'features'=>$flags,'photo'=>$photo,'asset'=>$asset,'date'=>$date,
                'condition'=>kiesduswijzer_tca3_input('condition'),'battery'=>$laptop&&kiesduswijzer_tca3_input('battery')!==''?kiesduswijzer_tca3_number('battery',0,100):'',
                'included'=>kiesduswijzer_tca3_input('included'),'ports'=>kiesduswijzer_tca3_input('ports'),
                'preferred'=>isset($_POST['preferred']),'active'=>isset($_POST['active']) && $price>0,'demo'=>isset($_POST['demo']));
        } else wp_die(esc_html(kiesduswijzer_kdw_local('Onbekende actie.', 'Unknown action.')));
        if (!update_option('kiesduswijzer_tca3_catalog',$data,false) && get_option('kiesduswijzer_tca3_catalog')!=$data) wp_die(esc_html(kiesduswijzer_kdw_local('Opslaan mislukt.', 'Could not save.')));
    }
    wp_safe_redirect(kiesduswijzer_tca3_url(array('done'=>$op)));
    exit;
});
function kiesduswijzer_tca3_form($op,$id=''){
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="kiesduswijzer_tca3_save"><input type="hidden" name="op" value="'.esc_attr($op).'"><input type="hidden" name="id" value="'.esc_attr($id).'">';
    wp_nonce_field('kiesduswijzer_tca3_save');
}
function kiesduswijzer_tca3_admin(){
    if (!current_user_can('manage_options')) return;
    $data=kiesduswijzer_tca3_catalog();
    $id=kiesduswijzer_query('edit');
    echo '<div class="wrap tca3">';
    if ($id!=='' || kiesduswijzer_query('page')==='kiesduswijzer_tca-new'){
        if ($id!=='' && !isset($data[$id])) wp_die(esc_html(kiesduswijzer_kdw_local('Computer niet gevonden.', 'Computer not found.')));
        kiesduswijzer_tca3_editor($id,$data[$id]??array());
        echo '</div>';
        return;
    }
    echo '<h1 class="wp-heading-inline">Computers</h1> <a class="page-title-action" href="'.esc_url(admin_url('admin.php?page=kiesduswijzer_tca-new')).'">' . esc_html(esc_html(kiesduswijzer_kdw_local('Nieuwe computer', 'New computer'))) . '</a><hr class="wp-header-end">';
    if (kiesduswijzer_query('done') !== '') echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(kiesduswijzer_kdw_local('Wijziging opgeslagen.', 'Change saved.')) . '</p></div>';
    $count=count(array_filter($data,static function($r){return $r['active'];}));
    echo '<p><strong>'.(int)$count.esc_html(kiesduswijzer_kdw_local(' van ', ' of ')).count($data).esc_html(kiesduswijzer_kdw_local(' zichtbaar', ' visible')) . '</strong>' . esc_html(kiesduswijzer_kdw_local(' &middot; Prijzen inclusief btw. Klik op een model om het te bewerken. Controleer de voorbeeldspecificaties en prijzen voor publicatie.', ' &middot; Prices include VAT. Click a model to edit it. Check sample specifications and prices before publishing.')) . '</p>
    <div class="tca3-tools"><input type="search" id="tca-search" placeholder="' . esc_attr(kiesduswijzer_kdw_local('Zoek model of processor', 'Search by model or processor')) . '" aria-label="' . esc_attr(kiesduswijzer_kdw_local('Zoek model of processor', 'Search by model or processor')) . '"><select id="tca-filter" aria-label="Filter computers"><option value="">' . esc_html(kiesduswijzer_kdw_local('Alle computers', 'All computers')) . '</option><option value="laptop">Laptops</option><option value="desktop">Desktops</option><option value="off">' . esc_html(kiesduswijzer_kdw_local('Verborgen', 'Hidden')) . '</option><option value="on">' . esc_html(kiesduswijzer_kdw_local('Zichtbaar', 'Visible')) . '</option></select></div>
    <div class="tca3-scroll"><table class="widefat striped"><thead><tr><th>Model</th><th>Processor</th><th>RAM / SSD</th><th>' . esc_html(kiesduswijzer_kdw_local('Prijs incl. btw', 'Price incl. VAT')) . '</th><th>Status</th></tr></thead><tbody>';
    foreach ($data as $key=>$r){
        echo '<tr data-type="'.esc_attr($r['type']).'" data-state="'.($r['active']?'on':'off').'"><td><a class="tca3-name" href="'.esc_url(kiesduswijzer_tca3_url(array('edit'=>$key))).'"><img alt="" loading="lazy" src="'.esc_url(kiesduswijzer_tca3_image($r)).'"><span>'.esc_html($r['name']).(($r['preferred']??$r['surface'])?' <strong style="color:#a04a00">' . esc_html(kiesduswijzer_kdw_local('&#9733; Voorkeur', '&#9733; Featured')) . '</strong>':'').'<small>'.esc_html($r['size']?str_replace('.',',',(string)$r['size']).kiesduswijzer_kdw_local(' inch', ' inches'):'Desktop').($r['demo']?esc_html(kiesduswijzer_kdw_local(' &middot; Voorbeeld', ' &middot; Sample')):'').'</small></span></a><button type="button" class="button-link tca-quick-toggle" aria-expanded="false">' . esc_html(kiesduswijzer_kdw_local('Snel bewerken', 'Quick edit')) . '</button></td><td>'.esc_html($r['cpu']).'</td><td>'.(int)$r['ram'].' / '.(int)$r['ssd'].' GB</td><td>'.($r['price']?'&euro; '.esc_html(number_format($r['price'],2,',','.')):kiesduswijzer_kdw_local('Geen prijs', 'No price')).'</td><td><span class="tca3-state">'.($r['active']?esc_html(kiesduswijzer_kdw_local('Zichtbaar', 'Visible')):esc_html(kiesduswijzer_kdw_local('Verborgen', 'Hidden'))).'</span></td></tr>';
        echo '<tr class="tca-quick-row" hidden><td colspan="5">';
        kiesduswijzer_tca3_form('quick',$key);
        echo '<div class="tca3-grid"><label>' . esc_html(kiesduswijzer_kdw_local('Naam ', 'Model name ')) . '<input name="name" required maxlength="120" value="'.esc_attr($r['name']).'"></label>
        <label>' . esc_html(kiesduswijzer_kdw_local('Prijs incl. btw ', 'Price incl. VAT ')) . '<input type="number" min="0" max="999999" step=".01" name="price" value="'.esc_attr($r['price']).'"></label>
        <label><input type="checkbox" name="active" '.checked($r['active'],true,false).'> '.esc_html(kiesduswijzer_kdw_local('Zichtbaar','Visible')).'</label>
        <label><input type="checkbox" name="preferred" '.checked($r['preferred']??$r['surface'],true,false).'>' . esc_html(kiesduswijzer_kdw_local(' Voorkeursproduct', ' Featured product')) . '</label></div>
        <p><button class="button button-primary">' . esc_html(kiesduswijzer_kdw_local('Opslaan', 'Save')) . '</button> <button type="button" class="button tca-quick-cancel">' . esc_html(kiesduswijzer_kdw_local('Annuleren', 'Cancel')) . '</button></p></form></td></tr>';
    }
    echo '</tbody></table></div></div>';
}
function kiesduswijzer_tca3_editor($id,$r){
    $r+=array('name'=>'','type'=>'laptop','size'=>14,'price'=>'','cpu'=>'','gpu'=>'','ram'=>8,'ssd'=>256,'maxram'=>32,'maxssd'=>2048,'tier'=>0,'features'=>array(),'date'=>'','active'=>true,'surface'=>false,'photo'=>0,'asset'=>'','demo'=>false,'condition'=>'','battery'=>'','included'=>'','ports'=>'');
    $field=static function($key,$title,$attrs=array())use($r){
        echo '<label>' . esc_html($title) . '<input name="' . esc_attr($key) . '" value="' . esc_attr($r[$key]) . '"';
        foreach ($attrs as $name => $value) {
            echo ' ' . esc_attr($name);
            if ($value !== true) echo '="' . esc_attr($value) . '"';
        }
        echo '></label>';
    };
    $flag=static function($key,$title,$on){
        echo '<label><input type="checkbox" name="'.esc_attr($key).'" value="1" '.checked($on,true,false).'> '.esc_html($title).'</label>';
    };
    echo '<a href="'.esc_url(kiesduswijzer_tca3_url()).'">' . esc_html(kiesduswijzer_kdw_local('&larr; Alle computers', '&larr; All computers')) . '</a><h1>'.($id?esc_html($r['name']):esc_html(kiesduswijzer_kdw_local('Nieuwe computer', 'New computer'))).'</h1>';
    kiesduswijzer_tca3_form('save',$id);
    echo '<div class="tca3-panel"><h2>' . esc_html(kiesduswijzer_kdw_local('Model en verkoopprijs', 'Model and selling price')) . '</h2><div class="tca3-grid"><label>Type<select name="type" id="tca-type"><option value="laptop">Laptop</option><option value="desktop" '.selected($r['type'],'desktop',false).'>Desktop</option></select></label>';
    $field('name',kiesduswijzer_kdw_local('Merk en model', 'Brand and model'),array('required'=>true, 'maxlength'=>'120', 'placeholder'=>'Bijv. HP EliteBook 840 G9'));
    $field('price',kiesduswijzer_kdw_local('Prijs inclusief btw in euro', 'Price including VAT in euros'),array('type'=>'number', 'min'=>'0', 'max'=>'999999', 'step'=>'0.01', 'placeholder'=>'499,95'));
    echo '</div><p>';
    $flag('active',kiesduswijzer_kdw_local('Zichtbaar in de keuzehulp', 'Visible in the finder'),$r['active']);
    $flag('preferred',kiesduswijzer_kdw_local('Voorkeursproduct', 'Featured product'),$r['preferred'] ?? $r['surface']);
    $flag('demo',kiesduswijzer_kdw_local('Voorbeeldspecificaties', 'Sample specifications'),$r['demo']);
    echo '</p><p>' . esc_html(kiesduswijzer_kdw_local('Bij Beste koop wordt het best passende voorkeursproduct uitgelicht. Bij Voordelig blijft de prijs leidend. Een computer zonder prijs blijft verborgen. Vink voorbeeldspecificaties uit zodra je de uitvoering hebt gecontroleerd.', 'Best value highlights the best matching featured product. The cheapest option still prioritises price. Computers without a price stay hidden. Clear the sample flag once you have checked the specifications.')) . '</p></div>
    <div class="tca3-panel"><h2>' . esc_html(kiesduswijzer_kdw_local('Specificaties', 'Specifications')) . '</h2><div class="tca3-grid">';
    $field('cpu','Processor',array('required'=>true, 'maxlength'=>'120', 'placeholder'=>'Intel Core i5-1235U'));
    $field('gpu',kiesduswijzer_kdw_local('Aparte videokaart voor gaming', 'Dedicated graphics card for gaming'),array('maxlength'=>'100', 'placeholder'=>'Leeg bij geïntegreerde graphics'));
    $field('date',kiesduswijzer_kdw_local('Laatste levering als nieuw', 'Last shipment as new'),array('type'=>'date', 'max'=>current_time('Y-m-d')));
    $field('ram',kiesduswijzer_kdw_local('Werkgeheugen (GB)', 'Memory (GB)'),array('type'=>'number', 'min'=>'1', 'max'=>'4096', 'required'=>true));
    $field('ssd','SSD (GB)',array('type'=>'number', 'min'=>'1', 'max'=>'65536', 'required'=>true));
    echo '<label>' . esc_html(kiesduswijzer_kdw_local('Geschikt voor', 'Suitable for')) . '<select name="tier">';
    foreach(kiesduswijzer_tca3_levels() as $v=>$label) echo '<option value="'.(int)$v.'" '.selected($r['tier'],$v,false).'>'.esc_html($label).'</option>';
    echo '</select></label>';
    $field('maxram',kiesduswijzer_kdw_local('Maximaal RAM (GB)', 'Maximum RAM (GB)'),array('type'=>'number', 'min'=>'1', 'max'=>'4096', 'required'=>true));
    $field('maxssd',kiesduswijzer_kdw_local('Maximale SSD (GB)', 'Maximum SSD (GB)'),array('type'=>'number', 'min'=>'1', 'max'=>'65536', 'required'=>true));
    $field('size',kiesduswijzer_kdw_local('Schermdiagonaal (inch)', 'Screen diagonal (inches)'),array('type'=>'number', 'min'=>'7', 'max'=>'25', 'step'=>'0.01', 'required'=>true));
    echo '</div><p>' . esc_html(kiesduswijzer_kdw_local('Vul voor vaste onderdelen dezelfde basis- en maximumwaarde in. De prijslijst ondersteunt RAM van 8, 16 en 32 GB en SSD van 256, 512, 1024 en 2048 GB. Bij andere basiswaarden blijft die capaciteit vast.', 'For fixed components, enter the same base and maximum capacities. The price list supports 8, 16 and 32 GB RAM and 256, 512, 1024 and 2048 GB SSDs. Other base capacities stay fixed.')) . '</p>';
    foreach(kiesduswijzer_tca3_features() as $type=>$options){
        echo '<div data-for="'.esc_attr($type).'"><h3>' . esc_html(kiesduswijzer_kdw_local('Eigenschappen', 'Features')) . '</h3><div class="tca3-flags">';
        foreach($options as $key=>$label) $flag('f_'.$key,$label,in_array($key,$r['features'],true));
        echo '</div>';
        if ($type==='laptop'){
            echo '<p>';
            $flag('surface','Microsoft Surface Laptop',$r['surface']);
            echo '</p><p>' . esc_html(kiesduswijzer_kdw_local('Voor Surface Laptops gelden vast RAM en de bestaande SSD-toeslag. De naam Microsoft Surface Laptop wordt automatisch herkend.', 'Surface Laptops have fixed RAM and the existing SSD surcharge. The name Microsoft Surface Laptop is recognised automatically.')) . '</p>';
        }
        echo '</div>';
    }
    echo '</div><div class="tca3-panel"><h2>' . esc_html(kiesduswijzer_kdw_local('Staat en aansluitingen', 'Condition and ports')) . '</h2><div class="tca3-grid">';
    $field('condition',kiesduswijzer_kdw_local('Staat en gebruikssporen', 'Condition and wear'),array('maxlength'=>'160', 'placeholder'=>'Bijv. lichte kras op het deksel'));
    $field('battery',kiesduswijzer_kdw_local('Accugezondheid (%)', 'Battery health (%)'),array('type'=>'number', 'min'=>'0', 'max'=>'100'));
    $field('included',kiesduswijzer_kdw_local('Meegeleverd', 'Included'),array('maxlength'=>'120', 'placeholder'=>'Bijv. originele USB-C-lader'));
    $field('ports',kiesduswijzer_kdw_local('Aansluitingen en adapters', 'Ports and adapters'),array('maxlength'=>'180', 'placeholder'=>'Bijv. HDMI en USB-C met DisplayPort'));
    echo '</div></div><div class="tca3-panel"><h2>' . esc_html(kiesduswijzer_kdw_local('Productfoto', 'Product photo')) . '</h2><img id="tca-preview" src="'.esc_url(kiesduswijzer_tca3_image($r)).'" alt="Voorbeeldfoto"><input type="hidden" name="photo" value="'.(int)$r['photo'].'"><button type="button" id="tca-media" class="button">' . esc_html(kiesduswijzer_kdw_local('Foto kiezen of uploaden', 'Choose or upload a photo')) . '</button> <button type="button" class="button-link" id="tca-reset">' . esc_html(kiesduswijzer_kdw_local('Standaardfoto herstellen', 'Restore default photo')) . '</button>';
    foreach(array('desktop','laptop') as $type){
        $tmp=$r;
        $tmp['photo']=0;
        if ($tmp['type']!==$type) $tmp['asset']='';
        $tmp['type']=$type;
        echo '<input type="hidden" id="tca-img-'.esc_attr($type).'" value="'.esc_url(kiesduswijzer_tca3_image($tmp)).'">';
    }
    echo '</div><p><button class="button button-primary button-hero">' . esc_html(kiesduswijzer_kdw_local('Computer opslaan', 'Save computer')) . '</button> <a class="button button-hero" href="'.esc_url(kiesduswijzer_tca3_url()).'">' . esc_html(kiesduswijzer_kdw_local('Annuleren', 'Cancel')) . '</a></p></form>';
    if ($id){
        kiesduswijzer_tca3_form('delete',$id);
        echo '<button class="button-link-delete" id="tca-delete">' . esc_html(kiesduswijzer_kdw_local('Computer definitief verwijderen', 'Delete computer permanently')) . '</button></form>';
    }
    echo '</div>';
}
