<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
    .error-container {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(145deg, #f8fafc, #f1f5f9);
    }

    .error-card {
        background: white;
        border-radius: 24px;
        padding: 48px 32px;
        max-width: 500px;
        width: 90%;
        text-align: center;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }

    .error-code {
        font-size: 120px;
        font-weight: 800;
        color: var(--primary);
        line-height: 1;
        margin-bottom: 20px;
    }

    .error-title {
        font-size: 32px;
        font-weight: 700;
        margin-bottom: 16px;
        color: var(--dark);
    }

    .error-message {
        color: var(--gray);
        font-size: 18px;
        margin-bottom: 32px;
    }

    .home-btn {
        display: inline-block;
        padding: 16px 32px;
        background: var(--primary);
        color: white;
        text-decoration: none;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .home-btn:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
    }
    </style>
</head>

<body>
    <div class="error-container">
        <div class="error-card">
            <div class="error-code">404</div>
            <h1 class="error-title">Page Not Found</h1>
            <p class="error-message">The page you're looking for doesn't exist or has been moved.</p>
            <a href="/" class="home-btn">Return to Home</a>
        </div>
    </div>
</body>

</html>