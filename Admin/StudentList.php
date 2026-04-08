<?php
    session_start();
    if (!isset($_SESSION['admin_accountid'])) {
        header('Location: ../index.php');
        exit();
    }

    require_once '../db_connect.php';

    $userCourses = [];
    if ($conn) {
        $query = "SELECT uc.usercourseid, c.courseid, c.course_name, s.specializationid, 
                 s.specialization_name, p.programid, p.program_name
                 FROM user_course uc
                 JOIN course c ON uc.courseid = c.courseid
                 LEFT JOIN specialization s ON uc.specializationid = s.specializationid
                 LEFT JOIN program p ON s.programid = p.programid
                 ORDER BY c.course_name ASC, p.program_name ASC, s.specialization_name ASC";
        $result = $conn->query($query);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $userCourses[] = $row;
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Faculty Subjects - LET-PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/Admin_SList.css">
    <link rel="stylesheet" href="../assets/css/admin_materials.css?v=2.1">
    <style>
   
        #studentTable {
            background: #fff !important;
        }
        #studentTable thead {
            background: rgba(3, 50, 74, 0.9) !important;
        }
        #studentTable tbody tr {
            background: #fff !important;
        }
        #studentTable td, #studentTable th {
            background: #fff !important;
        }

        .btn-view-custom {
            background-color: #03324a !important;
            color: #fff !important;
            border: none !important;
        }
        .btn-view-custom:hover, .btn-view-custom:focus {
            background-color: #02507a !important;
            color: #fff !important;
        }
        .view-performance-link {
            color: #03324a;
            text-decoration: none;
            font-weight: 500;
        }
        .view-performance-link:hover {
            color: #02507a;
            text-decoration: underline;
        }
        /* Make radio buttons use project primary color for fill */
        /* Use accent-color where supported and provide a visual fallback for older engines */
        #student-filter-form .form-check-input[type="radio"] {
            accent-color: var(--primary-color, #03324a);
        }
        /* Fallback: force checked radio to show primary color background/border in browsers that don't support accent-color */
        #student-filter-form .form-check-input[type="radio"]:checked {
            background-color: var(--primary-color, #03324a) !important;
            border-color: var(--primary-color, #03324a) !important;
            box-shadow: none !important;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-upper">
            <div class="logo">
                <img src="../assets/images/letpro.png" alt="LET PRO Logo">
            </div>
        </div>
        <div class="sidebar-lower">
            <div class="profile-section">
                <div class="profile-pic">
                    <i class="bi bi-person"></i>
                </div>
                <div class="profile-name">
                    <?php
                        $adminName = '';
                        if (isset($_SESSION['admin_accountid'])) {
                            $accountid = $_SESSION['admin_accountid'];
                            $stmt = $conn->prepare("SELECT fname, mi, lname FROM admin WHERE accountid = ?");
                            $stmt->bind_param("i", $accountid);
                            $stmt->execute();
                            $stmt->bind_result($fname, $mi, $lname);
                            if ($stmt->fetch()) {
                                $miFormatted = $mi ? $mi . '.' : '';
                                $adminName = htmlspecialchars(trim($fname . ' ' . $miFormatted . ' ' . $lname));
                            }
                            $stmt->close();
                        }
                        echo $adminName;
                    ?>
                </div>

            </div>
            <div class="nav-divider"></div>
            <div class="nav flex-column w-100">
                <a class="nav-link" href="Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link active" href="StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                        <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownStudentList" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdownStudentList" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
                            <li><a class="dropdown-item" href="backup/backup.php"><i class="bi bi-hdd me-2"></i>Backup</a></li>
                            <li><a class="dropdown-item" href="advance_settings/advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
                            <li><a class="dropdown-item" href="terms_and_agreements.php"><i class="bi bi-file-text me-2"></i>Terms and Agreements</a></li>
                            <li><a class="dropdown-item" href="policy.php"><i class="bi bi-file-earmark-ruled me-2"></i>Privacy Policy</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="nav-divider" style="margin-top:20px;"></div>
            <a class="logout mt-auto" href="../index.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="materials-header">
            <div class="materials-title-card">
                <div class="materials-title">Student List</div>
            </div>
        </div>

        <div class="container-fluid px-4">
            <form id="student-filter-form">
                <div class="row mb-2">
                    <div class="col-12 d-flex flex-column align-items-center justify-content-center">
                        <label class="form-label mb-0">Sex</label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="sex" id="sex-all" value="" checked>
                                <label class="form-check-label" for="sex-all">All</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="sex" id="sex-male" value="Male">
                                <label class="form-check-label" for="sex-male">Male</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="sex" id="sex-female" value="Female">
                                <label class="form-check-label" for="sex-female">Female</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row g-2 mb-3 align-items-end justify-content-center">
                    <div class="col-md-2">
                        <label for="filter-user-type" class="form-label mb-0">User Type</label>
                        <select id="filter-user-type" class="form-select form-select-sm" name="user_type">
                            <option value="">All</option>
                            <option value="student">BSU-ARASOF Students</option>
                            <option value="outsider">Others</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filter-program" class="form-label mb-0">Program</label>
                        <select id="filter-program" class="form-select form-select-sm" name="program">
                            <option value="">All</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filter-specialization" class="form-label mb-0">Specialization</label>
                        <select id="filter-specialization" class="form-select form-select-sm" name="specialization">
                            <option value="">All</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filter-class" class="form-label mb-0">Class</label>
                        <select id="filter-class" class="form-select form-select-sm" name="class">
                            <option value="">All</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filter-ay" class="form-label mb-0">A.Y.</label>
                        <select id="filter-ay" class="form-select form-select-sm" name="ay">
                            <option value="">All</option>
                        </select>
                    </div>
                </div>
            </form>
            <div class="row mb-2">
                <div class="col-12 d-flex justify-content-end align-items-center">
                    <button id="edit-multiselect-btn" class="btn btn-outline-secondary me-2" title="Edit/Delete Multiple">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" id="reset-filters-top" class="btn btn-secondary btn-sm me-2">Reset</button>
                    <button type="button" id="view-classes-btn" class="btn btn-view-custom btn-sm me-2">View Classes</button>
                    <button type="button" id="reset-filters" class="btn btn-secondary btn-sm me-2" style="display:none;">Reset</button>
                    <button id="delete-selected-btn" class="btn btn-danger d-none">Delete Selected</button>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="table-responsive">
                        <table class="table align-middle" id="studentTable">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width:40px;">#</th>
                                    <th><input type="checkbox" id="select-all-checkbox" style="display:none;"></th>
                                    <th>Name</th>
                                    <th>SR-CODE</th>
                                    <th>Program</th>
                                    <th>Specialization</th>
                                    <th>Sex</th>
                                    <th>Class</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                              
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>

    document.addEventListener('DOMContentLoaded', function() {
      const viewClassesBtn = document.getElementById('view-classes-btn');
      const viewClassesModal = new bootstrap.Modal(document.getElementById('viewClassesModal'));
      const sySel = document.getElementById('filter-sy');
      const statusRadios = document.getElementsByName('status');
      const filterForm = document.getElementById('view-classes-filter-form');
      const tableBody = document.querySelector('#viewClassesTable tbody');

      function populateSY() {
        sySel.innerHTML = '<option value="">All</option>';
        fetch('studentlist_backend/student_filter.php?action=filter_options')
          .then(res => res.json())
          .then(data => {
            if (data.academic_years && data.academic_years.length > 0) {
              data.academic_years.forEach(ay => {
                const opt = document.createElement('option');
                opt.value = ay;
                opt.textContent = ay;
                sySel.appendChild(opt);
              });
            }
          });
      }

      function fetchAndRenderClasses() {
        // Build params only from non-empty values to avoid sending empty query keys
        const fd = new FormData(filterForm);
        const params = new URLSearchParams();
        for (const [k, v] of fd.entries()) {
            if (v !== null && v !== undefined && String(v).trim() !== '') {
                params.append(k, v);
            }
        }
        fetch('studentlist_backend/view_classes.php' + (params.toString() ? ('?' + params.toString()) : ''))
          .then(res => res.json())
          .then(data => {
            tableBody.innerHTML = '';
            data.forEach((row, idx) => {
              tableBody.insertAdjacentHTML('beforeend', `
                <tr>
                  <td class="text-center">${idx + 1}</td>
                  <td class="text-center">${row.classname || ''}</td>
                  <td class="text-center">${row.classcode || ''}</td>
                  <td class="text-center">${row.program || ''}</td>
                  <td class="text-center">${row.specialization || ''}</td>
                  <td class="text-center">${row.academicyear || ''}</td>
                  <td class="text-center">${row.num_students || 0}</td>
                </tr>
              `);
            });
          });
      }

      viewClassesBtn.addEventListener('click', function() {
        populateSY();
        // Default S.Y. to latest 
        setTimeout(() => {
          if (sySel.options.length > 1) {
            sySel.selectedIndex = 1;
            filterForm.dispatchEvent(new Event('change'));
          }
        }, 200);
        fetchAndRenderClasses();
        viewClassesModal.show();
      });
      filterForm.addEventListener('change', fetchAndRenderClasses);
    });
   
    document.addEventListener('DOMContentLoaded', function() {
        var resetTop = document.getElementById('reset-filters-top');
        var resetMain = document.getElementById('reset-filters');
        if (resetTop && resetMain) {
            resetTop.addEventListener('click', function() {
                resetMain.click();
            });
        }
    });

    function createStudentRow(person, idx) {
        let name = `${person.lname}, ${person.fname}`;
        if (person.mi) name += ` ${person.mi}.`;
        const srCode = person['sr-code'] || '';
        const program = person['program_name'] || '';
        const specialization = person['specialization_name'] || '';
        const sex = person['sex'] || '';
        let className = '';
        if (person.type === 'student') {
            className = person.classname || '';
        } else {
            className = person.class_name || '';
        }
        return `<tr data-id="${person.id}" data-type="${person.type}">
            <td>${idx + 1}</td>
            <td><input type="checkbox" class="row-select-checkbox" style="display:none;"></td>
            <td>${name}</td>
            <td>${srCode}</td>
            <td>${program}</td>
            <td>${specialization}</td>
            <td>${sex}</td>
            <td>${className}</td>
            <td><a href="studentlist_backend/Student_Transcript.php?studentid=${person.id}" class="view-performance-link" target="_blank">View Performance</a></td>
        </tr>`;
    }

    // Populate filter dropdowns
    function populateFilters() {
        fetch('studentlist_backend/student_filter.php?action=filter_options')
            .then(res => res.json())
            .then(data => {
                // Program
                const programSel = document.getElementById('filter-program');
                data.programs.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p;
                    opt.textContent = p;
                    programSel.appendChild(opt);
                });

                // Specialization - skip empty / "None" / "null" and dedupe
                const specSel = document.getElementById('filter-specialization');
                const seenSpecs = new Set();
                (data.specializations || []).forEach(s => {
                    if (s === null || s === undefined) return;
                    const val = String(s).trim();
                    if (!val) return;
                    if (val.toLowerCase() === 'none' || val.toLowerCase() === 'null') return;
                    if (seenSpecs.has(val)) return;
                    seenSpecs.add(val);
                    const opt = document.createElement('option');
                    opt.value = val;
                    opt.textContent = val;
                    specSel.appendChild(opt);
                });

                // Class
                const classSel = document.getElementById('filter-class');
                data.classes.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c;
                    opt.textContent = c;
                    classSel.appendChild(opt);
                });
                // Academic Year
                const aySel = document.getElementById('filter-ay');
                if (data.academic_years && data.academic_years.length > 0) {
                    data.academic_years.forEach((ay, i) => {
                        const opt = document.createElement('option');
                        opt.value = ay;
                        opt.textContent = ay;
                        aySel.appendChild(opt);
                    });
      
                    aySel.value = data.academic_years[0];
                }
            });
    }

    function fetchAndRenderStudents() {
        const form = document.getElementById('student-filter-form');
        // Build params only from non-empty values so "All" (empty) won't be sent as an empty filter
        const fd = new FormData(form);
        const params = new URLSearchParams();
        for (const [k, v] of fd.entries()) {
            if (v !== null && v !== undefined && String(v).trim() !== '') {
                params.append(k, v);
            }
        }
        fetch('studentlist_backend/student_filter.php' + (params.toString() ? ('?' + params.toString()) : ''))
            .then(res => res.json())
            .then(data => {
                const tbody = document.querySelector('#studentTable tbody');
                tbody.innerHTML = '';
                data.forEach((person, idx) => {
                    tbody.insertAdjacentHTML('beforeend', createStudentRow(person, idx));
                });
                setupMultiSelect();
            });
    }

    function setupMultiSelect() {
        const checkboxes = document.querySelectorAll('.row-select-checkbox');
        const deleteBtn = document.getElementById('delete-selected-btn');
        const editBtn = document.getElementById('edit-multiselect-btn');
        const selectAll = document.getElementById('select-all-checkbox');
        checkboxes.forEach(cb => cb.style.display = 'none');
        deleteBtn.classList.add('d-none');
        selectAll.style.display = 'none';

        editBtn.onclick = function() {
            const isActive = this.classList.toggle('active');
            document.querySelectorAll('.row-select-checkbox').forEach(cb => cb.style.display = isActive ? '' : 'none');
            deleteBtn.classList.toggle('d-none', !isActive);
            selectAll.style.display = isActive ? '' : 'none';
        };
        selectAll.onchange = function() {
            document.querySelectorAll('.row-select-checkbox').forEach(cb => { cb.checked = selectAll.checked; });
        };
        deleteBtn.onclick = function() {
            const selected = Array.from(document.querySelectorAll('tr[data-id]')).filter(row => row.querySelector('.row-select-checkbox').checked);
            if (selected.length === 0) {
                Swal.fire('No Selection', 'Please select at least one row to delete.', 'info');
                return;
            }
            Swal.fire({
                title: 'Are you sure?',
                text: `This will permanently delete ${selected.length} record(s).`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const items = selected.map(row => ({ id: row.getAttribute('data-id'), type: row.getAttribute('data-type') }));
                    fetch('studentlist_backend/studentlist_backend.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'multi_delete', items })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Deleted!', data.message, 'success');
                            selected.forEach(row => row.remove());
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(() => Swal.fire('Error', 'Request failed.', 'error'));
                }
            });
        };
    }

    document.addEventListener('DOMContentLoaded', function() {
        populateFilters();
        fetchAndRenderStudents();

        document.getElementById('student-filter-form').addEventListener('change', function(e) {
            if (e.target.tagName === 'SELECT' || (e.target.name === 'sex')) {
                fetchAndRenderStudents();
            }
        });
        document.getElementById('reset-filters').onclick = function() {
            document.getElementById('student-filter-form').reset();
            fetchAndRenderStudents();
        };
    });
    
        // --- Student Performance Modal ---
        // Append modal markup to body
        (function(){
	var modalHtml = `
	<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&display=swap" rel="stylesheet">
	<style>
		/* Scoped modal transcript styles - uses site blue for accents */
		#studentPerformanceModal { --primary-color: #03324a; --secondary-color: #7c929f; --accent-color: #b36a2e; }
		/* Force modal header to use the system blue */
		#studentPerformanceModal .modal-header {
			background: var(--primary-color) !important;
			color: #fff !important;
			border-bottom: none !important;
		}
		#studentPerformanceModal .modal-header .modal-title { color: #fff !important; font-weight:700; }
		/* student detail values: name, program, specialization, SR-code, sex use primary blue */
		#studentPerformanceModal #perfName,
		#studentPerformanceModal #perfProgram,
		#studentPerformanceModal #perfSpec,
		#studentPerformanceModal #perfSrCode,
		#studentPerformanceModal #perfSex { color: var(--primary-color); font-weight:600; }
		/* Keep other visual rules intact */
		#studentPerformanceModal .transcript-container { max-width: 1100px; margin: 0 auto; padding: 24px; background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%); }
		#studentPerformanceModal .stat-number { color: #000; font-weight:700; }
		#studentPerformanceModal .stat-label { color: var(--primary-color); font-weight:600; text-transform:uppercase; font-size:0.85rem; }
		#studentPerformanceModal .section-title { background: var(--primary-color) !important; color: #fff !important; }
		#studentPerformanceModal .badge.bg-primary { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)) !important; color:#fff !important; }
		#studentPerformanceModal .table thead th { background: linear-gradient(135deg, #f8f9fa, #e9ecef); }
		#studentPerformanceModal .progress-bar { background: linear-gradient(135deg, var(--primary-color), var(--accent-color)); }
		#studentPerformanceModal img#perfProfileImg { width:120px; height:120px; border-radius:50%; object-fit:cover; border:3px solid var(--primary-color); }
	</style>
	
	<!-- View Classes Modal -->
	<div class="modal fade" id="viewClassesModal" tabindex="-1" aria-labelledby="viewClassesModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-xl">
			<div class="modal-content">
				<div class="modal-header" style="background:var(--primary-color);color:#fff;">
					<h5 class="modal-title" id="viewClassesModalLabel" style="color:#fff;">View Classes</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body">
					<form id="view-classes-filter-form" class="mb-3">
						<div class="row g-2">
							<div class="col-md-4">
								<label for="filter-sy" class="form-label">Academic Year</label>
								<select id="filter-sy" name="sy" class="form-select">
									<option value="">All</option>
								</select>
							</div>
							<div class="col-md-4">
								<label class="form-label">Status</label>
								<div>
									<div class="form-check form-check-inline">
										<input class="form-check-input" type="radio" name="status" id="status-all" value="" checked>
										<label class="form-check-label" for="status-all">All</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input" type="radio" name="status" id="status-active" value="active">
										<label class="form-check-label" for="status-active">Active</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input" type="radio" name="status" id="status-archived" value="archived">
										<label class="form-check-label" for="status-archived">Archived</label>
									</div>
								</div>
							</div>
						</div>
					</form>
					<div class="table-responsive">
						<table class="table table-hover align-middle" id="viewClassesTable">
							<thead class="table-dark">
								<tr>
									<th class="text-center">#</th>
									<th class="text-center">Class Name</th>
									<th class="text-center">Class Code</th>
									<th class="text-center">Program</th>
									<th class="text-center">Specialization</th>
									<th class="text-center">Academic Year</th>
									<th class="text-center">Students</th>
								</tr>
							</thead>
							<tbody>
								<tr><td colspan="7" class="text-center">Loading...</td></tr>
							</tbody>
						</table>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
				</div>
			</div>
		</div>
	</div>
	
	<div class="modal fade" id="studentPerformanceModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-xl modal-fullscreen-md-down">
			<div class="modal-content">
				<div class="modal-header" style="background:var(--primary-color);color:#fff;">
					<h5 class="modal-title" style="color:#fff;">Student Performance</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body">
					<div class="container-fluid">
						<!-- compact profile + details row: details shifted left (closer to profile) -->
						<div class="row mb-3 align-items-center gx-2">
							<div class="col-auto text-center pe-0">
								<img id="perfProfileImg" src="" alt="Profile" class="rounded-circle" style="width:120px;height:120px;object-fit:cover;display:none;margin-right:8px;" />
							</div>
							<div class="col" style="padding-left:8px;">
								<h4 id="perfName" class="mb-1">Name</h4>
								<p class="mb-1"><strong>SR-Code:</strong> <span id="perfSrCode"></span></p>
								<p class="mb-1"><strong>Program:</strong> <span id="perfProgram"></span><span id="perfSpecContainer"> &nbsp; <strong>Specialization:</strong> <span id="perfSpec"></span></span></p>
								<p class="mb-0"><strong>Sex:</strong> <span id="perfSex"></span></p>
							</div>
						</div>
						<hr />
						<div id="perfStats" class="row mb-3" style="display:none;">
							<div class="col-md-3"><div class="p-3 border rounded text-center"><div id="perfExamsNum" class="fs-3 fw-bold stat-number"></div><div class="small stat-label">Exams Taken</div></div></div>
							<div class="col-md-3"><div class="p-3 border rounded text-center"><div id="perfAvg" class="fs-3 fw-bold stat-number"></div><div class="small stat-label">Average Score</div></div></div>
							<div class="col-md-3"><div class="p-3 border rounded text-center"><div id="perfHigh" class="fs-3 fw-bold stat-number"></div><div class="small stat-label">Highest Score</div></div></div>
							<div class="col-md-3"><div class="p-3 border rounded text-center"><div id="perfPassed" class="fs-3 fw-bold stat-number"></div><div class="small stat-label">Passed (75%+)</div></div></div>
						</div>
						<div class="exam-section">
							<div class="section-title">Completed Examinations</div>
							<div id="perfExamTable" class="table-responsive mt-2">
								<table class="table table-hover align-middle">
									<thead class="table-light"><tr><th>Exam</th><th class="text-center">Date</th><th class="text-center">Time</th><th class="text-center">Performance</th><th class="text-center">Score</th></tr></thead>
									<tbody id="perfExamBody"></tbody>
								</table>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
				</div>
			</div>
		</div>
	</div>`;
	var d = document.createElement('div'); d.innerHTML = modalHtml; document.body.appendChild(d);
})();

 // Click handler for View Performance links - Load Student_Transcript.php in modal
        document.addEventListener('click', function(e){
                var a = e.target.closest('.view-performance-link');
                if (!a) return;
                e.preventDefault();
                var tr = a.closest('tr');
                if (!tr) return;
                var id = tr.getAttribute('data-id');
                var type = tr.getAttribute('data-type');
                if (!id) return;
                // only students have performance; if outsider, show message
                if (type !== 'student') {
                        Swal.fire('Unavailable', 'Performance is only available for BSU students.', 'info');
                        return;
                }
                
                // Create modal if it doesn't exist
                let modal = document.getElementById('studentTranscriptModal');
                if (!modal) {
                    const modalHtml = `
                        <div class="modal fade" id="studentTranscriptModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-fullscreen">
                                <div class="modal-content">
                                    <div class="modal-header" style="background: linear-gradient(135deg, #03324a 0%, #0b2a4a 100%); color: white;">
                                        <h5 class="modal-title">
                                            <i class="bi bi-file-earmark-text me-2"></i>Student Performance Transcript
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-0">
                                        <iframe id="transcriptIframe" style="width: 100%; height: calc(100vh - 60px); border: none;"></iframe>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    document.body.insertAdjacentHTML('beforeend', modalHtml);
                    modal = document.getElementById('studentTranscriptModal');
                }
                
                // Load the transcript in iframe
                const iframe = document.getElementById('transcriptIframe');
                iframe.src = 'studentlist_backend/Student_Transcript.php?studentid=' + encodeURIComponent(id);
                
                // Show modal
                const bsModal = new bootstrap.Modal(modal);
                bsModal.show();
        });
    </script>
</body>
</html>
