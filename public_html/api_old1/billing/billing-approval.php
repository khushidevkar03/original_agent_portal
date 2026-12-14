<html>
<head>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>

.btn{
padding:12px 20px;
border:none;
color:#fff;
border-radius:5px;
cursor:pointer;
}

.approve{
background:#0d6efd;
}

.reject{
background:#dc3545;
}

.btn:disabled{
background:#ccc;
cursor:not-allowed;
}

</style>

</head>

<body>

<h3>Please confirm your action</h3>

<button id="approveBtn" class="btn approve">Approve</button>
<button id="rejectBtn" class="btn reject">Reject</button>

<script>

const urlParams = new URLSearchParams(window.location.search);

let bill_id = urlParams.get('bill_id');
let admin_id = urlParams.get('admin_id');
let action = urlParams.get('action');

if(action=="approve"){
    callAPI("approve");
}

if(action=="reject"){
    callAPI("reject");
}

function callAPI(type)
{

$("#approveBtn").prop("disabled",true);
$("#rejectBtn").prop("disabled",true);

$.ajax({

url:"https://demo.taxivaxi.com/api/billingApproval",
type:"POST",

data:{
action:type,
bill_id:bill_id,
admin_id:admin_id
},

success:function(res){

alert("Response recorded successfully");

}

});

}

</script>

</body>
</html>