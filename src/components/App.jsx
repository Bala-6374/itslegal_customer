import React from "react";
import "./App.css";
import {  
  Routes,
  Route,
  NavLink,
  BrowserRouter,
} from "react-router-dom";
import Header from "./components/Header";
import Footer from "./components/Footer";
import "bootstrap/dist/css/bootstrap.min.css";
import "./css/style.css";
import Login from "./components/Login";
import Mydetails from "./components/Mydetails";
function App() {
  return (
    <>
     {/* <BrowserRouter basename="/vfseu_mioot/forms/ITSLLegal/customer/"> */}
     <BrowserRouter>
      <main className="flex-shrink-0">
          <Routes>
            <Route path="/" element={<Login />} />
            <Route path="/login" element={<Login />} />
            <Route path="/mydetails" element={<Mydetails />} />
          </Routes>
      </main>
      </BrowserRouter>
     
      <Footer />
    </>
  );
}

export default App;
