/*function CustomConfirm(){
	this.render = function(dialog, op){
		var winW = window.innerWidth;
	    var winH = window.innerHeight;
		var dialogoverlay = document.getElementById('dialogoverlay');
	    var dialogbox = document.getElementById('dialogbox');
		dialogoverlay.style.display = "block";
	    dialogoverlay.style.height = winH+"px";
		dialogbox.style.left = (winW/2) - (550 * .5)+"px";
	    dialogbox.style.top = "100px";
	    dialogbox.style.display = "block";

		document.getElementById('dialogboxhead').innerHTML = "Confirm that action";
	    document.getElementById('dialogboxbody').innerHTML = dialog;
		document.getElementById('dialogboxfoot').innerHTML = '<button onclick="Confirm.yes(\''+op+'\')">Yes</button> <button onclick="Confirm.no()">No</button>';
	}
	this.no = function(){
		document.getElementById('dialogbox').style.display = "none";
		document.getElementById('dialogoverlay').style.display = "none";
	}
	this.yes = function(op){
		window.location.assign(op);
	}
}
var Confirm = new CustomConfirm();*/
function CustomConfirm(){
	this.render = function(dialog, op){
		/*e.preventDefault();*/

		$('#modal-body').html(dialog)
	    $('.a').attr("href", op);

		$('.dialogboxfoot').html('<button class="btn btn-primary" onclick="Confirm.yes(\''+op+'\')">Yes</button>');
		$('#myModal').modal('show');
	}
	this.no = function(){
		document.getElementById('dialogbox').style.display = "none";
		document.getElementById('dialogoverlay').style.display = "none";
	}
	this.yes = function(op){
		window.location.assign(op);
	}
}
var Confirm = new CustomConfirm();

function CustomConfirmEdit(){
	this.render = function(dialog){
		/*e.preventDefault();*/

		$('#modal-body').html(dialog)

		$('.dialogboxfoot').html('<button class="btn btn-primary" onclick="Confirm.yes()">Yes</button>');
		$('#myModal').modal('show');
	}
	this.no = function(){
		document.getElementById('dialogbox').style.display = "none";
		document.getElementById('dialogoverlay').style.display = "none";
	}
	this.yes = function(){
		document.getElementById("edit_form").submit();
	}
}
var ConfirmEdit = new CustomConfirmEdit();

function CustomAdvance(){
	this.render = function(booking_id, amount, adjustment, tax, sbc, kkc, tds, payable, total_advance_paid){

		var amount_after_tax = parseFloat(amount)+(parseFloat(tax)+parseFloat(sbc)+parseFloat(kkc));
		var amount_payable_after_tds = parseFloat(payable);
		var amount_paid = parseFloat(total_advance_paid);
		var amount_remaining = amount_payable_after_tds - amount_paid;

		$('#modal-body').html('<form id="advance_form" method="get">Amount: <input readonly type="text" value="'+amount+'"/><br>Service Tax: <input readonly type="text" value="'+tax+'"/><br>SBC: <input readonly type="text" value="'+sbc+'"/><br>KKC: <input readonly type="text" value="'+kkc+'"/><br>Total: <input readonly type="text" value="'+amount_after_tax+'"/><br><hr>Adjustment: <input readonly type="text" value="'+adjustment+'"/><br>TDS: <input readonly type="text" value="'+tds+'"/><br>Total Payable: <input readonly type="text" value="'+payable+'"/><br><hr>Advance/Partial Paid: <input readonly type="text" value="'+amount_paid+'"/><br>Remaining Amount Payable: <input readonly type="text" value="'+amount_remaining+'"/><br><hr>Advance to Pay: <input id="op_advance" type="text"/><br>Date of Payment: <input id="op_advance_date" type="text"/><br>From Account: <input id="op_from_account" type="text"/><br>To Account: <input id="op_to_account" type="text"/><br>Transaction Id: <input id="op_transaction_id" type="text"/></form>');

		$('.dialogboxfoot').html('<button class="btn btn-primary" onclick="Advance.yes('+booking_id+')">Yes</button>');
		$('#myModal').modal('show');
	}
	this.no = function(){
		document.getElementById('dialogbox').style.display = "none";
		document.getElementById('dialogoverlay').style.display = "none";
	}
	this.yes = function(booking_id){
		// document.getElementById("advance-show-amount").value = 'nmb';
		// document.getElementById("edit_form").submit();
		document.getElementById("amount_paid_"+booking_id).value = document.getElementById("op_advance").value;
		document.getElementById("date_of_payment_"+booking_id).value = document.getElementById("op_advance_date").value;
		document.getElementById("from_account_"+booking_id).value = document.getElementById("op_from_account").value;
		document.getElementById("to_account_"+booking_id).value = document.getElementById("op_to_account").value;
		document.getElementById("transaction_id_"+booking_id).value = document.getElementById("op_transaction_id").value;

		document.getElementById("advance_form_"+booking_id).submit();
	}
}
var Advance = new CustomAdvance();

