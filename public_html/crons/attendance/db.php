<?php

	//Local
	const DB_SERVER = "localhost";
	const DB_USER = "taxivaxi_test";
	const DB_PASSWORD = "nL7SD8XYXDzXUEE5";
	const DB = "taxivaxi_employee_records";
	
	function secure($str,$sqlHandle)
	{
		$secured = strip_tags($str);
		$secured = htmlspecialchars($secured);
		$secured = mysqli_real_escape_string($sqlHandle,$secured);
		
		return $secured;
	}
?>