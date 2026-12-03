<?php
class LoginWithCaptcha {
	var $db;
	var $validator;

    public function __construct($__con,$validator) {
		$this->db = new DBQuery($__con);
		$this->validator = $validator;
    }

	public function vLogin($_token="VuhWPsiGfxQEFCGz",$doc_key=false) {
		$data = json_decode(file_get_contents("php://input"),true);
		$rules = [
			"token"=>'required|alphanumeric|minLength:1|maxLength:35'
		];
		$res = $this->validator->xssFilter($data,$rules);
		if(count($res)) {
			die(json_encode(["status"=>2]));
		}

		extract($data);
		if($token!=$_token) {
			die(json_encode(["status"=>2]));
		}
		
		$session_token = Utils::generateToken();
		$session_id = 0;

		$encryption_key = $this->generateEncryptionKey(16);
		$document_key = $this->generateRandomString(16);

		if(!$doc_key) {
			$session_id = $this->db->query("INSERT INTO admin_sessions SET session_token=:session_token,ip_address=:ip_address,encryption_key=:encryption_key,login_status=0",["session_token"=>$session_token,"ip_address"=>Utils::getRealIpAddr(),"encryption_key"=>$encryption_key]);
			if($session_id) {
				ob_clean();
				die(json_encode(["session_id"=>$session_id,"session_token"=>$session_token,"status"=>1,"sessionId"=>$session_id,"sessionToken"=>$session_token,"encryption_key"=>$encryption_key],JSON_PRETTY_PRINT));
			}
		} else {
			$session_id = $this->db->query("INSERT INTO admin_sessions SET session_token=:session_token,ip_address=:ip_address,encryption_key=:encryption_key,login_status=0,document_key=:document_key",["session_token"=>$session_token,"ip_address"=>Utils::getRealIpAddr(),"encryption_key"=>$encryption_key,"document_key"=>$document_key]);
			if($session_id) {
				ob_clean();
				die(json_encode(["session_id"=>$session_id,"session_token"=>$session_token,"status"=>1,"sessionId"=>$session_id,"sessionToken"=>$session_token,"encryption_key"=>$encryption_key,"document_key"=>$document_key],JSON_PRETTY_PRINT));
			}
		}
		die(json_encode(["status"=>2]));
	}

