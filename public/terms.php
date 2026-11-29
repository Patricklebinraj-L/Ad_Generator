<?php
require_once dirname(__DIR__).'/app/bootstrap.php';
use SocialFlow\Support\Security;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SocialFlow AI Terms of Service - Terms and conditions for using our social media management platform">
    <meta name="theme-color" content="#10151f">
    <title>Terms of Service | SocialFlow AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
    <style>
        .legal-page { min-height: 100vh; background: var(--bg); }
        .legal-hero { padding: 80px 20px 40px; background: linear-gradient(180deg, var(--surface) 0%, var(--bg) 100%); border-bottom: 1px solid var(--line); }
        .legal-hero h1 { font: 800 clamp(36px, 5vw, 56px) Manrope; letter-spacing: -1.5px; margin-bottom: 12px; }
        .legal-hero .lead { color: var(--muted); max-width: 720px; }
        .legal-content { max-width: 880px; margin: 0 auto; padding: 40px 20px 80px; }
        .legal-section { margin-bottom: 48px; }
        .legal-section h2 { font: 800 22px Manrope; letter-spacing: -0.5px; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 2px solid var(--accent); display: inline-block; }
        .legal-section h3 { font: 700 18px Manrope; margin: 24px 0 12px; }
        .legal-section p { font-size: 16px; line-height: 1.8; color: var(--text); margin-bottom: 16px; }
        .legal-section ul { margin: 12px 0 16px 24px; }
        .legal-section li { margin-bottom: 8px; line-height: 1.7; }
        .legal-section a { color: var(--accent); text-decoration: none; }
        .legal-section a:hover { text-decoration: underline; }
        .legal-section code { background: var(--surface-2); padding: 2px 6px; border-radius: 4px; font-size: 0.9em; }
        .legal-section .highlight-box { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 24px; margin: 20px 0; }
        .legal-section .highlight-box strong { color: var(--accent); }
        .last-updated { color: var(--muted); font-size: 14px; margin-bottom: 32px; }
        .toc { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 24px; margin-bottom: 40px; }
        .toc h3 { margin-top: 0; margin-bottom: 16px; font-size: 16px; }
        .toc ul { list-style: none; padding: 0; margin: 0; }
        .toc li { margin: 8px 0; }
        .toc a { color: var(--text); text-decoration: none; font-size: 15px; transition: color 0.2s; }
        .toc a:hover { color: var(--accent); }
        @media (max-width: 640px) {
            .legal-hero { padding: 60px 16px 30px; }
            .legal-content { padding: 24px 16px 60px; }
        }
    </style>
