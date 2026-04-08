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
    
    // Fetch topics from topic table
    $topics = [];
    
    // Fetch user courses for this faculty
    $userCourses = [];
    
    if ($conn) {
        // Query to get all topics
        $query = "SELECT * FROM topic ORDER BY topic_name ASC";
        $result = $conn->query($query);
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $topics[] = $row;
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
    <link rel="stylesheet" href="css/Faculty_Topics.css">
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
        <div class="topics-header">
            <div class="topics-title-card">
                <a href="../Faculty_QuestionBank.php" class="back-arrow" title="Back to Question Bank">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div class="topics-title">Manage Topics</div>
            </div>
        </div>
        
        <div class="topics-container">
            <div class="topics-list">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>Topics List</h4>
                    <div class="input-group" style="max-width: 300px;">
                        <input type="text" class="form-control" id="searchTopic" placeholder="Search topics...">
                        <button class="btn btn-outline-secondary" type="button" id="clearSearch">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                </div>
                
                <div id="topicsList">
                    <?php if (count($topics) > 0): ?>
                        <?php foreach ($topics as $topic): ?>
                            <div class="topic-card" data-id="<?php echo $topic['topicid']; ?>">
                                <div>
                                    <h5 class="topic-name"><?php echo htmlspecialchars($topic['topic_name']); ?></h5>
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
                const searchTerm = this.value.toLowerCase();
                const topicCards = document.querySelectorAll('.topic-card');
                
                topicCards.forEach(card => {
                    const topicName = card.querySelector('.topic-name').textContent.toLowerCase();
                    const topicDescription = card.querySelector('.topic-description').textContent.toLowerCase();
                    
                    if (topicName.includes(searchTerm) || topicDescription.includes(searchTerm)) {
                        card.style.display = 'flex';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
            
            // Clear search
            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                const event = new Event('input');
                searchInput.dispatchEvent(event);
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