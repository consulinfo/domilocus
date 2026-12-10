/* Geometry-aware reader for the Italian Booking reservation detail. No inferred dates or amounts. */
export function bookingText(pages) {
    const first=pages[0];
    if(!first)return '';
    const items=p=>p.items.filter(i=>typeof i.str==='string'&&i.str.trim());
    const find=(p,re)=>items(p).find(i=>re.test(i.str.trim()));
    if(!find(first,/^Dati della prenotazione$/i)||!find(first,/^Numero prenotazione$/i)||!find(first,/^Pagamento dell.ospite$/i))return '';
    function text(p,x1,x2,top,bottom) {
        const selected=items(p).filter(i=>i.transform[4]>=x1-2&&i.transform[4]<x2-2&&i.transform[5]<=top+4&&i.transform[5]>bottom+4);
        const rows=[];
        selected.sort((a,b)=>b.transform[5]-a.transform[5]).forEach(i=>{let row=rows.find(r=>Math.abs(r.y-i.transform[5])<=4);if(!row){row={y:i.transform[5],items:[]};rows.push(row);}row.items.push(i);});
        return rows.map(r=>r.items.sort((a,b)=>a.transform[4]-b.transform[4]).map(i=>i.str.trim()).join(' ')).join(' ').replace(/\s+/g,' ').trim();
    }
    const output=[],notes=[];
    const add=(label,v)=>{if(v&&!/\[(?:DATE|AMOUNT|FULLNAME|EMAIL|PIVA|URL|CITY|ZIPCODE)_\d+\]/i.test(v))output.push(label+': '+v);};
    const guest=find(first,/^Nome dell.ospite$/i),code=find(first,/^Numero prenotazione$/i),commission=find(first,/^Importo soggetto a commissione$/i);
    const right=first.width||595,center=guest?.transform[4],split=commission?.transform[4];
    if(!center||!split)return '';
    for(const [label,start,end] of [['Check-in',/^Check-in$/i,/^Check-out$/i],['Check-out',/^Check-out$/i,/^Durata del soggiorno$/i],['Totale ospiti',/^Totale ospiti$/i,/^Numero totale di camere$/i]]) {
        const a=find(first,start),b=find(first,end);if(a&&b){const v=text(first,0,center,a.transform[5]-8,b.transform[5]);add(label,v);if(label==='Totale ospiti')notes.push('Composizione ospiti: '+v);}
    }
    if(guest)add('Nome ospite',text(first,center,right,guest.transform[5]-8,guest.transform[5]-33));
    const received=find(first,/^Data di ricezione$/i);if(code&&received)add('Numero prenotazione',text(first,center,split,code.transform[5]-8,received.transform[5]));
    const arrival=find(first,/^Orario previsto di arrivo$/i);if(arrival)notes.push('Arrivo previsto: '+text(first,center,right,arrival.transform[5]-8,arrival.transform[5]-32));
    const tax=find(first,/^Tassa di soggiorno$/i);if(tax){const v=text(first,right*.75,right,tax.transform[5]+1,tax.transform[5]-15);if(v&&!v.includes('['))notes.push('Tassa di soggiorno indicata nel PDF: '+v+'; verificare riscossione separatamente dal soggiorno.');}
    const payment=find(first,/^Pagamento dell.ospite$/i),internal=find(first,/^Note \(solo per uso interno\)$/i);
    if(payment&&internal){const v=text(first,center,right,payment.transform[5]-8,internal.transform[5]);if(/pagamento viene facilitato|Pagamenti tramite/i.test(v))add('Pagamento OTA','Pagamento gestito tramite Booking.com. Stato del pagamento dell’ospite da verificare nella conferma; accredito al gestore separato.');}
    for(const p of pages.slice(1)) {
        const total=find(p,/^Prezzo complessivo dell.alloggio$/i);
        if(total)add('Importo totale soggiorno',text(p,total.transform[4]+total.width+5,p.width||right,total.transform[5]+1,total.transform[5]-8));
        const cancel=find(p,/^Cancellazione$/i),damage=find(p,/^Opzione per la politica sui/i),internet=find(p,/^Internet$/i);
        if(cancel&&damage)add('Condizioni di cancellazione',text(p,center,p.width||right,cancel.transform[5]+1,damage.transform[5]));
        if(damage&&internet)add('Danni OTA',text(p,center,p.width||right,damage.transform[5]+1,internet.transform[5]));
        const sections=[[/^Internet$/i,'Internet'],[/^Condizioni per i bambini/i,'Bambini e letti'],[/^Parcheggio$/i,'Parcheggio'],[/^Animali$/i,'Animali'],[/^Gruppi$/i,'Gruppi']].map(([re,label])=>({item:find(p,re),label})).filter(s=>s.item);
        const rules=sections.map((s,i)=>s.label+': '+text(p,center,p.width||right,s.item.transform[5]+1,sections[i+1]?.item.transform[5]||0)).join('; ');
        if(rules)add('Regole OTA estratte',rules);
        const price=find(p,/^Prezzo$/i),subtotal=find(p,/^Subtotale$/i),night=find(p,/^Prezzo a notte$/i);
        if(price&&subtotal&&night){const candidates=items(p).filter(i=>i.transform[4]>=price.transform[4]-2&&i.transform[4]<night.transform[4]-2&&i.transform[5]<price.transform[5]-8&&i.transform[5]>subtotal.transform[5]);const names=[...new Set(candidates.filter(i=>/^(Non rimborsabile|Rimborsabile|Tariffa mensile)/i.test(i.str.trim())).map(i=>i.str.trim().replace(/,$/,'')))];if(names.length===1)add('Piano tariffario',names[0]);}
    }
    add('Portale OTA','booking.com');
    add('Note importazione OTA',notes.join(' | '));
    return output.join('\n');
}
