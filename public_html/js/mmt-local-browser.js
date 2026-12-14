(function($) {
    'use strict';
    var generation=0,timer=null,job=null,revision=-1,failures=0;
    var fareQueue=Promise.resolve();
    function status(text) {$('#mmtConnectionNotice').show();$('#mmtConnectorStatus').text(text);}
    function loading(state,text,progress) {if(window.showMmtFareLoading)window.showMmtFareLoading(state,text,progress);}
    function api(data) {
        data.csrf_token=$('#mmtFlightResultsModal').attr('data-csrf');
        var timeoutMs = data.operation==='fares' ? 40000 : 30000;
        return $.ajax({url:$('#mmtFlightResultsModal').attr('data-browser-url'),type:'POST',data:data,dataType:'json',timeout:timeoutMs});
    }
    function errorText(error) {
        if(error.responseJSON?.error)return error.responseJSON.error;
        if(error.message)return error.message;
        if(error.statusText==='timeout')return 'MMT browser proxy took too long to respond. Retrying...';
        if(error.status===0)return 'Could not reach the Taxivaxi MMT proxy on this site. Check that /taxivaxi/mmt-browser is available, then check the PHP logs and MMT browser service.';
        if(error.status===401)return 'Your Taxivaxi session expired. Log in again, then restart the MMT flight search.';
        if(error.status===404)return 'The local MMT proxy route was not found. Refresh the portal page and restart the search.';
        if(error.statusText==='parsererror')return 'The local MMT proxy returned a non-JSON response (HTTP '+(error.status||'unknown')+'). Refresh the portal session and retry.';
        if(error.status)return 'The local MMT proxy request failed (HTTP '+error.status+'). '+(error.statusText||'Retry the search.');
        return 'The MMT browser service could not be reached. Check the configured cPanel Node.js app or local XAMPP service, then retry.';
    }
    window.stopMmtLocalPolling=function() {generation++;clearTimeout(timer);timer=null;job=null;};
    async function fetchFlightFares(option,requestedGeneration) {
        if(requestedGeneration!==generation)throw new Error('The search changed. Select the flight again.');
        if(!job)throw new Error('Start the MMT search again before loading fares.');
        var run=generation;
        var result=await api({operation:'fares',job_id:job.id,flight_number:option.flightNumber,departure:option.departure});
        if(run!==generation)throw new Error('The search changed. Select the flight again.');
        if(!result.success||!result.flight)throw new Error(result.error||'MMT fare details are not available yet.');
        if(!Array.isArray(result.flight.fareOptions)||!result.flight.fareOptions.length)throw new Error('MMT returned no readable fare variants. Please retry.');
        var options=window.mmtFlightOptions.map(function(item){return item.flightNumber===result.flight.flightNumber&&item.departure===result.flight.departure?result.flight:item;});
        if(!window.setMmtFlightOptions(window.mmtFlightBookingId,options))throw new Error('The fare details could not be verified.');
    }
    window.loadMmtFlightFares=function(option){
        var run=generation;
        var result=fareQueue.then(function(){return fetchFlightFares(option,run);});
        fareQueue=result.catch(function(){});
        return result;
    };
    window.startMmtLocalSearch=async function(bookingId,url) {
        window.stopMmtLocalPolling();var run=generation;
        revision=-1;failures=0;
        loading('opening');
        status('Connecting to MMT browser session...');
        for (var attempt = 0; attempt < 2; attempt++) {
            try {
                var result=await api({operation:'start',search_url:url});
                if(run!==generation)return;
                if(!result.success||!result.job)throw new Error(result.error||'MMT browser could not start.');
                job={id:result.job.id,bookingId:bookingId,url:url};
                status(result.job.message);
                loading(result.job.state || 'opening',result.job.message,result.job.progress);
                timer=setTimeout(function(){poll(run);},1500);
                return;
            }catch(error){
                if(run!==generation)return;
                if(attempt===0 && (error.status===0 || error.status===503)) {
                    status('Starting MMT browser service...');
                    await new Promise(function(r){setTimeout(r, 900);});
                    continue;
                }
                status(errorText(error));loading('error',errorText(error));
            }
        }
    };
    async function poll(run) {
        if(run!==generation||!job)return;
        var selected=job;
        try {
            var result=await api({operation:'status',job_id:selected.id});
            if(run!==generation)return;
            if(!result.success||!result.job)throw new Error(result.error||'Browser search unavailable.');
            var capture=result.job;
            if(selected.bookingId!==window.mmtFlightBookingId||window.buildMmtFlightResultsUrl(document.getElementById('search_form_'+selected.bookingId))!==selected.url)throw new Error('Booking changed. Start the MMT search again.');
            status(capture.message);
            loading(capture.state,capture.message,capture.progress);
            if(capture.state==='ready'&&capture.revision!==revision) {
                var expected=new URL(selected.url),actual=new URL(capture.sourceUrl);
                if(actual.origin!==expected.origin||actual.pathname!==expected.pathname||['itinerary','tripType','paxType','cabinClass'].some(function(key){return actual.searchParams.get(key)!==expected.searchParams.get(key);}))throw new Error('The browser results do not match this booking.');
                if(!window.setMmtFlightOptions(selected.bookingId,capture.options))throw new Error('Flight cards could not be verified. Restart the MMT search.');
                revision=capture.revision;
                status(capture.message+' Displayed fares may be per passenger; confirm totals and fare rules on MMT before quoting.');
                if(window.updateMmtLoadProgress)window.updateMmtLoadProgress(capture.state,capture.message,capture.progress);
            }
            failures=0;
            if(['expired','stopped'].includes(capture.state))return;
        }catch(error){
            if(run!==generation)return;
            var msg = errorText(error);
            // Stop polling permanently if session expired or search job no longer exists on server
            if (error.status === 401 || error.status === 403 || error.status === 404 || error.status === 422 || /search session not found|start this booking search again|session expired/i.test(msg)) {
                window.stopMmtLocalPolling();
                status(msg);
                loading('error', msg);
                return;
            }
            failures++;
            var isTransient = (!error.status || error.status === 503 || error.status === 0 || error.statusText === 'timeout' || /service is unavailable|cannot reach|took too long/i.test(msg));
            if (isTransient && failures < 8) {
                status('Connecting to MMT browser session...');
                if (revision < 0) loading('loading', 'Waiting for MMT browser session...');
            } else {
                status(msg);
                if (revision < 0) loading('error', msg);
                if(failures>=10){
                    timer=setTimeout(function(){poll(run);},10000);
                    return;
                }
            }
        }
        timer=setTimeout(function(){poll(run);}, failures>0 ? 1500 : (revision<0 ? 800 : 1500));
    }
    $('#mmtResultsPortalLink').on('click',function(event){
        event.preventDefault();
        try {
            if(window.mmtFlightBookingId===null)throw new Error('Use Search on a booking row first.');
            window.startMmtLocalSearch(window.mmtFlightBookingId,window.buildMmtFlightResultsUrl(document.getElementById('search_form_'+window.mmtFlightBookingId)));
        }catch(error){status(error.message);}
    });
    $('#mmtStopReading').on('click',async function(){
        var selected=job;window.stopMmtLocalPolling();
        if(selected){try{await api({operation:'stop',job_id:selected.id});}catch{}}
        status('Automatic reading stopped. Existing flight cards remain; restart search to read again.');
    });
    $('#mmtFlightResultsModal').on('hidden.bs.modal',function(){window.stopMmtLocalPolling();});
    $(window).on('pagehide',function(){window.stopMmtLocalPolling();});
})(jQuery);
