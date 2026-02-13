<?php
// fix_urls.php - Run this once to fix all files
echo "🔧 Fixing URL redirection issues...\n\n";

$base_path = '/exchange-system';
$files_to_fix = [
    'includes/admin-header.php',
    'includes/user-header.php',
    'admin/dashboard.php',
    'admin/users.php',
    'admin/transactions.php',
    'admin/rates.php',
    'admin/reconcile.php',
    'admin/reports.php',
    'user/dashboard.php',
    'user/new-transaction.php',
    'user/history.php',
    'user/profile.php',
    'index.php',
    'logout.php'
];

foreach ($files_to_fix as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Replace hardcoded URLs
        $content = str_replace('href="/admin/', 'href="' . $base_path . '/admin/', $content);
        $content = str_replace('href="/user/', 'href="' . $base_path . '/user/', $content);
        $content = str_replace('href="/api/', 'href="' . $base_path . '/api/', $content);
        $content = str_replace('src="/assets/', 'src="' . $base_path . '/assets/', $content);
        $content = str_replace('action="/admin/', 'action="' . $base_path . '/admin/', $content);
        $content = str_replace('action="/user/', 'action="' . $base_path . '/user/', $content);
        $content = str_replace("header('Location: admin/", "header('Location: " . $base_path . "/admin/", $content);
        $content = str_replace("header('Location: user/", "header('Location: " . $base_path . "/user/", $content);
        $content = str_replace("header('Location: /admin/", "header('Location: " . $base_path . "/admin/", $content);
        $content = str_replace("header('Location: /user/", "header('Location: " . $base_path . "/user/", $content);
        $content = str_replace("header('Location: /index.php", "header('Location: " . $base_path . "/index.php", $content);
        
        file_put_contents($file, $content);
        echo "✅ Fixed: $file\n";
    } else {
        echo "❌ Not found: $file\n";
    }
}

echo "\n🎯 Creating .htaccess...\n";
$htaccess = <<<HTACCESS
RewriteEngine On
RewriteBase /exchange-system/
RewriteRule ^admin/(.*)$ /exchange-system/admin/$1 [L,R=301]
RewriteRule ^user/(.*)$ /exchange-system/user/$1 [L,R=301]
RewriteRule ^api/(.*)$ /exchange-system/api/$1 [L,R=301]
RewriteRule ^assets/(.*)$ /exchange-system/assets/$1 [L,R=301]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
HTACCESS;
file_put_contents('.htaccess', $htaccess);
echo "✅ Created .htaccess\n";

echo "\n🎯 Creating config/init.php...\n";
if (!is_dir('config')) mkdir('config', 0777, true);
$init = <<<'INIT'
<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/functions.php';
function site_url($path = '') { return '/exchange-system/' . ltrim($path, '/'); }
function redirect($path = '') { header('Location: ' . site_url($path)); exit(); }
INIT;
file_put_contents('config/init.php', $init);
echo "✅ Created config/init.php\n";

echo "\n✨ DONE! URL issues fixed!\n";
echo "👉 Test: http://localhost/exchange-system/admin/dashboard.php\n";
?>