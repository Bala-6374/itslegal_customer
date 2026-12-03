import React, { useState,useEffect } from "react";
import { Container, Row, Col, Form, Button, InputGroup, Modal } from "react-bootstrap";
//import capchaImg from "../assets/capcha.png";
import { BsEye, BsEyeSlash } from "react-icons/bs";
import { useNavigate } from "react-router-dom";
import axios from "axios";
import CryptoJS from "crypto-js";
import Header from "./Header";

const BASEURL ="https://uat.mioot.com/vfseu_mioot/forms/ITSLLegal/customer/";
//const BASEURL ="https://ita.mioot.com/forms/ITSLLegal/customer/";

function Login() {
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [captcha, setCaptcha] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [validated, setValidated] = useState(false);
  const [capchaImg, setCaptchaImg] = useState("");

  const [session_id, setSssionId] = useState("");
  const [session_token, setSssionToken] = useState("");
  const [EncryptionKey, setEncryptionKey] = useState("");
  const [showSessionConfirm, setShowSessionConfirm] = useState(false);
  const [sessionConfirmMessage, setSessionConfirmMessage] = useState("");


  



  const navigate = useNavigate();

  const redBorderStyle = {
    border: "1px solid red",
  };

function encryptPasswordEcbBase64(password, encryptionKey) {
  // Parse key as UTF-8 (since it's a plain string, not hex)
  const key = CryptoJS.enc.Utf8.parse(encryptionKey);

  // Encrypt
  const encrypted = CryptoJS.AES.encrypt(password, key, {
    mode: CryptoJS.mode.ECB,
    padding: CryptoJS.pad.Pkcs7
  });

  // Return Base64 string
  return CryptoJS.enc.Base64.stringify(encrypted.ciphertext);
}


 
 

  const submitLogin = async () => {
     try {

      const passwordSend = encryptPasswordEcbBase64(password, EncryptionKey);
      //console.log("Encrypted Password:", passwordSend);
      
        const loginParams = {
          session_id: session_id,
          session_token: session_token,
          email: email,
          password: passwordSend,
          //encryption_key: EncryptionKey,
          captcha: captcha,
        }

        const res = await axios.post(BASEURL+"api/login/",loginParams);
        //console.log("Login API Response:", res.data);
        if (res.data.status === 1 && res.data.session_id) {
            setShowSessionConfirm(false);

            //console.log("session_id",res.data.session_id);
            //console.log("session_token",res.data.session_token);
            //console.log("request_id",res.data.request_id);

            navigate("/Mydetails/", {
                state: {
                  session_id: res.data.session_id,
                  session_token: res.data.session_token,
                  request_id: res.data.request_id,
                },
              });
          }else if(res.data.status === 5){
            alert(res.data.msg);
           // getCaptcha(res.data.session_id);
            const captchaUrl = await getCaptcha(res.data.session_id);
            setCaptchaImg(captchaUrl);
          }else if(res.data.status === 7){
            setSessionConfirmMessage(res.data.msg || "You have an active login session already. Confirm to terminate the old session?");
            setShowSessionConfirm(true);
          }else if(res.data.status === 3){
            alert(res.data.msg);
          }else{
            alert(res.data.msg);
          }
        
      } catch (err) {
        //console.error("Error fetching token:", err);
      }

  };

  const loginSubmit = async (e) => {
    e?.preventDefault();
    setValidated(true);

    // Do not call the Login API until the client-side fields are valid.
    const isEmailValid = /^\S+@\S+\.\S+$/.test(email.trim());
    const isPasswordValid = password.trim().length >= 6;
    const isCaptchaValid = Boolean(captcha.trim());
    if (!isEmailValid || !isPasswordValid || !isCaptchaValid) return;

    await submitLogin();
  };

  const getBorderStyle = (condition) =>
    validated && condition ? redBorderStyle : {};

const getCaptcha = async (sessionId) => {
  try {
    const captchaRes = await axios.get(`${BASEURL}api/captcha/?session_id=${sessionId}`,{ responseType: "blob" }
    );

    // Convert the image blob to a URL for <img> src
    return URL.createObjectURL(captchaRes.data);

  } catch (err) {
    //console.error("Error fetching captcha:", err);
    return "";
  }
};


const effectRun = React.useRef(false);

useEffect(() => {
  if (effectRun.current === false) {
    const fetchTokenAndCaptcha = async () => {
      try {
        const res = await axios.post(
          BASEURL+"api/generatetoken/",
          { token: "SxBTFDhQGrUxYtto" }
        );

        //console.log("Token API Response:", res.data);

        if (res.data.status === 1 && res.data.session_id) {


        setSssionId(res.data.session_id);
        setSssionToken(res.data.session_token);
        setEncryptionKey(res.data.encryption_key);

          const captchaUrl = await getCaptcha(res.data.session_id);
          setCaptchaImg(captchaUrl);
        }
      } catch (err) {
        ////console.error("Error fetching token:", err);
      }
    };

    fetchTokenAndCaptcha();
    effectRun.current = true;
  }
}, []);




  return (
    <>
     <Header BASEURL={BASEURL}/>
     <Container className="login_card_section">
      <Row className="justify-content-center">
        <Col sm={12} md={12}>
          <div className="login_form_card p-4 border rounded">
            <Form autoComplete="off" noValidate onSubmit={loginSubmit}>
              <h6 className="text-center mb-2">Applicant Login</h6>

              {/* Email */}
              <Form.Group controlId="txtLoginEmail">
                <Form.Label>
                  Email <span className="text-danger">*</span>
                </Form.Label>
                <Form.Control
                  autoComplete="off"
                  type="text"
                  required
                  pattern="[^\\s@]+@[^\\s@]+\\.[^\\s@]+"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  style={getBorderStyle(!email.trim() || !/\S+@\S+\.\S+/.test(email))}
                />
              </Form.Group>

              {/* Password */}
              <Form.Group controlId="txtLoginPassword">
                <Form.Label>
                  Password <span className="text-danger">*</span>
                </Form.Label>
                <InputGroup>
                  <Form.Control
                    autoComplete="off"
                    type={showPassword ? "text" : "password"}
                    required
                    minLength={6}
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    style={getBorderStyle(!password.trim() || password.length < 6)}
                  />
                  <Button
                    variant=""
                    style={{border: "1px solid #dee2e6"}}
                    onClick={() => setShowPassword(!showPassword)}
                  >
                    {showPassword ? <BsEyeSlash /> : <BsEye />}
                  </Button>
                </InputGroup>
              </Form.Group>

              {/* Captcha */}
              <Form.Group controlId="txtCaptcha" className="mb-2">
                <Form.Label>
                  Enter the Captcha <span className="text-danger">*</span>
                </Form.Label>
                <Form.Control
                  autoComplete="off"
                  type="text"
                  required
                  value={captcha}
                  onChange={(e) => setCaptcha(e.target.value)}
                  style={getBorderStyle(!captcha.trim())}
                />

               

                {capchaImg ? (
                  <img
                    src={capchaImg}
                    alt="captcha"
                    className="mt-2"
                    style={{ height: "auto", width: "150px" }}
                  />
                ) : (
                  <span className="text-muted">Loading captcha...</span>
                )}

              </Form.Group>

              <Button
                type="submit"
                className="btn loging_btn w-100"
              >
                Login
              </Button>
            </Form>
          </div>
        </Col>
      </Row>
    </Container>
    <Modal show={showSessionConfirm} onHide={() => setShowSessionConfirm(false)} centered>
      <Modal.Body className="text-center p-4">
        <p className="mb-4">{sessionConfirmMessage}</p>
        <div className="d-flex justify-content-center gap-2">
          <Button variant="danger" onClick={submitLogin}>Yes</Button>
          <Button variant="danger" onClick={() => setShowSessionConfirm(false)}>No</Button>
        </div>
      </Modal.Body>
    </Modal>
    </>

  );
}

export default Login;
