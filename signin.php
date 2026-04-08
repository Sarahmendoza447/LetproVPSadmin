<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>LET PRO Sign Up</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    html, body {
      height: 100%;
      margin: 0;
      background: #f7f8f7;
      overflow: hidden;
    }
    .split-left {
      background: #002F49;
      display: flex;
      align-items: stretch;
      justify-content: center;
      min-height: 100vh;
      position: relative;
      overflow: hidden;
      padding: 0;
      flex: 0 0 40vw;
      max-width: 40vw;
    }
    .split-left img {
      position: absolute;
      top: 50%;
      left: 50%;
      width: 75vw;
      height: 75vh;
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
      transform: translate(-50%, -50%);
    }
    .split-right {
      background: #f7f8f7;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      flex: 0 0 60vw;
      max-width: 60vw;
      padding: 2rem;
    }
    .signup-card {
      background: #fcfcfa;
      border-radius: 12px;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.04);
      border: 1.5px solid #f3f3f0;
      padding: 1.5rem 1.5rem 1.5rem 1.5rem;
      width: 100%;
      max-width: 670px;
      min-height: 620px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
    }
    .signup-logo {
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-bottom: 1rem;
      margin-top: -.2rem; 
    }
    .signup-logo img {
      width: 200px;
      margin-bottom: 0.4rem;
    }

    .form-control, .form-select {
      border-radius: 7px;
      background: #fff;
      border: none;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
      font-size: 0.9rem;
      font-weight: 500;
      color: #222;
      padding: 0.55rem 0.75rem;
      margin-bottom: 1rem;
    }
    .form-control::placeholder {
      color: #888;
      text-transform: uppercase;
      font-size: 0.85rem;
      letter-spacing: 0.03em;
    }
    .form-select {
      background: #002F49;
      color: #fff;
      font-weight: 600;
      text-transform: uppercase;
    }
    .form-select:focus, .form-control:focus {
      box-shadow: none;
      border: none;
    }
    .btn-primary {
      background: #002F49;
      border: none;
      border-radius: 8px;
      font-weight: 700;
      letter-spacing: 1px;
      font-size: 1rem;
      padding: 0.6rem 0;
    }
    .btn-primary:hover, .btn-primary:focus {
      background: #014066;
    }
    .signup-link {
      font-size: 0.95rem;
      color: #222;
      margin-top: 1rem;
    }
    .signup-link a {
      color: #002F49;
      text-decoration: underline;
      font-weight: 500;
    }
    .faculty-link {
      font-size: 0.95rem;
      margin-top: 1.2rem;
      text-align: right; 
      width: 100%; 
      align-self: stretch; 
    }
    .faculty-link a {
      color: #002F49;
      text-decoration: underline;
      font-weight: 500;
    }
    @media (max-width: 991.98px) {
      .split-left, .split-right {
        min-height: 60vh;
        flex: 1 1 0;
        max-width: 100%;
      }
      .split-left {
        flex: 0 0 40%;
        max-width: 40%;
      }
    }
    @media (max-width: 767.98px) {
      .split-left {
        display: none;
        max-width: 100%;
      }
      .split-right {
        min-height: 100vh;
      }
      .signup-card {
        padding: 1.2rem 0.5rem 1rem 0.5rem;
      }
    }
    .container-fluid.g-0, .row.g-0 {
      height: 100vh;
      min-height: 100vh;
    }
  </style>
