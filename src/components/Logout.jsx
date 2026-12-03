
import Button from "react-bootstrap/Button";
import Container from "react-bootstrap/Container";
import Form from "react-bootstrap/Form";
import Nav from "react-bootstrap/Nav";
import Navbar from "react-bootstrap/Navbar";
import NavDropdown from "react-bootstrap/NavDropdown";

import { Link } from "react-router-dom";
function Logout() {
  return (
    <div className="d-flex gap-3 align-items-center">
        <span>Welcome</span>
        <Nav.Item>
        <Nav.Link href="/" style={{ color: "blue", cursor: "pointer" }}>
            Logout
        </Nav.Link>  
        </Nav.Item>
    </div>
  );
}

export default Logout;