	public function sendOTP($rules=[],$messages=[]) {
		$data = json_decode(file_get_contents("php://input"),true);
		if(!$data || !count($data)) {
			die(json_encode(["status"=>2,"msg"=>"Invalid credential"]));
		}
		extract($data);


		if(!count($rules)) {
			$rules = [
				'session_id' => 'required|numeric|minLength:1|maxLength:11',
				'session_token' => 'required|alphanumeric|minLength:1|maxLength:32',
				'username' => 'required|alphanumeric|minLength:3|maxLength:25',
				'password' => 'required|passwordEncrypted|minLength:3|maxLength:50',
				"captcha_id" => 'required|alphanumeric|minLength:4|maxLength:8',
			];
		}
		
		$res = $this->validator->xssFilter($data,$rules,$messages);
		$login_flag = true;


		if(!count($res)) {

			$suc = $this->db->query("select * from admin_sessions where session_id=:session_id AND session_token=:session_token AND BINARY captcha_id=:captcha_id",["session_id"=>$session_id,"session_token"=>$session_token,"captcha_id"=>$captcha_id]);
			if(count($suc)) {
				if($suc[0]["otp_expired_on"] && (strpos($suc[0]["otp_expired_on"], "0000") === false && strpos($suc[0]["otp_expired_on"], "1970") === false)) {
					die(json_encode(["status"=>7,"msg"=>"Already sent"]));
				}
				$encryption_key = $suc[0]["encryption_key"];
				$password = $this->jsDecrypt($password,$encryption_key);
				$valid = $this->db->query("SELECT * FROM admin_users WHERE user_name = :user_name AND password = :password AND user_status = 1 LIMIT 1",["user_name"=>$username,"password"=>$password]);




				if(count($valid)) {
					extract($valid[0]);
					if($login_attempt>=3) {
						die(json_encode(["status"=>5,"msg"=>"Locked"]));
					}
					if(!$role_id) {
						die(json_encode(["status"=>2,"msg"=>"Invalid role"]));
					}

					$toEmail = $_email_id = $email_id;
					if(!$_email_id || !trim($_email_id) || !filter_var($_email_id, FILTER_VALIDATE_EMAIL)) {
						die(json_encode(["status"=>2,"msg"=>"Mail does not exist"]));
					}
	
					$this->db->query("UPDATE admin_sessions SET user_id = :user_id,role_id = :role_id WHERE session_id =:session_id",["user_id"=>$user_id,"role_id"=>$role_id,"session_id"=>$session_id]);

					$this->db->query("UPDATE admin_users SET login_attempt = login_attempt+1, login_attempt_on = NULL  WHERE user_id =:user_id",["user_id"=>$user_id]);

					$mail = $this->db->query("Select * from email_templates where template_id=1");
					extract($mail[0]);
					
					$otp_number = rand(100000, 999999);
					$mail_body=str_replace("{OTP}",trim($otp_number),trim($mail_body));
					
					$res = $this->db->query("UPDATE admin_sessions SET login_status=0,otp_number=:otp_number,otp_expired_on=Now() WHERE session_id=:session_id",["otp_number"=>$otp_number,"session_id"=>$session_id]);
					$m = Utils::sendMail($toEmail,$mail_subject,$mail_body,$mail_from);
					die(json_encode(["status"=>1,"msg"=>"Success"]));
				} else {
					$login_flag = false;
				}
			}
		}
		$valid = $this->db->query("SELECT * FROM admin_users WHERE user_name = :user_name LIMIT 1",["user_name"=>$username]);
		if(count($valid)) {
			extract($valid[0]);
			$this->db->query("UPDATE admin_users SET login_attempt = login_attempt+1, login_attempt_on = NULL  WHERE user_id =:user_id",["user_id"=>$user_id]);

			if($valid[0]["login_attempt"]>=3) {
				die(json_encode(["status"=>5,"msg"=>"Locked"]));
			}
			if(!$valid[0]["role_id"]) {
				die(json_encode(["status"=>2,"msg"=>"Invalid role"]));
			}
			// die(json_encode(["status"=>2,"msg"=>"Invalid captcha"]));
		}

		if(!$login_flag) {
			die(json_encode(["status"=>2,"msg"=>"Invalid credentials"]));
		}

		die(json_encode(["status"=>6,"msg"=>"Invalid captcha"]));
	}

	public function send_OTP($toEmail,$session_id) {
		$res = $this->db->query("Select * from email_templates where template_id=1");
		extract($res[0]);
		
		$otp_number = rand(100000, 999999);
		$mail_body=str_replace("{OTP}",trim($otp_number),trim($mail_body));
		
		$res = $this->db->query("UPDATE admin_sessions SET login_status=0,otp_number=:otp_number,otp_expired_on=Now() WHERE session_id=:session_id",["otp_number"=>$otp_number,"session_id"=>$session_id]);
		return Utils::sendMail($toEmail,$mail_subject,$mail_body,$mail_from);
	}

