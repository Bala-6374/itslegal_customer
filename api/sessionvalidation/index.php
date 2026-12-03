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

		$SessionQry="SELECT CONCAT(COALESCE(d.first_name, ''), ' ', COALESCE(d.last_name, '')) AS customer ,v.session_id,v.session_token,v.document_key,m.email_id FROM visitor_session v 
		LEFT JOIN request_master m ON v.request_id=m.request_id 
		LEFT JOIN request_details d ON m.request_id=d.request_id WHERE v.request_id=:request_id AND v.session_id=:session_id AND v.session_token=:session_token AND v.session_status=1 AND d.child_request_id=1";
		$resultSession = ExecuteReader($dbConn,$SessionQry,["request_id"=>$request_id,"session_id"=>$session_id,"session_token"=>$session_token]);
			
		if(count($resultSession)==0){
			$returnArr["status"]=2;
			$returnArr["msg"]='Invalid Session';
			die (json_encode( $returnArr));
		}		

		$returnArr["status"]=1;
		$returnArr["data"]=$resultSession;
		$returnArr["msg"]='Valid Session';
		die (json_encode($returnArr));

	} catch (Exception $e) {
		    $returnArr["status"]=2;
			$returnArr["msg"]='Invalid input';
			die (json_encode( $returnArr));
	}

	echo json_encode($returnArr);

	
	
	
	

	?>
