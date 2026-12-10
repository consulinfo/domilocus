<?php
/** OTA booking snapshots and property-specific contract data. */
if (!defined('ABSPATH')) { exit; }

require_once __DIR__ . '/trait-domilocus-ota-policies.php';
class Domilocus_OTA_Contract {
    use Domilocus_OTA_Policies;
    const META = '_domilocus_ota_contract';

    public static function init() {
        add_action('add_meta_boxes', array(__CLASS__, 'metabox'));
        add_action('save_post_domilocus_apartment', array(__CLASS__, 'save_property'));
        add_action('domilocus_booking_main_boxes', array(__CLASS__, 'booking_box'));
        add_action('domilocus_booking_admin_saved', array(__CLASS__, 'save_booking'));
        add_filter('domilocus_settings_tabs', static function ($tabs) { $tabs['ota'] = 'OTA'; return $tabs; });
        add_action('domilocus_render_settings_tab_ota', array(__CLASS__, 'ota_settings'));
        add_action('admin_post_domilocus_save_ota_settings', array(__CLASS__, 'save_settings'));
        add_action('admin_post_domilocus_save_ota_defaults', array(__CLASS__, 'save_channel_defaults'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'admin_styles'));
    }

    public static function admin_styles() {
        $screen = get_current_screen();
        if ($screen && (strpos($screen->id, 'domilocus') !== false || $screen->post_type === 'domilocus_apartment')) {
            wp_enqueue_script('domilocus-ota-policies', DOMILOCUS_PLUGIN_URL . 'assets/js/ota-policies.js', array(), filemtime(__DIR__ . '/../assets/js/ota-policies.js'), true);
            wp_enqueue_style('domilocus-ota-admin', DOMILOCUS_PLUGIN_URL . 'assets/css/ota-admin.css', array(), DOMILOCUS_VERSION);
        }
    }

    public static function is_ota($booking) {
        return !empty($booking->external_platform) || in_array(strtolower($booking->source ?? ''), array('ota','ical','ical_import','booking','booking.com','airbnb','vrbo','homeaway','expedia'), true);
    }

    public static function snapshot($id) {
        $data = domilocus_get_booking_meta($id, self::META, true);
        $data = is_array($data) ? $data : array();
        if (!$id || !class_exists('Domilocus_Booking') || (!empty($data['portal']) && !empty($data['evidence']))) { return $data; }
        $booking = Domilocus_Booking::get_booking($id);
        if (!$booking || !self::is_ota($booking)) { return $data; }
        $aliases = array('booking'=>'booking.com','booking.com'=>'booking.com','airbnb'=>'airbnb','vrbo'=>'vrbo','homeaway'=>'vrbo','expedia'=>'expedia');
        $platform = strtolower(trim((string)($booking->external_platform ?? '')));
        $origin = $aliases[$platform] ?? $aliases[strtolower($booking->source ?? '')] ?? '';
        if (empty($data['portal']) && $origin !== '') { $data['portal'] = $origin; }
        if (empty($data['evidence']) && !empty($booking->platform_booking_code)) { $data['evidence'] = trim(($data['portal'] ?? '').' '.$booking->platform_booking_code); }
        return $data;
    }

    public static function email($booking) {
        $email = domilocus_get_booking_meta($booking->id, '_domilocus_personal_email', true);
        return $email ?: ((self::is_ota($booking) || !empty(((array)domilocus_get_booking_meta($booking->id, '_domilocus_booking_party', true))['for_other'])) ? '' : ($booking->customer_email ?? ''));
    }

    /** Fill an imported draft once, using a uniquely identified property and plan. */
    public static function complete_imported_plan($apartment_id, $data) {
        $portal = strtolower(trim($data['portal'] ?? ''));
        $portal = array('booking'=>'booking.com','homeaway'=>'vrbo')[$portal] ?? $portal;
        $name = trim($data['rate_name'] ?? '');
        if (!$apartment_id || !$portal || !empty($data['accepted'])) { return $data; }
        $matches = array();
        foreach ((array)get_post_meta($apartment_id, '_domilocus_ota_plans', true) as $plan) {
            if ($name === '' || !is_array($plan) || strtolower(trim($plan['portal'] ?? '')) !== $portal || strcasecmp(trim($plan['name'] ?? ''), $name) !== 0) { continue; }
            $matches[] = $plan;
        }
        if (count($matches) > 1) { return $data; }
        $plan = $matches[0] ?? array();
        if (($plan['rules_mode'] ?? '') === 'common') { $plan['rules'] = get_post_meta($apartment_id, '_domilocus_house_rules', true); }
        $defaults = (array)get_post_meta($apartment_id, '_domilocus_ota_channel_defaults', true);
        foreach (array('rules','deposit') as $key) {
            if (empty($plan[$key]) && ($key !== 'rules' || ($plan['rules_mode'] ?? '') !== 'common')) { $plan[$key] = $defaults[$portal][$key] ?? ''; }
        }
        foreach (array('cancellation','rules','deposit') as $key) {
            if (trim($data[$key] ?? '') === '' && !empty($plan[$key])) { $data[$key] = $plan[$key]; }
        }
        return $data;
    }

