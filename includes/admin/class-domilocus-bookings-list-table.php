<?php
/**
 * Bookings List Table
 * Gestisce la lista delle prenotazioni leggendo direttamente dalla tabella wp_domilocus_bookings
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WP_List_Table')) {
    require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

class Domilocus_Bookings_List_Table extends WP_List_Table {
    
    public function __construct() {
        parent::__construct(array(
            'singular' => 'booking',
            'plural' => 'bookings',
            'ajax' => false
        ));
    }
    
    public function get_columns() {
        return array(
            'cb' => '<input type="checkbox" />',
            'id' => __('ID', 'domilocus'),
            'customer' => __('Customer', 'domilocus'),
            'source' => __('Provenienza', 'domilocus'),
            'apartment' => __('Apartment', 'domilocus'),
            'dates' => __('Date', 'domilocus'),
            'guests' => __('Guests', 'domilocus'),
            'amount' => __('Importo', 'domilocus'),
            'status' => __('Status', 'domilocus'),
            'payment' => __('Pagamento', 'domilocus'),
            'created' => __('Creata il', 'domilocus')
        );
    }
    
    public function get_sortable_columns() {
        return array(
            'id' => array('id', true),
            'customer' => array('customer_name', false),
            'dates' => array('check_in', false),
            'amount' => array('total_amount', false),
            'status' => array('status', false),
            'created' => array('created_at', false)
        );
    }
    
    public function column_default($item, $column_name) {
        switch ($column_name) {
            case 'id':
            case 'guests':
                return $item->$column_name;
            default:
                return '';
        }
    }
    
    public function column_cb($item) {
        return sprintf('<input type="checkbox" name="booking[]" value="%s" />', $item->id);
    }

    public function column_source($item) {
        $source = strtolower(trim((string) ($item->source ?? '')));
        $platform = strtolower(trim((string) ($item->external_platform ?? '')));
        $labels = array(
            'booking' => 'Booking.com', 'booking.com' => 'Booking.com',
            'airbnb' => 'Airbnb', 'vrbo' => 'VRBO', 'expedia' => 'Expedia',
            'direct' => __('Diretta', 'domilocus'),
            'admin' => __('Inserita dal gestore', 'domilocus'),
            'app_guest' => __('App Ospite', 'domilocus'),
            'ical_import' => __('Calendario ICS', 'domilocus'),
        );
        $key = $platform !== '' ? $platform : $source;
        $label = esc_html($labels[$key] ?? ($key !== '' ? $key : __('Non specificata', 'domilocus')));
        $code = trim((string) ($item->platform_booking_code ?? ''));
        return $code === '' ? $label : $label . '<br><small>' . esc_html(sprintf(
            /* translators: %s: reservation number assigned by the booking platform. */
            __('N. OTA %s', 'domilocus'), $code)) . '</small>';
    }

    private static function source_filter_sql($source) {
        global $wpdb;
        $platforms = array('booking' => array('booking', 'booking.com'), 'airbnb' => array('airbnb'), 'vrbo' => array('vrbo'), 'expedia' => array('expedia'));
        if (isset($platforms[$source])) {
            $aliases = $platforms[$source];
            $placeholders = implode(', ', array_fill(0, count($aliases), '%s'));
            // Match the OTA column first, falling back to legacy source values.
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
            return $wpdb->prepare("(LOWER(TRIM(COALESCE(external_platform, ''))) IN ({$placeholders}) OR (TRIM(COALESCE(external_platform, '')) = '' AND LOWER(TRIM(source)) IN ({$placeholders})))", array_merge($aliases, $aliases));
        }
        if ($source === 'direct') {
            return "(LOWER(TRIM(source)) IN ('direct', 'admin') AND TRIM(COALESCE(external_platform, '')) = '')";
        }
        return $wpdb->prepare('source = %s', $source);
    }
    
    public function column_customer($item) {
        $edit_url = admin_url('admin.php?page=domilocus-bookings&action=edit&booking_id=' . $item->id);
        $delete_url = wp_nonce_url(
            admin_url('admin.php?page=domilocus-bookings&action=delete&booking_id=' . $item->id),
            'delete_booking_' . $item->id
        );
        
        $actions = array(
            'edit' => sprintf('<a href="%s">%s</a>', $edit_url, __('Edit', 'domilocus')),
            'delete' => sprintf('<a href="%s" onclick="return confirm(\'%s\')">%s</a>', 
                $delete_url, 
                __('Sei sicuro?', 'domilocus'),
                __('Delete', 'domilocus')
            )
        );
        
        return sprintf(
            '<strong><a href="%s">%s</a></strong><br>%s%s<br>%s',
            $edit_url,
            esc_html($item->customer_name),
            esc_html($item->customer_email),
            $item->customer_phone ? '<br><small>' . esc_html($item->customer_phone) . '</small>' : '',
            $this->row_actions($actions)
        );
    }
    
    public function column_apartment($item) {
        $apartment = get_post($item->apartment_id);
        if ($apartment) {
            return sprintf('<a href="%s">%s</a>', 
                get_edit_post_link($apartment->ID),
                esc_html($apartment->post_title)
            );
        }
        return __('N/A', 'domilocus');
    }
    
    public function column_dates($item) {
        $check_in = date_i18n(get_option('date_format'), strtotime($item->check_in));
        $check_out = date_i18n(get_option('date_format'), strtotime($item->check_out));
        
        $nights = (new DateTime($item->check_in))->diff(new DateTime($item->check_out))->days;
        
        $stay_status = '';
        $today = new DateTimeImmutable(current_time('Y-m-d'), wp_timezone());
        $arrival = new DateTimeImmutable($item->check_in, wp_timezone());
        $departure = new DateTimeImmutable($item->check_out, wp_timezone());
        if (!in_array($item->status, array('cancelled', 'rejected', 'expired', 'no_show'), true)) {
            if ($departure == $today) {
                $stay_status = __('Check-out oggi', 'domilocus');
            } elseif ($arrival <= $today && $departure > $today) {
                $remaining = $today->diff($departure)->days;
                /* translators: %d: number of days remaining until check-out. */
                $stay_status = sprintf(_n('Manca %d giorno al check-out', 'Mancano %d giorni al check-out', $remaining, 'domilocus'), $remaining);
                if ($arrival == $today) {
                    $stay_status = __('Check-in oggi', 'domilocus') . ' · ' . $stay_status;
                }
            }
        }

        return sprintf(
            '<strong>%s</strong> → <strong>%s</strong><br><small>%d %s</small>',
            esc_html($check_in),
            esc_html($check_out),
            $nights,
            _n('notte', 'notti', $nights, 'domilocus')
        ) . ($stay_status !== '' ? '<br><small>' . esc_html($stay_status) . '</small>' : '');
    }
    
    public function column_amount($item) {
        return wp_kses_post(Domilocus_Settings::format_price($item->total_amount));
    }
    
    public function column_status($item) {
        $colors = array(
            'pending' => '#f0ad4e',
            'confirmed' => '#5cb85c',
            'pending-payment' => '#ff9800',
            'cancelled' => '#d9534f',
            'completed' => '#5bc0de',
            'no_show' => '#7c3aed'
        );

        $labels = array(
            'pending' => __('Pending', 'domilocus'),
            'confirmed' => __('Confirmed', 'domilocus'),
            'pending-payment' => __('In attesa integrazione', 'domilocus'),
            'cancelled' => __('Cancelled', 'domilocus'),
            'completed' => __('Completed', 'domilocus'),
            'no_show' => __('Non presentato', 'domilocus')
        );

        $color = $colors[$item->status] ?? '#999';
        $label = $labels[$item->status] ?? ucfirst($item->status);

        $is_past    = strtotime($item->check_out) < current_time('timestamp');
        $is_settled = in_array($item->status, array('confirmed', 'completed'), true)
                      && $item->payment_status === 'paid';
        $is_closed  = in_array($item->status, array('cancelled', 'rejected', 'expired', 'no_show'), true);

        $badge = '';
        if ($is_past && !$is_closed) {
            if ($is_settled) {
                $badge = ' <span title="' . esc_attr__('Pronta per archivio', 'domilocus') . '" style="font-size:13px;">✅</span>';
            } else {
                $badge = ' <span title="' . esc_attr__('Da completare', 'domilocus') . '" style="font-size:13px;">⚠️</span>';
            }
        }

        return sprintf(
            '<span style="color: %s; font-weight: bold;">%s</span>%s',
            $color,
            $label,
            $badge
        );
    }
    
    public function column_payment($item) {
        $colors = array(
            'pending' => '#f0ad4e',
            'paid' => '#5cb85c',
            'partial' => '#ff9800',
            'failed' => '#d9534f',
            'refunded' => '#5bc0de'
        );
        
        $labels = array(
            'pending' => __('Pending', 'domilocus'),
            'paid' => __('Pagato', 'domilocus'),
            'partial' => __('Parziale', 'domilocus'),
            'failed' => __('Fallito', 'domilocus'),
            'refunded' => __('Rimborsato', 'domilocus')
        );
        
        $color = $colors[$item->payment_status] ?? '#999';
        $label = $labels[$item->payment_status] ?? ucfirst($item->payment_status);
        
        $difference_due = 0.0;
        if (function_exists('domilocus_get_booking_meta')) {
            $difference_due = (float) domilocus_get_booking_meta((int) $item->id, '_domilocus_additional_payment_due', true);
            if ($difference_due <= 0) {
                $difference_due = (float) domilocus_get_booking_meta((int) $item->id, '_domilocus_last_modification_difference_due', true);
            }
        }

        $difference_html = '';
        if ($difference_due > 0) {
            $difference_html = '<br><small style="color:#b45309;font-weight:600;">' . sprintf(
                /* translators: %s: formatted price amount for the additional payment due after a booking modification */
                esc_html__('Integrazione: %s', 'domilocus'),
                wp_strip_all_tags(Domilocus_Settings::format_price($difference_due))
            ) . '</small>';
        }

        return sprintf(
            '<span style="color: %s; font-weight: bold;">%s</span><br><small>%s</small>%s',
            $color,
            $label,
            $item->payment_method ? esc_html(ucfirst($item->payment_method)) : '',
            $difference_html
        );
    }
    
    public function column_created($item) {
        return esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item->created_at)));
    }
    
    public function prepare_items() {
        global $wpdb;
        
        $per_page = 20;
        $current_page = $this->get_pagenum();
        
        $columns = $this->get_columns();
        $hidden = array();
        $sortable = $this->get_sortable_columns();
        
        $this->_column_headers = array($columns, $hidden, $sortable);
        
        // Ordinamento
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $orderby = !empty($_GET['orderby']) ? sanitize_sql_orderby(wp_unslash($_GET['orderby'])) : 'id';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $order = !empty($_GET['order']) ? strtoupper(sanitize_text_field(wp_unslash($_GET['order']))) : 'DESC';
        
        if (!in_array($order, array('ASC', 'DESC'))) {
            $order = 'DESC';
        }

        $valid_columns = array('id', 'customer_name', 'check_in', 'total_amount', 'status', 'created_at');
        if (!in_array($orderby, $valid_columns)) {
            $orderby = 'id';
        }
        
        // Filtri
        $where = array('1=1');

        // Vista: attive (default) | archivio | da_completare | tutte
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $view = !empty($_GET['view']) ? sanitize_text_field(wp_unslash($_GET['view'])) : 'active';
        if ( 'archive' === $view ) {
            $where[] = 'check_out < CURDATE()';
        } elseif ( 'da_completare' === $view ) {
            // Prenotazioni passate non chiuse e non ancora risolte (non pagate o non confermate)
            $where[] = 'check_out < CURDATE()';
            $where[] = "status NOT IN ('cancelled', 'rejected', 'expired', 'no_show')";
            $where[] = "NOT (status IN ('confirmed', 'completed') AND payment_status = 'paid')";
        } elseif ( 'all' !== $view ) { // default: active
            $where[] = 'check_out >= CURDATE()';
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!empty($_GET['s'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $raw_search = sanitize_text_field(wp_unslash($_GET['s']));
            $search = '%' . $wpdb->esc_like($raw_search) . '%';
            if (is_numeric($raw_search)) {
                $where[] = $wpdb->prepare(
                    '(customer_name LIKE %s OR customer_email LIKE %s OR customer_phone LIKE %s OR source LIKE %s OR external_platform LIKE %s OR platform_booking_code LIKE %s OR id = %d)',
                    $search,
                    $search,
                    $search,
                    $search,
                    $search,
                    $search,
                    (int) $raw_search
                );
            } else {
                $where[] = $wpdb->prepare(
                    '(customer_name LIKE %s OR customer_email LIKE %s OR customer_phone LIKE %s OR source LIKE %s OR external_platform LIKE %s OR platform_booking_code LIKE %s)',
                    $search,
                    $search,
                    $search,
                    $search,
                    $search,
                    $search
                );
            }
        }
        
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!empty($_GET['status'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $where[] = $wpdb->prepare('status = %s', sanitize_text_field(wp_unslash($_GET['status'])));
        }
        
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!empty($_GET['apartment_id'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $where[] = $wpdb->prepare('apartment_id = %d', intval(wp_unslash($_GET['apartment_id'])));
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!empty($_GET['source'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $where[] = self::source_filter_sql(strtolower(trim(sanitize_text_field(wp_unslash($_GET['source'])))));
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!empty($_GET['checkin_from'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $checkin_from = sanitize_text_field(wp_unslash($_GET['checkin_from']));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkin_from)) {
                $where[] = $wpdb->prepare('check_in >= %s', $checkin_from);
            }
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!empty($_GET['checkin_to'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $checkin_to = sanitize_text_field(wp_unslash($_GET['checkin_to']));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkin_to)) {
                $where[] = $wpdb->prepare('check_in <= %s', $checkin_to);
            }
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['min_amount']) && $_GET['min_amount'] !== '') {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $where[] = $wpdb->prepare('total_amount >= %f', (float) sanitize_text_field(wp_unslash($_GET['min_amount'])));
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['max_amount']) && $_GET['max_amount'] !== '') {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $where[] = $wpdb->prepare('total_amount <= %f', (float) sanitize_text_field(wp_unslash($_GET['max_amount'])));
        }
        
        $where_sql = implode(' AND ', $where);
        
        // Total items
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $total_items = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}domilocus_bookings WHERE $where_sql");
        
        // Query items
        $offset = ($current_page - 1) * $per_page;
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $this->items = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}domilocus_bookings 
             WHERE $where_sql 
             ORDER BY $orderby $order 
             LIMIT $per_page OFFSET $offset"
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
        
        $this->set_pagination_args(array(
            'total_items' => $total_items,
            'per_page' => $per_page,
            'total_pages' => ceil($total_items / $per_page)
        ));
    }
    
    public function get_bulk_actions() {
        return array(
            'delete' => __('Delete', 'domilocus')
        );
    }

    protected function extra_tablenav($which) {
        if ('top' !== $which) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $source = isset($_GET['source']) ? sanitize_text_field(wp_unslash($_GET['source'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $checkin_from = isset($_GET['checkin_from']) ? sanitize_text_field(wp_unslash($_GET['checkin_from'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $checkin_to = isset($_GET['checkin_to']) ? sanitize_text_field(wp_unslash($_GET['checkin_to'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $min_amount = isset($_GET['min_amount']) ? sanitize_text_field(wp_unslash($_GET['min_amount'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $max_amount = isset($_GET['max_amount']) ? sanitize_text_field(wp_unslash($_GET['max_amount'])) : '';
        ?>
        <div class="alignleft actions" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <select name="source">
                <option value=""><?php esc_html_e('Tutte le fonti', 'domilocus'); ?></option>
                <option value="direct" <?php selected($source, 'direct'); ?>><?php esc_html_e('Dirette', 'domilocus'); ?></option>
                <option value="booking" <?php selected($source, 'booking'); ?>><?php esc_html_e('Booking', 'domilocus'); ?></option>
                <option value="airbnb" <?php selected($source, 'airbnb'); ?>><?php esc_html_e('Airbnb', 'domilocus'); ?></option>
                <option value="vrbo" <?php selected($source, 'vrbo'); ?>><?php esc_html_e('VRBO', 'domilocus'); ?></option>
                <option value="expedia" <?php selected($source, 'expedia'); ?>><?php esc_html_e('Expedia', 'domilocus'); ?></option>
                <option value="ical_import" <?php selected($source, 'ical_import'); ?>><?php esc_html_e('Calendario ICS', 'domilocus'); ?></option>
                <option value="app_guest" <?php selected($source, 'app_guest'); ?>><?php esc_html_e('App Ospite', 'domilocus'); ?></option>
            </select>
            <input type="date" name="checkin_from" value="<?php echo esc_attr($checkin_from); ?>" placeholder="<?php esc_attr_e('Check-in da', 'domilocus'); ?>" />
            <input type="date" name="checkin_to" value="<?php echo esc_attr($checkin_to); ?>" placeholder="<?php esc_attr_e('Check-in a', 'domilocus'); ?>" />
            <input type="number" step="0.01" min="0" name="min_amount" value="<?php echo esc_attr($min_amount); ?>" placeholder="<?php esc_attr_e('Importo min', 'domilocus'); ?>" style="width:120px;" />
            <input type="number" step="0.01" min="0" name="max_amount" value="<?php echo esc_attr($max_amount); ?>" placeholder="<?php esc_attr_e('Importo max', 'domilocus'); ?>" style="width:120px;" />
            <?php submit_button(__('Filtra', 'domilocus'), 'button', 'filter_action', false); ?>
        </div>
        <?php
    }
    
    protected function get_views() {
        global $wpdb;

        $links = array();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $current_view = !empty($_GET['view']) ? sanitize_text_field(wp_unslash($_GET['view'])) : 'active';

        // Cambiando vista si conserva l'ordinamento scelto: chi ordina per
        // data e poi passa a "Tutte" per vedere anche il passato si ritrovava
        // altrimenti l'elenco di nuovo ordinato per ID.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $keep = array();
        if (!empty($_GET['orderby'])) {
            $keep['orderby'] = sanitize_key(wp_unslash($_GET['orderby']));
        }
        if (!empty($_GET['order'])) {
            $keep['order'] = sanitize_key(wp_unslash($_GET['order']));
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $view_url = static function ($view) use ($keep) {
            return add_query_arg(
                array_merge(array('page' => 'domilocus-bookings', 'view' => $view), $keep),
                admin_url('admin.php')
            );
        };

        // Attive (check_out >= oggi)
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $count_active = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}domilocus_bookings WHERE check_out >= CURDATE()");
        $links['active'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            $view_url('active'),
            'active' === $current_view ? 'current' : '',
            __('Attive', 'domilocus'),
            $count_active
        );

        // Archivio (check_out < oggi)
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $count_archive = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}domilocus_bookings WHERE check_out < CURDATE()");
        $links['archive'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            $view_url('archive'),
            'archive' === $current_view ? 'current' : '',
            __('Archivio', 'domilocus'),
            $count_archive
        );

        // Da completare (passate, non chiuse, non pagate/confermate)
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $count_incomplete = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}domilocus_bookings
             WHERE check_out < CURDATE()
               AND status NOT IN ('cancelled','rejected','expired','no_show')
               AND NOT (status IN ('confirmed','completed') AND payment_status = 'paid')"
        );
        $links['da_completare'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            $view_url('da_completare'),
            'da_completare' === $current_view ? 'current' : '',
            __('⚠️ Da completare', 'domilocus'),
            $count_incomplete
        );

        // Tutte
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $count_all = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}domilocus_bookings");
        $links['all'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            $view_url('all'),
            'all' === $current_view ? 'current' : '',
            __('Tutte', 'domilocus'),
            $count_all
        );

        return $links;
    }
}


