<?php


function ExecuteNonQuery($argConn,$sql,$params)
{
    try {
			$argConn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$stmt = $argConn->prepare($sql);

			foreach ($params as $pName => $pValue) {
				
				$stmt->bindValue(":".$pName, $pValue);
			}
			
			//$stmt->debugDumpParams(); 
		  
			$results=$stmt->execute();
			
			if ( false===$results ) {
			  echo $stmt->error;
				return false;
			}
			
			return true;

    } catch (PDOException $e) {
        //echo $e->getMessage();
       
    }

    return false;

}
function ExecuteQueryRtnId($argConn,$sql,$params)
{
    $id=0;
	try {
			
			
		$argConn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		$stmt = $argConn->prepare($sql);

        foreach ($params as $pName => $pValue) {
			//$pName=str_replace('"','',$pName);
			
			$stmt->bindValue(":".$pName, $pValue);
        }
		
		//$stmt->debugDumpParams(); 
      
        $results=$stmt->execute();
		
		if ( false===$results ) {
			  //echo $stmt->error;
				
			}
		
		$id = $argConn->lastInsertId();
      

    } catch (PDOException $e) {
        //$e->getMessage();
		
       
    }

    return  $id;

}


function ExecuteReader($argConn,$sql,$params)
{
    try {
        
		$stmt = $argConn->prepare($sql);

        foreach ($params as $pName => $pValue) {
           
		   
		   $stmt->bindValue(":".$pName, $pValue);
        }
		
		//$stmt->debugDumpParams(); 

		$stmt->execute();
        
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
		
		//print_r($results);
      
		/*if ( false===$results ) {
		  echo $stmt->error;
		}*/

        return $results;
        
    } catch (PDOException $e) {
       echo  $e->getMessage();
    }
}



function ExecuteScalar($argConn,$sql,$params,$columnGet)
{
    $rGetValue=0;
	try {

        
        $argConn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $stmt = $argConn->prepare($sql);

        foreach ($params as $pName => $pValue) {
            $stmt->bindValue(":".$pName, $pValue);
        }
		
		
		
		$result=$stmt->execute();
		
		if ( false===$result ) {
		  echo $stmt->error;
		}
		
		//$stmt->debugDumpParams(); 

        if ($stmt->rowCount() > 0){
			$check = $stmt->fetch(PDO::FETCH_ASSOC);
			$rGetValue = isset($check[$columnGet])?$check[$columnGet]:0;
			
		}

    } catch (PDOException $e) {
        echo $e->getMessage();
    }
	
	return $rGetValue;
}

?>