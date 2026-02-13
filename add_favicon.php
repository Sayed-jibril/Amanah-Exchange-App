<?php
// add_favicon.php - Add favicon to all header files
echo "<h2>🖼️ Adding Favicon to All Header Files...</h2>";

$favicon_code = '
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">';

$files_to_update = [
    'includes/admin-header.php',
    'includes/user-header.php',
    'index.php',
    'register.php',
    'forgot-password.php',
    'reset-password.php',
    'verify-email.php',
    'offline.html',
    '404.php',
    '500.php'
];

$updated_count = 0;

foreach ($files_to_update as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $original = $content;
        
        // Check if favicon already exists
        if (strpos($content, 'favicon') === false && strpos($content, 'image.png') === false) {
            // Add favicon after meta charset or at beginning of head
            if (strpos($content, '<meta charset') !== false) {
                $content = preg_replace(
                    '/(<meta charset[^>]+>)/',
                    '$1' . $favicon_code,
                    $content,
                    1
                );
            } else {
                $content = preg_replace(
                    '/(<head>)/',
                    '$1' . $favicon_code,
                    $content,
                    1
                );
            }
            
            if ($content !== $original) {
                file_put_contents($file, $content);
                echo "✅ Added favicon to: $file<br>";
                $updated_count++;
            } else {
                echo "⚠️ Could not add favicon to: $file<br>";
            }
        } else {
            echo "⏭️ Favicon already exists in: $file<br>";
        }
    } else {
        echo "❌ File not found: $file<br>";
    }
}

echo "<br>🎯 Done! Updated $updated_count file(s).<br>";
echo "<br>👉 Your favicon (image.png) should be in: /exchange-system/image.png<br>";
?>