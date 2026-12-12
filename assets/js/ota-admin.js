/* Local-only, conservative extraction. Nothing is saved until the booking form is submitted. */
(function () {
    'use strict';
    function parse(text) {
        const labels = {
            customer_name: /^(?:nome ospite|nome dell.ospite|ospite principale|guest name|nome del cliente)$/i,
            platform_booking_code: /^(?:numero di prenotazione|numero prenotazione|codice prenotazione|codice di conferma|confirmation code|reservation number|booking number)$/i,
            check_in: /^(?:check-in|check in|arrivo|arrival)$/i,
            check_out: /^(?:check-out|check out|partenza|departure)$/i,
            guests: /^(?:numero ospiti|numero di ospiti|totale ospiti|number of guests)$/i,
            total_amount: /^(?:importo totale soggiorno|totale soggiorno|total accommodation price)$/i,
            dl_ota_rate_name: /^(?:piano tariffario|nome tariffa|rate plan)$/i,
            dl_ota_cancellation: /^(?:condizioni di cancellazione|cancellation policy)$/i,
            dl_ota_payment: /^Pagamento OTA$/i,
            dl_ota_deposit: /^Danni OTA$/i,
            dl_ota_rules: /^Regole OTA estratte$/i,
            dl_ota_portal: /^Portale OTA$/i,
            notes: /^Note importazione OTA$/i
        };
        const values = {}, conflicts = new Set();
        const lines = String(text).slice(0, 50000).split(/\r?\n/).map(x => x.trim()).filter(Boolean);
        function date(raw) {
            raw=raw.trim().toLowerCase().replace(/^(?:lun|mar|mer|gio|ven|sab|dom)(?:edì|tedì|coledì|vedì|erdì|ato|enica)?[.,]?\s+/,'');
            const months=['gennaio','febbraio','marzo','aprile','maggio','giugno','luglio','agosto','settembre','ottobre','novembre','dicembre'];
            const written=raw.match(/^(\d{1,2})\s+([a-z]+)\.?\s+(\d{4})$/);
            if(written){const month=months.findIndex(m=>m===written[2]||m.slice(0,3)===written[2]);if(month>=0)raw=written[1]+'/'+(month+1)+'/'+written[3];}

            let m = raw.match(/^(\d{4})-(\d{2})-(\d{2})$/);
            if (!m) { const d = raw.match(/^(\d{1,2})[/.](\d{1,2})[/.](\d{4})$/); if (d) m = [null, d[3], d[2].padStart(2, '0'), d[1].padStart(2, '0')]; }
            if (!m) return '';
            const result = `${m[1]}-${m[2]}-${m[3]}`;
            const stamp = new Date(result + 'T00:00:00Z');
            return !isNaN(stamp) && stamp.toISOString().slice(0, 10) === result ? result : '';
        }
        lines.forEach((line, i) => {
            const pair = line.match(/^(.+?)(?:\s*:\s*|\t+| {2,})(.+)$/);
            const label = pair ? pair[1].trim() : line.replace(/:$/, '').trim();
            let value = pair ? pair[2].trim() : (lines[i + 1] || '');
            for (const [key, re] of Object.entries(labels)) {
                if (!re.test(label) || !value) continue;
                if (key === 'check_in' || key === 'check_out') value = date(value);
                if (key === 'guests' && /adulti?|bambin[oi]/i.test(value)) {
                    const counts=[...value.matchAll(/(\d+)\s*(?:adult[oi]|bambin[oi])/gi)];
                    value=counts.length ? String(counts.reduce((n,m)=>n+Number(m[1]),0)) : '';
                }
                if (key === 'guests' && !/^[1-9]\d{0,2}$/.test(value)) value = '';
                if (key === 'platform_booking_code' && !/^[A-Za-z0-9.-]{3,64}$/.test(value)) value = '';
                if (key === 'total_amount') {
                    value = value.replace(/EUR|€/gi, '').trim();
                    if (/^\d{1,3}(\.\d{3})+,\d{2}$/.test(value)) value = value.replace(/\./g, '').replace(',', '.');
                    else if (/^\d+(,\d{2})$/.test(value)) value = value.replace(',', '.');
                    else if (!/^\d+(\.\d{2})?$/.test(value)) value = '';
                }
                if (/\[(?:DATE|AMOUNT|FULLNAME|EMAIL|PIVA)_\d+\]/i.test(value)) value='';
                if (value && values[key] && values[key] !== value) conflicts.add(key);
                if (value) values[key] = value;
            }
        });
        conflicts.forEach(key => delete values[key]);
        return values;
    }
    if (typeof module !== 'undefined') module.exports = {parse};
    if (typeof document === 'undefined') return;
    const byId = id => document.getElementById(id);
    const plans = byId('dl-plan-select');
    const catalog = window.domilocusOtaCatalog || {};
    const channels = window.domilocusOtaChannels || {};
    const channelButton = byId('dl-use-channel');
    const approval = document.querySelector('[name="dl_ota[accepted]"]');
    let common = {};
    const pdfButton = byId('dl-import-pdf-read');
    pdfButton?.addEventListener('click', async () => {
        const file = byId('dl-import-pdf')?.files?.[0];
        const message = byId('dl-import-pdf-status');
        if (!file) { message.textContent = 'Seleziona prima un PDF.'; return; }
        if (file.size > 10 * 1024 * 1024) { message.textContent = 'Il PDF supera il limite di 10 MB.'; return; }
        pdfButton.disabled = true;
        message.textContent = 'Lettura del PDF nel browser…';
        try {
            const {extractPdfText} = await import(window.domilocusOtaPdf.moduleUrl);
            const text = await extractPdfText(await file.arrayBuffer());
            byId('dl-import-text').value = text;
            byId('dl-import-preview').click();
            message.textContent = 'Testo estratto. Controlla il riepilogo e l’anteprima: il file non è stato caricato sul server. Non è stata salvata alcuna prenotazione.';
        } catch (error) {
            message.textContent = error.message || 'Impossibile leggere il PDF. Puoi incollare il riepilogo.';
        } finally { pdfButton.disabled = false; }
    });
    let available = [];
    const payoutField=byId('dl-payout-rule');
    function updatePayout() {
        const el=byId('dl-ota-payout'),date=window.domilocusOtaPolicies?.payout(byId('check_out')?.value||'');
        if(!el)return;
        el.hidden=!(payoutField?.value==='next_thursday'&&date);
        el.textContent='Accredito previsto al gestore: '+date+' — da confermare all’incasso. Non indica il pagamento dell’ospite.';
    }
    byId('check_out')?.addEventListener('change',updatePayout);
    updatePayout();
    function refresh() {
        if (!plans) return;
        const propertyId = byId('apartment_id')?.value || '';
        const source = byId('booking_source')?.value;
        const external = byId('booking_external_platform')?.value;
        const portal = external || ({booking:'booking.com',airbnb:'airbnb',vrbo:'vrbo',expedia:'expedia'})[source];
        const contractPortal = byId('dl_ota_portal');
        common = channels[propertyId]?.[portal] || {};
        if (channelButton) {
            channelButton.disabled = !!approval?.checked || !(common.rules || common.deposit);
            channelButton.textContent = 'Applica condizioni comuni';
        }
        if (portal && portal !== 'other' && contractPortal && !contractPortal.value && !approval?.checked && !contractPortal.matches(':disabled')) {
            contractPortal.value = portal;
        }
        available = (catalog[propertyId] || []).filter(p => p.portal !== 'direct' && (!portal || portal === 'other' || p.portal.trim().toLowerCase() === portal));
        plans.replaceChildren(new Option(available.length ? 'Seleziona tariffa…' : 'Nessun piano configurato', ''));
        available.forEach((p, i) => plans.add(new Option(`${p.portal} — ${p.name}`, String(i))));
        const apply = byId('dl-use-plan');
        if (apply) apply.disabled = !!approval?.checked || !available.length;
        const link = byId('dl-ota-settings');
        if (link) {
            const url = new URL(link.href);
            url.searchParams.set('apartment_id', propertyId);
            link.href = url.href;
        }
        const ota = !!byId('booking_external_platform')?.value || ['ota','ical','ical_import','booking','airbnb','vrbo','expedia'].includes(source);
        if (byId('customer_email')) byId('customer_email').required = !ota;
    }
    ['apartment_id','booking_source','booking_external_platform'].forEach(id => byId(id)?.addEventListener('change', refresh));
    refresh();
    approval?.addEventListener('change', refresh);
    channelButton?.addEventListener('click', () => {
        if (approval?.checked) return;
        const filled = [];
        for (const [field,label] of [['rules','regole della casa'],['deposit','danni e cauzione']]) {
            const target = byId('dl_ota_' + field);
            if (target && !target.value.trim() && common[field]) {
                target.value = common[field];
                filled.push(label);
            }
        }
        channelButton.textContent = filled.length ? 'Compilato: ' + filled.join(', ') : 'Campi comuni già compilati';
    });
    byId('dl-use-plan')?.addEventListener('click', () => {
        const p = available[plans.value];
        if (!p) return;
        const fields={portal:p.portal, rate_name:p.name, cancellation:p.cancellation, rules:p.rules, deposit:p.deposit};
        const platform = String(p.portal).trim().toLowerCase();
        if(platform==='airbnb'&&(!p.air_scope||(p.air_scope==='nonref'&&p.air_nonref!=='yes'))) {window.alert('Completa nel piano Airbnb la variante prenotata e, se necessaria, la disponibilità dell’opzione non rimborsabile.');return;}
        const nights=(Date.parse(byId('check_out')?.value)-Date.parse(byId('check_in')?.value))/86400000;
        if(platform==='airbnb'&&p.air_scope&&Number.isFinite(nights)&&((p.air_scope==='long'&&nights<28)||(p.air_scope!=='long'&&nights>=28))) {window.alert('Il piano Airbnb non corrisponde alla durata del soggiorno. Seleziona il piano corretto.');return;}
        if(Object.entries(fields).some(([key,value])=>byId('dl_ota_'+key).value&&byId('dl_ota_'+key).value!==(value||''))&&!window.confirm('Sostituire i testi della bozza con quelli del piano? I campi non presenti nel piano saranno svuotati, per evitare di mescolare condizioni diverse. Verifica poi la conferma.'))return;
        for (const [key, value] of Object.entries(fields)) {
            byId('dl_ota_' + key).value = value || '';
        }

        const known = ['booking.com','airbnb','vrbo','expedia'].includes(platform);
        if (byId('booking_external_platform') && !byId('booking_external_platform').value) {
            byId('booking_external_platform').value = known ? platform : 'other';
            byId('booking_external_platform').dispatchEvent(new Event('change', {bubbles:true}));
        }
        const accepted=document.querySelector('[name="dl_ota[accepted]"]');if(accepted)accepted.checked=false;
        if(payoutField)payoutField.value=p.payout||'';
        updatePayout();
        refresh();
    });
    byId('dl-import-preview')?.addEventListener('click', () => {
        const result = byId('dl-import-result');
        result.replaceChildren();
        const values = parse(byId('dl-import-text').value);
        const names = {customer_name:'Nome prenotante',platform_booking_code:'Codice OTA',check_in:'Arrivo',check_out:'Partenza',guests:'Numero ospiti',total_amount:'Corrispettivo soggiorno (EUR)',dl_ota_rate_name:'Piano tariffario',dl_ota_cancellation:'Cancellazione',dl_ota_payment:'Pagamento (da verificare)',dl_ota_deposit:'Danni / cauzione',dl_ota_rules:'Regole presenti nel PDF — verificare completezza',dl_ota_portal:'Portale',notes:'Note: composizione ospiti, tassa e arrivo'};
        const note = document.createElement('p');
        note.textContent = Object.keys(values).length ? 'Seleziona i campi da applicare. Le regole estratte possono essere incomplete: confrontale con l’annuncio. Il PDF non certifica da solo l’avvenuto pagamento. Totali ambigui e date non riconosciute sono omessi.' : 'Nessun campo riconosciuto con certezza. Compila manualmente; non è stato modificato nulla.';
        result.append(note);
        const choices = [];
        for (const [key, value] of Object.entries(values)) {
            const target = byId(key);
            if (!target || target.matches(':disabled')) continue;
            const row = document.createElement('p'), label = document.createElement('label'), check = document.createElement('input'), input = document.createElement('input');
            check.type = 'checkbox'; check.checked = !target.value;
            input.type = 'text'; input.value = value; input.className = 'widefat';
            label.append(check, document.createTextNode(names[key] + (target.value ? ' — sostituisce: ' + target.value : '')), input);
            row.append(label); result.append(row); choices.push({check, input, target});
        }
        if (choices.length) {
            const apply = document.createElement('button'); apply.type = 'button'; apply.className = 'button'; apply.textContent = 'Applica i campi selezionati';
            apply.addEventListener('click', () => {
                choices.filter(c => c.check.checked && !c.target.matches(':disabled')).forEach(c => { c.target.value = c.target.id === 'notes' && c.target.value ? c.target.value+'\n'+c.input.value : c.input.value; c.target.dispatchEvent(new Event('change', {bubbles:true})); });
                const portalChoice=choices.find(c=>c.target.id==='dl_ota_portal'&&c.check.checked);
                if(portalChoice&&portalChoice.input.value==='booking.com') {
                    if(byId('booking_source'))byId('booking_source').value='booking';
                    if(byId('booking_external_platform'))byId('booking_external_platform').value='booking.com';
                    byId('booking_source')?.dispatchEvent(new Event('change', {bubbles:true}));
                    refresh();
                }
                const accepted=document.querySelector('[name="dl_ota[accepted]"]');if(accepted)accepted.checked=false;
                note.textContent = 'Campi applicati alla bozza. Controlla e salva la prenotazione per confermare.';
            }); result.append(apply);
        }
    });
})();
