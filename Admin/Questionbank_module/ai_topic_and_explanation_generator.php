<?php
/**
 * AI-Powered Topic Identification and Explanation Generator
 * Combines topic identification and explanation generation using ChatGPT 4
 */
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Import database connection
require_once '../../db_connect.php';

// Function to get settings from database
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

$questions = $input['questions'] ?? [];
$usercourseid = $input['usercourseid'] ?? null;

error_log("=== AI TOPIC & EXPLANATION GENERATOR REQUEST ===");
error_log("Questions count: " . count($questions));
error_log("User Course ID: " . $usercourseid);

// Log correct answers for debugging
foreach ($questions as $index => $question) {
    $correctAnswer = $question['correctAnswer'] ?? 'NOT_SET';
    error_log("Question " . ($index + 1) . " - Correct Answer: " . $correctAnswer);
}

// Validate input
if (empty($questions)) {
    echo json_encode(['success' => false, 'message' => 'No questions provided']);
    exit();
}

if (empty($usercourseid)) {
    echo json_encode(['success' => false, 'message' => 'User course ID is required']);
    exit();
}

// Validate that all questions have correct answers
$questionsWithoutCorrectAnswer = [];
foreach ($questions as $index => $question) {
    $correctAnswer = trim($question['correctAnswer'] ?? '');
    if (empty($correctAnswer)) {
        $questionsWithoutCorrectAnswer[] = ($index + 1);
    }
}

if (!empty($questionsWithoutCorrectAnswer)) {
    echo json_encode([
        'success' => false, 
        'message' => 'Please select correct answers for Question(s): ' . implode(', ', $questionsWithoutCorrectAnswer) . ' before proceeding with AI analysis.'
    ]);
    exit();
}

// OpenAI API Configuration - Get from database
$apiKey = get_setting('openai_api_key');
$openaiModel = get_setting('openai_model') ?: 'gpt-4o'; // Default to gpt-4o if not set
$apiUrl = 'https://api.openai.com/v1/chat/completions';

if (empty($apiKey)) {
    echo json_encode(['success' => false, 'message' => 'OpenAI API key not configured in database']);
    exit();
}

error_log("=== OPENAI CONFIGURATION ===");
error_log("Model: " . $openaiModel);
error_log("API Key Length: " . strlen($apiKey));

