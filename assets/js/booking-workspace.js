(() => {
    'use strict';
    const form = document.getElementById('domilocus-booking-form');
    if (!form) return;
    const nav = form.querySelector('.dl-booking-nav');
    const bar = form.querySelector('.dl-booking-bar');
    const buttons = Array.from(nav.querySelectorAll('button'));
    const panels = {};
    for (const button of buttons) {
        const panel = document.createElement('section');
        const key = button.dataset.dlOpen;
        panel.className = 'dl-booking-panel';
        panel.id = 'dl-booking-' + key;
        panel.setAttribute('aria-label', button.textContent.trim());
        button.setAttribute('aria-controls', panel.id);
        panels[key] = panel;
        form.querySelector('#poststuff').append(panel);
    }
    const field = id => form.querySelector('#' + id);
    const statusBox = field('status').closest('.postbox');
    const stayBox = field('apartment_id').closest('.postbox');
    const fieldsBox = field('payment_method').closest('.postbox');
    const paymentRow = field('payment_status').closest('.misc-pub-section');
    const payoutNote = paymentRow.previousElementSibling;
    if (payoutNote && !payoutNote.querySelector('input,select') && payoutNote.matches('.misc-pub-section')) {
        fieldsBox.querySelector('.inside').prepend(payoutNote, paymentRow);
    } else {
        fieldsBox.querySelector('.inside').prepend(paymentRow);
    }
    // Preserve each integration's live DOM, form controls and registered event handlers.
    for (const container of [field('post-body-content'), field('postbox-container-1')]) {
        for (const box of Array.from(container.children)) {
            if (['SCRIPT','STYLE','LINK','INPUT'].includes(box.tagName)) continue;
            const key = box.dataset.dlPanel || (box.id === 'dml-receipt-postbox' || box.querySelector('a[href*="domifinance-bookings"]')
                ? 'payment' : (container.id === 'post-body-content' ? 'contract' : 'arrival'));
            if (key === 'save') {
                bar.append(box.querySelector('#publish'));
                box.hidden = true;
            } else {
                panels[key].append(box);
            }
        }
    }
    panels.stay.prepend(statusBox, stayBox);
    statusBox.classList.add('dl-channel-card');
    const source = field('booking_source');
    const platform = field('booking_external_platform');
    const platformRow = platform.closest('.misc-pub-section');
    const review = document.createElement('aside');
    review.className = 'dl-booking-review';
    review.setAttribute('aria-label', 'Campi da completare');
    bar.after(review);
    const groups = [
        ['save', 'Per salvare la prenotazione', [
            ['apartment_id','Alloggio'], ['check_in','Arrivo'], ['check_out','Partenza'],
            ['customer_name','Nome del prenotante'], ['customer_email','Email della prenotazione']
        ]],
        ['contract', 'Per il contratto OTA', [
            ['platform_booking_code','Numero prenotazione OTA'], ['dl_ota_portal','Portale'],
            ['dl_ota_rate_name','Piano tariffario'], ['dl_ota_cancellation','Cancellazione'],
            ['dl_ota_rules','Regole della casa'], ['dl_ota_payment','Modalità di pagamento'],
            ['dl_ota_deposit','Danni e cauzione'], ['dl_ota_evidence','Riferimento conferma'],
            ['dl_ota[accepted]','Verifica delle condizioni']
        ]],
        ['guest', 'Per la firma online · compilabile anche dall’ospite', [
            ['dl_personal_email','Email personale del firmatario']
        ]]
    ];
    const reviewGroups = groups.map(([kind, title, fields]) => {
        const section = document.createElement('div');
        const heading = document.createElement('strong');
        heading.textContent = title;
        section.append(heading);
        review.append(section);
        const items = [];
        for (const [name, label] of fields) {
            const input = form.elements.namedItem(name);
            if (!input) continue;
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.addEventListener('click', () => {
                const panel = input.closest('.dl-booking-panel');
                if (panel) open(panel.id.replace('dl-booking-', ''));
                for (let node = input.parentElement; node && node !== form; node = node.parentElement) {
                    if (node.tagName === 'DETAILS') node.open = true;
                }
                input.focus();
            });
            section.append(button);
            items.push({input, button});
        }
        return {kind, section, items};
    });
    function updateReview(ota) {
        let anyMissing = false;
        for (const {kind,section,items} of reviewGroups) {
            let count = 0;
            for (const {input,button} of items) {
                const relevant = !input.matches(':disabled') && (kind === 'save' ? input.required : kind !== 'contract' || ota);
                const empty = input.type === 'checkbox' ? !input.checked : !input.value.trim();
                const placeholder = kind === 'contract' && /\b(?:da completare|da verificare|completare modalità)\b/iu.test(input.value);
                const missing = relevant && (empty || placeholder || !input.validity.valid);
                button.hidden = !missing;
                input.classList.toggle('dl-field-missing', missing);
                if (missing) count++;
            }
            section.hidden = !count;
            anyMissing ||= count > 0;
        }
        review.hidden = !anyMissing;
    }
    function refresh() {
        const ota = ['booking','airbnb','vrbo','expedia','ota','ical_import'].includes(source.value) || !!platform.value;
        field('customer_email').required = !ota;
        form.dataset.channel = ota ? 'ota' : 'direct';
        updateReview(ota);
        const knownChannel = ['booking','airbnb','vrbo','expedia'].includes(source.value);
        platformRow.hidden = !ota || (knownChannel && platform.value === (source.value === 'booking' ? 'booking.com' : source.value));
        for (const block of form.querySelectorAll('[data-dl-only]')) {
            block.hidden = block.dataset.dlOnly !== (ota ? 'ota' : 'direct');
        }
        for (const readout of bar.querySelectorAll('[data-dl-read]')) {
            let input = field(readout.dataset.dlRead);
            if (input === source && platform.value && platform.value !== 'other') input = platform;
            readout.textContent = input.tagName === 'SELECT' ? input.selectedOptions[0]?.textContent.trim() : input.value || 'Da acquisire';
            readout.parentElement.hidden = input.id === 'platform_booking_code' && !ota;
        }
    }
    function open(key) {
        for (const button of buttons) {
            const active = button.dataset.dlOpen === key;
            button.setAttribute('aria-pressed', String(active));
            panels[button.dataset.dlOpen].hidden = !active;
        }
    }
    for (const button of buttons) button.addEventListener('click', () => open(button.dataset.dlOpen));
    form.addEventListener('invalid', event => {
        const panel = event.target.closest('.dl-booking-panel');
        const firstInvalid = form.querySelector('input:invalid, select:invalid, textarea:invalid');
        if (firstInvalid && firstInvalid !== event.target) return;
        if (panel) open(panel.id.replace('dl-booking-', ''));
        for (let node = event.target.parentElement; node && node !== form; node = node.parentElement) {
            if (node.tagName === 'DETAILS') node.open = true;
        }
    }, true);
    for (const type of ['input','change','click']) form.addEventListener(type, refresh);
    form.classList.add('dl-booking-ready');
    bar.hidden = false;
    nav.hidden = false;
    open('stay');
    refresh();
})();
