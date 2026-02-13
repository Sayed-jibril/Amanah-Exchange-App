<?php
http_response_code(500);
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
    <title>500 - Server Error</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
    .error-container {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(145deg, #fef2f2, #fee2e2);
    }

    .error-card {
        background: white;
        border-radius: 24px;
        padding: 48px 32px;
        max-width: 500px;
        width: 90%;
        text-align: center;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        border: 1px solid #fee2e2;
    }

    .error-code {
        font-size: 120px;
        font-weight: 800;
        color: var(--danger);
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
        margin-bottom: 16px;
    }

    .error-detail {
        background: #f8fafc;
        padding: 16px;
        border-radius: 8px;
        font-family: monospace;
        color: var(--danger);
        margin-bottom: 32px;
        font-size: 14px;
    }

    .home-btn {
        display: inline-block;
        padding: 16px 32px;
        background: var(--danger);
        color: white;
        text-decoration: none;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .home-btn:hover {
        background: #b91c1c;
        transform: translateY(-2px);
    }

    .contact-link {
        display: block;
        margin-top: 20px;
        color: var(--gray);
        text-decoration: none;
        font-size: 14px;
    }

    .contact-link:hover {
        color: var(--danger);
    }
    </style>
</head>

<body>
    <div class="error-container">
        <div class="error-card">
            <div class="error-code">500</div>
            <h1 class="error-title">Server Error</h1>
            <p class="error-message">Something went wrong on our end.</p>
            <div class="error-detail">
                Error ID: <?php echo uniqid(); ?>
            </div>
            <a href="/" class="home-btn">Try Again</a>
            <a href="mailto:<?php echo getSetting('contact_email', 'support@exchange.com'); ?>" class="contact-link">
                Contact Support
            </a>
        </div>
    </div>
</body>

</html>