/**
 * Pagination Module
 * Handles pagination for question lists
 * 
 * Dependencies: None
 */

(function() {
    'use strict';

    // =====================================================
    // MODULE VARIABLES
    // =====================================================
    
    let questionsContainer = null;
    let questionsPerPage = 10;
    let currentPage = 1;
    let allQuestions = [];

    // =====================================================
    // INITIALIZATION
    // =====================================================
    
    /**
     * Initialize pagination
     * @param {HTMLElement} container - Questions container element
     * @param {number} perPage - Number of questions per page
     */
    function init(container, perPage = 10) {
        questionsContainer = container;
        questionsPerPage = perPage;
        currentPage = 1;
    }

    // =====================================================
    // PAGINATION FUNCTIONS
    // =====================================================
    
    /**
     * Updates pagination display and controls
     * Shows/hides pagination based on number of questions
     * Generates page buttons dynamically
     */
    function updatePagination() {
        if (!questionsContainer) return;
        
        allQuestions = Array.from(questionsContainer.querySelectorAll('.question-block'));
        const totalQuestions = allQuestions.length;
        const totalPages = Math.ceil(totalQuestions / questionsPerPage);
        
        const paginationContainer = document.getElementById('paginationContainer');
        if (!paginationContainer) return;
        
        // Show/hide pagination controls
        if (totalQuestions > questionsPerPage) {
            paginationContainer.style.display = 'block';
        } else {
            paginationContainer.style.display = 'none';
            allQuestions.forEach(q => q.style.display = 'block');
            return;
        }

        // Update pagination info text
        const totalQuestionsEl = document.getElementById('totalQuestions');
        const questionRangeEl = document.getElementById('questionRange');
        
        if (totalQuestionsEl) {
            totalQuestionsEl.textContent = totalQuestions;
        }
        
        if (questionRangeEl) {
            const startRange = (currentPage - 1) * questionsPerPage + 1;
            const endRange = Math.min(currentPage * questionsPerPage, totalQuestions);
            questionRangeEl.textContent = `${startRange}-${endRange}`;
        }

        // Generate page buttons
        const paginationButtons = document.getElementById('paginationButtons');
        if (!paginationButtons) return;
        
        paginationButtons.innerHTML = '';

        // Previous button
        const prevLi = createPreviousButton();
        paginationButtons.appendChild(prevLi);

        // Calculate visible page range with ellipsis
        const maxVisiblePages = 5;
        let startPage = 1;
        let endPage = totalPages;

        if (totalPages > maxVisiblePages) {
            if (currentPage <= 3) {
                endPage = maxVisiblePages;
            } else if (currentPage >= totalPages - 2) {
                startPage = totalPages - maxVisiblePages + 1;
            } else {
                startPage = currentPage - 2;
                endPage = currentPage + 2;
            }
        }

        // First page button (if not in range)
        if (startPage > 1) {
            const firstLi = createPageButton(1);
            paginationButtons.appendChild(firstLi);
            
            if (startPage > 2) {
                const ellipsisLi = createEllipsis();
                paginationButtons.appendChild(ellipsisLi);
            }
        }

        // Page number buttons
        for (let i = startPage; i <= endPage; i++) {
            const pageLi = createPageButton(i);
            paginationButtons.appendChild(pageLi);
        }

        // Last page button (if not in range)
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                const ellipsisLi = createEllipsis();
                paginationButtons.appendChild(ellipsisLi);
            }
            
            const lastLi = createPageButton(totalPages);
            paginationButtons.appendChild(lastLi);
        }

        // Next button
        const nextLi = createNextButton(totalPages);
        paginationButtons.appendChild(nextLi);

        // Show only questions for current page
        allQuestions.forEach((question, index) => {
            const questionPage = Math.floor(index / questionsPerPage) + 1;
            question.style.display = questionPage === currentPage ? 'block' : 'none';
        });
    }

    /**
     * Creates previous button
     */
    function createPreviousButton() {
        const prevLi = document.createElement('li');
        prevLi.className = 'page-item' + (currentPage === 1 ? ' disabled' : '');
        prevLi.innerHTML = `<a class="page-link" href="#" style="color: #03324a; border-color: #03324a; background: white;"${currentPage === 1 ? ' tabindex="-1"' : ''}>
            <i class="bi bi-chevron-left"></i>
        </a>`;
        
        if (currentPage > 1) {
            prevLi.querySelector('a').addEventListener('click', (e) => {
                e.preventDefault();
                currentPage--;
                updatePagination();
                scrollToContainer();
            });
        }
        
        return prevLi;
    }

    /**
     * Creates next button
     */
    function createNextButton(totalPages) {
        const nextLi = document.createElement('li');
        nextLi.className = 'page-item' + (currentPage === totalPages ? ' disabled' : '');
        nextLi.innerHTML = `<a class="page-link" href="#" style="color: #03324a; border-color: #03324a; background: white;"${currentPage === totalPages ? ' tabindex="-1"' : ''}>
            <i class="bi bi-chevron-right"></i>
        </a>`;
        
        if (currentPage < totalPages) {
            nextLi.querySelector('a').addEventListener('click', (e) => {
                e.preventDefault();
                currentPage++;
                updatePagination();
                scrollToContainer();
            });
        }
        
        return nextLi;
    }

    /**
     * Creates ellipsis element
     */
    function createEllipsis() {
        const ellipsisLi = document.createElement('li');
        ellipsisLi.className = 'page-item disabled';
        ellipsisLi.innerHTML = '<span class="page-link" style="border: none; background: transparent; color: #6c757d; font-weight: 600;">...</span>';
        return ellipsisLi;
    }

    /**
     * Creates a single page number button
     * @param {number} pageNum - Page number to create button for
     * @returns {HTMLElement} List item element with page button
     */
    function createPageButton(pageNum) {
        const pageLi = document.createElement('li');
        pageLi.className = 'page-item' + (pageNum === currentPage ? ' active' : '');
        
        const activeStyle = pageNum === currentPage 
            ? 'background: #03324a; border-color: #03324a; color: white;' 
            : 'color: #03324a; border-color: #03324a; background: white;';
        
        pageLi.innerHTML = `<a class="page-link" href="#" style="${activeStyle}">${pageNum}</a>`;
        
        if (pageNum !== currentPage) {
            pageLi.querySelector('a').addEventListener('click', (e) => {
                e.preventDefault();
                currentPage = pageNum;
                updatePagination();
                scrollToContainer();
            });
        }
        
        return pageLi;
    }

    /**
     * Scroll to questions container
     */
    function scrollToContainer() {
        if (questionsContainer) {
            questionsContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    /**
     * Navigate to specific page
     * @param {number} pageNum - Page number to navigate to
     */
    function goToPage(pageNum) {
        const totalPages = Math.ceil(allQuestions.length / questionsPerPage);
        if (pageNum >= 1 && pageNum <= totalPages) {
            currentPage = pageNum;
            updatePagination();
        }
    }

    /**
     * Get current page number
     */
    function getCurrentPage() {
        return currentPage;
    }

    /**
     * Set questions per page
     */
    function setQuestionsPerPage(num) {
        questionsPerPage = num;
        currentPage = 1;
        updatePagination();
    }

    // =====================================================
    // PUBLIC API
    // =====================================================
    
    window.Pagination = {
        init: init,
        update: updatePagination,
        goToPage: goToPage,
        getCurrentPage: getCurrentPage,
        setQuestionsPerPage: setQuestionsPerPage
    };

})();
