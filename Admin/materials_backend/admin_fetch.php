<?php

    if (!isset($conn)) {
        require_once '../../db_connect.php';
    }

    $adminMaterials = [];
    $adminMaterialCounts = [];

    if ($conn) {

        $query = "SELECT reviewerid, reviewertitle, description, date_uploaded, date_modified, groupid, status, visibleto
                FROM reviewer 
                WHERE facultyid IS NULL OR facultyid = 0
                ORDER BY groupid, date_modified DESC, date_uploaded DESC";
        
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {

                $courseKey = '';
                
                switch ($row['groupid']) {
                    case 1:
                        $courseKey = 'admin_beed_professional';
                        break;
                    case 2:
                        $courseKey = 'admin_beed_general';
                        break;
                    case 3:
                        $courseKey = 'admin_bsed_professional';
                        break;
                    case 4:
                        $courseKey = 'admin_bsed_general';
                        break;
                    case 5:
                        $courseKey = 'admin_bsed_math';
                        break;
                    case 6:
                        $courseKey = 'admin_bsed_science';
                        break;
                    case 7:
                        $courseKey = 'admin_bsed_english';
                        break;
                    default:
                        continue 2; 
                }
                
                if (!isset($adminMaterials[$courseKey])) {
                    $adminMaterials[$courseKey] = [];
                    $adminMaterialCounts[$courseKey] = 0;
                }
                
                $displayDate = $row['date_modified'] ? $row['date_modified'] : $row['date_uploaded'];
                
                $adminMaterials[$courseKey][] = [
                    'reviewerid' => $row['reviewerid'],
                    'title' => $row['reviewertitle'],
                    'description' => $row['description'],
                    'date' => $displayDate,
                    'status' => $row['status'],
                    'visibleto' => $row['visibleto']
                ];
                
                $adminMaterialCounts[$courseKey]++;
            }
        }
    }
?>
