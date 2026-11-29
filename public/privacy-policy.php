<?php
require_once dirname(__DIR__).'/app/bootstrap.php';
use SocialFlow\Support\Security;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SocialFlow AI Privacy Policy - How we collect, use, and protect your personal information">
    <meta name="theme-color" content="#10151f">
    <title>Privacy Policy | SocialFlow AI</title>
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
                        <li class="breadcrumb-item active" aria-current="page">Privacy Policy</li>
                    </ol>
                </nav>
                <h1>Privacy Policy</h1>
                <p class="lead mt-3">Last updated: November 29, 2026. This policy explains how SocialFlow AI ("we", "our", "us") collects, uses, and protects your information when you use our social media management platform.</p>
            </div>
        </header>

        <main class="legal-content">
            <nav class="toc" aria-label="Table of Contents">
                <h3>Table of Contents</h3>
                <ul>
                    <li><a href="#introduction">1. Introduction</a></li>
                    <li><a href="#information-we-collect">2. Information We Collect</a></li>
                    <li><a href="#how-we-use-information">3. How We Use Your Information</a></li>
                    <li><a href="#data-sharing">4. Data Sharing & Third Parties</a></li>
                    <li><a href="#social-media-integration">5. Social Media Platform Integration</a></li>
                    <li><a href="#data-retention">6. Data Retention & Deletion</a></li>
                    <li><a href="#your-rights">7. Your Rights & Choices</a></li>
                    <li><a href="#security">8. Security</a></li>
                    <li><a href="#international-transfers">9. International Data Transfers</a></li>
                    <li><a href="#children">10. Children's Privacy</a></li>
                    <li><a href="#changes">11. Changes to This Policy</a></li>
                    <li><a href="#contact">12. Contact Us</a></li>
                </ul>
            </nav>

            <section id="introduction" class="legal-section">
                <h2>1. Introduction</h2>
                <p>Welcome to SocialFlow AI. We are committed to protecting your privacy and ensuring transparency about how we handle your personal information. This Privacy Policy applies to all services offered by SocialFlow AI, including our web application, API, and related services (collectively, the "Service").</p>
                <p>By using our Service, you agree to the collection and use of information in accordance with this policy. If you do not agree with this policy, please do not use our Service.</p>
            </section>

            <section id="information-we-collect" class="legal-section">
                <h2>2. Information We Collect</h2>
                <h3>2.1 Information You Provide Directly</h3>
                <ul>
                    <li><strong>Account Information:</strong> Name, email address, password (hashed), and profile picture when you create an account.</li>
                    <li><strong>Social Media Account Data:</strong> When you connect social media accounts (Facebook, Instagram, LinkedIn, X/Twitter, etc.), we receive your public profile information, account name, and profile picture via OAuth.</li>
                    <li><strong>Content You Create:</strong> Posts, captions, hashtags, images, schedules, and campaigns you create within the platform.</li>
                    <li><strong>Preferences & Settings:</strong> Timezone, theme preference, default AI provider, and other configuration choices.</li>
                </ul>

                <h3>2.2 Information Collected Automatically</h3>
                <ul>
                    <li><strong>Usage Data:</strong> IP address, browser type, operating system, referring URLs, pages visited, and timestamps.</li>
                    <li><strong>Device Information:</strong> Device type, unique device identifiers, and mobile network information.</li>
                    <li><strong>Cookies & Similar Technologies:</strong> We use essential cookies for authentication, security, and session management. See our Cookie Policy for details.</li>
                </ul>

                <h3>2.3 Information from Third Parties</h3>
                <p>When you connect social media accounts via OAuth, we receive access tokens and limited profile data as permitted by each platform's API and your privacy settings on those platforms. We only request the minimum permissions necessary for the Service to function.</p>
            </section>

            <section id="how-we-use-information" class="legal-section">
                <h2>3. How We Use Your Information</h2>
                <p>We use the information we collect for the following purposes:</p>
                <ul>
                    <li><strong>Provide the Service:</strong> Authenticate you, manage your account, enable social media posting, scheduling, and analytics.</li>
                    <li><strong>AI Content Generation:</strong> Process your prompts and content through AI providers (OpenAI, Google Gemini, Cloudflare Workers AI) to generate social media posts and images. Your prompts are sent to these providers solely for generation purposes.</li>
                    <li><strong>Improve & Personalize:</strong> Analyze usage patterns to improve features, fix bugs, and personalize your experience.</li>
                    <li><strong>Communication:</strong> Send service-related emails (account verification, password reset, security alerts, billing notices). We do not send marketing emails without your consent.</li>
                    <li><strong>Security & Fraud Prevention:</strong> Detect and prevent unauthorized access, fraud, and abuse.</li>
                    <li><strong>Legal Compliance:</strong> Comply with applicable laws, regulations, and legal processes.</li>
                </ul>
            </section>

            <section id="data-sharing" class="legal-section">
                <h2>4. Data Sharing & Third Parties</h2>
                <p>We do not sell your personal information. We share data only in the following circumstances:</p>
                <ul>
                    <li><strong>AI Service Providers:</strong> We send your prompts and content to AI providers (OpenAI, Google, Cloudflare) solely to generate responses. These providers do not use your data for training their models (per their API terms).</li>
                    <li><strong>Social Media Platforms:</strong> When you publish content, we transmit it to the respective platform's API (Facebook, Instagram, LinkedIn, X/Twitter, etc.) per your instructions.</li>
                    <li><strong>Service Providers:</strong> Third-party vendors who host our infrastructure, provide analytics, or support operations (e.g., cloud hosting, error tracking). They are contractually bound to protect your data.</li>
                    <li><strong>Legal Requirements:</strong> When required by law, court order, or to protect our rights and safety.</li>
                    <li><strong>Business Transfers:</strong> In the event of a merger, acquisition, or sale of assets, your information may be transferred as part of the business.</li>
                </ul>
            </section>

            <section id="social-media-integration" class="legal-section">
                <h2>5. Social Media Platform Integration</h2>
                <p>SocialFlow AI integrates with major social media platforms via their official APIs. This section addresses platform-specific data handling:</p>
                <div class="highlight-box">
                    <strong>Facebook & Instagram (Meta):</strong> We use Meta's Graph API with OAuth 2.0. We request only the permissions needed for publishing content and reading insights. Access tokens are encrypted at rest. We comply with Meta's Platform Terms and Data Use Policy.
                </div>
                <div class="highlight-box">
                    <strong>LinkedIn:</strong> We use LinkedIn's Marketing Developer Platform. Tokens are stored securely and refreshed per LinkedIn's guidelines.
                </div>
                <div class="highlight-box">
                    <strong>X (Twitter):</strong> We use X API v2 with OAuth 2.0. We adhere to X's Developer Agreement and Policy.
                </div>
                <p>For all platforms: We never access private messages, friend lists, or data beyond what you explicitly authorize. You can revoke access at any time from the platform's settings or within SocialFlow AI.</p>
            </section>

            <section id="data-retention" class="legal-section">
                <h2>6. Data Retention & Deletion</h2>
                <h3>6.1 Retention Periods</h3>
                <ul>
                    <li><strong>Account Data:</strong> Retained while your account is active. Deleted within 30 days of account deletion request.</li>
                    <li><strong>Content & Posts:</strong> Retained until you delete them or your account is deleted.</li>
                    <li><strong>Access Tokens:</strong> Encrypted and stored only while the connection is active. Deleted immediately upon disconnection.</li>
                    <li><strong>Usage Logs:</strong> Retained for 12 months for security and analytics.</li>
                    <li><strong>Backup Data:</strong> May persist in encrypted backups for up to 90 days after deletion.</li>
                </ul>

                <h3>6.2 Data Deletion Requests</h3>
                <p>You can request deletion of your data at any time by:</p>
                <ul>
                    <li>Using the <a href="/data-deletion.php">Data Deletion Request</a> page</li>
                    <li>Emailing <code>privacy@socialflow.ai</code> with "Data Deletion Request" in the subject</li>
                    <li>Using the "Delete Account" option in your account settings</li>
                </ul>
                <p>We will process verified requests within 30 days. Some data may be retained as required by law or for legitimate business purposes (e.g., fraud prevention, legal compliance).</p>
            </section>

            <section id="your-rights" class="legal-section">
                <h2>7. Your Rights & Choices</h2>
                <p>Depending on your jurisdiction, you may have the following rights:</p>
                <ul>
                    <li><strong>Access:</strong> Request a copy of your personal data.</li>
                    <li><strong>Rectification:</strong> Correct inaccurate or incomplete data.</li>
                    <li><strong>Erasure:</strong> Request deletion of your data (see Section 6.2).</li>
                    <li><strong>Restriction:</strong> Limit how we process your data.</li>
                    <li><strong>Portability:</strong> Receive your data in a structured, machine-readable format.</li>
                    <li><strong>Objection:</strong> Object to processing based on legitimate interests.</li>
                    <li><strong>Withdraw Consent:</strong> Withdraw consent for optional processing at any time.</li>
                </ul>
                <p>To exercise these rights, contact us at <code>privacy@socialflow.ai</code>. We will respond within 30 days (or as required by applicable law).</p>
            </section>

            <section id="security" class="legal-section">
                <h2>8. Security</h2>
                <p>We implement industry-standard security measures to protect your information:</p>
                <ul>
                    <li>Encryption in transit (TLS 1.2+) and at rest (AES-256 for sensitive data)</li>
                    <li>Secure password hashing using bcrypt/Argon2</li>
                    <li>OAuth 2.0 with PKCE for social media authentication</li>
                    <li>CSRF protection, XSS prevention, and secure headers</li>
                    <li>Regular security audits and vulnerability scanning</li>
                    <li>Access controls and principle of least privilege</li>
                </ul>
                <p>While we strive to protect your data, no method of transmission or storage is 100% secure. We encourage you to use strong passwords and enable two-factor authentication where available.</p>
            </section>

            <section id="international-transfers" class="legal-section">
                <h2>9. International Data Transfers</h2>
                <p>SocialFlow AI operates globally. Your data may be transferred to and processed in countries other than your own, including the United States. We ensure appropriate safeguards are in place, such as Standard Contractual Clauses (SCCs) and adequacy decisions, to protect your data during international transfers.</p>
            </section>

            <section id="children" class="legal-section">
                <h2>10. Children's Privacy</h2>
                <p>Our Service is not directed to children under 13 (or the applicable age in your jurisdiction). We do not knowingly collect personal information from children. If you believe we have collected data from a child, please contact us immediately and we will delete it.</p>
            </section>

            <section id="changes" class="legal-section">
                <h2>11. Changes to This Policy</h2>
                <p>We may update this Privacy Policy from time to time. Material changes will be communicated via email or a prominent notice in the Service. The "Last updated" date at the top of this page will be revised. Continued use of the Service after changes constitutes acceptance.</p>
            </section>

            <section id="contact" class="legal-section">
                <h2>12. Contact Us</h2>
                <p>If you have questions, concerns, or requests regarding this Privacy Policy or your data, please contact us:</p>
                <ul>
                    <li><strong>Email:</strong> <a href="mailto:privacy@socialflows.freedev.app">privacy@socialflows.freedev.app</a></li>
                    <li><strong>Data Protection Officer:</strong> <a href="mailto:dpo@socialflows.freedev.app">dpo@socialflows.freedev.app</a></li>
                    <li><strong>Postal Address:</strong> SocialFlow AI, Privacy Team, [Your Business Address]</li>
                </ul>
                <p>We aim to respond to all inquiries within 30 days.</p>
            </section>
        </main>

        <footer class="py-4 border-top" style="border-color: var(--line) !important;">
            <div class="container text-center text-muted small">
                &copy; 2026 SocialFlow AI. All rights reserved.
                <a href="/terms.php" class="ms-3">Terms of Service</a>
                <a href="/cookie-policy.php" class="ms-3">Cookie Policy</a>
            </div>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>