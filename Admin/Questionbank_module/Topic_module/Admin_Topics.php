<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../../process_login.php');
        exit();
    }
    
    // Import database connection - updated path to match project structure
    require_once '../../../db_connect.php';
    
    // Get the admin ID
    $adminId = $_SESSION['admin_id'];
    
    // Get admin information
    $adminInfo = [];
    try {
        $stmt = $conn->prepare("SELECT fname, mi, lname FROM admin WHERE adminid = ?");
        $stmt->bind_param("i", $adminId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $adminInfo = $result->fetch_assoc();
        }
        $stmt->close();
    } catch (Exception $e) {
        // Handle error silently
    }
    
    // Fetch topics from topic table
    $topics = [];
    
    // Fetch all user courses (admin sees all)
    $userCourses = [];
    
    if ($conn) {
        // Get all usercourseid's (no faculty filtering for admin)
        $userCourseIds = [];
        $userCourseQuery = "SELECT usercourseid FROM user_course";
        $userCourseStmt = $conn->prepare($userCourseQuery);
        $userCourseStmt->execute();
        $userCourseResult = $userCourseStmt->get_result();
        
        if ($userCourseResult) {
            while ($row = $userCourseResult->fetch_assoc()) {
                $userCourseIds[] = $row['usercourseid'];
            }
            $userCourseStmt->close();
        }
        
        // Query to get topics associated with faculty's courses
        if (!empty($userCourseIds)) {
            $placeholders = str_repeat('?,', count($userCourseIds) - 1) . '?';
            $query = "SELECT DISTINCT t.*, uc.usercourseid, c.course_name, p.program_name, s.specialization_name 
                      FROM topic t 
                      LEFT JOIN user_course uc ON t.usercourseid = uc.usercourseid 
                      LEFT JOIN course c ON uc.courseid = c.courseid 
                      LEFT JOIN specialization s ON uc.specializationid = s.specializationid 
                      LEFT JOIN program p ON s.programid = p.programid 
                      WHERE t.usercourseid IN ($placeholders) OR t.usercourseid IS NULL 
                      ORDER BY t.topic_name ASC";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param(str_repeat('i', count($userCourseIds)), ...$userCourseIds);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $topics[] = $row;
                }
                $stmt->close();
            }
        } else {
            // If faculty has no courses, only get topics with no usercourseid (general topics)
            $query = "SELECT * FROM topic WHERE usercourseid IS NULL ORDER BY topic_name ASC";
            $result = $conn->query($query);
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $topics[] = $row;
                }
            }
        }
        
        // Get all courses - admin can see everything
        $courseQuery = "SELECT uc.usercourseid, c.course_name, s.specializationid, s.specialization_name, 
                      p.programid, p.program_name
                      FROM user_course uc
                      JOIN course c ON uc.courseid = c.courseid
                      LEFT JOIN specialization s ON uc.specializationid = s.specializationid
                      LEFT JOIN program p ON s.programid = p.programid
                      ORDER BY c.course_name ASC, p.program_name ASC, s.specialization_name ASC";
        
        $courseStmt = $conn->prepare($courseQuery);
        $courseStmt->execute();
        $courseResult = $courseStmt->get_result();
        
        if ($courseResult) {
            while ($row = $courseResult->fetch_assoc()) {
                $userCourses[] = $row;
            }
            $courseStmt->close();
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Topics - LET-PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="Admin_Topics.css">
    <link rel="stylesheet" href="../../../assets/css/admin_materials.css?v=2.1">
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
                    if (!empty($adminInfo)) {
                        $fullName = trim($adminInfo['fname'] . ' ' . 
                                   ($adminInfo['mi'] ? $adminInfo['mi'] . '. ' : '') . 
                                   $adminInfo['lname']);
                        echo htmlspecialchars($fullName);
                    } else {
                        echo 'Admin User';
                    }
                    ?>
                </div>
            </div>
            <div class="nav-divider"></div>
            <div class="nav flex-column w-100">
                <a class="nav-link" href="../../Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="../../Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="../../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="../../Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link active" href="../../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="../../StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="../../Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                        <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownDashboard" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdownDashboard" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="../../Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
                            <li><a class="dropdown-item" href="../../backup/backup.php"><i class="bi bi-hdd me-2"></i>Backup</a></li>
                            <li><a class="dropdown-item" href="../../advance_settings/advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
                            <li><a class="dropdown-item" href="../../terms_and_agreements.php"><i class="bi bi-file-text me-2"></i>Terms and Agreements</a></li>
                            <li><a class="dropdown-item" href="../../policy.php"><i class="bi bi-file-earmark-ruled me-2"></i>Privacy Policy</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="nav-divider" style="margin-top:20px;"></div>
            <a class="logout mt-auto" href="../../../index.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    <div class="main-content">
        <div class="topics-header">
            <div class="topics-title-card">
                <a href="../../Admin_QuestionBank.php" class="back-arrow" title="Back to Question Bank">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div class="topics-title">Manage Topics</div>
            </div>
        </div>
        
        <div class="topics-container">
            <div class="topics-list">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>Topics List</h4>
                    <div class="d-flex gap-2 align-items-center">
                        <select class="form-select" id="courseFilter" style="min-width: 200px; max-width: 250px;">
                            <option value="">All Courses</option>
                            <?php foreach ($userCourses as $course): ?>
                                <option value="<?php echo $course['usercourseid']; ?>">
                                    <?php echo htmlspecialchars($course['course_name']); ?>
                                    <?php if (!empty($course['program_name'])): ?>
                                        - <?php echo htmlspecialchars($course['program_name']); ?>
                                    <?php endif; ?>
                                    <?php if (!empty($course['specialization_name']) && strtolower($course['specialization_name']) !== 'none'): ?>
                                        (<?php echo htmlspecialchars($course['specialization_name']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="input-group" style="max-width: 300px;">
                            <input type="text" class="form-control" id="searchTopic" placeholder="Search topics...">
                            <button class="btn btn-outline-secondary" type="button" id="clearSearch">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div id="topicsList">
                    <?php if (count($topics) > 0): ?>
                        <?php foreach ($topics as $topic): ?>
                            <div class="topic-card" data-id="<?php echo $topic['topicid']; ?>">
                                <div>
                                    <h5 class="topic-name"><?php echo htmlspecialchars($topic['topic_name']); ?></h5>
                                    <?php if (!empty($topic['course_name'])): ?>
                                        <small class="text-muted mb-2 d-block">
                                            <i class="bi bi-book"></i> 
                                            <?php if (!empty($topic['program_name'])): ?>[<?php echo htmlspecialchars($topic['program_name']); ?>] <?php endif; ?>
                                            <?php echo htmlspecialchars($topic['course_name']); ?>
                                            <?php if (!empty($topic['specialization_name']) && strtolower($topic['specialization_name']) !== 'none'): ?> - <?php echo htmlspecialchars($topic['specialization_name']); ?><?php endif; ?>
                                        </small>
                                    <?php else: ?>
                                        <small class="text-muted mb-2 d-block">
                                            <i class="bi bi-globe"></i> General Topic
                                        </small>
                                    <?php endif; ?>
                                    <p class="topic-description">
                                        <?php echo !empty($topic['description']) ? htmlspecialchars($topic['description']) : 'No description available'; ?>
                                    </p>
                                </div>
                                <div class="topic-actions">
                                    <button class="edit-btn" title="Edit topic" onclick="editTopic(<?php echo $topic['topicid']; ?>)">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button class="delete-btn" title="Delete topic" onclick="deleteTopic(<?php echo $topic['topicid']; ?>, '<?php echo addslashes($topic['topic_name']); ?>')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            No topics have been added yet. Use the form to create your first topic.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="add-topic-section">
                <h4 id="formTitle">Add New Topic</h4>
                <form id="topicForm">
                    <input type="hidden" id="topicId" name="topicId" value="">
                    
                    <div class="mb-3">
                        <label for="topicName" class="form-label">Topic Name</label>
                        <input type="text" class="form-control" id="topicName" name="topicName" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="userCourseSelect" class="form-label">Assign to Course (Optional)</label>
                        <select class="form-select" id="userCourseSelect" name="userCourseId">
                            <?php foreach ($userCourses as $course): ?>
                                <option value="<?php echo $course['usercourseid']; ?>">
                                    <?php echo htmlspecialchars($course['course_name']); ?>
                                    <?php if (!empty($course['program_name'])): ?>
                                        - <?php echo htmlspecialchars($course['program_name']); ?>
                                    <?php endif; ?>
                                    <?php if (!empty($course['specialization_name']) && strtolower($course['specialization_name']) !== 'none'): ?>
                                        (<?php echo htmlspecialchars($course['specialization_name']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">If selected, this topic will be associated with this specific course</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="topicDescription" class="form-label">Description (Optional)</label>
                        <textarea class="form-control" id="topicDescription" name="topicDescription" rows="3"></textarea>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="save-btn" id="submitBtn">Save Topic</button>
                        <button type="button" class="btn btn-secondary d-none" id="cancelBtn">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../../assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const topicForm = document.getElementById('topicForm');
            const formTitle = document.getElementById('formTitle');
            const submitBtn = document.getElementById('submitBtn');
            const cancelBtn = document.getElementById('cancelBtn');
            const searchInput = document.getElementById('searchTopic');
            const clearSearchBtn = document.getElementById('clearSearch');
            const courseFilter = document.getElementById('courseFilter');
            
            // Form submission handler
            topicForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const topicId = document.getElementById('topicId').value;
                const topicName = document.getElementById('topicName').value;
                const userCourseId = document.getElementById('userCourseSelect').value;
                const topicDescription = document.getElementById('topicDescription').value;
                
                // Show loading state
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
                
                // Prepare data for API
                const formData = new FormData();
                formData.append('topicName', topicName);
                formData.append('topicDescription', topicDescription);
                formData.append('userCourseId', userCourseId);
                
                // Determine if this is an update or new topic
                const isUpdate = topicId !== '';
                if (isUpdate) {
                    formData.append('topicId', topicId);
                    formData.append('action', 'update');
                } else {
                    formData.append('action', 'add');
                }
                
                // Send to API
                fetch('topics_backend/save_topic.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: isUpdate ? 'Topic Updated!' : 'Topic Added!',
                            text: data.message,
                            confirmButtonColor: '#03324a'
                        }).then(() => {
                            // Refresh the page to show the updated list
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'An error occurred',
                            confirmButtonColor: '#d33'
                        });
                        
                        // Reset button
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Save Topic';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An unexpected error occurred',
                        confirmButtonColor: '#d33'
                    });
                    
                    // Reset button
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Save Topic';
                });
            });
            
            // Cancel button handler
            cancelBtn.addEventListener('click', function() {
                resetForm();
            });
            
            // Search functionality
            searchInput.addEventListener('input', function() {
                filterTopics();
            });
            
            // Course filter functionality
            courseFilter.addEventListener('change', function() {
                filterTopics();
            });
            
            // Combined filter function
            function filterTopics() {
                const searchTerm = searchInput.value.toLowerCase();
                const selectedCourse = courseFilter.value;
                const topicCards = document.querySelectorAll('.topic-card');
                
                topicCards.forEach(card => {
                    const topicName = card.querySelector('.topic-name').textContent.toLowerCase();
                    const topicDescription = card.querySelector('.topic-description').textContent.toLowerCase();
                    const courseInfo = card.querySelector('small.text-muted');
                    
                    // Check search term match
                    const matchesSearch = topicName.includes(searchTerm) || topicDescription.includes(searchTerm);
                    
                    // Check course filter match
                    let matchesCourse = true;
                    if (selectedCourse !== '') {
                        // Show topics from specific course
                        const topicId = card.getAttribute('data-id');
                        // Get the topic's usercourseid from the backend data
                        <?php 
                        echo "const topicCourseMapping = {";
                        foreach ($topics as $topic) {
                            echo $topic['topicid'] . ": " . (isset($topic['usercourseid']) ? "'" . $topic['usercourseid'] . "'" : "null") . ",";
                        }
                        echo "};";
                        ?>
                        const topicCourseId = topicCourseMapping[topicId];
                        matchesCourse = topicCourseId === selectedCourse;
                    }
                    
                    // Show card only if both conditions are met
                    if (matchesSearch && matchesCourse) {
                        card.style.display = 'flex';
                    } else {
                        card.style.display = 'none';
                    }
                });
                
                // Check if no topics are visible
                const visibleTopics = document.querySelectorAll('.topic-card[style*="flex"]');
                const topicsList = document.getElementById('topicsList');
                const existingTempMessage = topicsList.querySelector('.temp-message');
                const existingAlertInfo = topicsList.querySelector('.alert-info');
                
                if (visibleTopics.length === 0) {
                    // Only add message if it doesn't already exist
                    if (!existingTempMessage && !existingAlertInfo) {
                        const tempMessage = document.createElement('div');
                        tempMessage.className = 'alert alert-warning temp-message';
                        tempMessage.innerHTML = 'No topics match the current filters.';
                        topicsList.appendChild(tempMessage);
                    }
                } else {
                    // Remove temporary message if topics are visible
                    if (existingTempMessage) {
                        existingTempMessage.remove();
                    }
                }
            }
            
            // Clear search
            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                courseFilter.value = '';
                filterTopics();
            });
        });
        
        // Function to edit a topic
        function editTopic(topicId) {
            fetch(`topics_backend/get_topic.php?id=${topicId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Populate form with topic data
                        document.getElementById('topicId').value = data.topic.topicid;
                        document.getElementById('topicName').value = data.topic.topic_name;
                        document.getElementById('userCourseSelect').value = data.topic.usercourseid || '';
                        document.getElementById('topicDescription').value = data.topic.description || '';
                        
                        // Update UI to edit mode
                        document.getElementById('formTitle').textContent = 'Edit Topic';
                        document.getElementById('submitBtn').textContent = 'Update Topic';
                        document.getElementById('cancelBtn').classList.remove('d-none');
                        
                        // Scroll to form on mobile
                        if (window.innerWidth < 992) {
                            document.querySelector('.add-topic-section').scrollIntoView({
                                behavior: 'smooth'
                            });
                        }
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to load topic details',
                            confirmButtonColor: '#d33'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An unexpected error occurred',
                        confirmButtonColor: '#d33'
                    });
                });
        }
        
        // Function to delete a topic
        function deleteTopic(topicId, topicName) {
            Swal.fire({
                title: 'Delete Topic?',
                text: `Are you sure you want to delete "${topicName}"? This cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('topicId', topicId);
                    formData.append('action', 'delete');
                    
                    fetch('topics_backend/save_topic.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: data.message,
                                confirmButtonColor: '#03324a'
                            }).then(() => {
                                // Remove the topic card from the DOM without reloading
                                const topicCard = document.querySelector(`.topic-card[data-id="${topicId}"]`);
                                if (topicCard) {
                                    topicCard.remove();
                                    
                                    // If no more topics, show a message
                                    const topicsList = document.getElementById('topicsList');
                                    if (topicsList.children.length === 0) {
                                        topicsList.innerHTML = `
                                            <div class="alert alert-info">
                                                No topics have been added yet. Use the form to create your first topic.
                                            </div>
                                        `;
                                    }
                                }
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to delete topic',
                                confirmButtonColor: '#d33'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An unexpected error occurred',
                            confirmButtonColor: '#d33'
                        });
                    });
                }
            });
        }
        
        // Function to reset the form
        function resetForm() {
            document.getElementById('topicId').value = '';
            document.getElementById('topicName').value = '';
            document.getElementById('userCourseSelect').value = '';
            document.getElementById('topicDescription').value = '';
            document.getElementById('formTitle').textContent = 'Add New Topic';
            document.getElementById('submitBtn').textContent = 'Save Topic';
            document.getElementById('cancelBtn').classList.add('d-none');
        }
    </script>
</body>
</html>