    public static function fields() {
        return array('included_services'=>'Servizi inclusi e spese (utenze, Wi-Fi, biancheria, pulizie)', 'inventory_spaces'=>'Inventario e spazi accessori utilizzabili', 'departure_terms'=>'Condizioni concordate per partenza anticipata e check-out tardivo', 'house_breaches'=>'Clausola concordata per violazioni del regolamento', 'cin_cir'=>'CIN / CIR di questo alloggio', 'direct_deposit'=>'Prenotazioni dirette: danni, cauzione, importo e restituzione (indicare anche se non prevista)', 'tourist_tax_terms'=>'Imposta di soggiorno: chi riscuote, modalità ed eventuali esenzioni', 'manager_role'=>'Eventuale gestore e titolo di rappresentanza', 'property_identifiers'=>'Identificativi specifici di questo immobile (CIN, dati catastali se pertinenti)');
    }

    /** Reuse the landlord identity already maintained in Domilocus general options. */
    public static function property_data($apartment_id) {
        $data = (array) get_post_meta($apartment_id, '_domilocus_contract_property', true);
        // Preserve existing installations: the per-property value overrides the general structure CIN/CIR.
        if (empty(trim((string) ($data['cin_cir'] ?? '')))) { $data['cin_cir'] = trim((string) get_option('domilocus_manager_cin_cir', '')); }
        if (empty(trim((string) ($data['direct_deposit'] ?? '')))) { $data['direct_deposit'] = 'Non è richiesto un deposito cauzionale anticipato. In caso di danni imputabili all’ospite, esclusa la normale usura, il locatore può richiedere il rimborso dei costi documentati fino a 500 EUR. Resta salvo il diritto al risarcimento del maggior danno documentato nei casi di dolo o colpa grave. La richiesta viene comunicata all’ospite con descrizione dei danni e documentazione dei costi. Non è previsto un addebito automatico. La gestione avviene direttamente con il locatore.'; }
        $data['direct_deposit'] = str_replace(' e non tramite il programma danni Booking.com', '', $data['direct_deposit']);
        $data['direct_deposit'] = str_replace('il rimborso dei costi documentati fino a un massimo di 500 EUR.', 'il rimborso dei costi documentati fino a 500 EUR. Resta salvo il diritto al risarcimento del maggior danno documentato nei casi di dolo o colpa grave.', $data['direct_deposit']);
        $data['landlord_name'] = trim((string) get_option('domilocus_manager_owner_name', ''));
        $data['landlord_tax'] = trim((string) get_option('domilocus_manager_fiscal_code', ''));
        $data['landlord_address'] = trim((string) get_option('domilocus_manager_address', ''));
        return $data;
    }

    public static function metabox() {
        add_meta_box('domilocus-ota-contract', 'Contratto e piani tariffari OTA', array(__CLASS__, 'property_box'), 'domilocus_apartment', 'normal');
    }

    public static function property_box($post) {
        wp_nonce_field('domilocus_ota_property', 'domilocus_ota_property_nonce');
        $data = (array) get_post_meta($post->ID, '_domilocus_contract_property', true);
        echo '<div class="dl-ota"><p class="dl-ota-note">Locatore già collegato alle impostazioni generali · Indirizzo dalla localizzazione dell’immobile · CIN/CIR: se il campo dell’alloggio è vuoto viene usato quello delle opzioni generali</p><details class="dl-ota-details"><summary>Dati del contratto <span>Verifica prima della firma</span></summary><div class="dl-ota-grid">';
        foreach (self::fields() as $key => $label) {
            echo '<p><label>' . esc_html($label) . '<br><input class="widefat" name="dl_property[' . esc_attr($key) . ']" value="' . esc_attr($data[$key] ?? '') . '"></label></p>';
        }
        echo '</div></details>';
        echo '<p><a href="' . esc_url(self::settings_url($post->ID)) . '">Gestisci i piani e le condizioni in Impostazioni OTA</a></p></div>';
    }

