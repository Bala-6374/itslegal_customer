import React from "react";
import { Row, Col, Button } from "react-bootstrap";

function PayButton() {
  return (
    <>
      <Row className="mt-2">
        <Col>
          <Button
            variant="primary"
            type="submit"
            className="btn-theam loging_btn w-100"
          >
            Submit
          </Button>
        </Col>
      </Row>
    </>
  );
}

export default PayButton;
