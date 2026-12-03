<?php


// ini_set('display_errors', '1');
// ini_set('display_startup_errors', '1');
// error_reporting(E_ALL);

define("COMMONUTILS_PATH", "/var/www/html/itaforms/globalAPIs/");
include_once("../../../api/commonFns.php");
include("../../../api/conParams.php");
require("../../../api/DBFns.php");

 
define("TOKENGEN","SxBTFDhQGrUxYtto");

$dbConn=GetPDOConnection();

$requestBody = file_get_contents('php://input');
// Decode the JSON data
$ReqBody = json_decode($requestBody, true);
//print_r($ReqBody);

   function generateEncryptionKeys($length = 20) {
		$characters = '0123456789';
		$randomString = '';
	
		for ($i = 0; $i < $length; $i++) {
			$randomString .= $characters[rand(0, strlen($characters) - 1)];
		}
	
		return $randomString;
	}

$returnArr=array();
		
try
{
	if(isset($ReqBody["token"]))
	{

		$lTkn=XSSFilter($ReqBody["token"]);
			
		if($lTkn==TOKENGEN)
		{
			$token=GenerateToken();
		
			$request_ip=XSSFilter(getRealIpAddr());			
			$ranStr = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 12);
            $encryption_key = generateEncryptionKeys(16);
			
			$ArrayData = ["token"=>$token,"request_ip"=>$request_ip,"encryption_key"=>$encryption_key,"ranStr"=>$ranStr];
			// print_r($ArrayData);
			$initialInsert="INSERT INTO visitor_session(session_token,login_time,ip_address,request_id,session_status,encryption_key,document_key)VALUES(:token,NOW(),:request_ip,'0','0',:encryption_key,:ranStr)";
			$sessionId = ExecuteQueryRtnId($dbConn,$initialInsert,$ArrayData);		
			
			$returnArr["session_id"]=$sessionId;
			$returnArr["session_token"]=$token;
			$returnArr["encryption_key"]=$encryption_key;
			$returnArr["status"]=1;
			
		}
		else
			$returnArr["status"]=2;
	}
	else
		$returnArr["status"]=3;
		
}
catch(Exception $err)
{
	$returnArr["status"]=4;
	
}
catch( Throwable $e)
{
	$returnArr["status"]=4;
	$msg = $e->getMessage();
	echo "vLogin","Throw :".$msg;
}
	

header('Content-type: application/json');
echo json_encode($returnArr);	
exit;


?>
