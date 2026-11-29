<?php
require_once dirname(__DIR__).'/app/bootstrap.php';
use SocialFlow\Support\Security;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SocialFlow AI - App Category and Platform Information for Facebook App Review">
    <meta name="theme-color" content="#10151f">
    <title>App Category & Platform Info | SocialFlow AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
    <style>
        .category-page { min-height: 100vh; background: var(--bg); }
        .category-hero { padding: 80px 20px 40px; background: linear-gradient(180deg, var(--surface) 0%, var(--bg) 100%); border-bottom: 1px solid var(--line); }
        .category-hero h1 { font: 800 clamp(36px, 5vw, 56px) Manrope; letter-spacing: -1.5px; margin-bottom: 12px; }
        .category-hero .lead { color: var(--muted); max-width: 720px; }
        .category-content { max-width: 880px; margin: 0 auto; padding: 40px 20px 80px; }
        .category-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 32px; margin-bottom: 24px; }
        .category-card h2 { font: 800 22px Manrope; letter-spacing: -0.5px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
        .category-card h2 i { color: var(--accent); }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
        .info-item { background: var(--surface-2); border-radius: 12px; padding: 20px; }
        .info-item .label { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: var(--muted); margin-bottom: 8px; }
        .info-item .value { font-size: 16px; font-weight: 500; color: var(--text); }
        .info-item .value a { color: var(--accent); text-decoration: none; }
        .info-item .value a:hover { text-decoration: underline; }
        .platform-list { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 16px; }
        .platform-badge { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; background: var(--surface-2); border-radius: 10px; font-size: 14px; font-weight: 500; }
        .platform-badge i { font-size: 18px; }
        .platform-badge.facebook { color: #1877f2; }
        .platform-badge.instagram { color: #e4405f; }
        .platform-badge.linkedin { color: #0a66c2; }
        .platform-badge.twitter { color: #1da1f2; }
        .platform-badge.tiktok { color: #000; }
        .platform-badge.youtube { color: #ff0000; }
        .permissions-table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .permissions-table th, .permissions-table td { padding: 12px 16px; text-align: left; border-bottom: 1px solid var(--line); }
        .permissions-table th { font-weight: 600; color: var(--muted); font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; }
        .permissions-table td { font-size: 14px; }
        .permissions-table tr:last-child td { border-bottom: none; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-primary { background: var(--accent)22; color: var(--accent); }
        .badge-success { background: var(--mint)22; color: var(--mint); }
        .badge-warning { background: #f59e0b22; color: #f59e0b; }
        .feature-list { list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 12px; }
        .feature-list li { display: flex; align-items: flex-start; gap: 12px; padding: 16px; background: var(--surface-2); border-radius: 12px; }
        .feature-list i { color: var(--mint); font-size: 18px; margin-top: 2px; flex-shrink: 0; }
        .feature-list strong { display: block; margin-bottom: 4px; }
        .feature-list span { color: var(--muted); font-size: 14px; }
        @media (max-width: 640px) {
            .category-hero { padding: 60px 16px 30px; }
            .category-content { padding: 24px 16px 60px; }
            .category-card { padding: 24px; }
        }
    </style>
</head>
<body>
    <div class="category-page">
        <header class="category-hero">
            <div class="container">
                <nav aria-label="Breadcrumb" class="mb-4">
                    <ol class="breadcrumb mb-0" style="background: transparent; padding: 0;">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">App Category & Platform Info</li>
                    </ol>
                </nav>
                <h1>App Category & Platform Information</h1>
                <p class="lead mt-3">This page provides transparency about SocialFlow AI's classification, platform integrations, and data usage for app review purposes (Facebook, Meta, and other platforms).</p>
            </div>
        </header>

        <main class="category-content">
            <section class="category-card">
                <h2><i class="fa-solid fa-tag"></i> Primary Category</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="label">Facebook App Category</div>
                        <div class="value">
                            <span class="badge badge-primary">Business</span>
                            <span class="badge badge-success ms-2">Productivity</span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="label">App Type</div>
                        <div class="value">Social Media Management / Marketing Tool</div>
                    </div>
                    <div class="info-item">
                        <div class="label">Target Audience</div>
                        <div class="value">Businesses, marketers, content creators, agencies</div>
                    </div>
                    <div class="info-item">
                        <div class="label">Primary Use Case</div>
                        <div class="value">Schedule, publish, and analyze social media content across multiple platforms with AI assistance</div>
                    </div>
                </div>
            </section>

            <section class="category-card">
                <h2><i class="fa-solid fa-globe"></i> Platform Integrations</h2>
                <p style="color: var(--muted); margin-bottom: 16px;">SocialFlow AI integrates with the following social media platforms via their official APIs:</p>
                <div class="platform-list">
                    <span class="platform-badge facebook"><i class="fa-brands fa-facebook"></i> Facebook Pages</span>
                    <span class="platform-badge instagram"><i class="fa-brands fa-instagram"></i> Instagram Business</span>
                    <span class="platform-badge linkedin"><i class="fa-brands fa-linkedin"></i> LinkedIn Pages</span>
                    <span class="platform-badge twitter"><i class="fa-brands fa-x-twitter"></i> X (Twitter)</span>
                    <span class="platform-badge tiktok"><i class="fa-brands fa-tiktok"></i> TikTok</span>
                    <span class="platform-badge youtube"><i class="fa-brands fa-youtube"></i> YouTube</span>
                </div>
                <p style="color: var(--muted); font-size: 14px; margin-top: 16px;">All integrations use official OAuth 2.0 flows and platform-approved APIs. No unofficial or scraping methods are used.</p>
            </section>

            <section class="category-card">
                <h2><i class="fa-solid fa-key"></i> Requested Permissions & Scopes</h2>
                <p style="color: var(--muted); margin-bottom: 16px;">We request only the minimum permissions necessary for core functionality:</p>
                <table class="permissions-table">
                    <thead>
                        <tr>
                            <th>Platform</th>
                            <th>Permission / Scope</th>
                            <th>Purpose</th>
                            <th>Required</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><i class="fa-brands fa-facebook facebook"></i> Facebook</td>
                            <td>pages_show_list, pages_read_engagement, pages_manage_posts, pages_manage_metadata</td>
                            <td>List pages, read insights, publish posts, manage page metadata</td>
                            <td><span class="badge badge-primary">Yes</span></td>
                        </tr>
                        <tr>
                            <td><i class="fa-brands fa-instagram instagram"></i> Instagram</td>
                            <td>instagram_basic, instagram_content_publish, pages_show_list, pages_read_engagement</td>
                            <td>Access Instagram Business account, publish content, read insights</td>
                            <td><span class="badge badge-primary">Yes</span></td>
                        </tr>
                        <tr>
                            <td><i class="fa-brands fa-linkedin linkedin"></i> LinkedIn</td>
                            <td>r_liteprofile, r_emailaddress, w_member_social, r_organization_social, w_organization_social</td>
                            <td>Profile info, email, post on behalf of member/organization</td>
                            <td><span class="badge badge-primary">Yes</span></td>
                        </tr>
                        <tr>
                            <td><i class="fa-brands fa-x-twitter twitter"></i> X (Twitter)</td>
                            <td>tweet.read, tweet.write, users.read, offline.access</td>
                            <td>Read/write tweets, read user profile, long-lived tokens</td>
                            <td><span class="badge badge-primary">Yes</span></td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="category-card">
                <h2><i class="fa-solid fa-robot"></i> AI Features & Data Processing</h2>
                <ul class="feature-list">
                    <li>
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                        <div>
                            <strong>AI Content Generation</strong>
                            <span>Generate social media posts, captions, and hashtags using OpenAI, Google Gemini, or Cloudflare Workers AI</span>
                        </div>
                    </li>
                    <li>
                        <i class="fa-solid fa-image"></i>
                        <div>
                            <strong>AI Image Generation</strong>
                            <span>Create images for posts using DALL-E, Imagen, or Cloudflare AI models</span>
                        </div>
                    </li>
                    <li>
                        <i class="fa-solid fa-chart-line"></i>
                        <div>
                            <strong>Content Optimization</strong>
                            <span>AI-powered suggestions for best posting times, hashtag recommendations, and content improvements</span>
                        </div>
                    </li>
                </ul>
                <div class="highlight-box" style="margin-top: 20px; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 20px;">
                    <strong><i class="fa-solid fa-shield-halved"></i> Data Privacy Note:</strong> Prompts and generated content are sent to AI providers solely for generation purposes. We do not use your data to train AI models. API providers (OpenAI, Google, Cloudflare) do not use API data for training per their terms.
                </div>
            </section>

            <section class="category-card">
                <h2><i class="fa-solid fa-database"></i> Data Storage & Handling</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="label">User Data Stored</div>
                        <div class="value">Account info, connected social accounts (encrypted tokens), posts, schedules, settings, usage analytics</div>
                    </div>
                    <div class="info-item">
                        <div class="label">Token Storage</div>
                        <div class="value">Access/refresh tokens encrypted at rest (AES-256), never logged</div>
                    </div>
                    <div class="info-item">
                        <div class="label">Data Retention</div>
                        <div class="value">Active until account deletion; 30-day grace period after deletion request; backups up to 90 days</div>
                    </div>
                    <div class="info-item">
                        <div class="label">Deletion Process</div>
                        <div class="value"><a href="/data-deletion.php">Self-service deletion</a> with email confirmation; irreversible</div>
                    </div>
                </div>
            </section>

            <section class="category-card">
                <h2><i class="fa-solid fa-file-contract"></i> Compliance & Policies</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="label">Privacy Policy</div>
                        <div class="value"><a href="/privacy-policy.php">/privacy-policy.php</a></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Data Deletion</div>
                        <div class="value"><a href="/data-deletion.php">/data-deletion.php</a></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Terms of Service</div>
                        <div class="value"><a href="/terms.php">/terms.php</a></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Cookie Policy</div>
                        <div class="value"><a href="/cookie-policy.php">/cookie-policy.php</a></div>
                    </div>
                </div>
            </section>

            <section class="category-card">
                <h2><i class="fa-solid fa-circle-info"></i> App Review Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="label">App Name</div>
                        <div class="value">SocialFlow AI</div>
                    </div>
                    <div class="info-item">
                        <div class="label">Website</div>
                        <div class="value"><a href="https://socialflows.freedev.app/" target="_blank">https://socialflows.freedev.app/</a></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Privacy Policy URL</div>
                        <div class="value"><a href="https://socialflows.freedev.app/privacy-policy.php" target="_blank">https://socialflows.freedev.app/privacy-policy.php</a></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Data Deletion URL</div>
                        <div class="value"><a href="https://socialflows.freedev.app/data-deletion.php" target="_blank">https://socialflows.freedev.app/data-deletion.php</a></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Support Email</div>
                        <div class="value"><a href="mailto:support@socialflow.ai">support@socialflow.ai</a></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Privacy Email</div>
                        <div class="value"><a href="mailto:privacy@socialflow.ai">privacy@socialflow.ai</a></div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="py-4 border-top" style="border-color: var(--line) !important;">
            <div class="container text-center text-muted small">
                &copy; 2026 SocialFlow AI. All rights reserved.
                <a href="/privacy-policy.php" class="ms-3">Privacy Policy</a>
                <a href="/data-deletion.php" class="ms-3">Data Deletion</a>
                <a href="/terms.php" class="ms-3">Terms of Service</a>
            </div>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>