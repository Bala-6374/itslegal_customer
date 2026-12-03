<?php
// 	error_reporting(E_ALL);
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
	
	define("COMMONUTILS_PATH", "/var/www/html/itaforms/globalAPIs/");
	include_once("../../../api/commonFns.php");
	include("../../../api/conParams.php");
	require("../../../api/DBFns.php");

	$ReqBody = json_decode(file_get_contents("php://input"),true);

	$error_msg='';
	$message="";


	$dbConn=GetPDOConnection();

	$returnArr=array();


	if((isset($ReqBody['email']))&&(isset($ReqBody['password'])))
	{
		if(isset($ReqBody['email'])) $email = trim($ReqBody['email']); else $email = '';
		if(isset($ReqBody['password'])) $password = trim($ReqBody['password']); else $password = '';
		if(isset($ReqBody['captcha'])) $captcha = trim($ReqBody['captcha']); else $captcha = '';
		if(isset($ReqBody['session_id'])) $session_id = (int)$ReqBody['session_id']; else $session_id = 0;
		if(isset($ReqBody['session_token'])) $session_token = $ReqBody['session_token']; else $session_token = 0;
        //if(isset($ReqBody['encryption_key'])) $encryption_key = $ReqBody['encryption_key']; else $encryption_key = 0;
		
		$query_enc = "SELECT encryption_key FROM visitor_session WHERE session_id=:session_id AND session_token=:session_token";
		$result_enc = ExecuteReader($dbConn,$query_enc,["session_id"=>$session_id,"session_token"=>$session_token]);
		$encryption_key = "";
		if(count($result_enc)>0){
			$encryption_key = $result_enc[0]['encryption_key'];
		}

		$flag=0;

		function decryptPass($encryptedBase64, $keyString) {
			return openssl_decrypt(
				base64_decode($encryptedBase64), // Convert Base64 → binary
				'AES-128-ECB',                   // 16-char key = AES-128
				$keyString,                      // Use directly, no hex2bin()
				OPENSSL_RAW_DATA
			);
		}
		
		if($password != '' && $email != '' && $encryption_key != '')
		{
			$TmpPassword = decryptPass($password, $encryption_key);
		}
		else
		{
			$returnArr["status"]=3;
			$returnArr["msg"]='Invalid Data';
			$flag=1;
			die (json_encode( $returnArr));
		}		

		if(isset($TmpPassword)) $decryPassword = trim(XSSFilter($TmpPassword)); else $decryPassword = '';
		if(isset($session_id)) $session_id = (int)trim(XSSFilter($session_id)); else $session_id = 0;
		if(isset($session_token)) $session_token = trim(XSSFilter($session_token)); else $session_token = '';
		if(isset($email)) $email = trim(XSSFilter($email)); else $email = '';
				
		$user_id=0;
		$user_name="";
		$attempt_count=0;

		$ArrayInput=[];
		$ArrayInput["email"] = $email;
		$ArrayInput["decryPassword"] = $decryPassword;
		
		$TempQry_checkloginattempt = "SELECT request_id,email_id FROM request_master WHERE email_id=:email AND login_password=:decryPassword AND request_status BETWEEN 3 AND 6 LIMIT 1;";
		$TempResults_checkloginattempt = ExecuteReader($dbConn,$TempQry_checkloginattempt,$ArrayInput);

		//print_r($TempResults_checkloginattempt);exit;

		if (count($TempResults_checkloginattempt)==0)
		{
			$returnArr["status"]=3;
			$returnArr["msg"]='Invalid Email or Password';
			$flag=1;
			die (json_encode( $returnArr));
		}  

		$query_capcha = "SELECT captcha_code FROM visitor_session WHERE session_id=:session_id";
		$result_capcha = ExecuteReader($dbConn,$query_capcha,["session_id"=>$session_id]);
		
		if (isset($captcha) && isset($result_capcha[0]['captcha_code']) && !empty($captcha) && !empty($result_capcha[0]['captcha_code'])) {
			// Compare captcha values
			if ($captcha !== $result_capcha[0]['captcha_code']) {
				$returnArr["status"]=5;
				$returnArr["session_id"]=$session_id;
				$returnArr["msg"]='Invalid captcha';
				$flag=1;
				die (json_encode( $returnArr));
			}
		}

		for ($i = 0; $i < count($TempResults_checkloginattempt); $i++) {
			if(isset($TempResults_checkloginattempt[$i]['request_id'])) $request_id=(int)$TempResults_checkloginattempt[$i]['request_id']; else $request_id=0;
			if(isset($TempResults_checkloginattempt[$i]['email_id'])) $email_id=$TempResults_checkloginattempt[$i]['email_id']; else $email_id="";
		}

		if(count($TempResults_checkloginattempt)>0){
			$update_userid_qry1="UPDATE visitor_session SET session_status=1,request_id=:request_id,last_activity=NOW() WHERE session_id=:session_id";
			$update_qry1 = ExecuteNonQuery($dbConn,$update_userid_qry1,["request_id"=>$request_id,"session_id"=>$session_id]);
		}

		$query_exist = "SELECT * FROM visitor_session WHERE request_id = :request_id AND session_status=1";
		$result_exist = ExecuteReader($dbConn,$query_exist,["request_id"=>$request_id]);
		
		if (count($result_exist) > 0) {
			$logoutQry1="UPDATE visitor_session SET session_status=2 WHERE request_id=:request_id and session_id!=:session_id";
			$TempResults12 = ExecuteNonQuery($dbConn,$logoutQry1,["request_id"=>$request_id,"session_id"=>$session_id]);		  
		}

		$query1 = "SELECT * FROM visitor_session WHERE request_id = :request_id AND session_id=:session_id AND session_status=1";
		$result_data = ExecuteReader($dbConn,$query1,["request_id"=>$request_id,"session_id"=>$session_id]);
		
		// if ($existingSession > 0) {
		// 	  $returnArr["status"]=7;
		// 	  $returnArr["msg"]='';
		// 	  $flag=1;
		// }

		if(count($result_data)>0){
			$Globalsessionid = $session_id;
			$Globalsessiontoken =$result_data[0]['session_token'];
		}		 

		$returnArr["status"]=1;
		$returnArr["session_id"]=$session_id;
		$returnArr["session_token"]=$Globalsessiontoken;
		$returnArr["request_id"]=$request_id;

	}	
	echo json_encode($returnArr);	
?>
