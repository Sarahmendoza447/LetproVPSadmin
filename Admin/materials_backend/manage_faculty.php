<!-- Faculty Edit Material Modal -->

<div class="modal fade" id="facultyEditMaterialModal" tabindex="-1" aria-labelledby="facultyEditMaterialModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title" id="facultyEditMaterialModalLabel">Edit Material (Faculty)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <div class="modal-body">

        <form id="facultyEditMaterialForm" data-material-id="" enctype="multipart/form-data">

          <div class="mb-3">
            <label for="facultyEditTitle" class="form-label">Title</label>
            <input type="text" class="form-control" id="facultyEditTitle" name="title" required>
          </div>

          <div class="mb-3">
            <label for="facultyEditDescription" class="form-label">Description</label>
            <textarea class="form-control" id="facultyEditDescription" name="description" rows="3"></textarea>
          </div>
          
          <div class="mb-3">
            <label class="form-label">Status</label>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="facultyEditStatus" name="status" value="enabled">
              <label class="form-check-label" for="facultyEditStatus" id="facultyStatusLabel">
                Enable
              </label>
            </div>
            <small class="form-text text-muted">Enable/Disable this material for students</small>
          </div>

          <div class="mb-4">
            <label class="form-label">Current File</label>
            <div id="facultyCurrentFilePreview" class="border rounded p-3 bg-light">
              <p class="text-muted">Loading file...</p>
            </div>
          </div>

          <div class="mb-3">
            <label for="facultyEditNewFile" class="form-label">Replace File</label>
            <input type="file" class="form-control" id="facultyEditNewFile" name="newFile" accept=".pdf,.doc,.docx,.ppt,.pptx">
            <small class="form-text text-muted">Leave empty to keep current file. Maximum file size: 10MB.</small>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-danger" id="facultyDeleteMaterialBtn">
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

    // Faculty material management functions
    function openFacultyEditMaterial(materialId) {
        
        const modal = new bootstrap.Modal(document.getElementById('facultyEditMaterialModal'));
        modal.show();

        document.getElementById('facultyEditMaterialForm').setAttribute('data-material-id', materialId);

        fetch(`materials_backend/get_material_details.php?id=${materialId}`)
            .then(response => response.json())
            .then(data => {

                if (data.success) {
                    document.getElementById('facultyEditTitle').value = data.title || '';
                    document.getElementById('facultyEditDescription').value = data.description || '';
                    const statusToggle = document.getElementById('facultyEditStatus');
                    const statusLabel = document.getElementById('facultyStatusLabel');

                    if (data.status === 'enabled') {
                        statusToggle.checked = true;
                        statusLabel.innerHTML = 'Enabled';
                        statusLabel.className = 'form-check-label text-success';
                    } 
                    
                    else {
                        statusToggle.checked = false;
                        statusLabel.innerHTML = 'Disabled';
                        statusLabel.className = 'form-check-label text-danger';
                    }
                    displayFacultyCurrentFile(data.filename, materialId);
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

    function getFacultyFileDisplayInfo(filename) {
        let iconClass = 'bi-file-earmark';
        let iconColor = '#666';
        let displayType = 'Unknown';

        const extension = filename ? filename.split('.').pop().toLowerCase() : '';
        if (extension === 'pdf') {
            iconClass = 'bi-file-earmark-pdf';
            iconColor = '#dc3545';
            displayType = 'PDF Document';
        } 
        
        else if (['doc', 'docx'].includes(extension)) {
            iconClass = 'bi-file-earmark-word';
            iconColor = '#2b579a';
            displayType = `Word Document (${extension.toUpperCase()})`;
        } 
       
        else if (['ppt', 'pptx'].includes(extension)) {
            iconClass = 'bi-file-earmark-ppt';
            iconColor = '#d24726';
            displayType = `PowerPoint Presentation (${extension.toUpperCase()})`;
        }
        return { iconClass, iconColor, displayType };
    }

    function displayFacultyCurrentFile(filename, materialId) {
        const filePreview = document.getElementById('facultyCurrentFilePreview');
        const { iconClass, iconColor, displayType } = getFacultyFileDisplayInfo(filename);

        filePreview.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="bi ${iconClass} me-3" style="font-size: 2rem; color: ${iconColor};"></i>
                <div class="flex-grow-1">
                    <strong>${filename}</strong>
                    <br>
                    <small class="text-muted">${displayType}</small>
                </div>
                <div>
                    <button type="button" class="btn btn-sm btn-outline-primary me-2" onclick="window.open('materials_backend/view_material.php?id=${materialId}', '_blank')">
                        <i class="bi bi-eye"></i> Preview
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success" onclick="window.open('materials_backend/view_material.php?id=${materialId}', '_blank')">
                        <i class="bi bi-download"></i> Download
                    </button>
                </div>
            </div>
        `;
    }


    //Status toggle change
    document.getElementById('facultyEditStatus').addEventListener('change', function() {
        const statusLabel = document.getElementById('facultyStatusLabel');

        if (this.checked) {
            statusLabel.innerHTML = 'Enabled';
            statusLabel.className = 'form-check-label text-success';
        } 
        
        else {
            statusLabel.innerHTML = 'Disabled';
            statusLabel.className = 'form-check-label text-danger';
        }
    });


    //File selection 
    document.getElementById('facultyEditNewFile').addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const fileName = file.name;
            const fileNameWithoutExtension = fileName.substring(0, fileName.lastIndexOf('.')) || fileName;
            document.getElementById('facultyEditTitle').value = fileNameWithoutExtension;
        }
    });


    // Handle form submission (AJAX)
    document.getElementById('facultyEditMaterialForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const materialId = this.getAttribute('data-material-id');
        const formData = new FormData();
        formData.append('action', 'update');
        formData.append('materialId', materialId);
        formData.append('title', document.getElementById('facultyEditTitle').value);
        formData.append('description', document.getElementById('facultyEditDescription').value);
        formData.append('status', document.getElementById('facultyEditStatus').checked ? 'enabled' : 'disabled');
        const newFile = document.getElementById('facultyEditNewFile').files[0];
        if (newFile) {
            if (newFile.size > 20 * 1024 * 1024) {
                alert('File size exceeds 20MB limit');
                return;
            }
            formData.append('newFile', newFile);
        }
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving...';
        submitBtn.disabled = true;

        fetch('materials_backend/faculty_update_material.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('facultyEditMaterialModal')).hide();
                alert('Material updated successfully!');
                location.reload();
            } else {
                alert('Error updating material: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating material. Please try again.');
        })
        .finally(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });

    // Handle delete button
    document.getElementById('facultyDeleteMaterialBtn').addEventListener('click', function() {
        if (!confirm('Are you sure you want to delete this material? This action cannot be undone.')) {
            return;
        }
        const materialId = document.getElementById('facultyEditMaterialForm').getAttribute('data-material-id');
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('materialId', materialId);

        fetch('materials_backend/faculty_update_material.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('facultyEditMaterialModal')).hide();
                alert('Material deleted successfully!');
                location.reload();
            } else {
                alert('Error deleting material: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error deleting material. Please try again.');
        });
    });
</script>

