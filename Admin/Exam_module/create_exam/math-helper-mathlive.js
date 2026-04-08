/**
 * Math Helper Module with MathLive
 * Provides modal-based formula insertion with live rendering in text inputs
 * 
 * Dependencies:
 * - MathLive (unpkg CDN)
 * - Bootstrap 5.x (for modal)
 */

(function() {
    'use strict';

    // =====================================================
    // MODULE VARIABLES
    // =====================================================
    
    let mathHelperModal = null;
    let currentInput = null;
    let mathField = null;
    let insertMathBtn = null;

    // =====================================================
    // INITIALIZATION
    // =====================================================
    
    /**
     * Initialize the math helper module
     * Called when DOM is ready
     */
    function init() {
        // Handled in the main initialization at the bottom
    }

    /**
     * Wait for MathLive to load
     */
    function waitForMathLive() {
        return new Promise((resolve) => {
            const checkInterval = setInterval(() => {
                if (typeof window.MathfieldElement !== 'undefined') {
                    clearInterval(checkInterval);
                    console.log('✅ MathLive loaded');
                    resolve();
                }
            }, 100);
        });
    }

    /**
     * Setup MathLive math-field in modal
     */
    function setupModalMathField() {
        const container = document.getElementById('mathFieldContainer');
        if (!container) return;
        
        // Create math-field
        mathField = document.createElement('math-field');
        mathField.style.width = '100%';
        mathField.style.fontSize = '1.5em';
        mathField.style.padding = '15px';
        mathField.style.border = '2px solid #ced4da';
        mathField.style.borderRadius = '6px';
        mathField.style.minHeight = '80px';
        
        // Configure for math mode with virtual keyboard
        mathField.setAttribute('virtual-keyboard-mode', 'onfocus');
        mathField.setOptions({
            smartFence: true,
            smartSuperscript: true,
            removeExtraneousParentheses: true,
            virtualKeyboardContainer: document.body
        });
        
        // Configure MathLive globally to position keyboard at bottom
        if (window.MathfieldElement) {
            window.MathfieldElement.computeEngine = null;
        }
        
        container.appendChild(mathField);
        
        // Add blur event to hide keyboard when clicking outside
        mathField.addEventListener('blur', function() {
            if (window.mathVirtualKeyboard) {
                window.mathVirtualKeyboard.hide();
            }
        });
    }

    /**
     * Setup event listeners
     */
    function setupEventListeners() {
        // Math helper button click handler (using event delegation)
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('math-helper-btn') || e.target.closest('.math-helper-btn')) {
                const btn = e.target.classList.contains('math-helper-btn') ? e.target : e.target.closest('.math-helper-btn');
                const questionBlock = btn.closest('.question-block');
                
                // Find the input/textarea/div in the same question block
                let inputElement = null;
                
                // Check if it's in the question text area
                const questionTextContainer = btn.closest('.mb-3');
                if (questionTextContainer && questionBlock) {
                    // Question text - try to find textarea or contenteditable div
                    inputElement = questionBlock.querySelector('.question-text');
                } else if (btn.closest('.option-input')) {
                    // Choice input - find the parent option-input div
                    const optionDiv = btn.closest('.option-input');
                    
                    // Try to find contenteditable div first (after conversion)
                    inputElement = optionDiv.querySelector('div[contenteditable="true"]');
                    
                    // If not found, try to find regular input
                    if (!inputElement) {
                        inputElement = optionDiv.querySelector('input[type="text"]');
                    }
                    
                    // If still not found, try any element with choice class
                    if (!inputElement) {
                        inputElement = optionDiv.querySelector('[class*="choice-"]');
                    }
                }
                
                if (inputElement) {
                    openMathHelper(inputElement);
                }
            }
        });

        // Insert button
        if (insertMathBtn) {
            insertMathBtn.addEventListener('click', insertFormulaToInput);
        }
    }

    /**
     * Opens math helper modal
     */
    function openMathHelper(inputElement) {
        currentInput = inputElement;
        
        // Save current cursor position
        inputElement.focus();
        const selection = window.getSelection();
        if (selection.rangeCount > 0) {
            window.savedRange = selection.getRangeAt(0).cloneRange();
        }
        
        mathField.value = ''; // Clear previous formula
        mathHelperModal.show();
        
        // Focus on math-field after modal opens
        setTimeout(() => {
            mathField.focus();
        }, 300);
    }

    /**
     * Insert formula into the contenteditable div
     */
    function insertFormulaToInput() {
        if (!currentInput || !mathField) return;

        const latex = mathField.value.trim();
        if (!latex) {
            alert('Please enter a formula');
            return;
        }

        // Keep LaTeX as-is with \begin{} and \end{} or wrap inline formulas
        let formattedLatex;
        if (latex.includes('\\begin{') && latex.includes('\\end{')) {
            // Block formula - keep as-is with \begin{} \end{}
            formattedLatex = latex;
        } else {
            // Inline formula - wrap with $
            formattedLatex = '$' + latex + '$';
        }

        // Create a read-only math-field for visual rendering
        const mf = document.createElement('math-field');
        mf.value = latex;
        mf.readOnly = true;
        mf.style.display = 'inline-block';
        mf.style.margin = '0 2px';
        mf.style.fontSize = '1em';
        mf.setAttribute('data-latex', formattedLatex);
        
        // Close modal first
        mathHelperModal.hide();
        
        // Wait for modal to close, then insert
        setTimeout(() => {
            // Convert to contenteditable if it's a regular input/textarea
            if (currentInput.getAttribute('contenteditable') !== 'true') {
                currentInput = convertToContentEditable(currentInput);
            }
            
            // Focus the contenteditable div
            currentInput.focus();
            
            // Insert at saved cursor position
            if (currentInput.getAttribute('contenteditable') === 'true') {
                const selection = window.getSelection();
                let range;
                
                // Use saved range if available and still valid
                if (window.savedRange && currentInput.contains(window.savedRange.commonAncestorContainer)) {
                    range = window.savedRange;
                    selection.removeAllRanges();
                    selection.addRange(range);
                } else if (selection.rangeCount > 0 && currentInput.contains(selection.anchorNode)) {
                    range = selection.getRangeAt(0);
                } else {
                    // Fallback: append at end
                    range = document.createRange();
                    range.selectNodeContents(currentInput);
                    range.collapse(false);
                }
                
                // Insert the formula at cursor position
                range.deleteContents();
                range.insertNode(mf);
                
                // Add a space after the formula
                const space = document.createTextNode('\u00A0');
                range.setStartAfter(mf);
                range.insertNode(space);
                
                // Move cursor after the space
                range.setStartAfter(space);
                range.collapse(true);
                selection.removeAllRanges();
                selection.addRange(range);
                
                // Clear saved range
                window.savedRange = null;
            }
            
            // Ensure focus remains
            currentInput.focus();
        }, 200);
    }

    /**
     * Convert regular input to contenteditable div
     */
    function convertToContentEditable(element) {
        const div = document.createElement('div');
        div.contentEditable = 'true';
        div.className = element.className;
        div.style.cssText = 'min-height: 40px; padding: 8px; border: 1px solid #ced4da; border-radius: 4px; background: white;';
        div.setAttribute('data-input-name', element.name);
        div.innerHTML = element.value || '';
        
        // Replace element
        element.parentNode.replaceChild(div, element);
        
        return div;
    }

    /**
     * Setup observer for dynamically added questions
     */
    function setupQuestionObserver() {
        const questionsContainer = document.getElementById('questionsContainer');
        if (!questionsContainer) return;
        
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === 1 && node.classList.contains('question-block')) {
                        // Convert inputs in new questions to contenteditable
                        const questionText = node.querySelector('.question-text');
                        if (questionText && questionText.tagName !== 'DIV') {
                            convertToContentEditable(questionText);
                        }
                        
                        const choiceInputs = node.querySelectorAll('.choice-a, .choice-b, .choice-c, .choice-d');
                        choiceInputs.forEach(input => {
                            if (input.tagName !== 'DIV') {
                                convertToContentEditable(input);
                            }
                        });
                    }
                });
            });
        });
        
        observer.observe(questionsContainer, {
            childList: true,
            subtree: true
        });
    }

    /**
     * Initialize - convert existing inputs to contenteditable
     */
    function initializeInputs() {
        // Convert question textareas
        document.querySelectorAll('.question-text').forEach(textarea => {
            if (textarea.tagName !== 'DIV') {
                convertToContentEditable(textarea);
            }
        });
        
        // Convert choice inputs
        document.querySelectorAll('.choice-a, .choice-b, .choice-c, .choice-d').forEach(input => {
            if (input.tagName !== 'DIV') {
                convertToContentEditable(input);
            }
        });
        
        setupQuestionObserver();
    }

    // Call initializeInputs after setup
    waitForMathLive().then(() => {
        mathHelperModal = new bootstrap.Modal(document.getElementById('mathHelperModal'));
        insertMathBtn = document.getElementById('insertMathBtn');
        setupModalMathField();
        setupEventListeners();
        initializeInputs();
        console.log('✅ Math Helper with MathLive initialized');
    });

    // =====================================================
    // FORM SUBMISSION HANDLING
    // =====================================================
    
    /**
     * Before form submission, convert math-field values to LaTeX strings
     */
    function prepareFormForSubmission() {
        const mathFields = document.querySelectorAll('math-field');
        mathFields.forEach(mf => {
            const inputName = mf.getAttribute('data-input-name');
            if (inputName) {
                // Create hidden input with LaTeX value
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = inputName;
                hiddenInput.value = mf.value; // LaTeX notation
                mf.parentNode.insertBefore(hiddenInput, mf);
            }
        });
    }

    // Listen to form submission
    document.addEventListener('submit', function(e) {
        if (e.target.id === 'uploadExamForm') {
            prepareFormForSubmission();
        }
    });

    // =====================================================
    // PUBLIC API
    // =====================================================
    
    window.MathHelper = {
        init: init
    };

    // Auto-initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    
    // Hide keyboard when clicking outside any math-field
    document.addEventListener('click', function(e) {
        // Check if click is outside any math-field element
        if (!e.target.closest('math-field') && !e.target.closest('.ML__keyboard') && !e.target.closest('.MLK__keyboard')) {
            // Hide virtual keyboard
            if (window.mathVirtualKeyboard) {
                window.mathVirtualKeyboard.hide();
            }
            // Also blur any focused math-field
            const focusedMathField = document.querySelector('math-field:focus');
            if (focusedMathField) {
                focusedMathField.blur();
            }
        }
    });

})();
