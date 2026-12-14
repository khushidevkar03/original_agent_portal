(function($){
    'use strict';
    var endpoint='/api/flights/addCotravFlightOptionBooking', draft=null, modal=null, confirmModal=null, frame=null, notice=null, sendButton=null, recipientControls={}, busy=false, sent=false;
    var currentEntries=[];

    function field(name){var form=document.getElementById('search_form_'+window.mmtFlightBookingId),input=form&&form.querySelector('[name="'+name+'"]');return input?input.value.trim():'';}
    function list(value){return Array.from(new Set(String(value||'').split(/[,;\n]+/).map(function(item){return item.trim();}).filter(Boolean)));}
    function airport(value){var code=value.match(/\(([A-Z]{3})\)/i)||value.match(/^([A-Z]{3})$/);if(!code)throw new Error('Airport codes are missing. Reopen this booking from Flight Bookings.');return {city:value.split(' - ')[0].replace(/\s*\([A-Z]{3}\).*$/i,'').trim(),code:code[1].toUpperCase(),name:value.replace(/^.*? - /,'').replace(/\s*\([A-Z]{3}\).*$/i,'').trim()};}
    function localDate(value){var date=new Date(value);if(!Number.isFinite(date.getTime()))throw new Error('A selected flight has an invalid time.');return new Date(date.getTime()+330*60000).toISOString().slice(0,19).replace('T',' ');}
    function lines(value,pattern){return String(value||'').split(/\n+/).filter(function(line){return pattern.test(line);}).join(' | ');}
    function bag(value,pattern){var match=String(value||'').match(pattern);return match?match[1].trim():'Not provided by MMT';}

    function buildPayload(entries){
        if(!entries.length)throw new Error('Select at least one fare.');
        var isRound = window.mmtIsRoundTrip === true || field('trip_type') === 'Round Trip';
        if(isRound){
            var hasOnward = entries.some(function(item){ return !item.option.isReturn; });
            var hasReturn = entries.some(function(item){ return Boolean(item.option.isReturn); });
            if(!hasOnward || !hasReturn){
                throw new Error('Select both onward and return flights to proceed.');
            }
        }
        var from=airport(field('from_city')),to=airport(field('to_city')),groups=new Map();
        entries.forEach(function(item){
            var option=item.option,fare=item.fare,amount=Number(fare.totalFare),id=option.flightNumber+'|'+option.departure;
            if(!Number.isFinite(amount)||amount<=0)throw new Error('Selected fares must have a valid positive price.');
            var rules=String(fare.rules||''),meals=String(fare.seatMeals||''),baggage=String(fare.baggage||'');
            var cancellation=lines(rules,/cancel/i),change=lines(rules,/date|change|reschedul/i);
            var seats=lines(meals,/seat/i),food=lines(meals,/meal|food/i);
            var checked=bag(baggage,/(?:check[\s-]*in|checked(?:[\s-]*in)?|hold)(?:\s+baggage)?\s*:?\s*(\d+(?:\.\d+)?\s*(?:kilograms|kgs|kg))/i);
            var cabin=bag(baggage,/(?:cabin|hand)(?:\s+baggage)?\s*:?\s*(\d+(?:\.\d+)?\s*(?:kilograms|kgs|kg))/i);
            var isCorpFare=fare.corporateFare===true||/mybiz|special\s*fare|corporate/i.test(String(fare.name||''));
            var fareLabel=isCorpFare?'Corporate Fare':fare.name;
            var detail={fare_type:fareLabel,base_price:amount,price:amount,markup:0,source:'MMT',updated_total_price:amount,result_index:'',
                cancellation_policy:cancellation||'Not provided by MMT',date_change_policy:change||'Not provided by MMT',
                cancellationPolicyDetail:cancellation||'',dateChangePolicyDetail:change||'',fare_rule_detail:rules,
                no_show:lines(rules,/no[\s-]*show/i)||'Not provided by MMT',seats_summary:seats||'Not provided by MMT',meals_summary:food||'Not provided by MMT',
                check_in_baggage:checked,cabin_baggage:cabin,ssr_summary:{Seats:seats||'Not provided by MMT',Meals:food||'Not provided by MMT',Baggage:{CheckedIn:checked,Cabin:cabin}},is_selected:true};
            if(!groups.has(id)){
                var number=option.flightNumber.replace(/^([A-Z0-9]{2})-/,'$1 '),carrier=option.flightNumber.split('-')[0];
                var departure=localDate(option.departure),arrival=localDate(option.arrival);
                var isRet=option.isReturn?1:0;
                var depCity=isRet?to:from,arrCity=isRet?from:to;
                var flightIsReturn = isRound ? 1 : 0;
                var flight={flight_no:number,airline_name:option.airline,from_city:depCity.name,from_city_code:depCity.code,to_city:arrCity.name,to_city_code:arrCity.code,
                    origin_airline_city:depCity.city,destination_airline_city:arrCity.city,departure_datetime:departure,arrival_datetime:arrival,
                    base_price:amount,price:amount,markup:0,is_return:flightIsReturn,is_leg_return:isRet,no_of_stops:option.stops||0,carrier:carrier,provider_code:'',
                    duration:String(Math.floor(option.durationMinutes/60)).padStart(2,'0')+' Hrs : '+String(option.durationMinutes%60).padStart(2,'0')+' mins',
                    is_refundable:option.isRefundable===true?1:0,fare_details:[],flight_details:[],OriginTerminal:'',DestinationTerminal:'',stops:[],time_between_flight:'',time_between_return_flights:''};
                flight.flight_details=[{flight_no:option.flightNumber.replace(/^[A-Z0-9]{2}-/,''),airline_name:option.airline,
                    from_city:depCity.name,from_city_code:depCity.code,to_city:arrCity.name,to_city_code:arrCity.code,departure_datetime:departure,arrival_datetime:arrival,
                    origin_airline_city:depCity.city,destination_airline_city:arrCity.city,provider_code:'',OriginTerminal:'',DestinationTerminal:''}];
                groups.set(id,flight);
            }
            var group=groups.get(id);group.fare_details.push(detail);
            group.price=group.base_price=Math.min(group.base_price,amount);
        });
        var onwardList=[],returnList=[];
        groups.forEach(function(fl){if(fl.is_leg_return)returnList.push(fl);else onwardList.push(fl);});
        var returnDate = null;
        if(isRound){
            if(returnList.length && returnList[0].departure_datetime){
                returnDate = returnList[0].departure_datetime.slice(0, 10);
            }else{
                returnDate = field('return_date') || null;
            }
        }
        return {booking_id:field('booking_id'),email:list(field('email')),cc_email:list(field('cc_email')),contact_no:list(field('contact_no')),
            seat_type:field('seat_type'),departure_date:onwardList.length ? onwardList[0].departure_datetime.slice(0, 10) : localDate(entries[0].option.departure).slice(0, 10),return_date:returnDate,
            route_from:from.city,route_from_code:from.code,route_to:to.city,route_to_code:to.code,journey_type:field('flight_type')||'Domestic',no_of_seats:field('no_of_seats')||'1',
            flights:{onward:{flight_options:onwardList},return:{flight_options:returnList}},query_id:'',request_id:'',admin_id:0,is_search_query:0,additional_emails:[],flag:'preview',htmlContent:''};
    }

    function fares(){
        var onFares=draft.flights.onward.flight_options.reduce(function(all,flight){return all.concat(flight.fare_details);},[]);
        var retFares=(draft.flights.return?.flight_options||[]).reduce(function(all,flight){return all.concat(flight.fare_details);},[]);
        return onFares.concat(retFares);
    }

    function setBusy(value){
        busy=value;
        if(sendButton)sendButton.prop('disabled',value||sent);
        if(modal)modal.find('.mmt-share-cancel, .close').prop('disabled',value);
        if(confirmModal)confirmModal.find('button, .close').prop('disabled',value);
    }

    async function request(payload){
        var result=await $.ajax({url:endpoint,type:'POST',contentType:'application/json; charset=utf-8',dataType:'json',data:JSON.stringify(payload),timeout:60000});
        if(!result||!(result.success===true||String(result.success)==='1'))throw new Error(result&&result.error||'Could not prepare flight options.');
        return result;
    }

    function sanitize(html){
        var doc=new DOMParser().parseFromString(html,'text/html');
        doc.querySelectorAll('script,iframe,object,embed,base,meta,link,form,input,button,textarea,select').forEach(function(node){node.remove();});
        doc.querySelectorAll('*').forEach(function(node){Array.from(node.attributes).forEach(function(attr){if(/^on/i.test(attr.name)||attr.name==='srcdoc'||/^(?:href|src|action|xlink:href)$/i.test(attr.name)&&/^\s*(?:javascript|vbscript):/i.test(attr.value))node.removeAttribute(attr.name);});});
        var csp=doc.createElement('meta');csp.httpEquiv='Content-Security-Policy';csp.content="default-src 'none'; img-src https: data:; style-src 'unsafe-inline' https:; font-src https: data:; base-uri 'none'; form-action 'none'";doc.head.prepend(csp);
        return '<!doctype html>'+doc.documentElement.outerHTML;
    }

    function frameHtml(){
        var doc=frame[0].contentDocument,copy=doc.documentElement.cloneNode(true);
        var head=copy.querySelector('head');
        if(head&&!head.querySelector('meta[charset]')){var mc=doc.createElement('meta');mc.setAttribute('charset','utf-8');head.prepend(mc);}
        copy.querySelectorAll('input[data-share-fare]').forEach(function(input){var index=Number(input.getAttribute('data-share-fare'));input.replaceWith(doc.createTextNode(new Intl.NumberFormat('en-IN',{style:'currency',currency:'INR',minimumFractionDigits:2}).format(fares()[index].price)));});
        return ('<!doctype html>'+copy.outerHTML).replace(/[\u00A0-\uFFFF]/g,function(ch){return '&#'+ch.charCodeAt(0)+';';});
    }

    function setupFrame(){
        var doc=frame[0].contentDocument,details=fares(),mapped=new Set();
        doc.addEventListener('click',function(event){if(event.target.closest('a'))event.preventDefault();});
        doc.querySelectorAll('[data-index]').forEach(function(node){
            var raw=String(node.getAttribute('data-index')||'').trim();
            var num=parseInt(raw.replace(/^R-/i,''),10);
            if(!Number.isInteger(num)||num<1)return;
            var index=num-1;
            if(!details[index]||mapped.has(index))return;
            mapped.add(index);node.textContent='';
            var input=doc.createElement('input');input.type='number';input.min='0.01';input.step='0.01';input.value=details[index].price;
            input.setAttribute('data-share-fare',String(index));input.setAttribute('aria-label','Fare for '+details[index].fare_type);
            input.style.cssText='box-sizing:border-box;width:135px;max-width:100%;padding:8px;border:1px solid #b9a5ff;border-radius:5px;color:#292052;background:#f6f2ff;font:600 14px Arial';
            input.addEventListener('input',function(){
                var amount=Number(input.value),fare=details[index];
                if(!input.value||!Number.isFinite(amount)||amount<=0){input.setCustomValidity('Enter a fare greater than zero.');return;}
                input.setCustomValidity('');fare.price=amount;fare.updated_total_price=amount;fare.markup=Number((amount-fare.base_price).toFixed(2));
                notice.text('Edit fares directly in the email preview before sending.');
            });node.appendChild(input);
        });
        if(mapped.size!==details.length){notice.text('This email template does not identify every selected fare. Please retry the preview.').show();sendButton.prop('disabled',true);return;}
        notice.hide();sendButton.prop('disabled',false);
    }

    function createTagControl(container, placeholderText){
        var tags=[];
        var wrap=$('<div class="mmt-share-input-wrap">');
        var input=$('<input type="text" class="mmt-tag-input">').attr('placeholder',placeholderText);
        function refresh(){
            wrap.find('.mmt-email-tag').remove();
            tags.forEach(function(item,idx){
                var tag=$('<span class="mmt-email-tag">');
                var label=$('<span class="mmt-email-tag-text">').text(item);
                var rem=$('<span class="mmt-email-tag-remove" aria-label="Remove">&times;</span>').on('click',function(e){
                    e.stopPropagation();tags.splice(idx,1);refresh();
                });
                tag.append(label,rem);input.before(tag);
            });
            input.attr('placeholder',tags.length?'':placeholderText);
        }
        function add(val){
            val=String(val||'').replace(/[,;\s]+/g,' ').trim();
            if(!val)return;
            val.split(' ').forEach(function(piece){
                piece=piece.trim();
                if(piece&&!tags.includes(piece))tags.push(piece);
            });
            refresh();
        }
        input.on('keydown',function(e){
            if(e.key==='Enter'||e.key===','||e.key===';'){
                e.preventDefault();add(input.val());input.val('');
            }else if(e.key==='Backspace'&&!input.val()&&tags.length){
                tags.pop();refresh();
            }
        }).on('blur',function(){add(input.val());input.val('');});
        wrap.append(input).on('click',function(){input.focus();});
        container.append(wrap);
        return {
            getValues:function(){add(input.val());input.val('');return tags.slice();},
            setValues:function(arr){tags=Array.from(new Set(arr||[]));refresh();}
        };
    }

    function createModal(){
        if(modal)return;
        modal=$('<div class="modal fade" id="mmtShareEmailModal" tabindex="-1" role="dialog" aria-labelledby="mmtShareEmailTitle">');
        var content=$('<div class="modal-content">');
        var heading=$('<div class="modal-header">').append(
            $('<h4 id="mmtShareEmailTitle" class="modal-title">'),
            $('<button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>')
        );
        var body=$('<div class="modal-body">'),address=$('<div class="mmt-share-address">');

        // To row with tag pills
        var toRow=$('<div class="mmt-share-address-row">').append($('<label>').text('To'));
        recipientControls.email=createTagControl(toRow,'Enter email address');
        address.append(toRow);

        // Cc row with tag pills
        var ccRow=$('<div class="mmt-share-address-row">').append($('<label>').text('Cc'));
        recipientControls.cc_email=createTagControl(ccRow,'Enter email address');
        address.append(ccRow);

        // Contact number row
        var contactRow=$('<div class="mmt-share-address-row">').append($('<label>').text('Contact number'));
        var contactInput=$('<input type="text" class="mmt-share-contact-input" placeholder="Enter Contact number">');
        contactRow.append(contactInput);
        recipientControls.contact_no={
            getValues:function(){return list(contactInput.val());},
            setValues:function(arr){contactInput.val((arr||[]).join(', '));}
        };
        address.append(contactRow);

        // Subject line box
        address.append($('<div id="mmtShareSubject">'));

        notice=$('<p class="mmt-share-notice" role="status">');
        frame=$('<iframe id="mmtShareEmailFrame" title="Editable flight options email preview" sandbox="allow-same-origin">');
        sendButton=$('<button type="button" class="mmt-share-send">').text('Confirm & Send Updates').on('click',onSendClick);

        var cancelButton=$('<button type="button" class="mmt-share-cancel" data-dismiss="modal">').text('Cancel');
        var footer=$('<div class="modal-footer">').append(cancelButton,sendButton);

        content.append(heading,body.append(address,notice,frame),footer);
        modal.append($('<div class="modal-dialog">').append(content)).appendTo(document.body);
        modal.on('shown.bs.modal',function(){$('.modal-backdrop').last().addClass('mmt-share-backdrop');});
        modal.on('hide.bs.modal',function(event){if(busy)event.preventDefault();});
    }

    function createConfirmModal(){
        if(confirmModal)return;
        confirmModal=$('<div class="modal fade" id="mmtConfirmPriceModal" tabindex="-1" role="dialog" aria-labelledby="mmtConfirmPriceTitle">');
        var content=$('<div class="modal-content">');
        var header=$('<div class="modal-header">').append(
            $('<div class="mmt-confirm-heading">').append(
                $('<h4 id="mmtConfirmPriceTitle" class="modal-title">').text('Confirm Price Changes'),
                $('<p class="mmt-confirm-subtitle">').text('No markup detected')
            ),
            $('<button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>')
        );
        var body=$('<div class="modal-body">').append(
            $('<div class="mmt-confirm-cards">'),
            $('<div class="mmt-confirm-notice">').text('Are you sure you want to proceed with these prices?')
        );
        var reviewBtn=$('<button type="button" class="mmt-confirm-btn-review" data-dismiss="modal">').text('Review');
        var proceedBtn=$('<button type="button" class="mmt-confirm-btn-proceed">').text('Proceed Anyway').on('click',executeSend);
        var footer=$('<div class="modal-footer">').append(reviewBtn,proceedBtn);
        content.append(header,body,footer);
        confirmModal.append($('<div class="modal-dialog">').append(content)).appendTo(document.body);
        confirmModal.on('shown.bs.modal',function(){$('.modal-backdrop').last().addClass('mmt-confirm-backdrop');});
        confirmModal.on('hide.bs.modal',function(event){if(busy)event.preventDefault();});
    }

    function showConfirmPricePopup(){
        createConfirmModal();
        var cardsContainer=confirmModal.find('.mmt-confirm-cards').empty();
        var totalMarkup=0;

        var onwardFlights=draft.flights.onward?.flight_options||[];
        var returnFlights=draft.flights.return?.flight_options||[];

        function renderFlightCard(flight, legBadge, defaultFrom, defaultTo){
            var flightNo=flight.flight_no;
            var route=(flight.from_city_code||defaultFrom)+' \u2192 '+(flight.to_city_code||defaultTo);
            var airline=flight.airline_name;

            flight.fare_details.forEach(function(fare){
                var vendorPrice=Number(fare.base_price||0);
                var ourPrice=Number(fare.price||vendorPrice);
                var markup=ourPrice-vendorPrice;
                totalMarkup+=markup;

                var card=$('<div class="mmt-price-confirm-card">');
                var top=$('<div class="mmt-confirm-card-top">').append(
                    $('<span class="mmt-confirm-leg-badge">').text(legBadge),
                    $('<span class="mmt-confirm-flight-no">').text(flightNo),
                    $('<span class="mmt-confirm-route">').text(route)
                );
                var mid=$('<div class="mmt-confirm-card-mid">').append(
                    $('<span class="mmt-confirm-airline">').text(airline),
                    $('<span class="mmt-confirm-fare-type">').text(fare.fare_type)
                );
                var bottom=$('<div class="mmt-confirm-card-bottom">').append(
                    $('<div class="mmt-confirm-price-col vendor">').append(
                        $('<span class="mmt-confirm-price-lbl">').text('VENDOR PRICE'),
                        $('<span class="mmt-confirm-price-val">').text('\u20b9'+vendorPrice.toLocaleString('en-IN'))
                    ),
                    $('<div class="mmt-confirm-price-col our" style="text-align:right;">').append(
                        $('<span class="mmt-confirm-price-lbl">').text('OUR PRICE'),
                        $('<span class="mmt-confirm-price-val">').text('\u20b9'+ourPrice.toLocaleString('en-IN'))
                    )
                );
                card.append(top,mid,bottom);
                cardsContainer.append(card);
            });
        }

        onwardFlights.forEach(function(fl){
            renderFlightCard(fl, 'ONWARD', draft.route_from_code||'PNQ', draft.route_to_code||'DEL');
        });
        returnFlights.forEach(function(fl){
            renderFlightCard(fl, 'RETURN', draft.route_to_code||'DEL', draft.route_from_code||'PNQ');
        });

        var subtitle=totalMarkup===0?'No markup detected':(totalMarkup>0?'Markup detected: \u20b9'+totalMarkup.toLocaleString('en-IN'):'Discount: \u20b9'+Math.abs(totalMarkup).toLocaleString('en-IN'));
        confirmModal.find('.mmt-confirm-subtitle').text(subtitle);
        confirmModal.modal('show');
    }

    function onSendClick(){
        if(busy||sent)return;
        try{
            draft.email=recipientControls.email.getValues();
            draft.cc_email=recipientControls.cc_email.getValues();
            draft.contact_no=recipientControls.contact_no.getValues();
            if(!draft.email.length)throw new Error('Enter at least one recipient in To.');
            if(draft.email.concat(draft.cc_email).some(function(value){return !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);}))throw new Error('Enter valid email addresses in To and Cc.');
            if(draft.contact_no.some(function(value){return !/^\+?[\d\s()-]{7,20}$/.test(value);}))throw new Error('Enter valid contact numbers.');
            var isRound = window.mmtIsRoundTrip === true || field('trip_type') === 'Round Trip';
            if(isRound){
                var hasOnward = (draft.flights.onward?.flight_options || []).length > 0;
                var hasReturn = (draft.flights.return?.flight_options || []).length > 0;
                if(!hasOnward || !hasReturn){
                    throw new Error('Select both onward and return flights to proceed.');
                }
            }
            var inputs=Array.from(frame[0].contentDocument.querySelectorAll('input[data-share-fare]'));
            if(inputs.length!==fares().length||inputs.some(function(input){return !input.checkValidity()||!input.value;}))throw new Error('Enter a valid fare greater than zero for every selected fare.');

            // Update flight prices
            var allGroups=(draft.flights.onward?.flight_options||[]).concat(draft.flights.return?.flight_options||[]);
            allGroups.forEach(function(flight){
                if(flight.fare_details.length){
                    var cheapest=flight.fare_details.reduce(function(best,fare){return fare.price<best.price?fare:best;});
                    flight.price=cheapest.price;flight.base_price=cheapest.base_price;flight.markup=cheapest.markup;
                }
            });

            // Open confirmation popup (Image 3)
            showConfirmPricePopup();
        }catch(error){
            notice.text(error.message||'Please check recipient and fare details.');
        }
    }

    function showSuccessScreen(){
        if(confirmModal) confirmModal.modal('hide');
        if(modal) modal.modal('hide');
        $('.modal-backdrop').remove();

        var existing=$('#mmtSuccessScreenOverlay');
        if(existing.length) existing.remove();

        var html='<div id="mmtSuccessScreenOverlay" style="position:fixed;top:0;left:0;right:0;bottom:0;z-index:999999;background:rgba(30,27,75,0.72);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:20px;font-family:Arial,sans-serif;">'
            + '<div class="mmt-success-card" style="background:#ffffff;border-radius:24px;width:100%;max-width:440px;box-shadow:0 24px 60px rgba(0,0,0,0.25);padding:42px 32px 36px;text-align:center;position:relative;animation:mmtPopIn 0.35s cubic-bezier(0.175,0.885,0.32,1.275);">'
            + '  <div style="width:140px;height:56px;border-radius:18px;margin:0 auto 22px;background:linear-gradient(135deg,#7c4dff 0%,#905cf6 100%);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 20px rgba(124,77,255,0.35);">'
            + '    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>'
            + '  </div>'
            + '  <h3 style="font-size:24px;font-weight:700;color:#1e1b4b;margin:0 0 12px;letter-spacing:-0.3px;">Email Sent Successfully!</h3>'
            + '  <div style="width:36px;height:3px;background:#905cf6;border-radius:3px;margin:0 auto 16px;"></div>'
            + '  <p style="font-size:14px;color:#64748b;margin:0 0 24px;line-height:1.5;">Flight options have been shared with the<br>client successfully.</p>'
            + '  <div style="display:flex;align-items:center;justify-content:center;gap:12px;margin-bottom:28px;">'
            + '    <span style="display:inline-flex;align-items:center;gap:6px;background:#f5f0ff;color:#7c3aed;font-size:13px;font-weight:600;padding:6px 14px;border-radius:20px;">'
            + '      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg> Email delivered'
            + '    </span>'
            + '    <span style="display:inline-flex;align-items:center;gap:6px;background:#f5f0ff;color:#7c3aed;font-size:13px;font-weight:600;padding:6px 14px;border-radius:20px;">'
            + '      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="transform:rotate(45deg);"><path d="M22 2L11 13"></path><path d="M22 2l-7 20-4-9-9-4 20-7z"></path></svg> option shared'
            + '    </span>'
            + '  </div>'
            + '  <button type="button" id="mmtSuccessCloseTabBtn" style="background:linear-gradient(135deg,#7c4dff 0%,#6366f1 100%);color:#ffffff;border:none;border-radius:12px;padding:12px 38px;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 4px 14px rgba(124,77,255,0.4);outline:none;transition:transform .15s,opacity .15s;">Close Tab</button>'
            + '</div>'
            + '<style>'
            + '@keyframes mmtPopIn { 0% { opacity:0; transform:scale(0.85); } 100% { opacity:1; transform:scale(1); } }'
            + '#mmtSuccessCloseTabBtn:hover { opacity:0.92; transform:translateY(-1px); }'
            + '#mmtSuccessCloseTabBtn:active { transform:translateY(0); }'
            + '</style>'
            + '</div>';

        $('body').append(html);

        $('#mmtSuccessCloseTabBtn').on('click', function(){
            try {
                window.close();
            } catch (e) {}
            setTimeout(function(){
                if (!window.closed) {
                    window.location.href = '/businesstaxivaxi/flight-bookings/1';
                }
            }, 250);
        });
    }

    async function executeSend(){
        if(busy||sent)return;
        try{
            setBusy(true);
            confirmModal.find('.mmt-confirm-btn-proceed').text('Sending\u2026');
            notice.text('Sending selected flight options\u2026');
            draft.htmlContent=frameHtml();
            draft.flag='send';
            await request(draft);
            sent=true;
            confirmModal.modal('hide');
            sendButton.text('Sent').prop('disabled',true);
            notice.text('Flight options sent successfully.');
            showSuccessScreen();
        }catch(error){
            confirmModal.modal('hide');
            notice.text(error.responseJSON&&error.responseJSON.error||error.message||'Could not send flight options. Please retry.');
        }finally{
            setBusy(false);
            if(confirmModal)confirmModal.find('.mmt-confirm-btn-proceed').text('Proceed Anyway');
        }
    }

    async function open(entries){
        if(busy)return;
        currentEntries=entries;
        createModal();
        sent=false;
        sendButton.text('Confirm & Send Updates').prop('disabled',true);
        try{
            draft=buildPayload(entries);
            recipientControls.email.setValues(draft.email);
            recipientControls.cc_email.setValues(draft.cc_email);
            recipientControls.contact_no.setValues(draft.contact_no);
            var route=draft.route_from+' ('+draft.route_from_code+') - '+draft.route_to+' ('+draft.route_to_code+')';
            $('#mmtShareEmailTitle').text((route+' | '+draft.no_of_seats+' passenger'+(draft.no_of_seats==='1'?'':'s')).toUpperCase());
            var isRound = window.mmtIsRoundTrip === true || field('trip_type') === 'Round Trip';
            var datePart = draft.departure_date;
            if(isRound && draft.return_date){
                datePart = draft.departure_date + ' - ' + draft.return_date;
            }
            $('#mmtShareSubject').text((field('reference_no')||draft.booking_id)+' | Flight Options | '+route+' | '+datePart);
            frame.hide().off('load');
            notice.text('Preparing your flight options email\u2026');
            modal.modal('show');
            setBusy(true);
            var result=await request(draft),html=typeof result.data==='string'?result.data:'';
            if(!html.trim())throw new Error('The API did not return an email template.');
            frame.one('load',function(){
                try{setupFrame();}catch(error){notice.text('Email preview could not be loaded. Please retry.');sendButton.prop('disabled',true);}
            });
            frame.attr('srcdoc',sanitize(html)).show();
        }catch(error){
            notice.text(error.responseJSON&&error.responseJSON.error||error.message||'Could not prepare email preview.');
            sendButton.prop('disabled',true);
        }finally{
            busy=false;
            modal.find('.mmt-share-cancel, .close').prop('disabled',false);
        }
    }

    window.MmtFlightShare={open:open,buildPayload:buildPayload};
})(jQuery);
