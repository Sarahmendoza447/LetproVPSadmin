/**
 * Dropdown Module
 * Handles visible to classes dropdown population and selection
 * 
 * Dependencies: None
 */

(function() {
    'use strict';

    // =====================================================
    // INITIALIZATION
    // =====================================================
    
    /**
     * Initialize dropdown
     */
    function init() {
        populateVisibleToDropdown();
    }

    // =====================================================
    // DROPDOWN POPULATION: Visible To Classes
    // =====================================================
    
    /**
     * Populate visible to dropdown with class list
     */
    function populateVisibleToDropdown() {
        const dropdownMenu = document.getElementById('visibleToDropdownMenu');
        const hiddenInput = document.getElementById('visibleToHidden');
        
        if (!dropdownMenu || !hiddenInput) return;
        
        // Get courseid and specializationid from URL
        const urlParams = new URLSearchParams(window.location.search);
        const courseid = urlParams.get('courseid') || '';
        const specializationid = urlParams.get('specializationid') || '';
        let groupid = urlParams.get('ucid') || '';
        
        // Check for hidden input as fallback
        const userCourseInput = document.querySelector('input[name="usercourseid"]');
        if (userCourseInput && userCourseInput.value) {
            groupid = userCourseInput.value;
        }
        
        if (!groupid && !courseid) {
            console.warn('No groupid or courseid found for class list fetch');
            return;
        }
        
        // Fetch class list from server - only include non-empty parameters
        let fetchUrl = 'get_classlist_by_usercourse.php?';
        const params = [];
        if (groupid) params.push(`groupid=${encodeURIComponent(groupid)}`);
        if (courseid) params.push(`courseid=${encodeURIComponent(courseid)}`);
        if (specializationid) params.push(`specializationid=${encodeURIComponent(specializationid)}`);
        fetchUrl += params.join('&');
        
        console.log('Fetching classes with URL:', fetchUrl);
        fetch(fetchUrl)
            .then(response => response.json())
            .then(data => {
                dropdownMenu.innerHTML = '';
                
                // Add 'All Classes' option
                const allLi = document.createElement('li');
                allLi.style.padding = '8px 16px';
                allLi.innerHTML = `<div class='d-flex justify-content-between align-items-center' style='width:100%'><span style='font-size:1rem;'>All Classes</span><input class='form-check-input ms-2' type='checkbox' value='all' id='visibleToAll' style='float:right;'></div>`;
                dropdownMenu.appendChild(allLi);
                
                // Add individual class options
                if (data.success && Array.isArray(data.classlist)) {
                    data.classlist.forEach(cls => {
                        const li = document.createElement('li');
                        li.style.padding = '8px 16px';
                        li.innerHTML = `<div class='d-flex justify-content-between align-items-center' style='width:100%'><span style='font-size:1rem;'>${cls.class_name}</span><input class='form-check-input ms-2' type='checkbox' value='${cls.classid}' id='visibleTo_${cls.classid}' style='float:right;'></div>`;
                        dropdownMenu.appendChild(li);
                    });
                }
                
                // Checkbox selection logic
                dropdownMenu.addEventListener('change', function(e) {
                    handleCheckboxChange(e, dropdownMenu, hiddenInput);
                });
            })
            .catch(error => {
                console.error('Error fetching class list:', error);
            });
    }

    /**
     * Handle checkbox change events
     */
    function handleCheckboxChange(e, dropdownMenu, hiddenInput) {
        const allCheckbox = document.getElementById('visibleToAll');
        const checkboxes = dropdownMenu.querySelectorAll('input[type="checkbox"]');
        let selected = [];
        
        if (e.target.value === 'all') {
            if (allCheckbox.checked) {
                // Uncheck all others and disable them
                checkboxes.forEach(cb => { 
                    if (cb.value !== 'all') { 
                        cb.checked = false; 
                        cb.disabled = true; 
                    } 
                });
                selected = ['all'];
            } else {
                // Enable all others
                checkboxes.forEach(cb => { 
                    if (cb.value !== 'all') cb.disabled = false; 
                });
                selected = [];
            }
        } else {
            // If any other is checked, uncheck 'All Classes'
            if (e.target.checked) {
                allCheckbox.checked = false;
                allCheckbox.disabled = false;
            }
            
            // Collect all checked items
            let anyChecked = false;
            checkboxes.forEach(cb => {
                if (cb.checked && cb.value !== 'all') {
                    selected.push(cb.value);
                    anyChecked = true;
                }
            });
            
            if (!anyChecked) {
                allCheckbox.checked = false;
                allCheckbox.disabled = false;
            }
        }
        
        // If 'All Classes' is checked, only that is selected
        if (allCheckbox.checked) {
            selected = ['all'];
        }
        
        hiddenInput.value = selected.join(',');
    }

    /**
     * Get selected class IDs
     */
    function getSelectedClasses() {
        const hiddenInput = document.getElementById('visibleToHidden');
        if (!hiddenInput) return [];
        
        const value = hiddenInput.value;
        return value ? value.split(',') : [];
    }

    /**
     * Set selected classes
     */
    function setSelectedClasses(classIds) {
        const hiddenInput = document.getElementById('visibleToHidden');
        if (!hiddenInput) return;
        
        hiddenInput.value = Array.isArray(classIds) ? classIds.join(',') : classIds;
        
        // Update checkboxes
        const dropdownMenu = document.getElementById('visibleToDropdownMenu');
        if (!dropdownMenu) return;
        
        const checkboxes = dropdownMenu.querySelectorAll('input[type="checkbox"]');
        checkboxes.forEach(cb => {
            if (classIds.includes(cb.value) || (classIds.includes('all') && cb.value === 'all')) {
                cb.checked = true;
            } else {
                cb.checked = false;
            }
        });
    }

    // =====================================================
    // PUBLIC API
    // =====================================================
    
    window.DropdownManager = {
        init: init,
        populate: populateVisibleToDropdown,
        getSelectedClasses: getSelectedClasses,
        setSelectedClasses: setSelectedClasses
    };

    // Auto-initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
