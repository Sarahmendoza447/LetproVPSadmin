<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../../process_login.php');
        exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Import Handwritten Questions (ICR) - LET-PRO</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        /* Sidebar Styles (copied from Question Bank) */
        .sidebar {
            background: transparent;
            color: #fff;
            min-height: 100vh;
            width: 250px;
            padding: 0;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .sidebar-upper {
            background: #fff;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-bottom: 0;
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
            box-shadow: none;
        }
        .sidebar-lower {
            background: var(--primary-color, #03324a);
            width: 100%;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            border-top-left-radius: 0;
            border-top-right-radius: 0;
            min-height: 0;
            position: relative;
            padding-top: 32px;
            padding-bottom: 24px;
        }
        .logo {
            margin-top: 32px;
            margin-bottom: 18px;
            text-align: center;
        }
        .logo img {
            width: 150px;
            margin-bottom: 0.2rem;
        }
        .profile-section {
            display: flex;
            flex-direction: row;
            align-items: center;
            width: 100%;
            padding: 0 32px;
            margin-bottom: 8px;
            margin-top: 0;
        }
        .profile-pic {
            min-width: 35px;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            border: none;
        }
        .profile-pic i {
            font-size: 18px;
            color: var(--primary-color, #03324a);
        }
        .profile-name {
            text-align: left;
            width: 100%;
            font-size: 1.08rem;
            color: #fff;
            font-weight: normal;
            letter-spacing: 0.2px;
            flex: 1 1 auto;
            margin: 0;
            padding: 0;
            display: block;
        }
        .nav-divider {
            width: 80%;
            height: 1px;
            background: #e5e5e5;
            margin: 5px auto;
            border-radius: 2px;
        }
        .nav {
            width: 100%;
            flex: 1 1 auto;
            margin-top: 18px;
        }
        .nav-link {
            color: #fff;
            font-size: 1.1rem;
            padding: 12px 32px;
            border-radius: 30px;
            margin: 0 0 8px 0;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: background 0.2s, color 0.2s;
            width: 85%;
            margin-left: auto;
            margin-right: auto;
            text-decoration: none !important;
        }
        .nav-link.active, 
        .nav-link:hover {
            background: var(--secondary-color, #7c929f);
            color: #fff;
            border-radius: 30px;
        }
        .nav-link .bi {
            font-size: 1rem;
        }
        .logout {
            width: 100%;
            padding: 24px 32px;
            border-top: none;
            color: #fff;
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            margin-bottom: 10px;
            justify-content: center;
            text-align: center;
            text-decoration: none;
        }
        .logout:hover {
            color: var(--accent-color, #b36a2e);
        }
        /* Main Content Styles */
        .main-content {
            margin-left: 250px;
            margin-top: 10px;
            padding: 40px 20px 0 20px;
            background: #f7f9fb;
            min-height: 100vh;
        }
        .import-container {
            max-width: 1200px;
            width: 100%;
            margin: 40px auto 0 auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.07);
            padding: 32px 28px;
        }
        .import-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #b36a2e;
            margin-bottom: 18px;
            text-align: center;
        }
        .import-desc {
            color: #555;
            font-size: 1rem;
            margin-bottom: 24px;
            text-align: center;
        }
        /* ICR section styles */
        .icr-section {
            margin-top: 0;
            background: #f8fafc;
            border: 1.5px dashed #b36a2e;
            border-radius: 10px;
            padding: 24px 18px;
            text-align: center;
        }
        .icr-section .icr-title {
            font-size: 1.15rem;
            font-weight: 500;
            color: #b36a2e;
            margin-bottom: 10px;
        }
        .icr-section .icr-desc {
            color: #555;
            font-size: 0.98rem;
            margin-bottom: 18px;
        }
        .icr-section .icr-btn {
            margin-bottom: 10px;
        }
        .icr-section .icr-preview {
            margin-top: 10px;
        }
        @media (max-width: 991.98px) {
            .sidebar {
                width: 70px;
                min-width: 70px;
                padding: 0;
            }
            .sidebar-upper, 
            .sidebar-lower {
                border-radius: 0;
                box-shadow: none;
            }
            .sidebar .profile-section,
            .sidebar .divider {
                display: none;
            }
            .sidebar .logo img,
            .sidebar .nav-section-title,
            .sidebar .logout span {
                display: none;
            }
            .sidebar .nav-link {
                justify-content: center;
                padding: 18px 0;
                border-radius: 30px;
                font-size: 1.3rem;
            }
            .main-content {
                margin-left: 70px;
                padding: 24px 4px 0 4px;
            }
        }
        @media (max-width: 767.98px) {
            .sidebar {
                display: none;
            }
            .main-content {
                margin-left: 0;
                padding: 10px 2px 0 2px;
            }
        }
        .modal-lg {
            max-width: 800px;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-upper">
            <div class="logo">
                <img src="../../../assets/images/letpro.png" alt="LET PRO Logo">
            </div>
        </div>
        <div class="sidebar-lower">
            <div class="profile-section">
                <div class="profile-pic">
                    <i class="bi bi-person"></i>
                </div>
                <div class="profile-name">
                    <?php 
                    // Fetch admin name from database
                    require_once '../../../db_connect.php';
                    if ($conn && isset($_SESSION['admin_id'])) {
                        $adminQuery = "SELECT CONCAT(firstname, ' ', lastname) as admin_name FROM admin WHERE adminid = ?";
                        $adminStmt = $conn->prepare($adminQuery);
                        $adminStmt->bind_param("i", $_SESSION['admin_id']);
                        $adminStmt->execute();
                        $adminResult = $adminStmt->get_result();
                        if ($adminRow = $adminResult->fetch_assoc()) {
                            echo htmlspecialchars($adminRow['admin_name']);
                        }
                        $adminStmt->close();
                    }
                    ?>
                </div>
            </div>
            <div class="nav-divider"></div>
            <div class="nav flex-column w-100">
                <a class="nav-link" href="../../Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="../../Accounts.php"><i class="bi bi-people"></i> Accounts</a>
                <a class="nav-link" href="../../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="../../Admin_Exams.php"><i class="bi bi-file-text"></i> Exams</a>
                <a class="nav-link active" href="../../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="../../StudentList.php"><i class="bi bi-list-check"></i> Student List</a>
                <a class="nav-link" href="../../Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <a class="nav-link" href="../../Admin_FAQ.php"><i class="bi bi-gear"></i> Settings</a>
            </div>
            <div class="nav-divider" style="margin-top:20px;"></div>
            <a class="logout mt-auto" href="../../process_login.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    <div class="main-content">
        <div class="import-container">
            <div class="import-title"><i class="bi bi-pen"></i> Import PDF Questions (ICR)</div>
            
            <!-- UserCourse Dropdown -->
            <div class="mb-3" id="userCourseDropdownContainer">
                <label class="form-label fw-bold">Select Program / Specialization / Course</label>
                <select class="form-select" id="userCourseDropdown" name="usercourseid">
                    <option value="">Loading...</option>
                </select>
            </div>
            <div class="icr-section">
                <form id="icrForm" action="icr_import_handler.php" method="POST" enctype="multipart/form-data">
                    <input type="file" name="icrPdfFile" id="icrPdfFile" accept="application/pdf,.docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" style="display:none;" required>
                    <button type="button" class="btn btn-outline-warning icr-btn" id="icrSelectBtn">
                        <i class="bi bi-file-earmark-arrow-up"></i> Select PDF or DOCX for ICR
                    </button>
                    <span id="icrFileName" class="icr-preview text-warning" style="display:none;"></span>
                    <button type="submit" class="btn btn-warning icr-btn" id="icrSubmitBtn" style="display:none;">
                        <i class="bi bi-search"></i> Start ICR Import
                    </button>
                    <div id="icrLoading" class="mt-2" style="display:none;">
                        <div class="spinner-border text-warning" role="status"></div>
                        <span class="ms-2">Processing file (handwriting), please wait...</span>
                    </div>
                </form>
                <div id="icrQuestionsUI" class="mt-4"></div>
            </div>
            <div class="mt-3 text-center">
                <a href="../../Admin_QuestionBank.php" class="btn btn-link">Back to Question Bank</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // ICR UI logic only
        // --- UserCourse Dropdown Logic ---
        const userCourseDropdown = document.getElementById('userCourseDropdown');
        async function fetchUserCourses() {
            // Get facultyid from PHP session (embedded)
            // Admin sees all courses (no facultyid needed)
            try {
                const resp = await fetch(`../get_usercourses.php`);
                if (!resp.ok) return [];
                const data = await resp.json();
                return Array.isArray(data.usercourses) ? data.usercourses : [];
            } catch {
                return [];
            }
        }
        async function populateUserCourseDropdown() {
            userCourseDropdown.innerHTML = '<option value="">Loading...</option>';
            const usercourses = await fetchUserCourses();
            if (!usercourses.length) {
                userCourseDropdown.innerHTML = '<option value="">No courses found</option>';
                return;
            }
            userCourseDropdown.innerHTML = '<option value="">Select Program / Specialization / Course</option>';
            usercourses.forEach(uc => {
                // Concatenate Program, Course, Specialization
                const label = `${uc.program_name} - ${uc.course_name} - ${uc.specialization_name}`;
                userCourseDropdown.innerHTML += `<option value="${uc.usercourseid}">${label}</option>`;
            });
        }
        populateUserCourseDropdown();
        const icrSelectBtn = document.getElementById('icrSelectBtn');
        const icrPdfFile = document.getElementById('icrPdfFile');
        const icrFileName = document.getElementById('icrFileName');
        const icrSubmitBtn = document.getElementById('icrSubmitBtn');
        const icrForm = document.getElementById('icrForm');
        const icrLoading = document.getElementById('icrLoading');

        icrSelectBtn.addEventListener('click', function(e) {
            e.preventDefault();
            icrPdfFile.click();
        });

        icrPdfFile.addEventListener('change', function() {
            if (icrPdfFile.files.length) {
                icrFileName.textContent = "Selected: " + icrPdfFile.files[0].name;
                icrFileName.style.display = "block";
                icrSubmitBtn.style.display = "inline-block";
            } else {
                icrFileName.style.display = "none";
                icrSubmitBtn.style.display = "none";
            }
        });

        icrForm.addEventListener('submit', function(e) {
            e.preventDefault();
            icrLoading.style.display = "block";
            icrSubmitBtn.disabled = true;

            // Use the correct field name for save_pdf_questions.php
            const formData = new FormData();
            if (icrPdfFile.files.length) {
                formData.append('pdf_file', icrPdfFile.files[0]);
            } else {
                alert('Please select a PDF or DOCX file.');
                icrLoading.style.display = "none";
                icrSubmitBtn.disabled = false;
                return;
            }

            fetch('icr_backend/save_pdf_questions.php', {
                method: 'POST',
                body: formData
            })
            .then(async resp => {
                if (!resp.ok) {
                    throw new Error("Server error: " + resp.status);
                }
                const text = await resp.text();
                try {
                    return JSON.parse(text);
                } catch (err) {
                    console.error("Raw response from save_pdf_questions.php:", text);
                    throw new Error("Invalid JSON response from server. See console for details.");
                }
            })
            .then(data => {
                icrLoading.style.display = "none";
                icrSubmitBtn.disabled = false;

                if (!data.success) {
                    alert(data.error || "ICR import failed or no questions found.");
                    return;
                }

                // Display extracted questions
                if (Array.isArray(data.questions) && data.questions.length > 0) {
                    showExtractedQuestionsModal(data.questions);
                } else {
                    alert("No questions extracted.");
                }
            })
            .catch((err) => {
                icrLoading.style.display = "none";
                icrSubmitBtn.disabled = false;
                alert("An error occurred during ICR import. " + (err && err.message ? err.message : ""));
            });
        });

        // Add a function to fetch topics from the backend
        async function fetchTopics() {
            try {
                const resp = await fetch('../../api/get_topics.php'); // fixed path
                if (!resp.ok) return [];
                const data = await resp.json();
                return Array.isArray(data.topics) ? data.topics : [];
            } catch {
                return [];
            }
        }

        // Only display in main UI
        async function showExtractedQuestionsModal(questions) {
            const mainUI = document.getElementById('icrQuestionsUI');
            const topics = await fetchTopics();
            // Helper to strip leading number/letter from question/choice
            function cleanText(text) {
                if (!text) return '';
                // Remove '1. ', '2. ', etc. and 'a) ', 'b) ', etc. at start
                return text.replace(/^\s*\d+\s*[\.|\)]\s*/i, '').replace(/^\s*[a-dA-D][\.|\)]\s*/i, '');
            }
            if (!questions.length) {
                mainUI.innerHTML = "<div class='alert alert-warning'>No questions extracted.</div>";
            } else {
                let html = '<form id="icrQuestionsForm"><div class="row">';
                questions.forEach((q, idx) => {
                    const cleanedQuestion = cleanText(q.question || q.question_text || '');
                    if (!cleanedQuestion) return;
                    html += `<div class="col-12 mb-4">
                        <div class="card shadow-lg" style="border-radius:18px;">
                            <div class="card-body p-4">
                                <input type="text" class="form-control mb-2 fw-bold" name="question_${idx}" value="${cleanedQuestion}" placeholder="Question text">
                                <div class="ms-3 mb-3">`;
                    ['A','B','C','D'].forEach(letter => {
                        if (q.choices && q.choices[letter]) {
                            const cleanedChoice = cleanText(q.choices[letter]);
                            if (cleanedChoice) {
                                html += `<div class="mb-2">
                                    <span class="fw-bold me-2">${letter}.</span>
                                    <input type="text" class="form-control d-inline-block w-75 mb-1" name="choice_${idx}_${letter}" value="${cleanedChoice}" placeholder="Choice ${letter}">
                                    <input type="file" class="form-control d-inline-block w-75 mt-1" name="choice_img_${idx}_${letter}" accept="image/*">
                                </div>`;
                            }
                        }
                    });
                    html += `</div><div class="row">`;
                    // Tags input
                    html += `<div class="col-md-4 mb-2">
                        <label class="form-label">Tags</label>
                        <input type="text" class="form-control" name="tags_${idx}" value="${q.tags || ''}" placeholder="e.g. math, algebra">
                    </div>`;
                    // Topic select
                    html += `<div class="col-md-4 mb-2">
                        <label class="form-label">Topic</label>
                        <select class="form-select" name="topic_${idx}">
                            <option value="">Select topic</option>`;
                    topics.forEach(t => {
                        // Use topicid as value, topic_name as display
                        if (typeof t === 'object' && t.topicid && t.topic_name) {
                            html += `<option value="${t.topicid}"${q.topic == t.topicid ? ' selected' : ''}>${t.topic_name}</option>`;
                        }
                    });
                    html += `</select>
                    </div>`;
                    // Correct answer select
                    html += `<div class="col-md-4 mb-2">
                        <label class="form-label">Correct Answer</label>
                        <select class="form-select" name="correct_${idx}">
                            <option value="">Select</option>
                            <option value="A"${q.correct_ans === 'A' ? ' selected' : ''}>A</option>
                            <option value="B"${q.correct_ans === 'B' ? ' selected' : ''}>B</option>
                            <option value="C"${q.correct_ans === 'C' ? ' selected' : ''}>C</option>
                            <option value="D"${q.correct_ans === 'D' ? ' selected' : ''}>D</option>
                        </select>
                    </div>`;
                    // Add question image input
                    html += `<div class="mb-3">
                        <label class="form-label">Question Image (optional)</label>
                        <input type="file" class="form-control" name="question_img_${idx}" accept="image/*">
                    </div>`;
                    html += `</div></div></div></div>`;
                });
                html += '</div>';
                // Add Save Questions button
                html += `<div class="text-center mt-4"><button type="button" class="btn btn-success" id="saveQuestionsBtn"><i class="bi bi-save"></i> Save Questions</button></div>`;
                html += '</form>';
                mainUI.innerHTML = html;

                // Add event listener for Save Questions button
                const saveBtn = document.getElementById('saveQuestionsBtn');
                if (saveBtn) {
                    saveBtn.addEventListener('click', async function() {
                        const form = document.getElementById('icrQuestionsForm');
                        const formData = new FormData(form);
                        // Add question count for backend (count only visible question cards)
                        const questionCount = document.querySelectorAll('.card').length;
                        formData.append('question_count', questionCount);
                        // Add selected usercourseid
                        const selectedUserCourseId = userCourseDropdown.value;
                        formData.append('usercourseid', selectedUserCourseId);
                        // Debug: log topic and correct answer for each question
                        for (let i = 0; i < questionCount; i++) {
                            const topic = formData.get(`topic_${i}`);
                            const correct = formData.get(`correct_${i}`);
                            console.log(`Question ${i}: topic=`, topic, 'correct=', correct);
                        }
                        // Prepare data for backend
                        let questions = [];
                        for (let i = 0; i < questionCount; i++) {
                            questions.push({
                                question: formData.get(`question_${i}`) || '',
                                question_img: formData.get(`question_img_${i}`),
                                a: formData.get(`choice_${i}_A`) || '',
                                a_img: formData.get(`choice_img_${i}_A`),
                                b: formData.get(`choice_${i}_B`) || '',
                                b_img: formData.get(`choice_img_${i}_B`),
                                c: formData.get(`choice_${i}_C`) || '',
                                c_img: formData.get(`choice_img_${i}_C`),
                                d: formData.get(`choice_${i}_D`) || '',
                                d_img: formData.get(`choice_img_${i}_D`),
                                tags: formData.get(`tags_${i}`) || '',
                                topicid: formData.get(`topic_${i}`) || '',
                                correct_ans: formData.get(`correct_${i}`) || '',
                            });
                        }
                        // Validate mandatory fields
                        let missingFields = false;
                        for (let i = 0; i < questions.length; i++) {
                            if (!questions[i].topicid || !questions[i].correct_ans) {
                                missingFields = true;
                                break;
                            }
                        }
                        if (!selectedUserCourseId) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Missing Required Fields',
                                text: 'Please select a Program / Specialization / Course.'
                            });
                            return;
                        }
                        if (missingFields) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Missing Required Fields',
                                text: 'Topic and Correct Answer are required for every question.'
                            });
                            return;
                        }
                        // Build FormData for backend
                        const backendFormData = new FormData();
                        backendFormData.append('question_count', questions.length);
                        backendFormData.append('usercourseid', selectedUserCourseId);
                        questions.forEach((q, i) => {
                            backendFormData.append(`question_${i}`, q.question);
                            if (q.question_img instanceof File) backendFormData.append(`question_img_${i}`, q.question_img);
                            backendFormData.append(`choice_${i}_A`, q.a);
                            if (q.a_img instanceof File) backendFormData.append(`choice_img_${i}_A`, q.a_img);
                            backendFormData.append(`choice_${i}_B`, q.b);
                            if (q.b_img instanceof File) backendFormData.append(`choice_img_${i}_B`, q.b_img);
                            backendFormData.append(`choice_${i}_C`, q.c);
                            if (q.c_img instanceof File) backendFormData.append(`choice_img_${i}_C`, q.c_img);
                            backendFormData.append(`choice_${i}_D`, q.d);
                            if (q.d_img instanceof File) backendFormData.append(`choice_img_${i}_D`, q.d_img);
                            backendFormData.append(`tags_${i}`, q.tags);
                            backendFormData.append(`topic_${i}`, q.topicid);
                            backendFormData.append(`correct_${i}`, q.correct_ans);
                        });
                        // Send to backend for saving
                        try {
                            const resp = await fetch('save_imported_questions.php', {
                                method: 'POST',
                                body: backendFormData
                            });
                            const text = await resp.text();
                            let result;
                            try {
                                result = JSON.parse(text);
                                console.log('Returned JSON from save_imported_questions.php:', result);
                            } catch (err) {
                                console.error('Raw response from save_imported_questions.php:', text);
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Server Error',
                                    text: 'Invalid JSON response from server. See console for details.'
                                });
                                return;
                            }
                            if (result.success && Array.isArray(result.results)) {
                                let successCount = 0;
                                let errorMessages = [];
                                let duplicateIndexes = [];
                                result.results.forEach((qres, idx) => {
                                    if (qres.success) {
                                        successCount++;
                                    } else if (qres.duplicate) {
                                        duplicateIndexes.push(idx);
                                        errorMessages.push(`Question ${idx + 1}: ${qres.message || 'Duplicate question.'}`);
                                    } else {
                                        errorMessages.push(`Question ${idx + 1}: ${qres.error || 'Unknown error'}`);
                                    }
                                });
                                if (duplicateIndexes.length > 0) {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: 'Duplicate Questions Found',
                                        html: `<b>${errorMessages.length} duplicate(s) detected.</b><br><br><b>Details:</b><br>` + errorMessages.join('<br>') + '<br><br>Do you want to skip duplicates and proceed with saving the rest?',
                                        showCancelButton: true,
                                        confirmButtonText: 'Skip Duplicates & Proceed',
                                        cancelButtonText: 'Cancel'
                                    }).then((resultSwal) => {
                                        if (resultSwal.isConfirmed) {
                                            // Optionally, you can re-submit only non-duplicate questions here
                                            Swal.fire({
                                                icon: 'success',
                                                title: 'Saved',
                                                text: `${successCount} questions saved. Duplicates were skipped.`
                                            });
                                        }
                                    });
                                } else if (errorMessages.length === 0) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Success',
                                        text: `All ${successCount} questions saved successfully!`
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: 'Partial Success',
                                        html: `<b>${successCount} questions saved.</b><br><br><b>Errors:</b><br>` + errorMessages.join('<br>'),
                                    });
                                }
                            } else if (result.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success',
                                    text: 'Questions saved successfully!'
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Save Failed',
                                    text: result.message || 'Unknown error'
                                });
                            }
                        } catch (err) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: err && err.message ? err.message : 'Error saving questions.'
                            });
                        }
                    });
                }
            }
        }
    </script>
</body>
</html>
