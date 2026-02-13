<?php
// fix_time_function.php - Fix deprecated DateInterval property
$file = 'includes/functions.php';

if (file_exists($file)) {
    $content = file_get_contents($file);
    
    // Find and replace the old function with the new one
    $pattern = '/function time_elapsed_string.*?\{.*?\}/s';
    
    $new_function = '
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = $datetime instanceof DateTime ? $datetime : new DateTime($datetime);
    $diff = $now->diff($ago);
    
    $parts = [];
    
    if ($diff->y > 0) {
        $parts[] = $diff->y . " year" . ($diff->y > 1 ? "s" : "");
    }
    if ($diff->m > 0) {
        $parts[] = $diff->m . " month" . ($diff->m > 1 ? "s" : "");
    }
    if ($diff->d > 0) {
        if ($diff->d >= 7) {
            $weeks = floor($diff->d / 7);
            $parts[] = $weeks . " week" . ($weeks > 1 ? "s" : "");
            $days = $diff->d % 7;
            if ($days > 0 && $full) {
                $parts[] = $days . " day" . ($days > 1 ? "s" : "");
            }
        } else {
            $parts[] = $diff->d . " day" . ($diff->d > 1 ? "s" : "");
        }
    }
    if ($diff->h > 0 && ($full || empty($parts))) {
        $parts[] = $diff->h . " hour" . ($diff->h > 1 ? "s" : "");
    }
    if ($diff->i > 0 && ($full || empty($parts))) {
        $parts[] = $diff->i . " minute" . ($diff->i > 1 ? "s" : "");
    }
    if ($diff->s > 0 && empty($parts)) {
        $parts[] = $diff->s . " second" . ($diff->s > 1 ? "s" : "");
    }
    
    if (empty($parts)) {
        return "just now";
    }
    
    if (!$full) {
        $parts = array_slice($parts, 0, 1);
    }
    
    return implode(", ", $parts) . " ago";
}';
    
    // Replace the function
    $content = preg_replace($pattern, $new_function, $content);
    
    if (file_put_contents($file, $content)) {
        echo "✅ Fixed: time_elapsed_string() function updated (PHP 8.2+ compatible)\n";
    } else {
        echo "❌ Failed to write to file\n";
    }
} else {
    echo "❌ functions.php not found!\n";
}

echo "\n🔧 Please refresh the page to see the fix.\n";
?>