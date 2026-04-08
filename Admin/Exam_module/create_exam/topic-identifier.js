/**
 * Topic Identifier Module
 * Handles AI-powered topic identification for extracted questions
 * 
 * Dependencies:
 * - Bootstrap 5 Modal
 * - SweetAlert2
 * - Global: extractedQuestionsData, topicIdentificationData, questionCounter
 * 
 * Public API:
 * - TopicIdentifier.showReviewModal()
 * - TopicIdentifier.populateQuestionsWithTopics(topicMappingOverride)
 * - TopicIdentifier.populateQuestionsWithoutTopics()
 */

(function() {
    'use strict';
    
    // Module state
    let topicReviewModal = null;
    let questionsContainer = null;
    let questionTemplate = null;
    
    /**
     * Initialize the topic identifier module
     * @param {HTMLElement} container - Questions container element
     * @param {HTMLTemplateElement} template - Question template element
     * @param {bootstrap.Modal} modal - Bootstrap modal instance for topic review
     */
    function init(container, template, modal) {
        questionsContainer = container;
        questionTemplate = template;
        topicReviewModal = modal;
        
        console.log('[TopicIdentifier] Initialized');
    }
    
    /**
     * Shows the topic review modal with AI-identified topics
     */
    function showTopicReviewModal() {
        if (!topicReviewModal) {
            console.error('[TopicIdentifier] Modal not initialized');
            return;
        }
        
        const reviewContent = document.getElementById('topicReviewContent');
        const mapping = window.topicIdentificationData?.questionTopicMapping || [];
        const newTopics = window.topicIdentificationData?.newTopics || [];
        const hasNewTopics = window.topicIdentificationData?.hasNewTopics || false;
        
        // Count valid questions
        let validQuestionsCount = 0;
        window.extractedQuestionsData.forEach((q) => {
            let cleanQuestion = q.question ? q.question.replace(/^\s*\d+[\.\)]\s*/, '').trim() : '';
            let a = q.A || q.a || (q.choices ? q.choices.A || q.choices.a : '') || '';
            let b = q.B || q.b || (q.choices ? q.choices.B || q.choices.b : '') || '';
            let c = q.C || q.c || (q.choices ? q.choices.C || q.choices.c : '') || '';
            let d = q.D || q.d || (q.choices ? q.choices.D || q.choices.d : '') || '';
            
            const isQuestionEmpty = !cleanQuestion || cleanQuestion.trim() === '';
            const isChoicesEmpty = (!a || a.trim() === '') && (!b || b.trim() === '') && (!c || c.trim() === '') && (!d || d.trim() === '');
            
            if (!(isQuestionEmpty && isChoicesEmpty)) {
                validQuestionsCount++;
            }
        });
        
        // Console log summary
        console.log('📋 TOPIC IDENTIFICATION SUMMARY:');
        console.log(`Total Questions Extracted: ${window.extractedQuestionsData.length}`);
        console.log(`Valid Questions to Display: ${validQuestionsCount}`);
        console.log(`Topic Mappings Found: ${mapping.length}`);
        console.log('═══════════════════════════════════════════════════');
        
        mapping.forEach((item) => {
            console.log(`Question ${item.questionIndex + 1}:`);
            console.log(`  ├─ Topic: ${item.topicName}`);
            console.log(`  ├─ Topic ID: ${item.topicId || 'N/A'}`);
            console.log(`  ├─ Confidence: ${item.confidence || 'N/A'}`);
            console.log(`  ├─ Is New Topic: ${item.isNewTopic || false}`);
            console.log(`  └─ Match Reason: ${item.matchReason || 'N/A'}`);
        });
        
        if (newTopics.length > 0) {
            console.log('\n🆕 NEW TOPICS IDENTIFIED:');
            newTopics.forEach((topic, index) => {
                console.log(`${index + 1}. ${topic}`);
            });
        }
        console.log('═══════════════════════════════════════════════════');
        
        let html = '';
        
        // New Topics Section
        if (hasNewTopics && newTopics.length > 0) {
            newTopics.forEach((topic, index) => {
                html += `
                    <div class="topic-item d-flex align-items-center justify-content-between p-2 mb-2" style="background: var(--bsu-light-blue); border: 1px solid var(--bsu-blue); border-radius: 6px;">
                        <div class="d-flex align-items-center">
                            <span class="badge me-3" style="background: var(--bsu-blue); color: white;">${index + 1}</span>
                            <div>
                                <div class="fw-semibold text-bsu-blue">${topic.name}</div>
                                <small class="text-muted">${topic.questionCount} question${topic.questionCount > 1 ? 's' : ''} • AI-suggested</small>
                            </div>
                        </div>
                        <i class="bi bi-check-circle text-bsu-blue"></i>
                    </div>
                `;
            });
        }
        
        // Question Assignments Table
        html += `
            <div class="question-assignments">
                <div class="table-responsive" style="border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                    <table class="table table-hover mb-0" style="border-collapse: separate; border-spacing: 0;">
                        <thead style="background: var(--bsu-blue); color: white; border-bottom: 2px solid var(--bsu-blue);">
                            <tr>
                                <th width="8%" style="padding: 1rem; border-right: 1px solid rgba(255,255,255,0.2); text-align: center;">Q#</th>
                                <th width="50%" style="padding: 1rem; border-right: 1px solid rgba(255,255,255,0.2); text-align: center;">Question Preview</th>
                                <th width="25%" style="padding: 1rem; border-right: 1px solid rgba(255,255,255,0.2); text-align: center;">Assigned Topic</th>
                                <th width="12%" style="padding: 1rem; border-right: 1px solid rgba(255,255,255,0.2); text-align: center;">Status</th>
                                <th width="5%" style="padding: 1rem; text-align: center;">Confidence</th>
                            </tr>
                        </thead>
                        <tbody>
        `;
        
        if (mapping.length > 0) {
            mapping.forEach((item) => {
                const question = window.extractedQuestionsData[item.questionIndex];
                const questionPreview = question.question.length > 120 ? 
                    question.question.substring(0, 120) + '...' : question.question;
                const isNewTopic = item.isNewTopic;
                
                const confidenceIcon = item.confidence === 'high' ? 
                    '<i class="bi bi-star-fill" style="color: var(--bsu-yellow);"></i>' :
                    item.confidence === 'medium' ?
                    '<i class="bi bi-star-half" style="color: var(--bsu-yellow);"></i>' :
                    '<i class="bi bi-star" style="color: var(--bsu-yellow);"></i>';
                
                html += `
                    <tr style="border-bottom: 1px solid #f1f3f4;">
                        <td style="padding: 1.5rem 1rem; border-right: 1px solid #f1f3f4; vertical-align: top; text-align: center;">
                            <span class="badge ${isNewTopic ? 'bg-warning' : 'bg-primary'} rounded-pill" style="background: ${isNewTopic ? 'var(--bsu-yellow)' : 'var(--bsu-blue)'} !important;">
                                ${item.questionIndex + 1}
                            </span>
                        </td>
                        <td style="padding: 1.5rem 1rem; border-right: 1px solid #f1f3f4; line-height: 1.6;">
                            <div class="question-preview">
                                ${questionPreview}
                            </div>
                        </td>
                        <td style="padding: 1.5rem 1rem; border-right: 1px solid #f1f3f4; vertical-align: top;">
                            <div class="fw-semibold text-bsu-blue">${item.topicName}</div>
                        </td>
                        <td style="padding: 1.5rem 1rem; border-right: 1px solid #f1f3f4; vertical-align: top; text-align: center;">
                            <span class="badge ${isNewTopic ? 'bg-warning' : 'bg-success'}" style="background: ${isNewTopic ? 'var(--bsu-yellow)' : 'var(--bsu-blue)'} !important; color: ${isNewTopic ? 'var(--bsu-blue)' : 'white'} !important;">
                                ${isNewTopic ? 'New' : 'Existing'}
                            </span>
                        </td>
                        <td style="padding: 1.5rem 1rem; text-align: center; vertical-align: top;">
                            ${confidenceIcon}
                        </td>
                    </tr>
                `;
            });
        } else {
            html += `
                <tr>
                    <td colspan="5" style="padding: 2rem; text-align: center;" class="text-muted">
                        <i class="bi bi-question-circle me-2"></i>No topic mappings available
                    </td>
                </tr>
            `;
        }
        
        html += `
                        </tbody>
                    </table>
                </div>
            </div>
        `;
        
        reviewContent.innerHTML = html;
        
        // Control footer skip button visibility
        const footerSkipBtn = document.getElementById('skipNewTopicsFooterBtn');
        if (footerSkipBtn) {
            if (hasNewTopics && newTopics.length > 0) {
                footerSkipBtn.style.display = 'inline-block';
                console.log('✅ Footer skip button shown - New topics detected');
            } else {
                footerSkipBtn.style.display = 'none';
                console.log('ℹ️ Footer skip button hidden - No new topics');
            }
        }
        
        topicReviewModal.show();
    }
    
    /**
     * Populates extracted questions with topic assignments
     * @param {Object} topicMappingOverride - Optional override for topic mappings
     */
    function populateQuestionsWithTopics(topicMappingOverride) {
        console.log('[Populate] Starting question population');
        console.log('[Populate] Total questions to process:', window.extractedQuestionsData.length);
        
        // Clear existing questions
        questionsContainer.innerHTML = '';
        window.questionCounter = 0;
        
        const topicMapping = topicMappingOverride || (window.topicIdentificationData ? window.topicIdentificationData.questionTopicMapping : null);
        console.log('[Populate] Topic mapping available:', topicMapping ? topicMapping.length : 0);
        
        // Process each extracted question
        window.extractedQuestionsData.forEach((q, originalIdx) => {
            // Skip empty questions
            let cleanQuestion = q.question ? q.question.replace(/^\s*\d+[\.\)]\s*/, '').trim() : '';
            let a = q.A || q.a || (q.choices ? q.choices.A || q.choices.a : '') || '';
            let b = q.B || q.b || (q.choices ? q.choices.B || q.choices.b : '') || '';
            let c = q.C || q.c || (q.choices ? q.choices.C || q.choices.c : '') || '';
            let d = q.D || q.d || (q.choices ? q.choices.D || q.choices.d : '') || '';
            
            const isQuestionEmpty = !cleanQuestion || cleanQuestion.trim() === '';
            const isChoicesEmpty = (!a || a.trim() === '') && (!b || b.trim() === '') && (!c || c.trim() === '') && (!d || d.trim() === '');
            
            if (isQuestionEmpty && isChoicesEmpty) {
                console.log(`⏭️ Skipping Question ${originalIdx + 1} - Empty question and choices`);
                return;
            }
            
            // Clone template
            const template = questionTemplate.content.cloneNode(true);
            const newQuestionBlock = template.querySelector('.question-block');
            
            // Set question number and data
            newQuestionBlock.querySelector('.question-number').textContent = window.questionCounter + 1;
            
            // Update input names
            const inputs = newQuestionBlock.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                if (input.name) {
                    input.name = input.name.replace(/\[\d+\]/, `[${window.questionCounter}]`);
                }
            });
            
            // Set radio names
            const radioInputs = newQuestionBlock.querySelectorAll('input[type="radio"]');
            radioInputs.forEach(radio => {
                radio.name = `questions[${window.questionCounter}][correct_ans]`;
            });
            
            // Populate question data
            newQuestionBlock.querySelector('.question-text').value = cleanQuestion;
            newQuestionBlock.querySelector('.choice-a').value = a;
            newQuestionBlock.querySelector('.choice-b').value = b;
            newQuestionBlock.querySelector('.choice-c').value = c;
            newQuestionBlock.querySelector('.choice-d').value = d;
            
            // Set correct answer
            const correctAns = (q.correct_answer || q.answer || '').toLowerCase();
            if (correctAns && ['a', 'b', 'c', 'd'].includes(correctAns)) {
                const correctRadio = newQuestionBlock.querySelector(`input[value="${correctAns}"]`);
                if (correctRadio) {
                    correctRadio.checked = true;
                    console.log(`✅ Set correct answer for Question ${window.questionCounter + 1}: ${correctAns.toUpperCase()}`);
                }
            }
            
            // Set points
            const pointsInput = newQuestionBlock.querySelector('.question-points');
            if (pointsInput) {
                pointsInput.value = '1.0';
            }
            
            // Assign topic if available
            if (topicMapping) {
                const topicAssignment = topicMapping.find(t => t.questionIndex === originalIdx);
                if (topicAssignment && topicAssignment.topicId) {
                    const topicSelect = newQuestionBlock.querySelector('.question-topic');
                    if (topicSelect) {
                        topicSelect.value = topicAssignment.topicId;
                        console.log(`🎯 TOPIC ASSIGNMENT - Question ${window.questionCounter + 1} (Original Index ${originalIdx + 1}):`);
                        console.log(`   Displayed Position: ${window.questionCounter + 1}`);
                        console.log(`   Original Array Index: ${originalIdx}`);
                        console.log(`   Topic ID: ${topicAssignment.topicId}`);
                        console.log(`   Topic Name: ${topicAssignment.topicName}`);
                        console.log('   ─────────────────────────────────────');
                    } else {
                        console.warn(`⚠️ No topic assigned to Question ${window.questionCounter + 1} (Original Index ${originalIdx + 1}) - Missing topic mapping or ID`);
                    }
                } else {
                    console.warn(`⚠️ No topic mapping found for Question ${window.questionCounter + 1} (Original Index ${originalIdx + 1})`);
                }
            }
            
            // Add remove button listener
            const removeBtn = newQuestionBlock.querySelector('.remove-question');
            removeBtn.addEventListener('click', function() {
                if (typeof QuestionManager !== 'undefined') {
                    QuestionManager.removeQuestion(newQuestionBlock);
                }
            });
            
            // Append to container
            questionsContainer.appendChild(newQuestionBlock);
            window.questionCounter++;
        });
        
        // Update pagination
        if (typeof Pagination !== 'undefined') {
            Pagination.goToPage(1);
            Pagination.update();
        }
        
        console.log(`✅ POPULATION COMPLETE: ${window.questionCounter} questions created from ${window.extractedQuestionsData.length} total extracted`);
        
        Swal.fire({
            icon: 'success',
            title: 'Questions Populated!',
            html: `Successfully populated <strong>${window.questionCounter}</strong> question${window.questionCounter !== 1 ? 's' : ''} with AI-identified topics.`,
            timer: 3000,
            showConfirmButton: false
        });
    }
    
    /**
     * Populates extracted questions without topic assignments
     */
    function populateQuestionsWithoutTopics() {
        console.log('[Populate] Starting question population WITHOUT topics');
        
        // Clear existing questions
        questionsContainer.innerHTML = '';
        window.questionCounter = 0;
        
        // Process each extracted question
        window.extractedQuestionsData.forEach((q, originalIdx) => {
            // Skip empty questions
            let cleanQuestion = q.question ? q.question.replace(/^\s*\d+[\.\)]\s*/, '').trim() : '';
            let a = q.A || q.a || (q.choices ? q.choices.A || q.choices.a : '') || '';
            let b = q.B || q.b || (q.choices ? q.choices.B || q.choices.b : '') || '';
            let c = q.C || q.c || (q.choices ? q.choices.C || q.choices.c : '') || '';
            let d = q.D || q.d || (q.choices ? q.choices.D || q.choices.d : '') || '';
            
            const isQuestionEmpty = !cleanQuestion || cleanQuestion.trim() === '';
            const isChoicesEmpty = (!a || a.trim() === '') && (!b || b.trim() === '') && (!c || c.trim() === '') && (!d || d.trim() === '');
            
            if (isQuestionEmpty && isChoicesEmpty) {
                return;
            }
            
            // Clone template
            const template = questionTemplate.content.cloneNode(true);
            const newQuestionBlock = template.querySelector('.question-block');
            
            // Set question number
            newQuestionBlock.querySelector('.question-number').textContent = window.questionCounter + 1;
            
            // Update input names
            const inputs = newQuestionBlock.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                if (input.name) {
                    input.name = input.name.replace(/\[\d+\]/, `[${window.questionCounter}]`);
                }
            });
            
            // Set radio names
            const radioInputs = newQuestionBlock.querySelectorAll('input[type="radio"]');
            radioInputs.forEach(radio => {
                radio.name = `questions[${window.questionCounter}][correct_ans]`;
            });
            
            // Populate question data
            newQuestionBlock.querySelector('.question-text').value = cleanQuestion;
            newQuestionBlock.querySelector('.choice-a').value = a;
            newQuestionBlock.querySelector('.choice-b').value = b;
            newQuestionBlock.querySelector('.choice-c').value = c;
            newQuestionBlock.querySelector('.choice-d').value = d;
            
            // Set correct answer
            const correctAns = (q.correct_answer || q.answer || '').toLowerCase();
            if (correctAns && ['a', 'b', 'c', 'd'].includes(correctAns)) {
                const correctRadio = newQuestionBlock.querySelector(`input[value="${correctAns}"]`);
                if (correctRadio) correctRadio.checked = true;
            }
            
            // Set points
            const pointsInput = newQuestionBlock.querySelector('.question-points');
            if (pointsInput) {
                pointsInput.value = '1.0';
            }
            
            // NOTE: Deliberately NOT setting topic - user will select manually
            
            // Add remove button listener
            const removeBtn = newQuestionBlock.querySelector('.remove-question');
            removeBtn.addEventListener('click', function() {
                if (typeof QuestionManager !== 'undefined') {
                    QuestionManager.removeQuestion(newQuestionBlock);
                }
            });
            
            // Append to container
            questionsContainer.appendChild(newQuestionBlock);
            window.questionCounter++;
        });
        
        // Update pagination
        if (typeof Pagination !== 'undefined') {
            Pagination.goToPage(1);
            Pagination.update();
        }
        
        console.log(`✅ POPULATION COMPLETE: ${window.questionCounter} questions created from ${window.extractedQuestionsData.length} total extracted (WITHOUT topics)`);
        
        Swal.fire({
            icon: 'success',
            title: 'Questions Populated!',
            html: `Successfully populated <strong>${window.questionCounter}</strong> question${window.questionCounter !== 1 ? 's' : ''} for manual topic assignment.`,
            timer: 3000,
            showConfirmButton: false
        });
    }
    
    // Expose public API
    window.TopicIdentifier = {
        init: init,
        showReviewModal: showTopicReviewModal,
        populateQuestionsWithTopics: populateQuestionsWithTopics,
        populateQuestionsWithoutTopics: populateQuestionsWithoutTopics
    };
    
    console.log('[TopicIdentifier] Module loaded');
})();
