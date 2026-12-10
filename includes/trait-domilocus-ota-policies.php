<?php
if (!defined('ABSPATH')) { exit; }

/** Structured settings are drafting aids; the reviewed booking text is authoritative. */
trait Domilocus_OTA_Policies {
    public static function policy_fields() {
        return array(
            'cancel_mode'=>array('booking.com direct', 'Cancellazione gratuita', array(''=>'Da configurare','free'=>'Sì, fino alla scadenza','nonref'=>'No, penale dalla prenotazione')),
            'cancel_days'=>array('booking.com direct', 'Giorni prima dell’arrivo (0–60)', 'number'),
            'cancel_time'=>array('booking.com direct', 'Orario limite locale', 'time'),
            'penalty'=>array('booking.com direct', 'Penale di cancellazione', array(''=>'Da configurare','100'=>'100% del soggiorno','50'=>'50% del soggiorno','first'=>'Prima notte')),
            'noshow'=>array('booking.com direct', 'Mancata presentazione', array(''=>'Da configurare','100'=>'100% del soggiorno','50'=>'50% del soggiorno','first'=>'Prima notte','same'=>'Come la cancellazione')),
            'air_short'=>array('airbnb', 'Soggiorni inferiori a 28 notti', array(''=>'Da configurare','Flessibili'=>'Flessibili','Moderati'=>'Moderati','Limitati'=>'Limitati','Semirigidi'=>'Semirigidi')),
            'air_long'=>array('airbnb', 'Soggiorni da 28 notti', array(''=>'Da configurare','Rigidi per soggiorni a lungo termine'=>'Rigidi','Semirigidi per soggiorni a lungo termine'=>'Semirigidi')),
            'air_nonref'=>array('airbnb', 'Offerta non rimborsabile disponibile', array(''=>'Da configurare','no'=>'No','yes'=>'Sì, alternativa scelta dall’ospite')),
            'air_scope'=>array('airbnb', 'Questo piano contiene le condizioni per', array(''=>'Da configurare','short'=>'Soggiorno breve — tariffa standard','long'=>'Soggiorno da 28 notti','nonref'=>'Soggiorno breve — opzione non rimborsabile')),
            'vrbo_policy'=>array('vrbo', 'Politica di cancellazione', array(''=>'Da configurare','1'=>'Il giorno prima — 1 giorno','5'=>'Molto flessibile — 5 giorni','14'=>'Flessibile — 14 giorni','30'=>'Moderata — 30 giorni','60'=>'Rigida — 60 giorni','strict60'=>'Non flessibile — 60 giorni','none'=>'Nessun rimborso')),
            'damage_mode'=>array('*', 'Gestione danni / cauzione', array(''=>'Da verificare','booking'=>'Programma danni Booking','airbnb'=>'Airbnb — Centro Soluzioni / AirCover','vrbo'=>'Vrbo — carta registrata','deposit'=>'Cauzione incassata dal gestore','none'=>'Nessuna cauzione')),
            'damage_limit'=>array('*', 'Limite danni o cauzione (EUR)', 'number'),
            'payout'=>array('booking.com', 'Accredito al gestore (solo promemoria)', array(''=>'Da verificare','next_thursday'=>'Giovedì della settimana successiva al check-out')),
            'rules_mode'=>array('*', 'Regolamento da proporre', array('override'=>'Testo specifico del canale','common'=>'Regole comuni dell’immobile')),
        );
    }

    private static function policy_controls($i, $p) {
        echo '<div class="dl-ota-grid dl-policy-controls">';
        foreach (self::policy_fields() as $key=>$field) {
            $value = (string) ($p[$key] ?? ($key === 'rules_mode' ? 'override' : ''));
            echo '<label data-portals="' . esc_attr($field[0]) . '">' . esc_html($field[1]);
            $name = 'dl_plans[' . $i . '][' . $key . ']';
            if (is_array($field[2])) {
                echo '<select data-policy="' . esc_attr($key) . '" name="' . esc_attr($name) . '">';
                foreach ($field[2] as $v=>$label) { echo '<option value="' . esc_attr($v) . '" ' . ($value === (string) $v ? 'selected' : '') . '>' . esc_html($label) . '</option>'; }
                echo '</select>';
            } else {
                echo '<input data-policy="' . esc_attr($key) . '" type="' . esc_attr($field[2]) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" ' . ($field[2] === 'number' ? 'min="0" step="' . ($key === 'cancel_days' ? '1" max="60' : '0.01') . '"' : '') . '>';
            }
            echo '</label>';
        }
        echo '</div><p><button type="button" class="button dl-build-policy">Prepara testi dalle impostazioni</button></p><p class="description dl-policy-status" role="status">Controlla i testi con la conferma del portale. Per Airbnb riporta integralmente condizioni, eccezioni e opzione effettivamente prenotata.</p>';
    }

    private static function clean_policy($p) {
        $out = array();
        foreach (self::policy_fields() as $key=>$field) {
            $v = is_scalar($p[$key] ?? '') ? (string) ($p[$key] ?? '') : '';
            if (is_array($field[2])) { $out[$key] = array_key_exists($v, $field[2]) ? $v : ''; }
            elseif ($field[2] === 'time') { $out[$key] = preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $v) ? $v : ''; }
            else { $out[$key] = is_numeric($v) && (float) $v >= 0 && ($key !== 'cancel_days' || ((float)$v <= 60 && (float)$v === (float)(int)$v)) ? $v : ''; }
        }
        return $out;
    }
}
