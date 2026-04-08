
<?php
// save_pdf_questions.php
// Receives PDF, calls model.js, returns extracted labeled text as JSON
// NOW INCLUDES: Automatic topic identification using ChatGPT after ICR extraction

session_start();
header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

/**
 * Perform topic identification using ChatGPT API
 */
function performTopicIdentification($questions, $usercourseid, $conn) {
    // Early check: Skip topic identification if no questions are provided
    if (empty($questions) || !is_array($questions) || count($questions) === 0) {
        error_log("=== SKIPPING TOPIC IDENTIFICATION ===");
        error_log("Reason: No questions to analyze (count: " . count($questions ?? []) . ")");
        return [
            'success' => true,
            'message' => 'No questions to analyze - skipping topic identification',
            'existingTopics' => [],
            'newTopics' => [],
            'mappings' => []
        ];
    }
    
    // Increase execution time limit for topic identification
    $originalTimeLimit = ini_get('max_execution_time');
    set_time_limit(500); // 500 seconds for topic identification
    
    error_log("=== PERFORMING TOPIC IDENTIFICATION ===");
    error_log("Original time limit: " . $originalTimeLimit . "s, New limit: 300s");
    error_log("Total questions to process: " . count($questions));
    
    try {
        // For large question sets, process in smaller batches to avoid timeouts
        $batchSize = 25; // Reduced to 25 for better timeout handling with ChatGPT API
        $totalQuestions = count($questions);
        
        if ($totalQuestions > $batchSize) {
            error_log("Large question set detected. Processing in batches of $batchSize questions to avoid timeouts.");
            
            $allMappings = [];
            $allNewTopics = [];
            $existingTopics = null;
            
            // Track filtering statistics across batches
            $totalOriginal = 0;
            $totalValid = 0;
            $totalFiltered = 0;
            
            // Process in batches
            for ($i = 0; $i < $totalQuestions; $i += $batchSize) {
                $batch = array_slice($questions, $i, $batchSize);
                $batchNumber = floor($i / $batchSize) + 1;
                $totalBatches = ceil($totalQuestions / $batchSize);
                
                error_log("Processing batch $batchNumber of $totalBatches (" . count($batch) . " questions)");
                
                $batchResult = processSingleBatch($batch, $usercourseid, $conn, $i); // Pass offset for correct indexing
                
                if (!$batchResult['success']) {
                    error_log("Batch $batchNumber failed: " . $batchResult['message']);
                    // Restore original time limit before returning
                    set_time_limit($originalTimeLimit);
                    return $batchResult; // Return failure
                }
                
                // Accumulate filtering statistics
                $totalOriginal += $batchResult['originalQuestionCount'] ?? 0;
                $totalValid += $batchResult['validQuestionCount'] ?? 0;
                $totalFiltered += $batchResult['filteredOutCount'] ?? 0;
                
                // Store existing topics from first batch
                if ($existingTopics === null) {
                    $existingTopics = $batchResult['existingTopics'];
                }
                
                // Merge results
                $allMappings = array_merge($allMappings, $batchResult['questionTopicMapping']);
                $allNewTopics = array_merge($allNewTopics, $batchResult['newTopics']);
                
                // Add delay between batches to prevent rate limiting and allow API to recover
                if ($batchNumber < $totalBatches) {
                    error_log("Waiting 3 seconds before next batch...");
                    sleep(3); // Increased delay to prevent API rate limiting
                }
            }
            
            // Deduplicate new topics
            $uniqueNewTopics = [];
            $newTopicNames = [];
            foreach ($allNewTopics as $topic) {
                if (!in_array($topic['name'], $newTopicNames)) {
                    $uniqueNewTopics[] = $topic;
                    $newTopicNames[] = $topic['name'];
                }
            }
            
            error_log("Batch processing completed. Total mappings: " . count($allMappings));
            error_log("Unique new topics: " . count($uniqueNewTopics));
            
            // Restore original time limit
            set_time_limit($originalTimeLimit);
            
            return [
                'success' => true,
                'existingTopics' => $existingTopics,
                'questionTopicMapping' => $allMappings,
                'newTopics' => $uniqueNewTopics,
                'hasNewTopics' => count($uniqueNewTopics) > 0,
                'batchProcessed' => true,
                'totalBatches' => ceil($totalQuestions / $batchSize),
                'originalQuestionCount' => $totalOriginal,
                'validQuestionCount' => $totalValid,
                'filteredOutCount' => $totalFiltered
            ];
        } else {
            // Process all questions in single batch
            error_log("Small question set. Processing all questions in single request.");
            $result = processSingleBatch($questions, $usercourseid, $conn, 0);
            
            // Restore original time limit
            set_time_limit($originalTimeLimit);
            
            return $result;
        }
    } catch (Exception $e) {
        error_log("Exception in performTopicIdentification: " . $e->getMessage());
        // Restore original time limit
        set_time_limit($originalTimeLimit);
        return ['success' => false, 'message' => 'Topic identification failed: ' . $e->getMessage()];
    }
}

