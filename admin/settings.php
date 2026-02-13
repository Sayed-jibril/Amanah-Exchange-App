<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$message = '';
$error = '';

// Get all settings
$query = "SELECT * FROM settings ORDER BY setting_key";
$stmt = $db->prepare($query);
$stmt->execute();
$settings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group settings by category
$grouped_settings = [];
foreach($settings as $setting) {
    $category = explode('_', $setting['setting_key'])[0];
    $grouped_settings[$category][] = $setting;
}

// Handle settings update
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach($_POST as $key => $value) {
        if(strpos($key, 'setting_') === 0) {
            $setting_key = substr($key, 8);
            $setting_value = cleanInput($value);
            
            $update = "UPDATE settings SET setting_value = :value, updated_by = :user, updated_at = NOW() WHERE setting_key = :key";
            $stmt = $db->prepare($update);
            $stmt->bindParam(':value', $setting_value);
            $stmt->bindParam(':user', $_SESSION['user_id']);
            $stmt->bindParam(':key', $setting_key);
            $stmt->execute();
        }
    }
    
    logActivity($_SESSION['user_id'], 'UPDATE_SETTINGS', 'settings', 0);
    $message = 'Settings updated successfully!';
    
    // Refresh settings
    $stmt = $db->prepare("SELECT * FROM settings ORDER BY setting_key");
    $stmt->execute();
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Admin</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>
    <?php include __DIR__ . '/../includes/admin-header.php'; ?>

    <div class="container">
        <h1>System Settings</h1>

        <?php if($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <!-- General Settings -->
            <div class="card">
                <h2 style="margin-bottom: 20px;">⚙️ General Settings</h2>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                    <div class="form-group">
                        <label for="setting_site_name">Site Name</label>
                        <input type="text" id="setting_site_name" name="setting_site_name"
                            value="<?php echo getSetting('site_name'); ?>" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="setting_contact_email">Contact Email</label>
                        <input type="email" id="setting_contact_email" name="setting_contact_email"
                            value="<?php echo getSetting('contact_email'); ?>" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="setting_contact_phone">Contact Phone</label>
                        <input type="text" id="setting_contact_phone" name="setting_contact_phone"
                            value="<?php echo getSetting('contact_phone'); ?>" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="setting_transaction_prefix">Transaction Prefix</label>
                        <input type="text" id="setting_transaction_prefix" name="setting_transaction_prefix"
                            value="<?php echo getSetting('transaction_prefix', 'S2T'); ?>" class="form-control">
                    </div>
                </div>
            </div>

            <!-- Transaction Limits -->
            <div class="card">
                <h2 style="margin-bottom: 20px;">💰 Transaction Settings</h2>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                    <div class="form-group">
                        <label for="setting_min_transaction_amount">Minimum Transaction Amount (SEK)</label>
                        <input type="number" id="setting_min_transaction_amount" name="setting_min_transaction_amount"
                            value="<?php echo getSetting('min_transaction_amount', '100'); ?>" class="form-control"
                            step="0.01">
                    </div>

                    <div class="form-group">
                        <label for="setting_max_transaction_amount">Maximum Transaction Amount (SEK)</label>
                        <input type="number" id="setting_max_transaction_amount" name="setting_max_transaction_amount"
                            value="<?php echo getSetting('max_transaction_amount', '50000'); ?>" class="form-control"
                            step="0.01">
                    </div>

                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; margin-top: 32px;">
                            <input type="checkbox" name="setting_auto_approve_users" value="true"
                                <?php echo getSetting('auto_approve_users') == 'true' ? 'checked' : ''; ?>>
                            <span>Auto-approve new user registrations</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- PWA Settings -->
            <div class="card">
                <h2 style="margin-bottom: 20px;">📱 PWA Settings</h2>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox" name="setting_pwa_enabled" value="true"
                                <?php echo getSetting('pwa_enabled') == 'true' ? 'checked' : ''; ?>>
                            <span>Enable PWA (Progressive Web App)</span>
                        </label>
                    </div>

                    <div class="form-group">
                        <label for="setting_pwa_theme_color">Theme Color</label>
                        <input type="color" id="setting_pwa_theme_color" name="setting_pwa_theme_color"
                            value="<?php echo getSetting('pwa_theme_color', '#2563eb'); ?>" class="form-control"
                            style="height: 42px;">
                    </div>
                </div>
            </div>

            <!-- Maintenance Mode -->
            <div class="card" style="border: 2px solid var(--warning);">
                <h2 style="margin-bottom: 20px; color: var(--warning);">⚠️ Maintenance Mode</h2>

                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <label style="display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox" name="setting_maintenance_mode" value="true"
                                <?php echo getSetting('maintenance_mode') == 'true' ? 'checked' : ''; ?>>
                            <span><strong>Enable Maintenance Mode</strong></span>
                        </label>
                        <p style="color: var(--gray); margin-top: 8px;">
                            When enabled, only administrators can access the system. Users will see a maintenance page.
                        </p>
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 16px; margin-top: 30px;">
                <button type="submit" class="btn btn-primary btn-lg">Save All Settings</button>
                <button type="reset" class="btn btn-lg">Reset Changes</button>
            </div>
        </form>
    </div>

    <script src="/assets/js/app.js"></script>
</body>

</html>