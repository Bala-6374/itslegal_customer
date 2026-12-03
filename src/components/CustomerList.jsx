import React, { useEffect, useState ,useRef } from "react";
import { Row, Col, Nav } from "react-bootstrap";
import AfterLoginHeader from "./AfterLoginHeader";
import { BsDownload } from "react-icons/bs";
import { useLocation, useNavigate } from "react-router-dom";
import axios from "axios";
import {Modal, Form} from "react-bootstrap";
import { FaRegEdit } from "react-icons/fa";
import { decryptPassport , encryptPassport} from "./crypto";
const BASEURL ="https://uat.mioot.com/vfseu_mioot/forms/ITSLLegal/customer/";
const PAYURL = "https://uat.mioot.com/vfseu_mioot/forms/ITSLLegal/payload/";

//const BASEURL = "https://ita.mioot.com/forms/ITSLLegal/customer/";
//const PAYURL = "https://ita.mioot.com/forms/ITSLLegal/payload/";
function CustomerList({ masterDetails, delegateDetails , refreshCustomer= {} }) {

    const [CustomerName, setCustomer] = useState(null);
    const [dockey, setDockey] = useState(null);
  const location = useLocation();
  const navigate = useNavigate();

  const formRef = useRef(null);


  const { session_id, session_token, request_id } = location.state || {};

  const [delegateForm, setDelegateForm] = useState({
    delegate_passport_no: "",
    delegate_name: "",
    delegate_national_id: "",
  });

  const [showPaymentConfirm, setShowPaymentConfirm] = useState(false);

const openPaymentConfirm = (e) => {
    e.preventDefault();

    if (!formRef.current) return;

    setShowPaymentConfirm(true);
};

const submitPayment = (target = "_blank") => {
    if (!formRef.current) return false;

    const form = formRef.current;

    form.method = "POST";
    form.action = PAYURL;
    form.target = target;

    console.log("Submitting to:", form.action);

    form.submit();
    setShowPaymentConfirm(false);
    return true;
};

const paynow = (e) => {
    e.preventDefault();
    submitPayment();
};


  const handleChange = (e) => {
  const { name, value } = e.target;

  setDelegateForm((prev) => ({
    ...prev,
    [name]: value,
  }));
};

  useEffect(() => {
    if (delegateDetails) {
      setDelegateForm({
        delegate_passport_no: decryptPassport(delegateDetails?.delegate_passport_no || ""),
        delegate_name: delegateDetails.delegate_name || "",
        delegate_national_id: delegateDetails.delegate_national_id || "",
      });
    }
  }, [delegateDetails]);

  // Validate session
  useEffect(() => {
    if (!session_id || !session_token || !request_id) {
      navigate("/");
      return;
    }

    const validateSession = async () => {
      try {
        const res = await axios.post(`${BASEURL}api/sessionvalidation/`, {
          session_id,
          session_token,
          request_id,
        });

        
        setCustomer(res.data.data[0].customer); 
        setDockey(res.data.data[0].document_key); 

        if (res.data.status !== 1) {
          navigate("/");
        }
      } catch (error) {
        console.error("Error calling validation API:", error);
        navigate("/");
      }
    };

    validateSession();
  }, [session_id, session_token, request_id, navigate]);

  // Fetch customer details
  
  const [show, setShow] = useState(false);
  const handleClose = () => setShow(false);
  //const handleShow = () => setShow(true);

  const handleShow = () => {

    const rawPassport = delegateDetails?.delegate_passport_no || "";
    const decryptedPassport = decryptPassport(rawPassport);
    console.log("Delegate passport raw:", rawPassport);
    console.log("Delegate passport decrypted:", decryptedPassport);

    setDelegateForm({
      delegate_passport_no: decryptedPassport,
      delegate_name: delegateDetails?.delegate_name || "",
      delegate_national_id: delegateDetails?.delegate_national_id || "",
    });

    setShow(true);
};
// const saveDelegate = async () => {
//   try {

//     const response = await axios.post(
//       `${BASEURL}api/savedelegatedetails/`,
//       {
//         session_id,
//         session_token,
//         request_id,
//         delegate_passport_no: delegateForm.delegate_passport_no,
//         delegate_name: delegateForm.delegate_name,
//         delegate_national_id: delegateForm.delegate_national_id,
//       }
//     );

//     if (response.data.status === 1) {
//       alert("Delegate details saved successfully.");
//       handleClose();
//       await refreshCustomer();

//     } else {
//       alert(response.data.msg);
//     }

//   } catch (error) {
//     console.error(error);
//     alert("Something went wrong.");
//   }
// };

const saveDelegate = async (proceedToPayment = false) => {

  // Trim values
  const passportNo = encryptPassport(delegateForm.delegate_passport_no?.trim());
  const delegateName = delegateForm.delegate_name?.trim();
  const nationalId = delegateForm.delegate_national_id?.trim();


  // Passport No validation
  // if (!passportNo) {
  //   alert("Please enter Delegate Passport Number.");
  //   return;
  // }

  // Delegate Name validation
  if (!delegateName) {
    alert("Please enter Delegate Name.");
    return;
  }

  // National ID validation
  if (!nationalId) {
    alert("Please enter Delegate National ID.");
    return;
  }

  // National ID format validation (10-12 alphanumeric characters)
  const regex = /^([a-zA-Z0-9]{10,12})$/;

  if (!regex.test(nationalId)) {
    alert("Delegate National ID must be 10 to 12 alphanumeric characters.");
    return;
  }

  let paymentWindow;
  let paymentTarget;
  if (proceedToPayment) {
    paymentTarget = `payment_${Date.now()}`;
    paymentWindow = window.open("", paymentTarget);
    if (!paymentWindow) {
      alert("Please allow pop-ups to continue to payment.");
      return;
    }
  }

  try {

    const response = await axios.post(
      `${BASEURL}api/savedelegatedetails/`,
      {
        session_id,
        session_token,
        request_id,
        delegate_passport_no: passportNo,
        delegate_name: delegateName,
        delegate_national_id: nationalId,
      }
    );

    if (response.data.status === 1) {
      if (!proceedToPayment) {
        alert("Delegate details saved successfully.");
      }
      handleClose();
      await refreshCustomer();
      if (proceedToPayment) {
        if (!submitPayment(paymentTarget)) {
          paymentWindow.close();
          alert("Unable to open the payment form.");
        }
      }
    } else {
      paymentWindow?.close();
      alert(response.data.msg);
    }

  } catch (error) {
    paymentWindow?.close();
    console.error(error);
    alert("Something went wrong.");
  }
};

  return (
    <>
      <AfterLoginHeader
        session_id={session_id}
        session_token={session_token}
        request_id={request_id}
        CustomerName={CustomerName}
      />
    <Modal
        show={showPaymentConfirm}
        onHide={() => setShowPaymentConfirm(false)}
        centered
        className="lang_form_model"
        backdrop="static"
        keyboard={false}
      >
        <Modal.Body>
          <p>
            Please update the delegate details before completing the payment. Once
            payment is completed, delegate details cannot be modified.
          </p>
          <p lang="si" className="mt-2">
            කරුණාකර ගෙවීම සම්පූර්ණ කිරීමට පෙර නියෝජිතයාගේ විස්තර යාවත්කාලීන කරන්න.
            ගෙවීම සම්පූර්ණ කිරීමෙන් පසු නියෝජිතයාගේ විස්තර වෙනස් කළ නොහැක.
          </p>
          <p lang="ta" className="mt-2">
            கட்டணத்தை நிறைவு செய்வதற்கு முன் பிரதிநிதியின் விவரங்களை புதுப்பிக்கவும்.
            கட்டணம் செலுத்தப்பட்ட பிறகு பிரதிநிதி விவரங்களை மாற்ற முடியாது.
          </p>
        </Modal.Body>
        <Modal.Footer>
          <button
            type="button"
            className="btn loging_btn"
            onClick={() => {
              setShowPaymentConfirm(false);
              handleShow();
            }}
          >
            Change delegate
          </button>
          <button
            type="button"
            className="btn loging_btn"
            onClick={paynow}
          >
            Continue to pay
          </button>
        </Modal.Footer>
      </Modal>

      <div className="form-group row">
        <div className="col-sm-12">
          <div className="appointments_list">
            {masterDetails ? (
              <>
                <Row className="mb-2">
                  <Col md={3}>
                    <strong>Reference No.</strong>
                  </Col>
                  <Col md={3}>
                    <div className="form-label">{masterDetails.request_id}</div>
                  </Col>
                  <Col md={3}>
                    <strong>Submitted On</strong>
                  </Col>
                  <Col md={3}>
                    <div className="form-label">{masterDetails.submitted_on}</div>
                  </Col>
                </Row>

                <Row className="mb-2">
                  <Col md={3}>
                    <strong>VAC</strong>
                  </Col>
                  <Col md={3}>
                    <div className="form-label">
                      {masterDetails.vac_name}
                    </div>
                  </Col>
                  <Col md={3}>
                    <strong>Current Status</strong>
                  </Col>
                  <Col md={3}>
                    <div className="form-label">{masterDetails.status_name}</div>
                  </Col>
                </Row>

                <Row>
                  <Col md={3}>
                    <strong>Payment Link</strong>
                  </Col>
                  <Col md={3}>
                        <div className="form-label">
                          {/* Hidden form */}
                         <form
                              id="actionForm"
                              ref={formRef}
                              method="POST"
                              action="https://ita.mioot.com/forms/ITSLLegal/payload/"
                              target="_blank"
                          >
                              <input type="hidden" name="request_id" value={request_id} />
                              <input type="hidden" name="sessionId" value={session_id} />
                              <input type="hidden" name="sessionToken" value={session_token} />
                          </form>

                          {(masterDetails.request_status==5)?<Nav.Link
                            href="#"
                            onClick={(e) => {
                              if (delegateDetails?.is_delegate == 1) {
                                openPaymentConfirm(e);
                              } else {
                                paynow(e);
                              }
                            }}
                            className="text-decoration-underline"
                            style={{ color: "var(--bs-primary)" }}
                          >
                            Pay now
                          </Nav.Link>:"Not Available"}
                          
                        </div>
                      </Col>

                  {/* <Col md={3}>
                    <strong>VAC</strong>
                  </Col>
                  <Col md={3}>
                    <div className="form-label">{masterDetails.vac_name}</div>
                  </Col> */}
                </Row>
              </>
            ) : (
              <p>Loading details...</p>
            )}
          </div>
        </div>
      </div>

      {(masterDetails?.request_status==5 && delegateDetails?.is_delegate==1)?<div className="form-group row mt-3">
        <div className="col-sm-12">
          <div className="appointments_list">
            
              <>

              <Row className="">
                <Col>
                <div className="notes_content">
                  <span><span className="cont_para"><a className="cursor_pointer" onClick={handleShow}>Click here</a> to change Delegate. <span className="text-danger">*</span> You will not be allowed to change your delegate after the payment has been completed.</span></span>
                </div>
                </Col>
              </Row>

              <Row className="mb-2">
                <Col md={12}>
                {/* <div className="legal_doc"></div> */}
                </Col>
              </Row> 
                <Row className="mb-2">
                         
                          <Col md={3}>
                            <strong>Delegate Passport No</strong>
                          </Col>
                          <Col md={3}>
                            <div className="form-label">
                              {decryptPassport(delegateDetails?.delegate_passport_no)}
                            </div>
                          </Col>

                          <Col md={3}>
                            <strong>Delegate Name</strong>
                          </Col>
                          <Col md={3}>
                            <div className="form-label">
                              {delegateDetails?.delegate_name || "-"}
                            </div>
                          </Col>
                        </Row>

                        <Row className="mb-2">
                          <Col md={3}>
                            <strong>Delegate National Id</strong>
                          </Col>
                          <Col md={3}>
                            <div className="form-label">
                              {delegateDetails?.delegate_national_id || "-"}
                            </div>
                          </Col>
                        </Row>           
              </>
            
          </div>
        </div>
      </div>:""}
    
    <Modal
    show={show}
    onHide={handleClose}
    className="legalization_form_model"
    backdrop="static"
>
    <Modal.Header closeButton>
        <Modal.Title className="model_title">
            <h6 className="p-0 m-0">Delegate Details</h6>
        </Modal.Title>
    </Modal.Header>

    <Modal.Body>
        <div className="row">

            <div className="col-sm-6">
                <Form.Group className="mb-3">
                    <Form.Label>Delegate Passport No</Form.Label>
                     

   <Form.Control
                        autoComplete="off"
                        type="text"
                        name="delegate_passport_no"
                        value={delegateForm.delegate_passport_no}
                        onChange={handleChange}
                    />

                  
                </Form.Group>
            </div>

            <div className="col-sm-6">
                <Form.Group className="mb-3">
                    <Form.Label>Delegate Name</Form.Label>
                    <Form.Control
                        autoComplete="off"
                        type="text"
                        name="delegate_name"
                        value={delegateForm.delegate_name}
                        onChange={handleChange}
                    />
                </Form.Group>
            </div>

            <div className="col-sm-6">
                <Form.Group className="mb-3">
                    <Form.Label>Delegate National Id</Form.Label>
                   <Form.Control
                        autoComplete="off"
                        type="text"
                        name="delegate_national_id"
                        value={delegateForm.delegate_national_id}
                        onChange={handleChange}
                    />
                </Form.Group>
            </div>

            <div className="col-sm-12 text-end">
                <button
                    type="button"
                    className="btn loging_btn"
                    onClick={() => saveDelegate(true)}
                >
                    Update proceed to pay
                </button>&nbsp;


                 <button
                    type="button"
                    className="btn loging_btn"
                    onClick={handleClose}
                >
                    Cancel
                </button>

            </div>


        </div>
    </Modal.Body>
</Modal>


    </>
  );
}

export default CustomerList;
