<?php
		 
		 function DBConnection($hostName,$dbName,$uName,$password)
		 {
			 try
			 {
				$PDO = new PDO("mysql:host=".$hostName.";dbname=".$dbName,$uName,$password);
					
				// set the PDO error mode to exception
				$PDO->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
					 
				return $PDO;
				
			}
			catch (PDOException $e) {
				echo $e->getMessage();
				//throw $e;
			}
		 }
   
   
 ?>