	public function validiateOTP($rules=[],$messages=[]) {
		$data = json_decode(file_get_contents("php://input"),true);
		if(!$data || !count($data)) {
			die(json_encode(["status"=>2,"msg"=>"Invalid credential"]));
		}
		extract($data);
		
		if(!count($rules)) {
			$rules = [
				'session_id' => 'required|numeric|minLength:1|maxLength:11',
				'session_token' => 'required|alphanumeric|minLength:1|maxLength:32',
				'otp_number' => 'required|numeric|minLength:1|maxLength:6',
			];
		}
		$res = $this->validator->xssFilter($data,$rules,$messages);

		if(!count($res)) {
			$suc = $this->db->query("select * from admin_sessions where otp_number=:otp_number and session_id=:session_id and session_token=:session_token",["otp_number"=>$otp_number,"session_id"=>$session_id,"session_token"=>$session_token]);
			if(count($suc)) {
				$this->db->query("UPDATE admin_sessions SET otp_attempts=otp_attempts+1 WHERE session_id=:session_id OR session_token=:session_token",["session_id"=>$session_id,"session_token"=>$session_token]);

				if($suc[0]["otp_attempts"]>=3) {
					$this->db->query("UPDATE admin_users SET login_attempt=3,login_attempt_on=NOW() WHERE user_id=:user_id",["user_id"=>$suc[0]["user_id"]]);
					die(json_encode(["status"=>5,"msg"=>"Locked"]));
				}
				else if($suc[0]["login_status"]==2) {
					die(json_encode(["status"=>4,"msg"=>"Already login"]));
				}
				else {
					$expire = $this->db->query("select * from admin_sessions where session_id=:session_id and session_token=:session_token and otp_number=:otp_number and otp_expired_on IS NOT NULL AND otp_expired_on >= NOW() - INTERVAL 5 MINUTE",["session_id"=>$session_id,"session_token"=>$session_token,"otp_number"=>$otp_number]);
					if(!count($expire)) {
						die(json_encode(["status"=>6,"msg"=>"Expired"]));
					}

					$user_id = $suc[0]["user_id"];
					$query = "select login_status from admin_sessions where user_id=:user_id and session_id!=:session_id and login_status=1 order by session_id limit 1";
					$already = $this->db->query($query,["user_id"=>$user_id,"session_id"=>$session_id]);
					if(count($already)) {
						die(json_encode(["status"=>4,"msg"=>"Already login"]));
					}

					$this->db->query("UPDATE admin_sessions SET login_status = 1 WHERE session_id = :session_id",["session_id"=>$session_id]);
					$this->db->query("UPDATE admin_users SET login_attempt = 0  WHERE user_id =:user_id",["user_id"=>$suc[0]["user_id"]]);
					die(json_encode(["status"=>1,"msg"=>"Success"]));
				}
			}
		}

		$this->db->query("UPDATE admin_sessions SET otp_attempts=otp_attempts+1 WHERE session_id=:session_id OR session_token=:session_token",["session_id"=>$session_id,"session_token"=>$session_token]);
		$valid = $this->db->query("SELECT * FROM admin_sessions WHERE session_id=:session_id OR session_token=:session_token",["session_id"=>$session_id,"session_token"=>$session_token]);
		if(count($valid)) {
			extract($valid[0]);
			if($valid[0]["otp_attempts"]>3) {
				$this->db->query("UPDATE admin_users SET login_attempt=3,login_attempt_on=NOW() WHERE user_id=:user_id",["user_id"=>$valid[0]["user_id"]]);
				die(json_encode(["status"=>5,"msg"=>"Locked"]));
			}
			die(json_encode(["status"=>3,"msg"=>"Invalid otp"]));
		}

		die(json_encode(["status"=>3,"msg"=>"Invalid otp"]));
	}