/**
 * Process a single batch of questions
 */
function processSingleBatch($questions, $usercourseid, $conn, $questionOffset = 0) {
    
    // Fetch existing topics from database
    $existingTopics = [];
    $query = "SELECT topicid, topic_name FROM topic WHERE usercourseid = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $usercourseid);
    $stmt->execute();
    $result = $stmt->get_result();

    error_log("=== FETCHING EXISTING TOPICS ===");
    error_log("Query: " . $query);
    error_log("User Course ID: " . $usercourseid);

    while ($row = $result->fetch_assoc()) {
        $existingTopics[] = [
            'topicid' => $row['topicid'],
            'topic_name' => $row['topic_name']
        ];
        error_log("Found topic: ID=" . $row['topicid'] . ", Name='" . $row['topic_name'] . "'");
    }
    $stmt->close();
    
    error_log("Found " . count($existingTopics) . " existing topics for usercourseid: $usercourseid");
    
    if (empty($existingTopics)) {
        error_log("WARNING: No existing topics found! This means all topics will be marked as 'new'");
        error_log("Check if usercourseid $usercourseid has any topics in the database");
    }
    
    // Create topic names list for ChatGPT context
    $existingTopicNames = array_map(function($t) { return $t['topic_name']; }, $existingTopics);
    $hasExistingTopics = !empty($existingTopics);
    
    // OpenAI API Configuration
    $apiKey = getenv('OPENAI_API_KEY') ?: 'YOUR_OPENAI_API_KEY_HERE';
    $apiUrl = 'https://api.openai.com/v1/chat/completions';
    
    // Validate API key
    if (empty($apiKey)) {
        error_log("ERROR: OpenAI API key is not configured!");
        return ['success' => false, 'message' => 'OpenAI API key not configured'];
    }
    
    // Filter out empty questions before preparing for ChatGPT
    $validQuestions = [];
    foreach ($questions as $q) {
        $questionText = trim($q['question'] ?? '');
        
        // Skip empty questions or placeholder text
        if (empty($questionText) || 
            $questionText === 'No content provided for analysis.' ||
            strlen($questionText) < 5) { // Minimum meaningful question length
            continue;
        }
        
        $validQuestions[] = $q;
    }
    
    error_log("=== QUESTION FILTERING IN BATCH ===");
    error_log("Original questions count: " . count($questions));
    error_log("Valid questions after filtering: " . count($validQuestions));
    error_log("Filtered out: " . (count($questions) - count($validQuestions)) . " empty/invalid questions");
    
    // If no valid questions, return early
    if (empty($validQuestions)) {
        error_log("No valid questions to analyze - returning empty result");
        return [
            'success' => true,
            'message' => 'No valid questions found after filtering empty content',
            'existingTopics' => [],
            'newTopics' => [],
            'mappings' => [],
            'originalQuestionCount' => count($questions),
            'validQuestionCount' => 0,
            'filteredOutCount' => count($questions)
        ];
    }
    
    // Prepare questions text for ChatGPT using only valid questions
    $questionsText = '';
    foreach ($validQuestions as $index => $q) {
        $questionNum = $index + 1;
        $questionsText .= "Question {$questionNum}: {$q['question']}\n";
        if (!empty($q['a'])) $questionsText .= "A) {$q['a']}\n";
        if (!empty($q['b'])) $questionsText .= "B) {$q['b']}\n";
        if (!empty($q['c'])) $questionsText .= "C) {$q['c']}\n";
        if (!empty($q['d'])) $questionsText .= "D) {$q['d']}\n";
        $questionsText .= "\n";
    }
    
    // Create prompt
    $systemPrompt = "You are an expert educational content analyzer specializing in the Philippine Licensure Examination for Teachers (LET). Categorize exam questions using existing topics when possible, or suggest appropriate LET topics when needed.";
    
    $userPrompt = "Categorize these LET exam questions:\n\n";
    if ($hasExistingTopics) {
        $userPrompt .= "EXISTING TOPICS: " . implode(", ", $existingTopicNames) . "\n\n";
        $userPrompt .= "PRIORITY: Try to match questions to existing topics first.\n\n";
    }
    $userPrompt .= "QUESTIONS:\n{$questionsText}\n";
    $userPrompt .= "IMPORTANT: Respond with a JSON object containing an array called 'questions'. Each object in the array must have:\n";
    $userPrompt .= "- questionIndex: 0-based index (0, 1, 2, etc.)\n";
    $userPrompt .= "- identifiedTopic: the topic name\n";
    $userPrompt .= "- isNewTopic: true/false\n";
    $userPrompt .= "- confidence: 'high', 'medium', or 'low'\n";
    $userPrompt .= "- matchReason: explanation of why this topic was chosen\n\n";
    $userPrompt .= "EXAMPLE FORMAT:\n";
    $userPrompt .= '{"questions": [{"questionIndex": 0, "identifiedTopic": "Mathematics", "isNewTopic": false, "confidence": "high", "matchReason": "Question involves algebraic equations"}]}';
    $userPrompt .= "\n\nEnsure you analyze ALL questions provided and return a result for each one.";
    
    error_log("=== CHATGPT PROMPT DEBUG ===");
    error_log("System Prompt: " . $systemPrompt);
    error_log("User Prompt Length: " . strlen($userPrompt));
    error_log("Has Existing Topics: " . ($hasExistingTopics ? 'YES' : 'NO'));
    error_log("Existing Topic Names: " . implode(", ", $existingTopicNames));
    error_log("Valid Questions Count for Analysis: " . count($validQuestions));
    error_log("First 500 chars of user prompt: " . substr($userPrompt, 0, 500) . "...");
    
    // Make API request
    $requestData = [
        'model' => 'gpt-4o', // GPT-4o - Latest and most powerful model (DO NOT CHANGE - User preference)
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ],
        'temperature' => 0.3,
        'max_tokens' => 4000, // Increased to handle up to 150 questions (user requirement)
        'response_format' => ['type' => 'json_object']
    ];
    
    error_log("Making OpenAI API request...");
    error_log("Request data: " . json_encode($requestData, JSON_PRETTY_PRINT));
    
    // Set PHP socket timeout before cURL call
    ini_set('default_socket_timeout', 300);
    
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    // Increased timeout for GPT-4o processing of multiple questions
    curl_setopt($ch, CURLOPT_TIMEOUT, 300); // 300 seconds (5 minutes) for GPT-4o
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 300000); // Explicitly set milliseconds too
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30); // 30 seconds to connect
    curl_setopt($ch, CURLOPT_NOSIGNAL, 1); // Required for timeout > 0 on some systems
    
    error_log("Starting ChatGPT API call with 300 second timeout...");
    $startTime = microtime(true);
    
    $response = curl_exec($ch);
    
    $endTime = microtime(true);
    $duration = $endTime - $startTime;
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    $curlErrno = curl_errno($ch);
    $curlInfo = curl_getinfo($ch);
    curl_close($ch);
    
    error_log("OpenAI API response code: $httpCode");
    error_log("API call duration: " . round($duration, 2) . " seconds");
    error_log("Response length: " . strlen($response ?? '') . " bytes");
    error_log("Response preview: " . substr($response ?? '', 0, 500));
    
    if ($curlError || $curlErrno !== 0) {
        error_log("=== CURL ERROR DETAILS ===");
        error_log("cURL Error #$curlErrno: $curlError");
        error_log("Full cURL info: " . json_encode($curlInfo));
        error_log("Total time: " . $curlInfo['total_time']);
        error_log("Connect time: " . $curlInfo['connect_time']);
        return [
            'success' => false, 
            'message' => 'ChatGPT API connection failed',
            'error' => $curlError,
            'errorCode' => $curlErrno,
            'duration' => round($duration, 2) . 's',
            'curlInfo' => $curlInfo
        ];
    }
    
    if ($httpCode !== 200) {
        error_log("OpenAI API failed with HTTP $httpCode");
        error_log("Full response: $response");
        return [
            'success' => false, 
            'message' => 'ChatGPT API request failed', 
            'httpCode' => $httpCode,
            'response' => substr($response, 0, 500)
        ];
    }
    
    // Parse response
    $apiResponse = json_decode($response, true);
    if (!$apiResponse || !isset($apiResponse['choices'][0]['message']['content'])) {
        error_log("Invalid API response structure");
        return ['success' => false, 'message' => 'Invalid API response'];
    }
    
    $chatgptContent = $apiResponse['choices'][0]['message']['content'];
    error_log("=== RAW CHATGPT RESPONSE ===");
    error_log("Content: " . $chatgptContent);
    
    $topicIdentifications = json_decode($chatgptContent, true);
    
    error_log("=== PARSED RESPONSE DEBUG ===");
    error_log("JSON decode result: " . json_encode($topicIdentifications));
    error_log("Is array? " . (is_array($topicIdentifications) ? 'YES' : 'NO'));
    error_log("Array count: " . (is_array($topicIdentifications) ? count($topicIdentifications) : 'N/A'));
    
    if (!is_array($topicIdentifications)) {
        error_log("Failed to parse ChatGPT response as array");
        error_log("Raw content was: " . $chatgptContent);
        return ['success' => false, 'message' => 'Invalid response format from ChatGPT'];
    }
    
    // The response might be wrapped in a parent object, check if we need to extract an array
    if (isset($topicIdentifications['questions']) && is_array($topicIdentifications['questions'])) {
        error_log("Found nested 'questions' array, extracting...");
        $topicIdentifications = $topicIdentifications['questions'];
    } elseif (isset($topicIdentifications['results']) && is_array($topicIdentifications['results'])) {
        error_log("Found nested 'results' array, extracting...");
        $topicIdentifications = $topicIdentifications['results'];
    } elseif (isset($topicIdentifications['data']) && is_array($topicIdentifications['data'])) {
        error_log("Found nested 'data' array, extracting...");
        $topicIdentifications = $topicIdentifications['data'];
    } elseif (!isset($topicIdentifications[0]) && is_array($topicIdentifications)) {
        // If it's an object but doesn't have numeric keys, try to find the array
        $possibleArrays = [];
        foreach ($topicIdentifications as $key => $value) {
            if (is_array($value)) {
                $possibleArrays[$key] = count($value);
            }
        }
        if (!empty($possibleArrays)) {
            $largestArrayKey = array_keys($possibleArrays, max($possibleArrays))[0];
            error_log("Found potential array under key '$largestArrayKey', extracting...");
            $topicIdentifications = $topicIdentifications[$largestArrayKey];
        }
    }
    
    error_log("Final array count after extraction: " . count($topicIdentifications));
    error_log("Expected valid questions count: " . count($validQuestions));
    
    // Validate we have the expected number of results for valid questions
    if (count($topicIdentifications) !== count($validQuestions)) {
        error_log("WARNING: Mismatch between valid questions count (" . count($validQuestions) . ") and identifications count (" . count($topicIdentifications) . ")");
        error_log("This might explain why only some questions are being mapped!");
    }
    
    // Process identifications and match to existing topics
    $newTopics = [];
    $questionTopicMapping = [];
    $newTopicQuestionCounts = [];
    
    error_log("=== PROCESSING TOPIC IDENTIFICATIONS ===");
    error_log("Total identifications to process: " . count($topicIdentifications));
    error_log("Question offset: " . $questionOffset);
    
    foreach ($topicIdentifications as $index => $identification) {
        error_log("Processing identification #" . ($index + 1) . ": " . json_encode($identification));
        
        $questionIndex = ($identification['questionIndex'] ?? 0) + $questionOffset; // Adjust for batch offset
        $topicName = trim($identification['identifiedTopic'] ?? '');
        $isNewTopic = $identification['isNewTopic'] ?? false;
        $confidence = $identification['confidence'] ?? 'medium';
        $matchReason = $identification['matchReason'] ?? '';
        
        error_log("  - Question Index: " . $questionIndex);
        error_log("  - Topic Name: " . $topicName);
        error_log("  - Is New Topic: " . ($isNewTopic ? 'YES' : 'NO'));
        error_log("  - Confidence: " . $confidence);
        
        // Skip if topic name is empty
        if (empty($topicName)) {
            error_log("  - SKIPPING: Empty topic name");
            continue;
        }
        
        // Try to match to existing topics first
        $matchedTopicId = null;
        $matchedTopicName = null;
        
        foreach ($existingTopics as $existingTopic) {
            if (strcasecmp($existingTopic['topic_name'], $topicName) === 0) {
                $matchedTopicId = $existingTopic['topicid'];
                $matchedTopicName = $existingTopic['topic_name'];
                $isNewTopic = false;
                error_log("  - MATCHED to existing topic ID: " . $matchedTopicId);
                break;
            }
        }
        
        if ($matchedTopicId !== null) {
            // Matched to existing topic
            $mapping = [
                'questionIndex' => $questionIndex,
                'topicName' => $matchedTopicName,
                'topicId' => $matchedTopicId,
                'isNewTopic' => false,
                'confidence' => $confidence,
                'matchReason' => $matchReason
            ];
            $questionTopicMapping[] = $mapping;
            error_log("  - ADDED to mapping: " . json_encode($mapping));
        } else {
            // New topic needed
            $mapping = [
                'questionIndex' => $questionIndex,
                'topicName' => $topicName,
                'topicId' => null,
                'isNewTopic' => true,
                'confidence' => $confidence,
                'matchReason' => $matchReason
            ];
            $questionTopicMapping[] = $mapping;
            error_log("  - ADDED as NEW topic: " . json_encode($mapping));
            
            if (!isset($newTopicQuestionCounts[$topicName])) {
                $newTopicQuestionCounts[$topicName] = 0;
            }
            $newTopicQuestionCounts[$topicName]++;
        }
    }
    
    error_log("=== FINAL PROCESSING RESULTS ===");
    error_log("Total mappings created: " . count($questionTopicMapping));
    error_log("New topics count: " . count($newTopicQuestionCounts));
    
    // Format new topics
    foreach ($newTopicQuestionCounts as $topicName => $count) {
        $newTopics[] = [
            'name' => $topicName,
            'questionCount' => $count,
            'confidence' => 'High'
        ];
    }
    
    error_log("Topic identification completed successfully");
    error_log("Mapped to existing topics: " . count(array_filter($questionTopicMapping, function($m) { return !$m['isNewTopic']; })));
    error_log("New topics suggested: " . count($newTopics));
    error_log("Full mapping result: " . json_encode($questionTopicMapping));
    
    return [
        'success' => true,
        'existingTopics' => $existingTopics,
        'questionTopicMapping' => $questionTopicMapping,
        'newTopics' => $newTopics,
        'hasNewTopics' => count($newTopics) > 0,
        'originalQuestionCount' => count($questions),
        'validQuestionCount' => count($validQuestions),
        'filteredOutCount' => count($questions) - count($validQuestions)
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf_file'])) {
    // Increase execution time limit for ICR processing
    set_time_limit(300); // 5 minutes for the entire ICR + topic identification process
    
    if ($_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $pdfPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('pdf_', true) . '.pdf';
        move_uploaded_file($_FILES['pdf_file']['tmp_name'], $pdfPath);

        // Call Node.js model.js and get raw JSON result (same directory)
        $modelJsPath = __DIR__ . DIRECTORY_SEPARATOR . 'model.js';
        
        // Check if model.js exists
        if (!file_exists($modelJsPath)) {
            error_log("ERROR: model.js not found at: " . $modelJsPath);
            echo json_encode([
                'success' => false,
                'message' => 'ICR model file not found',
                'debug' => [
                    'expected_path' => $modelJsPath,
                    'current_dir' => __DIR__
                ]
            ]);
            exit;
        }
        
        // Check if PDF file exists
        if (!file_exists($pdfPath)) {
            error_log("ERROR: PDF file not found at: " . $pdfPath);
            echo json_encode([
                'success' => false,
                'message' => 'Uploaded PDF file not found',
                'debug' => [
                    'expected_pdf_path' => $pdfPath
                ]
            ]);
            exit;
        }
        
        // Get Azure settings from database
        require_once '../../../db_connect.php';
        
        function get_setting($key) {
            global $conn;
            $stmt = $conn->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
            $stmt->bind_param('s', $key);
            $stmt->execute();
            $stmt->bind_result($value);
            $stmt->fetch();
            $stmt->close();
            return $value;
        }
        
        $azureKey = get_setting('azure_key');
        $azureEndpoint = get_setting('azure_endpoint');
        $azureModelId = get_setting('azure_model_id') ?: 'trial9'; // Default to trial9 if not set
        
        if (empty($azureKey) || empty($azureEndpoint)) {
            error_log("ERROR: Azure credentials not configured in database");
            echo json_encode([
                'success' => false,
                'message' => 'Azure Document Intelligence credentials not configured',
                'error' => 'Please configure Azure settings in Advanced Settings'
            ]);
            exit;
        }
        
        error_log("ICR: Calling model.js with PDF: " . $pdfPath);
        error_log("ICR: Model.js path: " . $modelJsPath);
        error_log("ICR: Azure endpoint: " . $azureEndpoint);
        error_log("ICR: Azure model ID: " . $azureModelId);
        
        $command = "node " . escapeshellarg($modelJsPath) . " " . escapeshellarg($pdfPath) . " " . escapeshellarg($azureKey) . " " . escapeshellarg($azureEndpoint) . " " . escapeshellarg($azureModelId);
        error_log("ICR: Executing command (key hidden)");
        
        $output = shell_exec($command . " 2>&1"); // Capture both stdout and stderr
        error_log("ICR: Raw output length: " . strlen($output ?? ''));
        error_log("ICR: Raw output preview: " . substr($output ?? '', 0, 200));
        
        @unlink($pdfPath);

        // Parse the raw JSON output
        $json = json_decode($output, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("ICR: JSON decode error: " . json_last_error_msg());
            error_log("ICR: Full raw output: " . ($output ?? 'NULL'));
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to parse ICR output',
                'debug' => [
                    'json_error' => json_last_error_msg(),
                    'raw_output' => substr($output ?? '', 0, 500),
                    'command' => $command
                ]
            ]);
            exit;
        }
        $extracted = [];
        $examTitle = null;
        
        if ($json && isset($json['analyzeResult']['documents'][0]['fields'])) {
            $fields = $json['analyzeResult']['documents'][0]['fields'];
            
            // Extract exam title if present
            if (isset($fields['exam_title']) && isset($fields['exam_title']['content'])) {
                $examTitle = $fields['exam_title']['content'];
                error_log("ICR: Extracted exam title: " . $examTitle);
            }
            
            // Find all Question(number) and Choice(number)A-D
            foreach ($fields as $label => $field) {
                // Match Question1, Question2, etc.
                if (preg_match('/^Question(\d+)$/i', $label, $qm)) {
                    $num = $qm[1];
                    $extracted[$num]['question'] = isset($field['content']) ? $field['content'] : '';
                }
                // Match Choice1A, Choice1B, ..., Choice2A, etc.
                if (preg_match('/^Choice(\d+)([A-D])$/i', $label, $cm)) {
                    $num = $cm[1];
                    $letter = strtoupper($cm[2]);
                    $extracted[$num]['choices'][$letter] = isset($field['content']) ? $field['content'] : '';
                }
            }
            // Format for frontend
            $result = [];
            foreach ($extracted as $num => $data) {
                $result[] = [
                    'question_number' => $num,
                    'question' => isset($data['question']) ? $data['question'] : '',
                    'choices' => isset($data['choices']) ? $data['choices'] : []
                ];
            }
            
            // =====================================================
            // RETURN EXTRACTED QUESTIONS WITHOUT TOPIC IDENTIFICATION
            // Topic identification will be done on demand when user requests it
            // =====================================================
            error_log("=== ICR EXTRACTION COMPLETED ===");
            error_log("Total questions extracted: " . count($result));
            error_log("Topic identification will be performed on demand");
            
            // Return extracted questions and exam title
            echo json_encode([
                'success' => true, 
                'questions' => $result,
                'exam_title' => $examTitle
            ]);
        } else {
            // If not found, return raw JSON for debugging
            echo $output;
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'PDF upload failed']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
?>
