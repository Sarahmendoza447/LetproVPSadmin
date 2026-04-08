<?php
// Backup UI for Admin (improved UX)
// This UI supports backing up the Database (preferred) or project files.
session_start();
// flexible admin check: accept multiple session keys used across the app
function is_admin_logged_in() {
    return (isset($_SESSION['loggedin']) && $_SESSION['loggedin']) || isset($_SESSION['admin_id']) || isset($_SESSION['admin_accountid']);
}
// require admin session
if (!is_admin_logged_in()) {
    header('Location: ../../index.php');
    exit();
}
$projectRoot = realpath(__DIR__ . '/..\\..');   
$items = [];
if ($projectRoot && is_dir($projectRoot)) {
    $dh = opendir($projectRoot);
    while (($entry = readdir($dh)) !== false) {
        if ($entry === '.' || $entry === '..') continue;
        $full = $projectRoot . DIRECTORY_SEPARATOR . $entry;
        if (is_dir($full)) {
            $items[] = $entry;
        }
    }
    closedir($dh);
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Admin Backup</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="../../assets/css/admin_materials.css?v=2.1">
    <style>
        /* Radio button tinting: use accent-color when supported, and provide a checked fallback */
        .form-check-input {
            accent-color: var(--primary-color, #03324a);
        }
        .form-check-input:checked {
            background-color: var(--primary-color, #03324a) !important;
            border-color: var(--primary-color, #03324a) !important;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-upper">
            <div class="logo">
                <img src="../../assets/images/letpro.png" alt="LET PRO Logo">
            </div>
        </div>
        <div class="sidebar-lower">
            <div class="profile-section">
                <div class="profile-pic"><i class="bi bi-person"></i></div>
                <div class="profile-name">
                    <?php
                        require_once '../../db_connect.php';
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
                <a class="nav-link" href="../Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="../Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="../Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="../StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="../Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                        <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownBackup" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdownBackup" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="../Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
                            <li><a class="dropdown-item active" href="backup.php"><i class="bi bi-hdd me-2"></i>Backup</a></li>
                            <li><a class="dropdown-item" href="../advance_settings/advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
                            <li><a class="dropdown-item" href="../terms_and_agreements.php"><i class="bi bi-file-earmark-ruled me-2"></i>Terms and Agreements</a></li>
                            <li><a class="dropdown-item" href="../policy.php"><i class="bi bi-file-earmark-ruled me-2"></i>Privacy Policy</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="nav-divider" style="margin-top:20px;"></div>
            <a class="logout mt-auto" href="../../index.php"><i class="bi bi-box-arrow-left"></i><span>LOG OUT</span></a>
        </div>
    </div>
    <div class="main-content">
        <div class="materials-header">
            <div class="materials-title-card">
                <div class="materials-title">Backup Manager</div>
            </div>
        </div>
        <div class="container">
            
            <div class="card mb-3">
                <div class="card-body">
                    <h5>Create a Database Backup</h5>
                    <form id="backupForm">
                        <input type="hidden" name="target" value="database">

                <div id="dbOptions" class="mb-3">
                    <label class="form-label">Database Backup Type</label>
                    <div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="db_type" id="db_full" value="full" checked>
                            <label class="form-check-label" for="db_full">Full backup (entire database)</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="db_type" id="db_incr" value="incremental">
                            <label class="form-check-label" for="db_incr">Incremental (changes since last DB backup)</label>
                        </div>
                    </div>
                
                </div>

                <div class="mb-3">
                    <label class="form-label">Destination</label>
                    <select id="destination" class="form-select">
                        <option value="download">Download to my computer</option>
                        <option value="custom">Save to a custom server path (absolute path)</option>
                    </select>
                    <div class="form-text">Choose where the backup should be stored.</div>
                </div>

                <div id="customPath" class="mb-3" style="display:none;">
                    <label class="form-label">Custom server path (absolute)</label>
                    <input id="custom_path" class="form-control" placeholder="e.g. C:\\backups\\Thesis or /var/backups/thesis">
                    <div class="form-text">Server must have write permission to this folder. Use absolute paths only.</div>
                </div>



                <!-- Files/project folders option removed per request -->

                <button class="btn btn-primary mt-2" id="createBtn" style="background-color: #03324a; border-color: #03324a;">Create Backup</button>
            </form>
        </div>
    </div>

    <!-- Existing Backups list removed per request; backups are handled in-modal during creation -->

    <div id="alertArea"></div>
</div>

<!-- Settings dropdown used instead of modal -->

<script>
<?php
// Expose the last full backup timestamp to the frontend so the UI can show why there are no changes.
$metaPath = realpath(__DIR__ . '/db_last_backup.json');
$lastFull = '';
if ($metaPath && file_exists($metaPath)) {
    $raw = @file_get_contents($metaPath);
    if ($raw) {
        $j = json_decode($raw, true);
        if (is_array($j) && !empty($j['last_full_backup'])) {
            // store as-is (PH local). Frontend will display it.
            $lastFull = $j['last_full_backup'];
        }
    }
}
// make safe for JS
$jsLast = '';
if ($lastFull !== '') {
    $jsLast = str_replace("\n", ' ', trim($lastFull));
    $jsLast = addslashes($jsLast);
}
echo "window.__lastFullBackup = '" . $jsLast . "';\n";
?>
// UI wiring (Files/project option removed; this page only supports Database backups)
// show/hide DB options is not needed because Database is the only target

// destination wiring
const destination = document.getElementById('destination');
if (destination) {
    destination.addEventListener('change', ()=>{
        const val = destination.value;
        document.getElementById('customPath').style.display = val === 'custom' ? 'block' : 'none';
    });
}

// Existing backups listing removed (handled in-modal)

// Save a server file by opening a native save dialog (File System Access API) when available.
async function saveFileFromServer(fname){
    const url = 'download.php?file=' + encodeURIComponent(fname);
    try{
        // If browser supports the File System Access API, request file handle BEFORE fetch (to preserve user gesture)
        let handle = null;
        if (window.showSaveFilePicker) {
            try {
                const opts = {
                    suggestedName: fname,
                    types: [{
                        description: 'Backup file',
                        accept: {'application/octet-stream': ['.zip', '.sql', '.gz', '.tar', '.bak']}
                    }]
                };
                handle = await window.showSaveFilePicker(opts);
            } catch(pickerErr) {
                // User cancelled picker, fall through to normal download
                if (pickerErr.name !== 'AbortError') throw pickerErr;
            }
        }

        const resp = await fetch(url);
        if(!resp.ok) throw new Error('Server returned ' + resp.status);
        const blob = await resp.blob();

        if (handle) {
            const writable = await handle.createWritable();
            await writable.write(blob);
            await writable.close();
            await Swal.fire({title:'Saved', text:'Backup saved to chosen location', icon:'success'});
            return true;
        }

        // Fallback: download via temporary anchor
        const objUrl = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = objUrl;
        a.download = fname;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(objUrl);
        await Swal.fire({title:'Download started', text:'File is downloading (check your browser download folder).', icon:'info'});
        return true;
    } catch(err){
        await Swal.fire({title:'Error', text: err.message || 'Failed to download file', icon:'error'});
        return false;
    }
}

// deleteBackup removed

    document.getElementById('backupForm').addEventListener('submit', async function(e){
    e.preventDefault();
    // The UI is DB-only and uses a hidden input for target; fall back to 'database' if missing.
    const targetInput = document.querySelector('input[name="target"]');
    const target = targetInput ? targetInput.value : 'database';
    const payload = { target };

    // Only database backups are supported from UI
    payload.db_type = document.querySelector('input[name="db_type"]:checked').value;
    // destination for database backups
    payload.destination = document.getElementById('destination').value;
    if (payload.destination === 'custom') payload.custom_path = document.getElementById('custom_path').value.trim();

    document.getElementById('createBtn').disabled = true;
    // Step 1: preview size
    let previewResp;
    try{
          const res = await fetch('create_backup.php', {method:'POST', credentials: 'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify(Object.assign({}, payload, {preview:true}))});
        previewResp = await res.json();
    } catch(err){
        document.getElementById('createBtn').disabled = false;
        await Swal.fire({title:'Error', text: 'Could not contact server for preview', icon:'error'});
        return;
    }
    if(!previewResp.success){
        document.getElementById('createBtn').disabled = false;
        await Swal.fire({title:'Error', text: previewResp.message || 'Preview failed', icon:'error'});
        return;
    }

    // If server reports there are no changes since last full backup, show a simple OK dialog
    if (previewResp.no_changes) {
        document.getElementById('createBtn').disabled = false;
        await Swal.fire({
            title: 'Nothing to back up',
            html: (previewResp.message ? previewResp.message : 'Nothing modified since last full backup.') + '<div class="mt-2"><small>Last full backup: <strong>' + (window.__lastFullBackup || 'unknown') + '</strong></small></div>',
            icon: 'info',
            confirmButtonText: 'OK'
        });
        return;
    }

    // Ask for admin password and confirm
    const sizeStr = previewResp.human || (previewResp.size ? (previewResp.size + ' bytes') : 'unknown size');
    const note = previewResp.note ? ('<div class="text-muted">' + previewResp.note + '</div>') : '';
    const confirmRes = await Swal.fire({
        title: 'Confirm backup',
        html: `<div>Estimated download size: <strong>${sizeStr}</strong></div>${note}<div class="mt-2">Enter admin password to proceed:</div>`,
        input: 'password',
        inputPlaceholder: 'Admin password',
        showCancelButton: true,
        confirmButtonText: 'Start backup',
        showLoaderOnConfirm: true,
            preConfirm: async (pwd) => {
            if (!pwd) { Swal.showValidationMessage('Admin password is required'); return; }
            // attach password and perform actual create
            payload.admin_password = pwd;
            try{
                const r = await fetch('create_backup.php', {method:'POST', credentials: 'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload)});
                const text = await r.text();
                // try parse JSON, otherwise return server text for debugging
                try {
                    const j = JSON.parse(text);
                    return j;
                } catch(parseErr) {
                    return {success:false, message: 'Server returned non-JSON response: ' + (text ? text.substring(0,1000) : '[empty]')};
                }
            } catch(err){
                return {success:false, message: 'Network error during backup: ' + (err && err.message ? err.message : '')};
            }
        },
        allowOutsideClick: () => !Swal.isLoading()
    });

    document.getElementById('createBtn').disabled = false;

    if (!confirmRes || !confirmRes.value) {
        // cancelled
        return;
    }

    const data = confirmRes.value;
    if(!data.success){
        await Swal.fire({title:'Error', text: data.message || 'Backup failed', icon:'error'});
        return;
    }

    // Handle custom path save separately
    if (data.needs_custom_save) {
        try {
            const saveRes = await fetch('save_to_custom_path.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    source_file: data.source_path,
                    custom_path: data.custom_path,
                    db_type: payload.db_type  // Pass backup type for metadata tracking
                })
            });
            const saveData = await saveRes.json();
            if (saveData.success) {
                await Swal.fire({title:'Success', html: `Backup saved to:<br><strong>${saveData.file}</strong>`, icon:'success'});
            } else {
                await Swal.fire({title:'Error', html: saveData.message + (saveData.suggestion ? '<br><br><small>' + saveData.suggestion + '</small>' : ''), icon:'error'});
            }
        } catch(err) {
            await Swal.fire({title:'Error', text: 'Failed to save to custom path: ' + err.message, icon:'error'});
        }
        return;
    }

    // If server indicates the create operation resulted in no changes (edge-case), show OK and stop
    if (data.no_changes) {
        await Swal.fire({
            title: 'Nothing to back up',
            html: (data.message ? data.message : 'Nothing modified since last full backup.') + '<div class="mt-2"><small>Last full backup: <strong>' + (window.__lastFullBackup || 'unknown') + '</strong></small></div>',
            icon: 'info',
            confirmButtonText: 'OK'
        });
        return;
    }

    // Show modal with size and estimated download time and a Download button
    const bytes = previewResp.size || 0;
    const speedMBs = 5; // estimate download speed in MB/s for time estimate
    const seconds = bytes / (speedMBs * 1024 * 1024);
    function formatTime(sec){
        sec = Math.max(0, Math.round(sec));
        if (sec < 60) return sec + 's';
        const m = Math.floor(sec/60); const s = sec % 60;
        if (m < 60) return `${m}m ${s}s`;
        const h = Math.floor(m/60); const mm = m % 60;
        return `${h}h ${mm}m`;
    }
    const timeStr = bytes ? formatTime(seconds) : 'unknown';
    const sizeStr2 = previewResp.human || (bytes + ' bytes');

    await Swal.fire({
        title: 'Backup ready',
        html: `<div>Estimated size: <strong>${sizeStr2}</strong></div><div>Estimated download time (approx): <strong>${timeStr}</strong></div><div class="mt-2 text-muted">Click Download to save the backup to your computer.</div>`,
        showCancelButton: true,
        confirmButtonText: 'Download',
        cancelButtonText: 'Close',
        showLoaderOnConfirm: true,
        preConfirm: async () => {
            // download the file and keep modal open until done
            const ok = await saveFileFromServer(data.file);
            if (!ok) throw new Error('Download failed');
            // Notify server that download was successful so it can update metadata
            if (payload.db_type === 'full') {
                try {
                    await fetch('create_backup.php', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({action: 'confirm_download', file: data.file, db_type: 'full'})
                    });
                } catch(e) {
                    // ignore errors - metadata update is not critical
                }
            }
            return true;
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then(() => {
        // Handle success - user clicked confirm or cancel
    }).catch(() => {
        // Handle cancellation or errors
    });
    return;
});

// Note: Existing backups list removed; UI no longer auto-refreshes a server list.
</script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/theme.js"></script>
</body>
</html>

