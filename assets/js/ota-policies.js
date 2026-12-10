(function () {
    'use strict';
    const penalties = {'100':'il 100% del costo del soggiorno','50':'il 50% del costo del soggiorno',first:'il costo della prima notte'};
    function draft(p) {
        let cancellation = '', deposit = '';
        const portal = String(p.portal || '').trim().toLowerCase();
        if (['booking.com','direct'].includes(portal)) {
            if (!penalties[p.penalty] || !p.cancel_mode || !p.noshow) throw Error('Completa tipo, penale e mancata presentazione.');
            if (p.cancel_mode === 'nonref') cancellation = `Nessun periodo di cancellazione gratuita. In caso di cancellazione dalla prenotazione viene addebitato ${penalties[p.penalty]}.`;
            else {
                if (!/^\d+$/.test(p.cancel_days) || Number(p.cancel_days)>60 || !/^(?:[01]\d|2[0-3]):[0-5]\d$/.test(p.cancel_time)) throw Error('Indica giorni (0–60) e orario limite della cancellazione.');
                cancellation = `Cancellazione gratuita fino alle ${p.cancel_time} (ora locale dell’alloggio) ${Number(p.cancel_days) === 0 ? 'del giorno di arrivo' : Number(p.cancel_days)+' giorni prima dell’arrivo'}. Successivamente viene addebitato ${penalties[p.penalty]}.`;
            }
            cancellation += ` In caso di mancata presentazione viene addebitato ${penalties[p.noshow === 'same' ? p.penalty : p.noshow]}.`;
        } else if (portal === 'vrbo') {
            const windows = {'1':[1,0],'5':[5,0],'14':[14,7],'30':[30,14],'60':[60,30],strict60:[60,0]};
            if (p.vrbo_policy === 'none') cancellation = 'Nessun rimborso in caso di cancellazione.';
            else {
                const w = windows[p.vrbo_policy]; if (!w) throw Error('Seleziona la politica Vrbo.');
                cancellation = `Rimborso del 100% per cancellazione almeno ${w[0]} giorni prima del check-in. `;
                if (w[1]) cancellation += `Rimborso del 50% per cancellazione almeno ${w[1]} giorni prima del check-in, dopo la scadenza del rimborso totale. `;
                cancellation += 'Successivamente nessun rimborso. Cancellazione entro le 23:59 dell’ultimo giorno previsto, secondo l’orario dell’alloggio e le condizioni della conferma Vrbo.';
            }
        }
        const amount = Number(p.damage_limit);
        if (['booking','vrbo','deposit'].includes(p.damage_mode) && (!(amount>0) || !Number.isFinite(amount))) throw Error('Indica un limite danni o una cauzione maggiore di zero.');
        const eur = amount.toLocaleString('it-IT',{minimumFractionDigits:2,maximumFractionDigits:2});
        if (p.damage_mode === 'booking') deposit = `Gestione delle richieste di risarcimento tramite il programma danni Booking.com, con limite di ${eur} EUR secondo le condizioni della prenotazione. Nessun deposito cauzionale da versare al gestore per questa modalità. Eventuali danni devono essere documentati e segnalati tramite il portale; nessun addebito automatico per il solo verificarsi del soggiorno.`;
        if (p.damage_mode === 'airbnb') deposit = 'Richieste di risarcimento per danni documentati tramite il Centro Soluzioni Airbnb, secondo le condizioni applicabili alla prenotazione. L’eventuale intervento della Protezione danni per host è soggetto ai termini e alle limitazioni di Airbnb e non garantisce il rimborso. Tale protezione non costituisce una cauzione versata dall’ospite.';
        if (p.damage_mode === 'vrbo') deposit = `Carta dell’ospite registrata tramite Vrbo, senza addebito anticipato. Limite di ${eur} EUR per le richieste relative a danni documentati, secondo la procedura e le condizioni della prenotazione Vrbo. Non è una cauzione incassata dal gestore.`;
        if (p.damage_mode === 'deposit') deposit = `Cauzione di ${eur} EUR incassata dal gestore. Completare modalità, scadenza di versamento e restituzione nel testo prima di utilizzarlo nella prenotazione.`;
        if (p.damage_mode === 'none') deposit = 'Nessuna cauzione richiesta. Eventuali richieste per danni documentati restano soggette alle condizioni della prenotazione.';
        return {cancellation,deposit};
    }
    function payout(checkout) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(checkout)) return '';
        const d=new Date(checkout+'T12:00:00Z');
        if (isNaN(d)||d.toISOString().slice(0,10)!==checkout) return '';
        const weekday=(d.getUTCDay()+6)%7;
        d.setUTCDate(d.getUTCDate()+10-weekday);
        return d.toISOString().slice(0,10);
    }
    if (typeof module!=='undefined') module.exports={draft,payout};
    if (typeof window!=='undefined') window.domilocusOtaPolicies={draft,payout};
    if (typeof document==='undefined') return;
    const rows=document.getElementById('dl-plan-rows'); if(!rows)return;
    const read=(row,key)=>row.querySelector(`[name$="[${key}]"]`);
    const filterLabel = document.createElement('label');
    filterLabel.textContent = 'Mostra piani del portale';
    const filter = document.createElement('select');
    filter.add(new Option('Tutti i portali', ''));
    const channels = new Set(['booking.com','airbnb','vrbo','expedia']);
    rows.querySelectorAll('.dl-ota-card').forEach(row => channels.add(read(row,'portal').value));
    channels.forEach(portal => { if (portal) filter.add(new Option(portal, portal)); });
    filterLabel.append(filter);
    rows.before(filterLabel);
    function filterRows() {
        rows.querySelectorAll('.dl-ota-card').forEach(row => {
            row.hidden = !!filter.value && read(row,'portal').value !== filter.value;
        });
    }
    filter.addEventListener('change', filterRows);
    function refresh(row) {
        const portal=read(row,'portal').value.trim().toLowerCase();
        row.querySelectorAll('[data-portals]').forEach(label=>{label.hidden=label.dataset.portals!=='*'&&!label.dataset.portals.split(' ').includes(portal);});
        read(row,'damage_limit').closest('label').hidden=!['booking','vrbo','deposit'].includes(read(row,'damage_mode').value);
        if(['booking.com','direct'].includes(portal)) {
            ['cancel_days','cancel_time'].forEach(key=>{read(row,key).closest('label').hidden=read(row,'cancel_mode').value!=='free';});
        }
        const common=read(row,'rules_mode').value==='common';
        read(row,'rules').closest('label').hidden=common;
    }
    rows.addEventListener('change',e=>{const row=e.target.closest('.dl-ota-card');if(row){
        refresh(row);
    }});
    rows.addEventListener('dl-plan-added',()=>rows.querySelectorAll('.dl-ota-card').forEach(refresh));
    rows.querySelectorAll('.dl-ota-card').forEach(refresh);
    document.querySelectorAll('[data-add-portal]').forEach(button=>button.addEventListener('click',()=>{
        rows.insertAdjacentHTML('beforeend',document.getElementById('dl-plan-template').innerHTML.replaceAll('__INDEX__',String(rows.children.length)));
        const row=rows.lastElementChild,portal=button.dataset.addPortal;
        if (filter.value && filter.value !== portal) filter.value = '';
        filterRows();
        read(row,'portal').value=portal;
        row.hidden=false;
        read(row,'rules_mode').value='override';
        read(row,'portal').dispatchEvent(new Event('change',{bubbles:true}));
        row.querySelector('details').open=true;
        refresh(row);
        read(row,'name').focus();
    }));
    rows.addEventListener('click',e=>{
        if(!e.target.closest('.dl-build-policy'))return;
        const row=e.target.closest('.dl-ota-card'),p={};
        row.querySelectorAll('input,select,textarea').forEach(el=>{const key=el.name.match(/\[([^\]]+)\]$/)?.[1];if(key)p[key]=el.value;});
        const status=row.querySelector('.dl-policy-status');
        try {
            const result=draft(p);
            if (Object.entries(result).some(([k,v])=>v&&read(row,k).value&&read(row,k).value!==v) && !window.confirm('Sostituire i testi di cancellazione e danni con quelli preparati dalle impostazioni?')) return;
            Object.entries(result).forEach(([k,v])=>{if(v)read(row,k).value=v;});
            status.textContent=p.portal.trim().toLowerCase()==='airbnb' ? 'Danni aggiornati. Incolla le condizioni Airbnb complete della tariffa scelta, comprese eccezioni e periodo iniziale di cancellazione gratuita.' : 'Confronta i testi con il portale, completa eventuali spese e salva i piani OTA.';
        } catch(error) {status.textContent=error.message;}
    });
})();
