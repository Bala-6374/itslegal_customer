import Button from "react-bootstrap/Button";
import Container from "react-bootstrap/Container";
import Form from "react-bootstrap/Form";
import Nav from "react-bootstrap/Nav";
import Navbar from "react-bootstrap/Navbar";
import NavDropdown from "react-bootstrap/NavDropdown";
import logo from "../assets/logo.png";
import { Link } from "react-router-dom";
import Logout from "./Logout";
function Header({ BASEURL }) {
  return (
    <Navbar
      expand="lg"
      className="bg-body-tertiary bg-header border-bottom"
      fixed="top"
    >
      <Container>
        <Navbar.Brand href="#" className="m-0">
          <div className="">
            <img src={`${BASEURL}/assets/logo-EkJSdDOJ.png`}  alt="logo" className="site_logo img-fluid" />
          </div>
        </Navbar.Brand>
        <Navbar.Toggle aria-controls="navbarScroll" />
        <Navbar.Collapse id="navbarScroll">
          <Nav
            className="me-auto my-2 my-lg-0"
            style={{ maxHeight: "100px" }}
            navbarScroll
          ></Nav>
          <Form className="d-flex">
            {/* <Logout /> */}
          </Form>
        </Navbar.Collapse>
      </Container>
    </Navbar>
  );
}

export default Header;
