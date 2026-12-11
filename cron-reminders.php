<?php
require_once __DIR__ . '/includes/config.php';

// Only allow execution from CLI
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('Forbidden');
}


function send_expiration_reminders($daysBefore = 3) {
    try {
        $db = bloge_db();
        
        // We query both the payments table (for direct purchases) and the users table (for bonus/free API granted via template purchases).
        $stmt = $db->prepare('
            SELECT 
                user_id, 
                package_slug,
                package_type,
                MAX(current_expiration) as current_expiration
            FROM (
                SELECT 
                    user_id, 
                    package_slug,
                    package_type,
                    MAX(expires_at) as current_expiration
                FROM payments
                WHERE status = \'COMPLETED\' AND expires_at IS NOT NULL
                GROUP BY user_id, package_slug, package_type
                
                UNION ALL
                
                SELECT 
                    id as user_id,
                    bonus_api_package_slug as package_slug,
                    \'api\' as package_type,
                    bonus_api_expires_at as current_expiration
                FROM users
                WHERE bonus_api_expires_at IS NOT NULL AND bonus_api_package_slug != \'\' AND bonus_api_package_slug IS NOT NULL
            ) as combined_expirations
            GROUP BY user_id, package_slug, package_type
            HAVING DATE(MAX(current_expiration)) = DATE(DATE_ADD(NOW(), INTERVAL :days DAY))
        ');
        
        $stmt->execute(['days' => $daysBefore]);
        $expiringPlans = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($expiringPlans)) {
            echo "No plans expiring in {$daysBefore} days.\n";
            return;
        }

        $settings = bloge_get_contact_settings();
        $mailer = new BlogeMailer($settings);
        
        // Cache user info to avoid fetching same user multiple times
        $users = [];

        foreach ($expiringPlans as $planRow) {
            $userId = $planRow['user_id'];
            $packageSlug = $planRow['package_slug'];
            $packageType = $planRow['package_type'];
            $expiresAtStr = $planRow['current_expiration'];
            
            if (!isset($users[$userId])) {
                $ustmt = $db->prepare('SELECT * FROM users WHERE id = ?');
                $ustmt->execute([$userId]);
                $users[$userId] = $ustmt->fetch(PDO::FETCH_ASSOC);
            }
            
            $user = $users[$userId];
            if (!$user) continue;

            $package = null;
            if ($packageType === 'api') {
                $package = bloge_find_api_package_by_slug($packageSlug);
            } else {
                $package = bloge_find_package_by_slug($packageSlug);
            }
            
            $packageName = $package ? ($package['name'] ?? $packageSlug) : $packageSlug;
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $dashboardLink = $protocol . '://' . $host . bloge_url('dashboard.php');
            
            $daysText = $daysBefore === 1 ? 'tomorrow' : "in {$daysBefore} days";
            $formattedDate = date('F j, Y', strtotime($expiresAtStr));

            $emailContent = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                <div style='text-align: center; margin-bottom: 25px;'>
                    <img src='" . (str_starts_with(bloge_get_site_logo(), 'http') ? bloge_get_site_logo() : $protocol . '://' . $host . bloge_get_site_logo()) . "' alt='" . SITE_NAME . " Logo' style='max-height: 50px; width: auto;'>
                </div>
                <h2 style='color: #ba1a1a;'>Action Required: Your subscription is expiring soon</h2>
                <p>Hello " . bloge_escape($user['name']) . ",</p>
                <p>This is a friendly reminder that your <strong>" . bloge_escape($packageName) . "</strong> subscription is scheduled to expire <strong>{$daysText}</strong> (on {$formattedDate}).</p>
                
                <p>To avoid any interruption to your service or API access, please log in to your dashboard and renew your subscription.</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{$dashboardLink}' style='background-color: #000666; color: #ffffff; padding: 12px 25px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;'>Renew Now</a>
                </div>
                
                <p>If you've already renewed, please ignore this email.</p>
                <p style='margin-top: 30px; font-size: 12px; color: #999;'>Best regards,<br>The " . SITE_NAME . " Team</p>
            </div>";
            
            try {
                $mailer->send($user['email'], "Action Required: " . SITE_NAME . " Subscription Expiring Soon", $emailContent, SITE_NAME . ' Billing', INITIAL_ADMIN_EMAIL);
                echo "Sent reminder to {$user['email']} for package {$packageSlug}.\n";
            } catch (Throwable $e) {
                echo "Failed to send to {$user['email']}: " . $e->getMessage() . "\n";
            }
        }
        
    } catch (Throwable $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}

// Run for 3 days warning
echo "Checking for plans expiring in 3 days...\n";
send_expiration_reminders(3);

// Run for 1 day warning
echo "Checking for plans expiring in 1 day...\n";
send_expiration_reminders(1);

// Run for 0 days (today) warning
echo "Checking for plans expiring today...\n";
send_expiration_reminders(0);

echo "Cron completed.\n";
