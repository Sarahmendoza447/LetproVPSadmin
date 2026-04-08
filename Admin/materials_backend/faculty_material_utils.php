<?php

    function getCategoryName($groupId) {
        $categoryMap = [
            1 => 'BEED - Professional Education',
            2 => 'BEED - General Education',
            3 => 'BSED - Professional Education',
            4 => 'BSED - General Education',
            5 => 'BSED - Specialization Math',
            6 => 'BSED - Specialization Science',
            7 => 'BSED - Specialization English'
        ];
        return isset($categoryMap[$groupId]) ? $categoryMap[$groupId] : 'Unknown Category';
    }

    /**
     * Detect file type and extension from file content and filename
     * @param string $fileContent
     * @param string $reviewerTitle
     * @return array ['fileType' => ..., 'fileExtension' => ..., 'filename' => ...]
     */

    function detectFileType($fileContent, $reviewerTitle) {
        $fileType = 'unknown';
        $fileExtension = '';
      
        if (!empty($fileContent)) {
           
            if (strpos($fileContent, '%PDF') === 0) {
                $fileType = 'pdf';
                $fileExtension = '.pdf';
            }
      
            elseif (strpos($fileContent, 'PK') === 0) {
                if (strpos($fileContent, 'word/') !== false) {
                    $fileType = 'docx';
                    $fileExtension = '.docx';
                } 
                elseif (strpos($fileContent, 'ppt/') !== false) {
                    $fileType = 'pptx';
                    $fileExtension = '.pptx';
                } 
                elseif (strpos($fileContent, 'xl/') !== false) {
                    $fileType = 'xlsx';
                    $fileExtension = '.xlsx';
                }
                 else {
                    $fileType = 'zip';
                    $fileExtension = '.zip';
                }
            }
      
            elseif (strpos($fileContent, "\xD0\xCF\x11\xE0") === 0) {
                if (strpos($fileContent, 'Microsoft Office Word') !== false || strpos($fileContent, 'Word.Document') !== false) {
                    $fileType = 'doc';
                    $fileExtension = '.doc';
                } 
                elseif (strpos($fileContent, 'Microsoft Office PowerPoint') !== false || strpos($fileContent, 'PowerPoint') !== false) {
                    $fileType = 'ppt';
                    $fileExtension = '.ppt';
                }
                elseif (strpos($fileContent, 'Microsoft Excel') !== false || strpos($fileContent, 'Workbook') !== false) {
                    $fileType = 'xls';
                    $fileExtension = '.xls';
                } 
                else {
                    $fileType = 'ole2';
                    $fileExtension = '.ole2';
                }
            }
        }

        if ($fileType === 'unknown' && !empty($reviewerTitle)) {
            $pathInfo = pathinfo($reviewerTitle);
            if (isset($pathInfo['extension'])) {
                $fileExtension = '.' . strtolower($pathInfo['extension']);
                $fileType = strtolower($pathInfo['extension']);
            }
        }
       
        $filename = $reviewerTitle;
    
        if (!pathinfo($filename, PATHINFO_EXTENSION) && $fileExtension) {
            $filename .= $fileExtension;
        }
        
        return [
            'fileType' => $fileType,
            'fileExtension' => $fileExtension,
            'filename' => $filename
        ];
    }

?>