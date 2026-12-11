<?php
require_once __DIR__ . '/includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    bloge_send_auth_cache_reset_headers();
}

$flash = bloge_pull_flash();
$errorMessage = null;
$loggedInUser = bloge_current_user();
$mainScriptVersion = (int) @filemtime(__DIR__ . '/assets/js/main.js');
$animationsScriptVersion = (int) @filemtime(__DIR__ . '/assets/js/animations.js');
$requestedRedirect = $_POST['redirect'] ?? $_GET['redirect'] ?? '';
$redirectPath = bloge_normalize_redirect_path(
    $requestedRedirect,
    $loggedInUser ? bloge_login_destination_for($loggedInUser) : 'dashboard.php'
);
$loginUrl = bloge_url('login.php?redirect=' . rawurlencode($redirectPath));

if ($loggedInUser && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    bloge_redirect(bloge_url($redirectPath));
}

$nameValue = trim((string) ($_POST['name'] ?? ''));
$emailValue = trim((string) ($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        bloge_check_rate_limit('register', 3, 60);
        bloge_require_valid_csrf($_POST['csrf_token'] ?? null);

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $termsChecked = !empty($_POST['terms']);

        if (mb_strlen($name) > 100) {
            throw new RuntimeException('Name must be 100 characters or less.');
        }

        if (mb_strlen($email) > 255) {
            throw new RuntimeException('Email must be 255 characters or less.');
        }

        if ($password !== $confirmPassword) {
            throw new RuntimeException('Passwords do not match.');
        }

        if (strlen($password) < 8) {
            throw new RuntimeException('Password must be at least 8 characters.');
        }

        if (!$termsChecked) {
            throw new RuntimeException('You must agree to the Terms of Service and Privacy Policy.');
        }

        if (bloge_find_user_by_email($email) !== null) {
            throw new RuntimeException('A user with this email already exists.');
        }

        bloge_record_rate_limit_attempt('register');
        
        // Generate a 6-digit code
        $verificationCode = sprintf('%06d', random_int(100000, 999999));
        
        // Save to session
        $_SESSION['email_verification'] = [
            'name' => $name,
            'email' => $email,
            'password' => $password, // store plaintext temporarily in session, it's server-side only
            'code' => $verificationCode,
            'expires_at' => time() + 900 // valid for 15 minutes
        ];
        
        // Send email
        $settings = bloge_get_contact_settings();
        $emailContent = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
            <div style='text-align: center; margin-bottom: 25px;'>
                <img src='" . bloge_get_site_logo() . "' alt='" . SITE_NAME . " Logo' style='max-height: 50px; width: auto;'>
            </div>
            <h2 style='color: #000666;'>Hello " . bloge_escape($name) . ",</h2>
            <p>Thank you for registering at <strong>" . SITE_NAME . "</strong>.</p>
            <p>Please use the following 6-digit verification code to complete your registration:</p>
            <div style='text-align: center; margin: 30px 0;'>
                <span style='font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #632ce5; background: #eef2ff; padding: 10px 20px; border-radius: 8px;'>" . $verificationCode . "</span>
            </div>
            <p>This code will expire in 15 minutes.</p>
            <p style='margin-top: 30px; font-size: 12px; color: #999;'>Best regards,<br>The " . SITE_NAME . " Team</p>
        </div>";
        
        $mailer = new BlogeMailer($settings);
        $mailer->send($email, "Welcome to " . SITE_NAME . " - Verification Code", $emailContent, SITE_NAME . ' Support', INITIAL_ADMIN_EMAIL);
        
        bloge_redirect(bloge_url('verify.php?redirect=' . rawurlencode($requestedRedirect)));
    } catch (Throwable $exception) {
        $errorMessage = $exception->getMessage();
    }
}