</head>
<body>
  <div class="container-fluid g-0">
    <div class="row g-0">
      <div class="col-lg-6 split-left d-none d-lg-flex">
        <img src="/final/assets/images/pencil.png" alt="Pencil Illustration">
      </div>
      
      <div class="col-lg-6 split-right">
        <div class="signup-card mx-auto">
          <div class="signup-logo">
            <img src="/final/assets/images/letpro.png" alt="LET PRO Logo">
          </div>

          <!-- Sign Up Form -->
          <form id="signupForm" action="process_signup.php" method="POST">
            <!-- Email Field -->
            <input type="email" class="form-control" name="email" id="email" placeholder="EMAIL" required>
            
            <!-- Name Fields -->
            <div class="row gx-2">
              <div class="col-md-5 mb-2 mb-md-0">
                <input type="text" class="form-control" name="lastname" placeholder="LAST NAME" required>
              </div>
              <div class="col-md-5 mb-2 mb-md-0">
                <input type="text" class="form-control" name="firstname" placeholder="FIRST NAME" required>
              </div>
              <div class="col-md-2">
                <input type="text" class="form-control" name="mi" placeholder="M.I." maxlength="2">
              </div>
            </div>
            
            <!-- Gender and School Fields -->
            <div class="row gx-2">
              <div class="col-md-3 mb-2 mb-md-0">
                <select class="form-select" name="gender" required>
                  <option selected disabled>GENDER</option>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                  <option value="Other">Other</option>
                </select>
              </div>
              <div class="col-md-9">
                <select class="form-select" id="schoolSelect" name="school" required>
                  <option selected disabled>SCHOOL / ORGANIZATION</option>
                  <option value="Batangas State University">Batangas State University</option>
                  <option value="Other">Other</option>
                </select>
              </div>
            </div>
            
            <!-- Other School Input -->
            <div class="row">
              <div class="col-12">
                <input type="text" class="form-control mt-2 d-none" name="other_school" id="otherSchoolInput" 
                       placeholder="Enter School Name" style="background:#002F49;color:#fff;font-weight:600;text-transform:uppercase;">
              </div>
            </div>
            
            <!-- Program and Specialization Fields -->
            <div class="row gx-2">
              <div class="col-12" id="programContainer">
                <select class="form-select" name="program" id="programSelect" required>
                  <option selected disabled>PROGRAM</option>
                </select>
              </div>
              <div class="col-6 d-none" id="specializationContainer">
                <select class="form-select" name="specialization" id="specializationSelect">
                  <option selected disabled>SPECIALIZATION</option>
                </select>
              </div>
            </div>
            
            <!-- Hidden specialization field -->
            <input type="hidden" name="specialization" id="hiddenSpecialization" value="4">
            
            <!-- Password Fields -->
            <input type="password" class="form-control" name="password" id="password" placeholder="PASSWORD" required>
            <input type="password" class="form-control" name="confirm_password" id="confirmPassword" placeholder="CONFIRM PASSWORD" required>
            
            <!-- Submit Button -->
            <div class="d-grid mt-2">
              <button type="submit" class="btn btn-primary">SIGN UP</button>
            </div>
          </form>
          
          <div class="text-center signup-link">
            Have an account? <a href="Student/Student_Login.php">Sign In.</a>
          </div>
          <div class="faculty-link">
            <a href="#">Go to Faculty Portal</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      var schoolSelect = document.getElementById('schoolSelect');
      var otherInput = document.getElementById('otherSchoolInput');
      schoolSelect.addEventListener('change', function() {
        if (schoolSelect.value === 'Other') {
          otherInput.classList.remove('d-none');
          otherInput.required = true;
        } else {
          otherInput.classList.add('d-none');
          otherInput.required = false;
          otherInput.value = '';
        }
      });
    });

    document.addEventListener('DOMContentLoaded', function() {
        const programSelect = document.getElementById('programSelect');
        const specializationSelect = document.getElementById('specializationSelect');
        const hiddenSpecialization = document.getElementById('hiddenSpecialization');
        
        // Fetch programs and specializations
        fetch('api/get_programs.php')
            .then(response => response.json())
            .then(data => {
                data.programs.forEach(program => {
                    const option = document.createElement('option');
                    option.value = program.programid;
                    option.textContent = program.program_name;
                    programSelect.appendChild(option);
                });

                const specializations = data.specializations;
                
                programSelect.addEventListener('change', function() {
                    const programContainer = document.getElementById('programContainer');
                    const specializationContainer = document.getElementById('specializationContainer');
                    
                    while (specializationSelect.options.length > 1) {
                        specializationSelect.remove(1);
                    }

                    const selectedProgramId = this.value;
                    const programSpecializations = specializations.filter(
                        s => s.programid === selectedProgramId
                    );
                    
                    if (programSpecializations.length > 0) {
                        programSpecializations.forEach(spec => {
                            const option = document.createElement('option');
                            option.value = spec.specializationid;
                            option.textContent = spec.specialization_name;
                            specializationSelect.appendChild(option);
                        });
                        
                        programContainer.classList.remove('col-12');
                        programContainer.classList.add('col-6');
                        specializationContainer.classList.remove('d-none');
                        specializationSelect.required = true;

                        hiddenSpecialization.disabled = true;
                        
                        specializationSelect.options[0].value = "";
                    } 
                    
                    else {
                        programContainer.classList.remove('col-6');
                        programContainer.classList.add('col-12');
                        specializationContainer.classList.add('d-none');
                        specializationSelect.required = false;
                        
                        hiddenSpecialization.disabled = false;
                        hiddenSpecialization.value = '0';
                        console.log('Program has no specializations, using hidden field with value: 0');
                    }
                });
            });
    });

    document.getElementById('signupForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirmPassword').value;

        const schoolSelect = document.getElementById('schoolSelect');
        const otherSchoolInput = document.getElementById('otherSchoolInput');
        let schoolValue = schoolSelect.value;

        if (schoolValue === 'Other' && otherSchoolInput.value.trim()) {
            schoolValue = otherSchoolInput.value.trim();
            console.log('Using custom school name:', schoolValue);
        } else if (schoolValue === 'Other' && !otherSchoolInput.value.trim()) {
            Swal.fire({
                icon: 'error',
                title: 'Missing Information',
                text: 'Please enter your school name'
            });
            otherSchoolInput.focus();
            return;
        }
        
        console.log('Final school value:', schoolValue);
        
        const specializationSelect = document.getElementById('specializationSelect');
        const hiddenSpecialization = document.getElementById('hiddenSpecialization');
        
        let specializationValue;
        if (!hiddenSpecialization.disabled) {
            console.log('Using hidden specialization value:', specializationValue);
        } else if (specializationSelect.value && specializationSelect.value !== "SPECIALIZATION") {
            specializationValue = specializationSelect.value;
            console.log('Using select specialization value:', specializationValue);
        } else {
            specializationValue = '4';  
            console.log('Using default specialization value:', specializationValue);
        }
        
        const formData = new FormData(this);
        
        formData.set('specialization', specializationValue);
        formData.set('school', schoolValue);
        

        if (otherSchoolInput.classList.contains('d-none')) {
            formData.delete('other_school');
        }
        
        console.log('Form data being submitted:');
        for(let pair of formData.entries()) {
            console.log(pair[0] + ': ' + pair[1]);
        }
        
        if (password !== confirmPassword) {
            Swal.fire({
                icon: 'error',
                title: 'Password Mismatch',
                text: 'Passwords do not match'
            });
            return;
        }
        
        Swal.fire({
            title: 'Processing...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        fetch('process_signup.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);
            
            if (!response.ok) {
                throw new Error(`Server responded with status: ${response.status} - ${response.statusText}`);
            }
            
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error(`Expected JSON response but got ${contentType || 'unknown content type'}`);
            }
            
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: 'Registration completed successfully',
                    confirmButtonText: 'Go to Login'
                }).then(() => {
                    window.location.href = 'Student/Student_Login.php';
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Registration Failed',
                    text: data.message
                });
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Registration Error',
                text: `Error details: ${error.message || 'Unknown error'}. Please check the console for more information.`,
                footer: 'This might be caused by a server issue or invalid JSON response'
            });
            
            console.error('Error stack:', error.stack);
        });
    });
  </script>
</body>
</html>
