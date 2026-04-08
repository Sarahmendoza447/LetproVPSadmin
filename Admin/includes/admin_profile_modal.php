<!-- Admin Profile Modal -->
<div class="modal fade" id="adminProfileModal" tabindex="-1" aria-labelledby="adminProfileLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="background: #03324a; color: white;">
        <h5 class="modal-title" id="adminProfileLabel">
          <i class="bi bi-person-circle me-2"></i>Admin Profile
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <div class="modal-body">
        <!-- Tabs for different sections -->
        <ul class="nav nav-tabs mb-4" id="profileTabs" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button" role="tab" aria-controls="details" aria-selected="true">
              <i class="bi bi-person me-2"></i>Personal Details
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab" aria-controls="password" aria-selected="false">
              <i class="bi bi-lock me-2"></i>Change Password
            </button>
          </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="profileTabContent">
          <!-- Personal Details Tab -->
          <div class="tab-pane fade show active" id="details" role="tabpanel" aria-labelledby="details-tab">
            <form id="detailsForm">
              <div class="row mb-3">
                <div class="col-md-6">
                  <label for="fname" class="form-label">First Name</label>
                  <input type="text" class="form-control" id="fname" name="fname" required>
                </div>
                <div class="col-md-2">
                  <label for="mi" class="form-label">M.I.</label>
                  <input type="text" class="form-control" id="mi" name="mi" maxlength="1">
                </div>
                <div class="col-md-4">
                  <label for="lname" class="form-label">Last Name</label>
                  <input type="text" class="form-control" id="lname" name="lname" required>
                </div>
              </div>
              
              <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" class="form-control" id="email" name="email" required>
              </div>
              
              <div class="alert alert-info" role="alert">
                <i class="bi bi-info-circle me-2"></i>
                Update your email and personal information below.
              </div>
              
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                  <i class="bi bi-check-circle me-2"></i>Save Changes
                </button>
                <button type="reset" class="btn btn-secondary">
                  <i class="bi bi-arrow-counterclockwise me-2"></i>Reset
                </button>
              </div>
            </form>
          </div>

          <!-- Change Password Tab -->
          <div class="tab-pane fade" id="password" role="tabpanel" aria-labelledby="password-tab">
            <form id="passwordForm">
              <div class="mb-3">
                <label for="currentPassword" class="form-label">Current Password</label>
                <input type="password" class="form-control" id="currentPassword" name="currentPassword" required>
                <small class="text-muted">Enter your current password for verification</small>
              </div>
              
              <hr>
              
              <div class="mb-3">
                <label for="newPassword" class="form-label">New Password</label>
                <input type="password" class="form-control" id="newPassword" name="newPassword" required>
                <small class="text-muted">Minimum 6 characters</small>
              </div>
              
              <div class="mb-3">
                <label for="confirmPassword" class="form-label">Confirm New Password</label>
                <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" required>
              </div>
              
              <div class="alert alert-warning" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <strong>Important:</strong> Make sure your new password is strong and unique. You'll need to log in again after changing your password.
              </div>
              
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-warning">
                  <i class="bi bi-shield-lock me-2"></i>Change Password
                </button>
                <button type="reset" class="btn btn-secondary">
                  <i class="bi bi-arrow-counterclockwise me-2"></i>Reset
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Profile modal functions
let adminProfileModal;

document.addEventListener('DOMContentLoaded', function() {
  // Initialize modal
  adminProfileModal = new bootstrap.Modal(document.getElementById('adminProfileModal'));
  
  // Open profile modal when profile pic or name is clicked
  const profileSection = document.getElementById('profileSection');
  const profilePicBtn = document.getElementById('profilePicBtn');
  
  if (profileSection) {
    profileSection.addEventListener('click', openAdminProfile);
  }
  if (profilePicBtn) {
    profilePicBtn.addEventListener('click', openAdminProfile);
  }
  
  // Handle details form submission
  const detailsForm = document.getElementById('detailsForm');
  if (detailsForm) {
    detailsForm.addEventListener('submit', handleDetailsSubmit);
  }
  
  // Handle password form submission
  const passwordForm = document.getElementById('passwordForm');
  if (passwordForm) {
    passwordForm.addEventListener('submit', handlePasswordSubmit);
  }
});

