=== Domilocus ===
Contributors: consulinfolm
Tags: booking, reservations, vacation-rentals, property-management, calendar
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Complete booking and property management solution for vacation rentals, apartments, and accommodations with backend administration.

== Description ==

Domilocus is a comprehensive booking management system designed for vacation rentals, apartments, and property managers. Manage your properties, bookings, calendar, and pricing all from your WordPress dashboard.

= Free Features =

* **Property Management** - Add and manage unlimited apartments/properties with photo galleries (backend)
* **Booking Management** - Accept and manage bookings manually from your WordPress dashboard
* **Visual Calendar** - See availability and bookings at a glance in admin area
* **Email Notifications** - Basic booking confirmation emails
* **Multi-language** - Available in Italian, English, German, French, Spanish
* **Customizable** - Settings for check-in/out times, minimum stays, guest limits
* **Backend Administration** - Complete admin interface for property and booking management

**Note:** The free version provides backend management only. Frontend features (property display, booking forms, payments) require Premium add-ons.

= Premium Add-ons =

Extend Domilocus with powerful premium add-ons available at [domilocus.consulinfo.it](https://domilocus.consulinfo.it/premium):

**Starter Plan (€19/month)**
* Online booking forms for guests
* Automated pricing rules (seasons, weekends, discounts)
* Email automation
* Basic statistics (occupancy, revenue)
* Online payment gateways (Stripe, PayPal)

**Professional Plan (€39/month)**
* Everything in Starter, plus:
* Advanced tariff system (flexible pricing based on stay duration and booking advance)
* Dynamic pricing (automatic price optimization)
* iCal synchronization (Airbnb, Booking.com integration)
* Event-based pricing (automatic adjustments for local events)
* Advanced statistics and reports

**Premium Plan (€69/month)**
* Everything in Professional, plus:
* Multiple payment gateways
* Advanced API access
* White label (remove branding)
* Detailed export reports
* Priority support

Premium add-ons are installed separately and extend the free version with additional functionality.

= Perfect For =

* Vacation rental owners
* Property managers
* Bed & breakfasts
* Apartment rentals
* Holiday homes
* Short-term rentals
* Guest houses

== External Services ==

The guest guide includes optional links to external map services. No map is embedded and no location request is made until a guest clicks a map link.

* **Google Maps and Apple Maps (guest directions)**
    * Used to open directions to the apartment when the guest clicks "Indicazioni stradali".
    * Data sent on click: apartment destination (coordinates or address), plus standard browser connection data. The map provider handles any request for the guest's current location; Domilocus does not collect it.
    * Google: [Terms](https://maps.google.com/help/terms_maps/) | [Privacy](https://policies.google.com/privacy)
    * Apple: [Terms](https://www.apple.com/legal/internet-services/maps/terms-en.html) | [Privacy](https://www.apple.com/legal/privacy/data/en/apple-maps/)

* **Domilocus license service**
    * Used when activating or checking a paid addon license.
    * Data sent: the license key and site domain, to the configured Domilocus license server at domilocus.consulinfo.it.
    * Service website: https://domilocus.consulinfo.it/

Premium add-ons (sold separately) may connect to third-party services to provide specific functionalities:

* **Google Maps** (Premium Add-on)
    * Used to display apartment locations on maps.
    * Data sent: IP address (to Google servers when map loads).
    * [Terms of Service](https://cloud.google.com/maps-platform/terms/) | [Privacy Policy](https://policies.google.com/privacy)

* **Stripe** (Premium Add-on)
    * Used for processing credit card payments.
    * Data sent: Payment details, customer information.
    * [Terms of Service](https://stripe.com/legal) | [Privacy Policy](https://stripe.com/privacy)

* **PayPal** (Premium Add-on)
    * Used for processing payments.
    * Data sent: Payment details, customer information.
    * [Terms of Service](https://www.paypal.com/us/webapps/mpp/ua/useragreement-full) | [Privacy Policy](https://www.paypal.com/us/webapps/mpp/ua/privacy-full)

== Installation ==

1. Upload the `domilocus` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Domilocus > Settings to configure your preferences
4. Add your first property under Domilocus > Apartments

**For Premium Features:**
Purchase and install add-on plugins from [domilocus.consulinfo.it](https://domilocus.consulinfo.it/premium)

== Frequently Asked Questions ==

= Is this plugin completely free? =

Yes! The FREE version provides complete **backend management** for unlimited properties and bookings. You can manage everything from the WordPress admin panel. Frontend features (booking forms, property displays, payments) require add-on plugins starting at €19/month.

= What's included in the FREE version? =

**FREE Features (Backend Only):**
- ✅ Unlimited apartments/properties management
- ✅ Manual booking management (admin panel)
- ✅ Backend calendar views
- ✅ Customer data management
- ✅ Basic settings and configuration
- ❌ NO frontend booking forms
- ❌ NO public property displays
- ❌ NO automated emails
- ❌ NO payment processing

= What do I get with the Starter Add-on (€19/month)? =

**Starter Add-on includes:**
- ✅ All FREE features
- ✅ Frontend property displays (`[domilocus_apartments]` shortcode)
- ✅ Public booking calendar
- ✅ Online booking forms for guests
- ✅ Automated email notifications
- ✅ Availability checking
- ✅ Price calculation

= What's included in Professional Add-on (€39/month)? =

**Professional Add-on includes:**
- ✅ All Starter features
- ✅ Advanced dynamic pricing rules
- ✅ iCal synchronization (Airbnb, Booking.com)
- ✅ Online payment processing (Stripe, PayPal)
- ✅ Advanced statistics and reports
- ✅ Revenue analytics

= What's in the Premium Add-on (€69/month)? =

**Premium Add-on includes:**
- ✅ All Professional features
- ✅ Custom events management
- ✅ Ultra-advanced tariff rules
- ✅ Multiple payment gateways (Klarna, Apple Pay, Google Pay)
- ✅ Priority support

= Can I accept online bookings with the free version? =

No. The FREE version only includes **backend management**. Online booking forms for website visitors require the **Starter add-on** (€19/month) or higher.

= Can I accept payments? =

Online payment processing (Stripe, PayPal) requires the **Professional add-on** (€39/month) or higher. The FREE version allows you to manually track offline payments (bank transfer, cash).

= Can I sync with Airbnb or Booking.com? =

iCal synchronization with external platforms is available in the **Professional add-on** (€39/month) or higher.

= How do I display properties on my site? =

Frontend property displays require the **Starter add-on** or higher. With Starter, you can use shortcodes like `[domilocus_apartments]` to show all properties or `[domilocus_apartment id="123"]` for a specific property.

= Is it translation ready? =

Yes! The plugin includes translations for Italian, English, German, French, and Spanish. You can also add your own translations.

= Where can I get premium add-ons? =

Premium add-ons are available at [domilocus.consulinfo.it](https://domilocus.consulinfo.it/premium)

== Screenshots ==

1. Dashboard overview with booking statistics
2. Property management screen
3. Booking calendar view
4. Booking details and customer information
5. Settings panel
6. Frontend booking form

== Upgrade Notice ==

= 1.5.40 =
Update with Starter 1.6.39 and Premium 1.2.25 when installed. Guest app accounts now require email verification and explicit booking proof. POST-only booking lookup. Expired guest links can be requested again by delivery to the saved booking email.

= 1.5.39 =
Security update: old guest and receipt links are revoked. Update Starter to 1.6.38, Premium to 1.2.24 and DomiCheck to 1.0.101 together when installed. Reissue guest links and update external apps to use booking tokens.

== Changelog ==

= 1.6 =
* Revised booking editor with missing-field navigation, property-specific OTA settings and Booking extension import for existing calendar stays.

= 1.5.42-rc18 =
* Associazione della prenotazione Booking al soggiorno da calendario.

= 1.5.42-rc17 =
* Evidenziazione dei dati mancanti e importazione parziale.

= 1.5.42-rc16 =
* Scheda prenotazione e collegamento con i calendari OTA.

= 1.5.42-rc15 =
* Riconoscimento della provenienza OTA.

= 1.5.42-rc14 =
* Numero di prenotazione OTA nella scheda.

= 1.5.42-rc13 =
* Regole della casa tramite QR.

= 1.5.42-rc12 =
* Catalogo tariffe per prenotazioni manuali.

= 1.5.42-rc11 =
* Numerazione delle pagine del contratto.

= 1.5.42-rc10 =
* Impaginazione del contratto.

= 1.5.42-rc9 =
* Danni nelle prenotazioni dirette.

= 1.5.42-rc8 =
* Recupero del CIN nelle prenotazioni.

= 1.5.42-rc7 =
* Evidenze della procedura di check-in e firma.

= 1.5.42-rc6 =
* Versione documentata negli archivi; dettagli delle modifiche non disponibili.

= 1.5.42-rc5 =
* Authenticated Booking browser-extension import with explicit property selection, duplicate checks and atomic booking/calendar creation.

= 1.5.42-rc4 =
* Per-channel cancellation and damage settings for Booking, Airbnb, Vrbo and direct bookings, with explicit reviewed booking copies.
* Reuse property house rules or maintain a channel-specific text; Vrbo card-on-file draft defaults to EUR 500 for newly added plans.
* Geometry-aware Italian Booking PDF import with separate accommodation amount, occupancy and tax notes; no inferred payment or anonymized values.
* Optional next-week Thursday payout reminder, separate from guest payment.

= 1.5.42-rc3 =
* Compact OTA forms: single-line names and codes, grouped conditions, collapsible property plans and prominent PDF import.
* Fix PDF module loading on hosts that serve .mjs files as plain text; use .js filenames with explicit worker URL.
* Preview: move OTA contract conditions and PDF import into the main booking column, after booking details.

= 1.5.42-rc2 =
* Fix PDF module loading on hosts that serve .mjs files as plain text; use .js filenames with explicit worker URL.
* Preview: move OTA contract conditions and PDF import into the main booking column, after booking details.

= 1.5.42-rc1 =
* Preview: move OTA contract conditions and PDF import into the main booking column, after booking details.

= 1.5.41 =
* Added: OTA rate plans per property, booking-specific conditions and personal signer email.
* Added: review-first booking import from pasted text or a text PDF, processed locally in the browser.
* Fixed: OTA bookings can be saved without a portal email; landlord identity uses existing general options.
* Integration: update Starter to 1.6.40, Premium to 1.2.38 and Simple eSign to 1.1.7 for the unified document and OTP flow.
* Validation: automated regression and PHP checks passed; full live check-in and email delivery still require testing.

= 1.5.40 =
* Add mailbox-only recovery of expired or legacy guest links, with rate limits and no credentials in recovery responses.
* Add recovery forms to invalid guest links and a reusable domilocus_guest_access_recovery shortcode.
* Expose existing credentials to trusted callers without minting credentials while formatting bookings.
* Prevent caching of guest account and authentication responses.

= 1.5.39 =
* Security: replace predictable booking and receipt links with expiring credentials backed by a random per-booking secret.
* Reject legacy MD5 keys across booking management and receipts; provide an administrator action to revoke current guest links and push registration.
* Shared guest authentication for compatible Starter, Premium and DomiCheck updates.

= 1.5.38 =
* Security: generate 128-bit random booking access codes and expand access_code storage to 64 characters.
* Report access-code persistence errors instead of returning an unsaved code.

= 1.5.37 =
* Read tourist tax from the tax administration record, preserving manual exemptions and falling back to pricing for imports without tax meta.
* Reuse the resolved tax in OTA splits and prevent the print toolbar from covering the preview confirmation.


= 1.5.36 =
* OTA totals include tourist tax: show the stay amount excluding tax and the separate tax row without adding tax twice.
* Identify Airbnb as tax collector; other OTA tourist tax is collected at the property.


= 1.5.35 =
* Documents are optional: preview does not allocate a number; issuance requires explicit confirmation.
* Separate yearly RIEP and RIC number series; existing numbers are retained.
* OTA issuance starts on checkout day; direct receipts require full payment and check-in day or later.
* Tourist tax is shown separately in OTA summaries, including zero amounts.


= 1.5.34 =
* Simplified OTA booking summaries: no stamp duty box, signature, payout forecasts or payment declarations.
* Removed statutory references from printed documents; direct bookings retain receipt format.


= 1.5.33 =
* Fixed: receipt billing form is available independently of document check-in.
* Added: separate receipt holder and company billing details stored with each booking and visible in the admin receipt box.
* Fixed: fiscal identification is included in browser print output.
* Added: OTA payout guidance and separate tourist tax handling for Airbnb and other channels.

= 1.5.32 =
* Added European Portuguese translations.

= 1.5.31 =
* Fixed: OTA source filters use the external platform field for calendar imports and legacy source values when no platform is set.
* Added: booking origin column and VRBO, Expedia and ICS filter choices.

= 1.5.30 =
* Fixed: no-show bookings are closed and excluded from the outstanding bookings view and count, with an explicit status label.

= 1.5.29 =
* Added a waste and recycling section to the apartment guest guide, with a dedicated line icon and visual editor.
* Included section labels in English, French, Spanish and German.

= 1.5.28 =
* Compatibility: tested with WordPress 7.1.3 (functional verification by the site owner).
* Fixed: general booking saves notify add-ons so the tourist tax can be saved and recalculated after changing guests or dates.

= 1.5.27 =
* Added: booking dates show today's arrivals and departures, plus days remaining until check-out for active stays.

= 1.5.26 =
* Fixed: apartment guide editors initialize in visible sections so saved content displays correctly in Visual mode. Sections can still be collapsed manually.

= 1.5.25 =
* Added: integration point for saved apartment guide translations provided by Starter. Map directions continue to use the original apartment location.

= 1.5.24 =
* Improved: guest receipt screens and printable documents use translatable labels, messages and document language attributes.
* Added: bundled translations for standard guest receipt and stay guide text in English, French, Spanish and German.
* Fixed: missing translator comments for booking IDs and receipt issue dates reported by Plugin Check.

= 1.5.23 =
* Added: apartment check-in window end time, used by the Premium arrival message preview.

= 1.5.22 =
* Added integration point for booking-specific guest guide content from addons.
* Added responsive event cards, expandable event lists and guide search support.
* Event selection requires Domilocus Professional 1.0.24 or later.

= 1.5.21 =
* Added: guida al soggiorno configurabile per appartamento, con benvenuto, Wi-Fi, regole, posizione, trasporti, eventi, contatti, negozi, manuali e oggetti utili.
* Added: editor visuale per i contenuti della guida, ricerca rapida, copia password Wi-Fi e indicazioni stradali con Apple Maps o Google Maps.
* Improved: icone vettoriali uniformi, sezioni espandibili con selezione evidenziata e apertura esclusiva, layout desktop piu ampio e tabelle scorrevoli su mobile.
* Fixed: escaping delle icone, sanitizzazione dei contenuti, verifica nonce degli orari speciali e validazione dei file di importazione.
* Fixed: query di importazione e normalizzazione dei codici, gestione URL e date e commenti per le traduzioni.
* Changed: aggiornamenti del plugin gratuito affidati esclusivamente al sistema nativo di WordPress.org.
* Tested: WordPress 7.1.1.
* Compatibility: con Domilocus Starter la visualizzazione della guida richiede la versione aggiornata dell'addon che conserva le sezioni aggiuntive nel riepilogo.


= 1.5.20 =
* Fixed: **impossibile salvare una prenotazione dall'area amministrativa** ("Error saving booking"). Il campo "Codice generato", se lasciato vuoto, veniva salvato come stringa vuota anziché come valore nullo: la colonna ha un indice univoco e MySQL considera due stringhe vuote un duplicato, quindi bastava una sola prenotazione senza codice per bloccare il salvataggio di tutte le altre. Le righe già salvate così vengono corrette automaticamente all'aggiornamento.
* Fixed: uno stato prenotazione non riconosciuto faceva tornare la prenotazione a "in attesa" invece di conservare quello esistente.
* Changed: quando il salvataggio di una prenotazione fallisce viene ora mostrato anche il motivo tecnico riportato dal database, invece del solo messaggio generico.

= 1.5.19 =
* Fixed: le prenotazioni già concluse (stato "completed") non comparivano nel calendario admin (viste Mese, Settimana e Anno), lasciando vuoti i mesi passati — ora lo storico è visibile per intero, utile per confrontare lo stesso periodo di anni diversi.
* Fixed: nell'elenco Prenotazioni, l'uso della ricerca o del pulsante "Filtra" faceva perdere la vista selezionata, riportando di colpo a "Attive" (che nasconde tutto il passato) e facendo sembrare sparite le prenotazioni concluse. Vista e ordinamento vengono ora conservati.
* Fixed: cambiando vista (Attive/Archivio/Tutte) si perdeva l'ordinamento scelto: ora viene mantenuto.
* Fixed: l'importazione prenotazioni non ricostruiva le date occupate nel calendario per le prenotazioni già concluse, che risultavano quindi invisibili nel calendario del sito di destinazione pur essendo state importate correttamente.

= 1.5.18 =
* Fixed: la barra di navigazione tra le sezioni Domilocus spariva del tutto aprendo la pagina Appartamenti o una qualsiasi delle 17+ pagine degli addon (Contratti, Statistiche, Prezzi Dinamici, ecc.) — dato che il menu laterale nativo di WordPress resta volutamente nascosto, l'utente restava senza alcun modo per spostarsi da una sezione all'altra. La barra ora compare automaticamente su ogni pagina Domilocus, senza dover essere richiamata singolarmente da ciascuna pagina.
* Changed: l'elenco "Altri moduli" (17+ pagine) non è più una singola riga con barra di scorrimento orizzontale, ma è raggruppato per piano (Starter/Premium/Professional) e si dispone su più righe, sempre interamente visibile.

= 1.5.17 =
* Added: nuova pagina "Importa/Esporta" nel menu Domilocus — esporta tutte le prenotazioni (dati completi, meta collegati come tariffa/orari/tassa di soggiorno, nome dell'appartamento) in un file JSON e le importa su un altro sito Domilocus: gli appartamenti vengono abbinati per nome, i duplicati vengono saltati (importazione ripetibile senza doppioni) e il calendario/disponibilità viene ricostruito automaticamente per le notti prenotate. Non trasferisce documenti check-in né firme elettroniche, legati al sito di origine.

= 1.5.16 =
* Changed: allineamento visivo della riga filtri (appartamento/vista) e del pannello "Azioni rapide" nel calendario admin — stesso stile a riquadro, campi e pulsanti alla stessa altezza, invece di due impaginazioni diverse una sotto l'altra.

= 1.5.15 =
* Changed: restyling del calendario admin — celle più compatte (non più quadrate a piena larghezza), contenitore centrato con larghezza massima, per essere leggibile anche su schermi desktop larghi.
* Added: vista "Anno" al posto della vista "Giorno" (poco utile) — griglia compatta dei 12 mesi con conteggio giorni prenotati/liberi per mese; cliccando su un mese si passa alla vista Mese di quel mese.
* Changed: nella vista Mese, l'etichetta della piattaforma di provenienza (es. "Airbnb", "Prenotazione diretta") è ora visibile direttamente nella cella del giorno, non solo al passaggio del mouse.
* Fixed: il prezzo mostrato nel calendario admin era il prezzo base piatto dell'appartamento, senza le regole stagionali applicate invece sul modulo di prenotazione pubblico — ora, se Domilocus Starter è attivo, il calendario admin mostra la stessa tariffa realmente pubblicata.

= 1.5.14 =
* Added: il calendario admin mensile mostra ora, per ogni giorno prenotato, un'icona che distingue le prenotazioni da piattaforma (OTA) da quelle dirette dal sito, con nome ospite/piattaforma al passaggio del mouse.
* Added: cliccando su un giorno prenotato, il pannello di gestione mostra queste informazioni e un link diretto per aprire la scheda della prenotazione.

= 1.5.13 =
* Added: nuovo metodo `Domilocus_Booking::get_effective_time()` — orario check-in/check-out effettivo combinando opzione globale, override per appartamento ed eventuale eccezione per singola prenotazione (richieste particolari), impostabile dal nuovo campo opzionale nell'editor prenotazione admin.
* Fixed: il modulo di prenotazione leggeva solo l'orario globale, ignorando l'override per appartamento già esistente.

= 1.5.12 =
* Added: nuovo campo "Pagina condizioni di soggiorno" nella scheda impostazioni "Condizioni di soggiorno" — usato per collegare un link cliccabile alle condizioni dalla checkbox del modulo di prenotazione.
* Removed: le impostazioni "Pagina riepilogo prenotazione Locale/OTA" e la relativa rigenerazione automatica — erano collegate a due shortcode mai realmente registrati nel codice (scaffold incompleto, nessuna funzione perduta: la pagina di riepilogo unica esistente resta invariata e continua a funzionare per entrambi i casi).

= 1.5.11 =
* Added: nuovo campo "Codice cassetta chiavi di default" nelle impostazioni di ogni appartamento (visibile solo con Domilocus Premium attivo) — permette al Check-in Autonomo di attivarsi automaticamente per le prenotazioni dirette dal sito, senza intervento manuale dell'host per ogni singola prenotazione.

= 1.5.10 =
* Changed: "Ripara Database" (Impostazioni → Avanzate) ora svuota anche la cache oggetti persistente, se attiva (es. plugin domilocus-cache) — utile dopo modifiche dirette al database, che una cache persistente non può altrimenti rilevare.

= 1.5.9 =
* Added: nuova scheda impostazioni "Condizioni di soggiorno" — testo del regolamento con editor, numero di versione a scelta dell'host e data di pubblicazione automatica. Nuovo shortcode `[domilocus_condizioni_soggiorno]` per pubblicarlo su una pagina.
* Added: helper `domilocus_get_terms_conditions()` riusabile dagli addon per congelare la versione corrente delle condizioni al momento della prenotazione/firma, così un aggiornamento successivo del regolamento non modifica retroattivamente ciò che un ospite ha già accettato.

= 1.5.8 =
* Changed: il campo "Numero di prenotazione piattaforma" nella scheda prenotazione admin è ora modificabile a mano (prima veniva compilato solo dall'importazione iCal) — utile per le prenotazioni arrivate da un canale OTA senza quel dato.
* Changed: il "Codice Accesso APP" è ora modificabile a mano oltre che generabile automaticamente, con controllo che impedisce di assegnare per errore un codice già usato da un'altra prenotazione.
* Changed: le etichette del numero di prenotazione piattaforma (admin e lato ospite) sono state uniformate in "Numero di prenotazione %s".

= 1.5.7 =
* Fixed: il messaggio "disponibile dal piano Professional" per la raccolta dati ospite (ricevuta) non compare più lato ospite sulla pagina di conferma prenotazione — era un promemoria per l'host, non per chi prenota; resta comunque visibile nella pagina admin delle funzionalità per piano.

= 1.5.6 =
* Added: hook di estensione `domilocus_booking_confirmation_extra` in fondo alla pagina guest-facing "Conferma Prenotazione", per permettere agli addon a pagamento di inserire sezioni aggiuntive legate alla prenotazione (es. check-in autonomo).

= 1.5.5 =
* Added: possibilità di bloccare separatamente il check-in o il check-out in una data specifica dal calendario admin, senza bloccare l'intero soggiorno che attraversa quel giorno (badge dedicato nella vista mese/settimana/giorno).
* Added: hook `block_checkin`/`block_checkout` sulla tabella disponibilità, letti dagli addon a pagamento per l'enforcement lato prenotazione frontend.

= 1.5.4 =
* Feature: lista prenotazioni — nuova vista "Da completare" per prenotazioni passate non ancora risolte (non pagate o non confermate).
* Feature: lista prenotazioni — badge visivo ✅/⚠️ nella colonna stato per identificare rapidamente le prenotazioni pronte per archivio vs da gestire.
* Fix: endpoint DOMILOCUS_LICENSE_ENDPOINT aggiornato alla nuova API Laravel.

= 1.5.3 =
* Changed: validazione licenza ora usa API Laravel dedicata (https://domilocus.consulinfo.it/api/license/validate) con risposta { valid, plan, expires_at, features }.
* Changed: deattivazione licenza ora gestita localmente senza chiamate API esterne.

= 1.5.2 =
* Fixed: warning PHPCS WordPress.DB.PreparedSQL.InterpolatedNotPrepared su query con operatori e nomi colonna dinamici.
* Security: aggiunto esc_sql() su variabili interne usate in query SQL ($cutoff_op, $date_col, $bookings_table).
* Security: aggiunto sanitize_text_field() su parametri GET amount nei filtri lista prenotazioni.

= 1.5.1 =
* Fixed: data prossimo payout Booking.com mostrava il giovedì passato invece del prossimo.
* Fixed: finestra payout dashboard mostrava prenotazioni già pagate invece delle prossime.
* Added: marcatura automatica pagamenti piattaforme come "pagati" via WP-Cron giornaliero.
* Added: feature gate `platform_payout_tracking` nella definizione licenze piano Professional.

= 1.5.0 =
* Fixed: piano rilevato come "free" quando il plugin addon (Premium/Professional/Starter) è attivo ma la licenza non è ancora validata — ora il piano viene letto direttamente dal plugin addon installato.
* Improved: messaggi di upgrade più chiari con nome della funzione richiesta.

= 1.4.9 =
* Fixed: bottone "Attivo"/"Aggiorna" non compariva nei dettagli plugin — Domilocus inietta ora i propri dati direttamente nel transient update_plugins bypassando il cache persistente.

= 1.4.8 =
* Fixed: aggiornamenti automatici non rilevati con persistent object cache (Redis/Memcached) — il transient update_plugins viene ora svuotato ogni 12 ore lato admin.

= 1.4.7 =
* Improved: tracciamento payout OTA spostato al piano Professional con feature gating completo.
* Fixed: payout cutoff esclusivo per Booking.com (check-out nel giorno payout escluso dal calcolo).
* Improved: prompt di aggiornamento piano visibile agli utenti senza accesso alla funzione.

= 1.4.6 =
* Added: tracciamento payout piattaforme OTA (Booking.com, Airbnb, VRBO, Expedia) con frequenza, giorno settimana e base di calcolo configurabili.
* Added: statistiche payout piattaforme nella dashboard admin.
* Added: impostazioni pagine per ricevuta, check-in e conferma prenotazione separati per diretta/OTA.
* Added: opzioni visibilita e requisiti per ricevute e documenti ospite.
* Fixed: calcolo ricavi in dashboard ora include tutte le prenotazioni non cancellate/rifiutate (non solo quelle pagate).
* Fixed: fallback licenza Smart Check-in per utenti senza piano attivo.
* Improved: etichette interfaccia admin tradotte in italiano.

= 1.4.5 =
* Added: feature gating — documentazione check-in online riservata al piano Professional.
* Added: feature gating — Smart Check-in riservato al piano Premium.

= 1.4.4 =
* Added: selezione esplicita della fonte prenotazione nel form admin (diretta, Booking.com, Airbnb, VRBO, Expedia, App Ospite, altra piattaforma).
* Added: selezione piattaforma esterna disponibile anche per inserimenti manuali.
* Fixed: salvataggio coerente dei campi source/external_platform nelle prenotazioni create manualmente.

= 1.4.3 =
* Fixed: normalizzazione stato no-show (no_show / no-show / noshow) durante il salvataggio prenotazione.
* Fixed: sincronizzazione archivio checkout ora gestisce correttamente anche prenotazioni no-show.
* Improved: visualizzazione stato no-show nella lista prenotazioni admin.

= 1.4.2 =
* Fixed: azione di gruppo "Elimina" nella lista prenotazioni ora eseguita correttamente.
* Added: feedback in admin con conteggio prenotazioni eliminate e prenotazioni pagate saltate.

= 1.4.1 =
* Added: colonna "Pronta per archivio" nella lista prenotazioni con stato SI/NO e motivazione.
* Added: supporto operativo per evidenziare subito i dati mancanti prima dell'archiviazione.
* Fixed: allineamento della logica di idoneita archivio tra sincronizzazione automatica e interfaccia admin.

= 1.4.0 =
* Changed: le funzionalita check-in e Alloggiati Web non sono piu gestite da Domilocus e vengono demandate al plugin DomiCheck.
* Fixed: pulizia compatibilita PHPCS/WPCS per mantenere il target WordPress 6.0+ senza placeholder %i.
* Improved: menu admin e azioni legacy allineati al nuovo confine tra Domilocus e DomiCheck.

= 1.3.1 =
* Fixed: rilascio incrementale per aggiornamento WordPress.org con rilevamento update corretto.
* Improved: allineamento versione plugin header e stable tag.

= 1.3.0 =
* Added: filtri avanzati nella lista prenotazioni admin (sorgente, periodo check-in, importo min/max).
* Added: ricerca prenotazioni estesa a source, external_platform, ID numerico prenotazione.
* Added: viste "Attive" / "Archivio" / "Tutte" nella lista prenotazioni admin.
* Added: codice accesso APP per ospiti piattaforme esterne (formato DML-XXXXXX).

= 1.2.0 =
* Fixed: migrazione DB ora garantisce la creazione delle colonne customer_residence_address e customer_country anche se il transient di lock era già presente, evitando che siti aggiornati restino senza le colonne.
* Added: pulsante "Esegui migrazione DB" nel tab Avanzate delle impostazioni per forzare la creazione delle colonne mancanti senza dover disattivare il plugin.

= 1.1.9 =
* Fixed: campi Indirizzo di residenza e Nazione ospite aggiunti al form di creazione/modifica prenotazione admin (booking-form.php).
* Fixed: indirizzo e nazione ospite ora salvati nel DB anche alla creazione di una nuova prenotazione dall'admin.

= 1.1.8 =
* Fixed: Codice fiscale host e ospite ora visibili correttamente nella stampa della ricevuta (aggiunto parametro mode=print all'URL di download).
* Fixed: metodo t() riscritto con stringhe letterali per piena compatibilità PHPCS (WordPress.WP.I18n).
* Fixed: aggiunto phpcs:ignore NoCaching sulla query di aggiornamento dati ospite nel portale.
* Added: campo Codice Fiscale ospite, Indirizzo residenza e Nazione nella metabox admin prenotazione.
* Fixed: dati ospite (CF, indirizzo, nazione) ora salvati correttamente nel DB dall'admin tramite sync_booking_from_admin_post().
* Fixed: campo Codice Fiscale ospite nel form portale ora pre-compilato con il valore salvato.

= 1.1.7 =
* Fixed: CIN e CIR ora visualizzati su una sola riga nella ricevuta; i codici contenenti slash non vengono più troncati.
* Fixed: rimossa riga duplicata nella ricevuta penale no-show.
* Improved: layout stampa/PDF compresso per garantire l'output su pagina singola.

= 1.1.6 =
* Improved: logica documento fiscale — prospetto riepilogativo OTA emesso per tutte le prenotazioni da piattaforma (Booking.com, Airbnb), indipendentemente dal metodo di pagamento registrato.
* Added: riquadro marca da bollo (€ 2,00) nella ricevuta, visibile solo quando il corrispettivo lordo supera € 77,47.
* Added: nota a piè di pagina «Imposta di bollo, se dovuta, a carico dell'ospite» per corrispettivi superiori a € 77,47.
* Added: riga totale complessivo (corrispettivo lordo + tassa di soggiorno) nella sezione Dati Economici.
* Fixed: tassa di soggiorno mostrata in una sola riga con dicitura «pagata in loco».
* Fixed: testo art. 15 DPR 633/72 per penale no-show ora completo e corretto.
* Fixed: Codice Fiscale host e ospite visibili solo in modalità stampa/PDF.

= 1.1.5 =
* Fixed: data di emissione nella ricevuta non fiscale ora mostra sempre la data di check-out.

= 1.1.4 =
* Added: portale ricevuta ospite integrato nella pagina di conferma prenotazione — visualizzazione, stampa/PDF e aggiornamento dati direttamente dal link di conferma.
* Added: impostazioni locatore (indirizzo, CIN/CIR struttura) nelle impostazioni generali — la ricevuta legge questi dati dal database invece delle costanti.
* Added: box "Pagina ospite" nel pannello admin prenotazione con link diretto copiabile.
* Fixed: supporto prenotazioni OTA/iCal senza email ospite — la chiave di accesso ora funziona anche per prenotazioni importate da piattaforme (Airbnb, Booking.com, ecc.).

= 1.1.3 =
* Added: stato prenotazione "Non presentato (no-show)" nel form admin — impostare questo stato genera automaticamente la ricevuta come penale per mancato arrivo (art. 15 DPR 633/72).

= 1.1.2 =
* Added: guest fiscal code / VAT field on booking form (Codice Fiscale / P.IVA ospite), stored in bookings table.
* Added: host fiscal code / VAT setting in General tab (Codice Fiscale / P.IVA titolare), shown on non-fiscal receipts.
* Improved: non-fiscal receipt now displays guest fiscal code and host fiscal code / VAT for full Italian anagrafica fiscale compliance.

= 1.1.1 =
* Improved: non-fiscal receipt platform detection generalised to all OTA channels (Booking.com, Airbnb, VRBO, Expedia, generic OTA, iCal import) with backwards-compatible metadata.

= 1.1.0 =
* Added: non-fiscal receipt system with progressive annual numbering (e.g. 01/2026), available from admin and frontend booking confirmation.
* Added: printable receipt document with improved Italian legal wording and correct payer/receiver logic.
* Added: dedicated owner name setting for receipts, separated from email sender name.
* Improved: platform bookings (Airbnb/OTA/iCal) receipt logic now issues amount for tourist tax collection only, with clear explanatory note.
* Improved: admin navigation redesigned with horizontal tab bar and compact module grouping for better UX on full installations.
* Improved: top admin bar quick links for common actions (new booking, bookings, calendar, apartments).
* Fixed: dashboard/top-menu routing and malformed admin URL normalization to prevent "page not found"/permission edge cases.
* Fixed: security/code-quality hardening for escaping, input sanitization, nonce flow documentation, and PHPCS compatibility.

= 1.0.19 =
* Versione documentata negli archivi; dettagli delle modifiche non disponibili.

= 1.0.17 =
* Fixed: iCal sync no longer creates duplicate bookings for records imported before v1.0.16 (orphan-adopt: existing records with NULL ical_uid and matching apartment/check-in are updated instead of re-inserted).
* Added: `platform_booking_code` column to store the OTA reservation code (e.g. VRBO ID-XXXXXXX, Airbnb HMXXXXXXX) parsed from the iCal DESCRIPTION field.
* Fixed: admin booking form preserves `source`, `ical_uid`, `external_platform`, and `platform_booking_code` on save — iCal-imported bookings remain correctly identified after admin edits.
* Fixed: dynamic format array in `save_booking()` prevents silent field loss when `ical_uid` or `platform_booking_code` are conditionally included.
* Fixed: feature gate definitions corrected — `statistics_basic` now requires Starter (not Professional), `dynamic_pricing` requires Professional (not Premium), `white_label` requires Premium (not Enterprise).
* Added: `domilocus_admin_menu_icon` and `domilocus_admin_menu_title` filter hooks to allow Premium White Label add-on to replace the admin sidebar icon and title.

= 1.0.16 =
* Fixed: iCal import now stores the event UID and uses upsert deduplication — editing a booking from admin no longer causes a duplicate on the next sync.
* Added: `ical_uid` column to the bookings table (DB migration runs automatically on upgrade).
* Fixed: saving a booking from admin preserves the original `source` and `ical_uid` so iCal sync can still match the record.

= 1.0.15 =
* Fixed: Stable Tag mismatch between readme.txt and plugin header.
* Fixed: PHPCS PluginCheck.Security.DirectDB.UnescapedDBParameter warning on bookings count query.

= 1.0.14 =
* Improved: bookings list now defaults to "Attive" tab (check-out >= today), keeping the main view clean.
* Added: "Archivio" tab for past bookings (check-out < today).
* Added: "Tutte" tab to see all bookings without date filter.

= 1.0.13 =
* Added: access code system for external-platform guests (Booking.com, Airbnb, VRBO) — admin generates a DML-XXXXXX code and emails it; guests use email + code to log in via the app.
* Added: `access_code` and `external_platform` columns with automatic DB migration.
* Fixed: PHP syntax error caused by AJAX methods placed outside class scope.
* Fixed: direct DB query caching warnings (PHPCS compliance).

= 1.0.12 =
* Fixed: admin calendar availability data now consistently uses `status` instead of a legacy `available` flag across month/week/day views.
* Fixed: admin day/week views now correctly reflect booked/blocked/maintenance states and no longer mislabel pending bookings.
* Improved: iCal Professional export now includes manual blocked/maintenance periods from the availability table so external channels (e.g. Booking.com) see those days as closed.

= 1.0.11 =
* Fixed: missing translators comment for i18n placeholder in bookings list table (WPCS compliance).

= 1.0.10 =
* Added: admin visibility for booking date-change payment integrations in Bookings list.
* Added: improved status labels for pending payment integrations after booking modifications.
* Improved: compatibility with Starter add-on date modification flow while keeping core free release stable.

= 1.0.9 =
* Versione documentata negli archivi; dettagli delle modifiche non disponibili.

= 1.0.8 =
* Added: `domilocus_calculated_price` filter hook to allow pricing addons (Professional) to modify the final calculation.

= 1.0.7 =
* Updated: all documentation and support links now point to domilocus.consulinfo.it subdomain
* Updated: premium add-ons link updated to new subdomain

= 1.0.6 =
* Added: calendar view selector - choose between Month, Week, or Day view
* Added: week view showing 7-day grid with booking details
* Added: day view with complete booking information for single day
* Improved: calendar navigation now adapts to selected view (month/week/day)
* Improved: responsive design for new calendar views on mobile and tablet

= 1.0.5 =
* Fixed: resolved "Cannot modify header information" error when deleting paid bookings
* Fixed: booking form now fully translatable - all Italian hardcoded strings converted to English with proper i18n functions
* Improved: paid booking deletion now shows proper confirmation screen before proceeding
* Updated: tested and confirmed compatibility with WordPress 6.9

= 1.0.4 =
* Fixed: resolved "Cannot modify header information" error when deleting paid bookings
* Fixed: booking form now fully translatable - all Italian hardcoded strings converted to English with proper i18n functions
* Improved: paid booking deletion now shows proper confirmation screen before proceeding
* Updated: tested and confirmed compatibility with WordPress 6.9

= 1.0.4 =
* Removed: legacy onboarding banner and dismiss logic so the notice no longer persists.
* Fixed: corretti errori di parsing PHP nelle classi admin dopo la pulizia del banner.
* Fixed: aggiunto sanitizer per gli array dei metodi di pagamento per impedire salvataggi di dati corrotti.
* Improved: notifiche admin ora mostrano solo gli avvisi realmente necessari (requisiti PHP, modalità premium disattivata).

= 1.0.3 =
* Fixed: Menu translations now use WordPress standard __() functions
* Fixed: Menu items now correctly translate when WordPress language is changed
* Updated: Added missing menu translations to .po files (English and Italian)
* Added: 28 additional currencies including all major European currencies (NOK, SEK, DKK, PLN, CZK, HUF, RON, BGN, HRK, ISK, TRY, RUB, UAH and more)
* Added: Asian currencies (SGD, HKD, INR, THB, MYR, IDR, PHP, KRW)
* Added: Americas currencies (MXN, BRL, ARS)
* Added: Middle East/Africa currencies (ZAR, AED, SAR, ILS)
* Improved: Total of 38 currencies now available (was 10)
* Improved: Menu items (Dashboard, Apartments, Bookings, Settings) now follow WordPress i18n best practices

= 1.0.2 =
* Added: Addon compatibility layer for premium extensions
* Added: News ticker system for announcements
* Added: Dashboard widget for plugin updates
* Improved: Separated free and premium features
* Improved: Better upgrade prompts for premium features
* Fixed: PHP version requirement aligned across all files
* Fixed: Premium features now use filter-based activation (WordPress.org compliant)
* Note: Premium features available via separate add-on plugins from domilocus.consulinfo.it

= 1.0.1 =
* Initial bug fixes and improvements

= 1.0.0 =
* Initial public release

== Upgrade Notice ==

= 1.5.25 =
Supporto alle traduzioni salvate della guida appartamento. Aggiornare anche Starter alla 1.6.19 per configurare DeepL e generare le traduzioni.

= 1.5.24 =
Traduzioni dei testi standard della ricevuta e della guida ospite. Correzioni Plugin Check. Include le migliorie alla guida e l'orario finale di check-in delle versioni 1.5.22 e 1.5.23.

= 1.5.21 =
Guida ospite con editor visuale, indicazioni stradali e layout responsive. Correzioni di sicurezza e compatibilita WordPress 7.1. Aggiornare anche Starter per visualizzare la guida nel suo riepilogo.


= 1.0.2 =
This version separates free and premium features. Premium functionality now requires separate add-on plugins available at domilocus.consulinfo.it.

== Support ==

For support, feature requests, or bug reports:
* Free version support: WordPress.org support forum
* Premium support: https://domilocus.consulinfo.it/support
* Documentation: https://domilocus.consulinfo.it/docs
* GitHub: https://github.com/consulinfo/domilocus