	public function adminReLogin($rules=[],$messages=[]) {
		$data = json_decode(file_get_contents("php://input"),true);
		if(!$data || !count($data)) {
			die(json_encode(["status"=>2,"msg"=>"Invalid credential"]));
		}
		extract($data);
		
		if(!count($rules)) {
			$rules = [
				'session_id' => 'required|numeric|minLength:1|maxLength:11',
				'session_token' => 'required|alphanumeric|minLength:1|maxLength:32',
				'username' => 'required|alphanumeric|minLength:3|maxLength:25',
				'password' => 'required|passwordEncrypted|minLength:3|maxLength:50',
			];
		}
		
		$res = $this->validator->xssFilter($data,$rules,$messages);
		if(count($res)) {
			// $user = $this->db->find("SELECT * FROM admin_users WHERE user_name = :user_name AND user_status = 1 LIMIT 1",["user_name"=>$username]);
			// if(count($user)) {
			// 	$login_attempt = $user[0]["login_attempt"];
			// 	if($login_attempt>=3) {
			// 		die(json_encode(["status"=>5,"msg"=>"Account has been blocked"]));					
			// 	}
			// 	$login_attempt++;
			// 	$user = $this->db->query("UPDATE admin_users SET login_attempt = :login_attempt,login_attempt_on = NOW() WHERE user_id = :user_id",["user_id"=>$user[0]["user_id"],"login_attempt"=>$login_attempt]);
			// }
			die(json_encode(["status"=>2,"msg"=>"Invalid data"]));
		}

		$res = $this->db->query("select encryption_key from admin_sessions where session_id=:session_id and session_token=:session_token",["session_id"=>$session_id,"session_token"=>$session_token]);
		if(count($res)) {
			extract($res[0]);
		} else {
			die(json_encode(["status"=>2,"msg"=>"Invalid data"]));
		}

		// $password = Utils::decrypt($password,$encryption_key);
		$password = $this->jsDecrypt($password,$encryption_key);
		$res = $this->db->find("SELECT * FROM admin_users WHERE user_name = :user_name AND password = :password AND user_status = 1 LIMIT 1",["user_name"=>$username,"password"=>$password]);
		if(!count($res)) {
			die(json_encode(["status"=>2,"msg"=>"Invalid credential"]));
		}
		extract($res[0]);
		
		$res = $this->db->query("UPDATE admin_sessions SET user_id = :user_id,role_id = :role_id WHERE session_id =:session_id",["user_id"=>$user_id,"role_id"=>$role_id,"session_id"=>$session_id]);
		$res = $this->db->query("UPDATE admin_sessions SET login_status = 2 WHERE user_id =:user_id AND session_id !=:session_id",["user_id"=>$user_id,"session_id"=>$session_id]);
		$res = $this->db->query("UPDATE admin_users SET login_attempt = 0, login_attempt_on = NULL  WHERE user_id =:user_id",["user_id"=>$user_id]);

		$res = $this->db->query("UPDATE admin_sessions SET login_status = 1 WHERE user_id =:user_id AND session_id = :session_id",["user_id"=>$user_id,"session_id"=>$session_id]);
		die(json_encode(["status"=>1,"session_id"=>$session_id,"session_token"=>$session_token]));
	}
	
