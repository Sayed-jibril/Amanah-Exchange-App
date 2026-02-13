<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$message = '';
$error = '';

// Create backups directory if not exists
$backup_dir = __DIR__ . '/../backups/';
if (!file_exists($backup_dir)) {
    mkdir($backup_dir, 0755, true);
}

// Handle backup creation
if (isset($_GET['action']) && $_GET['action'] == 'create') {
    $type = $_GET['type'] ?? 'full';
    
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '_' . $type . '.sql';
    $filepath = $backup_dir . $filename;
    
    // Get database configuration
    $config = require __DIR__ . '/../config/database.php';
    
    // Build mysqldump command
    $command = sprintf(
        'mysqldump --host=%s --user=%s --password=%s %s %s > %s',
        escapeshellarg($config['host']),
        escapeshellarg($config['username']),
        escapeshellarg($config['password']),
        escapeshellarg($config['dbname']),
        $type == 'structure' ? '--no-data' : '',
        escapeshellarg($filepath)
    );
    
    system($command, $return_code);
    
    if ($return_code === 0) {
        logActivity($_SESSION['user_id'], 'CREATE_BACKUP', 'backup', 0, null, json_encode(['filename' => $filename, 'type' => $type]));
        $message = 'Backup created successfully: ' . $filename;
    } else {
        $error = 'Failed to create backup. Please check permissions.';
    }
}

// Handle backup download
if (isset($_GET['download'])) {
    $filename = basename($_GET['download']);
    $filepath = $backup_dir . $filename;
    
    if (file_exists($filepath)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }
}

// Handle backup deletion
if (isset($_GET['delete'])) {
    $filename = basename($_GET['delete']);
    $filepath = $backup_dir . $filename;
    
    if (file_exists($filepath) && unlink($filepath)) {
        logActivity($_SESSION['user_id'], 'DELETE_BACKUP', 'backup', 0, null, json_encode(['filename' => $filename]));
        $message = 'Backup deleted successfully';
    } else {
        $error = 'Failed to delete backup';
    }
}

// Get list of backups
$backups = [];
if (is_dir($backup_dir)) {
    $files = scandir($backup_dir, SCANDIR_SORT_DESCENDING);
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) == 'sql') {
            $filepath = $backup_dir . $file;
            $backups[] = [
                'filename' => $file,
                'size' => filesize($filepath),
                'date' => filemtime($filepath),
                'type' => strpos($file, '_full') !== false ? 'Full' : (strpos($file, '_structure') !== false ? 'Structure' : 'Custom')
            ];
        }
    }
}

// Get database stats
$stats_query = "SELECT 
                    SUM(data_length + index_length) as total_size,
                    COUNT(*) as table_count
                FROM information_schema.tables 
                WHERE table_schema = DATABASE()";
$stmt = $db->prepare($stats_query);
$stmt->execute();
$db_stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup & Restore - Admin</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>