    private static function settings_url($id) {
        return add_query_arg(array('page'=>'domilocus-settings', 'tab'=>'ota', 'apartment_id'=>$id), admin_url('admin.php'));
    }

    public static function ota_settings() {
        if (!current_user_can('manage_options')) { return; }
        $apartments = get_posts(array('post_type'=>'domilocus_apartment', 'post_status'=>array('publish','private','draft','pending','future'), 'posts_per_page'=>-1, 'orderby'=>'title', 'order'=>'ASC'));
        if (!$apartments) { echo '<p>Crea un immobile per configurare i suoi portali.</p>'; return; }
        $ids = wp_list_pluck($apartments, 'ID');
        $id = absint($_GET['apartment_id'] ?? 0);
        if (!in_array($id, $ids, true)) { $id = $ids[0]; }
        echo '<div class="dl-ota"><h2>Impostazioni OTA</h2><form method="get"><input type="hidden" name="page" value="domilocus-settings"><input type="hidden" name="tab" value="ota"><label>Immobile <select name="apartment_id">';
        foreach ($apartments as $item) { echo '<option value="' . esc_attr($item->ID) . '" ' . selected($item->ID, $id, false) . '>' . esc_html($item->post_title) . '</option>'; }
        echo '</select></label> <button class="button">Apri immobile</button></form>';
        if (!empty($_GET['ota_saved'])) { echo '<div class="notice notice-success inline"><p>Impostazioni OTA salvate.</p></div>'; }
        self::channel_defaults_form($id);
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="domilocus_save_ota_settings"><input type="hidden" name="apartment_id" value="' . esc_attr($id) . '">';
        wp_nonce_field('domilocus_ota_settings_' . $id);
        $stored = get_post_meta($id, '_domilocus_ota_plans', true);
        echo '<input type="hidden" name="catalog_revision" value="' . esc_attr(hash('sha256', serialize($stored))) . '">';
        echo '<p>Per ogni tariffa puoi incollare i testi dal portale nei campi cancellazione, regole della casa e danni. Per usare il regolamento dell’immobile scegli le regole comuni.</p>';
        $plans = $stored;
        $plans = is_array($plans) ? $plans : array();
        echo '<h3>Piani tariffari</h3><p class="description">Un piano per ogni tariffa del portale. Usa il nome riportato sulla conferma per consentire il riconoscimento durante la lettura dei dati.</p><datalist id="dl-ota-portals"><option value="booking.com"><option value="airbnb"><option value="vrbo"><option value="expedia"><option value="direct"></datalist><div id="dl-plan-rows">';
        foreach ($plans as $i => $plan) { self::plan_row($i, $plan); }
        echo '</div><div class="dl-ota-actions"><button type="button" class="button" data-add-portal="booking.com">+ Booking</button><button type="button" class="button" data-add-portal="airbnb">+ Airbnb</button><button type="button" class="button" data-add-portal="vrbo">+ Vrbo</button><button type="button" class="button" data-add-portal="expedia">+ Expedia</button><button type="button" class="button" id="dl-add-plan" data-add-portal="">+ Altro</button></div><template id="dl-plan-template">';
        self::plan_row('__INDEX__', array());
        echo '</template><input type="hidden" name="catalog_complete" value="1">';
        submit_button('Salva piani OTA');
        echo '</form></div>';
    }

    private static function plan_row($i, $p) {
        echo '<fieldset class="dl-ota-card"><legend class="screen-reader-text">Piano tariffario</legend><div class="dl-ota-grid">';
        foreach (array('portal'=>'Portale', 'name'=>'Nome tariffa') as $key=>$label) {
            echo '<label>' . esc_html($label) . '<input type="text" ' . ($key === 'portal' ? 'list="dl-ota-portals"' : '') . ' name="dl_plans[' . esc_attr($i) . '][' . esc_attr($key) . ']" value="' . esc_attr($p[$key] ?? '') . '"></label>';
        }
        echo '</div><details class="dl-ota-details"><summary>Condizioni del piano <span>' . (!empty($p['cancellation']) && (!empty($p['rules']) || ($p['rules_mode'] ?? '') === 'common') && !empty($p['deposit']) ? 'Compilate' : 'Da completare') . '</span></summary>';
        self::policy_controls($i, $p);
        echo '<div class="dl-ota-grid">';
        foreach (array('cancellation'=>'Cancellazione e penali', 'rules'=>'Regole specifiche del canale (testo completo)', 'deposit'=>'Danni, cauzione e spese ulteriori') as $key=>$label) {
            echo '<label>' . esc_html($label) . '<textarea rows="3" name="dl_plans[' . esc_attr($i) . '][' . esc_attr($key) . ']">' . esc_textarea($p[$key] ?? '') . '</textarea></label>';
        }
        echo '</div></details><label class="dl-ota-remove"><input type="checkbox" name="dl_plans[' . esc_attr($i) . '][remove]" value="1"> Elimina questo piano al salvataggio</label></fieldset>';
    }

