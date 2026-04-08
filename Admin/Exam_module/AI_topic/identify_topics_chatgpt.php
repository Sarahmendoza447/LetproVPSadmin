<?php
/**
 * Topic Identification using ChatGPT 4.0
 * Identifies topics for questions and checks against existing topics in database
 */

session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Suppress display of warnings and notices to prevent breaking JSON output
// But still log them for debugging
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL); // Report all errors to log, but don't display them

// Set up error handler to catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        error_log("FATAL ERROR: " . json_encode($error));
        ob_clean();
        echo json_encode([
            'success' => false,
            'message' => 'Server error occurred',
            'error' => $error['message'],
            'file' => $error['file'],
            'line' => $error['line']
        ]);
        exit();
    }
});

// Start output buffering to prevent any accidental output
ob_start();

// Log script start
error_log("=== identify_topics_chatgpt.php START ===");

session_start();
header('Content-Type: application/json');

error_log("Session ID: " . session_id());
error_log("Faculty ID in session: " . ($_SESSION['faculty_id'] ?? 'NOT SET'));

// Check if user is logged in
if (!isset($_SESSION['faculty_id'])) {
    error_log("Unauthorized - No faculty_id in session");
    ob_clean(); // Clear any buffered output
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

error_log("Authorized - Faculty ID: " . $_SESSION['faculty_id']);

try {
    require_once '../../../db_connect.php';
} catch (Exception $e) {
    error_log("Database connection error: " . $e->getMessage());
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Database connection failed', 'error' => $e->getMessage()]);
    exit();
}

// Function to get setting from database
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

// Get POST data
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

// Log for debugging
error_log("ChatGPT Topic Identification - Raw input: " . substr($rawInput, 0, 200));

$questions = $input['questions'] ?? [];
$usercourseid = $input['usercourseid'] ?? null;

// Log the structure of the first question to understand the format
if (!empty($questions)) {
    error_log("First question keys: " . json_encode(array_keys($questions[0])));
    error_log("First question sample: " . json_encode($questions[0]));
}

// Validate input
if (empty($questions)) {
    ob_clean();
    echo json_encode([
        'success' => false, 
        'message' => 'No questions provided',
        'debug' => ['questions_count' => count($questions)]
    ]);
    exit();
}

if (!$usercourseid) {
    ob_clean();
    echo json_encode([
        'success' => false, 
        'message' => 'Course ID (usercourseid) is required',
        'debug' => ['usercourseid' => $usercourseid]
    ]);
    exit();
}

// =====================================================
// FETCH EXISTING TOPICS FROM DATABASE
// =====================================================
$existingTopics = [];
$query = "SELECT topicid, topic_name FROM topic WHERE usercourseid = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $usercourseid);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $existingTopics[] = [
        'topicid' => $row['topicid'],
        'topic_name' => $row['topic_name']
    ];
}
$stmt->close();

// Create a list of existing topic names for ChatGPT context
$existingTopicNames = array_map(function($t) { return $t['topic_name']; }, $existingTopics);

// Check if there are existing topics
$hasExistingTopics = !empty($existingTopics);

// =====================================================
// CHATGPT API CONFIGURATION - retrieve from database
// =====================================================
$apiKey = get_setting('openai_api_key');
$apiModel = get_setting('openai_model') ?: 'gpt-4o'; // Default to gpt-4o if not set
$apiUrl = 'https://api.openai.com/v1/chat/completions';

// Validate API key
if (empty($apiKey)) {
    error_log("ERROR: OpenAI API key is not configured in database!");
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'OpenAI API key is not configured',
        'error' => 'Please set a valid OpenAI API key in Advanced Settings'
    ]);
    exit();
}

error_log("API Key configured: " . substr($apiKey, 0, 20) . "..." . substr($apiKey, -10));

