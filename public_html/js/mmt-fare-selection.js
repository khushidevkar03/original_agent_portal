(function($){
    'use strict';
    var selected=new Map(),minimized=false,expanded=false;
    var tray=$('<aside id="mmtSelectedFlights" hidden aria-label="Selected flights">');
    var header=$('<div class="mmt-selection-header">'),title=$('<h4>'),actions=$('<div class="mmt-selection-actions">');
    var body=$('<div class="mmt-selection-body">');
    var onwardGroup=$('<div class="mmt-selection-group-block mmt-onward-group">');
    var onwardTitle=$('<p class="mmt-selection-group">').text('Onward Flights');
    var onwardItems=$('<div class="mmt-selection-items mmt-onward-items">');
    onwardGroup.append(onwardTitle,onwardItems);

    var returnGroup=$('<div class="mmt-selection-group-block mmt-return-group">');
    var returnTitle=$('<p class="mmt-selection-group">').text('Return Flights');
    var returnItems=$('<div class="mmt-selection-items mmt-return-items">');
    returnGroup.append(returnTitle,returnItems);

    var warningNotice=$('<div class="mmt-selection-warning" style="display:none;">').text('Select both onward and return flights to proceed.');
    var status=$('<p class="mmt-selection-status" role="status">');

    function isRoundTrip(){
        var form=document.querySelector('form[id^="search_form_"]');
        var tripInput=form&&form.querySelector('[name="trip_type"]');
        var trip=tripInput?tripInput.value.trim():'';
        return window.mmtIsRoundTrip===true||trip==='Round Trip';
    }

    function key(option,fare){return option.flightNumber+'|'+option.departure+'|'+(fare.basic ? '__basic__' : fare.name.trim().replace(/\s+/g,' ').toLowerCase());}
    function money(value){return new Intl.NumberFormat('en-IN',{style:'currency',currency:'INR',maximumFractionDigits:0}).format(value);}
    function time(value){return new Date(value).toLocaleTimeString('en-IN',{timeZone:'Asia/Kolkata',hour:'2-digit',minute:'2-digit'});}
    function text(){
        var route=window.mmtDisplayRoute||{},date=window.mmtDisplayDate||'';
        var lines=['Flight options',[(route.from||''),(route.to||'')].filter(Boolean).join(' to ')+' | '+date,''];
        selected.forEach(function(item){
            var leg = item.option.isReturn ? '[Return Flight] ' : (isRoundTrip() ? '[Onward Flight] ' : '');
            lines.push(leg + item.option.airline+' '+item.option.flightNumber,
                time(item.option.departure)+' - '+time(item.option.arrival)+' (IST)',
                item.fare.name+' | Displayed fare: '+money(item.fare.totalFare));
            if(item.fare.baggage)lines.push('Baggage: '+item.fare.baggage);
            if(item.fare.rules)lines.push('Fare rules: '+item.fare.rules);
            if(item.fare.seatMeals)lines.push('Seat & meals: '+item.fare.seatMeals);
            lines.push('');
        });
        lines.push('Captured MMT fares are subject to availability. Confirm the total for all passengers before booking.');
        return lines.join('\n');
    }
    async function copy(){
        try{
            if(navigator.clipboard&&window.isSecureContext)await navigator.clipboard.writeText(text());
            else{
                var input=document.createElement('textarea');input.value=text();input.style.position='fixed';input.style.opacity='0';document.body.appendChild(input);input.select();
                var copied=document.execCommand('copy');input.remove();if(!copied)throw new Error('Copy unavailable');
            }
            status.text('Selected flight options copied.');
        }catch(error){status.text('Open Share Flight Options to select and copy the preview text.');}
    }
    function download(){
        var url=URL.createObjectURL(new Blob([text()],{type:'text/plain;charset=utf-8'}));
        var link=document.createElement('a');link.href=url;link.download='selected-flight-options.txt';link.click();setTimeout(function(){URL.revokeObjectURL(url);},1000);
    }
    var icons={
        'fa-copy':'<rect x="8" y="3" width="12" height="15" rx="1"/><path d="M4 7v14h12"/>',
        'fa-download':'<path d="M12 3v12m-5-5 5 5 5-5M4 20h16"/>',
        'fa-expand':'<path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/>',
        'fa-minus':'<path d="M5 12h14"/>'
    };
    function action(label,icon,callback){return $('<button type="button">').attr('aria-label',label).attr('title',label).append($('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+icons[icon]+'</svg>')).on('click',callback);}
    actions.append(action('Copy selected options','fa-copy',copy),action('Download selected options','fa-download',download),action('Expand selected flights','fa-expand',function(){expanded=!expanded;tray.toggleClass('is-expanded',expanded);}),action('Minimize or restore selected flights','fa-minus',function(){minimized=!minimized;body.toggle(!minimized);}));
    header.append(title,actions);
    var share=$('<button type="button" class="mmt-selection-share">').text('Share Flight Options').on('click',function(){
        if(isRoundTrip()){
            var hasOnward=Array.from(selected.values()).some(function(item){return !item.option.isReturn;});
            var hasReturn=Array.from(selected.values()).some(function(item){return Boolean(item.option.isReturn);});
            if(!hasOnward||!hasReturn){
                warningNotice.show();
                return;
            }
        }
        if(window.MmtFlightShare){window.MmtFlightShare.open(Array.from(selected.values()).map(function(item){return {option:JSON.parse(JSON.stringify(item.option)),fare:JSON.parse(JSON.stringify(item.fare))};}));return;}
        status.text('Please refresh the page to load flight sharing.');
    });
    body.append(onwardGroup,returnGroup,$('<div class="mmt-selection-footer">').append(share,warningNotice),status);
    tray.append(header,body).appendTo(document.body);

    function createItem(item,id){
        var code=item.option.flightNumber.split('-')[0];
        var logo=$('<img alt="">').attr('src','https://devapi.taxivaxi.com/airline_logo_images/'+encodeURIComponent(code)+'.png').attr('referrerpolicy','no-referrer').on('error',function(){$(this).replaceWith($('<span aria-hidden="true">').text(code));});
        var price=$('<div class="mmt-selection-price">').append($('<strong>').text('INR '+Number(item.fare.totalFare).toFixed(2)),$('<small>').text(item.fare.name));
        if(item.updated)price.append($('<small class="mmt-price-updated">').text('Fare updated \u2014 review'));
        var remove=$('<button type="button" class="mmt-selection-remove">').attr('aria-label','Remove '+item.option.flightNumber+' '+item.fare.name).text('\u00d7').on('click',function(){
            selected.delete(id);
            render();
            if(window.renderMmtFlightOptions)window.renderMmtFlightOptions();
        });
        return $('<div class="mmt-selection-item">').append(logo,$('<div>').append($('<strong>').text(item.option.airline+' '+item.option.flightNumber),$('<small>').text(time(item.option.departure)+' - '+time(item.option.arrival))),price,remove);
    }

    function render(){
        tray.prop('hidden',selected.size===0);
        title.text('SELECTED FLIGHTS ('+selected.size+')');
        onwardItems.empty();
        returnItems.empty();

        var isRound = isRoundTrip();
        var onwardCount = 0, returnCount = 0;

        selected.forEach(function(item,id){
            var el = createItem(item,id);
            if(item.option && item.option.isReturn){
                returnItems.append(el);
                returnCount++;
            }else{
                onwardItems.append(el);
                onwardCount++;
            }
        });

        if(isRound){
            onwardGroup.toggle(onwardCount > 0);
            returnGroup.toggle(returnCount > 0);

            var isComplete = (onwardCount > 0 && returnCount > 0);
            share.prop('disabled', !isComplete).toggleClass('is-disabled', !isComplete);
            warningNotice.toggle(!isComplete);
        }else{
            onwardGroup.show();
            returnGroup.hide();
            share.prop('disabled', selected.size === 0).removeClass('is-disabled');
            warningNotice.hide();
        }
    }
    window.isMmtFareSelected=function(option,fare){return selected.has(key(option,fare));};
    window.toggleMmtFareSelection=function(option,fare,checked){if(checked)selected.set(key(option,fare),{option:{...option},fare:{...fare}});else selected.delete(key(option,fare));render();};
    window.resetMmtFareSelection=function(){selected.clear();status.text('');render();};
    window.syncMmtFareSelection=function(options){
        selected.forEach(function(item){var option=options.find(function(value){return value.flightNumber===item.option.flightNumber&&value.departure===item.option.departure;});
            var fare=option && item.fare.basic ? {...item.fare,totalFare:option.totalFare,rules:option.fareRules||'',baggage:option.baggage||''} : (option&&option.fareOptions&&option.fareOptions.find(function(value){return key(option,value)===key(item.option,item.fare);}));
            if(fare){item.updated=item.updated||item.fare.totalFare!==fare.totalFare;item.option={...option};item.fare={...fare};}
        });render();
    };
})(jQuery);