    private static function channel_defaults_form($id) {
        $defaults = get_post_meta($id, '_domilocus_ota_channel_defaults', true);
        echo '<h3>Condizioni comuni del portale</h3><p>Incolla le regole della casa e le condizioni sui danni valide per tutte le tariffe dello stesso annuncio. Puoi indicare eccezioni nei singoli piani.</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="domilocus_save_ota_defaults"><input type="hidden" name="apartment_id" value="' . esc_attr($id) . '"><input type="hidden" name="revision" value="' . esc_attr(hash('sha256', serialize($defaults))) . '">';
        wp_nonce_field('domilocus_ota_defaults_' . $id);
        foreach (array('booking.com'=>'Booking.com','airbnb'=>'Airbnb','vrbo'=>'Vrbo','expedia'=>'Expedia') as $key=>$label) {
            echo '<details class="dl-ota-details"><summary>' . esc_html($label) . '</summary><div class="dl-ota-grid">';
            foreach (array('rules'=>'Regole della casa pubblicate', 'deposit'=>'Danni e cauzione') as $field=>$title) {
                echo '<label>' . esc_html($title) . '<textarea rows="3" name="defaults[' . esc_attr($key) . '][' . esc_attr($field) . ']">' . esc_textarea($defaults[$key][$field] ?? '') . '</textarea></label>';
            }
            echo '</div></details>';
        }
        submit_button('Salva condizioni comuni', 'secondary');
        echo '</form>';
    }

    public static function save_channel_defaults() {
        $id = absint($_POST['apartment_id'] ?? 0);
        check_admin_referer('domilocus_ota_defaults_' . $id);
        if (!current_user_can('manage_options') || !current_user_can('edit_post', $id) || get_post_type($id) !== 'domilocus_apartment') { wp_die('Accesso non consentito.'); }
        $old = get_post_meta($id, '_domilocus_ota_channel_defaults', true);
        if (($_POST['revision'] ?? '') !== hash('sha256', serialize($old))) { wp_die('Le condizioni sono cambiate. Riapri le impostazioni.'); }
        $defaults = array();
        foreach (array('booking.com','airbnb','vrbo','expedia') as $portal) {
            foreach (array('rules','deposit') as $key) {
                $value = $_POST['defaults'][$portal][$key] ?? null;
                if (!is_string($value)) { wp_die('Modulo condizioni incompleto.'); }
                $defaults[$portal][$key] = sanitize_textarea_field(wp_unslash($value));
            }
        }
        if ($defaults !== $old && !update_post_meta($id, '_domilocus_ota_channel_defaults', wp_slash($defaults), $old)) { wp_die('Salvataggio non riuscito. Riapri le impostazioni OTA.'); }
        wp_safe_redirect(add_query_arg('ota_saved', '1', self::settings_url($id)));
        exit;
    }

