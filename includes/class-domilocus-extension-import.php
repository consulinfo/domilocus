<?php
/** Authenticated Booking extension import and enrichment of identified iCal stays. */
if (!defined('ABSPATH')) { exit; }

class Domilocus_Extension_Import {
    public static function init() {
        add_action('wp_ajax_domilocus_extension_bootstrap', array(__CLASS__, 'bootstrap'));
        add_action('wp_ajax_domilocus_extension_import', array(__CLASS__, 'handle'));
    }

    public static function bootstrap() {
        if (!current_user_can('manage_options')) { wp_send_json_error(array('message'=>'Accedi a Domilocus come amministratore.'), 403); }
        $properties = array();
        foreach (get_posts(array('post_type'=>'domilocus_apartment', 'post_status'=>'publish', 'posts_per_page'=>-1, 'orderby'=>'title', 'order'=>'ASC')) as $post) {
            $properties[] = array('id'=>$post->ID, 'name'=>$post->post_title);
        }
        nocache_headers();
        wp_send_json_success(array('protocol'=>1, 'nonce'=>wp_create_nonce('domilocus_extension_import'), 'properties'=>$properties));
    }

    public static function handle() {
        if (!current_user_can('manage_options') || !check_ajax_referer('domilocus_extension_import', 'nonce', false)) {
            wp_send_json_error(array('message'=>'Sessione scaduta o accesso non consentito. Accedi nuovamente al sito.'), 403);
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Decode JSON first; validate() sanitizes and validates every allowed field before persistence.
        $raw = isset($_POST['payload']) && is_string($_POST['payload']) ? wp_unslash($_POST['payload']) : '';
        if (strlen($raw) > 40000) { wp_send_json_error(array('message'=>'Riepilogo troppo lungo.'), 400); }
        $result = self::create(json_decode($raw, true));
        if (is_wp_error($result)) { wp_send_json_error(array('message'=>$result->get_error_message()), 400); }
        wp_send_json_success($result);
    }

    public static function validate($input) {
        if (!is_array($input)) { return new WP_Error('data', 'Dati della prenotazione non validi.'); }
        $data = array();
        foreach (array('platform_booking_code','customer_name','check_in','check_out','guests','total_amount','apartment_id','status','rate','cancellation','damage','payment','rules','notes') as $key) {
            if (isset($input[$key]) && !is_scalar($input[$key])) { return new WP_Error('data', 'Formato campo non valido.'); }
            $data[$key] = sanitize_textarea_field((string) ($input[$key] ?? ''));
            if (strlen($data[$key]) > 6000) { return new WP_Error('data', 'Un campo supera la lunghezza consentita.'); }
        }
        if (!preg_match('/^\d{6,12}$/D', $data['platform_booking_code']) || strlen($data['customer_name']) > 255) {
            return new WP_Error('required', 'Verifica il numero OTA e la lunghezza del nome ospite.');
        }
        foreach (array('check_in','check_out') as $key) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $data[$key])) { return new WP_Error('date', 'Usa date complete nel formato AAAA-MM-GG.'); }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $data[$key]);
            if (!$date || $date->format('Y-m-d') !== $data[$key]) { return new WP_Error('date', 'Completa le date con giorno, mese e anno validi.'); }
        }
        $nights = (new DateTimeImmutable($data['check_in']))->diff(new DateTimeImmutable($data['check_out']))->days;
        if ($data['check_out'] <= $data['check_in'] || $nights > 730) { return new WP_Error('date', 'Intervallo di soggiorno non valido (massimo 730 notti).'); }
        if (($data['guests'] !== '' && !preg_match('/^[1-9]\d{0,2}$/D', $data['guests'])) ||
            ($data['total_amount'] !== '' && !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $data['total_amount']))) {
            return new WP_Error('required', 'Completa il numero ospiti e il prezzo totale in EUR.');
        }
        if (!preg_match('/^[1-9]\d*$/D', $data['apartment_id']) || get_post_type((int) $data['apartment_id']) !== 'domilocus_apartment' || get_post_status((int) $data['apartment_id']) !== 'publish') {
            return new WP_Error('property', 'Seleziona un appartamento pubblicato in Domilocus.');
        }
        if ($data['status'] !== '' && !in_array($data['status'], array('confirmed','pending','cancelled'), true)) { return new WP_Error('status', 'Verifica lo stato della prenotazione.'); }
        $confirmation = $input['confirm_booking_id'] ?? '';
        if (!is_scalar($confirmation) || ((string) $confirmation !== '' && !preg_match('/^[1-9]\d{0,17}$/D', (string) $confirmation))) {
            return new WP_Error('confirmation', 'Rileggi il soggiorno iCal da collegare.');
        }
        $data['confirm_booking_id'] = (int) $confirmation;
        return $data;
    }

    public static function create($input) {
        if (!current_user_can('manage_options')) { return new WP_Error('access', 'Accesso non consentito.'); }
        $data = self::validate($input);
        if (is_wp_error($data)) { return $data; }
        global $wpdb;
        $table = $wpdb->prefix . 'domilocus_bookings';
        $calendar = $wpdb->prefix . 'domilocus_availability';
        // Fail closed on engines that cannot roll back a partial booking/calendar write.
        foreach (array($table, $calendar, $wpdb->options) as $name) {
            $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $name));
            if (strtoupper((string) $engine) !== 'INNODB') { return new WP_Error('engine', 'Il database non consente un salvataggio atomico. Importa dal pannello e verifica la configurazione.'); }
        }
        $lock = 'dl_ext_' . md5($wpdb->prefix);
        if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $lock)) !== '1') { return new WP_Error('busy', 'Un altro invio è in corso. Riprova tra pochi secondi.'); }
        $committed = false;
        $id = 0;
        try {
            if ($wpdb->query('START TRANSACTION') === false) { throw new RuntimeException('transaction'); }
            // Booking codes are unique across properties: never duplicate or overwrite a signed/existing record.
            $matches = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}domilocus_bookings WHERE platform_booking_code = %s AND (external_platform IN ('booking.com','booking') OR source = 'booking') LIMIT 2 FOR UPDATE", $data['platform_booking_code']));
            if ($wpdb->last_error) { throw new RuntimeException('read'); }
            if (count($matches) > 1) { return new WP_Error('ambiguous', 'Più prenotazioni hanno lo stesso numero OTA. Verifica le schede nel gestionale.'); }
            $link_candidate = false;
            $confirmation = $data['confirm_booking_id'];
            if (!$matches && $data['status'] !== 'cancelled') {
                // Include every active overlap, including other channels, when checking uniqueness.
                $overlaps = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE apartment_id = %d AND status NOT IN ('cancelled','no_show') AND check_in < %s AND check_out > %s ORDER BY id LIMIT 2 FOR UPDATE", $data['apartment_id'], $data['check_out'], $data['check_in']));
                if ($wpdb->last_error) { throw new RuntimeException('read'); }
                if (count($overlaps) === 1) {
                    $candidate = $overlaps[0];
                    $link_candidate = $candidate->source === 'ical_import' &&
                        in_array(strtolower(trim((string) $candidate->external_platform)), array('booking','booking.com'), true) &&
                        trim((string) $candidate->platform_booking_code) === '' &&
                        $candidate->check_in === $data['check_in'] && $candidate->check_out === $data['check_out'] &&
                        in_array($candidate->status, array('confirmed','pending'), true) &&
                        ($data['status'] === '' || $data['status'] === $candidate->status) &&
                        !domilocus_get_booking_meta($candidate->id, '_domilocus_contract_signed', true);
                    if ($link_candidate) {
                        if (!$confirmation) {
                            return array('needs_confirmation'=>true, 'candidate_id'=>(int) $candidate->id,
                                'message'=>sprintf('Collegare il numero OTA %s alla prenotazione iCal #%d dello stesso appartamento, dal %s al %s?', $data['platform_booking_code'], $candidate->id, $data['check_in'], $data['check_out']));
                        }
                        $matches = array($candidate);
                    }
                }
            }
            if ($confirmation && (!$matches || (int) $matches[0]->id !== $confirmation)) {
                return new WP_Error('stale_candidate', 'Il soggiorno da collegare è cambiato. Rileggi la prenotazione e verifica il calendario.');
            }
            if ($matches) {
                $existing = $matches[0];
                if ((int) $existing->apartment_id !== (int) $data['apartment_id']) { return new WP_Error('property_conflict', 'Questo codice Booking esiste già su un altro appartamento. Verifica la prenotazione nel pannello.'); }
                if ($existing->check_in !== $data['check_in'] || $existing->check_out !== $data['check_out']) {
                    return new WP_Error('dates_conflict', 'Numero OTA già presente con date diverse. Verifica la prenotazione nel gestionale.');
                }
                $result = self::result($existing->id, true);
                if (!in_array($existing->status, array('confirmed','pending'), true) || domilocus_get_booking_meta($existing->id, '_domilocus_contract_signed', true)) {
                    return $result;
                }
                if ($data['status'] !== '' && $existing->status !== $data['status']) {
                    return new WP_Error('status_conflict', 'Lo stato Booking differisce dallo stato registrato. Verifica la prenotazione nel gestionale.');
                }
                $id = (int) $existing->id;
                $changes = $link_candidate ? array('platform_booking_code'=>$data['platform_booking_code']) : array();
                $placeholder = in_array(strtolower(trim((string) $existing->customer_name)), array('', 'booking', 'booking.com', 'booking.com (not available)', 'closed - not available', 'closed', 'blocked', 'not available', 'external booking', 'prenotazione esterna', 'reserved'), true);
                if ($placeholder && $data['customer_name'] !== '') { $changes['customer_name'] = $data['customer_name']; }
                if ((float) $existing->total_amount === 0.0 && (float) $data['total_amount'] > 0) { $changes['total_amount'] = $data['total_amount']; }
                $default_guests = $existing->source === 'ical_import' && $placeholder && (int) $existing->guests === 1;
                if (((int) $existing->guests === 0 || $default_guests) && (int) $data['guests'] > (int) $existing->guests) { $changes['guests'] = $data['guests']; }
                if (trim((string) ($existing->notes ?? '')) === '' && $data['notes'] !== '') { $changes['notes'] = $data['notes']; }
                if ($changes && $wpdb->update($table, $changes + array('updated_at'=>current_time('mysql')), array('id'=>$id)) === false) { throw new RuntimeException('update'); }
                $previous = domilocus_get_booking_meta($id, Domilocus_OTA_Contract::META, true);
                $previous = is_array($previous) ? $previous : array();
                $snapshot = $previous;
                if (empty($previous['accepted'])) {
                    foreach (self::snapshot($data) as $key => $value) {
                        if ((!isset($previous[$key]) || $previous[$key] === '') && $value !== '') { $snapshot[$key] = $value; }
                    }
                }
                $snapshot = Domilocus_OTA_Contract::complete_imported_plan($data['apartment_id'], $snapshot);
                if ($snapshot !== $previous && !domilocus_update_booking_meta($id, Domilocus_OTA_Contract::META, $snapshot)) { throw new RuntimeException('snapshot'); }
                if ($wpdb->query('COMMIT') === false) { throw new RuntimeException('commit'); }
                $committed = true;
                if ($changes || $snapshot !== $previous) { $result['message'] = 'Dati Booking aggiunti alla prenotazione esistente.'; }
                return $result;
            }
            $required = array('customer_name'=>'nome ospite', 'guests'=>'numero ospiti', 'total_amount'=>'prezzo totale', 'status'=>'stato della prenotazione');
            $missing = array();
            foreach ($required as $key => $label) {
                if ($data[$key] === '') { $missing[] = $label; }
            }
            if ($missing) { return new WP_Error('create_fields', 'Per creare una nuova prenotazione completa: ' . implode(', ', $missing) . '.'); }
            $active = $data['status'] !== 'cancelled';
            if ($active) {
                $overlap = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}domilocus_bookings WHERE apartment_id = %d AND status NOT IN ('cancelled','no_show') AND check_in < %s AND check_out > %s LIMIT 1 FOR UPDATE", $data['apartment_id'], $data['check_out'], $data['check_in']));
                if ($wpdb->last_error) { throw new RuntimeException('read'); }
                $blocked = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}domilocus_availability WHERE apartment_id = %d AND date >= %s AND date < %s AND status <> 'available' LIMIT 1 FOR UPDATE", $data['apartment_id'], $data['check_in'], $data['check_out']));
                if ($wpdb->last_error) { throw new RuntimeException('read'); }
                if ($overlap) { return new WP_Error('overlap', sprintf('Date occupate dalla prenotazione #%d. Se corrisponde al soggiorno Booking, verifica immobile e date, inserisci il numero OTA nella sua scheda e ripeti l’invio.', $overlap)); }
                if ($blocked) { return new WP_Error('blocked', 'Il calendario segnala un blocco nelle date richieste. Verifica la disponibilità nel gestionale.'); }
            }
            $row = array_intersect_key($data, array_flip(array('platform_booking_code','customer_name','check_in','check_out','guests','total_amount','apartment_id','status','notes')));
            $row += array('customer_email'=>'', 'source'=>'booking', 'external_platform'=>'booking.com', 'payment_status'=>'unpaid', 'created_at'=>current_time('mysql'), 'updated_at'=>current_time('mysql'));
            if (!$wpdb->insert($table, $row)) { throw new RuntimeException('insert'); }
            $id = (int) $wpdb->insert_id;
            if ($active) {
                $date = new DateTimeImmutable($data['check_in']);
                while ($date->format('Y-m-d') < $data['check_out']) {
                    $day = $date->format('Y-m-d');
                    // Preserve existing prices and check-in restrictions on available calendar rows.
                    $slot = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}domilocus_availability WHERE apartment_id = %d AND date = %s FOR UPDATE", $data['apartment_id'], $day));
                    if ($wpdb->last_error) { throw new RuntimeException('calendar'); }
                    $values = array('status'=>$data['status'] === 'pending' ? 'pending' : 'booked', 'booking_id'=>$id, 'source'=>'booking');
                    $ok = $slot ? $wpdb->update($calendar, $values, array('id'=>$slot)) : $wpdb->insert($calendar, $values + array('apartment_id'=>$data['apartment_id'], 'date'=>$day, 'created_at'=>current_time('mysql')));
                    if ($ok === false) { throw new RuntimeException('calendar'); }
                    $date = $date->modify('+1 day');
                }
            }
            $snapshot = Domilocus_OTA_Contract::complete_imported_plan($data['apartment_id'], self::snapshot($data));
            if (!domilocus_update_booking_meta($id, Domilocus_OTA_Contract::META, $snapshot)) { throw new RuntimeException('snapshot'); }
            if ($wpdb->query('COMMIT') === false) { throw new RuntimeException('commit'); }
            $committed = true;
            return self::result($id, false);
        } catch (Throwable $error) {
            return new WP_Error('save', 'Salvataggio non completato. Riprova: il codice Booking impedisce una seconda importazione.');
        } finally {
            if (!$committed) {
                $wpdb->query('ROLLBACK');
                if ($id) { wp_cache_delete('domilocus_bmeta_' . $id . '_' . Domilocus_OTA_Contract::META, 'options'); }
            }
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
        }
    }

    private static function snapshot($data) {
        return array('portal'=>'booking.com', 'rate_name'=>$data['rate'], 'cancellation'=>$data['cancellation'], 'rules'=>$data['rules'], 'deposit'=>$data['damage'], 'payment'=>$data['payment'], 'evidence'=>'Booking ' . $data['platform_booking_code'] . ' — estensione browser', 'payout_rule'=>'next_thursday', 'accepted'=>false, 'recorded_by'=>get_current_user_id(), 'recorded_at'=>current_time('mysql', true));
    }

    private static function result($id, $existing) {
        return array('id'=>(int) $id, 'existing'=>$existing, 'url'=>admin_url('admin.php?page=domilocus-bookings&action=edit&booking_id=' . (int) $id), 'message'=>$existing ? 'Prenotazione già presente: nessuna modifica e nessun duplicato.' : 'Prenotazione salvata in Domilocus. Condizioni contrattuali e pagamento restano da verificare.');
    }
}
Domilocus_Extension_Import::init();
