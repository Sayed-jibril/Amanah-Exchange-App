<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$error = '';
$message = '';

$backup_dir = __DIR__ . '/../backups/';
$filename = isset($_GET['file']) ? basename($_GET['file']) : '';

if (empty($filename) || !file_exists($backup_dir . $filename)) {
    header('Location: backup.php?error=file_not_found');
    exit();
}

$filepath = $backup_dir . $filename;
$file_size = filesize($filepath);
$file_date = filemtime($filepath);

// Handle restore confirmation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $confirm = $_POST['confirm'] ?? '';
    $maintenance = isset($_POST['maintenance_mode']);
    
    if ($confirm != 'RESTORE') {
        $error = 'Please type RESTORE to confirm';
    } else {
        // Enable maintenance mode if requested
        if ($maintenance) {
            $stmt = $db->prepare("UPDATE settings SET setting_value = 'true' WHERE setting_key = 'maintenance_mode'");
            $stmt->execute();
        }
        
        // Get database configuration
        $config = require __DIR__ . '/../config/database.php';
        
        // Build mysql command to restore
        $command = sprintf(
            'mysql --host=%s --user=%s --password=%s %s < %s',
            escapeshellarg($config['host']),
            escapeshellarg($config['username']),
            escapeshellarg($config['password']),
            escapeshellarg($config['dbname']),
            escapeshellarg($filepath)
        );
        
        system($command, $return_code);
        
        if ($return_code === 0) {
            logActivity($_SESSION['user_id'], 'RESTORE_BACKUP', 'backup', 0, null, json_encode(['filename' => $filename]));
            $message = 'Database restored successfully from: ' . $filename;
        } else {
            $error = 'Failed to restore database. Please check the backup file.';
        }
        
        // Disable maintenance mode
        if ($maintenance) {
            $stmt = $db->prepare("UPDATE settings SET setting_value = 'false' WHERE setting_key = 'maintenance_mode'");
            $stmt->execute();
        }
    }
}

// Parse SQL file for preview
$preview_tables = [];
$file_handle = fopen($filepath, 'r');
if ($file_handle) {
    $table_count = 0;
    $row_count = 0;
    
    while (($line = fgets($file_handle)) !== false && count($preview_tables) < 5) {
        if (preg_match('/CREATE TABLE `?(\w+)`?/', $line, $matches)) {
            $preview_tables[] = [
                'name' => $matches[1],
                'rows' => 0
            ];
            $table_count++;
        }
        if (preg_match('/INSERT INTO `?(\w+)`?/', $line, $matches)) {
            foreach ($preview_tables as &$table) {
                if ($table['name'] == $matches[1]) {
                    $table['rows']++;
                    break;
                }
            }
        }
    }
    fclose($file_handle);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restore Backup - Admin</title>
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
        <div style="margin-bottom: 20px;">
            <a href="backup.php" style="color: var(--gray); text-decoration: none;">← Back to Backups</a>
        </div>

        <div style="max-width: 800px; margin: 0 auto;">
            <div class="card" style="border: 2px solid var(--warning);">
                <div style="text-align: center; margin-bottom: 30px;">
                    <div style="font-size: 64px; margin-bottom: 20px;">⚠️</div>
                    <h1 style="color: var(--warning);">Restore Database Backup</h1>
                    <p style="color: var(--gray);">This action will overwrite your current database</p>
                </div>

                <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="dashboard.php" class="btn btn-primary">Return to Dashboard</a>
                </div>
                <?php else: ?>

                <!-- Backup Information -->
                <div style="background: #f8fafc; padding: 24px; border-radius: var(--radius); margin-bottom: 30px;">
                    <h3 style="margin-bottom: 20px;">📁 Backup Details</h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div>
                            <div style="color: var(--gray); margin-bottom: 4px;">Filename</div>
                            <div style="font-weight: 600; font-family: monospace;"><?php echo $filename; ?></div>
                        </div>
                        <div>
                            <div style="color: var(--gray); margin-bottom: 4px;">Date Created</div>
                            <div style="font-weight: 600;"><?php echo date('d/m/Y H:i:s', $file_date); ?></div>
                        </div>
                        <div>
                            <div style="color: var(--gray); margin-bottom: 4px;">File Size</div>
                            <div style="font-weight: 600;"><?php echo formatBytes($file_size); ?></div>
                        </div>
                        <div>
                            <div style="color: var(--gray); margin-bottom: 4px;">Tables Found</div>
                            <div style="font-weight: 600;"><?php echo count($preview_tables); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Preview -->
                <?php if(!empty($preview_tables)): ?>
                <div style="background: #eff6ff; padding: 24px; border-radius: var(--radius); margin-bottom: 30px;">
                    <h3
                        style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px; color: var(--primary);">
                        <span>🔍</span> Backup Preview
                    </h3>

                    <table style="width: 100%;">
                        <thead>
                            <tr>
                                <th style="text-align: left; padding: 8px;">Table Name</th>
                                <th style="text-align: right; padding: 8px;">Rows</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($preview_tables as $table): ?>
                            <tr>
                                <td style="padding: 8px; font-family: monospace;"><?php echo $table['name']; ?></td>
                                <td style="text-align: right; padding: 8px;">
                                    <?php echo number_format($table['rows']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <p style="color: var(--gray); font-size: 14px; margin-top: 16px;">
                        * Preview shows first 5 tables only. Full backup contains all database tables.
                    </p>
                </div>
                <?php endif; ?>

                <!-- Restore Form -->
                <div style="background: #fee2e2; padding: 24px; border-radius: var(--radius); margin-bottom: 30px;">
                    <h3
                        style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px; color: var(--danger);">
                        <span>⚠️</span> Danger Zone
                    </h3>

                    <p style="margin-bottom: 20px; color: var(--danger);">
                        <strong>This action cannot be undone.</strong> All current data will be replaced with the
                        backup.
                        Make sure you have a recent backup of the current state before proceeding.
                    </p>

                    <form method="POST">
                        <div class="form-group">
                            <label style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px;">
                                <input type="checkbox" name="maintenance_mode" value="1" checked>
                                <span>Enable maintenance mode during restore</span>
                            </label>
                            <small style="color: var(--gray);">This prevents users from accessing the system during
                                restore</small>
                        </div>

                        <div class="form-group">
                            <label for="confirm">Type <strong style="color: var(--danger);">RESTORE</strong> to
                                confirm</label>
                            <input type="text" id="confirm" name="confirm" class="form-control" required
                                placeholder="RESTORE" style="text-transform: uppercase; font-weight: 600;">
                        </div>

                        <div style="display: flex; gap: 16px; margin-top: 30px;">
                            <button type="submit" class="btn btn-danger btn-block"
                                onclick="return confirm('ARE YOU ABSOLUTELY SURE? This will replace ALL current data with the backup!')">
                                Restore Database
                            </button>
                            <a href="backup.php" class="btn btn-block">Cancel</a>
                        </div>
                    </form>
                </div>

                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/admin.js"></script>
</body>

</html>