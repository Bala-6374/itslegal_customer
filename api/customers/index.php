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
		$session_token=isset($ReqBody["session_token"])?XSSFilter($ReqBody["session_token"]):0;
		
		if(!isset($ReqBody["session_token"]) && !isset($ReqBody["session_id"]) && !isset($ReqBody["session_token"]))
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
		LEFT JOIN request_details d ON m.request_id=d.request_id WHERE v.session_id=:session_id AND v.session_token=:session_token AND v.session_status=1 AND d.child_request_id=1";
		$resultSession = ExecuteReader($dbConn,$SessionQry,["session_id"=>$session_id,"session_token"=>$session_token]);
			
		if(count($resultSession)==0){
			$returnArr["status"]=2;
			$returnArr["msg"]='Invalid Session';
			die (json_encode( $returnArr));
		}		
		
		$documentKey = $resultSession[0]['document_key'];

		$RequestDetailsQry = "SELECT 
									d.is_delegate,
									d.delegate_passport_no,
									d.delegate_name,
									d.delegate_national_id,
									d.child_request_id,
									d.request_id,
									d.details_id,
									dm.doc_name,
									d.first_name,
									d.last_name,
									d.email_id,
									d.contact_number,
									d.dob,
									d.gender,
									d.passport_number,
									d.passport_expiry_date,
									d.file_name,
									d.document_id,
									d.submitted_on,
									d.document_number,
									d.waitlist_position,
									:document_key AS document_key,
									d.is_appointment_conf_mail_sent,
									d.appoinment_letter,
									d.booking_status,(SELECT COUNT(details_id) + 1 FROM request_details 
										WHERE submitted_on < d.submitted_on 
										AND booking_status IN (4,5)
									) AS current_waitlist_no
												FROM request_details d 
												LEFT JOIN request_master m ON d.request_id = m.request_id
												LEFT JOIN document_master dm ON d.document_id = dm.doc_id 
												WHERE d.request_id = :request_id
												GROUP BY 

													d.child_request_id,
													d.request_id,
													d.is_delegate,
													d.delegate_passport_no,
													d.delegate_name,
													d.delegate_national_id,
													d.details_id,
													dm.doc_name,
													d.first_name,
													d.last_name,
													d.email_id,
													d.contact_number,
													d.dob,
													d.gender,
													d.passport_number,
													d.passport_expiry_date,
													d.file_name,
													d.document_id,
													d.document_number,
													d.waitlist_position,
													d.appoinment_letter,
													d.is_appointment_conf_mail_sent,
													d.booking_status ORDER BY d.child_request_id;";

		$AllDetails = ExecuteReader($dbConn, $RequestDetailsQry, ["request_id"=>$request_id,"document_key" => $documentKey]);

		$RequestDetails = [];
		//$current_waitlist_no = 0;
		// Group by child_request_id
		foreach ($AllDetails as $key=>$row) {
			$childId = $row['child_request_id'];

			if (!isset($RequestDetails[$childId])) {
				// Create parent once
				$RequestDetails[$childId] = $row;
				$RequestDetails[$childId]['document_details'] = [];
				$RequestDetails[$childId]['appointment_details'] = [];
			}
			

			$current_waitlist_no = ToUpdateWaitListPosition($dbConn,$row["submitted_on"],$row["details_id"],$row["request_id"]);
			// if($current_waitlist_no==$row["waitlist_position"])	{
			// 	$current_waitlist_no--;
			// }		
			//$current_waitlist_no--;

			$RequestDetails[$childId]['appointment_details'][] = [
				"appointment_letter" => $row["appoinment_letter"],
				"is_appointment_conf_mail_sent" => $row["is_appointment_conf_mail_sent"],
				"booking_status" => $row["booking_status"],
				"document_key" => $documentKey
			];


			// Push each row's document details
			$RequestDetails[$childId]['document_details'][] = [
				"document_id"     => $row["document_id"],
				"document_name"   => $row["doc_name"],
				"document_key" => $resultSession[0]['document_key'],
				"file_name"     => $row["file_name"],
				"document_number"     => $row["document_number"],
				"waitlist_no"     => $row["waitlist_position"],
				"current_waitlist_no"     => $current_waitlist_no,  //$row["current_waitlist_no"],
							];
		}

		$RequestDetails = array_values($RequestDetails);

		// NOTE: previously we re-encrypted delegate_passport_no here before sending to client.
		// Sending the stored DB value (plaintext) avoids double-encryption mismatches
		// between server and client. The value in DB is stored as plaintext by
		// the save endpoint after decrypting incoming payloads, so pass it through.

		$MasterQry = "SELECT 
							v.vac_name,
							m.email_id,
							m.document_type,
							m.total_documents,
							m.amount,
							m.request_status,
							m.added_on,
							DATE_FORMAT(CONVERT_TZ(m.submitted_on, '+00:00', '+05:30'), '%d/%m/%Y %H:%i:%s') AS submitted_on,
							m.slot_blocked_on,
							m.slot_booked_on,
							m.expired_on,
							COUNT(d.details_id) as no_of_applicant,
							s.status_details as status_name,
							m.request_id
						FROM request_master m
						LEFT JOIN request_details d ON m.request_id=d.request_id
						LEFT JOIN vac_list v ON m.vac_id = v.vac_id
						LEFT JOIN master_status s ON m.request_status=s.status_id
						WHERE m.request_id = :request_id";
		$MasterDetails = ExecuteReader($dbConn,$MasterQry,["request_id"=>$request_id]);

		$returnArr["status"]=1;
		$returnArr["request_details"]=$RequestDetails;
		
		$returnArr["master_details"]=$MasterDetails;
		$returnArr["msg"]='success';
		//print_r($returnArr);
		die (json_encode($returnArr));

	} catch (Exception $e) {
		    $returnArr["status"]=2;
			$returnArr["msg"]='Invalid input';
			die (json_encode( $returnArr));
	}