// Prepare questions text for ChatGPT
$questionsText = '';
foreach ($questions as $index => $q) {
    $questionNum = $index + 1;
    
    // Get question text - handle different possible field names
    $questionText = $q['question'] ?? $q['questionText'] ?? $q['text'] ?? '';
    $questionsText .= "Question {$questionNum}: {$questionText}\n";
    
    // Add answer choices if they exist
    if (isset($q['a']) || isset($q['choiceA'])) {
        $questionsText .= "A) " . ($q['a'] ?? $q['choiceA'] ?? '') . "\n";
    }
    if (isset($q['b']) || isset($q['choiceB'])) {
        $questionsText .= "B) " . ($q['b'] ?? $q['choiceB'] ?? '') . "\n";
    }
    if (isset($q['c']) || isset($q['choiceC'])) {
        $questionsText .= "C) " . ($q['c'] ?? $q['choiceC'] ?? '') . "\n";
    }
    if (isset($q['d']) || isset($q['choiceD'])) {
        $questionsText .= "D) " . ($q['d'] ?? $q['choiceD'] ?? '') . "\n";
    }
    
    $questionsText .= "\n";
}

// Create ChatGPT prompt optimized for LET (Licensure Examination for Teachers)
$systemPrompt = "You are an expert educational content analyzer specializing in the Philippine Licensure Examination for Teachers (LET). You have deep knowledge of all LET topics across Professional Education, General Education, and Specialization areas. Your task is to categorize exam questions by:

1. FIRST: Try to match questions to existing topics from the database
2. SECOND: If no match found, recommend appropriate LET-standard topics

Be flexible with matching - consider semantic similarity and educational content, not just exact word matches.";

// Build prompt based on whether existing topics exist
$userPrompt = "I have a list of LET exam questions that need to be categorized by topic.\n\n";

if ($hasExistingTopics) {
    $userPrompt .= "EXISTING TOPICS IN DATABASE: " . implode(", ", $existingTopicNames) . "\n\n";
    $userPrompt .= "CRITICAL INSTRUCTIONS:\n";
    $userPrompt .= "1. FIRST PRIORITY: Try to match each question to an existing topic from the list above\n";
    $userPrompt .= "2. Be flexible with matching - consider semantic similarity, not just exact words\n";
    $userPrompt .= "3. ONLY suggest a new topic if the question clearly does NOT fit ANY existing topic\n";
    $userPrompt .= "4. When suggesting new topics, use ONLY topics from the LET standard topic list provided\n";
    $userPrompt .= "5. Match based on content, not naming conventions (e.g., 'teaching methods' = 'Principles of Teaching')\n";
    $userPrompt .= "6. Consider Prof Ed topics for pedagogy, GenEd for subject content, Specialization for advanced topics\n\n";
} else {
    $userPrompt .= "NOTE: No existing topics found in database. You will need to suggest appropriate topics for all questions.\n\n";
    $userPrompt .= "INSTRUCTIONS:\n";
    $userPrompt .= "1. Analyze each question and suggest an appropriate LET topic from the standard list\n";
    $userPrompt .= "2. Use EXACT topic names from the LET topic structure provided in the system prompt\n";
    $userPrompt .= "3. Professional Education for teaching/pedagogy, General Education for basic subjects, Specialization for advanced\n";
    $userPrompt .= "4. Group similar questions under the same topic\n";
    $userPrompt .= "5. Be specific but not overly granular - use the standard LET topic names\n\n";
}
// Build simplified prompt
$userPrompt = "I have LET exam questions that need to be categorized by topic.\n\n";

if ($hasExistingTopics) {
    $userPrompt .= "EXISTING TOPICS IN DATABASE: " . implode(", ", $existingTopicNames) . "\n\n";
    $userPrompt .= "INSTRUCTIONS:\n";
    $userPrompt .= "1. FIRST PRIORITY: Match each question to an existing topic from the database list above\n";
    $userPrompt .= "2. Be flexible - consider semantic similarity and educational content\n";
    $userPrompt .= "3. ONLY suggest new topics if the question clearly doesn't fit ANY existing topic\n";
    $userPrompt .= "4. When suggesting new topics, use standard LET topic names\n\n";
} else {
    $userPrompt .= "No existing topics in database. Suggest appropriate LET topics for all questions.\n\n";
}

$userPrompt .= "QUESTIONS:\n{$questionsText}\n";
$userPrompt .= "Respond with JSON object containing 'questions' array. Each object must have:\n";
$userPrompt .= "- questionIndex: (0-based number)\n";
$userPrompt .= "- identifiedTopic: (topic name)\n";
$userPrompt .= "- isNewTopic: (true/false)\n";
$userPrompt .= "- confidence: ('high'/'medium'/'low')\n";
$userPrompt .= "- matchReason: (brief explanation)\n\n";
$userPrompt .= "IMPORTANT: Analyze ALL questions and return results for each one.\n";
$userPrompt .= "Example: {\"questions\": [{\"questionIndex\": 0, \"identifiedTopic\": \"Mathematics\", \"isNewTopic\": false, \"confidence\": \"high\", \"matchReason\": \"Algebra problem\"}]}";