	public function adminPing($rules=[],$messages=[]) {
		$data = json_decode(file_get_contents("php://input"),true);
		if(!$data || !count($data)) {
			die(json_encode(["status"=>2,"msg"=>"Invalid credential"]));
		}
		extract($data);
		
		if(!count($rules)) {
			$rules = [
				'type' => 'required|numeric|minLength:1|maxLength:1',
				'activity_time' => 'required|isDatetime|minLength:16|maxLength:19',
			];
		}
		$res = $this->validator->xssFilter($data,$rules,$messages);
		if(count($res)) {
			die(json_encode(["status"=>2,"msg"=>"Invalid user"]));
		}

		$res = $this->db->query("SELECT ass.role_id,ass.user_id,ad.full_name FROM admin_sessions ass LEFT JOIN admin_users ad ON ass.user_id=ad.user_id WHERE ass.session_token =:session_token AND ass.session_id=:session_id AND ad.user_status=1",["session_id"=>$session_id,"session_token"=>$session_token]);
		
		if(!count($res)) {
			die(json_encode(["status"=>2,"msg"=>"Invalid user"]));
		}
		
		$res = $this->db->query("UPDATE admin_sessions SET last_activity_on=:activity_time,last_ping=NOW() WHERE session_id =:session_id AND session_token =:session_token",["activity_time"=>$activity_time,"session_id"=>$session_id,"session_token"=>$session_token]);
		
		$res = $this->db->query("SELECT * FROM admin_sessions WHERE session_id =:session_id AND session_token =:session_token  
            AND last_activity_on IS NOT NULL AND last_activity_on >= NOW() - INTERVAL 30 MINUTE",["session_id"=>$session_id,"session_token"=>$session_token]);
		
        if(!count($res)){
            $res = $this->db->query("UPDATE admin_sessions SET  login_status = 2 WHERE session_id = :session_id AND session_token =:session_token",["session_id"=>$session_id,"session_token"=>$session_token]);
			die(json_encode(["status"=>4,"msg"=>"error"]));
        }
		die(json_encode(["status"=>1,"msg"=>"success"]));
	}

	public function logOut($data=[],$rules=[],$messages=[]) {
		//$data = json_decode(file_get_contents("php://input"),true);
		if(!$data || !count($data)) {
			die(json_encode(["status"=>2,"msg"=>"Invalid credential"]));
		}
		if(isset($data["session_id"])) $data["Globalsessionid"] = $data["session_id"];
		if(isset($data["session_token"])) $data["Globalsessiontoken"] = $data["session_token"];
		extract($data);
		
		if(!count($rules)) {
			$rules = [
				'Globalsessionid' => 'required|numeric|minLength:1|maxLength:11',
				'Globalsessiontoken' => 'required|passwordEncrypted|minLength:3|maxLength:50',
			];
		}
		
		$res = $this->validator->xssFilter($data,$rules,$messages);
		if(count($res)) {
			return json_encode(["status"=>2,"msg"=>"Invalid session2"]);
		}
		
		$res = $this->db->find("SELECT * FROM admin_sessions WHERE  session_token =:session_token AND session_id=:session_id",["session_token"=>$Globalsessiontoken,"session_id"=>$Globalsessionid]);
		
		if(!count($res)) {
			return json_encode(["status"=>2,"msg"=>"Invalid session4"]);
		}
		extract($res[0]);
		
		$res = $this->db->query("UPDATE admin_sessions SET login_status = 2,last_ping=NOW() WHERE user_id =:user_id AND session_id = :session_id AND session_token =:session_token",["user_id"=>$user_id,"session_id"=>$Globalsessionid,"session_token"=>$Globalsessiontoken]);
		if($res) {
			return json_encode(["status"=>1,"msg"=>"Success"]);
		}
		return json_encode(["status"=>2,"msg"=>"Invalid session6"]);
	}

	
	public function generateEncryptionKey($length = 20) {
		$characters = '0123456789';
		$randomString = '';
	
		for ($i = 0; $i < $length; $i++) {
			$randomString .= $characters[rand(0, strlen($characters) - 1)];
		}
	
		return $randomString;
	}

	public function generateRandomString($length = 20) {
		$characters = '0123456789abcdefghijklmnopqrstuvwxyz';
		$randomString = '';
	
		for ($i = 0; $i < $length; $i++) {
			$randomString .= $characters[rand(0, strlen($characters) - 1)];
		}
	
		return $randomString;
	}

	public function decrypt($encrypted,$key) {
		$iv = "6543210987654321";
		$ciphertext = base64_decode($encrypted);
		return openssl_decrypt($ciphertext, "AES-128-CBC", $key, OPENSSL_RAW_DATA, $iv);	
	}

   public function jsDecrypt($encrypted,$key) {
        $iv  = "6543210987654321";
        $ciphertext = base64_decode($encrypted);
        return @openssl_decrypt($ciphertext, "AES-128-CBC", $key, OPENSSL_RAW_DATA, $iv);
    }
	
	public function sendOTP_GraphMail($rules=[],$messages=[]) {
		$data = json_decode(file_get_contents("php://input"),true);
		if(!$data || !count($data)) {
			die(json_encode(["status"=>2,"msg"=>"Invalid credential"]));
		}
		extract($data);


		if(!count($rules)) {
			$rules = [
				'session_id' => 'required|numeric|minLength:1|maxLength:11',
				'session_token' => 'required|alphanumeric|minLength:1|maxLength:32',
				'username' => 'required|alphanumeric|minLength:3|maxLength:25',
				'password' => 'required|passwordEncrypted|minLength:3|maxLength:50',
				"captcha_id" => 'required|alphanumeric|minLength:4|maxLength:8',
			];
		}
		
		$res = $this->validator->xssFilter($data,$rules,$messages);
		$login_flag = true;


		if(!count($res)) {

			$suc = $this->db->query("select * from admin_sessions where session_id=:session_id AND session_token=:session_token AND BINARY captcha_id=:captcha_id",["session_id"=>$session_id,"session_token"=>$session_token,"captcha_id"=>$captcha_id]);
			if(count($suc)) {
				if($suc[0]["otp_expired_on"] && (strpos($suc[0]["otp_expired_on"], "0000") === false && strpos($suc[0]["otp_expired_on"], "1970") === false)) {
					die(json_encode(["status"=>7,"msg"=>"Already sent"]));
				}
				$encryption_key = $suc[0]["encryption_key"];
				$password = $this->jsDecrypt($password,$encryption_key);
				$valid = $this->db->query("SELECT * FROM admin_users WHERE user_name = :user_name AND password = :password AND user_status = 1 LIMIT 1",["user_name"=>$username,"password"=>$password]);




				if(count($valid)) {
					extract($valid[0]);
					if($login_attempt>=3) {
						die(json_encode(["status"=>5,"msg"=>"Locked"]));
					}
					if(!$role_id) {
						die(json_encode(["status"=>2,"msg"=>"Invalid role"]));
					}

					$toEmail = $_email_id = $email_id;
					if(!$_email_id || !trim($_email_id) || !filter_var($_email_id, FILTER_VALIDATE_EMAIL)) {
						die(json_encode(["status"=>2,"msg"=>"Mail does not exist"]));
					}
	
					$this->db->query("UPDATE admin_sessions SET user_id = :user_id,role_id = :role_id WHERE session_id =:session_id",["user_id"=>$user_id,"role_id"=>$role_id,"session_id"=>$session_id]);

					$this->db->query("UPDATE admin_users SET login_attempt = login_attempt+1, login_attempt_on = NULL  WHERE user_id =:user_id",["user_id"=>$user_id]);

					$mail = $this->db->query("Select * from email_templates where template_id=1");
					extract($mail[0]);
					
					$otp_number = rand(100000, 999999);
					$mail_body=str_replace("{OTP}",trim($otp_number),trim($mail_body));
					
					$res = $this->db->query("UPDATE admin_sessions SET login_status=0,otp_number=:otp_number,otp_expired_on=Now() WHERE session_id=:session_id",["otp_number"=>$otp_number,"session_id"=>$session_id]);
					// $m = Utils::sendMail($toEmail,$mail_subject,$mail_body,$mail_from);
					$m = $this->sendMail($mail_subject,$toEmail,$mail_body,$valid[0]["full_name"]);
					die(json_encode(["status"=>1,"msg"=>"Success"]));
				} else {
					$login_flag = false;
				}
			}
		}
		$valid = $this->db->query("SELECT * FROM admin_users WHERE user_name = :user_name LIMIT 1",["user_name"=>$username]);
		if(count($valid)) {
			extract($valid[0]);
			$this->db->query("UPDATE admin_users SET login_attempt = login_attempt+1, login_attempt_on = NULL  WHERE user_id =:user_id",["user_id"=>$user_id]);

			if($valid[0]["login_attempt"]>=3) {
				die(json_encode(["status"=>5,"msg"=>"Locked"]));
			}
			if(!$valid[0]["role_id"]) {
				die(json_encode(["status"=>2,"msg"=>"Invalid role"]));
			}
			// die(json_encode(["status"=>2,"msg"=>"Invalid captcha"]));
		}

		if(!$login_flag) {
			die(json_encode(["status"=>2,"msg"=>"Invalid credentials"]));
		}

		die(json_encode(["status"=>6,"msg"=>"Invalid captcha"]));
	}

	public function send_OTP_GraphMail($toEmail,$session_id) {
		$res = $this->db->query("Select * from email_templates where template_id=1");
		extract($res[0]);
		
		$otp_number = rand(100000, 999999);
		$mail_body=str_replace("{OTP}",trim($otp_number),trim($mail_body));
		
		$res = $this->db->query("UPDATE admin_sessions SET login_status=0,otp_number=:otp_number,otp_expired_on=Now() WHERE session_id=:session_id",["otp_number"=>$otp_number,"session_id"=>$session_id]);
		return Utils::sendMail($toEmail,$mail_subject,$mail_body,$mail_from);
	}

	public function sendMail($subject,$emailId,$messageBody,$name)
	{
		$rtnMailData = $this->db->query("select * from eTickets");

		if(count($rtnMailData)>0)
		{
			$userName=$rtnMailData[0]["user_name"];
			$clientId=$rtnMailData[0]["client_id"];
			$tenantId=$rtnMailData[0]["tenant_id"];
			$secret=$rtnMailData[0]["client_secret"];

			$graphMailer = new graphMailer($tenantId,$clientId,$secret);  
			//('tenantid','clientid','secret')

			$mailArgs =  array('subject' => $subject,
				'toRecipients' => array(
					array('name' => $name, 'address' => $emailId)
				),
				'importance' => 'normal',
				'body' => $messageBody
			);


			$graphMailer->sendMail($userName, $mailArgs);
		}
	}
}
?>