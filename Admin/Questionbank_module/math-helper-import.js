/**
 * Math Helper Module for Import Questions Page
 * Provides modal-based formula insertion with MathLive rendering
 */

(function() {
    'use strict';

    let mathHelperModal = null;
    let currentInput = null;
    let mathField = null;

    // Wait for DOM to be ready
    document.addEventListener('DOMContentLoaded', function() {
        waitForMathLive().then(() => {
            initMathHelper();
        });
    });

    function waitForMathLive() {
        return new Promise((resolve) => {
            const checkInterval = setInterval(() => {
                if (typeof window.MathfieldElement !== 'undefined') {
                    clearInterval(checkInterval);
                    console.log('✅ MathLive loaded for import questions');
                    resolve();
                }
            }, 100);
        });
    }

    function initMathHelper() {
        mathHelperModal = new bootstrap.Modal(document.getElementById('mathHelperModal'));
        setupModalMathField();
        setupEventListeners();
    }

    function setupModalMathField() {
        const container = document.getElementById('mathFieldContainer');
        if (!container) return;
        
        mathField = document.createElement('math-field');
        mathField.style.width = '100%';
        mathField.style.fontSize = '1.5em';
        mathField.style.padding = '15px';
        mathField.style.border = '2px solid #ced4da';
        mathField.style.borderRadius = '6px';
        mathField.style.minHeight = '80px';
        
        mathField.setAttribute('virtual-keyboard-mode', 'onfocus');
        mathField.setOptions({
            smartFence: true,
            smartSuperscript: true,
            removeExtraneousParentheses: true
        });
        
        container.appendChild(mathField);
    }

    function setupEventListeners() {
        // Math helper button clicks
        document.addEventListener('click', function(e) {
            if (e.target.closest('.math-helper-btn')) {
                e.preventDefault();
                const btn = e.target.closest('.math-helper-btn');
                const inputWrapper = btn.closest('.position-relative, .mb-3, .mb-2');
                let inputElement = inputWrapper.querySelector('input[type="text"], textarea, [contenteditable="true"]');
                
                if (inputElement) {
                    openMathHelper(inputElement);
                }
            }
        });

        // Insert button
        const insertBtn = document.getElementById('insertMathBtn');
        if (insertBtn) {
            insertBtn.addEventListener('click', insertFormula);
        }

        // Clear on modal close
        document.getElementById('mathHelperModal')?.addEventListener('hidden.bs.modal', function() {
            if (mathField) mathField.value = '';
            currentInput = null;
        });
    }

    function openMathHelper(inputElement) {
        // Convert to contenteditable if needed
        if (inputElement.getAttribute('contenteditable') !== 'true') {
            const hadText = inputElement.value && inputElement.value.trim().length > 0;
            inputElement = convertToContentEditable(inputElement);
            
            // If there was text, place cursor at the end
            if (hadText) {
                inputElement.focus();
                const range = document.createRange();
                range.selectNodeContents(inputElement);
                range.collapse(false); // Collapse to end
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
            }
        }
        
        currentInput = inputElement;
        
        // Save cursor position after converting to contenteditable
        currentInput.focus();
        const selection = window.getSelection();
        if (selection.rangeCount > 0) {
            window.savedRange = selection.getRangeAt(0).cloneRange();
        }
        
        mathField.value = '';
        mathHelperModal.show();
        
        setTimeout(() => mathField.focus(), 300);
    }

    function insertFormula() {
        if (!currentInput || !mathField) return;

        const latex = mathField.value.trim();
        if (!latex) {
            alert('Please enter a formula');
            return;
        }

        let formattedLatex = latex.includes('\\begin{') && latex.includes('\\end{') ? 
            latex : '$' + latex + '$';

        // Create read-only math-field for rendering
        const mf = document.createElement('math-field');
        mf.value = latex;
        mf.readOnly = true;
        mf.style.display = 'inline-block';
        mf.style.margin = '0 2px';
        mf.style.fontSize = '1em';
        mf.setAttribute('data-latex', formattedLatex);
        
        mathHelperModal.hide();
        
        setTimeout(() => {
            currentInput.focus();
            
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
            
            // Add a space after the formula for easier continuation
            const space = document.createTextNode('\u00A0');
            range.setStartAfter(mf);
            range.insertNode(space);
            
            // Move cursor after the space
            range.setStartAfter(space);
            range.collapse(true);
            selection.removeAllRanges();
            selection.addRange(range);
            
            // Save new cursor position for next insertion
            if (selection.rangeCount > 0) {
                window.savedRange = selection.getRangeAt(0).cloneRange();
            }
            
            currentInput.focus();
        }, 200);
    }

    function convertToContentEditable(element) {
        const div = document.createElement('div');
        div.contentEditable = 'true';
        div.className = element.className + ' math-editable-input';
        div.style.cssText = 'min-height: 38px; padding: 0.375rem 0.75rem; border: 1px solid #dee2e6; border-radius: 0.375rem; background: white; padding-right: 45px;';
        div.setAttribute('data-input-name', element.name);
        
        // Preserve existing text content
        if (element.value) {
            div.textContent = element.value;
        }
        
        element.parentNode.replaceChild(div, element);
        
        return div;
    }

    // Make functions available globally if needed
    window.MathHelperImport = {
        convertToContentEditable: convertToContentEditable
    };
})();