<body>
    <?php include __DIR__ . '/../includes/admin-header.php'; ?>
    <?php include __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <div style="padding: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div>
                <h1>Backup & Restore</h1>
                <p style="color: var(--gray);">Manage database backups and system recovery</p>
            </div>
        </div>

        <?php if($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Database Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-label">Database Size</div>
                <div class="stat-value"><?php echo formatBytes($db_stats['total_size'] ?? 0); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-label">Tables</div>
                <div class="stat-value"><?php echo number_format($db_stats['table_count'] ?? 0); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💾</div>
                <div class="stat-label">Backups</div>
                <div class="stat-value"><?php echo count($backups); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🕐</div>
                <div class="stat-label">Last Backup</div>
                <div class="stat-value" style="font-size: 16px;">
                    <?php echo !empty($backups) ? date('d/m/Y H:i', $backups[0]['date']) : 'Never'; ?>
                </div>
            </div>
        </div>

        <!-- Create Backup -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">💾 Create New Backup</h2>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                <div class="backup-card">
                    <div style="font-size: 48px; margin-bottom: 20px;">📦</div>
                    <h3 style="margin-bottom: 10px;">Full Backup</h3>
                    <p style="color: var(--gray); margin-bottom: 20px;">Complete database backup including all tables
                        and data</p>
                    <a href="?action=create&type=full" class="btn btn-primary"
                        onclick="return confirm('Create full database backup? This may take a few minutes.')">
                        Create Full Backup
                    </a>
                </div>

                <div class="backup-card">
                    <div style="font-size: 48px; margin-bottom: 20px;">📐</div>
                    <h3 style="margin-bottom: 10px;">Structure Only</h3>
                    <p style="color: var(--gray); margin-bottom: 20px;">Backup table structures without data (schema
                        only)</p>
                    <a href="?action=create&type=structure" class="btn"
                        onclick="return confirm('Create structure-only backup?')">
                        Create Structure Backup
                    </a>
                </div>

                <div class="backup-card">
                    <div style="font-size: 48px; margin-bottom: 20px;">⚙️</div>
                    <h3 style="margin-bottom: 10px;">Custom Backup</h3>
                    <p style="color: var(--gray); margin-bottom: 20px;">Select specific tables to backup</p>
                    <button onclick="showCustomBackup()" class="btn">Configure Backup</button>
                </div>
            </div>
        </div>

        <!-- Existing Backups -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2>📁 Existing Backups</h2>
                <span class="badge badge-info"><?php echo count($backups); ?> backups</span>
            </div>

            <?php if(!empty($backups)): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Backup File</th>
                            <th>Date</th>
                            <th>Size</th>
                            <th>Type</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($backups as $backup): ?>
                        <tr>
                            <td><code><?php echo $backup['filename']; ?></code></td>
                            <td><?php echo date('d/m/Y H:i:s', $backup['date']); ?></td>
                            <td><?php echo formatBytes($backup['size']); ?></td>
                            <td>
                                <span
                                    class="badge <?php echo $backup['type'] == 'Full' ? 'badge-success' : 'badge-info'; ?>">
                                    <?php echo $backup['type']; ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <a href="?download=<?php echo urlencode($backup['filename']); ?>"
                                        class="btn btn-sm btn-success">Download</a>
                                    <a href="restore.php?file=<?php echo urlencode($backup['filename']); ?>"
                                        class="btn btn-sm btn-warning">Restore</a>
                                    <a href="?delete=<?php echo urlencode($backup['filename']); ?>"
                                        class="btn btn-sm btn-danger"
                                        onclick="return confirm('Delete this backup?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="text-align: center; padding: 60px 20px;">
                <div style="font-size: 64px; margin-bottom: 20px;">📭</div>
                <h3 style="margin-bottom: 10px;">No Backups Found</h3>
                <p style="color: var(--gray); margin-bottom: 30px;">Create your first backup to secure your data.</p>
                <a href="?action=create&type=full" class="btn btn-primary">Create First Backup</a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Backup Schedule -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">⏰ Automatic Backup Schedule</h2>

            <form method="POST" action="settings.php">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <div class="form-group">
                        <label for="backup_frequency">Backup Frequency</label>
                        <select id="backup_frequency" name="backup_frequency" class="form-control">
                            <option value="daily">Daily</option>
                            <option value="weekly" selected>Weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="manual">Manual Only</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="backup_time">Backup Time</label>
                        <input type="time" id="backup_time" name="backup_time" class="form-control" value="02:00">
                    </div>

                    <div class="form-group">
                        <label for="backup_retention">Retention Period</label>
                        <select id="backup_retention" name="backup_retention" class="form-control">
                            <option value="7">7 days</option>
                            <option value="30" selected>30 days</option>
                            <option value="90">90 days</option>
                            <option value="365">1 year</option>
                        </select>
                    </div>

                    <div style="display: flex; align-items: flex-end;">
                        <button type="submit" class="btn btn-primary">Save Schedule</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Backup Tips -->
        <div class="card" style="background: linear-gradient(145deg, #f8fafc, white);">
            <div style="display: flex; align-items: start; gap: 20px;">
                <div style="font-size: 48px;">💡</div>
                <div>
                    <h3 style="margin-bottom: 10px;">Backup Best Practices</h3>
                    <ul style="color: var(--gray); line-height: 1.8; list-style-position: inside;">
                        <li>Create full backups before major system updates</li>
                        <li>Store backups in multiple locations (local + cloud)</li>
                        <li>Test restore process regularly to verify backup integrity</li>
                        <li>Keep at least 30 days of backup history</li>
                        <li>Encrypt sensitive backup files</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Backup Modal -->
    <div id="customBackupModal"
        style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: var(--radius); box-shadow: var(--shadow); z-index: 1000; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto;">
        <h3 style="margin-bottom: 20px;">📋 Select Tables to Backup</h3>

        <form method="GET" action="">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="type" value="custom">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px;">
                <?php
                $tables_query = "SHOW TABLES";
                $stmt = $db->prepare($tables_query);
                $stmt->execute();
                $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach($tables as $table):
                ?>
                <label
                    style="display: flex; align-items: center; gap: 8px; padding: 8px; background: #f8fafc; border-radius: var(--radius-sm);">
                    <input type="checkbox" name="tables[]" value="<?php echo $table; ?>" checked>
                    <span><?php echo $table; ?></span>
                </label>
                <?php endforeach; ?>
            </div>

            <div style="display: flex; gap: 16px; justify-content: flex-end;">
                <button type="submit" class="btn btn-primary">Create Backup</button>
                <button type="button" onclick="closeCustomBackup()" class="btn">Cancel</button>
            </div>
        </form>
    </div>

    <div id="modalOverlay" onclick="closeCustomBackup()"
        style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999;">
    </div>

    <script>
    function showCustomBackup() {
        document.getElementById('customBackupModal').style.display = 'block';
        document.getElementById('modalOverlay').style.display = 'block';
    }

    function closeCustomBackup() {
        document.getElementById('customBackupModal').style.display = 'none';
        document.getElementById('modalOverlay').style.display = 'none';
    }
    </script>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/admin.js"></script>
</body>

</html>