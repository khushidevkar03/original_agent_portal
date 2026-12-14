     private function getTransactionHistoryPortalWiseAll()
    {
          $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

    
        $portal_id = $this->_request['portal_id'];
        try
        {
            $query = "SELECT
            wp.id,
            wp.portal_id,
            p.name AS portal_name,
            wp.transaction_type,
            wp.amount,
            wp.balance_before,
            wp.balance_after,
            wp.transaction_date,
            wp.remarks,
            p.beneficiary_name,
            p.beneficiary_account_no,
            p.bank_name,
            p.ifsc_code,
            wp.receipt,
            ta.username AS created_by_username,
            wp.payment_date,
            wp.booking_id
            FROM wallet_passbook AS wp
            LEFT JOIN portals AS p ON wp.portal_id = p.id
            LEFT JOIN taxivaxi_admins AS ta ON wp.created_by = ta.id
            WHERE wp.portal_id=$portal_id 
            ORDER BY wp.id DESC";


            $sql = mysqli_query($this->db, $query);

            if(mysqli_num_rows($sql) > 0)
            {
                $transaction_history = array();
                while($row = mysqli_fetch_assoc($sql))
                {
                    $transaction_history[] = $row;
                }

                $result = array('access_token'=> $token_id, 'transaction_history' => $transaction_history);
                $success = array('success' => "1","error" => "","response"=> $result);
                $this->response($this->json($success), 200);
            }
            else
            {
                $response = array('success'=> "0",'error'  => 'No Portal Found');
                $this->response($this->json($response),200);
            }
        }
        catch(Exception $e){
            $response = array('success'=> "0",'error'  => $e->getMessage());
            $this->response($this->json($response),200);
        }
    }

     private function getTransactionHistoryDateWise()
{
    $token_id = $this->_request['access_token'];
    $auth_id = $this->checkTaxivaxiAdmin($token_id);

    $portal_id = intval($this->_request['portal_id']);
    $from_date = isset($this->_request['from_date']) ? $this->_request['from_date'] : null;
    $to_date = isset($this->_request['to_date']) ? $this->_request['to_date'] : null;

    try
    {
        // Build base query
        $query = "SELECT
            wp.id,
            wp.portal_id,
            p.name AS portal_name,
            wp.transaction_type,
            wp.amount,
            wp.balance_before,
            wp.balance_after,
            wp.transaction_date,
            wp.remarks,
            p.beneficiary_name,
            p.beneficiary_account_no,
            p.bank_name,
            p.ifsc_code,
            wp.receipt,
            ta.username AS created_by_username,
            wp.booking_id
        FROM wallet_passbook AS wp
        LEFT JOIN portals AS p ON wp.portal_id = p.id
        LEFT JOIN taxivaxi_admins AS ta ON wp.created_by = ta.id
        WHERE wp.portal_id = $portal_id";

        // Add date filter if provided
        if ($from_date && $to_date) {
            $query .= " AND DATE(wp.transaction_date) BETWEEN '$from_date' AND '$to_date'";
        }

        $sql = mysqli_query($this->db, $query);

        if(mysqli_num_rows($sql) > 0)
        {
            $transaction_history = array();
            while($row = mysqli_fetch_assoc($sql))
            {
                $transaction_history[] = $row;
            }

            $result = array('access_token'=> $token_id, 'transaction_history' => $transaction_history);
            $success = array('success' => "1","error" => "","response"=> $result);
            $this->response($this->json($success), 200);
        }
        else
        {
            $response = array('success'=> "0",'error'  => 'No transactions found');
            $this->response($this->json($response),200);
        }
    }
    catch(Exception $e){
        $response = array('success'=> "0",'error'  => $e->getMessage());
        $this->response($this->json($response),200);
    }
}