// =====================================================
// CALL CHATGPT API
// =====================================================
error_log("=== CHATGPT API CALL START ===");
error_log("Questions count: " . count($questions));
error_log("Existing topics count: " . count($existingTopics));
error_log("Existing topics: " . implode(", ", $existingTopicNames));
error_log("User Course ID: " . $usercourseid);

// Add console logging function for frontend
$consoleLog = function($message) {
    error_log("CONSOLE: " . $message);
};

$consoleLog("🎯 Starting topic identification for " . count($questions) . " questions");
$consoleLog("📚 Found " . count($existingTopics) . " existing topics in database");
if (!empty($existingTopicNames)) {
    $consoleLog("📋 Existing topics: " . implode(", ", $existingTopicNames));
}

$requestData = [
    'model' => $apiModel,
    'messages' => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user', 'content' => $userPrompt]
    ],
    'temperature' => 0.3,
    'max_tokens' => 16000, // Increased to 16000 to support 150 questions with detailed responses
    'response_format' => ['type' => 'json_object']
];

error_log("API URL: " . $apiUrl);
error_log("API Key present: " . (!empty($apiKey) ? 'Yes' : 'No'));
error_log("API Model: " . $apiModel);
error_log("Request model: " . $requestData['model']);

$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestData));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey
]);
// Add timeout settings - 5 minutes total
curl_setopt($ch, CURLOPT_TIMEOUT, 300);
curl_setopt($ch, CURLOPT_TIMEOUT_MS, 300000);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
// Enable verbose error reporting
curl_setopt($ch, CURLOPT_VERBOSE, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

error_log("Sending request to ChatGPT...");
$startTime = microtime(true);
$response = curl_exec($ch);
$duration = microtime(true) - $startTime;
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
$curlErrno = curl_errno($ch);
curl_close($ch);

error_log("ChatGPT Response HTTP Code: " . $httpCode);
error_log("Request duration: " . round($duration, 2) . " seconds");
if ($curlError) {
    error_log("CURL Error #" . $curlErrno . ": " . $curlError);
}
error_log("Response length: " . strlen($response));
error_log("Response preview: " . substr($response, 0, 500));

// Check for cURL errors (timeout, connection, etc.)
if ($curlErrno !== 0) {
    error_log("=== CHATGPT API CALL FAILED - CURL ERROR ===");
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'ChatGPT API connection failed',
        'error' => $curlError,
        'errorCode' => $curlErrno,
        'duration' => round($duration, 2) . 's'
    ]);
    exit();
}

if ($httpCode !== 200) {
    error_log("=== CHATGPT API CALL FAILED - HTTP ERROR ===");
    
    // Try to parse error response from OpenAI
    $errorData = json_decode($response, true);
    $errorMessage = 'ChatGPT API request failed';
    if ($errorData && isset($errorData['error']['message'])) {
        $errorMessage = $errorData['error']['message'];
        error_log("OpenAI Error: " . $errorMessage);
    }
    
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => $errorMessage,
        'httpCode' => $httpCode,
        'error' => $response,
        'curlError' => $curlError
    ]);
    exit();
}

error_log("=== CHATGPT API CALL SUCCESS ===");

$apiResponse = json_decode($response, true);
error_log("API Response structure: " . json_encode(array_keys($apiResponse ?? [])));

// Check if response was truncated due to max_tokens
$finishReason = $apiResponse['choices'][0]['finish_reason'] ?? 'unknown';
error_log("Finish reason: " . $finishReason);
if ($finishReason === 'length') {
    error_log("WARNING: Response was truncated due to max_tokens limit!");
}

$chatgptContent = $apiResponse['choices'][0]['message']['content'] ?? '{}';
error_log("ChatGPT Content length: " . strlen($chatgptContent));
error_log("ChatGPT Content preview: " . substr($chatgptContent, 0, 500));
error_log("ChatGPT Content ending: " . substr($chatgptContent, -200));

