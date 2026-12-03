import Button from "react-bootstrap/Button";
import Container from "react-bootstrap/Container";
import Form from "react-bootstrap/Form";
import Nav from "react-bootstrap/Nav";
import Navbar from "react-bootstrap/Navbar";
import NavDropdown from "react-bootstrap/NavDropdown";
import logo from "../assets/logo.png";
import { Link } from "react-router-dom";
import Logout from "./Logout";

import axios from "axios";
import { useNavigate } from "react-router-dom";

//const BASEURL ="https://ita.mioot.com/forms/ITSLLegal/customer/";
const BASEURL ="https://uat.mioot.com/vfseu_mioot/forms/ITSLLegal/customer/";


function AfterLoginHeader({ session_id, session_token, request_id , CustomerName}) {


  const navigate = useNavigate();

  const handleLogout = async () => {
    try {

      const logoutParams = {
          session_id: session_id,
          session_token: session_token,
          request_id: request_id
        }

        const res = await axios.post(BASEURL+"api/logout/",logoutParams);
        console.log("Login API Response:", res.data);
        if (res.data.status === 1) {
            navigate("/");
        }

      // Redirect to login page
      
    } catch (error) {
      console.error("Logout failed:", error);
      navigate("/"); // still go to login even if API fails
    }
  };



  return (
    <Navbar
      expand="lg"
      className="bg-body-tertiary bg-header border-bottom"
      fixed="top"
    >
      <Container>
        <Navbar.Brand href="#" className="m-0">
          <div className="">
            <img 
                src={`${BASEURL}/assets/logo-EkJSdDOJ.png`} 
                alt="logo" 
                className="site_logo img-fluid" 
              />
          </div>
        </Navbar.Brand>
        <Navbar.Toggle aria-controls="navbarScroll" />
        <Navbar.Collapse id="navbarScroll">
          <Nav
            className="me-auto my-2 my-lg-0"
            style={{ maxHeight: "100px" }}
            navbarScroll
          ></Nav>
              <div className="" style={{fontSize: "0.9rem"}}>
                <span>Welcome {CustomerName}</span>
                <Nav.Item>
                  <Nav.Link style={{ color: "blue", cursor: "pointer",textAlign:"right" }} onClick={handleLogout} >
                    Logout
                  </Nav.Link>  
                </Nav.Item>
            </div>
        </Navbar.Collapse>
      </Container>
    </Navbar>
  );
}

export default AfterLoginHeader;