</head>
<body>
    <div class="legal-page">
        <header class="legal-hero">
            <div class="container">
                <nav aria-label="Breadcrumb" class="mb-4">
                    <ol class="breadcrumb mb-0" style="background: transparent; padding: 0;">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Terms of Service</li>
                    </ol>
                </nav>
                <h1>Terms of Service</h1>
                <p class="lead mt-3">Last updated: November 29, 2026. By accessing or using SocialFlow AI, you agree to be bound by these Terms of Service.</p>
            </div>
        </header>

        <main class="legal-content">
            <nav class="toc" aria-label="Table of Contents">
                <h3>Table of Contents</h3>
                <ul>
                    <li><a href="#acceptance">1. Acceptance of Terms</a></li>
                    <li><a href="#description">2. Service Description</a></li>
                    <li><a href="#accounts">3. User Accounts</a></li>
                    <li><a href="#acceptable-use">4. Acceptable Use</a></li>
                    <li><a href="#social-media">5. Social Media Platform Compliance</a></li>
                    <li><a href="#ai-features">6. AI Features</a></li>
                    <li><a href="#intellectual-property">7. Intellectual Property</a></li>
                    <li><a href="#subscriptions">8. Subscriptions & Billing</a></li>
                    <li><a href="#termination">9. Termination</a></li>
                    <li><a href="#disclaimers">10. Disclaimers & Limitations</a></li>
                    <li><a href="#indemnification">11. Indemnification</a></li>
                    <li><a href="#governing-law">12. Governing Law</a></li>
                    <li><a href="#changes">13. Changes to Terms</a></li>
                    <li><a href="#contact">14. Contact Us</a></li>
                </ul>
            </nav>

            <section id="acceptance" class="legal-section">
                <h2>1. Acceptance of Terms</h2>
                <p>By creating an account, accessing, or using SocialFlow AI ("the Service", "we", "our", "us"), you agree to be bound by these Terms of Service ("Terms") and our <a href="/privacy-policy.php">Privacy Policy</a>. If you do not agree to these Terms, you may not use the Service.</p>
                <p>These Terms constitute a legally binding agreement between you and SocialFlow AI. You represent that you are at least 18 years old (or the age of majority in your jurisdiction) and have the legal capacity to enter into this agreement.</p>
            </section>

            <section id="description" class="legal-section">
                <h2>2. Service Description</h2>
                <p>SocialFlow AI is a social media management platform that enables users to:</p>
                <ul>
                    <li>Connect and manage multiple social media accounts (Facebook, Instagram, LinkedIn, X/Twitter, TikTok, YouTube)</li>
                    <li>Create, schedule, and publish content across platforms</li>
                    <li>Generate content using AI (text and images)</li>
                    <li>Analyze post performance and engagement</li>
                    <li>Manage content calendars and recurring schedules</li>
                </ul>
                <p>The Service is provided "as is" and we reserve the right to modify, suspend, or discontinue any feature at any time with reasonable notice.</p>
            </section>

            <section id="accounts" class="legal-section">
                <h2>3. User Accounts</h2>
                <h3>3.1 Registration</h3>
                <p>To use the Service, you must create an account with accurate, complete, and current information. You are responsible for maintaining the confidentiality of your account credentials and for all activities under your account.</p>
                <h3>3.2 Account Security</h3>
                <p>You must notify us immediately of any unauthorized use of your account. We are not liable for any loss or damage arising from your failure to protect your credentials.</p>
                <h3>3.3 Account Deletion</h3>
                <p>You may delete your account at any time via the <a href="/data-deletion.php">Data Deletion</a> page. Deletion is irreversible and permanently removes all your data within 30 days.</p>
            </section>

            <section id="acceptable-use" class="legal-section">
                <h2>4. Acceptable Use</h2>
                <p>You agree not to use the Service to:</p>
                <ul>
                    <li>Violate any applicable law, regulation, or third-party rights</li>
                    <li>Post spam, misleading, defamatory, or illegal content</li>
                    <li>Infringe intellectual property rights</li>
                    <li>Harass, abuse, or threaten others</li>
                    <li>Impersonate any person or entity</li>
                    <li>Interfere with or disrupt the Service or connected platforms</li>
                    <li>Automate access beyond permitted API usage</li>
                    <li>Sell, resell, or commercially exploit the Service without authorization</li>
                </ul>
                <p>We reserve the right to suspend or terminate accounts that violate these terms.</p>
            </section>

            <section id="social-media" class="legal-section">
                <h2>5. Social Media Platform Compliance</h2>
                <p>When you connect social media accounts, you grant SocialFlow AI permission to access your account data and perform actions on your behalf per the platform's OAuth authorization. You are responsible for:</p>
                <ul>
                    <li>Complying with each platform's Terms of Service, Developer Policies, and Community Guidelines</li>
                    <li>Ensuring your content complies with platform-specific rules (e.g., Meta's Community Standards, LinkedIn's Professional Community Policies, X's Rules)</li>
                    <li>Maintaining valid OAuth permissions; we cannot publish if tokens expire or are revoked</li>
                </ul>
                <div class="highlight-box">
                    <strong>Important:</strong> SocialFlow AI is not affiliated with, endorsed by, or sponsored by Meta, LinkedIn, X Corp, TikTok, Google, or any other social media platform. We use official APIs in compliance with each platform's developer terms.
                </div>
            </section>

            <section id="ai-features" class="legal-section">
                <h2>6. AI Features</h2>
                <p>The Service includes AI-powered content generation (text and images) using third-party providers (OpenAI, Google Gemini, Cloudflare Workers AI). By using AI features:</p>
                <ul>
                    <li>You acknowledge that AI-generated content may be inaccurate, inappropriate, or biased</li>
                    <li>You are solely responsible for reviewing and editing all AI-generated content before publishing</li>
                    <li>You retain ownership of your inputs and the resulting outputs (subject to provider terms)</li>
                    <li>Your prompts and content are sent to AI providers solely for generation; they are not used for model training per provider API terms</li>
                </ul>
                <p>We do not guarantee the availability, accuracy, or suitability of AI features.</p>
            </section>

            <section id="intellectual-property" class="legal-section">
                <h2>7. Intellectual Property</h2>
                <h3>7.1 Our Rights</h3>
                <p>The Service, including its software, design, trademarks, and content (excluding user content), is owned by SocialFlow AI and protected by intellectual property laws. You may not copy, modify, distribute, or create derivative works without permission.</p>
                <h3>7.2 Your Content</h3>
                <p>You retain all rights to content you create and post through the Service. By posting content, you grant us a worldwide, non-exclusive, royalty-free license to host, store, process, and transmit your content solely to provide the Service.</p>
                <h3>7.3 Feedback</h3>
                <p>Any feedback, suggestions, or ideas you provide become our property and may be used without compensation.</p>
            </section>

            <section id="subscriptions" class="legal-section">
                <h2>8. Subscriptions & Billing</h2>
                <p>SocialFlow AI may offer paid subscription plans. If you subscribe:</p>
                <ul>
                    <li>You agree to pay all fees associated with your plan</li>
                    <li>Subscriptions auto-renew unless cancelled before the renewal date</li>
                    <li>Refunds are provided per our refund policy (contact support)</li>
                    <li>We may change pricing with 30 days' notice</li>
                    <li>Failed payments may result in service suspension</li>
                </ul>
            </section>

            <section id="termination" class="legal-section">
                <h2>9. Termination</h2>
                <p>You may terminate your account at any time via the <a href="/data-deletion.php">Data Deletion</a> page. We may suspend or terminate your access if you violate these Terms, with or without notice. Upon termination:</p>
                <ul>
                    <li>Your right to use the Service ends immediately</li>
                    <li>Your data will be deleted per our <a href="/privacy-policy.php#data-retention">Data Retention</a> policy</li>
                    <li>Provisions that should survive (IP, disclaimers, indemnification) remain in effect</li>
                </ul>
            </section>

            <section id="disclaimers" class="legal-section">
                <h2>10. Disclaimers & Limitations of Liability</h2>
                <h3>10.1 No Warranties</h3>
                <p>The Service is provided "as is" and "as available" without warranties of any kind, express or implied, including merchantability, fitness for a particular purpose, and non-infringement.</p>
                <h3>10.2 Limitation of Liability</h3>
                <p>To the maximum extent permitted by law, SocialFlow AI shall not be liable for any indirect, incidental, special, consequential, or punitive damages, or loss of profits, data, or business opportunities, arising from your use of the Service. Our total liability shall not exceed the amount you paid us in the 12 months preceding the claim.</p>
                <h3>10.3 Third-Party Services</h3>
                <p>The Service integrates with third-party platforms and AI providers. We are not responsible for their availability, actions, or terms.</p>
            </section>

            <section id="indemnification" class="legal-section">
                <h2>11. Indemnification</h2>
                <p>You agree to indemnify, defend, and hold harmless SocialFlow AI, its officers, directors, employees, and agents from and against any claims, damages, losses, and expenses (including reasonable attorneys' fees) arising from your use of the Service, violation of these Terms, or infringement of any third-party rights.</p>
            </section>

            <section id="governing-law" class="legal-section">
                <h2>12. Governing Law & Dispute Resolution</h2>
                <p>These Terms are governed by the laws of [Your Jurisdiction], without regard to conflict of law principles. Any disputes shall be resolved in the courts of [Your Jurisdiction]. If you are a consumer in the EU, you may have additional rights under local consumer protection laws.</p>
            </section>

            <section id="changes" class="legal-section">
                <h2>13. Changes to Terms</h2>
                <p>We may modify these Terms at any time. Material changes will be communicated via email or in-app notice at least 30 days before taking effect. Continued use after changes constitutes acceptance. The "Last updated" date at the top indicates the latest revision.</p>
            </section>

            <section id="contact" class="legal-section">
                <h2>14. Contact Us</h2>
                <p>For questions about these Terms, contact us:</p>
                <ul>
                    <li><strong>Email:</strong> <a href="mailto:legal@socialflows.freedev.app">legal@socialflows.freedev.app</a></li>
                    <li><strong>Support:</strong> <a href="mailto:support@socialflows.freedev.app">support@socialflows.freedev.app</a></li>
                    <li><strong>Postal Address:</strong> SocialFlow AI, Legal Department, [Your Business Address]</li>
                </ul>
            </section>
        </main>

        <footer class="py-4 border-top" style="border-color: var(--line) !important;">
            <div class="container text-center text-muted small">
                &copy; 2026 SocialFlow AI. All rights reserved.
                <a href="/privacy-policy.php" class="ms-3">Privacy Policy</a>
                <a href="/data-deletion.php" class="ms-3">Data Deletion</a>
            </div>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>