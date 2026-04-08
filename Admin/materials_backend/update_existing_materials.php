<?php
// Script to update existing faculty materials with proper classlistid
// Run this AFTER applying the database migration

require_once '../../db_connect.php';

// Check if classlistid column exists
$checkColumn = $conn->query("SHOW COLUMNS FROM reviewer LIKE 'classlistid'");
if ($checkColumn->num_rows === 0) {
    die("Error: classlistid column does not exist. Please run the database migration first.");
}

echo "<h3>Updating existing faculty materials with classlistid...</h3>";

// Get all faculty materials that don't have classlistid set
$query = "SELECT r.reviewerid, r.usercourseid, r.facultyid 
          FROM reviewer r 
          WHERE r.facultyid IS NOT NULL 
          AND (r.classlistid IS NULL OR r.classlistid = 0)";

$result = $conn->query($query);
$updatedCount = 0;
$notFoundCount = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $reviewerid = $row['reviewerid'];
        $usercourseid = $row['usercourseid'];
        $facultyid = $row['facultyid'];
        
        // Find the most appropriate classlistid for this material
        $classQuery = "SELECT cl.classlistid, cl.classname, cl.classcode 
                       FROM class_list cl
                       INNER JOIN user_course uc ON cl.usercourseid = uc.usercourseid
                       WHERE uc.usercourseid = ? AND uc.facultyid = ? AND cl.status = 'active'
                       ORDER BY cl.classlistid ASC
                       LIMIT 1";
        
        $classStmt = $conn->prepare($classQuery);
        $classStmt->bind_param("ii", $usercourseid, $facultyid);
        $classStmt->execute();
        $classResult = $classStmt->get_result();
        
        if ($classResult && $classResult->num_rows > 0) {
            $classRow = $classResult->fetch_assoc();
            $classlistid = $classRow['classlistid'];
            
            // Update the material with the classlistid
            $updateQuery = "UPDATE reviewer SET classlistid = ? WHERE reviewerid = ?";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bind_param("ii", $classlistid, $reviewerid);
            
            if ($updateStmt->execute()) {
                echo "Updated material ID {$reviewerid} → assigned to class '{$classRow['classname']}' (ID: {$classlistid})<br>";
                $updatedCount++;
            } else {
                echo "Error updating material ID {$reviewerid}: " . $conn->error . "<br>";
            }
            
            $updateStmt->close();
        } else {
            echo "No active class found for material ID {$reviewerid} (usercourseid: {$usercourseid}, facultyid: {$facultyid})<br>";
            $notFoundCount++;
        }
        
        $classStmt->close();
    }
    
    echo "<br><strong>Summary:</strong><br>";
    echo "Materials updated: {$updatedCount}<br>";
    echo "Materials without matching class: {$notFoundCount}<br>";
    echo "<br><em>Update complete!</em>";
    
} else {
    echo "No faculty materials found that need classlistid updates.";
}

$conn->close();
?>