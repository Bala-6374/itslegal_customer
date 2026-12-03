<?php	
	define("COMMONUTILS_PATH", "/var/www/html/itaforms/globalAPIs/");
	include_once("../../../api/commonFns.php");
	include("../../../api/conParams.php");
	require("../../../api/DBFns.php");

	$ReqBody = json_decode(file_get_contents("php://input"),true);



	$dbConn=GetPDOConnection();
	$returnArr=array();
	try {
	
		$request_id=isset($ReqBody["request_id"])?(int)$ReqBody["request_id"]:0;
		$session_id=isset($ReqBody["session_id"])?(int)$ReqBody["session_id"]:0;
		$session_token=isset($ReqBody["session_token"])? $ReqBody["session_token"]:0;
		
		if(!isset($ReqBody["session_token"]) && !isset($ReqBody["session_id"]) && !isset($ReqBody["session_token"]))
		{
			$returnArr["status"]=2;
			$returnArr["msg"]='Invalid data';
			die (json_encode( $returnArr));
		}		

		$logoutQry="UPDATE visitor_session SET session_status=2,last_ping=NOW() WHERE session_id=:session_id AND session_token=:session_token";
		$TempResults = ExecuteNonQuery($dbConn,$logoutQry,["session_id"=>$session_id,"session_token"=>$session_token]);
		
		$returnArr["status"]=1;
		$returnArr["msg"]='success';
		die (json_encode($returnArr));

	} catch (Exception $e) {
		    $returnArr["status"]=2;
			$returnArr["msg"]='Invalid input';
			die (json_encode( $returnArr));
	}

	echo json_encode($returnArr);

	
	
	
	

	?>
