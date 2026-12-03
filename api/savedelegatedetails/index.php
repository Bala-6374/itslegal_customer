<?php	

// error_reporting(E_ALL);
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);

	define("COMMONUTILS_PATH", "/var/www/html/itaforms/globalAPIs/");
	include_once("../../../api/commonFns.php");
	include("../../../api/conParams.php");
	require("../../../api/DBFns.php");

	$ReqBody = json_decode(file_get_contents("php://input"),true);



	$dbConn=GetPDOConnection();
	$returnArr=array();
	try {
	
		$request_id=isset($ReqBody["request_id"])?(int)XSSFilter($ReqBody["request_id"]):0;
		$session_id=isset($ReqBody["session_id"])?(int)XSSFilter($ReqBody["session_id"]):0;
		$session_token=isset($ReqBody["session_token"])?XSSFilter($ReqBody["session_token"]):"";



		if(!isset($ReqBody["session_token"]) && !isset($ReqBody["session_id"]) && !isset($ReqBody["request_id"]))
		{
			$returnArr["status"]=2;
			$returnArr["msg"]='Invalid access';
			die (json_encode( $returnArr));
		}	
		
		
		$SessionValidate="SELECT * FROM visitor_session WHERE session_id=:session_id AND session_token=:session_token AND session_status=1 AND request_id=:request_id";
		$ValidSession = ExecuteReader($dbConn,$SessionValidate,["session_id"=>$session_id,"session_token"=>$session_token,"request_id"=>$request_id]);
			
		if(count($ValidSession)==0){
			$returnArr["status"]=2;
			$returnArr["msg"]='Invalid session';
			die (json_encode( $returnArr));
		}


		$SessionQry="SELECT CONCAT(COALESCE(d.first_name, ''), ' ', COALESCE(d.last_name, '')) AS customer ,v.session_id,v.session_token,v.document_key,m.email_id FROM visitor_session v 
		LEFT JOIN request_master m ON v.request_id=m.request_id 
		LEFT JOIN request_details d ON m.request_id=d.request_id WHERE v.session_id=:session_id AND v.session_token=:session_token AND v.request_id=:request_id AND v.session_status=1 AND d.child_request_id=1";
		$resultSession = ExecuteReader($dbConn,$SessionQry,["session_id"=>$session_id,"session_token"=>$session_token,"request_id"=>$request_id]);
			
		if(count($resultSession)==0){
			$returnArr["status"]=2;
			$returnArr["msg"]='Invalid Session';
			die (json_encode( $returnArr));
		}		
		
		$documentKey = $resultSession[0]['document_key'];
		$delegate_name=isset($ReqBody["delegate_name"])?XSSFilter($ReqBody["delegate_name"]):"";
		$delegate_passport_no=isset($ReqBody["delegate_passport_no"])?$ReqBody["delegate_passport_no"]:"";
		$delegate_national_id=isset($ReqBody["delegate_national_id"])?XSSFilter($ReqBody["delegate_national_id"]):"";


		if($ReqBody["delegate_name"]=="" || $ReqBody["delegate_national_id"]=="")
		{
			$returnArr["status"]=2;
			$returnArr["msg"]='Please fill the fields';
			die (json_encode( $returnArr));
		}

		if (!empty($ReqBody["delegate_national_id"])) {

			if (!preg_match("/^([a-zA-Z0-9]{10,12})$/", $ReqBody["delegate_national_id"])) {
				$returnArr["status"] = 2;
				$returnArr["msg"] = "Delegate National ID must be 10 to 12 alphanumeric characters.";
				die(json_encode($returnArr));
			}

		}



		$key = "12345678901234567890123456789012"; // 32 characters
		$iv  = "1234567890123456";                 // 16 characters

		function decryptPassport($cipherText, $key, $iv) {
			// CryptoJS sends standard base64; we decode and run AES-256-CBC
			return openssl_decrypt(
				base64_decode($cipherText),
				"AES-256-CBC",
				$key,
				OPENSSL_RAW_DATA,
				$iv
			);
		}

		// 1. Decrypt incoming encrypted value to raw plain-text
		$delegate_passport_no = decryptPassport($ReqBody["delegate_passport_no"], $key, $iv);

		$delegate_passport_no = XSSFilter($delegate_passport_no);

		$UpdateDelegateDetailsQry = "UPDATE request_details SET delegate_passport_no=:delegate_passport_no, delegate_name=:delegate_name, delegate_national_id=:delegate_national_id WHERE request_id=:request_id";
		$UpdateDelegateDetailsParams = [
			"delegate_passport_no" => $delegate_passport_no,
			"delegate_name" => $delegate_name,
			"delegate_national_id" => $delegate_national_id,
			"request_id" => $request_id
		];


		ExecuteNonQuery($dbConn, $UpdateDelegateDetailsQry, $UpdateDelegateDetailsParams);
		$returnArr["status"]=1;
		$returnArr["msg"]='Delegate details saved successfully.';
		//print_r($returnArr);
		die (json_encode($returnArr));

	} catch (Exception $e) {
		    $returnArr["status"]=2;
			$returnArr["msg"]='Invalid input';
			die (json_encode( $returnArr));
	}


	echo json_encode($returnArr);

	
	
	
	

	?>
