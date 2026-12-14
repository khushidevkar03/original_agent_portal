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
	this.render = function(booking_id, amount, adjustment, igst, sgst, cgst, tds, payable, total_advance_paid){

		var amount_after_tax = parseFloat(amount)+(parseFloat(igst)+parseFloat(sgst)+parseFloat(cgst));
		var amount_payable_after_tds = parseFloat(payable);
		var amount_paid = parseFloat(total_advance_paid);
		var amount_remaining = amount_payable_after_tds - amount_paid;

		$('#modal-body').html('<form id="advance_form" method="get"><table class="table table-bordered"><tr><th>Amount: </th><td><input class="form-control" readonly type="text" value="'+amount+'"/></td></tr><tr><th>IGST: </th><td><input class="form-control" readonly type="text" value="'+igst+'"/></td></tr><tr><th>SGST: </th><td><input class="form-control" readonly type="text" value="'+sgst+'"/></td></tr><tr><th>CGST: </th><td><input class="form-control" readonly type="text" value="'+cgst+'"/></td></tr><tr><th>Total: </th><td><input class="form-control" readonly type="text" value="'+amount_after_tax+'"/></td></tr><tr><th><hr>Adjustment: </th><td><input class="form-control" readonly type="text" value="'+adjustment+'"/></td></tr><tr><th>TDS: </th><td><input class="form-control" readonly type="text" value="'+tds+'"/></td></tr><tr><th>Total Payable: </th><td><input class="form-control" readonly type="text" value="'+payable+'"/></td></tr><tr><th>Advance/Partial Paid: </th><td><input class="form-control" readonly type="text" value="'+amount_paid+'"/></td></tr><tr><th>Remaining Amount Payable: </th><td><input class="form-control" readonly type="text" value="'+amount_remaining+'"/></td></tr><tr><th><hr>Advance to Pay: </th><td><input class="form-control" id="op_advance" type="text"/></td></tr><tr><th>Date of Payment: </th><td><input class="form-control" id="op_advance_date" type="text"/></td></tr><tr><th>From Account: </th><td><input class="form-control" id="op_from_account" type="text"/></td></tr><tr><th>To Account: </th><td><input class="form-control" id="op_to_account" type="text"/></td></tr><tr><th>Transaction Id: </th><td><input class="form-control" id="op_transaction_id" type="text"/></td></tr></table></form>');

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
	this.render = function(booking_ids, amount, adjustment, igst, sgst, cgst, tds, payable, total_advance_paid, operator_id, bill_number){

		var amount_after_tax = parseFloat(amount)+(parseFloat(igst)+parseFloat(sgst)+parseFloat(cgst));
		var amount_payable_after_tds = parseFloat(payable);
		var amount_paid = parseFloat(total_advance_paid);
		var amount_remaining = amount_payable_after_tds - amount_paid;

		$('#modal-body').html('<form id="partial_form" method="get"><table class="table table-bordered"><tr><th>Amount: </th><td><input class="form-control" readonly type="text" value="'+amount+'"/></td></tr><tr><th>IGST: </th><td><input class="form-control" readonly type="text" value="'+igst+'"/></td></tr><tr><th>SGST: </th><td><input class="form-control" readonly type="text" value="'+sgst+'"/></td></tr><tr><th>CGST: </th><td><input class="form-control" readonly type="text" value="'+cgst+'"/></td></tr><tr><th>Total: </th><td><input class="form-control" readonly type="text" value="'+amount_after_tax+'"/></td></tr><tr style="border: solid 2px #FF0000"><th>Adjustment: </th><td><input class="form-control" readonly type="text" value="'+adjustment+'"/></td></tr><tr style="border: solid 2px #000"><th>TDS: </th><td><input class="form-control" readonly type="text" value="'+tds+'"/></td></tr><tr><th>Total Payable: </th><td><input class="form-control" readonly type="text" value="'+payable+'"/></td></tr><tr style="border: solid 2px #00FF00"><th>Advance/Partial Paid: </th><td><input class="form-control" readonly type="text" value="'+amount_paid+'"/></td></tr><tr><th>Remaining Amount Payable: </th><td><input class="form-control" readonly id="remaining_partial" type="text" value="'+amount_remaining+'"/></td></tr><tr><th>Amount to Pay: </th><td><input class="form-control" id="op_requested_amount_partial" type="text"/></td></tr><tr><th>Due date for Payment: </th><td><input class="form-control" id="op_requested_date_of_payment_partial" type="date"/></td></tr><tr><th>Account No: </th><td><textarea id="op_requested_account_no_partial"></textarea></td></tr><tr><th>Comment: </th><td><textarea id="op_request_comment_partial"></textarea><input class="form-control" type="hidden" id="booking_ids_partial" value="'+booking_ids+'" /><input class="form-control" type="hidden" id="operator_id_partial" value="'+operator_id+'" /><input class="form-control" type="hidden" id="bill_number_partial" value="'+bill_number+'" /></td></tr></table></form>');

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
	this.render = function(booking_ids, amount, adjustment, igst, sgst, cgst, tds, payable, total_advance_paid, operator_id, bill_number){
		console.log(booking_ids);
		var amount_after_tax = parseFloat(amount)+(parseFloat(igst)+parseFloat(sgst)+parseFloat(cgst));
		var amount_payable_after_tds = parseFloat(payable);
		var amount_paid = parseFloat(total_advance_paid);
		var amount_remaining = amount_payable_after_tds - amount_paid;

		$('#modal-body').html('<form id="partial_form" method="get">Amount: <input class="form-control" readonly type="text" value="'+amount+'"/><br>IGST: <input class="form-control" readonly type="text" value="'+igst+'"/><br>SGST: <input class="form-control" readonly type="text" value="'+sgst+'"/><br>CGST: <input class="form-control" readonly type="text" value="'+cgst+'"/><br>Total: <input class="form-control" readonly type="text" value="'+amount_after_tax+'"/><br><hr>Adjustment: <input class="form-control" readonly type="text" value="'+adjustment+'"/><br>TDS: <input class="form-control" readonly type="text" value="'+tds+'"/><br>Total Payable: <input class="form-control" readonly type="text" value="'+payable+'"/><br><hr>Advance/Partial Paid: <input class="form-control" readonly type="text" value="'+amount_paid+'"/><br>Remaining Amount Payable: <input class="form-control" readonly id="remaining_partial" type="text" value="'+amount_remaining+'"/><br><hr>Amount to Pay: <input class="form-control" id="op_amount_paying_partial" type="text"/><br>Date of Payment: <input class="form-control" id="op_advance_date_partial" type="text"/><br>From Account: <input class="form-control" id="op_from_account_partial" type="text"/><br>To Account: <input class="form-control" id="op_to_account_partial" type="text"/><br>Transaction Id: <input class="form-control" id="op_transaction_id_partial" type="text"/><input class="form-control" type="hidden" id="booking_ids_partial" value="'+booking_ids+'" /><input class="form-control" type="hidden" id="operator_id_partial" value="'+operator_id+'" /><input class="form-control" type="hidden" id="bill_number_partial" value="'+bill_number+'" /></form>');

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