function CustomPartial(){
	this.render = function(booking_ids, amount, adjustment, tax, sbc, kkc, tds, payable, total_advance_paid, operator_id, bill_number){

		var amount_after_tax = parseFloat(amount)+(parseFloat(tax)+parseFloat(sbc)+parseFloat(kkc));
		var amount_payable_after_tds = parseFloat(payable);
		var amount_paid = parseFloat(total_advance_paid);
		var amount_remaining = amount_payable_after_tds - amount_paid;

		$('#modal-body').html('<form id="partial_form" method="get">Amount: <input readonly type="text" value="'+amount+'"/><br>Service Tax: <input readonly type="text" value="'+tax+'"/><br>SBC: <input readonly type="text" value="'+sbc+'"/><br>KKC: <input readonly type="text" value="'+kkc+'"/><br>Total: <input readonly type="text" value="'+amount_after_tax+'"/><br><hr>Adjustment: <input readonly type="text" value="'+adjustment+'"/><br>TDS: <input readonly type="text" value="'+tds+'"/><br>Total Payable: <input readonly type="text" value="'+payable+'"/><br><hr>Advance/Partial Paid: <input readonly type="text" value="'+amount_paid+'"/><br>Remaining Amount Payable: <input readonly id="remaining_partial" type="text" value="'+amount_remaining+'"/><br><hr>Amount to Pay: <input id="op_requested_amount_partial" type="text"/><br>Due date for Payment: <input id="op_requested_date_of_payment_partial" type="date"/><br>Account No: <textarea id="op_requested_account_no_partial"></textarea><br>Comment: <textarea id="op_request_comment_partial"></textarea><input type="hidden" id="booking_ids_partial" value="'+booking_ids+'" /><input type="hidden" id="operator_id_partial" value="'+operator_id+'" /><input type="hidden" id="bill_number_partial" value="'+bill_number+'" /></form>');

		$('.dialogboxfoot').html('<button class="btn btn-primary" onclick="Partial.yes()">Yes</button>');
		$('#myModal').modal('show');
	};
	this.no = function(){
		document.getElementById('dialogbox').style.display = "none";
		document.getElementById('dialogoverlay').style.display = "none";
	};
	this.yes = function(){
		document.getElementById("booking_ids").value = document.getElementById("booking_ids_partial").value;
		document.getElementById("operator_id").value = document.getElementById("operator_id_partial").value;
		document.getElementById("bill_number").value = document.getElementById("bill_number_partial").value;
		document.getElementById("requested_amount").value = document.getElementById("op_requested_amount_partial").value;
		document.getElementById("requested_account_no").value = document.getElementById("op_requested_account_no_partial").value;
		document.getElementById("request_comment").value = document.getElementById("op_request_comment_partial").value;
		document.getElementById("requested_date_of_payment").value = document.getElementById("op_requested_date_of_payment_partial").value;

		// document.getElementById("advance_form_13300").submit();
		document.getElementById("partial_form_submit").submit();
	};
}
var Partial = new CustomPartial();

function CustomPartialTwo(){
	this.render = function(booking_ids, amount, adjustment, tax, sbc, kkc, tds, payable, total_advance_paid, operator_id, bill_number){
		console.log(booking_ids);
		var amount_after_tax = parseFloat(amount)+(parseFloat(tax)+parseFloat(sbc)+parseFloat(kkc));
		var amount_payable_after_tds = parseFloat(payable);
		var amount_paid = parseFloat(total_advance_paid);
		var amount_remaining = amount_payable_after_tds - amount_paid;

		$('#modal-body').html('<form id="partial_form" method="get">Amount: <input readonly type="text" value="'+amount+'"/><br>Service Tax: <input readonly type="text" value="'+tax+'"/><br>SBC: <input readonly type="text" value="'+sbc+'"/><br>KKC: <input readonly type="text" value="'+kkc+'"/><br>Total: <input readonly type="text" value="'+amount_after_tax+'"/><br><hr>Adjustment: <input readonly type="text" value="'+adjustment+'"/><br>TDS: <input readonly type="text" value="'+tds+'"/><br>Total Payable: <input readonly type="text" value="'+payable+'"/><br><hr>Advance/Partial Paid: <input readonly type="text" value="'+amount_paid+'"/><br>Remaining Amount Payable: <input readonly id="remaining_partial" type="text" value="'+amount_remaining+'"/><br><hr>Amount to Pay: <input id="op_amount_paying_partial" type="text"/><br>Date of Payment: <input id="op_advance_date_partial" type="text"/><br>From Account: <input id="op_from_account_partial" type="text"/><br>To Account: <input id="op_to_account_partial" type="text"/><br>Transaction Id: <input id="op_transaction_id_partial" type="text"/><input type="hidden" id="booking_ids_partial" value="'+booking_ids+'" /><input type="hidden" id="operator_id_partial" value="'+operator_id+'" /><input type="hidden" id="bill_number_partial" value="'+bill_number+'" /></form>');

		$('.dialogboxfoot').html('<button class="btn btn-primary" onclick="PartialTwo.yes('+ "'" + booking_ids + "'" +')">Yes</button>');
		$('#myModal').modal('show');
	};
	this.no = function(){
		document.getElementById('dialogbox').style.display = "none";
		document.getElementById('dialogoverlay').style.display = "none";
	};
	this.yes = function(booking_ids){
		document.getElementById("booking_ids_"+booking_ids).value = document.getElementById("booking_ids_partial").value;
		document.getElementById("operator_id_"+booking_ids).value = document.getElementById("operator_id_partial").value;
		document.getElementById("bill_number_"+booking_ids).value = document.getElementById("bill_number_partial").value;
		document.getElementById("amount_paid_"+booking_ids).value = document.getElementById("op_amount_paying_partial").value;
		document.getElementById("from_account_"+booking_ids).value = document.getElementById("op_from_account_partial").value;
		document.getElementById("to_account_"+booking_ids).value = document.getElementById("op_to_account_partial").value;
		document.getElementById("transaction_id_"+booking_ids).value = document.getElementById("op_transaction_id_partial").value;
		document.getElementById("date_of_payment_"+booking_ids).value = document.getElementById("op_advance_date_partial").value;
		document.getElementById("remaining_"+booking_ids).value = document.getElementById("remaining_partial").value;

		// document.getElementById("advance_form_13300").submit();
		document.getElementById("partial_form_submit_"+booking_ids).submit();
	};
}
var PartialTwo = new CustomPartialTwo();