$consoleLog("✅ Received response from ChatGPT (" . strlen($chatgptContent) . " characters)");
$consoleLog("📄 Response preview: " . substr($chatgptContent, 0, 200) . "...");

$topicIdentifications = json_decode($chatgptContent, true);
$jsonError = json_last_error();
error_log("Decoded topic identifications type: " . gettype($topicIdentifications));
error_log("JSON decode error code: " . $jsonError . " (" . json_last_error_msg() . ")");

$consoleLog("🔍 Parsing ChatGPT response...");

// Enhanced response parsing with console logging
if (!is_array($topicIdentifications)) {
    $consoleLog("❌ Failed to parse ChatGPT response as JSON array");
    error_log("ERROR: Failed to decode ChatGPT response as array. Raw content: " . $chatgptContent);
    error_log("JSON Error: " . json_last_error_msg());
    error_log("Content length: " . strlen($chatgptContent));
    error_log("First 1000 chars: " . substr($chatgptContent, 0, 1000));
    error_log("Last 500 chars: " . substr($chatgptContent, -500));
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Invalid response format from ChatGPT: ' . json_last_error_msg(),
        'jsonError' => json_last_error_msg(),
        'contentLength' => strlen($chatgptContent),
        'rawResponse' => substr($chatgptContent, 0, 2000),
        'responseEnd' => substr($chatgptContent, -500)
    ]);
    exit();
}

// Extract questions array if wrapped
if (isset($topicIdentifications['questions']) && is_array($topicIdentifications['questions'])) {
    $consoleLog("📋 Found 'questions' array in response, extracting...");
    $topicIdentifications = $topicIdentifications['questions'];
} elseif (isset($topicIdentifications['results'])) {
    $consoleLog("📋 Found 'results' array in response, extracting...");
    $topicIdentifications = $topicIdentifications['results'];
} elseif (isset($topicIdentifications['data'])) {
    $consoleLog("📋 Found 'data' array in response, extracting...");
    $topicIdentifications = $topicIdentifications['data'];
}

$consoleLog("📊 Found " . count($topicIdentifications) . " topic identifications");
$consoleLog("⚖️ Expected: " . count($questions) . " questions vs Received: " . count($topicIdentifications) . " identifications");

if (count($topicIdentifications) !== count($questions)) {
    $consoleLog("⚠️ WARNING: Mismatch in question count! This may explain missing mappings.");
}

// =====================================================
// PROCESS IDENTIFIED TOPICS WITH DETAILED LOGGING
// =====================================================
$newTopics = [];
$questionTopicMapping = [];
$newTopicQuestionCounts = []; // Track question count per new topic

$consoleLog("🔄 Processing topic identifications...");

