<!-- Edit Material Modal -->

<style>
  #editMaterialModal .form-label {
    color: #03324a !important;
    font-weight: 600;
    font-size: 1rem;
  }
  
  #editMaterialModal .modal-title {
    color: #03324a !important;
    font-weight: 600;
  }
  
  #editMaterialModal .modal-header {
    border-bottom: 2px solid #03324a;
  }
  #editMaterialModal h5,
  #editMaterialModal h6,
  #editMaterialModal .section-title {
    color: #03324a !important;
    font-weight: 600;
  }
  #editMaterialModal strong {
    color: #03324a;
  }
  .status-indicator {
    display: inline-block;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background-color: #28a745;
    margin-left: 8px;
    vertical-align: middle;
  }
  .status-indicator.hidden {
    display: none;
  }
</style>



<div class="modal fade" id="editMaterialModal" tabindex="-1" aria-labelledby="editMaterialModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title" id="editMaterialModalLabel">Edit Material</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <div class="modal-body">
        <form id="editMaterialForm" data-material-id="" enctype="multipart/form-data">

          <div class="mb-3">
            <label for="editCategory" class="form-label">Category</label>
            <input type="text" class="form-control" id="editCategory" name="category" readonly>
          </div>

          <div class="mb-3">
            <label for="editTitle" class="form-label">Title</label>
            <input type="text" class="form-control" id="editTitle" name="title" required>
          </div>

          <div class="mb-3">
            <label for="editDescription" class="form-label">Description</label>
            <textarea class="form-control" id="editDescription" name="description" rows="3"></textarea>
          </div>
          
          <!-- Admin Comments for Faculty Materials Only -->
          <div class="mb-3" id="adminCommentsSection" style="display: none;">
            <label for="editAdminComments" class="form-label">
              <i class="bi bi-chat-square-text" style="color: #03324a;"></i>
              Admin Comments
            </label>
            <textarea class="form-control" id="editAdminComments" name="admin_comments" rows="2" 
                      placeholder="Add administrative comments for this faculty material..."></textarea>
            <small class="form-text text-muted">These comments are only visible to administrators.</small>
          </div>
          
          <div class="mb-3">
            <label class="form-label">Status</label>

            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="editStatus" name="status" value="enabled">
              <label class="form-check-label" for="editStatus" id="statusLabel">
                Enable
                <span class="status-indicator" id="statusIndicator"></span>
              </label>
            </div>

            <small class="form-text text-muted">  Enable/Disable this material for students</small>

          </div>
          
          <!-- File Preview  -->
          <div class="mb-4">
            <label class="form-label">Current File</label>
            <div id="currentFilePreview" class="border rounded p-3 bg-light">
              <p class="text-muted">Loading file...</p>
            </div>
          </div>
          
          <!-- New File Upload  -->
          <div class="mb-3">
            <label for="editNewFile" class="form-label">Replace File</label>
            <input type="file" class="form-control" id="editNewFile" name="newFile" accept=".pdf,.doc,.docx,.ppt,.pptx">
            <small class="form-text text-muted">Leave empty to keep current file. Maximum file size: 10MB.</small>
          </div>
          
           <!-- DElete, Save Changes, Cancel  -->
          <div class="modal-footer">
            <button type="button" class="btn btn-danger" id="deleteMaterialBtn">
              <i class="bi bi-trash"></i> Delete Material
            </button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </div>
        </form>
      </div>

    </div>
  </div>
</div>




