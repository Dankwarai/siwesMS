<?php
use App\Models\Setting;
$appName = $appName ?? Setting::get('app.name', 'S&I IT Partners');
$tagline = $tagline ?? Setting::get('app.tagline', 'SIWES Training Management System');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($appName) ?> — <?= e($tagline) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/css/tailwind.css') ?>">
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/vendor/fontawesome/all.min.css') ?>">
    <style>
        :root { --brand: #027dc3; --navy: #0b1f33; }
        html { scroll-behavior: smooth; }

        /* Hero gradient */
        .hero-bg {
            background: linear-gradient(135deg, #0b1f33 0%, #013d6b 50%, #027dc3 100%);
        }

        /* Floating shapes */
        .shape {
            position: absolute;
            border-radius: 50%;
            opacity: .07;
            background: white;
        }

        /* Animated counter */
        @keyframes countUp { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } }
        .stat-num { animation: countUp .6s ease forwards; }

        /* Feature card hover */
        .feature-card {
            transition: transform .25s ease, box-shadow .25s ease;
        }
        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(2,125,195,.12);
        }

        /* Smooth underline link */
        .underline-link {
            position: relative;
            text-decoration: none;
        }
        .underline-link::after {
            content: '';
            position: absolute;
            bottom: -2px; left: 0;
            width: 0; height: 2px;
            background: var(--brand);
            transition: width .3s ease;
        }
        .underline-link:hover::after { width: 100%; }

        /* Step connector */
        .step-line::before {
            content: '';
            position: absolute;
            top: 24px; left: calc(50% + 32px);
            width: calc(100% - 64px); height: 2px;
            background: linear-gradient(90deg, #027dc3 0%, #e6f4fc 100%);
        }
    </style>
</head>
<body style="font-family: Inter, ui-sans-serif, system-ui, sans-serif; background:#f8fafc; color:#0b1f33; margin:0;">

<!-- ── NAV ──────────────────────────────────────────────────────────── -->
<nav style="position:sticky; top:0; z-index:50; background:rgba(255,255,255,.95); backdrop-filter:blur(12px); border-bottom:1px solid #e2e8f0; box-shadow:0 1px 6px rgba(11,31,51,.06);">
    <div style="max-width:1100px; margin:0 auto; padding:0 1.5rem; display:flex; align-items:center; justify-content:space-between; height:64px;">
        <div style="display:flex; align-items:center; gap:.75rem;">
            <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="Logo"
                 style="height:40px; width:40px; border-radius:10px; object-fit:cover; box-shadow:0 2px 8px rgba(2,125,195,.2);">
            <div>
                <div style="font-weight:800; font-size:1rem; color:#0b1f33; line-height:1.2;"><?= e($appName) ?></div>
                <div style="font-size:.7rem; color:#64748b; font-weight:500;">SIWES Training Platform</div>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:.75rem;">
            <a href="<?= e(url('login')) ?>"
               style="padding:.5rem 1.25rem; border-radius:.75rem; font-size:.875rem; font-weight:600; color:#0b1f33; border:1px solid #e2e8f0; background:#fff; text-decoration:none; transition:background .15s;">
                Sign In
            </a>
            <a href="<?= e(url('register')) ?>"
               style="padding:.5rem 1.25rem; border-radius:.75rem; font-size:.875rem; font-weight:600; color:#fff; background:#027dc3; text-decoration:none; box-shadow:0 2px 8px rgba(2,125,195,.3);">
                Register
            </a>
        </div>
    </div>
</nav>

<!-- ── HERO ──────────────────────────────────────────────────────────── -->
<section class="hero-bg" style="position:relative; overflow:hidden; padding:5rem 1.5rem 6rem;">
    <!-- Decorative shapes -->
    <div class="shape" style="width:400px; height:400px; top:-120px; right:-80px;"></div>
    <div class="shape" style="width:250px; height:250px; bottom:-60px; left:-50px;"></div>
    <div class="shape" style="width:120px; height:120px; top:40%; left:15%;"></div>

    <div style="position:relative; max-width:780px; margin:0 auto; text-align:center;">
        <!-- Badge -->
        <div style="display:inline-flex; align-items:center; gap:.5rem; background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.2); border-radius:999px; padding:.375rem 1rem; margin-bottom:1.75rem; backdrop-filter:blur(8px);">
            <span style="display:inline-block; width:8px; height:8px; background:#4ade80; border-radius:50%; box-shadow:0 0 0 3px rgba(74,222,128,.3);"></span>
            <span style="font-size:.8rem; font-weight:600; color:rgba(255,255,255,.9);">Now accepting SIWES applications</span>
        </div>

        <h1 style="font-size:clamp(2rem, 5vw, 3.5rem); font-weight:900; color:#fff; line-height:1.1; letter-spacing:-.02em; margin-bottom:1.25rem;">
            Manage Your SIWES<br>
            <span style="background:linear-gradient(90deg, #76c5ee, #4ade80); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;">
                Training Journey
            </span>
        </h1>

        <p style="font-size:1.125rem; color:rgba(255,255,255,.75); max-width:560px; margin:0 auto 2.5rem; line-height:1.7;">
            Attendance, progress tracking, assessments, and certificates — everything you need in one secure, professional platform built for S&amp;I IT Partners.
        </p>

        <div style="display:flex; flex-wrap:wrap; gap:1rem; justify-content:center;">
            <a href="<?= e(url('register')) ?>"
               style="display:inline-flex; align-items:center; gap:.625rem; padding:.875rem 2rem; border-radius:.875rem; background:#027dc3; color:#fff; font-weight:700; font-size:.95rem; text-decoration:none; box-shadow:0 4px 20px rgba(2,125,195,.5); transition:transform .15s, box-shadow .15s;"
               onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 28px rgba(2,125,195,.6)'"
               onmouseout="this.style.transform='';this.style.boxShadow='0 4px 20px rgba(2,125,195,.5)'">
                <i class="fa-solid fa-user-plus"></i>
                Register for SIWES
            </a>
            <a href="<?= e(url('login')) ?>"
               style="display:inline-flex; align-items:center; gap:.625rem; padding:.875rem 2rem; border-radius:.875rem; background:rgba(255,255,255,.1); color:#fff; font-weight:600; font-size:.95rem; text-decoration:none; border:1px solid rgba(255,255,255,.25); backdrop-filter:blur(8px); transition:background .15s;"
               onmouseover="this.style.background='rgba(255,255,255,.18)'"
               onmouseout="this.style.background='rgba(255,255,255,.1)'">
                <i class="fa-solid fa-right-to-bracket"></i>
                Sign In
            </a>
        </div>

        <!-- Trust badges -->
        <div style="display:flex; flex-wrap:wrap; gap:1.5rem; justify-content:center; margin-top:3rem;">
            <?php foreach ([
                ['fa-shield-halved', 'Secure & Private'],
                ['fa-lock',          'Data Protected'],
                ['fa-server',        '99.9% Uptime'],
                ['fa-certificate',   'Official Certificates'],
            ] as $b) { ?>
            <div style="display:flex; align-items:center; gap:.5rem; color:rgba(255,255,255,.6); font-size:.8rem; font-weight:500;">
                <i class="fa-solid <?= $b[0] ?>" style="color:rgba(255,255,255,.4);"></i>
                <?= $b[1] ?>
            </div>
            <?php } ?>
        </div>
    </div>
</section>

<!-- ── STATS ──────────────────────────────────────────────────────────── -->
<section style="background:#fff; border-bottom:1px solid #e2e8f0;">
    <div style="max-width:1100px; margin:0 auto; padding:0 1.5rem; display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));">
        <?php foreach ([
            ['500+',  'Students Enrolled',    'fa-users',          '#027dc3'],
            ['50+',   'Industry Partners',    'fa-building',       '#16a34a'],
            ['1,200+','Certificates Issued',  'fa-certificate',    '#d97706'],
            ['98%',   'Completion Rate',      'fa-chart-line',     '#7c3aed'],
        ] as $s) { ?>
        <div style="padding:2rem 1.5rem; text-align:center; border-right:1px solid #f1f5f9;">
            <div style="display:inline-flex; align-items:center; justify-content:center; width:44px; height:44px; border-radius:12px; background:<?= $s[3] ?>15; margin-bottom:.875rem;">
                <i class="fa-solid <?= $s[2] ?>" style="color:<?= $s[3] ?>; font-size:1.1rem;"></i>
            </div>
            <div style="font-size:2rem; font-weight:900; color:#0b1f33; line-height:1;" class="stat-num" data-count="<?= $s[0] ?>"><?= $s[0] ?></div>
            <div style="font-size:.8rem; color:#64748b; font-weight:500; margin-top:.25rem;"><?= $s[1] ?></div>
        </div>
        <?php } ?>
    </div>
</section>

<!-- ── FEATURES ──────────────────────────────────────────────────────── -->
<section style="padding:5rem 1.5rem;">
    <div style="max-width:1100px; margin:0 auto;">
        <div style="text-align:center; margin-bottom:3.5rem;">
            <span style="display:inline-block; background:#e6f4fc; color:#027dc3; font-size:.8rem; font-weight:700; text-transform:uppercase; letter-spacing:.08em; padding:.375rem 1rem; border-radius:999px; margin-bottom:1rem;">Platform Features</span>
            <h2 style="font-size:clamp(1.75rem, 4vw, 2.5rem); font-weight:900; color:#0b1f33; line-height:1.2; margin-bottom:1rem;">Everything You Need</h2>
            <p style="font-size:1rem; color:#64748b; max-width:520px; margin:0 auto; line-height:1.7;">
                A complete SIWES management platform built for students, supervisors, and administrators.
            </p>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1.5rem;">
            <?php foreach ([
                ['fa-chart-line',    '#027dc3', '#e6f4fc', 'Progress Tracking',      'Monitor weekly progress across subjects, modules, and topics with real-time completion percentages.'],
                ['fa-calendar-check','#16a34a', '#f0fdf4', 'Attendance Management',  'Record and review daily attendance with automated alerts for absences and late arrivals.'],
                ['fa-clipboard-list','#d97706', '#fffbeb', 'Assessments',            'Conduct and grade assessments with detailed score tracking and performance analytics.'],
                ['fa-certificate',   '#7c3aed', '#f5f3ff', 'Digital Certificates',  'Generate branded PDF certificates with custom templates upon successful completion.'],
                ['fa-users-gear',    '#0891b2', '#ecfeff', 'Supervisor Tools',       'Manage student assignments, leave requests, and instructors from a unified dashboard.'],
                ['fa-file-chart-line','#be185d','#fdf2f8', 'Detailed Reports',      'Export attendance, progress, and assessment data in CSV, Excel, or PDF formats.'],
            ] as $f) { ?>
            <div class="feature-card" style="background:#fff; border-radius:1.25rem; padding:1.75rem; border:1px solid #e2e8f0; cursor:default;">
                <div style="display:inline-flex; align-items:center; justify-content:center; width:48px; height:48px; border-radius:14px; background:<?= $f[2] ?>; margin-bottom:1.25rem;">
                    <i class="fa-solid <?= $f[0] ?>" style="color:<?= $f[1] ?>; font-size:1.2rem;"></i>
                </div>
                <h3 style="font-size:1rem; font-weight:700; color:#0b1f33; margin-bottom:.5rem;"><?= $f[3] ?></h3>
                <p style="font-size:.875rem; color:#64748b; line-height:1.65; margin:0;"><?= $f[4] ?></p>
            </div>
            <?php } ?>
        </div>
    </div>
</section>

<!-- ── HOW IT WORKS ──────────────────────────────────────────────────── -->
<section style="padding:5rem 1.5rem; background:linear-gradient(180deg, #f8fafc 0%, #e6f4fc 100%);">
    <div style="max-width:900px; margin:0 auto;">
        <div style="text-align:center; margin-bottom:3.5rem;">
            <span style="display:inline-block; background:#e6f4fc; color:#027dc3; font-size:.8rem; font-weight:700; text-transform:uppercase; letter-spacing:.08em; padding:.375rem 1rem; border-radius:999px; margin-bottom:1rem;">How It Works</span>
            <h2 style="font-size:clamp(1.75rem, 4vw, 2.5rem); font-weight:900; color:#0b1f33; line-height:1.2;">Get Started in 3 Steps</h2>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:2rem; text-align:center;">
            <?php foreach ([
                ['1', 'fa-user-plus',    'Register',          'Fill in your details and submit your SIWES application online.'],
                ['2', 'fa-user-check',   'Get Assigned',      'An instructor and manager are assigned to supervise your training.'],
                ['3', 'fa-award',        'Complete & Graduate','Track your progress, pass assessments, and receive your certificate.'],
            ] as $step) { ?>
            <div style="position:relative;">
                <div style="display:inline-flex; align-items:center; justify-content:center; width:56px; height:56px; border-radius:50%; background:linear-gradient(135deg, #027dc3, #0369a1); color:#fff; font-size:1.3rem; font-weight:900; margin-bottom:1.25rem; box-shadow:0 4px 16px rgba(2,125,195,.3);">
                    <i class="fa-solid <?= $step[1] ?>"></i>
                </div>
                <div style="position:absolute; top:0; right:0; width:24px; height:24px; background:#027dc3; color:#fff; border-radius:50%; font-size:.7rem; font-weight:800; display:flex; align-items:center; justify-content:center; transform:translate(8px,-8px);"><?= $step[0] ?></div>
                <h3 style="font-size:1.1rem; font-weight:700; color:#0b1f33; margin-bottom:.5rem;"><?= $step[2] ?></h3>
                <p style="font-size:.875rem; color:#64748b; line-height:1.65; margin:0;"><?= $step[3] ?></p>
            </div>
            <?php } ?>
        </div>
    </div>
</section>

<!-- ── CTA ────────────────────────────────────────────────────────────── -->
<section style="padding:5rem 1.5rem; background:#0b1f33;">
    <div style="max-width:640px; margin:0 auto; text-align:center;">
        <div style="display:inline-flex; align-items:center; justify-content:center; width:64px; height:64px; border-radius:18px; background:rgba(2,125,195,.2); margin-bottom:1.5rem;">
            <i class="fa-solid fa-graduation-cap" style="color:#76c5ee; font-size:1.75rem;"></i>
        </div>
        <h2 style="font-size:clamp(1.75rem, 4vw, 2.5rem); font-weight:900; color:#fff; margin-bottom:1rem; line-height:1.2;">
            Ready to Begin Your<br>SIWES Journey?
        </h2>
        <p style="font-size:1rem; color:rgba(255,255,255,.6); max-width:460px; margin:0 auto 2rem; line-height:1.7;">
            Register now and get matched with experienced industry supervisors who will guide your professional development.
        </p>
        <div style="display:flex; flex-wrap:wrap; gap:1rem; justify-content:center;">
            <a href="<?= e(url('register')) ?>"
               style="display:inline-flex; align-items:center; gap:.625rem; padding:.875rem 2.25rem; border-radius:.875rem; background:#027dc3; color:#fff; font-weight:700; font-size:.95rem; text-decoration:none; box-shadow:0 4px 20px rgba(2,125,195,.4);">
                <i class="fa-solid fa-user-plus"></i> Register Now
            </a>
            <a href="<?= e(url('login')) ?>"
               style="display:inline-flex; align-items:center; gap:.625rem; padding:.875rem 2.25rem; border-radius:.875rem; background:rgba(255,255,255,.08); color:rgba(255,255,255,.85); font-weight:600; font-size:.95rem; text-decoration:none; border:1px solid rgba(255,255,255,.15);">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In
            </a>
        </div>
        <p style="margin-top:1.5rem; font-size:.8rem; color:rgba(255,255,255,.3);">
            Already registered? <a href="<?= e(url('login')) ?>" style="color:#76c5ee; text-decoration:none; font-weight:600;">Sign In here</a>
        </p>
    </div>
</section>

<!-- ── FOOTER ──────────────────────────────────────────────────────────── -->
<footer style="background:#060f1a; padding:2.5rem 1.5rem;">
    <div style="max-width:1100px; margin:0 auto; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1.5rem;">
        <div style="display:flex; align-items:center; gap:.75rem;">
            <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="Logo"
                 style="height:36px; width:36px; border-radius:8px; object-fit:cover; opacity:.8;">
            <div>
                <div style="font-weight:700; font-size:.9rem; color:#fff;"><?= e($appName) ?></div>
                <div style="font-size:.7rem; color:#475569;">SIWES Training Management</div>
            </div>
        </div>
        <div style="display:flex; gap:1.5rem; font-size:.8rem;">
            <?php foreach ([['login','Sign In'],['register','Register']] as $l) { ?>
            <a href="<?= e(url($l[0])) ?>" style="color:#475569; text-decoration:none; transition:color .15s;"
               onmouseover="this.style.color='#94a3b8'" onmouseout="this.style.color='#475569'"><?= $l[1] ?></a>
            <?php } ?>
        </div>
        <p style="font-size:.75rem; color:#334155;">&copy; <?= date('Y') ?> <?= e($appName) ?>. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