try {
    // Get existing topics for the course
    $existingTopics = [];
    $stmt = $conn->prepare("SELECT topicid, topic_name FROM topic WHERE usercourseid = ? ORDER BY topic_name ASC");
    $stmt->bind_param("i", $usercourseid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $existingTopics[] = $row;
    }
    $stmt->close();
    
    error_log("Found " . count($existingTopics) . " existing topics for course");
    
    // Prepare questions for AI analysis
    $questionsText = '';
    $hasImages = false;
    $imageCount = 0;
    
    foreach ($questions as $index => $q) {
        $questionNum = $index + 1;
        $questionsText .= "Question {$questionNum}: {$q['question']}\n";
        
        // Check if question has an image
        if (isset($q['images']['question']) && !empty($q['images']['question'])) {
            $questionsText .= "[NOTE: This question includes an image - analyze the visual content carefully]\n";
            $hasImages = true;
            $imageCount++;
        }
        
        // Add choices with image indicators
        $choices = ['A', 'B', 'C', 'D'];
        foreach ($choices as $choice) {
            $choiceText = $q['choices'][$choice] ?? '';
            $hasChoiceImage = isset($q['images'][$choice]) && !empty($q['images'][$choice]);
            
            if ($hasChoiceImage && empty($choiceText)) {
                $questionsText .= "{$choice}) [IMAGE - Analyze the visual content shown in this choice]\n";
                $hasImages = true;
                $imageCount++;
            } elseif ($hasChoiceImage && !empty($choiceText)) {
                $questionsText .= "{$choice}) {$choiceText} [Also includes an image - analyze both text and visual content]\n";
                $hasImages = true;
                $imageCount++;
            } else {
                $questionsText .= "{$choice}) {$choiceText}\n";
            }
        }
        
        if (!empty($q['correctAnswer'])) $questionsText .= "Correct Answer: {$q['correctAnswer']}\n";
        $questionsText .= "\n";
    }
    
    // Create existing topics list for context
    $existingTopicNames = array_map(function($t) { return $t['topic_name']; }, $existingTopics);
    $hasExistingTopics = !empty($existingTopics);
    
    // Build the comprehensive prompt
    $systemPrompt = "You are an expert educational content analyzer specializing in the Philippine Licensure Examination for Teachers (LET). Your task is to both identify appropriate topics for questions AND generate comprehensive explanations for correct answers.";
    
    if ($hasImages) {
        $systemPrompt .= "\n\nIMPORTANT: $imageCount images are provided with these questions. You MUST:
1. Carefully analyze each image and describe exactly what you see
2. Identify the specific scientific/educational concept each image represents  
3. For explanations, describe the visual content in detail when explaining why answers are correct or incorrect
4. Never use generic responses - always describe the actual visual content you observe";
    }
    
    $userPrompt = "Analyze these LET exam questions and provide BOTH topic identification AND detailed explanations:\n\n";
    
    if ($hasExistingTopics) {
        $userPrompt .= "EXISTING TOPICS: " . implode(", ", $existingTopicNames) . "\n\n";
        $userPrompt .= "PRIORITY: Try to match questions to existing topics first.\n\n";
    }
    
    $userPrompt .= "QUESTIONS:\n{$questionsText}\n";
    
    if ($hasImages) {
        $userPrompt .= "CRITICAL FOR IMAGE ANALYSIS:\n";
        $userPrompt .= "- Describe exactly what you see in each image (structures, diagrams, organisms, etc.)\n";
        $userPrompt .= "- Identify the specific educational concept each image represents\n";
        $userPrompt .= "- In explanations, reference the visual content when explaining correct/incorrect answers\n";
        $userPrompt .= "- Be specific about visual details, not generic descriptions\n\n";
    }
    
    $userPrompt .= "IMPORTANT: Respond with a JSON object containing TWO arrays:\n\n";
    
    $userPrompt .= "1. 'topicIdentifications' array with objects containing:\n";
    $userPrompt .= "   - questionIndex: 0-based index (0, 1, 2, etc.)\n";
    $userPrompt .= "   - identifiedTopic: the topic name\n";
    $userPrompt .= "   - isNewTopic: true/false\n";
    $userPrompt .= "   - confidence: 'high', 'medium', or 'low'\n";
    $userPrompt .= "   - matchReason: explanation of why this topic was chosen\n\n";
    
    $userPrompt .= "2. 'explanations' array with objects containing:\n";
    $userPrompt .= "   - questionIndex: 0-based index (0, 1, 2, etc.)\n";
    $userPrompt .= "   - explanation: comprehensive explanation following this format:\n";
    $userPrompt .= "     'Why [CORRECT_LETTER] is correct: [Detailed explanation including visual description if images present]\n\n";
    $userPrompt .= "     Why the others aren't the best answer:\n";
    $userPrompt .= "     A. [Option A/Image Description] – [Brief explanation of what this is and why it's wrong]\n";
    $userPrompt .= "     B. [Option B/Image Description] – [Brief explanation of what this is and why it's wrong]\n";
    $userPrompt .= "     C. [Option C/Image Description] – [Brief explanation of what this is and why it's wrong]\n";
    $userPrompt .= "     D. [Option D/Image Description] – [Brief explanation of what this is and why it's wrong]'\n\n";
    
    $userPrompt .= "CRITICAL: Base your explanations ONLY on the provided correct answer. Do NOT change or override the correct answer - explain WHY the selected answer is correct and WHY the others are incorrect based on the given correct answer.\n\n";
    
    if ($hasImages) {
        $userPrompt .= "EXAMPLE WITH IMAGES:\n";
        $userPrompt .= '"Why C is correct: I can see this image shows a plant cell with a large central vacuole. This structure is characteristic of plant cells and maintains turgor pressure, stores water and nutrients, and provides structural support.\n\n';
        $userPrompt .= 'Why the others aren\'t the best answer:\n';
        $userPrompt .= 'A. The image shows mitochondria – These are found in both plant and animal cells, not unique to plants.\n';
        $userPrompt .= 'B. The diagram depicts a nucleus – This organelle is present in both plant and animal cells.\n';
        $userPrompt .= 'D. The structure shown is a ribosome – These are found in all living cells, not plant-specific."\n\n';
    } else {
        $userPrompt .= "EXAMPLE WITH TEXT ONLY:\n";
        $userPrompt .= '"Why B is correct: Photosynthesis is the process by which plants convert light energy into chemical energy using chlorophyll. This process occurs in the chloroplasts and produces glucose and oxygen from carbon dioxide and water.\n\n';
        $userPrompt .= 'Why the others aren\'t the best answer:\n';
        $userPrompt .= 'A. Respiration – This is the process of breaking down glucose to release energy, opposite of photosynthesis.\n';
        $userPrompt .= 'C. Transpiration – This is the process of water movement through plants and evaporation from leaves.\n';
        $userPrompt .= 'D. Fermentation – This is anaerobic breakdown of sugars, not related to light energy conversion."\n\n';
    }
    
    $userPrompt .= "REMEMBER: Always use the provided correct answer. Do not change it even if you think another answer might be more appropriate. Your job is to explain WHY the given correct answer is right.\n\n";
    
    $userPrompt .= "EXAMPLE FORMAT:\n";
    $userPrompt .= '{"topicIdentifications": [{"questionIndex": 0, "identifiedTopic": "Mathematics", "isNewTopic": false, "confidence": "high", "matchReason": "Question involves algebraic equations"}], "explanations": [{"questionIndex": 0, "explanation": "Why C is correct: [Detailed explanation]\\n\\nWhy the others aren\'t the best answer:\\nA. [Option A] – [Why wrong]\\nB. [Option B] – [Why wrong]\\nD. [Option D] – [Why wrong]"}]}';
    
    $userPrompt .= "\n\nEnsure you analyze ALL questions provided and return results for each one in BOTH arrays.";
    
    error_log("=== AI PROMPT PREPARATION ===");
    error_log("System Prompt Length: " . strlen($systemPrompt));
    error_log("User Prompt Length: " . strlen($userPrompt));
    error_log("Has Existing Topics: " . ($hasExistingTopics ? 'YES' : 'NO'));
    error_log("Has Images: " . ($hasImages ? 'YES' : 'NO'));
    error_log("Image Count: " . $imageCount);
    error_log("Questions Count: " . count($questions));
    
    // Build the content array for the user message
    $userContent = [
        [
            'type' => 'text',
            'text' => $userPrompt
        ]
    ];
    
    // Add images if any questions have them
    if ($hasImages) {
        foreach ($questions as $questionIndex => $question) {
            if (isset($question['images'])) {
                error_log("=== QUESTION $questionIndex IMAGE DATA ===");
                foreach ($question['images'] as $imageKey => $imageData) {
                    if (!empty($imageData)) {
                        // Log image info for debugging
                        error_log("Image found - Question $questionIndex, Key: $imageKey, Data length: " . strlen($imageData));
                        error_log("Image data prefix: " . substr($imageData, 0, 50));
                        
                        $userContent[] = [
                            'type' => 'image_url',
                            'image_url' => [
                                'url' => $imageData,
                                'detail' => 'high' // Request high detail analysis
                            ]
                        ];
                    }
                }
            }
        }
    }
    
    error_log("=== IMAGE SUMMARY ===");
    error_log("Total images in request: " . ($hasImages ? ($imageCount) : 0));
    error_log("UserContent items: " . count($userContent));
    
    // Make API request
    $requestData = [
        'model' => $openaiModel, // Use model from database configuration
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userContent]
        ],
        'temperature' => 0.3,
        'max_tokens' => 16000, // Increased to 16000 for comprehensive analysis and large question sets
        'response_format' => ['type' => 'json_object']
    ];
    
    error_log("Making OpenAI API request...");
    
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
    curl_setopt($ch, CURLOPT_TIMEOUT, 300); // 5 minutes for comprehensive analysis
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 300000);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
    
    $startTime = microtime(true);
    $response = curl_exec($ch);
    $endTime = microtime(true);
    
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    $duration = $endTime - $startTime;
    error_log("OpenAI API response code: $httpCode");
    error_log("API call duration: " . round($duration, 2) . " seconds");
    
    if ($curlError) {
        throw new Exception("API connection failed: $curlError");
    }
    
    if ($httpCode !== 200) {
        error_log("OpenAI API failed: $response");
        throw new Exception("API request failed with code: $httpCode");
    }
    
    // Parse response
    $apiResponse = json_decode($response, true);
    if (!$apiResponse || !isset($apiResponse['choices'][0]['message']['content'])) {
        throw new Exception("Invalid API response structure");
    }
    
    $aiContent = $apiResponse['choices'][0]['message']['content'];
    error_log("=== RAW AI RESPONSE ===");
    error_log("Content Length: " . strlen($aiContent));
    error_log("First 500 chars: " . substr($aiContent, 0, 500));
    
    $aiResults = json_decode($aiContent, true);
    if (!is_array($aiResults)) {
        throw new Exception("Failed to parse AI response as JSON");
    }
    
    error_log("=== PARSED AI RESULTS ===");
    error_log("Topic Identifications: " . (isset($aiResults['topicIdentifications']) ? count($aiResults['topicIdentifications']) : 'NOT_FOUND'));
    error_log("Explanations: " . (isset($aiResults['explanations']) ? count($aiResults['explanations']) : 'NOT_FOUND'));
    
    // Process topic identifications
    $topicMappings = [];
    $newTopics = [];
    
    if (isset($aiResults['topicIdentifications']) && is_array($aiResults['topicIdentifications'])) {
        foreach ($aiResults['topicIdentifications'] as $identification) {
            $questionIndex = $identification['questionIndex'] ?? 0;
            $topicName = trim($identification['identifiedTopic'] ?? '');
            $isNewTopic = $identification['isNewTopic'] ?? false;
            $confidence = $identification['confidence'] ?? 'medium';
            $matchReason = $identification['matchReason'] ?? '';
            
            if (empty($topicName)) continue;
            
            // Try to match to existing topics
            $matchedTopicId = null;
            foreach ($existingTopics as $existingTopic) {
                if (strcasecmp($existingTopic['topic_name'], $topicName) === 0) {
                    $matchedTopicId = $existingTopic['topicid'];
                    $isNewTopic = false;
                    break;
                }
            }
            
            $mapping = [
                'questionIndex' => $questionIndex,
                'topicName' => $topicName,
                'topicId' => $matchedTopicId,
                'isNewTopic' => $isNewTopic,
                'confidence' => $confidence,
                'matchReason' => $matchReason
            ];
            
            $topicMappings[] = $mapping;
            
            // Track new topics for potential creation
            if ($isNewTopic && !isset($newTopics[$topicName])) {
                $newTopics[$topicName] = [
                    'name' => $topicName,
                    'questionCount' => 1,
                    'confidence' => $confidence
                ];
            } elseif ($isNewTopic) {
                $newTopics[$topicName]['questionCount']++;
            }
        }
    }
    
    // Process explanations
    $explanations = [];
    if (isset($aiResults['explanations']) && is_array($aiResults['explanations'])) {
        foreach ($aiResults['explanations'] as $explanation) {
            $questionIndex = $explanation['questionIndex'] ?? 0;
            $explanationText = $explanation['explanation'] ?? '';
            
            if (!empty($explanationText)) {
                $explanations[] = [
                    'questionIndex' => $questionIndex,
                    'explanation' => $explanationText
                ];
            }
        }
    }
    
    error_log("=== PROCESSING COMPLETE ===");
    error_log("Topic Mappings Created: " . count($topicMappings));
    error_log("New Topics Suggested: " . count($newTopics));
    error_log("Explanations Generated: " . count($explanations));
    
    // Return results
    echo json_encode([
        'success' => true,
        'topicMappings' => $topicMappings,
        'explanations' => $explanations,
        'newTopics' => array_values($newTopics),
        'existingTopics' => $existingTopics,
        'processedQuestions' => count($questions),
        'aiProcessingTime' => round($duration, 2)
    ]);
    
} catch (Exception $e) {
    error_log("AI processing error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => 'AI processing failed'
    ]);
}
?>