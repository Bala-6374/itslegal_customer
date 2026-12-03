import React,{ useEffect, useState ,useRef } from "react";
import {
  Container,
  Row,
  Col,
  Form,
  Button,
  InputGroup,
  Nav,
} from "react-bootstrap";
import "../css/style.css";
import { BsClockHistory } from "react-icons/bs";
// import { useNavigate } from "react-router-dom";
import Accordion from "react-bootstrap/Accordion";
import PayButton from "./PayButton";
import { BsDownload } from "react-icons/bs";
import { Link } from "react-router-dom";
import CustomerList from "./CustomerList";
import { useLocation,useNavigate } from "react-router-dom";
import axios from "axios";



const CURURL ="https://uat.mioot.com/vfseu_mioot/forms/ITSLLegal/";
//const CURURL ="https://ita.mioot.com/forms/ITSLLegal/";
const BASEURL = CURURL+"customer/";



const Mydetails = () => {


  const [masterDetails, setMasterDetails] = useState(null);
  const [requestDetails, setRequestDetails] = useState(null);
  const [delegateDetails, setDelegateDetails] = useState(null);

  const location = useLocation();
  const navigate = useNavigate();
  
   const { session_id, session_token, request_id } = location.state || {};
 const fetchCustomerDetails = async () => {
      try {
        const res = await axios.post(`${BASEURL}api/customers/`, {
          session_id,
          session_token,
          request_id,
        });

        //console.log("status >>", res.data.status);

        if (res.data.status === 1) {
          //console.log("Request Details:", res.data.request_details);

          
          
          // Assign correctly
          setMasterDetails(res.data.master_details?.[0] || null);
          setRequestDetails(res.data.request_details || null);
          const delegateRecord = res.data.request_details?.find((detail) => detail.is_delegate === 1) || res.data.request_details?.[0] || null;
          setDelegateDetails(delegateRecord);

          //console.log("requestDetails ",requestDetails);
        } else {
          navigate("/");
        }
      } catch (error) {
        console.error("Error calling customers API:", error);
        navigate("/");
      }
    };


    const getCurrentTime = () => {
  const now = new Date();

  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");

  const hours = String(now.getHours()).padStart(2, "0");
  const minutes = String(now.getMinutes()).padStart(2, "0");
  const seconds = String(now.getSeconds()).padStart(2, "0");

  return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
};

const activityTimeRef = useRef(getCurrentTime());
const iamLive = async () => {
  try {
    if (!session_id || !session_token) {
      console.log("Session ID or Session Token missing");
      return;
    }

    const activityTime = getCurrentTime();

    activityTimeRef.current = activityTime;

    const requestData = {
      session_id: session_id,
      session_token: session_token,
      activity_time: activityTime,
    };

    const response = await fetch(
      `${BASEURL}api/Iamlive/`,
      {
        method: "POST",
        headers: {
          "Content-Type": "text/plain",
        },
        body: JSON.stringify(requestData),
      }
    );

    if (!response.ok) {
      throw new Error(`HTTP Error: ${response.status}`);
    }

    const res = await response.json();

    console.log("IamLive Response:", res);

    if (res.status === 1) {
      if (res.updated_activity_time) {
        activityTimeRef.current = res.updated_activity_time;
      }

      console.log("Session is active");
    }

    if (res.status === 4) {
      console.log("Session expired. Redirecting to login...");

      navigate("/");
      return;
    }

    if (res.status === 3) {
      console.log("Invalid session. Redirecting to login...");

      navigate("/");
      return;
    }

    if (res.status === 2) {
      console.log("Invalid request");
    }

  } catch (error) {
    console.error("IamLive API Error:", error);
  }
};

useEffect(() => {
  if (!session_id || !session_token) {
    return;
  }

  // Call once immediately
  iamLive();

  // Call every 5 minutes
  const intervalId = setInterval(() => {
    iamLive();
  }, 5 * 60 * 1000);

  // Stop interval when component is unmounted
  return () => {
    clearInterval(intervalId);
  };

}, [session_id, session_token]);

useEffect(() => {
    if (!session_id || !session_token || !request_id) {
      navigate("/");
      return;
    }

   

    fetchCustomerDetails();
  }, [session_id, session_token, request_id, navigate]);



  return (
    <>
      <section className="dash_section">
        <Container>
          <Row>
            <Col md={12}>
              <div className="admin_form_card">
                <div className="form_box">
                  <Form id="myForms" autoComplete="off">
                    <h6 className="form_title mb-3">
                      Italy in Colombo-Legalization
                    </h6>

                    <CustomerList
                      session_id={session_id}
                      session_token={session_token}
                      request_id={request_id}
                      masterDetails={masterDetails}
                      delegateDetails={delegateDetails}
                      refreshCustomer={fetchCustomerDetails}

                    />

                    <div className="mt-3">
                      <Row>
                          <Col>
                            <Accordion defaultActiveKey="0" alwaysOpen>
                              {requestDetails?.map((applicant, index) => (
                                <Accordion.Item eventKey={index.toString()} key={index}>
                                  <Accordion.Header>
                                    {applicant.first_name} {applicant.last_name}
                                  </Accordion.Header>
                                  <Accordion.Body>
                                    {/* Applicant Info */}
                                    <Row className="mb-2">
                                      <Col sm={6}>
                                        <Form.Group controlId={`fname-${index}`}>
                                          <Form.Label>First Name</Form.Label>
                                          <Form.Control type="text" value={applicant.first_name} disabled />
                                        </Form.Group>
                                      </Col>
                                      <Col sm={6}>
                                        <Form.Group controlId={`lname-${index}`}>
                                          <Form.Label>Last Name</Form.Label>
                                          <Form.Control type="text" value={applicant.last_name} disabled />
                                        </Form.Group>
                                      </Col>
                                    </Row>

                                    <Row className="mb-2">
                                      <Col sm={6}>
                                        <Form.Group controlId={`email-${index}`}>
                                          <Form.Label>Email Id</Form.Label>
                                          <Form.Control type="email" value={applicant.email_id} disabled />
                                        </Form.Group>
                                      </Col>
                                      <Col sm={6}>
                                        <Form.Group controlId={`phone-${index}`}>
                                          <Form.Label>Mobile Number</Form.Label>
                                          <Form.Control type="tel" value={applicant.contact_number} disabled />
                                        </Form.Group>
                                      </Col>
                                    </Row>


                                    <Row className="mb-2">
                                      <Col sm={6}>
                                        <Form.Group controlId={`email-${index}`}>
                                          <Form.Label>DOB</Form.Label>
                                          <Form.Control type="email" value={applicant.dob} disabled />
                                        </Form.Group>
                                      </Col>
                                      <Col sm={6}>
                                        <Form.Group controlId={`phone-${index}`}>
                                          <Form.Label>Gender</Form.Label>
                                          <Form.Control type="tel" value={applicant.gender} disabled />
                                        </Form.Group>
                                      </Col>
                                    </Row>

                                    <Row className="mb-2">
                                      <Col sm={6}>
                                        <Form.Group controlId={`email-${index}`}>
                                          <Form.Label>Passport Number</Form.Label>
                                          <Form.Control type="email" value={applicant.passport_number} disabled />
                                        </Form.Group>
                                      </Col>
                                      <Col sm={6}>
                                        <Form.Group controlId={`phone-${index}`}>
                                          <Form.Label>Passport Expdate</Form.Label>
                                          <Form.Control type="tel" value={applicant.passport_expiry_date} disabled />
                                        </Form.Group>
                                      </Col>
                                    </Row>


                                    <Row className="mt-3">
                                      <Col sm={6}>
                                        <Form.Group controlId={`email-${index}`}>
                                          
                                          <div className="form-label">
                                            {applicant.appointment_details?.length > 0 ? (
                                              applicant.appointment_details.map((appointment, appointmentIndex) => {
                                                const appointmentLetter = appointment.appointment_letter || appointment.appoinment_letter;
                                                const canDownload = (appointment.booking_status ?? applicant.booking_status) == 6;

                                                return canDownload && appointmentLetter ? (
                                                  <div className="d-flex gap-2" key={`${appointmentLetter}-${appointmentIndex}`}>
                                                    <Form.Label>Download Appoinment Letter :</Form.Label>
                                                    <Nav.Link
                                                      href={`${CURURL}openDocument/?${session_id}_${appointment.document_key || applicant.document_key}_${appointmentLetter}_1`}
                                                      download
                                                      className="text-decoration-underline"
                                                      style={{ color: "var(--bs-primary)", fontWeight: "bold" }}
                                                    >
                                                      Download
                                                    </Nav.Link>
                                                  </div>
                                                ) : null;
                                              })
                                            ) : applicant.booking_status == 6 && applicant.appoinment_letter ? (
                                              <div className="d-flex gap-2">
                                                <Form.Label>Download Appoinment Letter :</Form.Label>
                                                <Nav.Link
                                                  href={`${CURURL}openDocument/?${session_id}_${applicant.document_key}_${applicant.appoinment_letter}_1`}
                                                  download
                                                  className="text-decoration-underline"
                                                  style={{ color: "var(--bs-primary)", fontWeight: "bold" }}
                                                >
                                                  Download
                                                </Nav.Link>
                                              </div>
                                            ) : (
                                              <div className="d-flex gap-2">
                                                <Form.Label>Download Appoinment Letter :</Form.Label>
                                                <span>Not Yet Generated</span>
                                              </div>
                                            )}
                                          </div>
                                        </Form.Group>
                                      </Col>
                                      
                                    </Row>

                                    {/* Document Details */}
                                    <Row className="form-group">
                                      <Col sm={12}>
                                        <h6 className="form_title mb-2">Document Details</h6>
                                        <div className="new_table_design new_table_overflow-vertical">
                                          <table className="table table-bordered m-0">
                                            <thead className="table-active">
                                              <tr>
                                                <th scope="col">Document Name</th>
                                                <th scope="col">Document Number</th>
                                                <th scope="col">Booking Waitlist No</th>
                                                <th scope="col">Current Waitlist No</th>
                                              </tr>
                                            </thead>
                                            
                                            <tbody>
                                              {applicant.document_details?.length > 0 ? (
                                                  applicant.document_details.map((doc, dIndex) => {
                                                    // Build the document URL
                                                    const documentUrl = `${CURURL}openDocument/?${session_id}_${doc.document_key}_${doc.file_name}`;

                                                    return (
                                                      <tr key={dIndex}>
                                                        <td data-label="Document Name">
                                                          <div className="mobile_newtable d-flex gap-2">
                                                            {doc.document_name}
                                                            <Nav.Link href={documentUrl} target="_blank">
                                                              <BsDownload />
                                                            </Nav.Link>
                                                          </div>
                                                        </td>
                                                        <td data-label="Document Number">{doc.document_number}</td>
                                                        <td data-label="Booking Waitlist No">{doc.waitlist_no}</td>
                                                        <td data-label="Current Waitlist No">{doc.current_waitlist_no}</td>
                                                      </tr>
                                                    );
                                                  })
                                                ) : (
                                                  <tr>
                                                    <td colSpan="4" className="text-center">
                                                      No documents available
                                                    </td>
                                                  </tr>
                                                )}

                                            </tbody>
                                          </table>
                                        </div>
                                      </Col>
                                    </Row>
                                  </Accordion.Body>
                                </Accordion.Item>
                              ))}
                            </Accordion>
                          </Col>
                        </Row>


                      {/* Pay Buttom Componrnt */}
                      {/* <PayButton /> */}
                    </div>
                  </Form>
                </div>
              </div>
            </Col>
          </Row>
        </Container>
      </section>
    </>
  );
};

export default Mydetails;
