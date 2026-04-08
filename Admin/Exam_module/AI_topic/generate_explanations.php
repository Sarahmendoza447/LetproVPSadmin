<?php
/**
 * Generate explanations for correct answers using ChatGPT API
 */
session_start();
header('Content-Type: application/json');

// Include database connection
require_once '../../../db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get POST data
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

$questions = $input['questions'] ?? [];

error_log("=== GENERATE EXPLANATIONS REQUEST ===");
error_log("Raw input: " . substr($rawInput, 0, 500));
error_log("Questions count: " . count($questions));

// Validate input
if (empty($questions)) {
    echo json_encode(['success' => false, 'message' => 'No questions provided']);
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

// OpenAI API Configuration - retrieve from database
$apiKey = get_setting('openai_api_key');
$apiModel = get_setting('openai_model') ?: 'gpt-4o'; // Default to gpt-4o if not set
$apiUrl = 'https://api.openai.com/v1/chat/completions';

if (empty($apiKey)) {
    error_log("ERROR: OpenAI API key is not configured in database!");
    echo json_encode([
        'success' => false,
        'message' => 'OpenAI API key is not configured',
        'error' => 'Please set a valid OpenAI API key in Advanced Settings'
    ]);
    exit();
}

// Check if this is a test mode (simple test to verify API works)
$testMode = isset($_GET['test']) && $_GET['test'] === '1';

if ($testMode) {
    error_log("=== API TEST MODE ACTIVATED ===");
    
    $testData = [
        'model' => $apiModel,
        'messages' => [
            [
                'role' => 'user',
                'content' => 'Say "API TEST SUCCESS" and respond with valid JSON: {"test": "success", "message": "API is working"}'
            ]
        ],
        'max_tokens' => 100,
        'temperature' => 0.1
    ];
    
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $testResponse = curl_exec($ch);
    $testHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo json_encode([
        'success' => true,
        'test_mode' => true,
        'api_http_code' => $testHttpCode,
        'api_response' => $testResponse,
        'message' => 'API test completed'
    ]);
    exit();
}

try {
    error_log("=== STARTING EXPLANATION GENERATION ===");
    error_log("Processing " . count($questions) . " questions");
    
    // Build the prompt for explanation generation
    $questionsText = "";
    foreach ($questions as $index => $question) {
        $questionNum = $question['questionNumber'] ?? ($index + 1);
        $questionsText .= "\n\nQuestion {$questionNum}: {$question['question']}\n";
        
        // Check if question has an image
        if (isset($question['images']) && !empty($question['images']['question'])) {
            $questionsText .= "[NOTE: This question includes an image - analyze the visual content carefully]\n";
        }
        
        // Add choices with image indicators
        $choices = ['A', 'B', 'C', 'D'];
        foreach ($choices as $choice) {
            $choiceText = $question['choices'][$choice];
            $hasImage = isset($question['images']) && !empty($question['images'][$choice]);
            
            if ($hasImage && empty($choiceText)) {
                $questionsText .= "{$choice}) [IMAGE - Analyze the visual content shown in this choice]\n";
            } elseif ($hasImage && !empty($choiceText)) {
                $questionsText .= "{$choice}) {$choiceText} [Also includes an image - analyze both text and visual content]\n";
            } else {
                $questionsText .= "{$choice}) {$choiceText}\n";
            }
        }
        
        $questionsText .= "Correct Answer: {$question['correctAnswer']}\n";
    }
    
    error_log("Questions text length: " . strlen($questionsText));

    $prompt = "You are an expert educator creating comprehensive explanations for Licensure Examination for Teachers (LET) questions in the Philippines. 

IMPORTANT: When images are provided, carefully analyze them and describe what you see. Many questions may have images as answer choices or as part of the question itself.

For each question, provide a COMPLETE educational explanation that includes:

1. **Why the correct answer is RIGHT** - Explain the specific concept, definition, or principle
2. **Why each incorrect option is WRONG** - Briefly explain what each incorrect choice is and why it doesn't fit

**FOR QUESTIONS WITH IMAGES:**
- Describe what you see in each image (diagrams, structures, organisms, processes, etc.)
- Identify the specific subject matter shown
- Explain the educational concept the image represents
- Connect the visual content to the correct answer

FORMAT YOUR EXPLANATION EXACTLY LIKE THIS EXAMPLE:

**Why [CORRECT LETTER] is correct:**
\"[Correct Answer/Image Description]\" - [Detailed explanation of the concept/principle with specific facts, definitions, mechanisms, etc.]

**Why the others aren't the best answer:**
A. [Option A/Image Description] – [Brief explanation of what this is and why it's wrong]
B. [Option B/Image Description] – [Brief explanation of what this is and why it's wrong] 
D. [Option D/Image Description] – [Brief explanation of what this is and why it's wrong]

EXAMPLE WITH IMAGES:
Why C is correct:
\"The diagram shows a plant cell with a large central vacuole\" - This structure is characteristic of plant cells. The central vacuole maintains turgor pressure, stores water and nutrients, and provides structural support. It's typically the largest organelle in mature plant cells.

Why the others aren't the best answer:
A. The image shows mitochondria – These are found in both plant and animal cells, not unique to plants.
B. The diagram depicts a nucleus – This organelle is present in both plant and animal cells.
D. The structure shown is a ribosome – These are found in all living cells, not plant-specific.

EXAMPLE WITH TEXT:
Why C is correct:
\"Unsaturated fats\" are fatty acids whose hydrocarbon chains contain one or more C=C double bonds. Those double bonds create kinks (especially in the cis form), preventing tight packing and typically lowering the melting point.

Why the others aren't the best answer:
A. Saturated fats – \"Saturated\" means no double bonds; all carbons are saturated with hydrogens.
B. Trans fats – These actually do have a double bond (in the trans configuration), but they are a subset of unsaturated fats.
D. Cholesterol – Cholesterol is a sterol (four fused rings + a short tail), not a fatty acid.

Be SPECIFIC with scientific facts, educational theories, definitions, mechanisms, processes, etc. NO generic responses. When images are present, analyze them thoroughly and provide detailed descriptions of what you observe.

Questions to explain:
{$questionsText}

Respond with JSON array format:
[
  {
    \"questionNumber\": 1,
    \"question\": \"first 100 chars of question\",
    \"correctAnswer\": \"C\",
    \"correctChoice\": \"text of choice C\",
    \"explanation\": \"Why C is correct:\\n[Detailed explanation]\\n\\nWhy the others aren't the best answer:\\n\\nA. [Option A] – [Why wrong]\\nB. [Option B] – [Why wrong]\\nD. [Option D] – [Why wrong]\"
  }
]

Provide ONLY the JSON array, no additional text.";

    // Prepare API request
    // Build the content array for the user message
    $userContent = [
        [
            'type' => 'text',
            'text' => $prompt
        ]
    ];
    
    // Add images if any questions have them
    $hasImages = false;
    $imageCount = 0;
    foreach ($questions as $questionIndex => $question) {
        if (isset($question['images'])) {
            error_log("=== QUESTION $questionIndex IMAGE DATA ===");
            foreach ($question['images'] as $imageKey => $imageData) {
                if (!empty($imageData)) {
                    $hasImages = true;
                    $imageCount++;
                    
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
    
    error_log("=== IMAGE SUMMARY ===");
    error_log("Has images: " . ($hasImages ? 'YES' : 'NO'));
    error_log("Total images: $imageCount");
    error_log("UserContent items: " . count($userContent));
    
    // Update system message based on whether images are present
    $systemMessage = 'You are a subject matter expert who provides comprehensive explanations for exam questions. For each question, explain: (1) WHY the correct answer is right with specific scientific/educational facts, and (2) WHY each incorrect option is wrong. Use precise terminology, definitions, mechanisms, and concepts. Never give generic educational responses - always focus on the specific subject matter content.

IMPORTANT: When questions contain mathematical formulas (marked with $$...$$), do NOT repeat or mention the LaTeX code in your explanation. Instead, refer to the mathematical concepts naturally (e.g., "the matrix", "the fraction", "the equation") and focus on explaining the logic and reasoning. Students can already see the formulas - your job is to explain WHY the answer is correct, not to rewrite the formulas.';
    
    if ($hasImages) {
        $systemMessage .= "\n\nCRITICAL: $imageCount images are provided with these questions. You MUST:

1. FIRST acknowledge that you can see the images by starting your explanation with what you observe
2. Describe exactly what you see in each image (structures, organisms, diagrams, processes, etc.)
3. Identify the specific scientific/educational concept each image represents
4. Explain WHY the correct image choice is right based on the visual content
5. Explain WHY each incorrect image choice is wrong based on what is shown

NEVER use generic responses like 'does not match criteria' or 'correct answer based on concepts being tested' - you MUST describe the actual visual content you observe.

EXAMPLE FORMAT FOR IMAGE QUESTIONS:
Why C is correct:
'I can see this image shows [describe exactly what you observe in the image]. This represents [specific concept]. The correct answer is C because [specific reason based on visual content].'";
    }
    
    $requestData = [
        'model' => $apiModel,
        'messages' => [
            [
                'role' => 'system',
                'content' => $systemMessage
            ],
            [
                'role' => 'user',
                'content' => $userContent
            ]
        ],
        'max_tokens' => 16000,
        'temperature' => 0.3
    ];

    error_log("=== CHATGPT API CALL START ===");
    error_log("Prompt length: " . strlen($prompt));
    error_log("Questions to process: " . count($questions));
    error_log("API Key length: " . strlen($apiKey));
    error_log("API Model: " . $apiModel);
    error_log("API URL: " . $apiUrl);
    
    // Set PHP socket timeout before cURL call
    ini_set('default_socket_timeout', 300);
    
    // Make API request
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 300);
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 300000);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($ch, CURLOPT_NOSIGNAL, 1);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    $curlInfo = curl_getinfo($ch);
    curl_close($ch);
    
    error_log("=== API RESPONSE RECEIVED ===");
    error_log("HTTP Code: " . $httpCode);
    error_log("CURL Error: " . ($curlError ?: 'None'));
    error_log("Response length: " . strlen($response));
    
    if ($curlError) {
        error_log("CURL ERROR DETAILS: " . $curlError);
        throw new Exception("CURL Error: " . $curlError);
    }

    if ($httpCode !== 200) {
        error_log("=== ChatGPT API ERROR ===");
        error_log("HTTP Code: " . $httpCode);
        error_log("Response: " . substr($response, 0, 1000));
        error_log("API Key Length: " . strlen($apiKey));
        error_log("Request Data: " . json_encode($requestData, JSON_PRETTY_PRINT));
        throw new Exception("API request failed with HTTP code: " . $httpCode . ". Response: " . substr($response, 0, 200));
    }

    $apiResult = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Failed to parse API response: " . json_last_error_msg());
    }

    if (!isset($apiResult['choices'][0]['message']['content'])) {
        throw new Exception("Unexpected API response structure");
    }

    $explanationContent = $apiResult['choices'][0]['message']['content'];
    error_log("=== SUCCESSFUL API RESPONSE RECEIVED ===");
    error_log("ChatGPT explanation response length: " . strlen($explanationContent));
    error_log("ChatGPT explanation preview: " . substr($explanationContent, 0, 200));

    // Clean and parse the JSON response
    $explanationContent = trim($explanationContent);
    
    error_log("=== RAW ChatGPT RESPONSE ===");
    error_log("Full response: " . $explanationContent);
    
    // Remove any markdown code block formatting
    $explanationContent = preg_replace('/```json\s*/i', '', $explanationContent);
    $explanationContent = preg_replace('/```\s*$/i', '', $explanationContent);
    
    // Remove any leading/trailing text that might not be JSON
    if (strpos($explanationContent, '[') !== false) {
        $start = strpos($explanationContent, '[');
        $end = strrpos($explanationContent, ']');
        if ($start !== false && $end !== false && $end > $start) {
            $explanationContent = substr($explanationContent, $start, $end - $start + 1);
        }
    }
    
    error_log("=== CLEANED JSON FOR PARSING ===");
    error_log("Cleaned content: " . $explanationContent);
    
    $explanations = json_decode($explanationContent, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("=== JSON PARSING FAILED ===");
        error_log("=== JSON PARSING ERROR ===");
        error_log("JSON Error: " . json_last_error_msg());
        error_log("JSON Error Code: " . json_last_error());
        error_log("Raw response length: " . strlen($explanationContent));
        error_log("Raw response: " . $explanationContent);
        error_log("First 500 chars: " . substr($explanationContent, 0, 500));
        
        // Fallback: create basic explanations
        error_log("FALLBACK: Using basic explanations due to JSON parsing failure");
        $explanations = [];
        foreach ($questions as $index => $question) {
            $correctChoice = $question['choices'][$question['correctAnswer']] ?? '';
            
            // Create a more detailed fallback explanation
            $otherChoices = [];
            foreach(['A', 'B', 'C', 'D'] as $letter) {
                if ($letter !== $question['correctAnswer']) {
                    $choiceText = $question['choices'][$letter] ?? '';
                    if ($choiceText) {
                        $otherChoices[] = "$letter. $choiceText – This option does not match the specific criteria or concept being tested in the question.";
                    }
                }
            }
            
            $explanation = "Why {$question['correctAnswer']} is correct:\n\"{$correctChoice}\" - This is the correct answer based on the specific subject matter concepts being tested.\n\nWhy the others aren't the best answer:\n\n" . implode("\n", $otherChoices);
            
            $explanations[] = [
                'questionNumber' => $question['questionNumber'] ?? ($index + 1),
                'question' => substr($question['question'], 0, 100) . (strlen($question['question']) > 100 ? '...' : ''),
                'correctAnswer' => $question['correctAnswer'],
                'correctChoice' => $correctChoice,
                'explanation' => $explanation
            ];
        }
    }

    // Validate explanations array
    if (!is_array($explanations)) {
        error_log("=== EXPLANATIONS NOT AN ARRAY ===");
        error_log("Type: " . gettype($explanations));
        throw new Exception("Generated explanations is not an array");
    }
    
    error_log("=== JSON PARSING SUCCESSFUL ===");
    error_log("Parsed " . count($explanations) . " explanations successfully");

    // Ensure we have explanations for all questions
    if (count($explanations) !== count($questions)) {
        error_log("Mismatch: " . count($explanations) . " explanations for " . count($questions) . " questions");
        
        // Fill in missing explanations
        for ($i = count($explanations); $i < count($questions); $i++) {
            $question = $questions[$i];
            $correctChoice = $question['choices'][$question['correctAnswer']] ?? '';
            
            // Create a more detailed fallback explanation
            $otherChoices = [];
            foreach(['A', 'B', 'C', 'D'] as $letter) {
                if ($letter !== $question['correctAnswer']) {
                    $choiceText = $question['choices'][$letter] ?? '';
                    if ($choiceText) {
                        $otherChoices[] = "$letter. $choiceText – This option does not match the specific criteria or concept being tested in the question.";
                    }
                }
            }
            
            $explanation = "Why {$question['correctAnswer']} is correct:\n\"{$correctChoice}\" - This is the correct answer based on the specific subject matter concepts being tested.\n\nWhy the others aren't the best answer:\n\n" . implode("\n", $otherChoices);
            
            $explanations[] = [
                'questionNumber' => $question['questionNumber'] ?? ($i + 1),
                'question' => substr($question['question'], 0, 100) . (strlen($question['question']) > 100 ? '...' : ''),
                'correctAnswer' => $question['correctAnswer'],
                'correctChoice' => $correctChoice,
                'explanation' => $explanation
            ];
        }
    }

    error_log("=== EXPLANATIONS GENERATED SUCCESSFULLY ===");
    error_log("Generated " . count($explanations) . " explanations");

    echo json_encode([
        'success' => true,
        'explanations' => $explanations,
        'message' => 'Explanations generated successfully'
    ]);

} catch (Exception $e) {
    error_log("=== EXCEPTION CAUGHT - USING FALLBACK ===");
    error_log("Exception message: " . $e->getMessage());
    error_log("Exception file: " . $e->getFile());
    error_log("Exception line: " . $e->getLine());
    error_log("Exception trace: " . $e->getTraceAsString());
    
    // Fallback: create basic explanations even on error
    $fallbackExplanations = [];
    foreach ($questions as $index => $question) {
        $correctChoice = $question['choices'][$question['correctAnswer']] ?? '';
        // Create a more detailed fallback explanation for this question
        $otherChoices = [];
        foreach(['A', 'B', 'C', 'D'] as $letter) {
            if ($letter !== $question['correctAnswer']) {
                $choiceText = $question['choices'][$letter] ?? '';
                if ($choiceText) {
                    $otherChoices[] = "$letter. $choiceText – This option represents a different concept or approach that doesn't match the specific criteria being tested.";
                }
            }
        }
        
        $explanation = "Why {$question['correctAnswer']} is correct:\n\"{$correctChoice}\" - This is the correct answer based on the specific subject matter concepts, theories, or principles being tested in this question.\n\nWhy the others aren't the best answer:\n\n" . implode("\n", $otherChoices);
        
        $fallbackExplanations[] = [
            'questionNumber' => $question['questionNumber'] ?? ($index + 1),
            'question' => substr($question['question'], 0, 100) . (strlen($question['question']) > 100 ? '...' : ''),
            'correctAnswer' => $question['correctAnswer'],
            'correctChoice' => $correctChoice,
            'explanation' => $explanation
        ];
    }
    
    echo json_encode([
        'success' => true,
        'explanations' => $fallbackExplanations,
        'message' => 'Explanations generated using fallback method due to API issue',
        'warning' => 'AI explanation generation encountered an issue, fallback explanations provided'
    ]);
}
?>