<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo '<tr><td colspan="5" class="text-center text-danger">Access denied</td></tr>';
    exit();
}

require_once '../../db_connect.php';

$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$institution = isset($_GET['institution']) ? trim($_GET['institution']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$year = isset($_GET['year']) ? trim($_GET['year']) : '';
$month = isset($_GET['month']) ? trim($_GET['month']) : '';
$day = isset($_GET['day']) ? trim($_GET['day']) : '';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : '';

$sql = "SELECT a.accountid, a.email, a.role, a.acc_date, a.status,
               ad.lname AS admin_lname, ad.fname AS admin_fname, ad.mi AS admin_mi,
               f.lname AS faculty_lname, f.fname AS faculty_fname, f.mi AS faculty_mi, f.institution AS faculty_institution,
               s.lname AS student_lname, s.fname AS student_fname, s.mi AS student_mi,
               o.lname AS outsider_lname, o.fname AS outsider_fname, o.mi AS outsider_mi, o.organization AS outsider_organization,
               a.password
        FROM account a
        LEFT JOIN admin ad ON a.accountid = ad.accountid
        LEFT JOIN faculty f ON a.accountid = f.accountid
        LEFT JOIN student s ON a.accountid = s.accountid
        LEFT JOIN outsider o ON a.accountid = o.accountid";

$where = [];

if ($category !== '') {
    $categoryEsc = $conn->real_escape_string($category);
    $where[] = "a.role = '$categoryEsc'";
}

if ($status !== '') {
    $statusEsc = $conn->real_escape_string($status);
    $where[] = "a.status = '$statusEsc'";
}

if ($institution !== '') {
    $institutionEsc = $conn->real_escape_string($institution);
    $where[] = "("
        . "(a.role IN ('Admin', 'Student') AND '$institutionEsc' = 'BatStateU - TNEU ARASOF-Nasugbu')"
        . " OR (a.role IN ('Faculty', 'Outside Faculty') AND f.institution = '$institutionEsc')"
        . " OR (a.role = 'Outsider' AND o.organization = '$institutionEsc')"
        . ")";
}

if ($year !== '' || $month !== '' || $day !== '') {
    $dateParts = [];
    if ($year !== '') $dateParts[] = $year;
    if ($month !== '') $dateParts[] = $month;
    if ($day !== '') $dateParts[] = $day;
    
    $datePattern = implode('-', $dateParts);
    $where[] = "a.acc_date LIKE '" . $conn->real_escape_string($datePattern) . "%'";
}

if ($search !== '') {
    $searchEsc = $conn->real_escape_string($search);
    $where[] = "("
        . "CONCAT_WS(' ', ad.fname, ad.mi, ad.lname) LIKE '%$searchEsc%'"
        . " OR CONCAT_WS(' ', f.fname, f.mi, f.lname) LIKE '%$searchEsc%'"
        . " OR CONCAT_WS(' ', s.fname, s.mi, s.lname) LIKE '%$searchEsc%'"
        . " OR CONCAT_WS(' ', o.fname, o.mi, o.lname) LIKE '%$searchEsc%'"
        . " OR a.email LIKE '%$searchEsc%'"
        . ")";
}

if (count($where) > 0) {
    $sql .= " WHERE " . implode(' AND ', $where);
    $sql .= " AND a.status != 'Pending'";
} else {
    $sql .= " WHERE a.status != 'Pending'";
}

// Add sorting
$orderBy = "ORDER BY ";
switch ($sort) {
    case 'name_asc':
        $orderBy .= "COALESCE(ad.fname, f.fname, s.fname, o.fname) ASC, COALESCE(ad.lname, f.lname, s.lname, o.lname) ASC";
        break;
    case 'name_desc':
        $orderBy .= "COALESCE(ad.fname, f.fname, s.fname, o.fname) DESC, COALESCE(ad.lname, f.lname, s.lname, o.lname) DESC";
        break;
    case 'role_asc':
        $orderBy .= "a.role ASC";
        break;
    case 'role_desc':
        $orderBy .= "a.role DESC";
        break;
    case 'institution_asc':
        $orderBy .= "CASE 
            WHEN a.role IN ('Admin', 'Student') THEN 'BatStateU - TNEU ARASOF-Nasugbu'
            WHEN a.role IN ('Faculty', 'Outside Faculty') THEN COALESCE(f.institution, 'Not specified')
            WHEN a.role = 'Outsider' THEN COALESCE(o.organization, 'Not specified')
            ELSE 'Unknown'
        END ASC";
        break;
    case 'institution_desc':
        $orderBy .= "CASE 
            WHEN a.role IN ('Admin', 'Student') THEN 'BatStateU - TNEU ARASOF-Nasugbu'
            WHEN a.role IN ('Faculty', 'Outside Faculty') THEN COALESCE(f.institution, 'Not specified')
            WHEN a.role = 'Outsider' THEN COALESCE(o.organization, 'Not specified')
            ELSE 'Unknown'
        END DESC";
        break;
    case 'date_asc':
        $orderBy .= "a.acc_date ASC";
        break;
    case 'date_desc':
        $orderBy .= "a.acc_date DESC";
        break;
    case 'status_asc':
        $orderBy .= "a.status ASC";
        break;
    case 'status_desc':
        $orderBy .= "a.status DESC";
        break;
    default:
        $orderBy .= "COALESCE(ad.fname, f.fname, s.fname, o.fname) ASC, COALESCE(ad.lname, f.lname, s.lname, o.lname) ASC";
}

if ($sort !== '') {
    $sql .= " " . $orderBy;
}

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // name based on role
        $name = '';
        $institution = '';
        $role = strtolower($row['role']);
        
        if ($role === 'admin') {
            $mi = $row['admin_mi'] ? $row['admin_mi'] . '.' : '';
            $name = trim($row['admin_fname'] . ' ' . $mi . ' ' . $row['admin_lname']);
            $institution = 'BatStateU - TNEU ARASOF-Nasugbu';
        } elseif ($role === 'faculty' || $role === 'outside faculty') {
            $mi = $row['faculty_mi'] ? $row['faculty_mi'] . '.' : '';
            $name = trim($row['faculty_fname'] . ' ' . $mi . ' ' . $row['faculty_lname']);
            $institution = $row['faculty_institution'] ?: 'Not specified';
        } elseif ($role === 'student') {
            $mi = $row['student_mi'] ? $row['student_mi'] . '.' : '';
            $name = trim($row['student_fname'] . ' ' . $mi . ' ' . $row['student_lname']);
            $institution = 'BatStateU - TNEU ARASOF-Nasugbu';
        } elseif ($role === 'outsider') {
            $mi = $row['outsider_mi'] ? $row['outsider_mi'] . '.' : '';
            $name = trim($row['outsider_fname'] . ' ' . $mi . ' ' . $row['outsider_lname']);
            $institution = $row['outsider_organization'] ?: 'Not specified';
        } else {
            $name = $row['email'];
            $institution = 'Unknown';
        }
        
        $row_status = $row['status'];
        
        // Determine display role
        $displayRole = $row['role'];
        if (strtolower($row['role']) === 'outsider' || strtolower($row['role']) === 'outside faculty') {
            $displayRole = 'Others';
        }
        
        echo "<tr style='cursor:pointer;' class='user-row' data-userid='" . $row['accountid'] . "' data-role='" . strtolower($row['role']) . "'>
            <td>" . htmlspecialchars($name) . "</td>
            <td>" . htmlspecialchars(ucfirst($displayRole)) . "</td>
            <td>" . htmlspecialchars($institution) . "</td>
            <td>" . htmlspecialchars($row['acc_date']) . "</td>
            <td>" . htmlspecialchars($row_status) . "</td>
        </tr>";
    }
} else {
    echo '<tr><td colspan="5" class="text-center">No accounts found matching your criteria.</td></tr>';
}
?>
