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

if ($loggedInUser) {
    bloge_redirect(bloge_url('dashboard.php'));
}

$step = $_SESSION['forgot_password']['step'] ?? 'email';
$emailValue = $_SESSION['forgot_password']['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        bloge_check_rate_limit('forgot_password', 5, 60);
        bloge_require_valid_csrf($_POST['csrf_token'] ?? null);

        $action = $_POST['action'] ?? '';

        if ($action === 'send_otp') {
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Invalid email address.');
            }
            
            $user = bloge_find_user_by_email($email);
            if ($user === null) {
                throw new RuntimeException('Account with this email was not found.');
            }
            
            $verificationCode = sprintf('%06d', random_int(100000, 999999));
            
            $_SESSION['forgot_password'] = [
                'step' => 'otp',
                'email' => $email,
                'code' => $verificationCode,
                'user_id' => $user['id'],
                'expires_at' => time() + 900 // 15 mins
            ];
            
            $settings = bloge_get_contact_settings();
            $emailContent = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                <div style='text-align: center; margin-bottom: 25px;'>
                    <img src='" . bloge_get_site_logo() . "' alt='" . SITE_NAME . " Logo' style='max-height: 50px; width: auto;'>
                </div>
                <h2 style='color: #000666;'>Hello " . bloge_escape($user['name']) . ",</h2>
                <p>We received a request to reset your password at <strong>" . SITE_NAME . "</strong>.</p>
                <p>Please use the following 6-digit verification code to reset your password:</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <span style='font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #632ce5; background: #eef2ff; padding: 10px 20px; border-radius: 8px;'>" . $verificationCode . "</span>
                </div>
                <p>This code will expire in 15 minutes.</p>
                <p>If you didn't request a password reset, you can safely ignore this email.</p>
                <p style='margin-top: 30px; font-size: 12px; color: #999;'>Best regards,<br>The " . SITE_NAME . " Team</p>
            </div>";
            
            $mailer = new BlogeMailer($settings);
            $mailer->send($email, "Reset Password - Verification Code", $emailContent, SITE_NAME . ' Support', INITIAL_ADMIN_EMAIL);
            
            $step = 'otp';
            $emailValue = $email;
            
        } elseif ($action === 'verify_otp' && $step === 'otp') {
            $code = trim((string) ($_POST['code'] ?? ''));
            
            if (time() > $_SESSION['forgot_password']['expires_at']) {
                unset($_SESSION['forgot_password']);
                bloge_set_flash('error', 'Verification code has expired. Please try again.');
                bloge_redirect(bloge_url('forgot-password.php'));
            }

            if ($code !== (string)$_SESSION['forgot_password']['code']) {
                throw new RuntimeException('Invalid verification code.');
            }
            
            $_SESSION['forgot_password']['step'] = 'new_password';
            $step = 'new_password';
            
        } elseif ($action === 'reset_password' && $step === 'new_password') {
            $newPassword = (string) ($_POST['password'] ?? '');
            $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
            
            if ($newPassword !== $confirmPassword) {
                throw new RuntimeException('Passwords do not match.');
            }
            if (strlen($newPassword) < 8) {
                throw new RuntimeException('Password must be at least 8 characters.');
            }
            
            $userId = $_SESSION['forgot_password']['user_id'];
            
            $stmt = bloge_db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
            
            unset($_SESSION['forgot_password']);
            bloge_set_flash('success', 'Your password has been successfully reset. Please log in.');
            bloge_redirect(bloge_url('login.php'));
        }
    } catch (Throwable $exception) {
        $errorMessage = $exception->getMessage();
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="en">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Reset Password | <?= SITE_NAME ?></title>
    <?php bloge_render_favicons(); ?>
    <?php bloge_render_site_head_code(); ?>
  <meta name="description" content="Reset your developer account password.">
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
    
    <!-- Forgot Password Card Shell -->
    <div class="w-full max-w-md z-10 reveal-scale">
      <div class="glass-panel p-8 md:p-10 rounded-xl shadow-2xl shadow-primary/5">
        <!-- Brand Anchor -->
        <div class="text-center mb-8">
            <a href="index.php" class="inline-block transition-transform hover:scale-105 active:scale-95">
                <img src="<?= bloge_escape(bloge_get_site_logo()) ?>" alt="<?= SITE_NAME ?>" class="h-10 w-auto mx-auto brightness-110">
            </a>
            <p class="text-on-surface-variant font-label font-medium text-base mt-4">Reset Your Password</p>
            <?php if ($step === 'email'): ?>
                <p class="text-sm text-outline mt-2">Enter your email address and we'll send you a 6-digit verification code to reset your password.</p>
            <?php elseif ($step === 'otp'): ?>
                <p class="text-sm text-outline mt-2">We sent a 6-digit code to <strong><?= bloge_escape($emailValue) ?></strong>.</p>
            <?php elseif ($step === 'new_password'): ?>
                <p class="text-sm text-outline mt-2">Enter your new secure password.</p>
            <?php endif; ?>
        </div>

        <?php if ($step === 'email'): ?>
        <form class="space-y-6" method="post" action="">
          <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>">
          <input type="hidden" name="action" value="send_otp">

          <div class="space-y-1.5">
            <label class="block text-sm font-medium text-on-surface font-label ml-1" for="email">Email Address</label>
            <div class="relative group">
              <span class="absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">
                <?= bloge_icon('email', 'w-5 h-5') ?>
              </span>
              <input
                class="w-full pl-12 pr-4 py-3.5 bg-surface/50 border border-outline-variant rounded-xl focus:ring-4 focus:ring-primary-container/5 focus:border-primary-container outline-none transition-all placeholder:text-outline/40 font-medium text-sm"
                id="email" name="email" placeholder="dev@<?= strtolower(str_replace(' ', '-', SITE_NAME)) ?>.io" type="email" required />
            </div>
          </div>

          <button
            class="w-full py-4 bg-primary text-white font-bold rounded-xl shadow-xl shadow-primary/10 hover:-translate-y-1 hover:shadow-primary/20 transition-all flex justify-center items-center gap-2 group active:scale-95 text-sm mt-4"
            type="submit">
            Send Verification Code
            <?= bloge_icon('right', 'w-4 h-4 transition-transform group-hover:translate-x-1') ?>
          </button>
        </form>
        <?php endif; ?>
        
        <?php if ($step === 'otp'): ?>
        <form class="space-y-4" method="post" action="">
          <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>">
          <input type="hidden" name="action" value="verify_otp">

          <div class="space-y-4">
            <label class="block text-center text-sm font-medium text-on-surface font-label ml-1" for="code">Verification Code</label>
            <div class="flex justify-center gap-2 sm:gap-3" id="otp-container" dir="ltr">
              <?php for($i=0; $i<6; $i++): ?>
              <input
                class="otp-input w-11 h-11 sm:w-12 sm:h-12 text-center text-xl sm:text-2xl font-bold bg-surface/50 text-secondary border border-outline-variant rounded-xl focus:ring-4 focus:ring-secondary/20 focus:border-secondary outline-none transition-all placeholder:text-outline/30"
                type="text" inputmode="numeric" maxlength="1" autocomplete="one-time-code" />
              <?php endfor; ?>
            </div>
            <input type="hidden" name="code" id="actual-code" required />
          </div>

          <button
            id="verify-btn"
            class="w-full py-4 bg-primary text-white font-bold rounded-xl shadow-xl shadow-primary/10 hover:-translate-y-1 hover:shadow-primary/20 transition-all flex justify-center items-center gap-2 group active:scale-95 text-sm mt-4 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:translate-y-0 disabled:hover:shadow-primary/10 disabled:active:scale-100"
            type="submit" disabled>
            Verify Code
            <?= bloge_icon('right', 'w-4 h-4 transition-transform group-hover:translate-x-1 disabled:group-hover:translate-x-0') ?>
          </button>
        </form>
        <?php endif; ?>
        
        <?php if ($step === 'new_password'): ?>
        <form class="space-y-4" method="post" action="">
          <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>">
          <input type="hidden" name="action" value="reset_password">

          <div class="space-y-1.5">
            <label class="block text-sm font-medium text-on-surface font-label ml-1" for="password">New Password</label>
            <div class="relative group">
              <span class="absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">
                <?= bloge_icon('shield-user', 'w-5 h-5') ?>
              </span>
              <input
                class="w-full pl-12 pr-4 py-2.5 bg-surface/50 border border-outline-variant rounded-xl focus:ring-4 focus:ring-primary-container/5 focus:border-primary-container outline-none transition-all placeholder:text-outline/40 font-medium text-sm"
                id="password" name="password" placeholder="••••••••" type="password" required />
            </div>
          </div>

          <div class="space-y-1.5">
            <label class="block text-sm font-medium text-on-surface font-label ml-1" for="confirm_password">Confirm New Password</label>
            <div class="relative group">
              <span class="absolute left-4 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">
                <?= bloge_icon('shield-user', 'w-5 h-5') ?>
              </span>
              <input
                class="w-full pl-12 pr-4 py-2.5 bg-surface/50 border border-outline-variant rounded-xl focus:ring-4 focus:ring-primary-container/5 focus:border-primary-container outline-none transition-all placeholder:text-outline/40 font-medium text-sm"
                id="confirm_password" name="confirm_password" placeholder="••••••••" type="password" required />
            </div>
          </div>

          <button
            class="w-full py-4 bg-primary text-white font-bold rounded-xl shadow-xl shadow-primary/10 hover:-translate-y-1 hover:shadow-primary/20 transition-all flex justify-center items-center gap-2 group active:scale-95 text-sm mt-4"
            type="submit">
            Save New Password
            <?= bloge_icon('right', 'w-4 h-4 transition-transform group-hover:translate-x-1') ?>
          </button>
        </form>
        <?php endif; ?>

        <div class="mt-8 pt-8 border-t border-outline-variant/30">
          <p class="text-center text-sm text-on-surface-variant font-label">
            Remembered your password?
            <a class="font-bold text-primary hover:underline underline-offset-4 decoration-primary-container ml-1"
              href="login.php">Log in</a>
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
  
  <?php if ($step === 'otp'): ?>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const inputs = document.querySelectorAll('.otp-input');
      const actualCode = document.getElementById('actual-code');
      const verifyBtn = document.getElementById('verify-btn');

      const updateState = () => {
        let code = '';
        let allFilled = true;
        inputs.forEach(input => {
          code += input.value;
          if (!input.value) allFilled = false;
        });
        actualCode.value = code;
        verifyBtn.disabled = !allFilled;
      };

      inputs.forEach((input, index) => {
        input.addEventListener('input', (e) => {
          input.value = input.value.replace(/[^0-9]/g, '');
          if (input.value && index < inputs.length - 1) {
            inputs[index + 1].focus();
          }
          updateState();
        });

        input.addEventListener('keydown', (e) => {
          if (e.key === 'Backspace' && !input.value && index > 0) {
            inputs[index - 1].focus();
            inputs[index - 1].value = '';
            updateState();
          }
        });
        
        input.addEventListener('paste', (e) => {
          e.preventDefault();
          const pasteD = e.clipboardData.getData('text').replace(/[^0-9]/g, '').slice(0, 6);
          let pIndex = 0;
          for(let i = index; i < inputs.length && pIndex < pasteD.length; i++){
              inputs[i].value = pasteD[pIndex++];
          }
          const focusIndex = Math.min(index + pasteD.length, inputs.length - 1);
          inputs[focusIndex].focus();
          updateState();
        });
      });
      
      if(inputs.length > 0) {
        inputs[0].focus();
      }
    });
  </script>
  <?php endif; ?>
</body>
</html>
