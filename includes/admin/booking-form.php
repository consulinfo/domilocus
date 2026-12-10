<?php
/**
 * Booking Add/Edit Form
 * Gestisce l'aggiunta e modifica di prenotazioni direttamente nella tabella wp_domilocus_bookings
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Domilocus_Booking_Form {
    
    /**
     * Initialize
     */
    public static function init() {
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_action('admin_post_domilocus_save_booking', array(__CLASS__, 'save_booking'));
    }
    
    public static function enqueue_assets() {
        // These read-only route parameters only select the editor assets.
        $page = sanitize_key(wp_unslash($_GET['page'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action = sanitize_key(wp_unslash($_GET['action'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($page !== 'domilocus-bookings' || !in_array($action, array('add', 'edit'), true)) {
            return;
        }
        wp_enqueue_style(
            'domilocus-admin-booking-form',
            DOMILOCUS_PLUGIN_URL . 'assets/css/admin-booking-form.css',
            array(),
            DOMILOCUS_VERSION
        );
        wp_enqueue_style('domilocus-booking-workspace', DOMILOCUS_PLUGIN_URL . 'assets/css/booking-workspace.css', array('domilocus-admin-booking-form'), DOMILOCUS_VERSION);
        wp_enqueue_script('domilocus-booking-workspace', DOMILOCUS_PLUGIN_URL . 'assets/js/booking-workspace.js', array(), DOMILOCUS_VERSION, true);
    }

    /**
     * Render add/edit booking page
     */
    public static function render_page() {
        global $wpdb;
        
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
        $is_edit = $booking_id > 0;
        
        // Get booking data if editing
        $booking = null;
        if ($is_edit) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $booking = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}domilocus_bookings WHERE id = %d",
                $booking_id
            ));
            
            if (!$booking) {
                wp_die(esc_html__('Booking not found.', 'domilocus'));
            }
        }
        
        // Get all apartments
        $apartments = get_posts(array(
            'post_type' => 'domilocus_apartment',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        // Default values
        $defaults = array(
            'apartment_id' => '',
            'customer_name' => '',
            'customer_email' => '',
            'customer_phone' => '',
            'customer_fiscal_code' => '',
            'customer_residence_address' => '',
            'customer_country' => '',
            'check_in' => '',
            'check_out' => '',
            'guests' => 1,
            'total_amount' => 0,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => '',
            'payment_id' => '',
            'booking_notes' => '',
            'source' => 'admin',
            'external_platform' => '',
            'notes' => ''
        );
        
        // Merge with existing data if editing
        if ($booking) {
            foreach ($defaults as $key => $value) {
                $defaults[$key] = $booking->$key ?? $value;
            }
        }

        // Orario speciale di check-in/check-out per questa singola
        // prenotazione (richieste particolari) — vive in booking meta, non
        // tra le colonne di wp_domilocus_bookings, quindi va letto a parte.
        $special_checkin_time = '';
        $special_checkout_time = '';
        if ($is_edit && function_exists('domilocus_get_booking_meta')) {
            $special_checkin_time  = (string) domilocus_get_booking_meta($booking_id, '_domilocus_special_checkin_time', true);
            $special_checkout_time = (string) domilocus_get_booking_meta($booking_id, '_domilocus_special_checkout_time', true);
        }
        
        ?>
        <div class="wrap dl-booking-editor">
            <h1>
                <?php echo $is_edit 
                    ? sprintf(
                        /* translators: %d: internal booking number. */
                        esc_html__('Prenotazione #%d', 'domilocus'), absint($booking_id))
                    : esc_html__('Nuova prenotazione', 'domilocus'); ?>
            </h1>
            
            <?php 
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (isset($_GET['message'])): ?>
                <div class="notice notice-success is-dismissible">
                    <p>
                        <?php 
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        $message = sanitize_text_field(wp_unslash($_GET['message']));
                        if ($message === 'saved') {
                            esc_html_e('Booking saved successfully.', 'domilocus');
                        } elseif ($message === 'updated') {
                            esc_html_e('Booking updated successfully.', 'domilocus');
                        }
                        ?>
                    </p>
                </div>
            <?php endif; ?>
            
            <?php 
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (isset($_GET['error'])): ?>
                <div class="notice notice-error is-dismissible">
                    <p>
                        <?php 
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        $error = sanitize_text_field(wp_unslash($_GET['error']));
                        if ($error === 'apartment_required') {
                            esc_html_e('Please select an apartment.', 'domilocus');
                        } elseif ($error === 'customer_required') {
                            esc_html_e('Customer name is required.', 'domilocus');
                        } elseif ($error === 'email_required') {
                            esc_html_e('Customer email is required.', 'domilocus');
                        } elseif ($error === 'dates_required') {
                            esc_html_e('Check-in and check-out dates are required.', 'domilocus');
                        } elseif ($error === 'invalid_dates') {
                            esc_html_e('Check-out date must be after check-in date.', 'domilocus');
                        } else {
                            esc_html_e('Error saving booking.', 'domilocus');
                        }
                        ?>
                    </p>
                    <?php
                    // Motivo tecnico del fallimento, quando disponibile: senza
                    // di esso l'host vede solo un messaggio generico e non ha
                    // modo di capire cosa correggere.
                    $db_error_key = 'domilocus_booking_save_error_' . get_current_user_id();
                    $db_error     = get_transient($db_error_key);
                    if ($db_error) {
                        delete_transient($db_error_key);
                        ?>
                        <p style="margin-top:4px;">
                            <strong><?php esc_html_e('Dettaglio tecnico:', 'domilocus'); ?></strong>
                            <code><?php echo esc_html($db_error); ?></code>
                        </p>
                        <?php
                    }
                    ?>
                </div>
            <?php endif; ?>
            
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="domilocus-booking-form">
                <?php wp_nonce_field('domilocus_save_booking', 'domilocus_booking_nonce'); ?>
                <input type="hidden" name="action" value="domilocus_save_booking">
                <?php if ($is_edit): ?>
                    <input type="hidden" name="booking_id" value="<?php echo absint($booking_id); ?>">
                <?php endif; ?>
                
                <div class="dl-booking-bar" hidden>
                    <dl><?php foreach (array('booking_source' => 'Provenienza', 'platform_booking_code' => 'Numero prenotazione OTA', 'status' => 'Prenotazione', 'payment_status' => 'Pagamento') as $field => $label) : ?>
                        <div><dt><?php echo esc_html($label); ?></dt><dd data-dl-read="<?php echo esc_attr($field); ?>"></dd></div>
                    <?php endforeach; ?></dl>
                </div>
                <nav aria-label="Sezioni della prenotazione" class="dl-booking-nav" hidden>
                    <?php foreach (array('stay' => 'Soggiorno e ospiti', 'contract' => 'Tariffa e contratto', 'payment' => 'Pagamenti', 'arrival' => 'Accoglienza e note') as $key => $title) : ?>
                        <button type="button" data-dl-open="<?php echo esc_attr($key); ?>"><?php echo esc_html($title); ?></button>
                    <?php endforeach; ?>
                </nav>
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder columns-2">
                        
                        <!-- Main Column -->
                        <div id="post-body-content">
                            
                            <!-- Customer Information -->
                            <div class="postbox" data-dl-panel="stay">
                                <div class="postbox-header">
                                    <h2><?php esc_html_e('Chi ha prenotato', 'domilocus'); ?></h2>
                                </div>
                                <div class="inside">
                                    <table class="form-table">
                                        <tr>
                                            <th scope="row">
                                                <label for="customer_name"><?php esc_html_e('Nome del prenotante / referente', 'domilocus'); ?> <span class="required">*</span></label>
                                            </th>
                                            <td>
                                                <input type="text" id="customer_name" name="customer_name" 
                                                       value="<?php echo esc_attr($defaults['customer_name']); ?>" 
                                                       class="regular-text" required>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="customer_email"><?php esc_html_e('Email prenotazione / portale', 'domilocus'); ?></label>
                                            </th>
                                            <td>
                                                <input type="email" id="customer_email" name="customer_email" 
                                                       value="<?php echo esc_attr($defaults['customer_email']); ?>" 
                                                       class="regular-text"><p class="description">Facoltativa per OTA; l’email personale si raccoglie separatamente.</p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="customer_phone"><?php esc_html_e('Phone', 'domilocus'); ?></label>
                                            </th>
                                            <td>
                                                <input type="tel" id="customer_phone" name="customer_phone" 
                                                       value="<?php echo esc_attr($defaults['customer_phone']); ?>" 
                                                       class="regular-text">
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="customer_fiscal_code">Codice Fiscale / P.IVA</label>
                                            </th>
                                            <td>
                                                <input type="text" id="customer_fiscal_code" name="customer_fiscal_code"
                                                       value="<?php echo esc_attr($defaults['customer_fiscal_code']); ?>"
                                                       class="regular-text" maxlength="20">
                                                <p class="description">Codice fiscale o partita IVA dell&rsquo;ospite / intestatario ricevuta.</p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="customer_residence_address">Indirizzo di residenza</label>
                                            </th>
                                            <td>
                                                <input type="text" id="customer_residence_address" name="customer_residence_address"
                                                       value="<?php echo esc_attr($defaults['customer_residence_address']); ?>"
                                                       class="regular-text" style="width:100%;max-width:520px;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="customer_country">Nazione</label>
                                            </th>
                                            <td>
                                                <input type="text" id="customer_country" name="customer_country"
                                                       value="<?php echo esc_attr($defaults['customer_country']); ?>"
                                                       class="regular-text">
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- Booking Details -->
                            <div class="postbox" data-dl-panel="stay">
                                <div class="postbox-header">
                                    <h2><?php esc_html_e('Dati del soggiorno', 'domilocus'); ?></h2>
                                </div>
                                <div class="inside">
                                    <table class="form-table">
                                        <tr data-dl-only="ota">
                                            <th scope="row"><label for="platform_booking_code">Numero prenotazione OTA</label></th>
                                            <td><input type="text" class="regular-text" name="platform_booking_code" id="platform_booking_code" value="<?php echo esc_attr($booking->platform_booking_code ?? ''); ?>">
                                                <p class="description">Numero della conferma, compilato quando il portale lo comunica.</p></td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="apartment_id"><?php esc_html_e('Apartment', 'domilocus'); ?> <span class="required">*</span></label>
                                            </th>
                                            <td>
                                                <select id="apartment_id" name="apartment_id" class="regular-text" required>
                                                    <option value=""><?php esc_html_e('-- Select Apartment --', 'domilocus'); ?></option>
                                                    <?php foreach ($apartments as $apartment): ?>
                                                        <option value="<?php echo esc_attr($apartment->ID); ?>" 
                                                                <?php selected($defaults['apartment_id'], $apartment->ID); ?>>
                                                            <?php echo esc_html($apartment->post_title); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="check_in"><?php esc_html_e('Check-in', 'domilocus'); ?> <span class="required">*</span></label>
                                            </th>
                                            <td>
                                                <input type="date" id="check_in" name="check_in" 
                                                       value="<?php echo esc_attr($defaults['check_in']); ?>" 
                                                       class="regular-text" required>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="check_out"><?php esc_html_e('Check-out', 'domilocus'); ?> <span class="required">*</span></label>
                                            </th>
                                            <td>
                                                <input type="date" id="check_out" name="check_out" 
                                                       value="<?php echo esc_attr($defaults['check_out']); ?>" 
                                                       class="regular-text" required>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="guests"><?php esc_html_e('Number of Guests', 'domilocus'); ?></label>
                                            </th>
                                            <td>
                                                <input type="number" id="guests" name="guests" 
                                                       value="<?php echo esc_attr($defaults['guests']); ?>" 
                                                       min="1" class="small-text">
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="total_amount"><?php esc_html_e('Total Amount', 'domilocus'); ?></label>
                                            </th>
                                            <td>
                                                <input type="number" id="total_amount" name="total_amount" 
                                                       value="<?php echo esc_attr($defaults['total_amount']); ?>" 
                                                       step="0.01" min="0" class="regular-text">
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <?php
                            /**
                             * Fires in the main booking form, after the booking details.
                             *
                             * @param int $booking_id Booking ID, or zero for a new booking.
                             */
                            do_action( 'domilocus_booking_main_boxes', $booking_id );
                            ?>

                            <!-- Orari speciali -->
                            <div class="postbox" data-dl-panel="arrival">
                                <div class="postbox-header">
                                    <h2><?php esc_html_e('Orario speciale check-in/check-out', 'domilocus'); ?></h2>
                                </div>
                                <div class="inside">
                                    <table class="form-table">
                                        <tr>
                                            <th scope="row">
                                                <label for="special_checkin_time"><?php esc_html_e('Check-in ore', 'domilocus'); ?></label>
                                            </th>
                                            <td>
                                                <input type="time" id="special_checkin_time" name="special_checkin_time" value="<?php echo esc_attr($special_checkin_time); ?>" />
                                                <p class="description"><?php esc_html_e('Lascia vuoto per usare l\'orario standard (appartamento o generale). Compila solo per richieste particolari su questa prenotazione.', 'domilocus'); ?></p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="special_checkout_time"><?php esc_html_e('Check-out ore', 'domilocus'); ?></label>
                                            </th>
                                            <td>
                                                <input type="time" id="special_checkout_time" name="special_checkout_time" value="<?php echo esc_attr($special_checkout_time); ?>" />
                                                <p class="description"><?php esc_html_e('Lascia vuoto per usare l\'orario standard.', 'domilocus'); ?></p>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div class="postbox" data-dl-panel="arrival">
                                <div class="postbox-header">
                                    <h2><?php esc_html_e('Notes', 'domilocus'); ?></h2>
                                </div>
                                <div class="inside">
                                    <table class="form-table">
                                        <tr>
                                            <th scope="row">
                                                <label for="booking_notes"><?php esc_html_e('Booking Notes', 'domilocus'); ?></label>
                                            </th>
                                            <td>
                                                <textarea id="booking_notes" name="booking_notes" 
                                                          rows="4" class="large-text"><?php echo esc_textarea($defaults['booking_notes']); ?></textarea>
                                                <p class="description"><?php esc_html_e('Notes visible to customer', 'domilocus'); ?></p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="notes"><?php esc_html_e('Internal Notes', 'domilocus'); ?></label>
                                            </th>
                                            <td>
                                                <textarea id="notes" name="notes" 
                                                          rows="4" class="large-text"><?php echo esc_textarea($defaults['notes']); ?></textarea>
                                                <p class="description"><?php esc_html_e('Private notes, not visible to customer', 'domilocus'); ?></p>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                        </div>
                        
                        <!-- Sidebar -->
                        <div id="postbox-container-1" class="postbox-container">
                            <?php
                            $is_ota_booking = $is_edit && (
                                !empty($booking->external_platform)
                                || in_array(($booking->source ?? ''), array('ical_import', 'ical', 'booking', 'booking.com', 'airbnb', 'vrbo', 'expedia', 'ota'), true)
                            );
                            $payment_platform_key = !empty($booking->external_platform)
                                ? Domilocus_Settings::normalize_platform_key($booking->external_platform)
                                : Domilocus_Settings::normalize_platform_key($booking->source ?? '');
                            $payment_rule = Domilocus_Settings::get_platform_payment_rule($payment_platform_key);
                            $payment_rule_summary = Domilocus_Settings::get_platform_payment_rule_summary($payment_platform_key);
                            $payment_rule_next_payout = Domilocus_Settings::get_platform_next_payout_date($payment_platform_key, $booking->check_out ?? '');
                            ?>
                            <!-- Status -->
                            <div class="postbox" data-dl-panel="stay">
                                <div class="postbox-header">
                                    <h2><?php esc_html_e('Provenienza e stato', 'domilocus'); ?></h2>
                                </div>
                                <div class="inside">
                                    <div class="misc-pub-section">
                                        <label for="status"><?php esc_html_e('Booking Status', 'domilocus'); ?></label>
                                        <select id="status" name="status" class="widefat" style="margin-top: 5px;">
                                            <option value="pending" <?php selected($defaults['status'], 'pending'); ?>>
                                                <?php esc_html_e('Pending', 'domilocus'); ?>
                                            </option>
                                            <option value="confirmed" <?php selected($defaults['status'], 'confirmed'); ?>>
                                                <?php esc_html_e('Confirmed', 'domilocus'); ?>
                                            </option>
                                            <option value="cancelled" <?php selected($defaults['status'], 'cancelled'); ?>>
                                                <?php esc_html_e('Cancelled', 'domilocus'); ?>
                                            </option>
                                            <option value="completed" <?php selected($defaults['status'], 'completed'); ?>>
                                                <?php esc_html_e('Completed', 'domilocus'); ?>
                                            </option>
                                            <option value="no_show" <?php selected($defaults['status'], 'no_show'); ?>>
                                                Non presentato (no-show)
                                            </option>
                                        </select>
                                    </div>

                                    <?php
                                    $source_value = strtolower(trim((string) ($defaults['source'] ?? 'admin')));
                                    $platform_value = strtolower(trim((string) ($defaults['external_platform'] ?? '')));
                                    $imported_source = $is_edit && $source_value !== '' && $source_value !== 'admin';
                                    $source_aliases = array('ical' => 'ical_import', 'booking.com' => 'booking', 'direct' => 'website', 'frontend' => 'website', 'manual_admin' => 'admin', 'website_pending' => 'website');
                                    $source_value = $source_aliases[$source_value] ?? $source_value;
                                    if ($platform_value === '' && $source_value === 'booking') {
                                        $platform_value = 'booking.com';
                                    }
                                    $can_override_payment_status = empty($payment_rule['managed_by_platform']) || !empty($payment_rule['admin_override_allowed']);
                                    ?>

                                    <div class="misc-pub-section" style="margin-top: 12px;">
                                        <label for="booking_source"><?php esc_html_e('Sorgente prenotazione', 'domilocus'); ?></label>
                                        <?php if ($imported_source) : ?>
                                            <input type="hidden" name="booking_source" value="<?php echo esc_attr($source_value); ?>">
                                        <?php endif; ?>
                                        <select id="booking_source" name="booking_source" class="widefat" style="margin-top: 5px;" <?php disabled($imported_source); ?>>
                                            <?php if ($imported_source && !in_array($source_value, array('admin','website','booking','airbnb','vrbo','expedia','app_guest','ota','ical_import'), true)) : ?>
                                                <option selected value="<?php echo esc_attr($source_value); ?>"><?php echo esc_html($source_value); ?></option>
                                            <?php endif; ?>
                                            <option value="admin" <?php selected($source_value, 'admin'); ?>><?php esc_html_e('Diretta da operatore', 'domilocus'); ?></option>
                                            <option value="website" <?php selected($source_value, 'website'); ?>><?php esc_html_e('Sito web', 'domilocus'); ?></option>
                                            <option value="booking" <?php selected($source_value, 'booking'); ?>>Booking.com</option>
                                            <option value="airbnb" <?php selected($source_value, 'airbnb'); ?>>Airbnb</option>
                                            <option value="vrbo" <?php selected($source_value, 'vrbo'); ?>>VRBO</option>
                                            <option value="expedia" <?php selected($source_value, 'expedia'); ?>>Expedia</option>
                                            <option value="app_guest" <?php selected($source_value, 'app_guest'); ?>><?php esc_html_e('App Ospite', 'domilocus'); ?></option>
                                            <option value="ota" <?php selected($source_value, 'ota'); ?>><?php esc_html_e('Altra piattaforma', 'domilocus'); ?></option>
                                            <option value="ical_import" <?php selected($source_value, 'ical_import'); ?>><?php esc_html_e('Import iCal', 'domilocus'); ?></option>
                                        </select>
                                    </div>

                                    <div class="misc-pub-section" style="margin-top: 12px;">
                                        <label for="booking_external_platform"><?php esc_html_e('Piattaforma esterna', 'domilocus'); ?></label>
                                        <select id="booking_external_platform" name="booking_external_platform" class="widefat" style="margin-top: 5px;">
                                            <option value="" <?php selected($platform_value, ''); ?>><?php esc_html_e('-- Nessuna --', 'domilocus'); ?></option>
                                            <option value="booking.com" <?php selected($platform_value, 'booking.com'); ?>>Booking.com</option>
                                            <option value="airbnb" <?php selected($platform_value, 'airbnb'); ?>>Airbnb</option>
                                            <option value="vrbo" <?php selected($platform_value, 'vrbo'); ?>>VRBO</option>
                                            <option value="expedia" <?php selected($platform_value, 'expedia'); ?>>Expedia</option>
                                            <option value="other" <?php selected($platform_value, 'other'); ?>><?php esc_html_e('Altro', 'domilocus'); ?></option>
                                        </select>
                                    </div>

                                    <script>
                                    (function(){
                                        var sourceEl = document.getElementById('booking_source');
                                        var platformEl = document.getElementById('booking_external_platform');
                                        if (!sourceEl || !platformEl) {
                                            return;
                                        }

                                        var map = {
                                            booking: 'booking.com',
                                            airbnb: 'airbnb',
                                            vrbo: 'vrbo',
                                            expedia: 'expedia'
                                        };

                                        sourceEl.addEventListener('change', function(){
                                            var value = sourceEl.value || '';
                                            if (map[value]) {
                                                platformEl.value = map[value];
                                            } else if (value === 'admin' || value === 'app_guest' || value === 'website') {
                                                platformEl.value = '';
                                            }
                                        });
                                    })();
                                    </script>
                                    
                                    <?php if ($is_ota_booking): ?>
                                    <div class="misc-pub-section" style="margin-top:15px;padding:8px 10px;background:#fff8e1;border-left:4px solid #f0a500;border-radius:3px;">
                                        <span style="font-size:12px;color:#7a5c00;">
                                            <?php
                                            $ota_label = !empty($booking->external_platform) ? strtoupper((string) $booking->external_platform) : 'Piattaforma esterna';
                                            // translators: %s: platform name (e.g. AIRBNB, BOOKING.COM)
                                            printf(esc_html__('Pagamento gestito da %s.', 'domilocus'), esc_html($ota_label));
                                            ?>
                                            <?php if ($payment_rule_summary) : ?>
                                                <br><small><?php echo esc_html($payment_rule_summary); ?></small>
                                            <?php endif; ?>
                                            <?php if ($payment_rule_next_payout) : ?>
                                                <br><small><?php
                                                // translators: %s is the next payout date.
                                                printf(esc_html__('Next payout date: %s', 'domilocus'), esc_html($payment_rule_next_payout));
                                                ?></small>
                                            <?php endif; ?>
                                        </span>
                                    </div>

                                    <div class="misc-pub-section" style="margin-top: 15px;">
                                        <label for="payment_status"><?php esc_html_e('Payment Status', 'domilocus'); ?></label>
                                        <select id="payment_status" name="payment_status" class="widefat" style="margin-top: 5px;" <?php disabled(!$can_override_payment_status); ?>>
                                            <option value="unpaid" <?php selected($defaults['payment_status'], 'unpaid'); ?>>
                                                <?php esc_html_e('Unpaid', 'domilocus'); ?>
                                            </option>
                                            <option value="paid" <?php selected($defaults['payment_status'], 'paid'); ?>>
                                                <?php esc_html_e('Paid', 'domilocus'); ?>
                                            </option>
                                            <option value="partial" <?php selected($defaults['payment_status'], 'partial'); ?>>
                                                <?php esc_html_e('Partial', 'domilocus'); ?>
                                            </option>
                                            <option value="refunded" <?php selected($defaults['payment_status'], 'refunded'); ?>>
                                                <?php esc_html_e('Refunded', 'domilocus'); ?>
                                            </option>
                                        </select>
                                        <?php if (!$can_override_payment_status) : ?>
                                            <input type="hidden" name="payment_status" value="<?php echo esc_attr($defaults['payment_status']); ?>">
                                            <p class="description"><?php esc_html_e('Stato pagamento bloccato dalla regola della piattaforma.', 'domilocus'); ?></p>
                                        <?php else : ?>
                                            <p class="description"><?php esc_html_e('Puoi aggiornare lo stato pagamento per questa prenotazione.', 'domilocus'); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php else: ?>
                                    <div class="misc-pub-section" style="margin-top: 15px;">
                                        <label for="payment_status"><?php esc_html_e('Payment Status', 'domilocus'); ?></label>
                                        <select id="payment_status" name="payment_status" class="widefat" style="margin-top: 5px;">
                                            <option value="unpaid" <?php selected($defaults['payment_status'], 'unpaid'); ?>>
                                                <?php esc_html_e('Unpaid', 'domilocus'); ?>
                                            </option>
                                            <option value="paid" <?php selected($defaults['payment_status'], 'paid'); ?>>
                                                <?php esc_html_e('Paid', 'domilocus'); ?>
                                            </option>
                                            <option value="partial" <?php selected($defaults['payment_status'], 'partial'); ?> >
                                                <?php esc_html_e('Partial', 'domilocus'); ?>
                                            </option>
                                            <option value="refunded" <?php selected($defaults['payment_status'], 'refunded'); ?>>
                                                <?php esc_html_e('Refunded', 'domilocus'); ?>
                                            </option>
                                        </select>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Payment Details -->
                            <div class="postbox" data-dl-panel="payment">
                                <div class="postbox-header">
                                    <h2><?php esc_html_e('Pagamento del soggiorno', 'domilocus'); ?></h2>
                                </div>
                                <div class="inside">
                                    <div class="misc-pub-section">
                                        <label for="payment_method"><?php esc_html_e('Payment Method', 'domilocus'); ?></label>
                                        <select id="payment_method" name="payment_method" class="widefat" style="margin-top: 5px;">
                                            <option value=""><?php esc_html_e('-- Select --', 'domilocus'); ?></option>
                                            <option value="cash" <?php selected($defaults['payment_method'], 'cash'); ?>>
                                                <?php esc_html_e('Cash', 'domilocus'); ?>
                                            </option>
                                            <option value="bank_transfer" <?php selected($defaults['payment_method'], 'bank_transfer'); ?>>
                                                <?php esc_html_e('Bank Transfer', 'domilocus'); ?>
                                            </option>
                                            <option value="credit_card" <?php selected($defaults['payment_method'], 'credit_card'); ?>>
                                                <?php esc_html_e('Credit Card', 'domilocus'); ?>
                                            </option>
                                            <option value="paypal" <?php selected($defaults['payment_method'], 'paypal'); ?>>
                                                PayPal
                                            </option>
                                            <option value="stripe" <?php selected($defaults['payment_method'], 'stripe'); ?>>
                                                Stripe
                                            </option>
                                            <option value="other" <?php selected($defaults['payment_method'], 'other'); ?>>
                                                <?php esc_html_e('Other', 'domilocus'); ?>
                                            </option>
                                        </select>
                                    </div>
                                    
                                    <div class="misc-pub-section" style="margin-top: 15px;">
                                        <label for="payment_id"><?php esc_html_e('Transaction ID', 'domilocus'); ?></label>
                                        <input type="text" id="payment_id" name="payment_id" 
                                               value="<?php echo esc_attr($defaults['payment_id']); ?>" 
                                               class="widefat" style="margin-top: 5px;">
                                        <p class="description"><?php esc_html_e('External payment reference', 'domilocus'); ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Codice Accesso APP -->
                            <?php if ($is_edit && self::is_smart_checkin_enabled()): ?>
                            <div class="postbox" data-dl-panel="arrival">
                                <div class="postbox-header">
                                    <h2>📱 <?php esc_html_e('Codice Accesso APP', 'domilocus'); ?></h2>
                                </div>
                                <div class="inside">
                                    <p class="description" style="margin-bottom:10px">
                                        <?php esc_html_e('Genera un codice da inviare all\'ospite (es. Booking.com, Airbnb) per accedere all\'app.', 'domilocus'); ?>
                                    </p>
                                    <?php
                                    $current_code  = $booking->access_code ?? '';
                                    $ext_platform  = $booking->external_platform ?? '';
                                    $platform_code = $booking->platform_booking_code ?? '';
                                    $ical_uid_val  = $booking->ical_uid ?? '';
                                    ?>
                                    <?php
                                    $platform_labels = array(
                                        'airbnb'      => 'Airbnb',
                                        'vrbo'        => 'VRBO',
                                        'booking.com' => 'Booking.com',
                                        'expedia'     => 'Expedia',
                                    );
                                    $platform_label = isset($platform_labels[$ext_platform]) ? $platform_labels[$ext_platform] : esc_html($ext_platform);
                                    if ( $platform_label ) {
                                        // translators: %s: platform name (e.g. Airbnb, VRBO)
                                        $booking_code_label = sprintf( __( 'Numero di prenotazione %s', 'domilocus' ), $platform_label );
                                    } else {
                                        $booking_code_label = __( 'Numero di prenotazione piattaforma', 'domilocus' );
                                    }
                                    ?>
                                    <!-- OTA reference is editable in the contract box for all plans. -->
                                    <?php if (!empty($ical_uid_val)) : ?>
                                    <div class="misc-pub-section" style="margin-bottom:12px;padding:10px 12px;background:#f0f4ff;border-left:4px solid #7b9cda;border-radius:3px">
                                        <span style="font-size:11px;color:#555;display:block;margin-bottom:4px"><?php esc_html_e('iCal UID (identificativo univoco feed)', 'domilocus'); ?></span>
                                        <strong style="font-family:monospace;font-size:11px;word-break:break-all"><?php echo esc_html($ical_uid_val); ?></strong>
                                    </div>
                                    <?php endif; ?>
                                    <div class="misc-pub-section">
                                        <label><?php esc_html_e('Piattaforma', 'domilocus'); ?></label>
                                        <?php
                                        $platform_icons = array(
                                            'airbnb'      => '🏠',
                                            'vrbo'        => '🏡',
                                            'booking.com' => '🔵',
                                            'expedia'     => '✈️',
                                            'other'       => '📋',
                                        );
                                        $platform_names = array(
                                            'airbnb'      => 'Airbnb',
                                            'vrbo'        => 'VRBO',
                                            'booking.com' => 'Booking.com',
                                            'expedia'     => 'Expedia',
                                            'other'       => __('Altra piattaforma', 'domilocus'),
                                        );
                                        if (!empty($ext_platform) && $ext_platform !== 'other' && isset($platform_names[$ext_platform])) :
                                            $p_icon = $platform_icons[$ext_platform];
                                            $p_name = $platform_names[$ext_platform];
                                        ?>
                                        <div style="margin-top:6px;display:flex;align-items:center;gap:8px;padding:8px 12px;background:#f9f9f9;border:1px solid #ddd;border-radius:4px">
                                            <span style="font-size:18px"><?php echo esc_html($p_icon); ?></span>
                                            <strong style="font-size:13px"><?php echo esc_html($p_name); ?></strong>
                                            <span style="font-size:11px;color:#888;margin-left:auto"><?php esc_html_e('Rilevata da iCal', 'domilocus'); ?></span>
                                        </div>
                                        <input type="hidden" id="external_platform" name="external_platform" value="<?php echo esc_attr($ext_platform); ?>">
                                        <?php else : ?>
                                        <select id="external_platform" name="external_platform" class="widefat" style="margin-top:5px">
                                            <option value="" <?php selected($ext_platform, ''); ?>><?php esc_html_e('-- Seleziona --', 'domilocus'); ?></option>
                                            <option value="booking.com" <?php selected($ext_platform, 'booking.com'); ?>>Booking.com</option>
                                            <option value="airbnb" <?php selected($ext_platform, 'airbnb'); ?>>Airbnb</option>
                                            <option value="vrbo" <?php selected($ext_platform, 'vrbo'); ?>>VRBO</option>
                                            <option value="expedia" <?php selected($ext_platform, 'expedia'); ?>>Expedia</option>
                                            <option value="other" <?php selected($ext_platform, 'other'); ?>><?php esc_html_e('Altro', 'domilocus'); ?></option>
                                        </select>
                                        <?php endif; ?>
                                    </div>
                                    <div class="misc-pub-section" style="margin-top:12px">
                                        <label for="access_code_display"><?php esc_html_e('Codice generato', 'domilocus'); ?></label>
                                        <div style="display:flex;align-items:center;gap:8px;margin-top:5px">
                                            <input type="text" id="access_code_display" name="access_code"
                                                   value="<?php echo esc_attr($current_code); ?>"
                                                   class="widefat"
                                                   style="font-family:monospace;font-weight:700;font-size:16px;background:#f0f4ff;letter-spacing:2px" />
                                        </div>
                                        <p class="description" style="margin:4px 0 0;font-size:11px;">
                                            <?php esc_html_e('Puoi generarlo automaticamente qui sotto oppure scriverlo tu (utile per le prenotazioni da piattaforma, dove non arriva da nessuna fonte esterna): il valore scritto a mano si salva con "Update Booking" in fondo alla pagina.', 'domilocus'); ?>
                                        </p>
                                    </div>
                                    <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
                                        <button type="button" id="btn_generate_code"
                                                class="button button-secondary"
                                                data-booking-id="<?php echo absint($booking_id); ?>"
                                                data-nonce="<?php echo esc_attr(wp_create_nonce('domilocus_access_code_' . $booking_id)); ?>">
                                            🔄 <?php esc_html_e('Genera nuovo codice', 'domilocus'); ?>
                                        </button>
                                        <button type="button" id="btn_send_code"
                                                class="button button-primary"
                                                data-booking-id="<?php echo absint($booking_id); ?>"
                                                data-nonce="<?php echo esc_attr(wp_create_nonce('domilocus_access_code_' . $booking_id)); ?>"
                                                <?php echo empty($current_code) ? 'disabled' : ''; ?>>
                                            ✉️ <?php esc_html_e('Invia codice per email', 'domilocus'); ?>
                                        </button>
                                    </div>
                                    <div id="access_code_msg" style="margin-top:8px;font-size:13px"></div>
                                    <script>
                                    (function(){
                                        var ajaxurl = '<?php echo esc_url(admin_url('admin-ajax.php')); ?>';
                                        document.getElementById('btn_generate_code').addEventListener('click', function(){
                                            var btn = this;
                                            btn.disabled = true;
                                            var fd = new FormData();
                                            fd.append('action', 'domilocus_generate_access_code');
                                            fd.append('booking_id', btn.dataset.bookingId);
                                            fd.append('nonce', btn.dataset.nonce);
                                            fd.append('external_platform', document.getElementById('external_platform').value);
                                            fetch(ajaxurl, {method:'POST', body:fd})
                                                .then(function(r){ return r.json(); })
                                                .then(function(d){
                                                    if(d.success){
                                                        document.getElementById('access_code_display').value = d.data.code;
                                                        document.getElementById('btn_send_code').disabled = false;
                                                        document.getElementById('access_code_msg').innerHTML = '<span style="color:green">✓ Codice generato: <strong>' + d.data.code + '</strong></span>';
                                                    } else {
                                                        document.getElementById('access_code_msg').innerHTML = '<span style="color:red">Errore: ' + (d.data||'') + '</span>';
                                                    }
                                                    btn.disabled = false;
                                                });
                                        });
                                        document.getElementById('btn_send_code').addEventListener('click', function(){
                                            var btn = this;
                                            btn.disabled = true;
                                            var fd = new FormData();
                                            fd.append('action', 'domilocus_send_access_code');
                                            fd.append('booking_id', btn.dataset.bookingId);
                                            fd.append('nonce', btn.dataset.nonce);
                                            fetch(ajaxurl, {method:'POST', body:fd})
                                                .then(function(r){ return r.json(); })
                                                .then(function(d){
                                                    if(d.success){
                                                        document.getElementById('access_code_msg').innerHTML = '<span style="color:green">✓ Email inviata a <strong>' + d.data.email + '</strong></span>';
                                                    } else {
                                                        document.getElementById('access_code_msg').innerHTML = '<span style="color:red">Errore: ' + (d.data||'') + '</span>';
                                                    }
                                                    btn.disabled = false;
                                                });
                                        });
                                    })();
                                    </script>
                                </div>
                            </div>
                            <?php elseif ($is_edit): ?>
                            <div class="postbox" data-dl-panel="arrival">
                                <div class="postbox-header">
                                    <h2>📱 <?php esc_html_e('Codice Accesso APP', 'domilocus'); ?></h2>
                                </div>
                                <div class="inside">
                                    <p class="description" style="margin:0;">
                                        <?php esc_html_e('Funzione Smart Check-in disponibile dal piano Premium.', 'domilocus'); ?>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php
                            /**
                             * Fires in the booking edit sidebar, after the built-in boxes.
                             * Used by premium add-ons (e.g. domilocus-starter) to inject additional boxes.
                             *
                             * @param int $booking_id Current booking ID (only on edit, 0 on add-new).
                             */
                            do_action( 'domilocus_booking_sidebar_boxes', $booking_id );
                            ?>

                            <?php if ($is_edit): ?>
                            <?php $guest_summary_url = class_exists('Domilocus_Booking') ? Domilocus_Booking::get_confirmation_url($booking_id) : ''; ?>
                            <?php if ($guest_summary_url !== ''): ?>
                            <div class="postbox" data-dl-panel="arrival">
                                <div class="postbox-header">
                                    <h2>🔗 Pagina ospite</h2>
                                </div>
                                <div class="inside" style="padding:10px 12px;">
                                    <p style="margin:0 0 8px;font-size:12px;color:#555;">Link al riepilogo prenotazione di questa prenotazione (Locale/OTA). Copialo e invialo all'ospite.</p>
                                    <div style="display:flex;gap:6px;align-items:center;margin-bottom:8px;">
                                        <input type="text" id="dml_summary_url_<?php echo absint($booking_id); ?>" readonly value="<?php echo esc_attr($guest_summary_url); ?>" class="widefat" style="font-size:11px;font-family:monospace;background:#f0f4ff;flex:1;" />
                                        <button type="button" class="button" style="white-space:nowrap;" onclick="(function(btn){var i=document.getElementById('dml_summary_url_<?php echo absint($booking_id); ?>');navigator.clipboard.writeText(i.value).then(function(){var t=btn.textContent;btn.textContent='✓ Copiato';setTimeout(function(){btn.textContent=t;},1800);});})(this)">📋 Copia</button>
                                    </div>
                                    <a href="<?php echo esc_url($guest_summary_url); ?>" target="_blank" rel="noopener" style="font-size:12px;">Apri riepilogo prenotazione →</a>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="postbox" data-dl-panel="arrival">
                                <div class="postbox-header">
                                    <h2>🔗 Pagina ospite</h2>
                                </div>
                                <div class="inside" style="padding:10px 12px;">
                                    <p style="margin:0;font-size:12px;color:#777;">Imposta le pagine <strong>Conferma Prenotazione Locale</strong> e <strong>Conferma Prenotazione OTA</strong> nelle Impostazioni Generali per generare il link diretto al riepilogo.</p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php endif; ?>

                            <!-- Publish -->
                            <div class="postbox" data-dl-panel="save">
                                <div class="postbox-header">
                                    <h2><?php esc_html_e('Save', 'domilocus'); ?></h2>
                                </div>
                                <div class="inside">
                                    <div id="major-publishing-actions">
                                        <div id="publishing-action">
                                            <input type="submit" name="save" id="publish" 
                                                   class="button button-primary button-large" 
                                                   value="<?php echo $is_edit ? esc_attr__('Update Booking', 'domilocus') : esc_attr__('Save Booking', 'domilocus'); ?>">
                                        </div>
                                        <div class="clear"></div>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                        
                    </div>
                </div>
            </form>
        </div>
        <?php
    }
    
    /**
     * Save booking data
     */
    public static function save_booking() {
        global $wpdb;
        
        // Verify nonce
        if (!isset($_POST['domilocus_booking_nonce']) || 
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['domilocus_booking_nonce'])), 'domilocus_save_booking')) {
            wp_die(esc_html__('Security check failed', 'domilocus'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action', 'domilocus'));
        }
        
        $booking_id = isset($_POST['booking_id']) ? intval(wp_unslash($_POST['booking_id'])) : 0;
        $is_edit = $booking_id > 0;
        
        // Validate required fields
        $apartment_id = isset($_POST['apartment_id']) ? intval(wp_unslash($_POST['apartment_id'])) : 0;
        $customer_name = isset($_POST['customer_name']) ? sanitize_text_field(wp_unslash($_POST['customer_name'])) : '';
        $customer_email = isset($_POST['customer_email']) ? sanitize_email(wp_unslash($_POST['customer_email'])) : '';
        $check_in = isset($_POST['check_in']) ? sanitize_text_field(wp_unslash($_POST['check_in'])) : '';
        $check_out = isset($_POST['check_out']) ? sanitize_text_field(wp_unslash($_POST['check_out'])) : '';
        
        $redirect_url = $is_edit 
            ? admin_url('admin.php?page=domilocus-bookings&action=edit&booking_id=' . $booking_id)
            : admin_url('admin.php?page=domilocus-bookings&action=add');
        
        if (empty($apartment_id)) {
            wp_safe_redirect(add_query_arg('error', 'apartment_required', $redirect_url));
            exit;
        }
        
        if (empty($customer_name)) {
            wp_safe_redirect(add_query_arg('error', 'customer_required', $redirect_url));
            exit;
        }
        
        $posted_source = sanitize_text_field(wp_unslash($_POST['booking_source'] ?? $_POST['source'] ?? 'admin'));
        $posted_platform = sanitize_text_field(wp_unslash($_POST['booking_external_platform'] ?? $_POST['external_platform'] ?? ''));
        $ota_input = $posted_platform !== '' || in_array($posted_source, array('booking','airbnb','vrbo','expedia','ota','ical_import','ical'), true);
        Domilocus_OTA_Contract::validate_booking_input($booking_id);
        if (($customer_email === '' && !$ota_input) || ($customer_email !== '' && !is_email($customer_email))) {
            wp_safe_redirect(add_query_arg('error', 'email_required', $redirect_url));
            exit;
        }
        
        if (empty($check_in) || empty($check_out)) {
            wp_safe_redirect(add_query_arg('error', 'dates_required', $redirect_url));
            exit;
        }
        
        if (strtotime($check_out) <= strtotime($check_in)) {
            wp_safe_redirect(add_query_arg('error', 'invalid_dates', $redirect_url));
            exit;
        }
        
        $raw_status = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'pending';
        $normalized_status = strtolower(trim((string) $raw_status));
        $normalized_status = str_replace(' ', '_', $normalized_status);
        if (in_array($normalized_status, array('noshow', 'no-show', 'mancato_arrivo', 'mancato-arrivo'), true)) {
            $normalized_status = 'no_show';
        }

        $raw_source = isset($_POST['booking_source'])
            ? sanitize_text_field(wp_unslash($_POST['booking_source']))
            : (isset($_POST['source']) ? sanitize_text_field(wp_unslash($_POST['source'])) : 'admin');
        $normalized_source = strtolower(trim((string) $raw_source));
        $allowed_sources = array('admin', 'direct', 'website', 'website_pending', 'booking', 'airbnb', 'vrbo', 'expedia', 'app_guest', 'ota', 'ical_import', 'ical');
        if (!in_array($normalized_source, $allowed_sources, true)) {
            $normalized_source = 'admin';
        }
        if ('direct' === $normalized_source) {
            $normalized_source = 'admin';
        }

        $raw_external_platform = isset($_POST['booking_external_platform'])
            ? sanitize_text_field(wp_unslash($_POST['booking_external_platform']))
            : (isset($_POST['external_platform']) ? sanitize_text_field(wp_unslash($_POST['external_platform'])) : '');
        $normalized_external_platform = strtolower(trim((string) $raw_external_platform));
        $allowed_platforms = array('', 'booking.com', 'airbnb', 'vrbo', 'expedia', 'other');
        if (!in_array($normalized_external_platform, $allowed_platforms, true)) {
            $normalized_external_platform = '';
        }

        if ('' === $normalized_external_platform) {
            if ('booking' === $normalized_source) {
                $normalized_external_platform = 'booking.com';
            } elseif (in_array($normalized_source, array('airbnb', 'vrbo', 'expedia'), true)) {
                $normalized_external_platform = $normalized_source;
            }
        }

        if ($normalized_external_platform !== '' && in_array($normalized_source, array('admin', 'app_guest'), true)) {
            $normalized_source = 'ota';
        }

        $allowed_statuses = array('pending', 'confirmed', 'cancelled', 'completed', 'no_show');
        if (!in_array($normalized_status, $allowed_statuses, true)) {
            // Stato non riconosciuto: si conserva quello già salvato invece di
            // degradare la prenotazione a "pending". ($booking non esiste in
            // questo metodo — vive in render_page() — quindi va riletto dal DB:
            // prima veniva sempre valutato come nullo e lo stato si perdeva.)
            $current_status = '';
            if ($is_edit) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                $current_status = (string) $wpdb->get_var($wpdb->prepare(
                    "SELECT status FROM {$wpdb->prefix}domilocus_bookings WHERE id = %d",
                    $booking_id
                ));
            }
            $normalized_status = $current_status !== ''
                ? sanitize_text_field($current_status)
                : 'pending';
        }

        // Prepare booking data
        $booking_data = array(
            'apartment_id' => $apartment_id,
            'customer_name' => $customer_name,
            'customer_email' => $customer_email,
            'customer_phone' => isset($_POST['customer_phone']) ? sanitize_text_field(wp_unslash($_POST['customer_phone'])) : '',
            'customer_fiscal_code' => isset($_POST['customer_fiscal_code']) ? strtoupper(sanitize_text_field(wp_unslash($_POST['customer_fiscal_code']))) : '',
            'customer_residence_address' => isset($_POST['customer_residence_address']) ? sanitize_text_field(wp_unslash($_POST['customer_residence_address'])) : '',
            'customer_country' => isset($_POST['customer_country']) ? sanitize_text_field(wp_unslash($_POST['customer_country'])) : '',
            'check_in' => $check_in,
            'check_out' => $check_out,
            'guests' => isset($_POST['guests']) ? intval(wp_unslash($_POST['guests'])) : 1,
            'total_amount' => isset($_POST['total_amount']) ? floatval(wp_unslash($_POST['total_amount'])) : 0,
            'status' => $normalized_status,
            'payment_status' => isset($_POST['payment_status']) ? sanitize_text_field(wp_unslash($_POST['payment_status'])) : 'unpaid',
            'payment_method' => isset($_POST['payment_method']) ? sanitize_text_field(wp_unslash($_POST['payment_method'])) : '',
            'payment_id' => isset($_POST['payment_id']) ? sanitize_text_field(wp_unslash($_POST['payment_id'])) : '',
            'booking_notes' => isset($_POST['booking_notes']) ? sanitize_textarea_field(wp_unslash($_POST['booking_notes'])) : '',
            'notes' => isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '',
            'external_platform' => $normalized_external_platform,
            'source' => $normalized_source,
        );

        if (isset($_POST['platform_booking_code'])) {
            $booking_data['platform_booking_code'] = sanitize_text_field(wp_unslash($_POST['platform_booking_code']));
        }

        // When editing an existing booking, preserve source and ical_uid so that
        // iCal sync can still match the record by UID on the next run and does not
        // create a duplicate.
        if ($is_edit) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $orig = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT source, ical_uid, external_platform, platform_booking_code, access_code FROM {$wpdb->prefix}domilocus_bookings WHERE id = %d",
                    $booking_id
                )
            );
            if ($orig) {
                // Keep the original source only if it was set by an automated system.
                if (!empty($orig->source) && 'admin' !== $orig->source) {
                    $booking_data['source'] = $orig->source;
                }
                // Always preserve ical_uid if it exists.
                if (!empty($orig->ical_uid)) {
                    $booking_data['ical_uid'] = $orig->ical_uid;
                }
                // Preserve external_platform if admin submitted empty but original had a value.
                // This prevents losing the platform identity when admin only edits email/access code.
                if (empty($booking_data['external_platform']) && !empty($orig->external_platform)) {
                    $booking_data['external_platform'] = $orig->external_platform;
                }
                // platform_booking_code è ora modificabile dall'host: se il campo
                // è presente nel POST (sempre, essendo un input nel form) vince il
                // valore inviato, così l'host può inserirlo/correggerlo o svuotarlo
                // intenzionalmente; solo se il campo fosse del tutto assente dal
                // POST (form diverso da questo) si preserva il valore esistente.
                if (isset($_POST['platform_booking_code'])) {
                    $booking_data['platform_booking_code'] = sanitize_text_field(wp_unslash($_POST['platform_booking_code']));
                } elseif (!empty($orig->platform_booking_code)) {
                    $booking_data['platform_booking_code'] = $orig->platform_booking_code;
                }

                // access_code: come platform_booking_code, ora modificabile a
                // mano (utile per le prenotazioni da piattaforma, dove non
                // arriva da nessuna fonte esterna) oltre che generabile
                // automaticamente. L'app di check-in cerca le prenotazioni
                // per questo codice, quindi due prenotazioni non possono
                // condividerlo: se il valore digitato appartiene già a
                // un'altra prenotazione, si preserva quello esistente invece
                // di creare un duplicato silenzioso.
                if (isset($_POST['access_code'])) {
                    $submitted_access_code = sanitize_text_field(wp_unslash($_POST['access_code']));
                    if ($submitted_access_code === '') {
                        // NULL, non stringa vuota: la colonna ha un indice
                        // UNIQUE e MySQL considera due stringhe vuote un
                        // duplicato, mentre due NULL restano distinti. Con ''
                        // la seconda prenotazione senza codice non si salvava
                        // più ("Duplicate entry '' for key 'access_code'").
                        $booking_data['access_code'] = null;
                    } else {
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                        $access_code_owner = $wpdb->get_var($wpdb->prepare(
                            "SELECT id FROM {$wpdb->prefix}domilocus_bookings WHERE access_code = %s AND id != %d",
                            $submitted_access_code,
                            $booking_id
                        ));
                        if ($access_code_owner) {
                            // Stesso motivo: se la prenotazione non aveva un
                            // codice si torna a NULL, mai a stringa vuota.
                            $booking_data['access_code'] = ($orig->access_code !== null && $orig->access_code !== '')
                                ? $orig->access_code
                                : null;
                        } else {
                            $booking_data['access_code'] = $submitted_access_code;
                        }
                    }
                } elseif (!empty($orig->access_code)) {
                    $booking_data['access_code'] = $orig->access_code;
                }
            }
        }
        
        if ($is_edit) {
            // Update existing booking
            $booking_data['updated_at'] = current_time('mysql');

            // Build format array dynamically so any conditionally-added fields
            // (ical_uid, platform_booking_code, …) are never silently dropped.
            $int_fields   = array('apartment_id', 'guests');
            $float_fields = array('total_amount');
            $update_formats = array();
            foreach ($booking_data as $key => $val) {
                if (in_array($key, $int_fields, true)) {
                    $update_formats[] = '%d';
                } elseif (in_array($key, $float_fields, true)) {
                    $update_formats[] = '%f';
                } else {
                    $update_formats[] = '%s';
                }
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $updated = $wpdb->update(
                $wpdb->prefix . 'domilocus_bookings',
                $booking_data,
                array('id' => $booking_id),
                $update_formats,
                array('%d')
            );
            
            if ($updated !== false) {
                // Block dates in calendar
                if (class_exists('Domilocus_Booking')) {
                    Domilocus_Booking::block_dates($apartment_id, $check_in, $check_out, $booking_id);
                }

                self::save_special_times($booking_id);
                do_action('domilocus_booking_admin_saved', $booking_id);

                wp_safe_redirect(add_query_arg('message', 'updated', admin_url('admin.php?page=domilocus-bookings')));
            } else {
                self::remember_db_error();
                wp_safe_redirect(add_query_arg('error', 'save_failed', $redirect_url));
            }
        } else {
            // Insert new booking
            $booking_data['created_at'] = current_time('mysql');
            $booking_data['updated_at'] = current_time('mysql');

            // Build format array dynamically (same logic as update above).
            $int_fields   = array('apartment_id', 'guests');
            $float_fields = array('total_amount');
            $insert_formats = array();
            foreach ($booking_data as $key => $val) {
                if (in_array($key, $int_fields, true)) {
                    $insert_formats[] = '%d';
                } elseif (in_array($key, $float_fields, true)) {
                    $insert_formats[] = '%f';
                } else {
                    $insert_formats[] = '%s';
                }
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $inserted = $wpdb->insert(
                $wpdb->prefix . 'domilocus_bookings',
                $booking_data,
                $insert_formats
            );
            
            if ($inserted) {
                $new_booking_id = $wpdb->insert_id;

                // Block dates in calendar
                if (class_exists('Domilocus_Booking')) {
                    Domilocus_Booking::block_dates($apartment_id, $check_in, $check_out, $new_booking_id);
                }

                self::save_special_times($new_booking_id);
                do_action('domilocus_booking_admin_saved', $new_booking_id);

                wp_safe_redirect(add_query_arg('message', 'saved', admin_url('admin.php?page=domilocus-bookings')));
            } else {
                self::remember_db_error();
                wp_safe_redirect(add_query_arg('error', 'save_failed', $redirect_url));
            }
        }

        exit;
    }

    /**
     * Conserva l'errore del database fino al caricamento successivo del form.
     *
     * Senza questo, un fallimento di scrittura mostra solo "Error saving
     * booking": il motivo reale (colonna mancante, valore duplicato, dato
     * troppo lungo) resta invisibile e la diagnosi richiede di leggere i log.
     */
    private static function remember_db_error() {
        global $wpdb;
        $error = trim((string) $wpdb->last_error);
        if ($error === '') {
            return;
        }
        set_transient(
            'domilocus_booking_save_error_' . get_current_user_id(),
            mb_substr($error, 0, 500),
            120
        );
    }

    /**
     * Salva (o svuota) l'orario speciale di check-in/check-out per questa
     * prenotazione — campi opzionali del form, vuoti di default: se non
     * compilati la prenotazione segue l'orario standard (appartamento o
     * generale), letto altrove tramite Domilocus_Booking::get_effective_time().
     *
     * @param int $booking_id
     */
    private static function save_special_times($booking_id) {
        if (!isset($_POST['domilocus_booking_nonce']) || !is_string($_POST['domilocus_booking_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['domilocus_booking_nonce'])), 'domilocus_save_booking')) {
            return;
        }
        if (!function_exists('domilocus_update_booking_meta')) {
            return;
        }
        $checkin_time  = isset($_POST['special_checkin_time']) ? sanitize_text_field(wp_unslash($_POST['special_checkin_time'])) : '';
        $checkout_time = isset($_POST['special_checkout_time']) ? sanitize_text_field(wp_unslash($_POST['special_checkout_time'])) : '';
        domilocus_update_booking_meta($booking_id, '_domilocus_special_checkin_time', $checkin_time);
        domilocus_update_booking_meta($booking_id, '_domilocus_special_checkout_time', $checkout_time);
    }

    /**
     * AJAX: genera un codice univoco per la prenotazione.
     */
    public static function ajax_generate_access_code() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permission denied' );
        }
        if ( ! self::is_smart_checkin_enabled() ) {
            wp_send_json_error( 'Smart Check-in disponibile dal piano Premium.' );
        }
        $booking_id = isset( $_POST['booking_id'] ) ? intval( $_POST['booking_id'] ) : 0;
        if ( ! $booking_id || ! isset( $_POST['nonce'] ) ||
             ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'domilocus_access_code_' . $booking_id ) ) {
            wp_send_json_error( 'Invalid request' );
        }
        global $wpdb;
        // Genera codice univoco a 128 bit
        do {
            $code = 'DML-' . strtoupper( bin2hex( random_bytes( 16 ) ) );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uniqueness check inside loop; caching would cause false positives.
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}domilocus_bookings WHERE access_code = %s",
                $code
            ) );
        } while ( $exists );

        $platform = isset( $_POST['external_platform'] ) ? sanitize_text_field( wp_unslash( $_POST['external_platform'] ) ) : '';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $saved = $wpdb->update(
            $wpdb->prefix . 'domilocus_bookings',
            array( 'access_code' => $code, 'external_platform' => $platform ),
            array( 'id' => $booking_id ),
            array( '%s', '%s' ),
            array( '%d' )
        );
        if ($saved === false) { wp_send_json_error('Codice non salvato: verifica aggiornamento database.'); }
        wp_cache_delete( 'domilocus_booking_' . $booking_id, 'domilocus' );
        wp_send_json_success( array( 'code' => $code ) );
    }

    /**
     * AJAX: invia email con il codice accesso all'ospite.
     */
    public static function ajax_send_access_code() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permission denied' );
        }
        if ( ! self::is_smart_checkin_enabled() ) {
            wp_send_json_error( 'Smart Check-in disponibile dal piano Premium.' );
        }
        $booking_id = isset( $_POST['booking_id'] ) ? intval( $_POST['booking_id'] ) : 0;
        if ( ! $booking_id || ! isset( $_POST['nonce'] ) ||
             ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'domilocus_access_code_' . $booking_id ) ) {
            wp_send_json_error( 'Invalid request' );
        }
        global $wpdb;
        $cache_key = 'domilocus_booking_' . $booking_id;
        $booking   = wp_cache_get( $cache_key, 'domilocus' );
        if ( false === $booking ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $booking = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}domilocus_bookings WHERE id = %d",
                $booking_id
            ) );
            wp_cache_set( $cache_key, $booking, 'domilocus' );
        }
        if ( ! $booking || empty( $booking->access_code ) || empty( $booking->customer_email ) ) {
            wp_send_json_error( 'Dati mancanti: genera prima il codice e assicurati che l\'email sia compilata.' );
        }
        $apt_name = get_the_title( (int) $booking->apartment_id ) ?: 'Appartamento';
        $checkin  = date_i18n( 'd/m/Y', strtotime( $booking->check_in ) );
        $checkout = date_i18n( 'd/m/Y', strtotime( $booking->check_out ) );
        $platform = $booking->external_platform ?? '';
        $subject  = '📱 Il tuo codice di accesso all\'app — ' . $apt_name;
        $body  = "Gentile {$booking->customer_name},\n\n";
        $body .= "Per gestire la tua prenotazione comodamente, scarica l'app Domilocus e accedi con:\n\n";
        $body .= "  Email:  {$booking->customer_email}\n";
        $body .= "  Codice: {$booking->access_code}\n\n";
        $body .= "--- Riepilogo prenotazione ---\n";
        $body .= "Struttura:   {$apt_name}\n";
        $body .= "Check-in:    {$checkin}\n";
        $body .= "Check-out:   {$checkout}\n";
        if ( $platform ) {
            $body .= "Piattaforma: {$platform}\n";
        }
        $body .= "\nIl codice non scade e può essere rigenerato dall'host in caso di necessità.\n\nBuon soggiorno!";
        $sent = wp_mail( $booking->customer_email, $subject, $body );
        if ( $sent ) {
            wp_send_json_success( array( 'email' => $booking->customer_email ) );
        } else {
            wp_send_json_error( 'Impossibile inviare l\'email. Controlla la configurazione SMTP.' );
        }
    }

    private static function is_smart_checkin_enabled() {
        // Always allow Smart Check-in in local/dev environments for testing.
        if ( self::is_local_dev_environment() ) {
            return true;
        }

        if ( class_exists( 'Domilocus_License' ) && method_exists( 'Domilocus_License', 'is_feature_enabled' ) ) {
            if ( (bool) Domilocus_License::is_feature_enabled( 'smart_checkin' ) ) {
                return true;
            }

            // Fallback: if license is active and current plan is premium/enterprise,
            // do not block Smart Check-in due to remote plan naming mismatch.
            if ( method_exists( 'Domilocus_License', 'is_premium_active' ) && method_exists( 'Domilocus_License', 'get_current_plan' ) ) {
                $current_plan = strtolower( (string) Domilocus_License::get_current_plan() );
                if ( Domilocus_License::is_premium_active() && in_array( $current_plan, array( 'premium', 'enterprise' ), true ) ) {
                    return true;
                }
            }
        }

        // Secondary license manager used by Premium/Starter bundles.
        // On some installations the Premium entitlement is stored there, while the
        // core license manager keeps the Smart Check-in gate. Accept the feature if
        // either license source reports it as enabled.
        if ( class_exists( 'Domilocus_Premium_License' ) && method_exists( 'Domilocus_Premium_License', 'has_feature' ) ) {
            if ( (bool) Domilocus_Premium_License::has_feature( 'smart_checkin' ) ) {
                return true;
            }
        }

        if ( class_exists( 'Domilocus_Premium_Plan' ) && method_exists( 'Domilocus_Premium_Plan', 'has_premium_feature' ) ) {
            if ( (bool) Domilocus_Premium_Plan::has_premium_feature() ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect local/development environments.
     */
    private static function is_local_dev_environment() {
        // Preferred WordPress-native environment flag.
        if ( function_exists( 'wp_get_environment_type' ) && wp_get_environment_type() === 'local' ) {
            return true;
        }

        $host = isset( $_SERVER['HTTP_HOST'] )
            ? strtolower( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_HOST'] ) ) )
            : '';
        $host = strtok( $host, ':' ); // strip port if present

        if (
            $host === 'localhost' ||
            $host === '::1' ||
            str_starts_with( $host, '127.0.0.1' ) ||
            str_ends_with( $host, '.local' ) ||
            str_ends_with( $host, '.test' )
        ) {
            return true;
        }

        return false;
    }
}

// Initialize
Domilocus_Booking_Form::init();
add_action( 'wp_ajax_domilocus_generate_access_code', array( 'Domilocus_Booking_Form', 'ajax_generate_access_code' ) );
add_action( 'wp_ajax_domilocus_send_access_code',    array( 'Domilocus_Booking_Form', 'ajax_send_access_code' ) );