<script>

    function openEditMaterial(materialId) {
        currentMaterialId = materialId;
        
        const modal = new bootstrap.Modal(document.getElementById('editMaterialModal'));
        modal.show();
        
        document.getElementById('editMaterialForm').setAttribute('data-material-id', materialId);
        
        // Fetch material details 
        fetch(`materials_backend/get_material_details.php?id=${materialId}`)
            .then(response => response.json())
            .then(data => {

                if (data.success) {
                    window.currentFileType = data.filetype || '';
                    window.currentFileExtension = data.fileextension || '';

                    document.getElementById('editTitle').value = data.title || '';
                    document.getElementById('editDescription').value = data.description || '';
                    document.getElementById('editCategory').value = data.category || '';

                    // Handle admin comments for faculty materials
                    const adminCommentsSection = document.getElementById('adminCommentsSection');
                    const adminCommentsInput = document.getElementById('editAdminComments');
                    
                    if (data.is_faculty_material) {
                        adminCommentsSection.style.display = 'block';
                        adminCommentsInput.value = data.comments || '';
                    } else {
                        adminCommentsSection.style.display = 'none';
                        adminCommentsInput.value = '';
                    }

                    const statusToggle = document.getElementById('editStatus');
                    const statusLabel = document.getElementById('statusLabel');
                    const statusIndicator = document.getElementById('statusIndicator');

                    if (data.status === 'enabled') {
                        statusToggle.checked = true;
                        statusLabel.innerHTML = 'Enabled <span class="status-indicator" id="statusIndicator"></span>';
                        statusLabel.className = 'form-check-label text-success';
                    } 
                    
                    else {
                        statusToggle.checked = false;
                        statusLabel.innerHTML = 'Disabled';
                        statusLabel.className = 'form-check-label text-danger';
                    }

                    displayCurrentFile(data.filename, materialId);
                } 
                
                else {
                    alert('Error loading material details: ' + data.message);
                }
            })

            .catch(error => {
                console.error('Error:', error);
                alert('Error loading material details');
            });
    }


    function displayCurrentFile(filename, materialId) {
        const filePreview = document.getElementById('currentFilePreview');
        
        const fileType = window.currentFileType || '';
        const fileExtension = window.currentFileExtension || '';
        
        let iconClass = 'bi-file-earmark';
        let iconColor = '#666';
        let displayType = 'Unknown';
        

        switch(fileType) {
            case 'pdf':
                iconClass = 'bi-file-earmark-pdf';
                iconColor = '#dc3545';
                displayType = 'PDF Document';
                break;
            case 'docx':
                iconClass = 'bi-file-earmark-word';
                iconColor = '#2b579a';
                displayType = 'Word Document (DOCX)';
                break;
            case 'doc':
                iconClass = 'bi-file-earmark-word';
                iconColor = '#2b579a';
                displayType = 'Word Document (DOC)';
                break;
            case 'pptx':
                iconClass = 'bi-file-earmark-ppt';
                iconColor = '#d24726';
                displayType = 'PowerPoint Presentation (PPTX)';
                break;
            case 'ppt':
                iconClass = 'bi-file-earmark-ppt';
                iconColor = '#d24726';
                displayType = 'PowerPoint Presentation (PPT)';
                break;
            case 'xlsx':
                iconClass = 'bi-file-earmark-excel';
                iconColor = '#107c41';
                displayType = 'Excel Spreadsheet (XLSX)';
                break;
            case 'xls':
                iconClass = 'bi-file-earmark-excel';
                iconColor = '#107c41';
                displayType = 'Excel Spreadsheet (XLS)';
                break;

            default:

                const extension = filename ? filename.split('.').pop().toLowerCase() : '';
                if (extension === 'pdf') {
                    iconClass = 'bi-file-earmark-pdf';
                    iconColor = '#dc3545';
                    displayType = 'PDF Document';
                } else if (['doc', 'docx'].includes(extension)) {
                    iconClass = 'bi-file-earmark-word';
                    iconColor = '#2b579a';
                    displayType = `Word Document (${extension.toUpperCase()})`;
                } else if (['ppt', 'pptx'].includes(extension)) {
                    iconClass = 'bi-file-earmark-ppt';
                    iconColor = '#d24726';
                    displayType = `PowerPoint Presentation (${extension.toUpperCase()})`;
                } else if (['xls', 'xlsx'].includes(extension)) {
                    iconClass = 'bi-file-earmark-excel';
                    iconColor = '#107c41';
                    displayType = `Excel Spreadsheet (${extension.toUpperCase()})`;
                } else if (extension) {
                    displayType = `${extension.toUpperCase()} File`;
                }
                break;
        }
        
        filePreview.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="bi ${iconClass} me-3" style="font-size: 2rem; color: ${iconColor};"></i>
                <div class="flex-grow-1">
                    <strong>${filename}</strong>
                    <br>
                    <small class="text-muted">${displayType}</small>
                </div>
                <div>
                    <button type="button" class="btn btn-sm btn-outline-primary me-2" onclick="previewFile(${materialId})">
                        <i class="bi bi-eye"></i> Preview
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success" onclick="downloadFile(${materialId})">
                        <i class="bi bi-download"></i> Download
                    </button>
                </div>
            </div>
        `;
    }


    function previewFile(materialId) {
        window.open(`materials_backend/view_material.php?id=${materialId}`, '_blank');
    }


    function downloadFile(materialId) {
        window.open(`materials_backend/view_material.php?id=${materialId}`, '_blank');
    }


    document.getElementById('editStatus').addEventListener('change', function() {
        const statusLabel = document.getElementById('statusLabel');
        if (this.checked) {
            statusLabel.innerHTML = 'Enabled <span class="status-indicator" id="statusIndicator"></span>';
            statusLabel.className = 'form-check-label text-success';
        } else {
            statusLabel.innerHTML = 'Disabled';
            statusLabel.className = 'form-check-label text-danger';
        }
    });


    document.getElementById('editNewFile').addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
           
            const fileName = file.name;
            const fileNameWithoutExtension = fileName.substring(0, fileName.lastIndexOf('.')) || fileName;
            
            document.getElementById('editTitle').value = fileNameWithoutExtension;
        }
    });


    document.getElementById('editMaterialForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const materialId = this.getAttribute('data-material-id');
        const formData = new FormData();
        
        formData.append('action', 'update');
        formData.append('materialId', materialId);
        formData.append('title', document.getElementById('editTitle').value);
        formData.append('description', document.getElementById('editDescription').value);
        formData.append('status', document.getElementById('editStatus').checked ? 'enabled' : 'disabled');
        
        // Add admin comments if the field is visible (faculty material)
        const adminCommentsSection = document.getElementById('adminCommentsSection');
        if (adminCommentsSection.style.display !== 'none') {
            formData.append('admin_comments', document.getElementById('editAdminComments').value);
        }
        
        //if a new file is selected
        const newFile = document.getElementById('editNewFile').files[0];
        if (newFile) {
           
            if (newFile.size > 20 * 1024 * 1024) {
                alert('File size exceeds 20MB limit');
                return;
            }
            formData.append('newFile', newFile);
        }
        

        //loading state
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving...';
        submitBtn.disabled = true;
        
        fetch('materials_backend/admin_update_material.php', {
            method: 'POST',
            body: formData
        })

        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Close modal
                bootstrap.Modal.getInstance(document.getElementById('editMaterialModal')).hide();
              
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: 'Material updated successfully!',
                    confirmButtonColor: '#002b41'
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error updating material: ' + data.message,
                    confirmButtonColor: '#002b41'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error updating material. Please try again.',
                confirmButtonColor: '#002b41'
            });
        })
        .finally(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });

    //delete button 
    document.getElementById('deleteMaterialBtn').addEventListener('click', function() {
        Swal.fire({
            title: 'Are you sure?',
            text: 'Are you sure you want to delete this material? This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                const materialId = document.getElementById('editMaterialForm').getAttribute('data-material-id');
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('materialId', materialId);
                fetch('materials_backend/admin_update_material.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        bootstrap.Modal.getInstance(document.getElementById('editMaterialModal')).hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: 'Material deleted successfully!',
                            confirmButtonColor: '#002b41'
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error deleting material: ' + data.message,
                            confirmButtonColor: '#002b41'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error deleting material. Please try again.',
                        confirmButtonColor: '#002b41'
                    });
                });
            }
        });
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
</script>
