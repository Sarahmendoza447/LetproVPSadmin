<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../db_connect.php';




?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin FAQ - LET-PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
   <link rel="stylesheet"  href="../assets/css/Admin_FAQ.css">
   <link rel="stylesheet" href="../assets/css/admin_materials.css?v=2.1">
   <style>
        body { background: #f7f9fb; }
        .main-content { margin-left: 250px; padding: 40px 20px; min-height: 100vh; }
        .faq-container { max-width: 900px; margin: 40px auto 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 2px 16px rgba(0,0,0,0.07); padding: 32px 28px; }
        .faq-title { font-size: 2rem; font-weight: 600; color: #03324a; margin-bottom: 18px; text-align: center; }
        .accordion-button:not(.collapsed) { color: #fff; background-color: #03324a; }
        .accordion-button { font-weight: 500; color: #03324a; }
        .faq-form { max-width: 700px; margin: 0 auto 32px auto; background: #f8fafc; border-radius: 8px; padding: 24px 18px; box-shadow: 0 1px 6px rgba(0,0,0,0.04); }
        .faq-form label { font-weight: 500; color: #03324a; }
        .faq-form textarea { resize: vertical; }
        .btn-primary { background-color: #03324a; border-color: #03324a; }
        .btn-primary:hover, .btn-primary:focus { background-color: #024d73; border-color: #024d73; }
        .alert-info { color: #03324a; background-color: #eaf4fa; border-color: #03324a; }
    </style>
</head>
<body>
    <!-- Admin Sidebar Start -->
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
                <a class="nav-link" href="Admin_QuestionBank.php"><i class="bi bi-journal-text"></i> Question Bank</a>
                <a class="nav-link" href="StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                        <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownFAQ" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdownFAQ" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item active" href="Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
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
    <!-- Admin Sidebar End -->
    <div class="main-content">
        <div class="faq-container">
            <div class="faq-title"><i class="bi bi-question-circle"></i> Frequently Asked Questions (FAQ)</div>
            <form class="faq-form mb-4" id="faqForm" autocomplete="off">
                <div class="mb-3">
                    <label for="faq_question" class="form-label">Question</label>
                    <input type="text" class="form-control" id="faq_question" name="faq_question" required maxlength="255">
                </div>
                <div class="mb-3">
                    <label for="faq_answer" class="form-label">Answer</label>
                    <textarea class="form-control" id="faq_answer" name="faq_answer" rows="3" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add FAQ</button>
            </form>
            <div class="accordion" id="faqAccordion">
                <div id="faqEmptyMsg" class="alert alert-info text-center" style="display:none;">No FAQs yet. Add your first FAQ above.</div>
                <!-- FAQ items will be injected here by JS -->
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    // Get adminid from PHP session
    const adminid = <?php echo json_encode(isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null); ?>;
    const adminName = <?php echo json_encode(isset($adminName) ? $adminName : ''); ?>;

    // Utility: create a single FAQ accordion item node with edit/delete controls below the answer
    function createFaqElement(faq) {
        const id = faq.faqid ? 'faq-' + faq.faqid : 'faq-new-' + Date.now();
        const headerId = id + '-heading';
        const collapseId = id + '-collapse';

        const item = document.createElement('div');
        item.className = 'accordion-item';
        item.id = id;

        const h2 = document.createElement('h2');
        h2.className = 'accordion-header';
        h2.id = headerId;

        const btn = document.createElement('button');
        btn.className = 'accordion-button collapsed text-start';
        btn.type = 'button';
        btn.setAttribute('data-bs-toggle', 'collapse');
        btn.setAttribute('data-bs-target', '#' + collapseId);
        btn.setAttribute('aria-expanded', 'false');
        btn.setAttribute('aria-controls', collapseId);
        btn.textContent = faq.question || '';

        h2.appendChild(btn);

        const bodyWrap = document.createElement('div');
        bodyWrap.id = collapseId;
        bodyWrap.className = 'accordion-collapse collapse';
        bodyWrap.setAttribute('aria-labelledby', headerId);
        bodyWrap.setAttribute('data-bs-parent', '#faqAccordion');

        const body = document.createElement('div');
        body.className = 'accordion-body';

        const ansP = document.createElement('p');
        ansP.className = 'faq-answer';
        ansP.textContent = faq.answer || '';
        body.appendChild(ansP);

        // controls below answer
        const controls = document.createElement('div');
        controls.className = 'mt-2 d-flex gap-2';

        const editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'btn btn-sm btn-outline-secondary';
        editBtn.title = 'Edit FAQ';
        editBtn.innerHTML = '<i class="bi bi-pencil-square"></i> Edit';
        editBtn.addEventListener('click', function(e){
            e.stopPropagation();
            openEditModal(faq);
        });

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'btn btn-sm btn-outline-danger';
        delBtn.title = 'Delete FAQ';
        delBtn.innerHTML = '<i class="bi bi-trash"></i> Delete';
        delBtn.addEventListener('click', function(e){
            e.stopPropagation();
            deleteFaq(faq.faqid);
        });

        controls.appendChild(editBtn);
        controls.appendChild(delBtn);
        body.appendChild(controls);

    // ...no uploader info...

        bodyWrap.appendChild(body);
        item.appendChild(h2);
        item.appendChild(bodyWrap);

        return item;
    }

    // Fetch and render FAQs
    function fetchFaqs() {
        fetch('faq_backend/faq_backend.php')
            .then(r => r.json())
            .then(data => {
                const accordion = document.getElementById('faqAccordion');
                const emptyMsg = document.getElementById('faqEmptyMsg');
                
                // Remove only FAQ items, preserve the empty message div
                const faqItems = accordion.querySelectorAll('.accordion-item');
                faqItems.forEach(item => item.remove());
                
                if (!Array.isArray(data) || data.length === 0) {
                    emptyMsg.style.display = 'block';
                    return;
                }
                emptyMsg.style.display = 'none';
                data.forEach(faq => {
                    accordion.appendChild(createFaqElement(faq));
                });
            })
            .catch(err => {
                console.error('Failed to fetch FAQs', err);
            });
    }

    // Open edit modal
    function openEditModal(faq) {
        const modalEl = document.getElementById('editFaqModal');
        document.getElementById('edit_faqid').value = faq.faqid || '';
        document.getElementById('edit_faq_question').value = faq.question || '';
        document.getElementById('edit_faq_answer').value = faq.answer || '';
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }

    // Submit edit (with SweetAlert)
    document.addEventListener('DOMContentLoaded', function(){
        document.getElementById('saveEditBtn').addEventListener('click', function(){
            const faqid = parseInt(document.getElementById('edit_faqid').value, 10);
            const question = document.getElementById('edit_faq_question').value.trim();
            const answer = document.getElementById('edit_faq_answer').value.trim();
            if (!faqid || !question || !answer) return Swal.fire('Missing Fields', 'Please enter both question and answer.', 'warning');
            fetch('faq_backend/update_faq.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ faqid, question, answer, adminid })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    // update DOM
                    const item = document.getElementById('faq-' + faqid);
                    if (item) {
                        const btn = item.querySelector('.accordion-button');
                        if (btn) btn.textContent = question;
                        const ansP = item.querySelector('.faq-answer');
                        if (ansP) ansP.textContent = answer;
                    }
                    const modal = bootstrap.Modal.getInstance(document.getElementById('editFaqModal'));
                    if (modal) modal.hide();
                    Swal.fire('Updated!', 'FAQ has been updated.', 'success');
                } else {
                    Swal.fire('Error', data.error || 'Failed to update FAQ.', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire('Error', 'Failed to update FAQ.', 'error');
            });
        });
    });

    // Delete FAQ (with SweetAlert)
    function deleteFaq(faqid) {
        if (!faqid) return;
        Swal.fire({
            title: 'Delete this FAQ?',
            text: 'This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#d33',
        }).then((result) => {
            if (!result.isConfirmed) return;
            fetch('faq_backend/delete_faq.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ faqid, adminid })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const item = document.getElementById('faq-' + faqid);
                    if (item) item.remove();
                    // show empty message if none left
                    const accordion = document.getElementById('faqAccordion');
                    const emptyMsg = document.getElementById('faqEmptyMsg');
                    if (!accordion.querySelector('.accordion-item')) emptyMsg.style.display = 'block';
                    Swal.fire('Deleted!', 'FAQ has been deleted.', 'success');
                } else {
                    Swal.fire('Error', data.error || 'Failed to delete FAQ.', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire('Error', 'Failed to delete FAQ.', 'error');
            });
        });
    }

    // Handle form submission and append new FAQ without reload (with SweetAlert)
    document.getElementById('faqForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const question = document.getElementById('faq_question').value.trim();
        const answer = document.getElementById('faq_answer').value.trim();
        if (!question || !answer) {
            Swal.fire('Missing Fields', 'Please enter both question and answer.', 'warning');
            return;
        }
        fetch('faq_backend/faq_backend.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ question, answer, adminid })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('faqForm').reset();
                // append newly created FAQ to the top
                const newFaq = { faqid: data.faqid || null, question, answer, fname: null, lname: null, mi: null };
                const accordion = document.getElementById('faqAccordion');
                const emptyMsg = document.getElementById('faqEmptyMsg');
                
                // Hide empty message and clear any existing content if this is the first FAQ
                emptyMsg.style.display = 'none';
                
                const el = createFaqElement(newFaq);
                // insert at top - check if there are existing accordion items
                const firstAccordionItem = accordion.querySelector('.accordion-item');
                if (firstAccordionItem) {
                    accordion.insertBefore(el, firstAccordionItem);
                } else {
                    accordion.appendChild(el);
                }
                
                Swal.fire('Success!', 'FAQ has been added successfully.', 'success');
            } else {
                Swal.fire('Error', data.error || 'Failed to add FAQ.', 'error');
            }
        })
        .catch((err) => {
            console.error('Failed to add FAQ:', err);
            Swal.fire('Error', 'Failed to add FAQ.', 'error');
        });
    });

    // initial load
    document.addEventListener('DOMContentLoaded', fetchFaqs);
    </script>

    <!-- Edit FAQ Modal -->
    <div class="modal fade" id="editFaqModal" tabindex="-1" aria-labelledby="editFaqModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editFaqModalLabel">Edit FAQ</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" id="edit_faqid">
            <div class="mb-3">
                <label for="edit_faq_question" class="form-label">Question</label>
                <input type="text" class="form-control" id="edit_faq_question" maxlength="255">
            </div>
            <div class="mb-3">
                <label for="edit_faq_answer" class="form-label">Answer</label>
                <textarea class="form-control" id="edit_faq_answer" rows="4"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" id="saveEditBtn" class="btn btn-primary">Save changes</button>
          </div>
        </div>
      </div>
    </div>
</body>
</html>
