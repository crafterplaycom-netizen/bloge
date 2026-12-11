<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

function paypal_get_access_token() {
    $apiBase = bloge_paypal_setting('mode') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiBase . '/v1/oauth2/token');
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, bloge_paypal_setting('client_id') . ":" . bloge_paypal_setting('secret'));
    curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");
    $result = curl_exec($ch);
    if(empty($result)) {
        curl_close($ch);
        return null;
    }
    curl_close($ch);

    $json = json_decode($result);
    return $json->access_token ?? null;
}


function paypal_capture_order($orderID, $accessToken) {
    $apiBase = bloge_paypal_setting('mode') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiBase . '/v2/checkout/orders/' . urlencode($orderID) . '/capture');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ]);
    $result = curl_exec($ch);
    curl_close($ch);
    return json_decode($result, true);
}


// Main logic
try {
    $rawData = file_get_contents('php://input');
    $data = json_decode($rawData, true);

    $orderID = $data['orderID'] ?? '';
    $packageSlug = $data['packageSlug'] ?? '';
    $packageType = $data['packageType'] ?? 'template'; // 'template' or 'api'
    $user = bloge_current_user();

    if (!$user) {
        throw new Exception('You must be logged in to complete a purchase.');
    }

    $package = null;
    if ($packageType === 'api') {
        $package = bloge_find_api_package_by_slug($packageSlug);
    } else {
        $package = bloge_find_package_by_slug($packageSlug);
    }

    if (!$package) {
        throw new Exception('Package not found.');
    }

    $isFree = (float) filter_var($package['price'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) === 0.0;

    if (!$isFree) {
        if ($orderID === '') {
            throw new Exception('Order ID is required for paid plans.');
        }

        $accessToken = paypal_get_access_token();
        if (!$accessToken) {
            throw new Exception('Could not authenticate with PayPal.');
        }

        $capture = paypal_capture_order($orderID, $accessToken);

        if (($capture['status'] ?? '') !== 'COMPLETED') {
            throw new Exception($capture['message'] ?? 'Payment failed or was not completed.');
        }

        $amount = $capture['purchase_units'][0]['payments']['captures'][0]['amount']['value'] ?? 0;
        $currency = $capture['purchase_units'][0]['payments']['captures'][0]['amount']['currency_code'] ?? 'USD';

        // Validate payment amount matches expected price
        $expectedAmount = (float) filter_var($package['price'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        if (abs((float)$amount - $expectedAmount) > 0.01) {
            error_log("Payment amount mismatch for order $orderID. Expected $expectedAmount, got $amount");
            throw new Exception('Payment amount does not match the expected price. Please contact support.');
        }

    } else {
        $amount = 0;
        $currency = 'USD';
        $orderID = 'FREE_PLAN_' . uniqid();
    }

    $paymentExpiresAt = null;
    if ($packageType === 'api') {
        $apiPlan = bloge_find_api_package_by_slug($packageSlug);
        if ($apiPlan !== null) {
            $capturedAtRaw = trim((string) (
                $capture['purchase_units'][0]['payments']['captures'][0]['create_time']
                ?? $capture['create_time']
                ?? ''
            ));
            $capturedAt = $capturedAtRaw !== '' ? date_create_immutable($capturedAtRaw) : null;
            $paymentExpiresAt = bloge_calculate_next_api_payment_expiration(
                (int) $user['id'],
                $apiPlan,
                $capturedAt instanceof DateTimeImmutable ? $capturedAt : new DateTimeImmutable('now')
            );
            if ($paymentExpiresAt === '') {
                $paymentExpiresAt = null;
            }
        }
    }

    // Record payment/activation
    $db = bloge_db();
    $stmt = $db->prepare(
        'INSERT INTO payments (
            user_id,
            package_slug,
            package_type,
            paypal_order_id,
            amount,
            currency,
            status,
            expires_at
        ) VALUES (
            :user_id,
            :package_slug,
            :package_type,
            :order_id,
            :amount,
            :currency,
            :status,
            :expires_at
        )'
    );
    $stmt->execute([
        'user_id' => $user['id'],
        'package_slug' => $packageSlug,
        'package_type' => $packageType,
        'order_id' => $orderID,
        'amount' => $amount,
        'currency' => $currency,
        'status' => 'COMPLETED',
        'expires_at' => $paymentExpiresAt,
    ]);

    // Grant access
    $responsePayload = ['success' => true];
    if ($packageType === 'api') {
        // Refresh cached payment history so provider sync receives the latest expiration window.
        bloge_get_completed_api_payments_by_package((int) $user['id'], true);
        bloge_activate_api_package_for_user($user['id'], $packageSlug);
        if ($paymentExpiresAt !== null) {
            $expiresTimestamp = strtotime($paymentExpiresAt);
            $responsePayload['expires_at'] = $paymentExpiresAt;
            $responsePayload['message'] = $expiresTimestamp !== false
                ? 'Package activated successfully. Your subscription is active until ' . date('Y-m-d H:i', $expiresTimestamp) . '.'
                : 'Package activated successfully.';
        } else {
            $responsePayload['message'] = 'Package activated successfully.';
        }
    } else {
        bloge_activate_package_for_user($user['id'], $packageSlug);

        try {
            $bonusAward = bloge_award_bonus_api_package_for_user((int) $user['id'], 1);
            $rewardType = trim((string) ($bonusAward['reward_type'] ?? ''));
            if ($rewardType === 'direct_extension') {
                $bonusPlan = is_array($bonusAward['plan'] ?? null) ? $bonusAward['plan'] : null;
                $bonusPlanName = trim((string) ($bonusPlan['name'] ?? 'Premium API plan'));
                $bonusExpiresAt = trim((string) ($bonusAward['expires_at'] ?? ''));
                $bonusExpiresLabel = $bonusExpiresAt !== '' ? date('Y-m-d H:i', strtotime($bonusExpiresAt)) : '';

                $responsePayload['bonus_api_plan'] = [
                    'slug' => trim((string) ($bonusPlan['slug'] ?? '')),
                    'name' => $bonusPlanName,
                    'expires_at' => $bonusExpiresAt,
                    'reward_type' => $rewardType,
                ];
                $responsePayload['message'] = $bonusExpiresLabel !== ''
                    ? 'Package activated successfully. Your ' . $bonusPlanName . ' API subscription has been extended until ' . $bonusExpiresLabel . '.'
                    : 'Package activated successfully. Your API subscription has been extended.';
            } elseif (!($bonusAward['already_owned'] ?? false)) {
                $bonusPlan = is_array($bonusAward['plan'] ?? null) ? $bonusAward['plan'] : null;
                $bonusPlanName = trim((string) ($bonusPlan['name'] ?? 'Premium API plan'));
                $bonusExpiresAt = trim((string) ($bonusAward['expires_at'] ?? ''));
                $bonusExpiresLabel = $bonusExpiresAt !== '' ? date('Y-m-d H:i', strtotime($bonusExpiresAt)) : '';

                $responsePayload['bonus_api_plan'] = [
                    'slug' => trim((string) ($bonusPlan['slug'] ?? '')),
                    'name' => $bonusPlanName,
                    'expires_at' => $bonusExpiresAt,
                    'reward_type' => $rewardType,
                ];
                $responsePayload['message'] = $bonusAward['extended'] ?? false
                    ? 'Package activated successfully. Your free ' . $bonusPlanName . ' API bonus has been extended until ' . $bonusExpiresLabel . '.'
                    : 'Package activated successfully. You also received 1 month free on ' . $bonusPlanName . ' until ' . $bonusExpiresLabel . '.';
            } else {
                $responsePayload['message'] = 'Package activated successfully.';
            }
        } catch (Throwable $bonusException) {
            error_log('Unable to grant the bonus API package after template purchase: ' . $bonusException->getMessage());
            $responsePayload['message'] = 'Package activated successfully.';
        }
    }

    // Send Thank You Email & Invoice
    try {
        $settings = bloge_get_contact_settings();
        $dateStr = date('Y-m-d H:i:s');
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $logoUrl = str_starts_with(bloge_get_site_logo(), 'http') ? bloge_get_site_logo() : $protocol . '://' . $host . bloge_get_site_logo();
        
        $invoiceContent = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
            <div style='text-align: center; margin-bottom: 25px;'>
                <img src='" . $logoUrl . "' alt='" . SITE_NAME . " Logo' style='max-height: 50px; width: auto;'>
            </div>
            <h2 style='color: #000666;'>Thank you for your purchase!</h2>
            <p>Hello " . bloge_escape($user['name']) . ",</p>
            <p>Your payment was successful and your package has been activated. Here are your transaction details:</p>
            
            <div style='background: #fbf8ff; border: 1px solid #e0e0ff; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3 style='margin-top: 0; color: #1a237e; border-bottom: 1px solid #e0e0ff; padding-bottom: 10px;'>Invoice #{$orderID}</h3>
                <p><strong>Date:</strong> {$dateStr}</p>
                <p><strong>Item:</strong> " . bloge_escape($package['name'] ?? $packageSlug) . "</p>
                <p><strong>Package Type:</strong> " . strtoupper($packageType) . "</p>
                <p><strong>Amount Paid:</strong> " . ($isFree ? 'FREE' : "{$currency} {$amount}") . "</p>
            </div>
            
            <p>You can view your active subscriptions and API access in your developer dashboard at any time.</p>
            <p style='margin-top: 30px; font-size: 12px; color: #999;'>Best regards,<br>The " . SITE_NAME . " Team</p>
        </div>";
        
        $mailer = new BlogeMailer($settings);
        $mailer->send($user['email'], "Invoice & Thank You - " . SITE_NAME, $invoiceContent, SITE_NAME . ' Billing', INITIAL_ADMIN_EMAIL);
    } catch (Throwable $emailException) {
        error_log('Failed to send invoice email: ' . $emailException->getMessage());
    }

    echo json_encode($responsePayload);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
