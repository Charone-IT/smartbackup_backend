@extends('layouts.site')

@section('content')
<section class="hero">
    <div class="site-container hero-grid">
        <div class="hero-copy">
            <span class="tag"><span class="dot"></span> Autonomous · encrypted · always on</span>
            <h1>The vault that<br><span class="grad">backs itself up.</span></h1>
            <p class="hero-lead">Smart Backup quietly protects every photo and document, indexes them with AI, and hands anything back the instant you need it.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="#get-started">Open your vault <span aria-hidden="true">→</span></a>
                <a class="btn btn-ghost btn-lg" href="#how">See how it works</a>
            </div>
            <div class="hero-meta">
                <div><strong>256-bit</strong><small>End-to-end encryption</small></div>
                <div><strong>&lt;30s</strong><small>Typical recovery</small></div>
                <div><strong>∞</strong><small>Version history</small></div>
            </div>
        </div>

        <div class="hero-visual">
            <div class="console" aria-label="Live backup activity">
                <div class="console-bar">
                    <i></i><i></i><i></i>
                    <span>smartbackup — session.log</span>
                </div>
                <div class="console-body" data-console-body></div>
                <div class="console-foot">
                    <span>protecting</span>
                    <span class="bar"><b data-console-bar></b></span>
                    <span class="pct" data-console-pct>0%</span>
                </div>
            </div>
        </div>
    </div>

    <div class="site-container">
        <div class="marquee" aria-hidden="true">
            <div class="marquee-track">
                <span><b>Photos</b> auto-protected</span>
                <span><b>Documents</b> versioned</span>
                <span><b>AI</b> content search</span>
                <span><b>Zero-knowledge</b> encryption</span>
                <span><b>One-tap</b> recovery</span>
                <span><b>Every</b> device</span>
                <span><b>Photos</b> auto-protected</span>
                <span><b>Documents</b> versioned</span>
                <span><b>AI</b> content search</span>
                <span><b>Zero-knowledge</b> encryption</span>
                <span><b>One-tap</b> recovery</span>
                <span><b>Every</b> device</span>
            </div>
        </div>
    </div>
</section>

<section id="features" class="section">
    <div class="site-container">
        <div class="section-head">
            <span class="kicker">Capabilities</span>
            <h2>Everything a backup should have quietly done years ago</h2>
            <p>Six systems working together so your files stay protected, findable, and recoverable — without you lifting a finger.</p>
        </div>

        <div class="bento">
            <article class="tile tile-wide">
                <div class="tile-glyph">↻</div>
                <h3>Set-and-forget backup</h3>
                <p>Choose what matters once. Smart Backup watches for changes and protects new files in the background on your terms.</p>
                <ul>
                    <li>Flexible schedules &amp; Wi-Fi / battery rules</li>
                    <li>Smart duplicate detection</li>
                    <li>Resumable, interruption-proof sessions</li>
                </ul>
            </article>

            <article class="tile tile-tall">
                <div class="tile-glyph">✦</div>
                <h3>AI content search</h3>
                <p>Find files by what's inside them — even photos. Describe it in plain language and get the exact match.</p>
                <div class="visual">
                    <div class="q">“sunset photo from the beach trip”</div>
                    <div class="r"><span class="chip">JPG</span> Summer_trip_2026.jpg <small>98%</small></div>
                    <div class="r"><span class="chip">PDF</span> Trip_itinerary.pdf <small>81%</small></div>
                </div>
            </article>

            <article class="tile tile-third">
                <div class="tile-glyph">⟲</div>
                <h3>Time-travel</h3>
                <p>Every version kept and restorable. Roll back a bad edit in one tap.</p>
            </article>

            <article class="tile tile-third">
                <div class="tile-glyph">⌁</div>
                <h3>Instant recovery</h3>
                <p>Pull any file back to any device in seconds — originals intact.</p>
            </article>

            <article class="tile tile-half">
                <div class="tile-glyph">🔒</div>
                <h3>Zero-knowledge security</h3>
                <p>Encrypted in transit and at rest, with revocable device tokens and explicit, revocable AI consent. Your data stays yours.</p>
            </article>

            <article class="tile tile-half">
                <div class="tile-glyph">◎</div>
                <h3>Truly cross-device</h3>
                <p>One secure account keeps mobile, desktop, and web perfectly in sync, with independent session control for each device.</p>
            </article>
        </div>
    </div>
</section>

