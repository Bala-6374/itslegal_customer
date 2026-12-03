<?php


ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);


	//define("COMMONUTILS_PATH", "/var/www/html/itaforms/globalAPIs/");
    define("COMMONUTILS_PATH", "/var/www/html/vfseu_mioot/globalAPIs/");
	include_once("../../../api/commonFns.php");
	include("../../../api/conParams.php");
	require("../../../api/DBFns.php");

	$ReqBody = json_decode(file_get_contents("php://input"),true);
	$dbConn=GetPDOConnection();
	$returnArr=array();



    $session_id= isset($ReqBody['session_id']) ? (int) XSSFilter($ReqBody['session_id']) : 0;
    $session_token = isset($ReqBody['session_token']) ? trim(XSSFilter($ReqBody['session_token'])) : "";
    $activity_time = isset($ReqBody['activity_time']) ? trim(XSSFilter($ReqBody['activity_time'])) : "";

    if ($session_id> 0 && $session_token !== "" && $activity_time !== "") {
        $query_exist = "SELECT * FROM visitor_session WHERE session_id=:session_id AND session_token=:session_token AND session_status = 1";
        $existing_Session = ExecuteReader($dbConn,$query_exist,["session_id"=>$session_id,"session_token"=>$session_token]);
        if(count($existing_Session)>0){

            $updatePing = updatePing($dbConn,$ReqBody);    

            $query_check_session = "SELECT * FROM visitor_session WHERE  session_id = :session_id AND session_token = :session_token AND session_status = 1 
                AND last_activity IS NOT NULL AND last_activity >= NOW() - INTERVAL 30 MINUTE";
            $count = ExecuteReader($dbConn,$query_check_session,["session_id"=>$session_id,"session_token"=>$session_token]);
            if(count($count)==0){
                $logoutq="UPDATE visitor_session SET session_status=2 WHERE  session_id=:session_id and session_token=:session_token";
                $TempResults12 = ExecuteNonQuery($dbConn,$logoutq,["session_id"=>$session_id,"session_token"=>$session_token]);        
                $returnArr["status"] = 4;
                $returnArr["msg"] = "error";   
                die(json_encode($returnArr));
            }

            if($updatePing){
                $returnArr["status"] = 1;
                $returnArr["msg"] = "success";    
                $returnArr["updated_activity_time"] = $activity_time;
                die(json_encode($returnArr));
            }
        }else{
            $returnArr["status"] = 3;
            $returnArr["msg"] = "invalid user";  
            die(json_encode($returnArr));
        } 

    }else{
        
        $returnArr["status"] = 2;
        $returnArr["msg"] = "error";   
        die(json_encode($returnArr));
    }



function ConvertDate($sql_date)
{
    $date = strtotime($sql_date);
    $return_date = date('Y-m-d', $date);
    return $return_date;
}

function ToDate($sql_date)
{
    $date = strtotime($sql_date);
    $return_date = date('d-m-Y', $date);
    return $return_date;
}

function updatePing($argdbConn, $ReqBody)
{
    
        $session_id= isset($ReqBody['session_id']) ? (int) $ReqBody['session_id'] : 0;
        $session_token = isset($ReqBody['session_token']) ? $ReqBody['session_token'] : "";
        $activity_time = isset($ReqBody['activity_time']) ? $ReqBody['activity_time'] : "";

        $result_arr = array();
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $result_arr["status"] = 201;
            $result_arr["msg"] = "invalid method";
            print_r(json_encode($result_arr));
        }

        if (!empty($ReqBody['session_id']) && !empty($ReqBody['session_token'])) {
            $update_ping_qry ="UPDATE visitor_session SET last_activity=:activity_time,last_ping=NOW() WHERE session_id=:session_id AND session_token=:session_token";
            $updateResult = ExcuteNonQuery($argdbConn,$update_ping_qry,["activity_time"=>$activity_time,"session_id"=>$session_id,"session_token"=>$session_token]);     
            return $updateResult;
        }else{
            return false;
        }            
			

}


?>