foreach ($topicIdentifications as $index => $identification) {
    $questionIndex = $identification['questionIndex'] ?? $index;
    $topicName = trim($identification['identifiedTopic'] ?? '');
    $isNewTopic = $identification['isNewTopic'] ?? false;
    $confidence = $identification['confidence'] ?? 'medium';
    $matchReason = $identification['matchReason'] ?? '';
    
    $consoleLog("📝 Question " . ($questionIndex + 1) . ":");
    $consoleLog("   🎯 Suggested Topic: " . $topicName);
    $consoleLog("   🆕 Is New Topic: " . ($isNewTopic ? 'Yes' : 'No'));
    $consoleLog("   📊 Confidence: " . $confidence);
    
    // Skip empty topics
    if (empty($topicName)) {
        $consoleLog("   ⚠️ SKIPPING: Empty topic name");
        continue;
    }
    
    // STEP 1: ALWAYS check against existing topics first (case-insensitive)
    $matchedTopicId = null;
    $matchedTopicName = null;
    
    foreach ($existingTopics as $existingTopic) {
        // Exact match (case-insensitive)
        if (strcasecmp($existingTopic['topic_name'], $topicName) === 0) {
            $matchedTopicId = $existingTopic['topicid'];
            $matchedTopicName = $existingTopic['topic_name'];
            $isNewTopic = false;
            $consoleLog("   ✅ EXACT MATCH: '" . $topicName . "' → '" . $matchedTopicName . "' (ID: " . $matchedTopicId . ")");
            break;
        }
        
        // Partial match (contains or is contained - case-insensitive)
        $existingLower = strtolower($existingTopic['topic_name']);
        $newLower = strtolower($topicName);
        
        if (strpos($existingLower, $newLower) !== false || strpos($newLower, $existingLower) !== false) {
            $matchedTopicId = $existingTopic['topicid'];
            $matchedTopicName = $existingTopic['topic_name'];
            $isNewTopic = false;
            $consoleLog("   🔍 PARTIAL MATCH: '" . $topicName . "' → '" . $matchedTopicName . "' (ID: " . $matchedTopicId . ")");
            break;
        }
    }
    
    // STEP 2: Create mapping based on match result
    if ($matchedTopicId !== null) {
        // Matched to existing topic
        $mapping = [
            'questionIndex' => $questionIndex,
            'topicName' => $matchedTopicName, // Use the existing topic name
            'topicId' => $matchedTopicId,
            'isNewTopic' => false,
            'confidence' => $confidence,
            'matchReason' => $matchReason
        ];
        $questionTopicMapping[] = $mapping;
        $consoleLog("   ✅ MAPPED TO EXISTING: " . json_encode($mapping));
    } else {
        // No match found - mark as new topic
        $mapping = [
            'questionIndex' => $questionIndex,
            'topicName' => $topicName,
            'topicId' => null,
            'isNewTopic' => true,
            'confidence' => $confidence,
            'matchReason' => $matchReason
        ];
        $questionTopicMapping[] = $mapping;
        $consoleLog("   🆕 NEW TOPIC NEEDED: " . json_encode($mapping));
        
        // Collect new topics (avoid duplicates)
        if (!isset($newTopicQuestionCounts[$topicName])) {
            $newTopicQuestionCounts[$topicName] = 0;
        }
        $newTopicQuestionCounts[$topicName]++;
    }
    
    $consoleLog("   ────────────────────────────────");
}

// Format new topics with question counts
foreach ($newTopicQuestionCounts as $topicName => $count) {
    $newTopics[] = [
        'name' => $topicName,
        'questionCount' => $count,
        'confidence' => 'High' // Default confidence for new topics
    ];
}

// =====================================================
// RETURN RESULTS WITH COMPREHENSIVE LOGGING
// =====================================================
$consoleLog("📊 FINAL RESULTS SUMMARY:");
$consoleLog("   📚 Total questions processed: " . count($questions));
$consoleLog("   🎯 Topic mappings created: " . count($questionTopicMapping));
$consoleLog("   ✅ Mapped to existing topics: " . count(array_filter($questionTopicMapping, function($m) { return !$m['isNewTopic']; })));
$consoleLog("   🆕 New topics suggested: " . count($newTopics));

if (count($newTopics) > 0) {
    $consoleLog("   📝 New topic names: " . implode(", ", array_column($newTopics, 'name')));
}

// Log each final mapping for debugging
$consoleLog("🗂️ FINAL QUESTION → TOPIC MAPPINGS:");
foreach ($questionTopicMapping as $index => $mapping) {
    $consoleLog("   Q" . ($mapping['questionIndex'] + 1) . " → " . $mapping['topicName'] . 
               " (ID: " . ($mapping['topicId'] ?? 'NEW') . 
               ", " . ($mapping['isNewTopic'] ? 'NEW' : 'EXISTING') . ")");
}

error_log("=== FINAL RESULTS ===");
error_log("Existing topics used: " . count($existingTopics));
error_log("Question-topic mappings: " . count($questionTopicMapping));
error_log("New topics suggested: " . count($newTopics));
error_log("Has new topics: " . (count($newTopics) > 0 ? 'YES' : 'NO'));

if (count($newTopics) > 0) {
    error_log("New topics list: " . json_encode(array_column($newTopics, 'name')));
}

$result = [
    'success' => true,
    'existingTopics' => $existingTopics,
    'questionTopicMapping' => $questionTopicMapping,
    'newTopics' => $newTopics,
    'hasNewTopics' => count($newTopics) > 0,
    'consoleLog' => "Check browser console for detailed topic identification logs"
];

error_log("Sending success response");
$consoleLog("✅ Topic identification completed successfully!");

// Clear any buffered output and send clean JSON
ob_clean();
echo json_encode($result);
ob_end_flush();
exit();
?>