function openAdminProfile() {
  // Fetch admin details
  fetch('admin_profile_backend/get_admin_details.php')
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        const admin = data.admin;
        
        // Fill in the details form
        document.getElementById('fname').value = admin.fname || '';
        document.getElementById('mi').value = admin.mi || '';
        document.getElementById('lname').value = admin.lname || '';
        document.getElementById('email').value = admin.email || '';
        
        // Reset password form
        document.getElementById('passwordForm').reset();
        
        // Show modal
        adminProfileModal.show();
      } else {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: data.message || 'Failed to load admin details'
        });
      }
    })
    .catch(error => {
      console.error('Error:', error);
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: 'Failed to load admin details'
      });
    });
}

function handleDetailsSubmit(e) {
  e.preventDefault();
  
  const formData = new FormData(document.getElementById('detailsForm'));
  
  // Show loading state
  const submitBtn = e.target.querySelector('button[type="submit"]');
  const originalText = submitBtn.innerHTML;
  submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Saving...';
  submitBtn.disabled = true;
  
  fetch('admin_profile_backend/update_admin_profile.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      Swal.fire({
        icon: 'success',
        title: 'Success!',
        text: data.message || 'Profile updated successfully!',
        confirmButtonColor: '#03324a',
        confirmButtonText: 'OK',
        timer: 2500,
        timerProgressBar: true
      }).then(() => {
        // Reload page to update sidebar name
        location.reload();
      });
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: data.message || 'Failed to update profile'
      });
    }
  })
  .catch(error => {
    console.error('Error:', error);
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: 'Failed to update profile'
    });
  })
  .finally(() => {
    submitBtn.innerHTML = originalText;
    submitBtn.disabled = false;
  });
}

function handlePasswordSubmit(e) {
  e.preventDefault();
  
  const newPassword = document.getElementById('newPassword').value;
  const confirmPassword = document.getElementById('confirmPassword').value;
  
  if (newPassword !== confirmPassword) {
    Swal.fire({
      icon: 'warning',
      title: 'Password Mismatch',
      text: 'New passwords do not match'
    });
    return;
  }
  
  const formData = new FormData(document.getElementById('passwordForm'));
  
  // Show loading state
  const submitBtn = e.target.querySelector('button[type="submit"]');
  const originalText = submitBtn.innerHTML;
  submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Changing...';
  submitBtn.disabled = true;
  
  fetch('admin_profile_backend/change_password.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      Swal.fire({
        icon: 'success',
        title: 'Success!',
        text: 'Password changed successfully! You will be logged out for security.',
        confirmButtonColor: '#03324a',
        confirmButtonText: 'Login Now',
        allowOutsideClick: false,
        allowEscapeKey: false
      }).then(() => {
        // Redirect to login
        window.location.href = '../../index.php';
      });
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: data.message || 'Failed to change password'
      });
    }
  })
  .catch(error => {
    console.error('Error:', error);
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: 'Failed to change password'
    });
  })
  .finally(() => {
    submitBtn.innerHTML = originalText;
    submitBtn.disabled = false;
  });
}
</script>

<style>
#adminProfileModal .nav-tabs .nav-link {
  color: #03324a;
  border-bottom: 2px solid transparent;
  transition: all 0.3s ease;
}

#adminProfileModal .nav-tabs .nav-link.active {
  color: #fff;
  background: #03324a;
  border-bottom: 2px solid #03324a;
}

#adminProfileModal .nav-tabs .nav-link:hover {
  border-bottom-color: #03324a;
}

#adminProfileModal .form-control:focus {
  border-color: #03324a;
  box-shadow: 0 0 0 0.2rem rgba(3, 50, 74, 0.25);
}

#adminProfileModal .btn-primary {
  background-color: #03324a;
  border-color: #03324a;
}

#adminProfileModal .btn-primary:hover {
  background-color: #024d73;
  border-color: #024d73;
}

#profileSection {
  transition: opacity 0.2s ease;
}

#profileSection:hover {
  opacity: 0.8;
}

#profilePicBtn {
  transition: transform 0.2s ease;
}

#profileSection:hover #profilePicBtn {
  transform: scale(1.1);
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

