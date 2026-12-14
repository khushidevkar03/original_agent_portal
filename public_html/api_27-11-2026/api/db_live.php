<?php

	//Local
	const DB_SERVER = "localhost";
	const DB_USER = "taxivaxi_corp";
	const DB_PASSWORD = "+cw3^9!dpTzq";
	const DB = "taxivaxi_corporate";
	
	function secure($str,$sqlHandle)
	{
		$secured = strip_tags($str);
		$secured = htmlspecialchars($secured);
		$secured = mysqli_real_escape_string($sqlHandle,$secured);
		
		return $secured;
	}
?>