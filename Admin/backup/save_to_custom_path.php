<?php
// save_to_custom_path.php
// Separate backend handler for saving backups to custom server path
session_start();

// Check admin authentication
function is_admin_logged_in() {
    return (isset($_SESSION['loggedin']) && $_SESSION['loggedin']) || isset($_SESSION['admin_id']) || isset($_SESSION['admin_accountid']);
}

if (!is_admin_logged_in()) {
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success'=>false,'message'=>'Invalid JSON input']);
    exit;
}

// Required parameters
if (!isset($input['source_file']) || !isset($input['custom_path'])) {
    echo json_encode(['success'=>false,'message'=>'Missing required parameters: source_file and custom_path']);
    exit;
}

$sourceFile = $input['source_file'];
$customPath = rtrim($input['custom_path'], DIRECTORY_SEPARATOR);
$fileName = basename($sourceFile);
$destination = $customPath . DIRECTORY_SEPARATOR . $fileName;

// Validate source file exists
if (!file_exists($sourceFile)) {
    echo json_encode(['success'=>false,'message'=>'Source backup file not found','source'=>$sourceFile]);
    exit;
}

// Check if custom path directory exists
if (!is_dir($customPath)) {
    echo json_encode(['success'=>false,'message'=>'Custom path directory does not exist','path'=>$customPath,'suggestion'=>'Create the directory first or check the path']);
    exit;
}

// Check if custom path is writable
if (!is_writable($customPath)) {
    // Try to get more details about permissions
    $perms = fileperms($customPath);
    $permsOctal = substr(sprintf('%o', $perms), -4);
    echo json_encode([
        'success'=>false,
        'message'=>'Custom path directory is not writable',
        'path'=>$customPath,
        'permissions'=>$permsOctal,
        'owner'=>function_exists('posix_getpwuid') ? posix_getpwuid(fileowner($customPath))['name'] : 'unknown',
        'suggestion'=>'Change directory permissions to 755 or 777 using File Manager or FTP client'
    ]);
    exit;
}

// Check if destination file already exists
if (file_exists($destination)) {
    echo json_encode([
        'success'=>false,
        'message'=>'A backup file with this name already exists in the custom path',
        'existing_file'=>$destination,
        'suggestion'=>'Delete the old file or the system will create a new timestamped backup'
    ]);
    exit;
}

// Attempt to copy the file
$copyResult = @copy($sourceFile, $destination);

if ($copyResult) {
    // Verify the file was actually copied and has the correct size
    if (file_exists($destination) && filesize($destination) === filesize($sourceFile)) {
        // Optionally delete the source file from temp if it's not needed
        // @unlink($sourceFile);
        
        // Update metadata if this is a full database backup
        $db_type = isset($input['db_type']) ? $input['db_type'] : null;
        if ($db_type === 'full') {
            $metaFile = __DIR__ . DIRECTORY_SEPARATOR . 'db_last_backup.json';
            $meta = [];
            if (is_file($metaFile)) {
                $meta = json_decode(file_get_contents($metaFile), true);
                if (!is_array($meta)) $meta = [];
            }
            
            // Get current timestamp in Philippine time
            try {
                $dt = new DateTime('now', new DateTimeZone('Asia/Manila'));
                $timestamp = $dt->format('Y-m-d H:i:s');
                
                // Track by destination path
                if (!isset($meta['destinations'])) {
                    $meta['destinations'] = [];
                }
                $meta['destinations'][$customPath] = [
                    'last_full_backup' => $timestamp,
                    'file' => $fileName,
                    'saved_at' => $timestamp
                ];
                
                // Also update global last_full_backup for download destination compatibility
                $meta['last_full_backup'] = $timestamp;
                $meta['last_full_backup_local'] = $timestamp;
                
                file_put_contents($metaFile, json_encode($meta, JSON_PRETTY_PRINT));
            } catch (Exception $e) {
                // Continue even if metadata update fails
            }
        }
        
        echo json_encode([
            'success'=>true,
            'message'=>'Backup successfully saved to custom path',
            'file'=>$destination,
            'size'=>filesize($destination),
            'path'=>$customPath
        ]);
    } else {
        echo json_encode([
            'success'=>false,
            'message'=>'File was copied but verification failed',
            'destination'=>$destination
        ]);
    }
} else {
    // Get the last error
    $error = error_get_last();
    echo json_encode([
        'success'=>false,
        'message'=>'Failed to copy backup to custom path',
        'source'=>$sourceFile,
        'destination'=>$destination,
        'error'=>$error ? $error['message'] : 'Unknown error',
        'php_user'=>get_current_user(),
        'suggestion'=>'Check directory permissions and ensure PHP has write access'
    ]);
}
?>
