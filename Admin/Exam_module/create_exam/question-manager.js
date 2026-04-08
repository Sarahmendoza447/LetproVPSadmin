/**
 * Question Management Module
 * Handles adding, removing, and renumbering questions
 * 
 * Dependencies:
 * - Pagination module (optional)
 * - SweetAlert2 (for confirmations)
 */

(function() {
    'use strict';

    // =====================================================
    // MODULE VARIABLES
    // =====================================================
    
    let questionCounter = 0;
    let questionsContainer = null;
    let questionTemplate = null;
    let addNewBtn = null;

    // =====================================================
    // INITIALIZATION
    // =====================================================
    
    /**
     * Initialize question management
     * @param {HTMLElement} container - Questions container element
     * @param {HTMLElement} template - Question template element
     * @param {HTMLElement} addButton - Add new question button
     */
    function init(container, template, addButton) {
        questionsContainer = container;
        questionTemplate = template;
        addNewBtn = addButton;
        
        // Count existing questions
        questionCounter = questionsContainer.querySelectorAll('.question-block').length;
        
        // Setup add button listener
        if (addNewBtn) {
            addNewBtn.addEventListener('click', addNewQuestion);
        }
    }

    // =====================================================
    // QUESTION MANAGEMENT FUNCTIONS
    // =====================================================
    
    /**
     * Adds a new blank question block to the form
     * Automatically navigates to the new question's page
     */
    function addNewQuestion() {
        if (!questionTemplate || !questionsContainer) {
            console.error('Question template or container not initialized');
            return;
        }
        
        // Clone the template
        const template = questionTemplate.content.cloneNode(true);
        const newQuestionBlock = template.querySelector('.question-block');

        // Update question number and input names
        questionCounter++;
        newQuestionBlock.querySelector('.question-number').textContent = questionCounter;

        // Update all input names with the current index
        const inputs = newQuestionBlock.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            if (input.name) {
                input.name = input.name.replace(/\[\d+\]/, `[${questionCounter - 1}]`);
            }
        });

        // Add radio group name for correct answer
        const radioInputs = newQuestionBlock.querySelectorAll('input[type="radio"]');
        radioInputs.forEach(radio => {
            radio.name = `questions[${questionCounter - 1}][correct_ans]`;
        });

        // Add event listener for remove button
        const removeBtn = newQuestionBlock.querySelector('.remove-question');
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                removeQuestion(newQuestionBlock);
            });
        }

        // Add the new question block to container
        questionsContainer.appendChild(newQuestionBlock);

        // Update pagination if available
        if (typeof Pagination !== 'undefined') {
            const questionsPerPage = 10; // Default
            const newQuestionPage = Math.ceil(questionCounter / questionsPerPage);
            Pagination.goToPage(newQuestionPage);
        }

        // Scroll to the new question
        newQuestionBlock.scrollIntoView({ behavior: 'smooth', block: 'center' });

        // Focus on the question text input
        setTimeout(() => {
            const questionTextInput = newQuestionBlock.querySelector('.question-text');
            if (questionTextInput) {
                questionTextInput.focus();
            }
        }, 300);
    }

    /**
     * Removes a question block with confirmation
     * @param {HTMLElement} questionBlock - The question block to remove
     */
    function removeQuestion(questionBlock) {
        // Ask for confirmation
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Remove Question?',
                text: 'Are you sure you want to remove this question?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, remove it'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Remove the question block
                    questionBlock.remove();
                    // Renumber remaining questions
                    renumberQuestions();
                }
            });
        } else {
            // Fallback if SweetAlert2 is not available
            if (confirm('Are you sure you want to remove this question?')) {
                questionBlock.remove();
                renumberQuestions();
            }
        }
    }

    /**
     * Renumbers all questions after removal
     * Updates question numbers, input names, and pagination
     */
    function renumberQuestions() {
        if (!questionsContainer) return;
        
        const questionBlocks = questionsContainer.querySelectorAll('.question-block');
        questionCounter = questionBlocks.length;
        
        questionBlocks.forEach((block, index) => {
            // Update visible question number
            const questionNumber = block.querySelector('.question-number');
            if (questionNumber) {
                questionNumber.textContent = index + 1;
            }
            
            // Update all input names with the new index
            const inputs = block.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                if (input.name) {
                    input.name = input.name.replace(/\[\d+\]/, `[${index}]`);
                }
            });
            
            // Update radio group name for correct answer
            const radioInputs = block.querySelectorAll('input[type="radio"]');
            radioInputs.forEach(radio => {
                radio.name = `questions[${index}][correct_ans]`;
            });
        });
        
        // Update pagination after renumbering
        if (typeof Pagination !== 'undefined') {
            Pagination.update();
        }
    }

    /**
     * Get current question count
     */
    function getQuestionCount() {
        return questionCounter;
    }

    /**
     * Clear all questions
     */
    function clearAllQuestions() {
        if (questionsContainer) {
            questionsContainer.innerHTML = '';
            questionCounter = 0;
            
            if (typeof Pagination !== 'undefined') {
                Pagination.update();
            }
        }
    }

    /**
     * Get all question data
     */
    function getAllQuestions() {
        if (!questionsContainer) return [];
        
        const questionBlocks = questionsContainer.querySelectorAll('.question-block');
        const questions = [];
        
        questionBlocks.forEach((block, index) => {
            const questionData = {
                index: index,
                question: block.querySelector('.question-text')?.value || '',
                choiceA: block.querySelector('.choice-a')?.value || '',
                choiceB: block.querySelector('.choice-b')?.value || '',
                choiceC: block.querySelector('.choice-c')?.value || '',
                choiceD: block.querySelector('.choice-d')?.value || '',
                correctAnswer: block.querySelector('input[type="radio"]:checked')?.value || '',
                topic: block.querySelector('select[name*="topic"]')?.value || '',
                points: block.querySelector('.question-points')?.value || '1'
            };
            
            questions.push(questionData);
        });
        
        return questions;
    }

    // =====================================================
    // PUBLIC API
    // =====================================================
    
    window.QuestionManager = {
        init: init,
        addNewQuestion: addNewQuestion,
        removeQuestion: removeQuestion,
        renumberQuestions: renumberQuestions,
        getQuestionCount: getQuestionCount,
        clearAllQuestions: clearAllQuestions,
        getAllQuestions: getAllQuestions
    };

})();
