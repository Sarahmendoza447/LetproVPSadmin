/**
 * Math Helper Module
 * Provides math formula insertion and live rendering functionality using MathJax
 * 
 * Dependencies:
 * - MathJax 3.x
 * - Bootstrap 5.x (for modal)
 * - SweetAlert2 (for notifications)
 * - Bootstrap Icons
 */

(function() {
    'use strict';

    // =====================================================
    // MODULE VARIABLES
    // =====================================================
    
    let mathHelperModal = null;
    let currentMathInput = null;
    let mathInput = null;
    let mathPreview = null;
    let insertMathBtn = null;

    // =====================================================
    // INITIALIZATION
    // =====================================================
    
    /**
     * Initialize the math helper module
     * Called when DOM is ready
     */
    function init() {
        // Initialize DOM references
        mathHelperModal = new bootstrap.Modal(document.getElementById('mathHelperModal'));
        mathInput = document.getElementById('mathInput');
        mathPreview = document.getElementById('mathPreview');
        insertMathBtn = document.getElementById('insertMathBtn');

        // Setup event listeners
        setupEventListeners();
        
        // Wait for MathJax to load, then initialize previews
        waitForMathJax();
    }

    // =====================================================
    // MATH HELPER MODAL FUNCTIONS
    // =====================================================
    
    /**
     * Opens math helper modal and sets the current input reference
     */
    function openMathHelper(inputElement) {
        currentMathInput = inputElement;
        mathInput.value = '';
        mathPreview.innerHTML = 'Type or insert symbols to see preview';
        mathHelperModal.show();
    }
    
    /**
     * Setup all event listeners for math helper
     */
    function setupEventListeners() {
        // Math helper button click handler (using event delegation)
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('math-helper-btn') || e.target.closest('.math-helper-btn')) {
                const btn = e.target.classList.contains('math-helper-btn') ? e.target : e.target.closest('.math-helper-btn');
                const questionBlock = btn.closest('.question-block');
                
                // Find the input/textarea in the same question block
                let inputElement = null;
                if (btn.closest('.mb-3')) {
                    // Question text area
                    inputElement = questionBlock.querySelector('.question-text');
                } else if (btn.closest('.option-input')) {
                    // Choice input
                    const optionDiv = btn.closest('.option-input');
                    inputElement = optionDiv.querySelector('input[type="text"]');
                }
                
                if (inputElement) {
                    openMathHelper(inputElement);
                }
            }
        });

        // Math symbol button clicks
        document.querySelectorAll('.math-symbol').forEach(btn => {
            btn.addEventListener('click', function() {
                const symbol = this.getAttribute('data-symbol');
                insertSymbolAtCursor(symbol);
            });
        });

        // Math input field changes
        if (mathInput) {
            mathInput.addEventListener('input', updateMathPreview);
        }

        // Insert math button click
        if (insertMathBtn) {
            insertMathBtn.addEventListener('click', insertFormulaToInput);
        }
    }

    /**
     * Insert symbol at cursor position in math input
     */
    function insertSymbolAtCursor(symbol) {
        const cursorPos = mathInput.selectionStart;
        const textBefore = mathInput.value.substring(0, cursorPos);
        const textAfter = mathInput.value.substring(cursorPos);
        
        mathInput.value = textBefore + symbol + textAfter;
        mathInput.focus();
        
        // Set cursor position after inserted symbol
        const newPos = cursorPos + symbol.length;
        mathInput.setSelectionRange(newPos, newPos);
        
        // Update preview
        updateMathPreview();
    }

    /**
     * Update live preview of math formula in modal
     */
    function updateMathPreview() {
        const latex = mathInput.value.trim();
        if (latex) {
            // Wrap in span with data-formula to preserve LaTeX through rendering
            const formula = '$' + latex + '$';
            const span = document.createElement('span');
            span.className = 'math-formula';
            span.setAttribute('data-formula', formula);
            
            // Create a text node instead of using textContent
            const textNode = document.createTextNode(formula);
            span.appendChild(textNode);
            
            mathPreview.innerHTML = '';
            mathPreview.appendChild(span);
            
            console.log('Preview formula:', formula);
            
            // Clear previous MathJax rendering
            if (typeof MathJax !== 'undefined') {
                MathJax.typesetClear([mathPreview]);
                MathJax.typesetPromise([mathPreview]).then(() => {
                    console.log('✅ Preview rendered');
                    // Add data-formula to rendered mjx-container for extraction
                    const mjxContainers = mathPreview.querySelectorAll('mjx-container');
                    console.log('Found mjx-containers:', mjxContainers.length);
                    mjxContainers.forEach(mjx => {
                        if (!mjx.hasAttribute('data-formula')) {
                            const parentSpan = mjx.closest('.math-formula');
                            if (parentSpan) {
                                mjx.setAttribute('data-formula', parentSpan.getAttribute('data-formula'));
                            }
                        }
                    });
                }).catch((err) => console.log('❌ MathJax error:', err));
            } else {
                console.log('⚠️ MathJax not loaded');
            }
        } else {
            mathPreview.innerHTML = 'Type or insert symbols to see preview';
        }
    }

    /**
     * Insert formula into the editable div (Word-like behavior)
     */
    function insertFormulaToInput() {
        if (currentMathInput && mathInput.value.trim()) {
            const formula = '$' + mathInput.value.trim() + '$';
            
            // Find the contenteditable div that corresponds to this input
            const editableDiv = currentMathInput.nextElementSibling;
            
            if (editableDiv && editableDiv.contentEditable === 'true') {
                // Get current cursor offset BEFORE any modifications
                const cursorOffset = getCursorOffset(editableDiv);
                
                // Get current text content
                const currentText = editableDiv.innerText || editableDiv.textContent || '';
                
                // Get plain text preserving existing formulas
                const plainText = getPlainTextWithMath(editableDiv);
                
                // Insert formula at cursor position in plain text
                const textBefore = plainText.substring(0, cursorOffset);
                const textAfter = plainText.substring(cursorOffset);
                const newText = textBefore + formula + ' ' + textAfter;
                
                // Update the div content (as plain text first)
                editableDiv.textContent = newText;
                
                // Sync to hidden input
                currentMathInput.value = newText;
                
                // Calculate new cursor position (after the formula + space)
                const newCursorPos = cursorOffset + formula.length + 1;
                
                // Render math immediately after insertion
                if (typeof MathJax !== 'undefined' && MathJax.typesetPromise) {
                    MathJax.typesetClear([editableDiv]);
                    MathJax.typesetPromise([editableDiv]).then(() => {
                        console.log('✅ Formula rendered after insertion');
                        
                        // Restore cursor position after rendering
                        setTimeout(() => {
                            restoreCursorOffset(editableDiv, newCursorPos);
                            editableDiv.focus();
                        }, 50);
                    }).catch((err) => {
                        console.error('❌ MathJax render error:', err);
                        // Still restore cursor on error
                        restoreCursorOffset(editableDiv, newCursorPos);
                        editableDiv.focus();
                    });
                } else {
                    // If MathJax not ready, just restore cursor
                    restoreCursorOffset(editableDiv, newCursorPos);
                    editableDiv.focus();
                }
                
            } else {
                // Fallback for regular inputs (if any remain)
                const cursorPos = currentMathInput.selectionStart || currentMathInput.value.length;
                const textBefore = currentMathInput.value.substring(0, cursorPos);
                const textAfter = currentMathInput.value.substring(cursorPos);
                
                currentMathInput.value = textBefore + formula + ' ' + textAfter;
                currentMathInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
            
            // Close modal
            mathHelperModal.hide();
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Formula Inserted!',
                text: 'You can continue typing after the formula.',
                timer: 1500,
                showConfirmButton: false
            });
        }
    }

    // =====================================================
    // LIVE MATH RENDERING IN INPUTS (WORD-LIKE BEHAVIOR)
    // =====================================================
    
    /**
     * Converts input/textarea to contenteditable div with inline math rendering
     */
    function setupMathInputPreview(inputElement) {
        // Skip if already converted
        if (inputElement.dataset.mathEnabled) {
            return;
        }
        
        inputElement.dataset.mathEnabled = 'true';
        
        // Create contenteditable div
        const editableDiv = document.createElement('div');
        editableDiv.className = 'math-editable-input';
        editableDiv.contentEditable = 'true';
        editableDiv.style.cssText = window.getComputedStyle(inputElement).cssText;
        
        // Copy classes from original input
        editableDiv.className = inputElement.className + ' math-editable-input';
        
        // Set initial content
        editableDiv.innerHTML = escapeHtml(inputElement.value);
        
        // Hide original input but keep it in the form
        inputElement.style.display = 'none';
        
        // Insert editable div after the input
        inputElement.parentNode.insertBefore(editableDiv, inputElement.nextSibling);
        
        // Debounce timer for rendering
        let renderTimeout = null;
        let lastRenderedText = '';
        
        // Sync content from editable div to hidden input on change
        editableDiv.addEventListener('input', function() {
            // Get text content (stripping HTML but keeping math notation)
            const text = getPlainTextWithMath(editableDiv);
            inputElement.value = text;
            
            // Only re-render if text actually changed
            if (text !== lastRenderedText) {
                // Debounce rendering to avoid interrupting typing
                clearTimeout(renderTimeout);
                renderTimeout = setTimeout(() => {
                    renderMathInElement(editableDiv);
                    lastRenderedText = text;
                }, 800);
            }
        });
        
        // Handle paste to strip formatting
        editableDiv.addEventListener('paste', function(e) {
            e.preventDefault();
            const text = e.clipboardData.getData('text/plain');
            document.execCommand('insertText', false, text);
        });
        
        // Handle blur to trigger immediate rendering
        editableDiv.addEventListener('blur', function() {
            clearTimeout(renderTimeout);
            const text = getPlainTextWithMath(editableDiv);
            if (text !== lastRenderedText) {
                renderMathInElement(editableDiv);
                lastRenderedText = text;
            }
        });
        
        // Initial render
        setTimeout(() => {
            const text = getPlainTextWithMath(editableDiv);
            renderMathInElement(editableDiv);
            lastRenderedText = text;
        }, 100);
    }

    /**
     * Gets plain text content preserving math notation from contenteditable
     */
    function getPlainTextWithMath(element) {
        // Clone the element to avoid modifying the original
        const clone = element.cloneNode(true);
        
        // Find all MathJax rendered elements and replace with original LaTeX
        const mjxContainers = clone.querySelectorAll('mjx-container');
        mjxContainers.forEach(mjx => {
            // Get the original LaTeX from data attribute or reconstruct it
            const latex = mjx.getAttribute('data-formula') || mjx.textContent;
            mjx.replaceWith(document.createTextNode(latex));
        });
        
        return clone.innerText || clone.textContent;
    }

    /**
     * Renders math formulas inline in a contenteditable element
     */
    function renderMathInElement(element) {
        const text = getPlainTextWithMath(element);
        
        // Check if text contains math notation
        const hasMath = /\$[^$]+\$/g.test(text);
        
        if (hasMath && typeof MathJax !== 'undefined' && MathJax.typesetPromise) {
            // Save cursor position only if element is focused
            const isFocused = document.activeElement === element;
            const cursorOffset = isFocused ? getCursorOffset(element) : null;
            
            // Clear the element
            element.innerHTML = '';
            
            // Parse text and create DOM elements properly
            const parts = text.split(/(\$[^$]+\$)/g);
            console.log('Rendering text:', text);
            console.log('Split into parts:', parts);
            
            parts.forEach(part => {
                if (/^\$[^$]+\$$/.test(part)) {
                    // This is a formula
                    console.log('Creating formula span for:', part);
                    const span = document.createElement('span');
                    span.className = 'math-formula';
                    span.setAttribute('data-formula', part);
                    const textNode = document.createTextNode(part);
                    span.appendChild(textNode);
                    element.appendChild(span);
                } else if (part) {
                    // This is regular text
                    console.log('Creating text node for:', part);
                    element.appendChild(document.createTextNode(part));
                }
            });
            
            // Clear previous MathJax rendering
            MathJax.typesetClear([element]);
            
            // Render math with MathJax
            MathJax.typesetPromise([element]).then(() => {
                console.log('✅ Math rendered in editable input');
                
                // Add data attributes to MathJax containers for later retrieval
                const mjxContainers = element.querySelectorAll('mjx-container');
                const mathSpans = element.querySelectorAll('.math-formula');
                mathSpans.forEach((span, index) => {
                    const mjx = span.querySelector('mjx-container');
                    if (mjx) {
                        mjx.setAttribute('data-formula', span.getAttribute('data-formula'));
                    }
                });
                
                // Restore cursor position only if element was focused
                if (isFocused && cursorOffset !== null) {
                    setTimeout(() => {
                        restoreCursorOffset(element, cursorOffset);
                        element.focus();
                    }, 10);
                }
            }).catch((err) => {
                console.error('❌ MathJax render error:', err);
            });
        }
    }

    /**
     * Gets the cursor offset position in a contenteditable element
     */
    function getCursorOffset(element) {
        const selection = window.getSelection();
        if (selection.rangeCount === 0) return null;
        
        const range = selection.getRangeAt(0);
        const preCaretRange = range.cloneRange();
        preCaretRange.selectNodeContents(element);
        preCaretRange.setEnd(range.endContainer, range.endOffset);
        
        return preCaretRange.toString().length;
    }

    /**
     * Restores cursor position in a contenteditable element
     */
    function restoreCursorOffset(element, offset) {
        const selection = window.getSelection();
        const range = document.createRange();
        
        let currentOffset = 0;
        let found = false;
        
        const walker = document.createTreeWalker(
            element,
            NodeFilter.SHOW_TEXT,
            null,
            false
        );
        
        let node;
        while ((node = walker.nextNode())) {
            const nodeLength = node.textContent.length;
            if (currentOffset + nodeLength >= offset) {
                range.setStart(node, offset - currentOffset);
                range.collapse(true);
                found = true;
                break;
            }
            currentOffset += nodeLength;
        }
        
        if (found) {
            selection.removeAllRanges();
            selection.addRange(range);
        }
    }

    /**
     * Escapes HTML to prevent XSS
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Initialize math preview for all question/choice inputs
     */
    function initializeMathPreviews() {
        // Get all question text areas and choice inputs
        const inputs = document.querySelectorAll('.question-text, .choice-a, .choice-b, .choice-c, .choice-d');
        inputs.forEach(input => {
            setupMathInputPreview(input);
        });
    }

    /**
     * Wait for MathJax to fully load before initializing
     */
    function waitForMathJax() {
        if (typeof MathJax !== 'undefined' && MathJax.typesetPromise) {
            console.log('✅ MathJax loaded, initializing math previews');
            initializeMathPreviews();
        } else {
            console.log('⏳ Waiting for MathJax to load...');
            setTimeout(waitForMathJax, 100);
        }
    }

    /**
     * Setup MutationObserver to watch for new questions being added
     */
    function setupQuestionObserver(questionsContainer) {
        if (!questionsContainer) return;

        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.addedNodes.length > 0) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1 && node.classList && node.classList.contains('question-block')) {
                            // Setup previews for inputs in the new question block
                            const inputs = node.querySelectorAll('.question-text, .choice-a, .choice-b, .choice-c, .choice-d');
                            inputs.forEach(input => {
                                setupMathInputPreview(input);
                            });
                        }
                    });
                }
            });
        });

        observer.observe(questionsContainer, { childList: true, subtree: true });
    }

    // =====================================================
    // PUBLIC API
    // =====================================================
    
    // Expose public functions
    window.MathHelper = {
        init: init,
        setupQuestionObserver: setupQuestionObserver,
        setupMathInputPreview: setupMathInputPreview
    };

    // Auto-initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
