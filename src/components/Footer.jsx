import React from "react";
import { Container,Row, Col } from "react-bootstrap";

const Footer = () => {
  return (
    
    <>
    <footer className="footer mt-auto py-3 bg-light">
      <Container>
      <Row>
        <Col className="text-center">
          <p className="footer_para">Copyright © VFS Global. All Rights Reserved</p>
        </Col>
      </Row>
    </Container>          
    </footer>
    </>

);
};

export default Footer;



