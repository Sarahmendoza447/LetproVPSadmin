/**
 * Explanation Generator Module
 * Handles AI-powered explanation generation for exam questions
 * 
 * Dependencies:
 * - Bootstrap 5 Modal
 * - SweetAlert2
 * - Global: manualExamForm
 * 
 * Public API:
 * - ExplanationGenerator.showModal()
 * - ExplanationGenerator.generate()
 * - ExplanationGenerator.applyAndSave()
 */

(function() {
    'use strict';
    
    // Module state
    let explanationModal = null;
    
    /**
     * Initialize the explanation generator module
     * @param {bootstrap.Modal} modal - Bootstrap modal instance for explanation generation
     */
    function init(modal) {
        explanationModal = modal;
        
        // Attach event listeners
        const generateBtn = document.getElementById('generateExplanationsBtn');
        if (generateBtn) {
            generateBtn.addEventListener('click', generateExplanationsForQuestions);
        }
        
        const proceedBtn = document.getElementById('proceedToSaveBtn');
        if (proceedBtn) {
            proceedBtn.addEventListener('click', applyExplanationsAndSaveExam);
        }
        
        console.log('[ExplanationGenerator] Initialized');
    }
    
    /**
     * Shows the explanation generation modal and populates it with questions
     */
    function showExplanationGenerationModal() {
        if (!explanationModal) {
            console.error('[ExplanationGenerator] Modal not initialized');
            return;
        }
        
        const questionBlocks = document.querySelectorAll('.question-block');
        const explanationContent = document.getElementById('explanationGenerationContent');
        
        let html = `
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card border-0" style="background: linear-gradient(135deg, #e8f5e8 0%, #f0f9ff 100%); border-radius: 16px;">
                        <div class="card-body text-center p-4">
                            <div class="d-flex align-items-center justify-content-center mb-3">
                                <div class="rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: linear-gradient(135deg, #10b981 0%, #3b82f6 100%);">
                                    <i class="bi bi-list-check text-white" style="font-size: 24px;"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold" style="color: #065f46;">Ready to Generate Explanations</h5>
                                    <p class="mb-0 text-muted">Found ${questionBlocks.length} questions ready for explanation generation</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div id="explanationQuestionsContainer">
                <!-- Questions will be populated here after generation -->
            </div>
        `;
        
        explanationContent.innerHTML = html;
        explanationModal.show();
    }
    
    /**
     * Generates explanations for all questions using ChatGPT
     */
    async function generateExplanationsForQuestions() {
        const questionBlocks = document.querySelectorAll('.question-block');
        const questionsData = [];
        
        // Collect all questions data
        questionBlocks.forEach((block, index) => {
            const questionText = block.querySelector('.question-text').value;
            const choiceA = block.querySelector('.choice-a').value;
            const choiceB = block.querySelector('.choice-b').value;
            const choiceC = block.querySelector('.choice-c').value;
            const choiceD = block.querySelector('.choice-d').value;
            
            const correctAnswerRadio = block.querySelector('input[name*="[correct_ans]"]:checked');
            const correctAnswer = correctAnswerRadio ? correctAnswerRadio.value.toUpperCase() : null;
            
            questionsData.push({
                questionNumber: index + 1,
                question: questionText,
                choices: {
                    A: choiceA,
                    B: choiceB,
                    C: choiceC,
                    D: choiceD
                },
                correctAnswer: correctAnswer
            });
        });
        
        try {
            // Show loading
            Swal.fire({
                icon: 'info',
                title: 'Generating Explanations...',
                html: 'AI is analyzing questions and generating explanations for correct answers...',
                showConfirmButton: false,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Call the explanation generation API
            const response = await fetch('../AI_topic/generate_explanations.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    questions: questionsData
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                Swal.close();
                displayGeneratedExplanations(result.explanations);
            } else {
                throw new Error(result.message || 'Failed to generate explanations');
            }
            
        } catch (error) {
            console.error('Error generating explanations:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error Generating Explanations',
                text: 'There was an error generating explanations. You can proceed without explanations or try again.',
                confirmButtonColor: '#ef4444'
            });
        }
    }
    
    /**
     * Displays generated explanations in editable format
     * @param {Array} explanations - Array of generated explanations
     */
    function displayGeneratedExplanations(explanations) {
        const container = document.getElementById('explanationQuestionsContainer');
        
        let html = `
            <div class="alert alert-success border-0 mb-4" style="background: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 100%);">
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill me-2" style="color: #10b981;"></i>
                    <div style="color: #065f46;">
                        <strong>Explanations Generated Successfully!</strong>
                        <p class="mb-0 mt-1" style="font-size: 13px;">Review and edit the explanations below before saving your exam.</p>
                    </div>
                </div>
            </div>
        `;
        
        explanations.forEach((explanation, index) => {
            html += `
                <div class="card mb-3" style="border-radius: 12px; border: 1px solid #e5e7eb;">
                    <div class="card-header border-0 pb-2" style="background: #f8fafc; border-radius: 12px 12px 0 0;">
                        <h6 class="mb-0 fw-semibold" style="color: #374151;">Question ${index + 1}</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <p class="text-muted mb-2" style="font-size: 14px;">${explanation.question}</p>
                            <div class="small text-muted">
                                <strong>Correct Answer:</strong> ${explanation.correctAnswer}. ${explanation.correctChoice}
                            </div>
                        </div>
                        <div>
                            <label class="form-label fw-medium">AI Generated Explanation:</label>
                            <textarea class="form-control explanation-text" data-question-index="${index}" rows="4" style="border-radius: 8px;">${explanation.explanation}</textarea>
                            <div class="form-text">You can edit this explanation before saving the exam.</div>
                        </div>
                    </div>
                </div>
            `;
        });
        
        container.innerHTML = html;
        
        // Show the proceed button
        document.getElementById('generateExplanationsBtn').style.display = 'none';
        document.getElementById('proceedToSaveBtn').style.display = 'inline-block';
    }
    
    /**
     * Applies generated explanations to the form and saves the exam
     */
    async function applyExplanationsAndSaveExam() {
        console.log('[Debug] applyExplanationsAndSaveExam called');
        
        // Get all explanation texts
        const explanationTexts = document.querySelectorAll('.explanation-text');
        const questionBlocks = document.querySelectorAll('.question-block');
        
        // Apply explanations to the form fields
        explanationTexts.forEach((textarea, index) => {
            if (questionBlocks[index]) {
                const explanationField = questionBlocks[index].querySelector('.question-explanation');
                if (explanationField) {
                    explanationField.value = textarea.value;
                }
            }
        });
        
        // Hide the modal
        explanationModal.hide();
        
        // Handle duplicate decisions if they exist
        if (typeof DuplicateChecker !== 'undefined' && window.duplicateHandlingDecisions?.size > 0) {
            console.log('[Debug] Handling duplicate decisions...');
            await DuplicateChecker.handleDecisions();
        }
        
        // Now submit the form
        submitExamForm();
    }
    
    /**
     * Submits the exam form to the backend
     */
    async function submitExamForm() {
        console.log('[Debug] Starting submitExamForm...');
        
        // Try to get form reference - use fallback if manualExamForm is undefined
        let formElement = window.manualExamForm;
        if (!formElement) {
            console.log('[Debug] manualExamForm is undefined, trying getElementById...');
            formElement = document.getElementById('manualExamForm');
        }
        
        if (!formElement) {
            console.error('[Debug] Form element not found!');
            Swal.fire({
                icon: 'error',
                title: 'Form Error',
                text: 'Exam form not found. Please refresh the page and try again.'
            });
            return;
        }
        
        console.log('[Debug] Form element found:', formElement);
        console.log('[Debug] Creating FormData...');
        var formData = new FormData(formElement);
        
        // Log form data for debugging
        let formLog = {};
        for (let pair of formData.entries()) {
            formLog[pair[0]] = pair[1];
        }
        console.log('[Exam Form Submission] Data sent:', formLog);
        
        console.log('[Debug] Sending to backend...');
        // Send to backend
        fetch('save_manual_exam.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            console.log('[Debug] Response received:', response);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.text(); // Get as text first to see what we're receiving
        })
        .then(text => {
            console.log('[Debug] Raw response text:', text);
            try {
                const data = JSON.parse(text);
                console.log('[Debug] Parsed JSON data:', data);
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: data.message
                    }).then(() => {
                        window.location.href = data.redirect || 'Faculty_uploadExam.php';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message
                    });
                }
            } catch (jsonError) {
                console.error('[Debug] JSON Parse Error:', jsonError);
                console.error('[Debug] Response was not JSON:', text.substring(0, 500));
                Swal.fire({
                    icon: 'error',
                    title: 'Server Error',
                    text: 'Server returned an error. Check console for details.',
                    footer: 'Response: ' + text.substring(0, 200) + '...'
                });
            }
        })
        .catch(err => {
            console.error('[Debug] Fetch Error:', err);
            Swal.fire({
                icon: 'error',
                title: 'Network Error',
                text: 'Failed to connect to server: ' + err.message
            });
        });
    }
    
    // Expose public API
    window.ExplanationGenerator = {
        init: init,
        showModal: showExplanationGenerationModal,
        generate: generateExplanationsForQuestions,
        applyAndSave: applyExplanationsAndSaveExam,
        submit: submitExamForm
    };
    
    console.log('[ExplanationGenerator] Module loaded');
})();
