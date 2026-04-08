<?php

    if ($_FILES['docx']) {
        $temp_file = $_FILES['docx']['tmp_name'];
        $output_dir = '../../temp/';
        if (!file_exists($output_dir)) {
            mkdir($output_dir, 0777, true);
        }
        
        $output_html = $output_dir . uniqid() . '.html';
        
        // Using LibreOffice 
        $command = "soffice --headless --convert-to html --outdir " . escapeshellarg($output_dir) . " " . escapeshellarg($temp_file);
        exec($command, $output, $return);
        
        if (file_exists($output_html)) {
            echo file_get_contents($output_html);
            unlink($output_html); 
        } 
        
        else {
            echo "Conversion failed";
        }
        
    }
?>