$flashClass = 'auth-alert auth-alert--info';
if ($flash) {
    if (($flash['type'] ?? '') === 'success') {
        $flashClass = 'auth-alert auth-alert--success';
    } elseif (($flash['type'] ?? '') === 'error') {
        $flashClass = 'auth-alert auth-alert--error';
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="en">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Create Account | <?= SITE_NAME ?></title>
    <?php bloge_render_favicons(); ?>
    <?php bloge_render_site_head_code(); ?>
  <meta name="description" content="Create a new CRAFTER PLAY developer account to get access to our licensed football API services, documentation, and real-time match data.">
  <meta name="keywords" content="register, sign up, CRAFTER PLAY account, developer registration, football API access">
  <link
    href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&amp;family=Outfit:wght@300;400;500;600;700;800;900&amp;display=swap"
    rel="stylesheet" />
  <link href="assets/css/animations.css" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          "colors": {
            "on-surface-variant": "#454652",
            "surface-container-lowest": "#ffffff",
            "surface-container-high": "#eae7ef",
            "primary-container": "#1a237e",
            "outline": "#767683",
            "secondary-container": "#7c4dff",
            "on-tertiary-fixed": "#001e30",
            "background": "#fbf8ff",
            "on-secondary-fixed": "#20005f",
            "on-secondary-fixed-variant": "#4f00d0",
            "secondary": "#632ce5",
            "primary-fixed-dim": "#bdc2ff",
            "on-secondary-container": "#fcf6ff",
            "inverse-primary": "#bdc2ff",
            "on-error-container": "#93000a",
            "surface-container-low": "#f5f2fb",
            "on-error": "#ffffff",
            "tertiary": "#001d2f",
            "on-primary-container": "#8690ee",
            "surface-tint": "#4c56af",
            "primary": "#000666",
            "on-primary": "#ffffff",
            "tertiary-fixed": "#cae6ff",
            "outline-variant": "#c6c5d4",
            "on-surface": "#1b1b21",
            "inverse-on-surface": "#f2eff8",
            "surface": "#fbf8ff",
            "on-background": "#1b1b21",
            "on-primary-fixed-variant": "#343d96",
            "tertiary-fixed-dim": "#8dcdff",
            "on-tertiary-fixed-variant": "#004b70",
            "surface-bright": "#fbf8ff",
            "surface-dim": "#dbd9e1",
            "on-tertiary-container": "#00a0e9",
            "surface-variant": "#e4e1ea",
            "secondary-fixed": "#e8deff",
            "primary-fixed": "#e0e0ff",
            "tertiary-container": "#00334e",
            "surface-container-highest": "#e4e1ea",
            "surface-container": "#efecf5",
            "secondary-fixed-dim": "#cdbdff",
            "on-primary": "#ffffff",
            "error-container": "#ffdad6",
            "inverse-surface": "#303036",
            "on-secondary": "#ffffff",
            "on-primary-fixed": "#000767",
            "error": "#ba1a1a"
          },
          "borderRadius": {
            "DEFAULT": "0.5rem",
            "lg": "0.5rem",
            "xl": "0.75rem",
            "full": "9999px"
          },
          "fontFamily": { "sans": ["Outfit", "Cairo", "sans-serif"], "headline": ["Outfit", "Cairo", "sans-serif"], "body": ["Outfit", "Cairo", "sans-serif"], "label": ["Outfit", "Cairo", "sans-serif"] }
        },
      },
    }
  </script>
  <style>
    .glass-panel {
      background: rgba(255, 255, 255, 0.7);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .tech-pattern {
      background-image: radial-gradient(#1a237e 0.5px, transparent 0.5px);
      background-size: 24px 24px;
      opacity: 0.05;
    }
  </style>
</head>

<body class="bg-background font-body text-on-background min-h-screen flex flex-col">
  <main class="flex-grow flex items-center justify-center relative px-4 py-12 overflow-hidden">
    <!-- Abstract Background Elements -->
    <div class="absolute inset-0 tech-pattern pointer-events-none"></div>
    <div class="absolute -top-24 -left-24 w-96 h-96 bg-primary/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-secondary/10 rounded-full blur-3xl pointer-events-none">
    </div>
    
    <!-- Register Card Shell -->
    <div class="w-full max-w-md z-10 reveal-scale">
      <div class="glass-panel p-8 md:p-10 rounded-xl shadow-2xl shadow-primary/5">
        <!-- Brand Anchor -->
        <div class="text-center mb-8">
            <a href="index.php" class="inline-block transition-transform hover:scale-105 active:scale-95">
                <img src="<?= bloge_escape(bloge_get_site_logo()) ?>" alt="<?= SITE_NAME ?>" class="h-10 w-auto mx-auto brightness-110">
            </a>
            <p class="text-on-surface-variant font-label font-medium text-base mt-4">Create your developer account</p>
        </div>

        <!-- Registration Form -->
        <form class="space-y-4" method="post" action="">
          <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>">
          <input type="hidden" name="redirect" value="<?= bloge_escape($requestedRedirect) ?>">

          <div class="space-y-1.5">
            <label class="block text-sm font-medium text-on-surface font-label ml-1" for="name">Full Name</label>
            <div class="relative group">
              <span class="absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">
                <?= bloge_icon('user', 'w-5 h-5') ?>
              </span>
              <input
                class="w-full pl-12 pr-4 py-2.5 bg-surface/50 border border-outline-variant rounded-xl focus:ring-4 focus:ring-primary-container/5 focus:border-primary-container outline-none transition-all placeholder:text-outline/40 font-medium text-sm"
                id="name" name="name" placeholder="John Doe" type="text" value="<?= bloge_escape($nameValue) ?>" required />
            </div>
          </div>

          <div class="space-y-1.5">
            <label class="block text-sm font-medium text-on-surface font-label ml-1" for="email">Email Address</label>
            <div class="relative group">
              <span class="absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">
                <?= bloge_icon('email', 'w-5 h-5') ?>
              </span>
              <input
                class="w-full pl-12 pr-4 py-2.5 bg-surface/50 border border-outline-variant rounded-xl focus:ring-4 focus:ring-primary-container/5 focus:border-primary-container outline-none transition-all placeholder:text-outline/40 font-medium text-sm"
                id="email" name="email" placeholder="dev@<?= strtolower(str_replace(' ', '-', SITE_NAME)) ?>.io" type="email" value="<?= bloge_escape($emailValue) ?>" required />
            </div>
          </div>

          <div class="space-y-1.5">
            <label class="block text-sm font-medium text-on-surface font-label ml-1" for="password">Password</label>
            <div class="relative group">
              <span class="absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">
                <?= bloge_icon('shield-user', 'w-5 h-5') ?>
              </span>
              <input
                class="w-full pl-12 pr-12 py-2.5 bg-surface/50 border border-outline-variant rounded-xl focus:ring-4 focus:ring-primary-container/5 focus:border-primary-container outline-none transition-all placeholder:text-outline/40 font-medium text-sm"
                id="password" name="password" placeholder="••••••••" type="password" required />
              <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-outline hover:text-primary transition-colors toggle-password" aria-label="Toggle password visibility">
                <span class="eye-closed-icon"><?= bloge_icon('eye-closed', 'w-5 h-5') ?></span>
                <span class="eye-icon hidden"><?= bloge_icon('eye', 'w-5 h-5') ?></span>
              </button>
            </div>
          </div>

          <div class="space-y-1.5">
            <label class="block text-sm font-medium text-on-surface font-label ml-1" for="confirm_password">Confirm Password</label>
            <div class="relative group">
              <span class="absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">
                <?= bloge_icon('shield-user', 'w-5 h-5') ?>
              </span>
              <input
                class="w-full pl-12 pr-12 py-2.5 bg-surface/50 border border-outline-variant rounded-xl focus:ring-4 focus:ring-primary-container/5 focus:border-primary-container outline-none transition-all placeholder:text-outline/40 font-medium text-sm"
                id="confirm_password" name="confirm_password" placeholder="••••••••" type="password" required />
              <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-outline hover:text-primary transition-colors toggle-password" aria-label="Toggle password visibility">
                <span class="eye-closed-icon"><?= bloge_icon('eye-closed', 'w-5 h-5') ?></span>
                <span class="eye-icon hidden"><?= bloge_icon('eye', 'w-5 h-5') ?></span>
              </button>
            </div>
          </div>

          <div class="flex items-start gap-3 mt-4 pt-2">
            <div class="flex items-center h-5">
              <input id="terms" name="terms" type="checkbox" value="1" required
                class="w-4 h-4 border border-outline-variant rounded bg-surface/50 focus:ring-2 focus:ring-primary/20 text-primary transition-colors cursor-pointer" />
            </div>
            <label for="terms" class="text-sm text-on-surface-variant leading-snug cursor-pointer select-none">
              I agree to the <a href="terms.php" class="text-primary font-bold hover:underline" target="_blank">Terms of Service</a> and <a href="privacy.php" class="text-primary font-bold hover:underline" target="_blank">Privacy Policy</a>.
            </label>
          </div>

          <button
            id="register-btn"
            class="w-full py-4 bg-primary text-white font-bold rounded-xl shadow-xl shadow-primary/10 hover:-translate-y-1 hover:shadow-primary/20 transition-all flex justify-center items-center gap-2 group active:scale-95 text-sm mt-4 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:translate-y-0 disabled:hover:shadow-primary/10 disabled:active:scale-100"
            type="submit" disabled>
            Create Account
            <?= bloge_icon('right', 'w-4 h-4 transition-transform group-hover:translate-x-1 disabled:group-hover:translate-x-0') ?>
          </button>
        </form>

        <div class="mt-8 pt-8 border-t border-outline-variant/30">
          <p class="text-center text-sm text-on-surface-variant font-label">
            Already have an account?
            <a class="font-bold text-primary hover:underline underline-offset-4 decoration-primary-container ml-1"
              href="<?= bloge_escape($loginUrl) ?>">Log in</a>
          </p>
        </div>
      </div>
    </div>
  </main>
  <!-- Footer Component Integration -->
  <?php include __DIR__ . '/includes/footer.php'; ?>
  <script src="assets/js/main.js?v=<?= $mainScriptVersion ?>"></script>
  <script src="assets/js/animations.js?v=<?= $animationsScriptVersion ?>"></script>
  <?php include __DIR__ . '/includes/notification.php'; ?>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const form = document.querySelector('form');
      const btn = document.getElementById('register-btn');
      if (form && btn) {
        const inputs = form.querySelectorAll('input[required]');
        const checkForm = () => {
          let valid = true;
          inputs.forEach(input => {
            if (input.type === 'checkbox') {
              if (!input.checked) valid = false;
            } else {
              if (!input.value.trim()) valid = false;
            }
          });
          btn.disabled = !valid;
        };
        inputs.forEach(input => {
          input.addEventListener('input', checkForm);
          input.addEventListener('change', checkForm);
        });
        checkForm(); // Initial check
      }

      const togglePasswords = document.querySelectorAll('.toggle-password');
      togglePasswords.forEach(btn => {
        btn.addEventListener('click', () => {
          const input = btn.previousElementSibling;
          const eyeIcon = btn.querySelector('.eye-icon');
          const eyeClosedIcon = btn.querySelector('.eye-closed-icon');
          if (input.type === 'password') {
            input.type = 'text';
            eyeClosedIcon.classList.add('hidden');
            eyeIcon.classList.remove('hidden');
          } else {
            input.type = 'password';
            eyeClosedIcon.classList.remove('hidden');
            eyeIcon.classList.add('hidden');
          }
        });
      });
    });
  </script>
</body>

</html>
