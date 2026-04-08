/**
 * Duplicate Checker Module
 * Handles duplicate question detection and decision management
 * 
 * Dependencies:
 * - SweetAlert2
 * - Global: userCourseId, facultyId
 * 
 * Public API:
 * - DuplicateChecker.check()
 * - DuplicateChecker.handleDecisions()
 */

(function() {
    'use strict';
    
    // Module state
    const duplicateHandlingDecisions = new Map();
    let originalDuplicateData = null;
    
    /**
     * Checks for duplicate questions in the database
     * @returns {Promise<Object>} Result object with success status and duplicates array
     */
    async function checkForDuplicateQuestions() {
        console.log('🔍 checkForDuplicateQuestions() called');
        
        const questionBlocks = document.querySelectorAll('.question-block');
        console.log('📝 Found question blocks:', questionBlocks.length);
        
        const questions = [];
        
        questionBlocks.forEach((block, index) => {
            const questionText = block.querySelector('textarea[name*="[question]"]')?.value?.trim();
            const optionA = block.querySelector('input[name*="[a]"]')?.value?.trim();
            const optionB = block.querySelector('input[name*="[b]"]')?.value?.trim();
            const optionC = block.querySelector('input[name*="[c]"]')?.value?.trim();
            const optionD = block.querySelector('input[name*="[d]"]')?.value?.trim();
            const correctAnswer = block.querySelector('input[name*="[correct_ans]"]:checked')?.value;
            
            console.log(`Question ${index + 1}:`, {
                questionText: questionText?.substring(0, 50) + '...',
                hasOptions: !!(optionA && optionB && optionC && optionD),
                correctAnswer
            });
            
            if (questionText) {
                questions.push({
                    question_text: questionText,
                    option_a: optionA || '',
                    option_b: optionB || '',
                    option_c: optionC || '',
                    option_d: optionD || '',
                    correct_answer: correctAnswer || ''
                });
            }
        });
        
        console.log('📋 Prepared questions for duplicate check:', questions.length);
        
        if (questions.length === 0) {
            console.log('⚠️ No valid questions found, skipping duplicate check');
            return { success: true, has_duplicates: false, duplicates: [] };
        }
        
        try {
            console.log('🌐 Sending request to check_duplicate_questions.php');
            
            // Prepare payload with required parameters
            const payload = {
                questions: questions,
                usercourseid: window.userCourseId,
                facultyid: window.facultyId
            };
            
            console.log('📦 Payload:', payload);
            
            const response = await fetch('check_duplicate_questions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            
            console.log('📡 Response status:', response.status);
            console.log('📡 Response ok:', response.ok);
            
            if (!response.ok) {
                const errorText = await response.text();
                console.error('❌ HTTP Error Response:', errorText);
                throw new Error(`HTTP ${response.status}: ${errorText}`);
            }
            
            const result = await response.json();
            
            console.log('📥 Response data:', result);
            
            // Store original duplicate data for later use
            if (result.success && result.has_duplicates) {
                originalDuplicateData = result;
                window.originalDuplicateData = result; // Also expose globally for compatibility
            }
            
            return result;
        } catch (error) {
            console.error('❌ Error checking duplicates:', error);
            console.error('❌ Error details:', {
                name: error.name,
                message: error.message,
                stack: error.stack
            });
            
            let errorMessage = 'Failed to check for duplicate questions. ';
            if (error.message.includes('Failed to fetch')) {
                errorMessage += 'Network error - please check your connection.';
            } else if (error.message.includes('HTTP')) {
                errorMessage += `Server error: ${error.message}`;
            } else {
                errorMessage += 'Please try again.';
            }
            
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: errorMessage,
                confirmButtonColor: '#ef4444'
            });
            
            throw error;
        }
    }
    
    /**
     * Handles duplicate question decisions before form submission
     * @returns {Promise<void>}
     */
    async function handleDuplicateDecisions() {
        const examTitle = document.getElementById('examTitle')?.value?.trim();
        
        if (duplicateHandlingDecisions.size === 0) {
            return;
        }
        
        try {
            // Get all the original duplicate data
            const duplicateCheckResult = originalDuplicateData || window.originalDuplicateData;
            
            if (!duplicateCheckResult) {
                console.warn('⚠️ No duplicate data available for handling');
                return;
            }
            
            for (let [questionIndex, decision] of duplicateHandlingDecisions) {
                const duplicateInfo = duplicateCheckResult.duplicates.find(d => d.index === questionIndex);
                
                if (!duplicateInfo) continue;
                
                const existingQuestions = duplicateInfo.existing_questions;
                
                if (decision === 'replace') {
                    // For replace decision, update existing questions with null examid
                    const nullExamIdQuestions = existingQuestions.filter(q => q.exam_id === null);
                    
                    if (nullExamIdQuestions.length > 0) {
                        const response = await fetch('handle_duplicate_questions.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                action: 'bulk_update_null_exam_id',
                                question_ids: nullExamIdQuestions.map(q => q.id),
                                exam_id: examTitle // Use exam title as exam_id
                            })
                        });
                        
                        const result = await response.json();
                        
                        if (!result.success) {
                            throw new Error(`Failed to update questions for duplicate ${questionIndex + 1}`);
                        }
                        
                        console.log(`Updated ${result.updated_count} existing questions for question ${questionIndex + 1}`);
                    }
                    
                    // Remove the duplicate question from current form since it's being replaced
                    const questionBlocks = document.querySelectorAll('.question-block');
                    if (questionBlocks[questionIndex]) {
                        questionBlocks[questionIndex].remove();
                    }
                    
                } else if (decision === 'delete') {
                    // For delete decision, remove the current question from the form
                    // The existing questions in the database remain unchanged
                    const questionBlocks = document.querySelectorAll('.question-block');
                    if (questionBlocks[questionIndex]) {
                        questionBlocks[questionIndex].remove();
                    }
                    
                    console.log(`Deleted current question ${questionIndex + 1} due to existing assignments`);
                }
                // For any other decision, proceed with saving the new question as-is
            }
            
            // Clear the decisions after handling
            duplicateHandlingDecisions.clear();
            
        } catch (error) {
            console.error('Error handling duplicate decisions:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to handle duplicate questions. Please try again.'
            });
            throw error;
        }
    }
    
    /**
     * Stores a duplicate handling decision for a specific question
     * @param {number} questionIndex - Index of the question
     * @param {string} decision - Decision type ('keep', 'replace', 'delete')
     */
    function storeDecision(questionIndex, decision) {
        duplicateHandlingDecisions.set(questionIndex, decision);
        console.log(`[DuplicateChecker] Stored decision for question ${questionIndex + 1}: ${decision}`);
    }
    
    /**
     * Gets all stored duplicate handling decisions
     * @returns {Map} Map of question index to decision
     */
    function getDecisions() {
        return new Map(duplicateHandlingDecisions);
    }
    
    /**
     * Clears all stored duplicate handling decisions
     */
    function clearDecisions() {
        duplicateHandlingDecisions.clear();
        originalDuplicateData = null;
        window.originalDuplicateData = null;
        console.log('[DuplicateChecker] Cleared all decisions');
    }
    
    // Expose public API
    window.DuplicateChecker = {
        check: checkForDuplicateQuestions,
        handleDecisions: handleDuplicateDecisions,
        storeDecision: storeDecision,
        getDecisions: getDecisions,
        clearDecisions: clearDecisions
    };
    
    // Also expose globals for compatibility with existing code
    window.duplicateHandlingDecisions = duplicateHandlingDecisions;
    
    console.log('[DuplicateChecker] Module loaded');
})();