    public static function save_property($id) {
        if (wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $id)
            || !isset($_POST['domilocus_ota_property_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['domilocus_ota_property_nonce'])), 'domilocus_ota_property')) { return; }
        $data = array();
        $input = isset($_POST['dl_property']) && is_array($_POST['dl_property']) ? map_deep(wp_unslash($_POST['dl_property']), 'sanitize_text_field') : array();
        foreach (self::fields() as $key=>$label) { $data[$key] = sanitize_text_field($input[$key] ?? ''); }
        update_post_meta($id, '_domilocus_contract_property', $data);
    }

    public static function save_settings() {
        $id = absint($_POST['apartment_id'] ?? 0);
        check_admin_referer('domilocus_ota_settings_' . $id);
        if (!current_user_can('manage_options') || !current_user_can('edit_post', $id) || get_post_type($id) !== 'domilocus_apartment') { wp_die('Accesso non consentito.'); }
        $previous = get_post_meta($id, '_domilocus_ota_plans', true);
        if (empty($_POST['catalog_complete']) || ($_POST['catalog_revision'] ?? '') !== hash('sha256', serialize($previous))) { wp_die('Modulo incompleto o modificato da un altro operatore. Riapri le impostazioni.'); }
        $plans = array();
        $input = isset($_POST['dl_plans']) && is_array($_POST['dl_plans']) ? map_deep(wp_unslash($_POST['dl_plans']), 'sanitize_textarea_field') : array();
        foreach ($input as $p) {
            if (!is_array($p) || !empty($p['remove'])) { continue; }
            if (empty($p['portal']) || empty($p['name'])) { wp_die('Indica portale e nome della tariffa oppure seleziona la rimozione del piano.'); }
            $plans[] = array('portal'=>sanitize_text_field($p['portal']), 'name'=>sanitize_text_field($p['name']), 'cancellation'=>sanitize_textarea_field($p['cancellation'] ?? ''), 'rules'=>sanitize_textarea_field($p['rules'] ?? ''), 'deposit'=>sanitize_textarea_field($p['deposit'] ?? '')) + self::clean_policy($p);
        }
        if ($plans !== $previous && !update_post_meta($id, '_domilocus_ota_plans', wp_slash($plans), $previous)) { wp_die('Salvataggio non riuscito. Riapri le impostazioni OTA.'); }
        wp_safe_redirect(add_query_arg('ota_saved', '1', self::settings_url($id)));
        exit;
    }

    public static function booking_box($id) {
        global $wpdb;
        $snap = self::snapshot($id);
        $commercial = (array)domilocus_get_booking_meta($id, '_domilocus_direct_commercial', true);
        $signed = class_exists('Domilocus_Contract') && Domilocus_Contract::is_signed($id);
        $email = domilocus_get_booking_meta($id, '_domilocus_personal_email', true);
        echo '<input type="hidden" id="dl-payout-rule" name="dl_ota[payout_rule]" value="' . esc_attr($snap['payout_rule'] ?? '') . '">';
        echo '<div class="postbox"><div class="postbox-header"><h2>Portale, tariffa e contratto</h2></div><div class="inside dl-ota"><input type="hidden" name="dl_ota_present" value="1">';
        echo '<fieldset data-dl-only="direct" class="dl-ota-card" '.($signed ? 'disabled' : '').'><legend>Tariffa concordata — prenotazione diretta/manuale</legend><input type="hidden" name="dl_commercial_present" value="1"><p class="description">Compila per riportare la tariffa concordata senza ricalcolare il prezzo. Lo sconto non modifica le condizioni di cancellazione. Lascia vuoto se la tariffa è già collegata alla prenotazione.</p><div class="dl-ota-grid">';
        if (class_exists('Domilocus_Pro_Rate_Plans')) {
            $plans = Domilocus_Pro_Rate_Plans::get_active_plans();
            echo '<label>Tariffa scelta<select name="dl_commercial[plan]"><option value="">'.esc_html(!empty($commercial['rate_name']) ? 'Mantieni: '.$commercial['rate_name'] : 'Seleziona tariffa').'</option>';
            foreach ($plans as $plan) {
                echo '<option value="'.esc_attr($plan['slug']).'">'.esc_html($plan['name']).'</option>';
            }
            echo '</select></label>';
            if (!$plans) { echo '<p>Nessuna tariffa attiva. <a href="'.esc_url(admin_url('admin.php?page=domilocus-pro-rate-plans')).'">Configura le tariffe</a></p>'; }
        } else {
        foreach (array('rate_name'=>'Nome della tariffa concordata','cancellation'=>'Condizioni di cancellazione (art. 3.1)') as $key=>$label) {
            echo '<label>'.esc_html($label).'<input name="dl_commercial['.esc_attr($key).']" value="'.esc_attr($commercial[$key] ?? '').'"></label>';
        }
        }
        echo '<label>Totale prima dello sconto (EUR)<input type="number" min="0" step="0.01" name="dl_commercial[original_total]" value="'.esc_attr($commercial['original_total'] ?? '').'"><span class="description">Comprende le stesse voci del totale prenotazione. Lo sconto è la differenza rispetto al totale finale già inserito.</span></label></div>';
        if (isset($commercial['discount'])) { echo '<p><strong>Sconto concordato: '.esc_html(number_format((float)$commercial['discount'],2,',','.')).' EUR · Totale finale: '.esc_html(number_format((float)$commercial['final_total'],2,',','.')).' EUR</strong></p>'; }
        echo '</fieldset>';
        echo '<p class="description">Registrazione: verifica i giorni complessivi di locazione tra le stesse parti in ciascun anno solare, anche su più prenotazioni. Oltre 30 giorni complessivi, gestisci la registrazione del contratto.</p>';
        $party = (array)domilocus_get_booking_meta($id, '_domilocus_booking_party', true);
        echo '<div class="dl-ota-card"><h3>Prenotante e ospite firmatario</h3><input type="hidden" name="dl_booking_party_present" value="1"><label><input type="checkbox" name="dl_booking_for_other" value="1" ' . (!empty($party['for_other']) ? 'checked ' : '') . ($signed ? 'disabled' : '') . '> Prenotazione effettuata per un’altra persona</label><p><label>Ruolo del prenotante <select name="dl_booking_contact_role" ' . ($signed ? 'disabled' : '') . '>';
        foreach (array('Datore di lavoro','Manager / assistente','Familiare','Altro referente') as $role) { echo '<option value="'.esc_attr($role).'" '.(($party['role'] ?? '') === $role ? 'selected' : '').'>'.esc_html($role).'</option>'; }
        echo '</select></label></p><p class="description">Il nominativo della prenotazione rimane il contatto. Il contratto usa i dati dell’ospite principale del check-in; per la firma OTP serve l’email personale dell’ospite.</p></div>';
        echo '<div data-dl-only="ota" class="dl-ota-import"><h3>Importa una prenotazione</h3><p class="description">Parti dal PDF del portale oppure incolla il riepilogo. Potrai controllare ogni dato prima di applicarlo.</p><div class="dl-ota-actions"><label>PDF della prenotazione<input type="file" id="dl-import-pdf" accept="application/pdf,.pdf"></label><button type="button" class="button button-primary" id="dl-import-pdf-read">Leggi PDF</button></div><p id="dl-import-pdf-status" role="status"></p><p class="description">Solo PDF con testo selezionabile · Massimo 10 MB e 30 pagine · Lettura nel browser</p><details class="dl-ota-details"><summary>Incolla o controlla il testo del riepilogo</summary><label for="dl-import-text" class="screen-reader-text">Testo della conferma OTA</label><textarea id="dl-import-text" rows="4" maxlength="50000"></textarea><p><button type="button" class="button" id="dl-import-preview">Prepara anteprima</button></p></details><div id="dl-import-result" aria-live="polite"></div></div>';
        echo '<div class="dl-ota-grid"><label>Email personale del firmatario<input type="email" name="dl_personal_email" value="' . esc_attr($email) . '" ' . ($signed ? 'disabled' : '') . '><span class="description">Può inserirla anche l’ospite durante il check-in.</span></label></div>';
        if ($signed) { echo '<p class="dl-ota-note">Contratto firmato: email e condizioni conservate senza modifiche.</p>'; }
        echo '<fieldset data-dl-only="ota" ' . ($signed ? 'disabled' : '') . '><legend class="screen-reader-text">Condizioni del contratto</legend><div class="dl-ota-actions"><button type="button" class="button" id="dl-use-channel">Applica condizioni comuni</button><label>Piano dell’immobile<select id="dl-plan-select"><option value="">Seleziona per precompilare…</option></select></label><button type="button" class="button" id="dl-use-plan">Applica piano</button> <a id="dl-ota-settings" href="' . esc_url(self::settings_url(0)) . '">Impostazioni OTA</a></div><div class="dl-ota-grid">';
        foreach (array('portal'=>'Portale', 'rate_name'=>'Nome tariffa') as $key=>$label) {
            echo '<label>' . esc_html($label) . '<input type="text" id="dl_ota_' . esc_attr($key) . '" name="dl_ota[' . esc_attr($key) . ']" value="' . esc_attr($snap[$key] ?? '') . '"></label>';
        }
        echo '</div><h3>Condizioni della prenotazione</h3><p class="description">Riporta le condizioni effettivamente accettate sul portale.</p><div class="dl-ota-grid">';
        foreach (array('cancellation'=>'Cancellazione e penali', 'rules'=>'Regole della casa', 'payment'=>'Pagamento: modalità e stato', 'deposit'=>'Cauzione e spese ulteriori') as $key=>$label) {
            echo '<label>' . esc_html($label) . '<textarea rows="3" id="dl_ota_' . esc_attr($key) . '" name="dl_ota[' . esc_attr($key) . ']">' . esc_textarea($snap[$key] ?? '') . '</textarea></label>';
        }
        echo '</div><p class="description">Totale soggiorno: usa l’importo della locazione, prima delle commissioni del portale.</p><label>Riferimento della conferma<input type="text" id="dl_ota_evidence" name="dl_ota[evidence]" value="' . esc_attr($snap['evidence'] ?? '') . '" placeholder="Numero, data o breve nota"></label><p class="dl-ota-note" id="dl-ota-payout" hidden></p><label class="dl-ota-check"><input type="checkbox" name="dl_ota[accepted]" value="1" ' . checked(!empty($snap['accepted']), true, false) . '> Ho confrontato questi testi con le condizioni della prenotazione e verificato importo e pagamento.</label></fieldset></div></div>';
        $catalog = array();
        $channels = array();
        foreach (get_posts(array('post_type'=>'domilocus_apartment','posts_per_page'=>-1,'post_status'=>array('publish','private','draft','pending','future'))) as $apartment) {
            $plans = get_post_meta($apartment->ID, '_domilocus_ota_plans', true);
            $plans = is_array($plans) ? $plans : array();
            $defaults = (array)get_post_meta($apartment->ID, '_domilocus_ota_channel_defaults', true);
            foreach ($plans as &$plan) {
                $channel = strtolower(trim($plan['portal'] ?? ''));
                if (($plan['rules_mode'] ?? '') === 'common') { $plan['rules'] = (string) get_post_meta($apartment->ID, '_domilocus_house_rules', true); }
                elseif (empty($plan['rules'])) { $plan['rules'] = $defaults[$channel]['rules'] ?? ''; }
                if (empty($plan['deposit'])) { $plan['deposit'] = $defaults[$channel]['deposit'] ?? ''; }
            }
            unset($plan);
            $channels[$apartment->ID] = $defaults;
            $catalog[$apartment->ID] = $plans;
        }
        wp_enqueue_script('domilocus-ota-admin', DOMILOCUS_PLUGIN_URL . 'assets/js/ota-admin.js', array('domilocus-ota-policies'), filemtime(__DIR__ . '/../assets/js/ota-admin.js'), true);
        wp_localize_script('domilocus-ota-admin', 'domilocusOtaCatalog', $catalog);
        wp_localize_script('domilocus-ota-admin', 'domilocusOtaChannels', $channels);
        wp_localize_script('domilocus-ota-admin', 'domilocusOtaPdf', array('moduleUrl'=>DOMILOCUS_PLUGIN_URL . 'assets/js/ota-pdf.js?ver=' . DOMILOCUS_VERSION));
    }

    public static function validate_booking_input($id) {
        if (!current_user_can('manage_options') || !isset($_POST['domilocus_booking_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['domilocus_booking_nonce'])), 'domilocus_save_booking')) { wp_die('Accesso non valido.'); }
        if (empty($_POST['dl_ota_present'])) { return; }
        if (!empty($_POST['dl_commercial_present'])) {
            $commercial = self::commercial_input($id);
            if (is_wp_error($commercial)) { wp_die(esc_html($commercial->get_error_message())); }
        }
        $raw = trim((string) wp_unslash($_POST['dl_personal_email'] ?? '')); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate the original email with is_email below before any persistence.
        if ($raw !== '' && !is_email($raw)) { wp_die('Email personale non valida. Torna alla prenotazione e correggila.'); }
        global $wpdb;
        $code = sanitize_text_field(wp_unslash($_POST['platform_booking_code'] ?? ''));
        $platform = sanitize_text_field(wp_unslash($_POST['booking_external_platform'] ?? ''));
        $property = absint($_POST['apartment_id'] ?? 0);
        if ($code && $platform && $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}domilocus_bookings WHERE platform_booking_code = %s AND external_platform = %s AND apartment_id = %d AND id <> %d LIMIT 1", $code, $platform, $property, $id))) {
            wp_die('Esiste già una prenotazione con questo codice OTA per lo stesso immobile. Apri quella esistente.');
        }
    }

    public static function save_booking($id) {
        if (!current_user_can('manage_options') || empty($_POST['dl_ota_present']) || !isset($_POST['domilocus_booking_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['domilocus_booking_nonce'])), 'domilocus_save_booking')) { return; }
        if (class_exists('Domilocus_Contract') && Domilocus_Contract::is_signed($id)) { return; }
        if (!empty($_POST['dl_commercial_present'])) {
            $commercial = self::commercial_input($id);
            if (is_wp_error($commercial)) { return; }
            domilocus_update_booking_meta($id, '_domilocus_direct_commercial', $commercial);
        }
        if (isset($_POST['dl_booking_party_present'])) {
            $role = sanitize_text_field(wp_unslash($_POST['dl_booking_contact_role'] ?? ''));
            if (!in_array($role,array('Datore di lavoro','Manager / assistente','Familiare','Altro referente'),true)) { $role='Altro referente'; }
            domilocus_update_booking_meta($id, '_domilocus_booking_party', array('for_other'=>!empty($_POST['dl_booking_for_other']),'role'=>$role));
        }
        $input = isset($_POST['dl_ota']) && is_array($_POST['dl_ota']) ? map_deep(wp_unslash($_POST['dl_ota']), 'sanitize_textarea_field') : array();
        $data = array();
        foreach (array('portal','rate_name','cancellation','rules','payment','deposit','evidence') as $key) { $data[$key] = sanitize_textarea_field($input[$key] ?? ''); }
        $data['payout_rule'] = ($input['payout_rule'] ?? '') === 'next_thursday' ? 'next_thursday' : '';
        $data['accepted'] = !empty($input['accepted']);
        $data['recorded_by'] = get_current_user_id();
        $data['recorded_at'] = current_time('mysql', true);
        $email = sanitize_email(wp_unslash($_POST['dl_personal_email'] ?? ''));
        if ($email !== domilocus_get_booking_meta($id, '_domilocus_personal_email', true)) {
            domilocus_delete_booking_meta($id, '_domilocus_signer_details');
        }
        domilocus_update_booking_meta($id, '_domilocus_personal_email', $email);
        domilocus_update_booking_meta($id, self::META, $data);
        self::invalidate_pending($id);
    }

    private static function commercial_input($id = 0) {
        $input = isset($_POST['dl_commercial']) && is_array($_POST['dl_commercial']) ? wp_unslash($_POST['dl_commercial']) : array();
        $data = array('rate_name'=>sanitize_text_field($input['rate_name'] ?? ''), 'cancellation'=>sanitize_textarea_field($input['cancellation'] ?? ''));
        if (class_exists('Domilocus_Pro_Rate_Plans')) {
            $slug = sanitize_text_field($input['plan'] ?? '');
            $saved = (array)domilocus_get_booking_meta($id, '_domilocus_direct_commercial', true);
            $data = array_intersect_key($saved, array_flip(array('rate_name','cancellation','plan_slug')));
            $data += array('rate_name'=>'','cancellation'=>'');
            if ($slug !== '') {
                $plans = array_column(Domilocus_Pro_Rate_Plans::get_active_plans(), null, 'slug');
                if (!isset($plans[$slug])) { return new WP_Error('commercial','La tariffa scelta non è più attiva. Riapri la prenotazione.'); }
                $plan = $plans[$slug];
                $data['plan_slug'] = $slug;
                $data['rate_name'] = $plan['name'];
                $data['cancellation'] = ($plan['refundable'] ?? 'no') === 'yes'
                    ? sprintf('Rimborso del %d%% per cancellazioni entro %d giorni prima del check-in (ore 23:59). Oltre il termine nessun rimborso.', $plan['refund_percent'] ?? 100, $plan['cancel_days'] ?? 0)
                    : 'Tariffa non rimborsabile. In caso di cancellazione resta dovuto il 100% del totale concordato, già al netto degli eventuali sconti.';
            }
        }
        if (($data['rate_name'] === '') !== ($data['cancellation'] === '')) { return new WP_Error('commercial', 'Inserisci sia il nome tariffa sia le condizioni di cancellazione concordate.'); }
        $original = trim((string)($input['original_total'] ?? ''));
        if ($original !== '') {
            if (!preg_match('/^\d+(?:[.,]\d{1,2})?$/D', $original)) { return new WP_Error('commercial','Importo prima dello sconto non valido.'); }
            $data['original_total'] = round((float)str_replace(',', '.', $original),2);
            $data['final_total'] = round((float)($_POST['total_amount'] ?? 0),2);
            $data['discount'] = round($data['original_total'] - $data['final_total'],2);
            if ($data['discount'] < 0 || $data['final_total'] < 0 || !$data['rate_name']) { return new WP_Error('commercial','Verifica tariffa e importi: il totale prima dello sconto non può essere inferiore al totale finale.'); }
        }
        return $data;
    }

    public static function invalidate_pending($id) {
        if (!class_exists('Simple_Esign_Document')) { return; }
        global $wpdb;
        $uuids = $wpdb->get_col($wpdb->prepare("SELECT uuid FROM {$wpdb->prefix}esign_documents WHERE caller_slug = %s AND external_ref_id = %s AND doc_type = %s AND status IN ('pending', 'viewed')", 'domilocus-starter', (string) $id, 'rental_contract'));
        foreach ($uuids as $uuid) { Simple_Esign_Document::void($uuid, 'Dati della prenotazione o del firmatario aggiornati: nuova approvazione richiesta.'); }
    }
}
Domilocus_OTA_Contract::init();
