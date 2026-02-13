<?php
session_start();

// Prevent browser caching to avoid "back button login"
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Redirect to dashboard if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: /exchange-system/admin/dashboard.php');
    } else {
        header('Location: /exchange-system/user/dashboard.php');
    }
    exit();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$db = (new Database())->getConnection();
$current_rate = getCurrentExchangeRate();


// Redirect to dashboard if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: /exchange-system/admin/dashboard.php');
    } else {
        header('Location: /exchange-system/user/dashboard.php');
    }
    exit();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

$db = (new Database())->getConnection();
$current_rate = getCurrentExchangeRate();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Exchange System - Fast & Secure Currency Exchange</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">

    <!-- CSS -->
    <link rel="stylesheet" href="/exchange-system/assets/css/style.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
    /* ===== HOMEPAGE STYLES ===== */
    :root {
        --primary: #2563eb;
        --primary-dark: #1e4bb3;
        --primary-light: #60a5fa;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --dark: #1f2937;
        --gray: #6b7280;
        --light: #f9fafb;
        --border: #e5e7eb;
        --radius: 16px;
        --radius-sm: 8px;
        --shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.15);
        --shadow-sm: 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        color: var(--dark);
        line-height: 1.6;
        overflow-x: hidden;
    }

    /* ===== NAVIGATION ===== */
    .navbar {
        background: white;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        position: sticky;
        top: 0;
        z-index: 1000;
        border-bottom: 1px solid var(--border);
    }

    .nav-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 32px;
        height: 80px;
        max-width: 1280px;
        margin: 0 auto;
    }

    .logo {
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
    }

    .logo-icon {
        font-size: 32px;
    }

    .logo-text {
        font-size: 24px;
        font-weight: 800;
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .nav-menu {
        display: flex;
        align-items: center;
        gap: 32px;
        list-style: none;
    }

    .nav-link {
        color: var(--gray);
        text-decoration: none;
        font-weight: 500;
        transition: color 0.2s;
    }

    .nav-link:hover {
        color: var(--primary);
    }

    .nav-buttons {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    /* Mobile View */
    @media (max-width: 768px) {

        .nav-buttons {
            gap: 8px;
            /* smaller spacing */
        }

        .nav-buttons .btn {
            padding: 6px 12px;
            /* smaller padding */
            font-size: 13px;
            /* smaller text */
        }
    }


    .btn {
        display: inline-block;
        padding: 12px 24px;
        border-radius: 30px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s;
        border: none;
        cursor: pointer;
        font-size: 15px;
    }

    .btn-outline {
        background: transparent;
        color: var(--primary);
        border: 2px solid var(--primary);
    }

    .btn-outline:hover {
        background: var(--primary);
        color: white;
    }

    .btn-primary {
        background: var(--primary);
        color: white;
    }

    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
        box-shadow: 0 10px 25px -5px rgba(37, 99, 235, 0.3);
    }

    .btn-large {
        padding: 16px 32px;
        font-size: 18px;
    }

    /* ===== HERO SECTION ===== */
    .hero {
        padding: 80px 32px;
        max-width: 1280px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 60px;
        align-items: center;
    }

    .hero-content h1 {
        font-size: 56px;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 24px;
        color: var(--dark);
    }

    .hero-highlight {
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .hero-subtitle {
        font-size: 18px;
        color: var(--gray);
        margin-bottom: 32px;
    }

    .hero-stats {
        display: flex;
        gap: 40px;
        margin-top: 48px;
    }

    .stat-item {
        display: flex;
        flex-direction: column;
    }

    .stat-number {
        font-size: 32px;
        font-weight: 800;
        color: var(--dark);
    }

    .stat-label {
        font-size: 14px;
        color: var(--gray);
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .hero-image {
        position: relative;
    }

    .hero-image img {
        width: 100%;
        border-radius: 24px;
        box-shadow: var(--shadow);
    }

    .rate-card {
        position: absolute;
        bottom: -30px;
        left: -30px;
        background: white;
        padding: 24px;
        border-radius: 16px;
        box-shadow: var(--shadow);
        display: flex;
        align-items: center;
        gap: 20px;
        animation: float 3s ease-in-out infinite;
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-10px);
        }
    }

    .rate-icon {
        width: 60px;
        height: 60px;
        background: #eff6ff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: var(--primary);
    }

    .rate-info h4 {
        font-size: 14px;
        color: var(--gray);
        margin-bottom: 4px;
    }

    .rate-info .rate-value {
        font-size: 28px;
        font-weight: 800;
        color: var(--dark);
    }

    .rate-info .rate-currency {
        font-size: 16px;
        color: var(--gray);
        margin-left: 4px;
    }

    /* ===== FEATURES SECTION ===== */
    .features {
        padding: 100px 32px;
        background: #f8fafc;
    }

    .section-header {
        text-align: center;
        max-width: 700px;
        margin: 0 auto 60px;
    }

    .section-subtitle {
        font-size: 16px;
        color: var(--primary);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 2px;
        margin-bottom: 16px;
    }

    .section-title {
        font-size: 40px;
        font-weight: 800;
        margin-bottom: 24px;
        color: var(--dark);
    }

    .section-description {
        font-size: 18px;
        color: var(--gray);
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        max-width: 1280px;
        margin: 0 auto;
    }

    .feature-card {
        background: white;
        padding: 40px 32px;
        border-radius: 24px;
        text-align: center;
        transition: all 0.3s;
        border: 1px solid var(--border);
    }

    .feature-card:hover {
        transform: translateY(-10px);
        box-shadow: var(--shadow);
        border-color: var(--primary-light);
    }

    .feature-icon {
        width: 80px;
        height: 80px;
        background: #eff6ff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
        font-size: 32px;
        color: var(--primary);
    }

    .feature-title {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 16px;
        color: var(--dark);
    }

    .feature-description {
        color: var(--gray);
        line-height: 1.7;
    }

    /* ===== EXCHANGE RATE SECTION ===== */
    .exchange-section {
        padding: 100px 32px;
        max-width: 1280px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 60px;
        align-items: center;
    }

    .exchange-calculator {
        background: white;
        padding: 40px;
        border-radius: 32px;
        box-shadow: var(--shadow);
        border: 1px solid var(--border);
    }

    .calculator-title {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 32px;
        color: var(--dark);
    }

    .currency-selector {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 24px;
    }

    .currency-box {
        flex: 1;
        background: #f8fafc;
        padding: 20px;
        border-radius: 16px;
        border: 2px solid var(--border);
        transition: all 0.2s;
    }

    .currency-box:hover {
        border-color: var(--primary);
    }

    .currency-label {
        font-size: 12px;
        color: var(--gray);
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 8px;
    }

    .currency-value {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .currency-symbol {
        font-size: 24px;
        font-weight: 600;
        color: var(--dark);
    }

    .currency-amount {
        font-size: 24px;
        font-weight: 700;
        border: none;
        background: transparent;
        width: 100%;
        outline: none;
    }

    .exchange-arrow {
        font-size: 24px;
        color: var(--primary);
    }

    .exchange-result {
        background: #eff6ff;
        padding: 24px;
        border-radius: 16px;
        margin-top: 32px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .result-label {
        font-size: 14px;
        color: var(--gray);
    }

    .result-amount {
        font-size: 32px;
        font-weight: 800;
        color: var(--primary);
    }

    .trust-badges {
        display: flex;
        gap: 24px;
        margin-top: 40px;
    }

    .trust-item {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--gray);
        font-size: 14px;
    }

    .trust-item i {
        color: var(--success);
    }

    /* ===== TESTIMONIALS ===== */
    .testimonials {
        padding: 100px 32px;
        background: white;
    }

    .testimonials-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 30px;
        max-width: 1280px;
        margin: 0 auto;
    }

    .testimonial-card {
        background: #f8fafc;
        padding: 40px;
        border-radius: 24px;
        position: relative;
    }

    .quote-icon {
        position: absolute;
        top: 30px;
        right: 30px;
        font-size: 48px;
        color: var(--primary-light);
        opacity: 0.2;
    }

    .testimonial-text {
        font-size: 18px;
        line-height: 1.7;
        color: var(--dark);
        margin-bottom: 24px;
        position: relative;
        z-index: 1;
    }

    .testimonial-author {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .author-avatar {
        width: 50px;
        height: 50px;
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 18px;
    }

    .author-info h5 {
        font-weight: 700;
        margin-bottom: 4px;
    }

    .author-info p {
        color: var(--gray);
        font-size: 14px;
    }

    /* ===== CTA SECTION ===== */
    .cta-section {
        padding: 100px 32px;
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        color: white;
        text-align: center;
    }

    .cta-container {
        max-width: 700px;
        margin: 0 auto;
    }

    .cta-title {
        font-size: 48px;
        font-weight: 800;
        margin-bottom: 24px;
    }

    .cta-description {
        font-size: 18px;
        margin-bottom: 40px;
        opacity: 0.9;
    }

    .cta-buttons {
        display: flex;
        gap: 20px;
        justify-content: center;
    }

    .btn-white {
        background: white;
        color: var(--primary);
    }

    .btn-white:hover {
        background: #f8fafc;
        transform: translateY(-2px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);
    }

    .btn-outline-white {
        background: transparent;
        color: white;
        border: 2px solid white;
    }

    .btn-outline-white:hover {
        background: white;
        color: var(--primary);
    }

    /* ===== FOOTER ===== */
    .footer {
        background: #1f2937;
        color: white;
        padding: 60px 32px 30px;
    }

    .footer-container {
        max-width: 1280px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 2fr 1fr 1fr 1.5fr;
        gap: 60px;
    }

    .footer-logo {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 24px;
    }

    .footer-logo span {
        font-size: 28px;
        font-weight: 800;
        color: white;
    }

    .footer-about {
        color: #9ca3af;
        line-height: 1.7;
        margin-bottom: 24px;
    }

    .social-links {
        display: flex;
        gap: 16px;
    }

    .social-link {
        width: 40px;
        height: 40px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        text-decoration: none;
        transition: all 0.2s;
    }

    .social-link:hover {
        background: var(--primary);
    }

    .footer-title {
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 24px;
        color: white;
    }

    .footer-links {
        list-style: none;
    }

    .footer-links li {
        margin-bottom: 12px;
    }

    .footer-links a {
        color: #9ca3af;
        text-decoration: none;
        transition: color 0.2s;
    }

    .footer-links a:hover {
        color: white;
    }

    .footer-contact {
        list-style: none;
    }

    .footer-contact li {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #9ca3af;
        margin-bottom: 16px;
    }

    .footer-contact i {
        width: 20px;
        color: var(--primary-light);
    }

    .footer-bottom {
        max-width: 1280px;
        margin: 40px auto 0;
        padding-top: 30px;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        text-align: center;
        color: #9ca3af;
        font-size: 14px;
    }

    /* ===== MOBILE RESPONSIVE ===== */
    @media (max-width: 1024px) {
        .hero {
            grid-template-columns: 1fr;
            text-align: center;
            padding: 60px 24px;
        }

        .hero-stats {
            justify-content: center;
        }

        .hero-image {
            max-width: 600px;
            margin: 0 auto;
        }

        .rate-card {
            left: 50%;
            transform: translateX(-50%);
        }

        .exchange-section {
            grid-template-columns: 1fr;
        }

        .footer-container {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 768px) {
        .nav-container {
            padding: 0 20px;
        }

        .nav-menu {
            display: none;
        }

        .hero-content h1 {
            font-size: 40px;
        }

        .section-title {
            font-size: 32px;
        }

        .hero-stats {
            flex-direction: column;
            gap: 20px;
        }

        .exchange-calculator {
            padding: 30px 20px;
        }

        .currency-selector {
            flex-direction: column;
        }

        .exchange-arrow {
            transform: rotate(90deg);
        }

        .testimonials-grid {
            grid-template-columns: 1fr;
        }

        .cta-title {
            font-size: 36px;
        }

        .cta-buttons {
            flex-direction: column;
        }

        .footer-container {
            grid-template-columns: 1fr;
            gap: 40px;
        }
    }

    @media (max-width: 480px) {
        .hero-content h1 {
            font-size: 32px;
        }

        .btn-large {
            padding: 14px 28px;
            font-size: 16px;
        }

        .rate-card {
            position: static;
            margin-top: 30px;
            transform: none;
        }

        .features-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>
</head>

<body>
    <!-- ===== NAVIGATION ===== -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="/exchange-system/" class="logo">
                <span class="logo-icon">💱</span>
                <span class="logo-text">Exchange</span>
            </a>

            <ul class="nav-menu">
                <li><a href="#features" class="nav-link">Features</a></li>
                <li><a href="#rates" class="nav-link">Exchange Rates</a></li>
                <li><a href="#testimonials" class="nav-link">Testimonials</a></li>
                <li><a href="#contact" class="nav-link">Contact</a></li>
            </ul>

            <div class="nav-buttons">
                <a href="/exchange-system/login.php" class="btn btn-outline">Sign In</a>
                <a href="/exchange-system/register.php" class="btn btn-primary">Get Started</a>
            </div>
        </div>
    </nav>

    <!-- ===== HERO SECTION ===== -->
    <section class="hero">
        <div class="hero-content">
            <h1>
                Send Money from
                <span class="hero-highlight">Sweden to Turkey</span>
                Instantly
            </h1>
            <p class="hero-subtitle">
                Get the best exchange rates with zero hidden fees.
                Fast, secure, and reliable money transfers.
            </p>
            <a href="/exchange-system/register.php" class="btn btn-primary btn-large">
                <i class="fas fa-rocket"></i>
                Start Sending Money
            </a>

            <div class="hero-stats">
                <div class="stat-item">
                    <span class="stat-number">50K+</span>
                    <span class="stat-label">Happy Customers</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">₺100M+</span>
                    <span class="stat-label">Total Transferred</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">24/7</span>
                    <span class="stat-label">Support</span>
                </div>
            </div>
        </div>

        <div class="hero-image">
            <img src="https://images.unsplash.com/photo-1563013544-824ae1b704d3?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80"
                alt="Currency Exchange"
                onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22800%22 height=%22600%22 viewBox=%220 0 800 600%22><rect width=%22800%22 height=%22600%22 fill=%22%232563eb%22/><text x=%22400%22 y=%22300%22 font-size=%2224%22 fill=%22white%22 text-anchor=%22middle%22>Currency Exchange</text></svg>'">

            <!-- Live Rate Card -->
            <div class="rate-card">
                <div class="rate-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="rate-info">
                    <h4>Current Exchange Rate</h4>
                    <div>
                        <span class="rate-value">1 SEK = <?php echo number_format($current_rate, 4); ?></span>
                        <span class="rate-currency">TRY</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== FEATURES SECTION ===== -->
    <section id="features" class="features">
        <div class="section-header">
            <div class="section-subtitle">Why Choose Us</div>
            <h2 class="section-title">Fast, Secure & Transparent</h2>
            <p class="section-description">
                We make international money transfers simple and affordable
            </p>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-bolt"></i>
                </div>
                <h3 class="feature-title">Lightning Fast</h3>
                <p class="feature-description">
                    Most transfers complete within minutes, not days. Get your money faster than traditional banks.
                </p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3 class="feature-title">Bank-Grade Security</h3>
                <p class="feature-description">
                    Your money and data are protected with 256-bit encryption and advanced fraud protection.
                </p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3 class="feature-title">Best Exchange Rates</h3>
                <p class="feature-description">
                    Get real-time market rates with no hidden fees. What you see is what you get.
                </p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-mobile-alt"></i>
                </div>
                <h3 class="feature-title">Mobile App</h3>
                <p class="feature-description">
                    Send money on the go with our PWA app. Install it on your phone like a native app.
                </p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3 class="feature-title">24/7 Support</h3>
                <p class="feature-description">
                    Our customer support team is always available to help you with any questions.
                </p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-gem"></i>
                </div>
                <h3 class="feature-title">No Hidden Fees</h3>
                <p class="feature-description">
                    Zero transaction fees. You only pay the exchange rate shown.
                </p>
            </div>
        </div>
    </section>

    <!-- ===== EXCHANGE RATE CALCULATOR ===== -->
    <section id="rates" class="exchange-section">
        <div class="exchange-calculator">
            <h2 class="calculator-title">Exchange Rate Calculator</h2>

            <div class="currency-selector">
                <div class="currency-box">
                    <div class="currency-label">You Send</div>
                    <div class="currency-value">
                        <span class="currency-symbol">kr</span>
                        <input type="number" id="calcAmount" class="currency-amount" value="1000" min="100" max="50000"
                            step="100">
                    </div>
                    <div style="color: var(--gray); font-size: 14px; margin-top: 8px;">SEK - Swedish Krona</div>
                </div>

                <div class="exchange-arrow">
                    <i class="fas fa-arrow-right"></i>
                </div>

                <div class="currency-box">
                    <div class="currency-label">Recipient Gets</div>
                    <div class="currency-value">
                        <span class="currency-symbol">₺</span>
                        <input type="text" id="calcResult" class="currency-amount" readonly
                            value="<?php echo number_format(1000 * $current_rate, 2); ?>">
                    </div>
                    <div style="color: var(--gray); font-size: 14px; margin-top: 8px;">TRY - Turkish Lira</div>
                </div>
            </div>

            <div class="exchange-result">
                <div>
                    <div class="result-label">Exchange Rate</div>
                    <div style="font-size: 18px; font-weight: 600;">1 SEK =
                        <?php echo number_format($current_rate, 4); ?> TRY</div>
                </div>
                <div>
                    <div class="result-label">You Save</div>
                    <div style="font-size: 18px; font-weight: 600; color: var(--success);">0 SEK fees</div>
                </div>
            </div>

            <div class="trust-badges">
                <div class="trust-item">
                    <i class="fas fa-check-circle"></i>
                    <span>No hidden fees</span>
                </div>
                <div class="trust-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Guaranteed rate</span>
                </div>
                <div class="trust-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Instant quote</span>
                </div>
            </div>

            <a href="/exchange-system/register.php" class="btn btn-primary btn-large"
                style="margin-top: 32px; width: 100%;">
                <i class="fas fa-paper-plane"></i>
                Send Money Now
            </a>
        </div>

        <div style="padding: 40px;">
            <div class="section-subtitle">Why Choose Us</div>
            <h2 style="font-size: 40px; font-weight: 800; margin-bottom: 24px; line-height: 1.2;">
                Save up to 90% compared to traditional banks
            </h2>
            <p style="font-size: 18px; color: var(--gray); margin-bottom: 32px;">
                Banks often add hidden margins to exchange rates. We give you the real market rate with zero markup.
            </p>

            <div style="display: flex; gap: 24px; margin-bottom: 40px;">
                <div style="display: flex; align-items: center; gap: 16px;">
                    <div
                        style="width: 50px; height: 50px; background: #d1fae5; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-check" style="color: var(--success); font-size: 20px;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700;">Licensed & Regulated</div>
                        <div style="color: var(--gray);">Fully compliant</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 16px;">
                    <div
                        style="width: 50px; height: 50px; background: #dbeafe; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-shield" style="color: var(--primary); font-size: 20px;"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700;">Secure Transfer</div>
                        <div style="color: var(--gray);">256-bit encryption</div>
                    </div>
                </div>
            </div>

            <div style="background: #f8fafc; padding: 24px; border-radius: 16px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 16px;">
                    <span style="font-weight: 600;">Transfer amount</span>
                    <span style="font-weight: 700;">10,000 SEK</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 16px; color: var(--gray);">
                    <span>Traditional Bank</span>
                    <span style="text-decoration: line-through;">26,750 TRY</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 18px;">
                    <span style="font-weight: 700; color: var(--primary);">Exchange System</span>
                    <span
                        style="font-weight: 800; color: var(--success);"><?php echo number_format(10000 * $current_rate, 2); ?>
                        TRY</span>
                </div>
                <div
                    style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border); color: var(--success); font-weight: 600;">
                    <i class="fas fa-check-circle"></i> You save up to 2,500 TRY
                </div>
            </div>
        </div>
    </section>

    <!-- ===== TESTIMONIALS ===== -->
    <section id="testimonials" class="testimonials">
        <div class="section-header">
            <div class="section-subtitle">Testimonials</div>
            <h2 class="section-title">What Our Customers Say</h2>
            <p class="section-description">
                Join thousands of satisfied customers who trust us with their money transfers
            </p>
        </div>

        <div class="testimonials-grid">
            <div class="testimonial-card">
                <div class="quote-icon">
                    <i class="fas fa-quote-right"></i>
                </div>
                <p class="testimonial-text">
                    "I send money from Stockholm to Istanbul every month. Exchange System gives me the best rates and
                    the money arrives in minutes. Highly recommended!"
                </p>
                <div class="testimonial-author">
                    <div class="author-avatar">A</div>
                    <div class="author-info">
                        <h5>Ahmet Yılmaz</h5>
                        <p>Customer since 2023</p>
                    </div>
                </div>
            </div>

            <div class="testimonial-card">
                <div class="quote-icon">
                    <i class="fas fa-quote-right"></i>
                </div>
                <p class="testimonial-text">
                    "As a business owner, I need reliable transfers. This platform has never let me down. The dashboard
                    is easy to use and support is always helpful."
                </p>
                <div class="testimonial-author">
                    <div class="author-avatar">E</div>
                    <div class="author-info">
                        <h5>Emma Andersson</h5>
                        <p>Business Customer</p>
                    </div>
                </div>
            </div>

            <div class="testimonial-card">
                <div class="quote-icon">
                    <i class="fas fa-quote-right"></i>
                </div>
                <p class="testimonial-text">
                    "The mobile app is fantastic! I can send money to my family in Turkey instantly. No more waiting in
                    line at the bank."
                </p>
                <div class="testimonial-author">
                    <div class="author-avatar">M</div>
                    <div class="author-info">
                        <h5>Mehmet Demir</h5>
                        <p>Regular User</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== CTA SECTION ===== -->
    <section class="cta-section">
        <div class="cta-container">
            <h2 class="cta-title">Ready to Send Money?</h2>
            <p class="cta-description">
                Join thousands of satisfied customers and start sending money with the best exchange rates today.
            </p>
            <div class="cta-buttons">
                <a href="/exchange-system/register.php" class="btn btn-white btn-large">
                    <i class="fas fa-user-plus"></i>
                    Create Free Account
                </a>
                <a href="/exchange-system/login.php" class="btn btn-outline-white btn-large">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In
                </a>
            </div>
        </div>
    </section>

    <!-- ===== FOOTER ===== -->
    <footer id="contact" class="footer">
        <div class="footer-container">
            <div>
                <div class="footer-logo">
                    <span class="logo-icon">💱</span>
                    <span>Exchange System</span>
                </div>
                <p class="footer-about">
                    Fast, secure, and transparent currency exchange between Sweden and Turkey.
                </p>
                <div class="social-links">
                    <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>

            <div>
                <h4 class="footer-title">Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="#features">Features</a></li>
                    <li><a href="#rates">Exchange Rates</a></li>
                    <li><a href="#testimonials">Testimonials</a></li>
                    <li><a href="/exchange-system/faq.php">FAQ</a></li>
                </ul>
            </div>

            <div>
                <h4 class="footer-title">Legal</h4>
                <ul class="footer-links">
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms of Service</a></li>
                    <li><a href="#">Cookie Policy</a></li>
                    <li><a href="#">Compliance</a></li>
                </ul>
            </div>

            <div>
                <h4 class="footer-title">Contact Us</h4>
                <ul class="footer-contact">
                    <li>
                        <i class="fas fa-envelope"></i>
                        <span>support@exchange.com</span>
                    </li>
                    <li>
                        <i class="fas fa-phone"></i>
                        <span>+90 555 123 4567</span>
                    </li>
                    <li>
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Stockholm, Sweden</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Exchange System. All rights reserved.</p>
            <p style="margin-top: 8px; font-size: 12px;">PWA Enabled | Version 1.0.0</p>
        </div>
    </footer>

    <!-- Live Calculator Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const amountInput = document.getElementById('calcAmount');
        const resultInput = document.getElementById('calcResult');
        const rate = <?php echo $current_rate; ?>;

        function updateCalculator() {
            let amount = parseFloat(amountInput.value) || 0;
            if (amount < 100) amount = 100;
            if (amount > 50000) amount = 50000;
            amountInput.value = amount;

            const result = (amount * rate).toFixed(2);
            resultInput.value = result;
        }

        amountInput.addEventListener('input', updateCalculator);
        updateCalculator();
    });
    </script>
</body>

</html>