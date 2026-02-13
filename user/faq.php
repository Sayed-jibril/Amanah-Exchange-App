<?php
require_once '../includes/user-header.php';
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireUser();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>FAQ - Exchange System</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>
    <!-- Mobile Navigation -->
    <div class="mobile-nav">
        <ul>
            <li><a href="dashboard.php"><span class="icon">🏠</span><span>Home</span></a></li>
            <li><a href="new-transaction.php"><span class="icon">💰</span><span>Send</span></a></li>
            <li><a href="history.php"><span class="icon">📋</span><span>History</span></a></li>
            <li><a href="profile.php"><span class="icon">👤</span><span>Profile</span></a></li>
        </ul>
    </div>

    <div class="container">
        <div style="margin-bottom: 20px;">
            <a href="support.php" style="color: var(--gray); text-decoration: none;">← Back to Support</a>
        </div>

        <div style="text-align: center; margin-bottom: 50px;">
            <h1>Frequently Asked Questions</h1>
            <p style="color: var(--gray); font-size: 18px;">Find answers to common questions about our service</p>
        </div>

        <!-- Search -->
        <div class="card" style="margin-bottom: 40px;">
            <div style="display: flex; gap: 10px;">
                <input type="text" id="faqSearch" class="form-control" placeholder="Search FAQs..."
                    onkeyup="searchFAQ()">
                <button class="btn btn-primary">🔍 Search</button>
            </div>
        </div>

        <!-- FAQ Categories -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
            <!-- Getting Started -->
            <div class="card faq-category">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <span style="font-size: 32px;">🚀</span>
                    <h2>Getting Started</h2>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>How do I create an account?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        Click the "Register" button on the login page, fill in your personal information, and verify
                        your email address. Once approved by an administrator, you can start sending money.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>Why is my account pending?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        New accounts require verification by our admin team for security purposes. This usually takes
                        1-2 hours during business hours. You'll receive a notification once your account is approved.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>How do I create my first transaction?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        After logging in, click "New Transaction" from your dashboard. Fill in the sender details,
                        amount in SEK, and upload your payment receipt. The system will automatically calculate the TRY
                        amount.
                    </div>
                </div>
            </div>

            <!-- Transactions -->
            <div class="card faq-category">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <span style="font-size: 32px;">💰</span>
                    <h2>Transactions</h2>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>How long do transactions take?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        Once your payment receipt is uploaded and verified, transactions are typically processed within
                        1-2 business days. Bank reconciliation may take additional time.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>What is the reference code for?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        Your unique reference code (e.g., S2T-20231225-000001) is used to match your transaction with
                        bank statements. Always include this code when contacting support.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>Can I cancel a transaction?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        You can only cancel transactions that are still in "pending" status and haven't been matched
                        with bank statements. Contact support immediately for cancellation requests.
                    </div>
                </div>
            </div>

            <!-- Exchange Rates -->
            <div class="card faq-category">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <span style="font-size: 32px;">💱</span>
                    <h2>Exchange Rates</h2>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>How are exchange rates determined?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        Our exchange rates are updated regularly by administrators based on market rates. The rate shown
                        at the time of your transaction is locked in and guaranteed.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>Will I get the current rate or the rate at transaction time?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        You receive the exchange rate that was displayed when you created the transaction. Rate changes
                        after creation do not affect your transaction.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>Are there any hidden fees?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        No hidden fees! The amount in SEK you send is converted to TRY using the displayed exchange
                        rate. No additional charges are applied.
                    </div>
                </div>
            </div>

            <!-- Payments & Receipts -->
            <div class="card faq-category">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <span style="font-size: 32px;">📎</span>
                    <h2>Payments & Receipts</h2>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>What payment methods are accepted?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        We accept bank transfers in SEK. You'll need to upload a receipt or bank statement showing the
                        transfer to your designated account.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>What file formats are accepted for receipts?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        We accept PDF, JPG, JPEG, and PNG files. Maximum file size is 5MB. Make sure the receipt clearly
                        shows the transaction amount and reference.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>Can I upload a receipt later?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        Yes! You can create a transaction first and upload the receipt later from the transaction
                        details page. However, the transaction won't be processed until the receipt is uploaded.
                    </div>
                </div>
            </div>

            <!-- Security -->
            <div class="card faq-category">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <span style="font-size: 32px;">🔒</span>
                    <h2>Security</h2>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>How is my data protected?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        We use industry-standard encryption, secure HTTPS connections, and never store passwords in
                        plain text. Your financial information is always encrypted.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>What should I do if I suspect unauthorized access?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        Immediately change your password and contact our support team. We'll help secure your account
                        and investigate any suspicious activity.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>Is two-factor authentication available?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        Yes! We recommend enabling 2FA in your profile settings for an extra layer of security. You can
                        use Google Authenticator or similar apps.
                    </div>
                </div>
            </div>

            <!-- Account Management -->
            <div class="card faq-category">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <span style="font-size: 32px;">👤</span>
                    <h2>Account Management</h2>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>How do I update my personal information?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        Go to your Profile page and click "Edit Profile". You can update your name, email, and phone
                        number. Email changes require re-verification.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>How do I change my password?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        Visit Profile → Change Password. You'll need your current password to set a new one. Choose a
                        strong, unique password.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFAQ(this)">
                        <span>Can I deactivate my account?</span>
                        <span class="faq-icon">▼</span>
                    </div>
                    <div class="faq-answer">
                        Yes, you can deactivate your account from Profile → Deactivate Account. This will suspend your
                        account until you contact support to reactivate it.
                    </div>
                </div>
            </div>
        </div>

        <!-- Still Need Help -->
        <div class="card"
            style="margin-top: 40px; background: linear-gradient(145deg, var(--primary), var(--primary-dark)); color: white; text-align: center;">
            <h2 style="color: white; margin-bottom: 20px;">Still have questions?</h2>
            <p style="color: white; opacity: 0.9; margin-bottom: 30px;">Our support team is available 24/7 to help you
            </p>
            <div style="display: flex; gap: 20px; justify-content: center;">
                <a href="support.php" class="btn" style="background: white; color: var(--primary);">Contact Support</a>
                <a href="mailto:<?php echo getSetting('contact_email', 'support@exchange.com'); ?>" class="btn"
                    style="background: transparent; color: white; border: 2px solid white;">Email Us</a>
            </div>
        </div>
    </div>

    <style>
    .faq-item {
        border-bottom: 1px solid var(--border);
        margin-bottom: 16px;
    }

    .faq-item:last-child {
        border-bottom: none;
    }

    .faq-question {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        cursor: pointer;
        font-weight: 600;
    }

    .faq-answer {
        display: none;
        padding: 0 0 16px 0;
        color: var(--gray);
        line-height: 1.6;
    }

    .faq-answer.show {
        display: block;
    }

    .faq-icon {
        transition: transform 0.3s;
    }

    .faq-icon.rotate {
        transform: rotate(180deg);
    }
    </style>

    <script>
    function toggleFAQ(element) {
        const answer = element.nextElementSibling;
        const icon = element.querySelector('.faq-icon');

        answer.classList.toggle('show');
        icon.classList.toggle('rotate');
    }

    function searchFAQ() {
        const search = document.getElementById('faqSearch').value.toLowerCase();
        const categories = document.querySelectorAll('.faq-category');

        categories.forEach(category => {
            const questions = category.querySelectorAll('.faq-question');
            let hasMatch = false;

            questions.forEach(question => {
                const text = question.querySelector('span:first-child').textContent.toLowerCase();
                const answer = question.nextElementSibling;

                if (text.includes(search)) {
                    question.style.display = 'flex';
                    if (search.length > 0) {
                        answer.classList.add('show');
                        question.querySelector('.faq-icon').classList.add('rotate');
                    }
                    hasMatch = true;
                } else {
                    question.style.display = 'none';
                    answer.classList.remove('show');
                    question.querySelector('.faq-icon').classList.remove('rotate');
                }
            });

            if (hasMatch || search.length === 0) {
                category.style.display = 'block';
            } else {
                category.style.display = 'none';
            }
        });
    }
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>