<section id="how" class="section section-tinted">
    <div class="site-container">
        <div class="section-head">
            <span class="kicker">The pipeline</span>
            <h2>Four steps, running on autopilot</h2>
        </div>
        <div class="flow">
            <div class="flow-steps">
                <div class="step">
                    <span class="n">1</span>
                    <div><h4>Detect</h4><p>New and changed files are spotted the moment they land on your device.</p></div>
                </div>
                <div class="step">
                    <span class="n">2</span>
                    <div><h4>Encrypt</h4><p>Each file is checksummed and encrypted before it ever leaves your hands.</p></div>
                </div>
                <div class="step">
                    <span class="n">3</span>
                    <div><h4>Index</h4><p>With your consent, AI builds a private, searchable understanding of every file — text and images alike.</p></div>
                </div>
                <div class="step">
                    <span class="n">4</span>
                    <div><h4>Recover</h4><p>Search by meaning, pick a version, and restore to any device in seconds.</p></div>
                </div>
            </div>
            <div class="flow-art" aria-hidden="true">
                <div class="ring a"></div>
                <div class="ring b"></div>
                <div class="vault">🔒</div>
                <span class="orb o1">encrypted</span>
                <span class="orb o2">indexed</span>
                <span class="orb o3">recoverable</span>
            </div>
        </div>
    </div>
</section>

<section id="pricing" class="section">
    <div class="site-container">
        <div class="section-head">
            <span class="kicker">Pricing</span>
            <h2>Protection that scales with your memories</h2>
            <p>Start free. Upgrade only when you outgrow it. Cancel anytime — your files always stay yours.</p>
        </div>
        <div class="plans">
            <article class="plan">
                <h3>Personal</h3>
                <div class="price">Free<span></span></div>
                <p class="note">For getting your essentials safe.</p>
                <ul>
                    <li>5 GB encrypted storage</li>
                    <li>Automatic photo &amp; document backup</li>
                    <li>Version history &amp; recovery</li>
                    <li>One device</li>
                </ul>
                <a class="btn btn-ghost" href="#get-started">Start free</a>
            </article>

            <article class="plan featured">
                <span class="badge">Most popular</span>
                <h3>Pro</h3>
                <div class="price">$6<span>/mo</span></div>
                <p class="note">For power users who never want to lose a thing.</p>
                <ul>
                    <li>1 TB encrypted storage</li>
                    <li>AI content &amp; image search</li>
                    <li>Unlimited version history</li>
                    <li>Up to 5 devices</li>
                    <li>Priority recovery</li>
                </ul>
                <a class="btn btn-primary" href="#get-started">Open your vault</a>
            </article>

            <article class="plan">
                <h3>Family</h3>
                <div class="price">$12<span>/mo</span></div>
                <p class="note">One vault for the whole household.</p>
                <ul>
                    <li>4 TB shared storage</li>
                    <li>Everything in Pro</li>
                    <li>Up to 6 members</li>
                    <li>Shared &amp; private spaces</li>
                </ul>
                <a class="btn btn-ghost" href="#get-started">Protect your family</a>
            </article>
        </div>
    </div>
</section>

<section id="faq" class="section section-tinted">
    <div class="site-container">
        <div class="section-head">
            <span class="kicker">Answers</span>
            <h2>Good questions, straight answers</h2>
        </div>
        <div class="faq" data-faq>
            <details open>
                <summary>What happens if I delete a file by accident? <span class="ic">+</span></summary>
                <p>Deleted files move to a protected trash first, and full version history means you can recover an earlier copy even after changes. Restoring is one tap from the app.</p>
            </details>
            <details>
                <summary>How does the AI search understand my photos? <span class="ic">+</span></summary>
                <p>With your explicit consent, a vision model builds a private description of each image and a semantic index of your documents. You search by meaning — “beach sunset,” “tax receipt” — instead of filenames. Consent can be revoked anytime.</p>
            </details>
            <details>
                <summary>Is my data actually private? <span class="ic">+</span></summary>
                <p>Yes. Files are encrypted in transit and at rest, each device gets its own revocable token, and AI indexing only runs on the content you allow. We're built so your data stays yours.</p>
            </details>
            <details>
                <summary>Does it drain my battery or data? <span class="ic">+</span></summary>
                <p>You set the rules — Wi-Fi only, charging only, specific schedules. Sessions are resumable, so an interruption never means starting over.</p>
            </details>
            <details>
                <summary>Can I use it across devices? <span class="ic">+</span></summary>
                <p>One account keeps mobile, desktop, and web in sync, and each signed-in device is managed independently so you can revoke access without signing out everywhere.</p>
            </details>
        </div>
    </div>
</section>

<section id="get-started" class="cta">
    <div class="site-container">
        <div class="cta-card">
            <span class="kicker">Start today</span>
            <h2>Keep what matters.<br>Lose the worry.</h2>
            <p>Automatic protection, AI-powered recall, and instant recovery — in one beautifully simple vault.</p>
            <div class="cta-actions">
                <a class="btn btn-primary btn-lg" href="mailto:hello@smartbackup.com?subject=Smart%20Backup%20early%20access">Request early access</a>
                <a class="btn btn-ghost btn-lg" href="#features">Explore features</a>
            </div>
        </div>
    </div>
</section>
@endsection
