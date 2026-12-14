<?php

	//Local
	const DB_SERVER = "localhost";
	const DB_USER = "taxivaxi_corporate_test";
	const DB_PASSWORD = "HyTHiFqn3RfK";
	const DB = "taxivaxi_corporate_test";
	
	function secure($str,$sqlHandle)
	{
		$secured = strip_tags($str);
		$secured = htmlspecialchars($secured);
		$secured = mysqli_real_escape_string($sqlHandle,$secured);
		
		return $secured;
	}
?>