// function ToUpdateWaitListPosition($dbConn, $submittedOn,$detail_id,$request_id)
// {
//     $TQuery = "SELECT count(*) count 
//                FROM request_details 
//                WHERE submitted_on <= :submittedOn 
                 
//                  AND booking_status IN (4,5) AND request_id=:request_id";
    
//     $getWaitCount = ExecuteScalar($dbConn,$TQuery,["submittedOn" => $submittedOn,"request_id"=>$request_id],"count");

//     return $getWaitCount + 1;
// }

function ToUpdateWaitListPosition($dbConn, $submittedOn, $detail_id, $request_id)
{
				$TQuery = "SELECT COUNT(*) AS count
				FROM request_details 
				WHERE
				 booking_status IN (4,5)
				AND (
						submitted_on < :submittedOn
						OR (submitted_on = :submittedOn AND details_id < :detail_id)
					)";

			$getWaitCount = ExecuteScalar(
				$dbConn,
				$TQuery,
				[
					"submittedOn" => $submittedOn,
					"detail_id"   => $detail_id
				],
				"count"
			);

			return $getWaitCount + 1;

}


// function ToUpdateWaitListPosition($dbConn, $submittedOn, $detail_id,$request_id)
// {
//     $TQuery = "
//         SELECT COUNT(*) AS count
//         FROM request_details 
//         WHERE booking_status IN (4,5)
//           AND (
//                 submitted_on < :submittedOn
//                 OR (submitted_on = :submittedOn AND details_id < :detail_id)
//               )
//     ";

//     $getWaitCount = ExecuteScalar(
//         $dbConn,
//         $TQuery,
//         [
//             "submittedOn" => $submittedOn,
//             "detail_id"   => $detail_id
//         ],
//         "count"
//     );

//     return $getWaitCount + 1;
// }



	echo json_encode($returnArr);

	
	
	
	

	?>
