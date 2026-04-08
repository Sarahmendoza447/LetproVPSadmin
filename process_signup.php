<?php
    ini_set('display_errors', 0);
    error_reporting(E_ALL);

    function handle_error($errno, $errstr, $errfile, $errline) {
        $error_message = "PHP Error [$errno]: $errstr in $errfile on line $errline";
        error_log($error_message);
        
        echo json_encode([
            'success' => false,
            'message' => 'Server error occurred. Please try again later.',
            'debug' => $error_message
        ]);
        exit();
    }

    set_error_handler('handle_error');

    session_start();
    include('db_connect.php'); 

    header('Content-Type: application/json');

    $email      = trim($_POST['email'] ?? '');
    $lastname   = trim($_POST['lastname'] ?? '');
    $firstname  = trim($_POST['firstname'] ?? '');
    $mi         = trim($_POST['mi'] ?? '');
    $gender     = trim($_POST['gender'] ?? '');
    $school     = trim($_POST['school'] ?? '');
    $programid  = (int)($_POST['program'] ?? 0);
    $specializationid = (int)($_POST['specialization'] ?? 0);
    $password   = $_POST['password'] ?? '';
    $role       = trim($_POST['role'] ?? 'student'); 
    $acc_date   = date('Y-m-d');

    $logData = "Signup Data: " . 
            "Email: $email, " .
            "Name: $lastname, $firstname $mi, " .
            "Gender: $gender, " . 
            "School: $school, " .
            "Program ID: $programid, " .
            "Specialization ID: $specializationid, " .
            "Role: $role, " .
            "Signup Date: $acc_date";
    error_log($logData);

    $missingFields = [];
    if (!$email) $missingFields[] = 'email';
    if (!$lastname) $missingFields[] = 'lastname';
    if (!$firstname) $missingFields[] = 'firstname';
    if (!$gender) $missingFields[] = 'gender';
    if (!$school) $missingFields[] = 'school';
    if ($programid === null || $programid === '') $missingFields[] = 'program'; 
    if ($specializationid === null || $specializationid === '') $missingFields[] = 'specialization'; 
    if (empty($password)) $missingFields[] = 'password';

    if (!empty($missingFields)) {
        $missingFieldsStr = implode(', ', $missingFields);
        error_log("Signup validation failed - Missing fields: " . $missingFieldsStr);
        
        echo json_encode([
            'success' => false,
            'message' => 'Please fill in all required fields.',
            'missing' => $missingFields
        ]);
        exit();
    }

    $sql = "SELECT userid FROM USER WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Email already registered.'
        ]);
        exit();
    }
    $stmt->close();

    // Hash the password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $sql = "INSERT INTO USER (
                programid, specializationid, email, password, 
                acc_date, lname, fname, mi, sex, 
                organization, role
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "iisssssssss",
        $programid,
        $specializationid,
        $email,
        $hashedPassword,
        $acc_date,
        $lastname,
        $firstname,
        $mi,
        $gender,
        $school,
        $role
    );

    try {
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Registration successful.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Registration failed: ' . $stmt->error
            ]);
        }
    } catch (Exception $e) {
        error_log("Exception: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'An error occurred during registration.',
            'debug' => $e->getMessage()
        ]);
        exit();
    }

    $stmt->close();
    $conn->close();
?>