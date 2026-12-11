<?php
require_once __DIR__ . '/includes/config.php';

if (!function_exists('bloge_i18n_get')) {
    require_once __DIR__ . '/includes/i18n.php';
}

bloge_require_login('dashboard.php');

$user = bloge_current_user();
$pageApiError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
    try {
        bloge_require_valid_csrf($_POST['csrf_token'] ?? null);
        $action = trim((string) ($_POST['action'] ?? ''));

        if ($action === 'save_plan_origin') {
            $planSlug = trim((string) ($_POST['api_package_slug'] ?? ''));
            $user = bloge_set_api_plan_origin_for_user(
                (int) ($user['id'] ?? 0),
                $planSlug,
                (string) ($_POST['origin'] ?? '')
            );

            $updatedKeys = 0;
            foreach (bloge_get_api_access_links_for_user((int) ($user['id'] ?? 0)) as $planLink) {
                if ((string) ($planLink['api_package_slug'] ?? '') !== $planSlug) {
                    continue;
                }

                bloge_activate_and_provision_api_package(
                    $user,
                    $planSlug,
                    bloge_get_api_plan_origin($user, $planSlug),
                    (string) ($planLink['api_label'] ?? ''),
                    (int) ($planLink['id'] ?? 0),
                    [
                        'allowed_country_names' => [],
                        'allowed_league_ids' => (array) ($planLink['allowed_league_ids'] ?? []),
                        'restrict_country_scope' => 0,
                        'restrict_league_scope' => !empty($planLink['restrict_league_scope']) ? 1 : 0,
                    ]
                );
                $updatedKeys++;
            }

            $message = $updatedKeys > 0
                ? 'Linked URL updated and synchronized across all APIs in this plan.'
                : 'Linked URL saved. You can now create API keys for this plan.';
            bloge_set_flash('success', $message);
            bloge_redirect_to_path('dashboard.php');
        }

        if ($action === 'save_api_entry') {
            $planSlug = trim((string) ($_POST['api_package_slug'] ?? ''));
            $linkId = (int) ($_POST['api_link_id'] ?? 0);
            $origin = trim((string) ($_POST['origin'] ?? ''));
            if ($origin === '') {
                $origin = bloge_get_api_plan_origin($user, $planSlug);
            }
            if ($origin === '' && $linkId > 0) {
                $existingLink = bloge_get_api_access_link_by_id((int) ($user['id'] ?? 0), $linkId);
                $origin = trim((string) ($existingLink['origin_url'] ?? ''));
            }

            if ($origin !== '') {
                $user = bloge_set_api_plan_origin_for_user((int) ($user['id'] ?? 0), $planSlug, $origin);
            }

            bloge_activate_and_provision_api_package(
                $user,
                $planSlug,
                $origin,
                (string) ($_POST['api_label'] ?? ''),
                $linkId,
                bloge_normalize_api_access_filters([
                    'allowed_country_names' => [],
                    'allowed_league_ids' => (array) ($_POST['allowed_league_ids'] ?? []),
                    'restrict_country_scope' => 0,
                    'restrict_league_scope' => $_POST['restrict_league_scope'] ?? 0,
                ])
            );

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Saved successfully']);
                exit;
            }
            bloge_set_flash('success', 'The API entry has been saved and synchronized successfully.');
            bloge_redirect_to_path('dashboard.php');
        }

        if ($action === 'delete_api_entry') {
            bloge_delete_sport_api_access(
                $user,
                (int) ($_POST['api_link_id'] ?? 0)
            );

            bloge_set_flash('success', 'The API key has been deleted successfully.');
            bloge_redirect_to_path('dashboard.php');
        }

        if ($action === 'save_package_rating') {
            $slug = trim((string) ($_POST['package_slug'] ?? ''));
            $rating = (int) ($_POST['rating'] ?? 0);
            bloge_save_package_rating((int) ($user['id'] ?? 0), $slug, $rating);
            bloge_set_flash('success', 'Thank you for your rating!');
            bloge_redirect_to_path('dashboard.php#packages');
        }
    } catch (Throwable $exception) {
        $pageApiError = $exception->getMessage();
    }
}

$user = bloge_current_user();
$flash = bloge_pull_flash();
$apiCatalog = bloge_load_api_packages();
$activePackages = array_values(
    array_filter(
        $PACKAGES,
        static fn(array $package): bool => bloge_user_has_package($user, (string) $package['slug'])
    )
);
$activePackageTabs = [];
foreach ($activePackages as $package) {
    $packageCategoryLabel = trim((string) ($package['category'] ?? ''));
    if ($packageCategoryLabel === '') {
        $packageCategoryLabel = 'General';
    }

    $packageCategoryKey = function_exists('mb_strtolower')
        ? mb_strtolower($packageCategoryLabel, 'UTF-8')
        : strtolower($packageCategoryLabel);

    if (!isset($activePackageTabs[$packageCategoryKey])) {
        $activePackageTabs[$packageCategoryKey] = [
            'key' => 'package-category-' . (count($activePackageTabs) + 1),
            'label' => $packageCategoryLabel,
            'packages' => [],
        ];
    }

    $activePackageTabs[$packageCategoryKey]['packages'][] = $package;
}
$activePackageTabs = array_values($activePackageTabs);
$activeApiPackages = array_values(
    array_filter(
        $apiCatalog,
        static fn(array $plan): bool => bloge_user_has_api_package($user, (string) $plan['slug'])
    )
);
$apiLinksByPackage = bloge_get_api_access_links_grouped_by_package((int) ($user['id'] ?? 0));
$activeApiKeyCount = 0;
foreach ($apiLinksByPackage as $linksGroup) {
    $activeApiKeyCount += count($linksGroup);
}

$apiDashboard = [
    'summary' => [
        'total_keys' => 0,
        'active_keys' => 0,
        'total_requests' => 0,
        'requests_24h' => 0,
        'unique_visitors_24h' => 0,
        'last_used_at' => '',
    ],
    'keys' => [],
    'countries' => [],
    'endpoints' => [],
    'history' => [
        '7d' => [],
        '1m' => [],
        '1y' => [],
    ],
    'recent_requests' => [],
];
$apiFilterCatalog = [
    'countries' => [],
    'leagues' => [],
];
$apiStatsLoaded = false;

if ($activeApiPackages) {
    try {
        $apiDashboard = bloge_get_sport_api_stats_for_user($user);
        $apiStatsLoaded = true;
    } catch (Throwable $exception) {
        $pageApiError = $pageApiError ?: $exception->getMessage();
    }

    try {
        $apiFilterCatalog = bloge_get_sport_api_filter_catalog();
    } catch (Throwable $exception) {
        $pageApiError = $pageApiError ?: $exception->getMessage();
    }
}

$remoteKeysById = [];
foreach (($apiDashboard['keys'] ?? []) as $remoteKey) {
    $remoteKeyId = (int) ($remoteKey['id'] ?? 0);
    if ($remoteKeyId <= 0) {
        continue;
    }
    $remoteKeysById[$remoteKeyId] = $remoteKey;
}

$remoteUtcTimestamp = static function (string $value): ?int {
    $normalized = trim($value);
    if ($normalized === '') {
        return null;
    }

    try {
        $date = new DateTimeImmutable($normalized, new DateTimeZone('UTC'));
    } catch (Throwable $exception) {
        return null;
    }

    return $date->getTimestamp();
};
$remoteOriginsById = [];
$remoteOriginsByValue = [];
foreach (($apiDashboard['origins'] ?? []) as $remoteOrigin) {
    if (!is_array($remoteOrigin)) {
        continue;
    }

    $remoteOriginId = (int) ($remoteOrigin['id'] ?? 0);
    if ($remoteOriginId > 0) {
        if (!isset($remoteOriginsById[$remoteOriginId])) {
            $remoteOriginsById[$remoteOriginId] = $remoteOrigin;
        } else {
            $existingByIdExpiresAt = trim((string) ($remoteOriginsById[$remoteOriginId]['expires_at'] ?? ''));
            $candidateByIdExpiresAt = trim((string) ($remoteOrigin['expires_at'] ?? ''));
            $existingByIdTimestamp = $remoteUtcTimestamp($existingByIdExpiresAt);
            $candidateByIdTimestamp = $remoteUtcTimestamp($candidateByIdExpiresAt);
            if ($candidateByIdTimestamp !== null && ($existingByIdTimestamp === null || $candidateByIdTimestamp > $existingByIdTimestamp)) {
                $remoteOriginsById[$remoteOriginId] = $remoteOrigin;
            }
        }
    }

    $remoteOriginValue = '';
    $remoteOriginRaw = trim((string) ($remoteOrigin['origin'] ?? ''));
    if ($remoteOriginRaw !== '') {
        try {
            $remoteOriginValue = bloge_normalize_origin_url($remoteOriginRaw);
        } catch (Throwable $exception) {
            $remoteOriginValue = '';
        }
    }
    if ($remoteOriginValue !== '') {
        if (!isset($remoteOriginsByValue[$remoteOriginValue])) {
            $remoteOriginsByValue[$remoteOriginValue] = $remoteOrigin;
        } else {
            $existingByValueExpiresAt = trim((string) ($remoteOriginsByValue[$remoteOriginValue]['expires_at'] ?? ''));
            $candidateByValueExpiresAt = trim((string) ($remoteOrigin['expires_at'] ?? ''));
            $existingByValueTimestamp = $remoteUtcTimestamp($existingByValueExpiresAt);
            $candidateByValueTimestamp = $remoteUtcTimestamp($candidateByValueExpiresAt);
            if ($candidateByValueTimestamp !== null && ($existingByValueTimestamp === null || $candidateByValueTimestamp > $existingByValueTimestamp)) {
                $remoteOriginsByValue[$remoteOriginValue] = $remoteOrigin;
            }
        }
    }
}

$dashboardTimeZone = new DateTimeZone(date_default_timezone_get());
$remoteApiTimeZone = new DateTimeZone('UTC');
$dashboardParseDateTime = static function (string $value, bool $assumeUtc = false) use ($dashboardTimeZone, $remoteApiTimeZone): ?DateTimeImmutable {
    $normalized = trim($value);
    if ($normalized === '') {
        return null;
    }

    try {
        $date = $assumeUtc
            ? new DateTimeImmutable($normalized, $remoteApiTimeZone)
            : new DateTimeImmutable($normalized, $dashboardTimeZone);
    } catch (Throwable $exception) {
        return null;
    }

    return $date->setTimezone($dashboardTimeZone);
};
$dashboardFormatDateTime = static function (string $value, bool $assumeUtc = false) use ($dashboardParseDateTime): string {
    $date = $dashboardParseDateTime($value, $assumeUtc);
    return $date instanceof DateTimeImmutable ? $date->format('Y-m-d H:i') : '';
};
$dashboardTimestamp = static function (string $value, bool $assumeUtc = false) use ($dashboardParseDateTime): ?int {
    $date = $dashboardParseDateTime($value, $assumeUtc);
    return $date instanceof DateTimeImmutable ? $date->getTimestamp() : null;
};
$dashboardThresholdSecondsForPlan = static function (array $plan): int {
    $theme = bloge_normalize_api_package_theme((string) ($plan['theme'] ?? 'pro'));
    $priceAmount = bloge_parse_price_amount($plan['price'] ?? 0);

    if ($theme === 'free' || abs($priceAmount) < 0.00001) {
        return 24 * 60 * 60;
    }

    return 7 * 24 * 60 * 60;
};
$dashboardRemainingWindowLabel = static function (int $seconds): string {
    if ($seconds <= 0) {
        return 'expired';
    }

    if ($seconds < 60 * 60) {
        $minutes = max(1, (int) ceil($seconds / 60));
        return 'in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's');
    }

    if ($seconds < 24 * 60 * 60) {
        $hours = max(1, (int) ceil($seconds / (60 * 60)));
        return 'in ' . $hours . ' hour' . ($hours === 1 ? '' : 's');
    }

    $days = max(1, (int) ceil($seconds / (24 * 60 * 60)));
    return 'in ' . $days . ' day' . ($days === 1 ? '' : 's');
};
$dashboardResolvePlanRemoteOrigin = static function (array $planLinks, string $configuredPlanOrigin = '') use ($remoteOriginsById, $remoteOriginsByValue, $dashboardTimestamp, $activeApiPackages, $activeApiKeyCount): ?array {
    $candidateOriginsByKey = [];
    $registerCandidate = static function (array &$bucket, string $bucketKey, array $candidateOrigin) use ($dashboardTimestamp): void {
        $candidateExpiresAt = trim((string) ($candidateOrigin['expires_at'] ?? ''));
        $candidateTimestamp = $candidateExpiresAt !== '' ? $dashboardTimestamp($candidateExpiresAt, true) : null;

        if (!isset($bucket[$bucketKey])) {
            $bucket[$bucketKey] = [
                'origin' => $candidateOrigin,
                'timestamp' => $candidateTimestamp,
            ];
            return;
        }

        $existingTimestamp = $bucket[$bucketKey]['timestamp'] ?? null;
        if ($candidateTimestamp !== null && ($existingTimestamp === null || $candidateTimestamp > $existingTimestamp)) {
            $bucket[$bucketKey] = [
                'origin' => $candidateOrigin,
                'timestamp' => $candidateTimestamp,
            ];
        }
    };

    foreach ($planLinks as $planLinkStatus) {
        if (!is_array($planLinkStatus)) {
            continue;
        }

        $planOriginId = (int) ($planLinkStatus['sport_allowed_origin_id'] ?? 0);
        if ($planOriginId > 0 && isset($remoteOriginsById[$planOriginId]) && is_array($remoteOriginsById[$planOriginId])) {
            $registerCandidate($candidateOriginsByKey, 'id:' . $planOriginId, $remoteOriginsById[$planOriginId]);
        }

        $linkOrigin = trim((string) ($planLinkStatus['origin_url'] ?? ''));
        if ($linkOrigin === '') {
            continue;
        }

        try {
            $normalizedLinkOrigin = bloge_normalize_origin_url($linkOrigin);
        } catch (Throwable $exception) {
            $normalizedLinkOrigin = '';
        }

        if ($normalizedLinkOrigin !== '' && isset($remoteOriginsByValue[$normalizedLinkOrigin]) && is_array($remoteOriginsByValue[$normalizedLinkOrigin])) {
            $registerCandidate($candidateOriginsByKey, 'origin:' . $normalizedLinkOrigin, $remoteOriginsByValue[$normalizedLinkOrigin]);
        }
    }

    if ($configuredPlanOrigin !== '') {
        try {
            $normalizedConfiguredPlanOrigin = bloge_normalize_origin_url($configuredPlanOrigin);
        } catch (Throwable $exception) {
            $normalizedConfiguredPlanOrigin = '';
        }

        if ($normalizedConfiguredPlanOrigin !== '' && isset($remoteOriginsByValue[$normalizedConfiguredPlanOrigin]) && is_array($remoteOriginsByValue[$normalizedConfiguredPlanOrigin])) {
            $registerCandidate($candidateOriginsByKey, 'configured-origin:' . $normalizedConfiguredPlanOrigin, $remoteOriginsByValue[$normalizedConfiguredPlanOrigin]);
        }
    }

    if (count($activeApiPackages) === 1 || $activeApiKeyCount <= 1) {
        foreach ($remoteOriginsById as $remoteOriginId => $remoteOriginStatus) {
            if (!is_array($remoteOriginStatus)) {
                continue;
            }

            $registerCandidate($candidateOriginsByKey, 'single-plan-origin:' . (int) $remoteOriginId, $remoteOriginStatus);
        }
    }

    if ($candidateOriginsByKey === []) {
        return null;
    }

    $selectedRemoteOrigin = null;
    $selectedRemoteTimestamp = null;
    foreach ($candidateOriginsByKey as $candidateMeta) {
        if (!is_array($candidateMeta)) {
            continue;
        }

        $candidateOriginStatus = is_array($candidateMeta['origin'] ?? null) ? $candidateMeta['origin'] : null;
        $candidateTimestamp = isset($candidateMeta['timestamp']) && is_int($candidateMeta['timestamp'])
            ? $candidateMeta['timestamp']
            : null;
        if (!is_array($candidateOriginStatus)) {
            continue;
        }

        if ($selectedRemoteOrigin === null) {
            $selectedRemoteOrigin = $candidateOriginStatus;
            $selectedRemoteTimestamp = $candidateTimestamp;
            continue;
        }

        if ($candidateTimestamp !== null && ($selectedRemoteTimestamp === null || $candidateTimestamp > $selectedRemoteTimestamp)) {
            $selectedRemoteOrigin = $candidateOriginStatus;
            $selectedRemoteTimestamp = $candidateTimestamp;
        }
    }

    return is_array($selectedRemoteOrigin) ? $selectedRemoteOrigin : null;
};

$apiLinkIsActive = static function (array $planLink, ?array $remoteKey, bool $apiStatsLoaded): bool {
    if (($planLink['status'] ?? 'active') === 'deleted') {
        return false;
    }

    if (!$apiStatsLoaded) {
        return ($planLink['status'] ?? 'active') === 'active';
    }

    if (!is_array($remoteKey)) {
        return false;
    }

    if (array_key_exists('effective_is_active', $remoteKey)) {
        return ((int) ($remoteKey['effective_is_active'] ?? 0) === 1);
    }

    return ((int) ($remoteKey['is_active'] ?? 0) === 1);
};

$flashClass = 'account-alert account-alert--info';
if ($flash) {
    if (($flash['type'] ?? '') === 'success') {
        $flashClass = 'account-alert account-alert--success';
    } elseif (($flash['type'] ?? '') === 'error') {
        $flashClass = 'account-alert account-alert--error';
    }
}

$apiSummary = $apiDashboard['summary'] ?? [];
$apiLastUsedAt = trim((string) ($apiSummary['last_used_at'] ?? ''));
$apiLastUsedLabel = $apiLastUsedAt !== '' ? date('Y-m-d H:i', strtotime($apiLastUsedAt)) : 'No activity yet';
$apiCountryStats = array_values(array_map(
    static function (array $row): array {
        return [
            'country_code' => strtoupper(trim((string) ($row['country_code'] ?? ''))),
            'count' => (int) ($row['request_count'] ?? 0),
        ];
    },
    array_values(array_filter(
        (array) ($apiDashboard['countries'] ?? []),
        static fn(array $row): bool => trim((string) ($row['country_code'] ?? '')) !== ''
    ))
));
$apiTimelineStats = array_values(array_map(
    static function (array $row): array {
        return [
            'label' => trim((string) ($row['label'] ?? '')),
            'requests' => (int) ($row['requests'] ?? 0),
            'bucket' => trim((string) ($row['bucket'] ?? '')),
        ];
    },
    array_values(array_filter(
        (array) ($apiDashboard['timeline'] ?? []),
        static fn(array $row): bool => trim((string) ($row['label'] ?? '')) !== ''
    ))
));
$apiTop5TotalRequests = 0;
foreach (array_slice($apiCountryStats, 0, 5) as $countryRow) {
    $apiTop5TotalRequests += (int) ($countryRow['count'] ?? 0);
}
$apiTotalRequests = (int) ($apiSummary['total_requests'] ?? 0);
$userEmail = trim((string) ($user['email'] ?? ''));
$memberSinceLabel = 'Active workspace';
$userCreatedAt = trim((string) ($user['created_at'] ?? ''));
if ($userCreatedAt !== '') {
    $userCreatedTimestamp = strtotime($userCreatedAt);
    if ($userCreatedTimestamp !== false) {
        $memberSinceLabel = 'Member since ' . date('M Y', $userCreatedTimestamp);
    }
}

$userName = trim((string) ($user['name'] ?? 'Workspace User'));
$userNameForInitial = $userName !== '' ? $userName : 'W';
$userInitial = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr($userNameForInitial, 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr($userNameForInitial, 0, 1));
$workspaceStatusLabel = $pageApiError
    ? 'API connection needs attention.'
    : ($activeApiPackages ? 'API connection established successfully.' : 'Workspace ready for configuration.');
$workspaceStatusClass = $pageApiError ? 'account-topbar__status--error' : 'account-topbar__status--success';
$requests24hCount = (int) ($apiSummary['requests_24h'] ?? 0);
$uniqueVisitors24hCount = (int) ($apiSummary['unique_visitors_24h'] ?? 0);
$requests24hLabel = $requests24hCount > 0
    ? number_format($requests24hCount) . ' requests in the last 24h'
    : 'No requests recorded in the last 24h';
$activePlansLabel = count($activeApiPackages) > 0
    ? 'Across ' . count($activeApiPackages) . ' active plan' . (count($activeApiPackages) > 1 ? 's' : '')
    : 'No active API plans yet';
$uniqueVisitors24hLabel = $uniqueVisitors24hCount > 0
    ? number_format($uniqueVisitors24hCount) . ' distinct IPs in the last 24h'
    : 'No visitor activity recorded in the last 24h';
$apiRenewalNotices = [];
foreach ($activeApiPackages as $plan) {
    $planSlug = trim((string) ($plan['slug'] ?? ''));
    if ($planSlug === '') {
        continue;
    }

    $planLinks = $apiLinksByPackage[$planSlug] ?? [];
    $configuredPlanOrigin = bloge_get_api_plan_origin($user, $planSlug);
    if ($configuredPlanOrigin === '' && !empty($planLinks)) {
        $configuredPlanOrigin = trim((string) ($planLinks[0]['origin_url'] ?? ''));
    }

    $selectedRemoteOrigin = $dashboardResolvePlanRemoteOrigin($planLinks, $configuredPlanOrigin);

    $expiresAt = '';
    $expiresLabel = '';
    $expiresTimestamp = null;
    if (is_array($selectedRemoteOrigin)) {
        $expiresAt = trim((string) ($selectedRemoteOrigin['expires_at'] ?? ''));
        $expiresLabel = $dashboardFormatDateTime($expiresAt, true);
        $expiresTimestamp = $expiresAt !== '' ? $dashboardTimestamp($expiresAt, true) : null;
    }

    if ($expiresTimestamp === null) {
        $expirationDetails = bloge_get_api_package_effective_expiration_details($user, $planSlug);
        $expiresAt = trim((string) ($expirationDetails['expires_at'] ?? ''));
        $expiresLabel = trim((string) ($expirationDetails['label'] ?? ''));
        $expiresTimestamp = $expiresAt !== '' ? $dashboardTimestamp($expiresAt) : null;
    }

    if ($expiresTimestamp === null || $expiresLabel === '') {
        continue;
    }

    $secondsLeft = $expiresTimestamp - time();
    $renewalThresholdSeconds = $dashboardThresholdSecondsForPlan($plan);
    if ($secondsLeft > $renewalThresholdSeconds) {
        continue;
    }

    $apiRenewalNotices[] = [
        'plan_slug' => $planSlug,
        'plan_name' => trim((string) ($plan['name'] ?? 'API Plan')),
        'expires_at' => $expiresAt,
        'expires_label' => $expiresLabel,
        'expires_timestamp' => $expiresTimestamp,
        'seconds_left' => $secondsLeft,
        'is_expired' => $secondsLeft <= 0,
        'remaining_label' => $dashboardRemainingWindowLabel($secondsLeft),
        'renew_url' => bloge_url('details.php?slug=' . urlencode($planSlug)),
    ];
}

usort($apiRenewalNotices, static function (array $left, array $right): int {
    $leftExpired = !empty($left['is_expired']);
    $rightExpired = !empty($right['is_expired']);
    if ($leftExpired !== $rightExpired) {
        return $leftExpired ? -1 : 1;
    }

    return ((int) ($left['expires_timestamp'] ?? 0)) <=> ((int) ($right['expires_timestamp'] ?? 0));
});

$dashboardRenewalPrompt = $apiRenewalNotices[0] ?? null;
if (is_array($dashboardRenewalPrompt)) {
    $dashboardRenewalPrompt['additional_count'] = max(0, count($apiRenewalNotices) - 1);
}

$accountJsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
    $accountJsonFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
}

$apiCountryStatsJson = json_encode($apiCountryStats, $accountJsonFlags);
if (!is_string($apiCountryStatsJson) || $apiCountryStatsJson === '') {
    $apiCountryStatsJson = '[]';
}

$apiTimelineStatsJson = json_encode($apiTimelineStats, $accountJsonFlags);
if (!is_string($apiTimelineStatsJson) || $apiTimelineStatsJson === '') {
    $apiTimelineStatsJson = '[]';
}

$apiHistoryStatsJson = json_encode((array) ($apiDashboard['history'] ?? []), $accountJsonFlags);
if (!is_string($apiHistoryStatsJson) || $apiHistoryStatsJson === '') {
    $apiHistoryStatsJson = '{"7d":[],"1m":[],"1y":[]}';
}

$apiSummaryJson = json_encode([
    'total_requests' => (int) ($apiSummary['total_requests'] ?? 0),
    'requests_24h' => (int) ($apiSummary['requests_24h'] ?? 0),
    'unique_visitors_24h' => (int) ($apiSummary['unique_visitors_24h'] ?? 0),
], $accountJsonFlags);
if (!is_string($apiSummaryJson) || $apiSummaryJson === '') {
    $apiSummaryJson = '{"total_requests":0,"requests_24h":0,"unique_visitors_24h":0}';
}

$normalizeCountryStatsRows = static function (array $rows): array {
    return array_values(array_map(
        static function (array $row): array {
            return [
                'country_code' => strtoupper(trim((string) ($row['country_code'] ?? ''))),
                'count' => (int) ($row['request_count'] ?? $row['count'] ?? 0),
            ];
        },
        array_values(array_filter(
            $rows,
            static fn(array $row): bool => trim((string) ($row['country_code'] ?? '')) !== ''
        ))
    ));
};
$normalizeTimelineRows = static function (array $rows): array {
    return array_values(array_map(
        static function (array $row): array {
            return [
                'label' => trim((string) ($row['label'] ?? '')),
                'requests' => (int) ($row['requests'] ?? $row['count'] ?? 0),
                'bucket' => trim((string) ($row['bucket'] ?? '')),
            ];
        },
        array_values(array_filter(
            $rows,
            static fn(array $row): bool => trim((string) ($row['label'] ?? '')) !== ''
        ))
    ));
};
$normalizeHistoryRows = static function (array $historyRows) use ($normalizeTimelineRows): array {
    return [
        '7d' => $normalizeTimelineRows((array) ($historyRows['7d'] ?? [])),
        '1m' => $normalizeTimelineRows((array) ($historyRows['1m'] ?? [])),
        '1y' => $normalizeTimelineRows((array) ($historyRows['1y'] ?? [])),
    ];
};
$emptyPlanDashboard = static function (): array {
    return [
        'summary' => [
            'total_keys' => 0,
            'active_keys' => 0,
            'total_requests' => 0,
            'requests_24h' => 0,
            'unique_visitors_24h' => 0,
            'last_used_at' => '',
        ],
        'keys' => [],
        'origins' => [],
        'countries' => [],
        'endpoints' => [],
        'timeline' => [],
        'history' => [
            '7d' => [],
            '1m' => [],
            '1y' => [],
        ],
        'recent_requests' => [],
    ];
};
$planDashboardsBySlug = [];
foreach ($activeApiPackages as $plan) {
    $planSlug = trim((string) ($plan['slug'] ?? ''));
    if ($planSlug === '') {
        continue;
    }

    try {
        $planDashboardsBySlug[$planSlug] = bloge_get_sport_api_stats_for_user($user, $planSlug);
    } catch (Throwable $exception) {
        $planDashboardsBySlug[$planSlug] = $emptyPlanDashboard();
        $pageApiError = $pageApiError ?: $exception->getMessage();
    }
}
$overviewMetricsArray = [
    'all' => [
        'activeKeys' => (int) ($apiSummary['active_keys'] ?? $activeApiKeyCount),
        'requests24h' => $requests24hCount,
        'totalRequests' => (int) ($apiSummary['total_requests'] ?? 0),
        'uniqueVisitors24h' => $uniqueVisitors24hCount,
    ]
];
foreach ($activeApiPackages as $plan) {
    $planSlug = trim((string) ($plan['slug'] ?? ''));
    $planDashboard = $planDashboardsBySlug[$planSlug] ?? $emptyPlanDashboard();
    $planSummary = (array) ($planDashboard['summary'] ?? []);
    $overviewMetricsArray[$planSlug] = [
        'activeKeys' => (int) ($planSummary['active_keys'] ?? 0),
        'requests24h' => (int) ($planSummary['requests_24h'] ?? 0),
        'totalRequests' => (int) ($planSummary['total_requests'] ?? 0),
        'uniqueVisitors24h' => (int) ($planSummary['unique_visitors_24h'] ?? 0),
    ];
}
$overviewMetricsJson = json_encode($overviewMetricsArray, $accountJsonFlags);
$planAnalyticsArray = [
    'all' => [
        'countries' => $apiCountryStats,
        'timeline' => $apiTimelineStats,
        'history' => $normalizeHistoryRows((array) ($apiDashboard['history'] ?? [])),
        'summary' => [
            'total_requests' => (int) ($overviewMetricsArray['all']['totalRequests'] ?? 0),
            'requests_24h' => (int) ($overviewMetricsArray['all']['requests24h'] ?? 0),
            'unique_visitors_24h' => (int) ($overviewMetricsArray['all']['uniqueVisitors24h'] ?? 0),
        ],
    ],
];
foreach ($activeApiPackages as $plan) {
    $planSlug = trim((string) ($plan['slug'] ?? ''));
    if ($planSlug === '' || !isset($planDashboardsBySlug[$planSlug])) {
        continue;
    }

    $planDashboard = $planDashboardsBySlug[$planSlug];
    $planSummary = (array) ($planDashboard['summary'] ?? []);
    $planAnalyticsArray[$planSlug] = [
        'countries' => $normalizeCountryStatsRows((array) ($planDashboard['countries'] ?? [])),
        'timeline' => $normalizeTimelineRows((array) ($planDashboard['timeline'] ?? [])),
        'history' => $normalizeHistoryRows((array) ($planDashboard['history'] ?? [])),
        'summary' => [
            'total_requests' => (int) ($planSummary['total_requests'] ?? 0),
            'requests_24h' => (int) ($planSummary['requests_24h'] ?? 0),
            'unique_visitors_24h' => (int) ($planSummary['unique_visitors_24h'] ?? 0),
        ],
    ];
}
$planAnalyticsJson = json_encode($planAnalyticsArray, $accountJsonFlags);
if (!is_string($planAnalyticsJson) || $planAnalyticsJson === '') {
    $planAnalyticsJson = '{"all":{"countries":[],"timeline":[],"history":{"7d":[],"1m":[],"1y":[]},"summary":{"total_requests":0,"requests_24h":0,"unique_visitors_24h":0}}}';
}
?>
<!DOCTYPE html>
<html class="light" lang="<?= bloge_current_locale() ?>" dir="<?= bloge_locale_direction() ?>" data-locale="<?= bloge_current_locale() ?>">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta name="robots" content="noindex, nofollow" />
    <title>SaaS Dashboard - <?= bloge_escape($userName) ?></title>
    <?php bloge_render_favicons(); ?>
    <?php bloge_render_site_head_code(); ?>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&amp;family=Outfit:wght@300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet" />
    <!-- Icons powered by local SVGs -->
    <link href="assets/css/pages/account.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/pages/account.css') ?>" rel="stylesheet" />
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "surface-container-high": "#eae7ef", "on-error": "#ffffff", "surface-dim": "#dbd9e1", "background": "#fbf8ff", "on-tertiary": "#ffffff", "surface-container-lowest": "#ffffff", "error": "#ba1a1a", "inverse-surface": "#303036", "primary-fixed": "#e0e0ff", "on-surface-variant": "#454652", "surface-container-highest": "#e4e1ea", "on-primary-fixed-variant": "#343d96", "on-error-container": "#93000a", "on-secondary-container": "#fcf6ff", "outline": "#767683", "on-primary-container": "#8690ee", "on-secondary-fixed": "#20005f", "primary": "#000666", "surface-bright": "#fbf8ff", "secondary": "#632ce5", "surface-variant": "#e4e1ea", "primary-container": "#1a237e", "on-primary-fixed": "#000767", "on-tertiary-fixed-variant": "#004b70", "error-container": "#ffdad6", "surface-tint": "#4c56af", "tertiary-container": "#00334e", "primary-fixed-dim": "#bdc2ff", "outline-variant": "#c6c5d4", "inverse-on-surface": "#f2eff8", "surface-container": "#efecf5", "surface": "#fbf8ff", "on-tertiary-container": "#00a0e9", "on-surface": "#1b1b21", "tertiary": "#001d2f", "inverse-primary": "#bdc2ff", "on-primary": "#ffffff", "tertiary-fixed": "#cae6ff", "tertiary-fixed-dim": "#8dcdff", "secondary-container": "#7c4dff", "on-background": "#1b1b21", "on-secondary": "#ffffff", "on-secondary-fixed-variant": "#4f00d0", "surface-container-low": "#f5f2fb", "on-tertiary-fixed": "#001e30", "secondary-fixed": "#e8deff", "secondary-fixed-dim": "#cdbdff"
                    },
                    borderRadius: { "DEFAULT": "0.5rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" },
                    fontFamily: { "sans": ["Outfit", "Cairo", "sans-serif"], "headline": ["Outfit", "Cairo", "sans-serif"], "body": ["Outfit", "Cairo", "sans-serif"], "label": ["Outfit", "Cairo", "sans-serif"] }
                },
            },
        };
    </script>
    <style>
        body { font-family: 'Outfit', sans-serif; }
        
        .api-label-input-transparent { background: transparent; border: none; font-weight: bold; color: inherit; width: 100%; outline: none; }
        .api-label-input-transparent:focus { border-bottom: 1px solid currentColor; }
    </style>
</head>

<body class="bg-surface text-on-surface font-body selection:bg-primary-fixed selection:text-on-primary-fixed">

    <aside id="app-sidebar" class="fixed left-0 top-0 h-full flex flex-col bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 w-64 z-[100] transform -translate-x-full lg:translate-x-0 transition-transform duration-300">
        <div class="h-16 flex items-center justify-between px-8 border-b border-slate-200 dark:border-slate-800 mb-6">
            <a href="<?= bloge_url('index.php') ?>" class="block">
                <?php $acctLogo = bloge_get_site_logo(); ?>
                <?php if (strpos($acctLogo, 'logo.png') !== false): ?>
                    <h1 class="text-lg font-black text-blue-900 dark:text-blue-100 uppercase tracking-tight">SaaS</h1>
                <?php else: ?>
                    <img src="<?= bloge_escape($acctLogo) ?>" alt="Logo" style="height: 28px; width: auto;" />
                <?php endif; ?>
            </a>
            <button id="sidebar-close-btn" class="lg:hidden p-1 text-slate-400 hover:text-red-500 transition-colors focus:outline-none rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav class="flex-1 space-y-1 px-4">
            <a class="flex items-center gap-3 px-4 py-3 bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-300 rounded-lg font-medium duration-200 ease-in-out" href="#overview" data-account-tab="overview" aria-current="page">
                <?= bloge_icon('chart-line', 'w-5 h-5 inline-block') ?>
                <span class="font-label"><?= bloge_i18n_get('Overview') ?></span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 duration-200 ease-in-out" href="#api-activity" data-account-tab="api-activity">
                <?= bloge_icon('key', 'w-5 h-5 inline-block') ?>
                <span class="font-label"><?= bloge_i18n_get('API Activity') ?></span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 duration-200 ease-in-out" href="#packages" data-account-tab="packages">
                <?= bloge_icon('packages', 'w-5 h-5 inline-block') ?>
                <span class="font-label"><?= bloge_i18n_get('Packages') ?></span>
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 duration-200 ease-in-out" href="#support" data-account-tab="support">
                <?= bloge_icon('help', 'w-5 h-5 inline-block') ?>
                <span class="font-label"><?= bloge_i18n_get('Support') ?></span>
            </a>
        </nav>
        <div class="mt-auto border-t border-slate-100 pt-4 px-4 pb-4 space-y-3">
            <?= bloge_render_language_switcher('mobile') ?>
            <a class="flex items-center gap-3 px-4 py-3 text-error hover:bg-error-container/20 rounded-lg duration-200 ease-in-out" href="<?= bloge_url('logout') ?>">
                <?= bloge_icon('exit', 'w-5 h-5 inline-block') ?>
                <span class="font-label"><?= bloge_i18n_get('Logout') ?></span>
            </a>
        </div>
    </aside>

    <!-- Mobile Sidebar Overlay -->
    <div id="mobile-sidebar-overlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[90] opacity-0 pointer-events-none transition-opacity duration-300 lg:hidden"></div>

    <main class="lg:ml-64 min-h-screen pb-12 w-full lg:w-auto max-w-full">
        <header class="flex justify-between items-center px-4 lg:px-8 h-16 w-full bg-[#fbf8ff]/80 backdrop-blur-sm border-b border-slate-200 sticky top-0 z-40">
            
            <!-- Mobile Logo & Menu -->
            <div class="flex items-center lg:hidden gap-3">
                <button id="mobile-menu-btn" class="p-2 text-slate-600 hover:text-blue-600 transition-colors rounded-lg focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <a href="<?= bloge_url('index') ?>" class="block">
                    <?php $acctLogo = bloge_get_site_logo(); ?>
                    <?php if (strpos($acctLogo, 'logo.png') !== false): ?>
                        <h1 class="text-lg font-black text-blue-900 uppercase tracking-tight">SaaS</h1>
                    <?php else: ?>
                        <img src="<?= bloge_escape($acctLogo) ?>" alt="Logo" style="height: 24px; width: auto;" />
                    <?php endif; ?>
                </a>
            </div>

            <!-- Search Bar -->
            <div class="hidden lg:block flex-1 max-w-[650px]">
                <div class="relative flex items-center">
                    <span class="absolute left-4 text-blue-900 flex items-center">
                        <?= bloge_icon('search', 'text-[20px] w-5 h-5 inline-block') ?>
                    </span>
                    <input type="text" placeholder="Search your course...." class="w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-full text-sm font-body text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 " />
                </div>
            </div>

            <!-- Right Actions -->
            <div class="hidden lg:flex items-center gap-4 ml-6">
                <!-- API Plan Switcher -->
                <?php if (count($activeApiPackages) > 0): ?>
                    <div class="bloge-language-switcher-shell" data-i18n-skip>
                        <div class="bloge-language-switcher-control !min-w-[140px] !h-11 !shadow-none">
                            <?= bloge_icon('key', 'bloge-language-switcher-icon w-4 h-4') ?>
                            <span class="bloge-language-switcher-label">ALL PLANS</span>
                            <span class="bloge-language-switcher-caret"><svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg></span>
                            <div class="bloge-language-switcher-menu">
                                <div class="bloge-language-option bloge-selected" data-value="all" data-api-plan-option>ALL PLANS</div>
                                <?php foreach ($activeApiPackages as $plan): ?>
                                    <div class="bloge-language-option" data-value="<?= bloge_escape($plan['slug']) ?>" data-api-plan-option>
                                        <?= bloge_escape($plan['name']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <!-- Home Button -->
                <a href="index.php" class="flex items-center justify-center w-11 h-11 bg-white border border-slate-200 rounded-full text-slate-600 hover:bg-slate-50 transition-colors shrink-0 relative group overflow-hidden">
                    <?= bloge_icon('home', 'w-[22px] h-[22px] group-hover:scale-110 transition-transform') ?>
                </a>
                
                <!-- Notification Button -->
                <button class="flex items-center justify-center w-11 h-11 bg-white border border-slate-200 rounded-full text-slate-600 hover:bg-slate-50 transition-colors shrink-0 relative group overflow-hidden">
                    <?= bloge_icon('notification', 'w-[22px] h-[22px] group-hover:scale-110 transition-transform') ?>
                    <span class="absolute top-3 right-3 w-1.5 h-1.5 bg-red-500 rounded-full border border-white"></span>
                </button>

                <!-- Divider -->
                <div class="w-px h-8 bg-slate-200 mx-2"></div>

                <!-- User Profile -->
                <div class="flex items-center gap-3 cursor-pointer group shrink-0">
                    <div class="w-11 h-11 rounded-full border-2 border-white flex items-center justify-center bg-blue-900 text-white font-bold overflow-hidden text-sm relative">
                        <?= bloge_escape($userInitial) ?>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[14px] font-bold text-slate-800 group-hover:text-blue-700 transition-colors whitespace-nowrap leading-none"><?= bloge_escape($userName) ?></span>
                        <span class="text-[11px] text-slate-500 mt-1 truncate whitespace-nowrap leading-none"><?= bloge_escape($userEmail) ?></span>
                    </div>
                </div>
            </div>
        </header>

        <div class="p-4 lg:p-8">
            <?php include __DIR__ . '/includes/notification.php'; ?>

            <?php /* Renewal notice moved to modal at bottom of page */ ?>


            <section class="space-y-8" data-account-panel="overview">
                <section class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <!-- Stat Cards -->
                <div class="bg-white py-4 px-6 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p id="overviewMetricRequestsTitle" class="text-sm font-medium text-slate-500">API Requests 24h</p>
                        <h3 id="overviewMetricRequests24h" class="text-3xl font-bold text-blue-900 mt-1"><?= number_format((int) ($overviewMetricsArray['all']['requests24h'] ?? 0)) ?></h3>
                        <p id="overviewMetricRequestsLabel" class="text-xs text-slate-400 mt-2 font-medium"><?= number_format((int) ($overviewMetricsArray['all']['totalRequests'] ?? 0)) ?> total requests</p>
                    </div>
                    <div class="w-12 h-12 rounded-lg bg-blue-50 flex items-center justify-center text-blue-600">
                        <?= bloge_icon('chart', 'text-3xl w-5 h-5 inline-block') ?>
                    </div>
                </div>
                <div class="bg-white py-4 px-6 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Active Keys</p>
                        <h3 id="overviewMetricActiveKeys" class="text-3xl font-bold text-blue-900 mt-1"><?= (int) ($apiSummary['active_keys'] ?? 0) ?></h3>
                        <p id="overviewMetricActiveKeysLabel" class="text-xs text-slate-400 mt-2 font-medium"><?= bloge_escape($activePlansLabel) ?></p>
                    </div>
                    <div class="w-12 h-12 rounded-lg bg-secondary-fixed flex items-center justify-center text-secondary">
                        <?= bloge_icon('key', 'text-3xl w-5 h-5 inline-block') ?>
                    </div>
                </div>
                <div class="bg-white py-4 px-6 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">API Toolkits</p>
                        <h3 class="text-3xl font-bold text-blue-900 mt-1"><?= count($activePackages) ?></h3>
                        <p class="text-xs text-slate-400 mt-2 font-medium">Blogger & WordPress</p>
                    </div>
                    <div class="w-12 h-12 rounded-lg bg-amber-50 flex items-center justify-center text-amber-600">
                        <?= bloge_icon('packages', 'w-6 h-6') ?>
                    </div>
                </div>
                <div class="bg-white py-4 px-6 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Unique Visitors 24h</p>
                        <h3 id="overviewMetricVisitors24h" class="text-3xl font-bold text-blue-900 mt-1"><?= number_format((int) ($overviewMetricsArray['all']['uniqueVisitors24h'] ?? 0)) ?></h3>
                        <p id="overviewMetricVisitorsLabel" class="text-xs text-emerald-600 mt-2 font-medium">Verified traffic across all active plans</p>
                    </div>
                    <div class="w-12 h-12 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-600">
                        <?= bloge_icon('eye', 'w-7 h-7') ?>
                    </div>
                </div>
                </section>


                <section class="grid grid-cols-1 lg:grid-cols-5 gap-6 account-api-geo-grid">
                    <div class="lg:col-span-3 bg-white p-6 rounded-xl shadow-sm border border-slate-100 account-api-chart-card">
                        <div class="flex justify-between items-center mb-6">
                            <h4 class="font-bold text-blue-900">API Requests Overview</h4>
                            <span id="accountTop5TotalBadge" class="text-xs bg-slate-100 text-slate-600 rounded-lg py-1 px-3 font-medium">24h: <?= (int) ($apiSummary['requests_24h'] ?? 0) ?></span>
                        </div>
                        <div class="account-api-chart-shell">
                            <div id="accountApiTopCountriesChart" class="account-api-chart" style="min-height:250px;"></div>
                        </div>
                    </div>
                    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden flex flex-col account-api-globe-card">
                        <div class="p-6 border-b border-slate-50">
                            <h4 class="font-bold text-blue-900">Geographic Distribution</h4>
                        </div>
                        <div class="p-6 account-api-globe-body">
                            <div class="account-globe-stage" style="position: relative;">
                                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 280px; height: 280px; border-radius: 50%; border: 1px solid rgba(0,0,0,0.03); pointer-events: none;"></div>
                                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 340px; height: 340px; border-radius: 50%; border: 1px solid rgba(0,0,0,0.02); pointer-events: none;"></div>
                                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 400px; height: 400px; border-radius: 50%; border: 1px solid rgba(0,0,0,0.01); pointer-events: none;"></div>
                                <div id="accountGlobeCanvas" class="account-globe-canvas"></div>
                                <div id="accountGlobeLoader" class="account-globe-loader"></div>
                            </div>
                            <div id="accountGeoLegend" class="account-globe-legend"></div>
                        </div>
                    </div>
                </section>

                <section class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 account-history-card">
                    <div class="account-history-card__header">
                        <div>
                            <h4 class="font-bold text-blue-900">Requests Timeline</h4>
                            <p class="text-sm text-slate-500 mt-1">Follow API demand across the week, month, and year from one view.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" id="historyRangePrev" class="p-1 hover:text-blue-600 text-slate-300 transition-colors">
                                <?= bloge_icon('left-2', 'w-4 h-4') ?>
                            </button>
                            <span id="accountHistoryRangeBadge" class="text-[13px] font-bold text-slate-700 min-w-[50px] text-center tracking-tight">Week</span>
                            <button type="button" id="historyRangeNext" class="p-1 hover:text-blue-600 text-slate-300 transition-colors">
                                <?= bloge_icon('right-2', 'w-4 h-4') ?>
                            </button>
                        </div>
                    </div>
                    <div class="account-history-chart-shell">
                        <div id="accountApiHistoryChart" class="account-history-chart"></div>
                    </div>
                </section>

            </section>

            <div class="space-y-6 hidden" id="api-activity" data-account-panel="api-activity" hidden>
                <section class="space-y-6">
                    <?php if (!$activeApiPackages): ?>
                    <div class="bg-white p-12 rounded-xl border border-slate-100 text-center shadow-sm">
                        <div class="mb-4 text-slate-300">
                            <?= bloge_icon('key', 'w-16 h-16 mx-auto') ?>
                        </div>
                        <h4 class="text-lg font-bold text-blue-900 mb-2">No API Plans Active</h4>
                        <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">You don't have any active API subscriptions yet. Upgrade your account to unlock professional sports data and management tools.</p>
                        <a href="index.php" class="inline-flex items-center gap-2 px-6 py-3 bg-blue-900 text-white font-bold rounded-xl hover:bg-blue-800 transition-all">
                            <?= bloge_icon('plus', 'w-5 h-5') ?>
                            Explore API Plans
                        </a>
                    </div>
                    <?php endif; ?>

                    <?php /* API Plan Switcher moved to header */ ?>

                    <?php foreach ($activeApiPackages as $index => $plan): ?>

                    <?php
                        $planSlug = (string) ($plan['slug'] ?? '');
                        $planLinks = $apiLinksByPackage[$planSlug] ?? [];
                        $configuredPlanOrigin = bloge_get_api_plan_origin($user, $planSlug);
                        if ($configuredPlanOrigin === '' && !empty($planLinks)) {
                            $configuredPlanOrigin = trim((string) ($planLinks[0]['origin_url'] ?? ''));
                        }
                        $planOriginStatus = $dashboardResolvePlanRemoteOrigin($planLinks, $configuredPlanOrigin);

                        if (is_array($planOriginStatus)) {
                            $planUrlIsLinked = ((int) ($planOriginStatus['effective_is_active'] ?? 0) === 1);
                        } else {
                            $planUrlIsLinked = $configuredPlanOrigin !== '';
                        }
                        $planStatusClass = $planUrlIsLinked
                            ? 'bg-emerald-100 text-emerald-700'
                            : 'bg-slate-100 text-slate-500';
                        $planStatusLabel = $planUrlIsLinked ? 'Active' : 'Inactive';
                        $planName = trim((string) ($plan['name'] ?? 'API Plan'));
                        $planDescription = trim((string) ($plan['description'] ?? ''));
                        if ($planDescription === '') {
                            $planDescription = 'Premium access to all core endpoints.';
                        }
                        $planAccessBadge = bloge_get_api_package_access_badge($user, $planSlug);
                        $planOriginExpiresAt = is_array($planOriginStatus)
                            ? trim((string) ($planOriginStatus['expires_at'] ?? ''))
                            : '';
                        $remoteExpiresLabel = $planOriginExpiresAt !== ''
                            ? $dashboardFormatDateTime($planOriginExpiresAt, true)
                            : '';
                        if ($remoteExpiresLabel !== '') {
                            $existingBadgeSource = trim((string) ($planAccessBadge['source'] ?? ''));
                            $existingBadgeClass = trim((string) ($planAccessBadge['class'] ?? ''));

                            $planAccessBadge = [
                                'source' => 'remote',
                                'expires_at' => $planOriginExpiresAt,
                                'label' => $remoteExpiresLabel,
                                'text' => ($existingBadgeSource === 'bonus' ? 'Free until ' : 'Expires ') . $remoteExpiresLabel,
                                'class' => $existingBadgeClass !== '' ? $existingBadgeClass : 'bg-blue-100 text-blue-700',
                            ];
                        }
                        $planInitialSource = $planName !== '' ? $planName : 'A';
                        $planInitial = function_exists('mb_substr')
                            ? mb_strtoupper(mb_substr($planInitialSource, 0, 1, 'UTF-8'), 'UTF-8')
                            : strtoupper(substr($planInitialSource, 0, 1));
                        $firstLink = $planLinks[0] ?? null;
                        $firstLinkCoverageSummary = 'Unavailable';
                        $firstLinkLeagueFilters = [];
                        $firstLinkEditFormId = '';

                        $noticeForCurrentPlan = null;
                        if (isset($apiRenewalNotices) && is_array($apiRenewalNotices)) {
                            foreach ($apiRenewalNotices as $notice) {
                                if (($notice['plan_slug'] ?? '') === $planSlug) {
                                    $noticeForCurrentPlan = $notice;
                                    break;
                                }
                            }
                        }
                    ?>
                    <div data-api-plan-content="<?= bloge_escape($planSlug) ?>" class="space-y-6">
                    <div class="bg-white rounded-xl shadow-sm border border-slate-100 mb-6">
                    <div class="p-6 border-b border-slate-50 flex flex-wrap items-center justify-between gap-6">
                        <div class="w-full lg:w-auto flex items-center gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="text-lg font-bold text-blue-900"><?= bloge_escape($planName) ?></h4>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase <?= $planStatusClass ?>"><?= bloge_escape($planStatusLabel) ?></span>
                                    <?php if (trim((string) ($planAccessBadge['text'] ?? '')) !== ''): ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase <?= bloge_escape((string) ($planAccessBadge['class'] ?? 'bg-slate-100 text-slate-600')) ?>"><?= bloge_escape((string) ($planAccessBadge['text'] ?? '')) ?></span>
                                    <?php endif; ?>

                                    
                                </div>
                                <p class="text-sm text-slate-500">
                                    <?= bloge_escape($planDescription) ?>
                                </p>
                            </div>
                        </div>
                        <div class="w-full lg:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            <form method="post" class="relative group flex-1 sm:flex-none">
                                <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                                <input type="hidden" name="action" value="save_plan_origin" />
                                <input type="hidden" name="api_package_slug" value="<?= bloge_escape($planSlug) ?>" />
                                <input 
                                    class="pl-3 pr-20 py-2 border border-slate-200 rounded-lg text-sm w-full sm:w-64 font-label focus:ring-1 focus:ring-primary focus:border-primary" 
                                    type="url" 
                                    name="origin"
                                    placeholder="Linked Website URL"
                                    value="<?= bloge_escape($configuredPlanOrigin) ?>"
                                    required 
                                />
                                <button type="submit" class="absolute right-1 top-1 bottom-1 px-3 bg-slate-50 text-slate-600 text-xs font-bold rounded-md hover:bg-slate-100 transition-colors border border-slate-200 group-hover:border-slate-300" title="Save">
                                    <?= bloge_icon('save', 'w-4 h-4') ?>
                                </button>
                            </form>
                            
                            <button 
                                type="button"
                                onclick="openCreateApiModal('<?= bloge_escape($planSlug) ?>', '<?= bloge_escape($configuredPlanOrigin) ?>')"
                                class="px-4 py-2 bg-blue-900 text-white rounded-lg text-sm font-bold flex items-center justify-center gap-2 hover:bg-blue-800 transition-colors whitespace-nowrap"
                            >
                                <?= bloge_icon('plus', 'text-sm w-5 h-5 inline-block') ?> Create New API
                            </button>
                        </div>
                    </div>

                    
                    <?php if ($noticeForCurrentPlan): ?>
                    <div class="px-6 py-4 bg-blue-50/50 border-b border-blue-100 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 border border-blue-200">
                                <?= bloge_icon('Ai-stars', 'w-5 h-5 fill-current') ?>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-blue-900 leading-tight">
                                    <?= bloge_i18n_get('Renew API Plan') ?>
                                </p>
                                <p class="text-[11px] text-blue-600 font-bold uppercase tracking-wider mt-0.5">
                                    <?= bloge_escape($noticeForCurrentPlan['remaining_label']) ?>
                                </p>
                            </div>
                        </div>
                        <a href="<?= bloge_escape((string) ($noticeForCurrentPlan['renew_url'] ?? bloge_url('index#api'))) ?>" 
                           data-renew-plan-slug="<?= bloge_escape($planSlug) ?>" 
                           class="inline-flex items-center gap-2 px-6 py-2 bg-blue-900 text-white rounded-full text-xs font-bold hover:bg-blue-800 transition-all hover:-translate-y-0.5 active:translate-y-0"
                        >
                            <?= bloge_i18n_get('Upgrade') ?>
                            <?= bloge_icon('Ai-stars', 'w-4 h-4 fill-current text-blue-200') ?>
                        </a>
                    </div>
                    <?php endif; ?>

                    <?php if ($planLinks): ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/50 text-[11px] font-bold text-slate-400 uppercase tracking-widest border-b border-slate-100">
                                <tr>
                                    <th class="px-4 sm:px-6 py-4 min-w-[150px]">Key Name</th>
                                    <th class="px-4 sm:px-6 py-4 min-w-[180px]">API Key</th>
                                    <th class="px-4 sm:px-6 py-4">Requests</th>
                                    <th class="px-4 sm:px-6 py-4">Status</th>
                                    <th class="px-4 sm:px-6 py-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <?php foreach ($planLinks as $planLink): ?>
                                <?php
                                    $remoteKey = $remoteKeysById[(int) ($planLink['sport_api_key_id'] ?? 0)] ?? null;
                                    $displayLabel = (string) (($planLink['api_label'] ?? '') ?: ($remoteKey['name'] ?? '') ?: ($planLink['sport_key_name'] ?? '') ?: 'API Key');
                                    $displayOrigin = (string) (($planLink['origin_url'] ?? '') ?: ($remoteKey['allowed_domain'] ?? ''));
                                    $effectiveOrigin = $configuredPlanOrigin !== '' ? $configuredPlanOrigin : $displayOrigin;
                                    $displayKeyRaw = (string) (($planLink['sport_api_key'] ?? '') ?: ($remoteKey['api_key'] ?? ''));
                                    $displayKey = $displayKeyRaw;
                                    if (strlen($displayKeyRaw) > 10) {
                                        $displayKey = substr($displayKeyRaw, 0, 4) . '************' . substr($displayKeyRaw, -4);
                                    }
                                    $displayRequests = (int) (($remoteKey['request_count'] ?? 0));
                                    $isActive = $apiLinkIsActive($planLink, $remoteKey, $apiStatsLoaded);
                                    $selectedLeagueFilters = (array) ($planLink['allowed_league_ids'] ?? []);
                                    if (!$selectedLeagueFilters && is_array($remoteKey ?? null)) { $selectedLeagueFilters = bloge_decode_int_list($remoteKey['allowed_league_ids'] ?? []); }
                                    $restrictLeagueScope = !empty($planLink['restrict_league_scope']);
                                    if (!$restrictLeagueScope && is_array($remoteKey ?? null)) { $restrictLeagueScope = !empty($remoteKey['restrict_league_scope']); }
                                    $availableLeagueIds = [];
                                    foreach (($apiFilterCatalog['leagues'] ?? []) as $leagueOption) {
                                        $leagueId = (int) ($leagueOption['id'] ?? 0);
                                        if ($leagueId > 0) $availableLeagueIds[] = $leagueId;
                                    }
                                    $availableLeagueIds = array_values(array_unique($availableLeagueIds));
                                    if (!$restrictLeagueScope && $availableLeagueIds) $selectedLeagueFilters = $availableLeagueIds;
                                    
                                    $leagueActiveCount = count(array_filter($availableLeagueIds, static fn(int $leagueId): bool => in_array($leagueId, $selectedLeagueFilters, true)));
                                    $coverageSummary = !empty($availableLeagueIds) ? ($leagueActiveCount . '/' . count($availableLeagueIds) . ' ' . bloge_i18n_get('Active')) : bloge_i18n_get('Unavailable');
                                    
                                    $editFormId = 'api-edit-' . (int) ($planLink['id'] ?? 0);
                                    $deleteFormId = 'api-delete-' . (int) ($planLink['id'] ?? 0);

                                    if($planLink === $firstLink) {
                                        $firstLinkCoverageSummary = $coverageSummary;
                                        $firstLinkLeagueFilters = $selectedLeagueFilters;
                                        $firstLinkEditFormId = $editFormId;
                                    }

                                ?>
                                <tr class="hover:bg-slate-50/30 transition-colors">
                                    <td class="px-4 sm:px-6 py-4 font-bold text-blue-900">
                                        <form id="<?= bloge_escape($editFormId) ?>" method="post" class="hidden">
                                            <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                                            <input type="hidden" name="action" value="save_api_entry" />
                                            <input type="hidden" name="api_package_slug" value="<?= bloge_escape($planSlug) ?>" />
                                            <input type="hidden" name="api_link_id" value="<?= (int) ($planLink['id'] ?? 0) ?>" />
                                            <input type="hidden" name="origin" value="<?= bloge_escape($effectiveOrigin) ?>" />
                                            <input
                                                type="hidden"
                                                name="restrict_league_scope"
                                                value="<?= !empty($availableLeagueIds) && count($selectedLeagueFilters) < count($availableLeagueIds) ? '1' : '0' ?>"
                                                data-restrict-league-scope
                                            />
                                        </form>
                                        <form id="<?= bloge_escape($deleteFormId) ?>" method="post" class="hidden" onsubmit="return confirm('Delete this API key?');">
                                            <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                                            <input type="hidden" name="action" value="delete_api_entry" />
                                            <input type="hidden" name="api_link_id" value="<?= (int) ($planLink['id'] ?? 0) ?>" />
                                        </form>
                                        <input type="text" name="api_label" form="<?= bloge_escape($editFormId) ?>" class="api-label-input-transparent" value="<?= bloge_escape($displayLabel) ?>" data-api-label-input required />
                                    </td>
                                    <td class="px-4 sm:px-6 py-4 font-mono text-[12px] text-slate-500 tracking-tight">
                                        <?= bloge_escape($displayKey) ?>
                                    </td>
                                    <td class="px-4 sm:px-6 py-4 text-sm font-medium"><?= number_format($displayRequests) ?></td>
                                    <td class="px-4 sm:px-6 py-4">
                                        <?php if($isActive): ?>
                                        <span class="flex items-center gap-1.5 text-xs font-bold text-emerald-600">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                        </span>
                                        <?php else: ?>
                                        <span class="flex items-center gap-1.5 text-xs font-bold text-slate-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span> Inactive
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 sm:px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                        <button data-copy-text="<?= bloge_escape($displayKeyRaw) ?>" class="p-1.5 text-slate-400 hover:text-blue-600 transition-colors" title="Copy Key">
                                            <?= bloge_icon('copy', 'text-sm w-5 h-5 inline-block') ?>
                                        </button>
                                        <button type="submit" form="<?= bloge_escape($deleteFormId) ?>" class="p-1.5 text-slate-400 hover:text-red-500 transition-colors" title="Delete Key">
                                            <?= bloge_icon('delet', 'text-sm w-5 h-5 inline-block') ?>
                                        </button>
                                    </td>
                                </tr>

                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="p-8 text-center bg-slate-50/50">
                        <p class="text-sm text-slate-500">No API keys yet for this plan. Use the button above to create one.</p>
                    </div>
                    <?php endif; ?>
                    </div>

                    <?php if (!empty($apiFilterCatalog['leagues']) && !empty($planLinks) && $firstLink): ?>
                    <section class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden mb-6">
                    <div class="p-6 border-b border-slate-50 flex flex-wrap items-center justify-between gap-6">
                        <div class="w-full lg:w-auto">
                            <h4 class="font-bold text-blue-900">Leagues Coverage</h4>
                            <p class="text-sm text-slate-500 mt-1"><?= bloge_i18n_get('Manage active data streams for your current package.') ?></p>
                        </div>
                        <div class="w-full lg:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            <div class="relative flex items-center flex-1 sm:flex-none">
                                <span class="absolute left-3 text-slate-400">
                                    <?= bloge_icon('search', 'w-4 h-4') ?>
                                </span>
                                <input type="text" id="league-search-input" placeholder="<?= bloge_i18n_get('Search leagues...') ?>" class="pl-9 pr-4 py-2 bg-transparent border border-slate-200 rounded-lg text-sm w-full sm:w-64 focus:ring-1 focus:ring-blue-500 outline-none" />
                            </div>
                            <div class="px-4 py-2 bg-blue-900 text-white rounded-lg text-sm font-bold flex items-center justify-center whitespace-nowrap">
                                <span id="league-active-count"><?= bloge_escape(str_replace(' Active', '', $firstLinkCoverageSummary)) ?></span>
                            </div>
                        </div>
                    </div>
                    <div id="league-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 divide-x divide-y divide-slate-50">
                        <?php $leagueIndex = 0; ?>
                        <?php foreach (($apiFilterCatalog['leagues'] ?? []) as $leagueOption): ?>
                            <?php
                            $leagueId = (int) ($leagueOption['id'] ?? 0);
                            if ($leagueId <= 0) continue;
                            $isAr = bloge_current_locale() === 'ar';
                            $nameAr = trim((string) ($leagueOption['name_ar'] ?? ''));
                            $nameEn = trim((string) ($leagueOption['name_en'] ?? ''));
                            $nameRaw = trim((string) ($leagueOption['name'] ?? ''));
                            $leagueLabel = $isAr ? ($nameAr ?: $nameRaw ?: $nameEn) : ($nameEn ?: $nameRaw ?: $nameAr);
                            $leagueCountry = trim((string) ($leagueOption['country'] ?? ''));
                            $leagueLogo = trim((string) ($leagueOption['logo_url'] ?? ''));
                            $leagueChecked = in_array($leagueId, $firstLinkLeagueFilters, true);
                            $leagueInitial = function_exists('mb_substr') ? mb_substr($leagueLabel, 0, 1, 'UTF-8') : substr($leagueLabel, 0, 1);
                            $isHidden = $leagueIndex >= 15;
                            ?>
                            <label data-league-item data-league-index="<?= $leagueIndex ?>" data-league-name="<?= bloge_escape($leagueLabel) ?>" data-league-country="<?= bloge_escape($leagueCountry) ?>" class="p-6 flex items-center justify-between group hover:bg-slate-50/50 transition-colors cursor-pointer m-0 <?= $isHidden ? 'hidden' : '' ?>">
                                <div class="flex items-center gap-3 min-w-0">
                                    <?php if ($leagueLogo !== ''): ?>
                                    <img src="<?= bloge_escape($leagueLogo) ?>" alt="<?= bloge_escape($leagueLabel) ?>" class="w-8 h-8 rounded-lg bg-slate-100 p-1 object-contain" />
                                    <?php else: ?>
                                    <div class="w-8 h-8 rounded-lg bg-slate-100 p-1 flex items-center justify-center text-[10px] font-bold text-slate-500"><?= bloge_escape(strtoupper($leagueInitial)) ?></div>
                                    <?php endif; ?>
                                    <div class="overflow-hidden">
                                        <p class="text-sm font-bold text-blue-900 truncate max-w-[150px]"><?= bloge_escape($leagueLabel) ?></p>
                                        <p class="text-[10px] text-slate-400 font-medium"><?= bloge_escape($leagueCountry !== '' ? $leagueCountry : 'Unassigned') ?></p>
                                    </div>
                                </div>
                                <div class="relative inline-flex h-6 w-12 items-center rounded-full transition-colors cursor-pointer flex-shrink-0">
                                    <input type="checkbox" class="sr-only peer" name="allowed_league_ids[]" value="<?= $leagueId ?>" form="<?= bloge_escape($firstLinkEditFormId) ?>" data-item-toggle <?= $leagueChecked ? 'checked' : '' ?> />
                                    <div class="absolute inset-0 rounded-full bg-slate-200 peer-checked:bg-indigo-600 transition-colors"></div>
                                    <span class="absolute left-1 h-4 w-4 rounded-full bg-white transition-all transform peer-checked:translate-x-6 shadow-sm"></span>
                                </div>
                            </label>
                            <?php $leagueIndex++; ?>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if ($leagueIndex > 15): ?>
                    <div id="load-more-container" class="p-8 flex flex-col items-center border-t border-slate-50">
                        <button type="button" id="load-more-leagues" class="px-6 py-2.5 bg-white border border-slate-200 rounded-full text-sm font-bold text-blue-900 hover:bg-slate-50 hover:border-slate-300 transition-all flex items-center gap-2 group">
                            <span id="load-more-text"><?= bloge_i18n_get('Load More') ?></span>
                            <div id="load-more-spinner" class="hidden">
                                <svg class="animate-spin h-4 w-4 text-blue-900" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </div>
                            <span class="group-hover:translate-y-0.5 transition-transform" id="load-more-arrow">
                                <?= bloge_icon('down', 'w-4 h-4') ?>
                            </span>
                        </button>
                    </div>
                    <?php endif; ?>

                    <div id="league-empty-state" class="hidden p-12 text-center">
                        <div class="mb-3 opacity-20">
                            <?= bloge_icon('emoji-emoticon', 'w-16 h-16 mx-auto') ?>
                        </div>
                        <p class="text-slate-500 font-medium text-sm"><?= bloge_i18n_get('No leagues found matching your search.') ?></p>
                    </div>
                    </section>
                    <?php endif; ?>

                    </div> <!-- End Plan Content Wrapper -->
                    <?php endforeach; ?>
                </section>



            </div>



            <section id="packages" class="space-y-6 hidden" data-account-panel="packages" hidden>
                <div class="flex items-center justify-between mb-6">
                    <h4 class="text-lg font-bold text-blue-900">Unlocked Packages</h4>
                    <a href="<?= bloge_url('index.php') ?>" class="text-sm font-bold text-blue-700 hover:underline">View Library</a>
                </div>
                                <?php if ($activePackages): ?>
                <div class="space-y-6">
                    <?php foreach ($activePackageTabs as $tabIndex => $packageTab): ?>
                    <?php
                        $isActivePackageTab = $tabIndex === 0;
                        $packageTabButtonId = 'account-package-tab-' . ($tabIndex + 1);
                        $packageTabPanelId = 'account-package-panel-' . ($tabIndex + 1);
                    ?>
                    <div
                        id="<?= bloge_escape($packageTabPanelId) ?>"
                        role="tabpanel"
                        aria-labelledby="<?= bloge_escape($packageTabButtonId) ?>"
                        data-package-panel="<?= bloge_escape((string) $packageTab['key']) ?>"
                        <?= $isActivePackageTab ? '' : 'hidden' ?>
                        class="<?= $isActivePackageTab ? '' : 'hidden' ?>"
                    >
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <?php foreach (($packageTab['packages'] ?? []) as $package): ?>
                            <?php
                                $packageActionUrl = bloge_package_is_wordpress($package)
                                    ? bloge_url('download-package.php?slug=' . urlencode((string) $package['slug']))
                                    : bloge_url('Customize.php?slug=' . urlencode((string) $package['slug']));
                                $packageActionLabel = bloge_package_is_wordpress($package) ? 'Download' : 'Configure';
                            ?>
                            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden flex flex-col group hover:shadow-md transition-shadow">
                                <div class="h-40 overflow-hidden relative">
                                    <img alt="<?= bloge_escape((string) $package['name']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="<?= bloge_escape((string) $package['image']) ?>" />
                                    <div class="absolute top-3 left-3 px-2 py-1 bg-white/90 backdrop-blur rounded text-[10px] font-black text-blue-900 uppercase shadow-sm">
                                        <?= bloge_escape((string) $package['category']) ?>
                                    </div>
                                    <div class="absolute top-3 right-3 px-2 py-1 bg-black/70 rounded text-[10px] font-bold text-white uppercase shadow-sm">
                                        <?= bloge_escape(bloge_package_type_label((string) ($package['template_type'] ?? 'blogger'))) ?>
                                    </div>
                                </div>
                                <div class="p-5 flex-1 flex flex-col">
                                    <h5 class="font-bold text-blue-900 text-base"><?= bloge_escape((string) $package['name']) ?></h5>
                                    <div class="flex items-center gap-1 my-1.5">
                                        <?php 
                                        $avgRating = (float)($package['rating'] ?? 5.0);
                                        $userRating = bloge_get_user_rating((int)($user['id'] ?? 0), (string)$package['slug']);
                                        for($i=1; $i<=5; $i++): 
                                            $isFilled = $i <= round($avgRating);
                                        ?>
                                            <?= bloge_icon('star', 'w-3.5 h-3.5 ' . ($isFilled ? 'text-amber-400 fill-current' : 'text-slate-200')) ?>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-2 line-clamp-2"><?= bloge_escape((string) $package['summary']) ?></p>
                                    
                                    <!-- Hidden Rating Hook for Auto-Modal -->
                                    <div 
                                        class="hidden" 
                                        data-auto-rating-source 
                                        data-slug="<?= bloge_escape((string)$package['slug']) ?>"
                                        data-name="<?= bloge_escape((string)$package['name']) ?>"
                                        data-rating="<?= $userRating ?>"
                                        data-is-unrated="<?= $userRating > 0 ? 'false' : 'true' ?>"
                                        data-image="<?= bloge_escape((string)$package['image']) ?>"
                                    ></div>

                                    <div class="mt-auto pt-5 flex items-center gap-2">
                                        <a href="<?= bloge_url('details.php?slug=' . urlencode((string) $package['slug'])) ?>" class="flex-1 py-2 text-center text-[11px] font-bold text-blue-700 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">Details</a>
                                        <a href="<?= bloge_escape($packageActionUrl) ?>" class="flex-1 py-2 text-[11px] font-bold text-white bg-blue-900 rounded-lg hover:bg-blue-800 transition-colors flex items-center justify-center gap-1">
                                            <?= bloge_icon('edit', 'text-[14px] w-5 h-5 inline-block') ?> <?= bloge_escape($packageActionLabel) ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="bg-white p-12 rounded-xl border border-slate-100 text-center shadow-sm">
                    <div class="mb-4 text-slate-300">
                        <?= bloge_icon('packages', 'w-16 h-16 mx-auto') ?>
                    </div>
                    <h4 class="text-lg font-bold text-blue-900 mb-2">No Packages Unlocked</h4>
                    <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">You haven't purchased or unlocked any Blogger or WordPress templates yet. Browse our professional collection to get started.</p>
                    <a href="<?= bloge_url('index') ?>" class="inline-flex items-center gap-2 px-6 py-3 bg-blue-900 text-white font-bold rounded-xl hover:bg-blue-800 transition-all">
                        <?= bloge_icon('search', 'w-5 h-5') ?>
                        Browse Marketplace
                    </a>
                </div>
                <?php endif; ?>

            </section>

            <section class="grid grid-cols-1 md:grid-cols-2 gap-8 items-stretch hidden" id="support" data-account-panel="support" hidden>
                <div class="bg-gradient-to-br from-blue-900 to-indigo-950 p-8 rounded-xl shadow-xl text-white relative overflow-hidden">
                    <div class="absolute -right-12 -bottom-12 opacity-10">
                        <?= bloge_icon('help', 'text-[200px] w-5 h-5 inline-block opacity-20') ?>
                    </div>
                    <h4 class="text-xl font-bold mb-2">Purchase Confirmation</h4>
                    <p class="text-blue-200 text-sm mb-8 leading-relaxed">Your workspace is active and your purchased assets are ready. For renewals, custom packs, or billing questions, contact us directly on WhatsApp.</p>
                    <div class="flex flex-col gap-4 relative z-10">
                        <a href="https://wa.me/<?= bloge_escape(bloge_whatsapp_number_for_link()) ?>" class="w-full py-4 bg-[#25D366] text-white font-black rounded-xl flex items-center justify-center gap-3 hover:scale-[1.02] transition-transform shadow-lg shadow-green-500/20">
                            <?= bloge_icon('whatsapp', 'w-6 h-6 fill-current') ?>
                            CONTACT VIA WHATSAPP
                        </a>
                        <p class="text-[10px] text-center font-bold tracking-widest text-blue-400">AVAILABLE 24/7 FOR PRIORITY SUPPORT</p>
                    </div>
                </div>
                <div class="bg-white p-8 rounded-xl shadow-sm border border-slate-100 flex flex-col">
                    <h4 class="text-lg font-bold text-blue-900 mb-6">Need dedicated help?</h4>
                    <div class="space-y-4 flex-1">
                        <div class="flex items-start gap-4">
                            <div class="p-2 bg-blue-50 text-blue-600 rounded-lg">
                                <?= bloge_icon('notebook', 'w-5 h-5 inline-block') ?>
                            </div>
                            <div>
                                <h5 class="text-sm font-bold text-on-surface">API Documentation</h5>
                                <p class="text-xs text-slate-500 mt-1">Read our comprehensive guides and integration best practices.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <div class="p-2 bg-blue-50 text-blue-600 rounded-lg">
                                <?= bloge_icon('chat-dots', 'w-5 h-5 inline-block') ?>
                            </div>
                            <div>
                                <h5 class="text-sm font-bold text-on-surface">Direct Assistance</h5>
                                <p class="text-xs text-slate-500 mt-1">Get help with setup, domain linking, API provisioning, and package delivery.</p>
                            </div>
                        </div>
                    </div>
                    <a href="https://wa.me/<?= bloge_escape(bloge_whatsapp_number_for_link()) ?>" class="mt-8 w-full py-3 border border-slate-200 text-blue-900 font-bold rounded-xl hover:bg-slate-50 transition-colors text-center block">Open Support Ticket</a>
                </div>
            </section>
        </div>

    </main>

    <!-- Package Rating Modal (Global Root) -->
    <div id="package-rating-modal" class="fixed inset-0 z-[200] flex items-center justify-center p-4 opacity-0 pointer-events-none transition-all duration-150">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" data-close-rating-modal></div>
        <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-md overflow-hidden transform scale-95 transition-transform duration-150 border border-slate-100">
            <div class="p-8 text-center">
                <div class="w-24 h-24 mx-auto mb-6 rounded-2xl overflow-hidden ring-4 ring-slate-50 shadow-lg">
                    <img id="rating-modal-image" src="" class="w-full h-full object-cover" alt="Package">
                </div>
                <h4 class="text-xl font-black text-blue-900 mb-2" id="rating-modal-title">Rate Package</h4>
                <p class="text-sm text-slate-500 mb-8">How would you describe your experience with this design? Your feedback helps us improve.</p>
                
                <form method="POST">
                    <input type="hidden" name="action" value="save_package_rating">
                    <input type="hidden" name="package_slug" id="rating-modal-slug">
                    <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>">
                    <input type="hidden" name="rating" id="rating-modal-input" value="0">
                    
                    <div class="flex items-center justify-center gap-2 mb-10" id="rating-modal-stars">
                        <?php for($i=1; $i<=5; $i++): ?>
                        <button type="button" class="rating-modal-star group transition-all duration-150 text-slate-200 hover:scale-125" data-value="<?= $i ?>">
                            <?= bloge_icon('star', 'w-10 h-10 fill-current') ?>
                        </button>
                        <?php endfor; ?>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <button type="button" class="py-4 text-sm font-bold text-slate-500 bg-slate-100 rounded-2xl hover:bg-slate-200 transition-colors" data-close-rating-modal>Cancel</button>
                        <button type="submit" class="py-4 text-sm font-bold text-white bg-blue-900 rounded-2xl hover:bg-blue-800 shadow-lg shadow-blue-900/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-center flex items-center justify-center">Submit Rating</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="dashboard-checkout-modal" class="fixed inset-0 z-[320] bg-black/60 backdrop-blur-sm hidden flex-col items-center justify-center transition-all duration-500 p-4">
        <div class="dashboard-checkout-modal__content w-full max-w-lg bg-white rounded-3xl overflow-hidden shadow-2xl transform translate-y-10 opacity-0 transition-all duration-500 scale-100 flex flex-col max-h-[92vh]">
            <div class="bg-primary p-6 text-white flex justify-between items-center shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center">
                        <?= bloge_icon('cart', 'w-6 h-6') ?>
                    </div>
                    <div>
                        <h3 class="font-bold text-lg leading-none">Renew API Plan</h3>
                        <p class="text-white/60 text-xs mt-1">Encrypted & professional checkout</p>
                    </div>
                </div>
                <button type="button" id="dashboard-checkout-close-btn" class="w-10 h-10 bg-white/10 hover:bg-white/20 rounded-full flex items-center justify-center transition-all">
                    <?= bloge_icon('cancel-close', 'w-5 h-5') ?>
                </button>
            </div>

            <div class="p-8 space-y-8 overflow-y-auto flex-1">
                <div class="space-y-6">
                    <h4 class="text-slate-400 uppercase tracking-widest text-[10px] font-bold">Renewal Details</h4>
                    <div class="flex items-start gap-4 p-4 bg-slate-50 rounded-2xl border border-slate-100">
                        <div class="w-16 h-16 bg-primary/10 rounded-xl flex items-center justify-center text-primary shrink-0">
                            <?= bloge_icon('key', 'w-8 h-8') ?>
                        </div>
                        <div class="flex-1">
                            <div id="dashboard-modal-plan-name" class="text-primary font-bold leading-tight">API Plan</div>
                            <div class="text-slate-500 text-xs mt-1" id="dashboard-modal-plan-caption">Renew your current subscription window</div>
                            <div class="mt-2 text-primary font-black text-lg" id="dashboard-modal-plan-price">$0</div>
                        </div>
                    </div>
                </div>

                <div class="space-y-3 pt-4 border-t border-slate-100">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Renewal Fee</span>
                        <span class="text-primary font-semibold" id="dashboard-modal-plan-price-summary">$0</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Processing & Setup</span>
                        <span class="text-emerald-500 font-bold">FREE</span>
                    </div>
                    <div class="pt-3 border-t-2 border-dashed border-slate-100 flex justify-between items-center">
                        <span class="text-primary font-bold">Total Due</span>
                        <span class="text-primary font-black text-2xl" id="dashboard-modal-plan-total">$0</span>
                    </div>
                </div>

                <div id="dashboard-payment-status" class="hidden"></div>

                <div id="dashboard-paypal-buttons-wrapper" class="pt-2">
                    <div id="dashboard-paypal-button-container"></div>
                    <p class="text-center text-[10px] text-slate-400 mt-4 leading-relaxed">
                        Your subscription will renew for the selected API plan and remain manageable from your dashboard.
                    </p>
                </div>

                <div id="dashboard-free-activation-wrapper" class="pt-2 hidden">
                    <button type="button" id="dashboard-activate-free-btn" class="w-full py-5 bg-primary text-white rounded-2xl font-black text-lg hover:bg-primary/90 transition-all flex justify-center items-center gap-3 shadow-xl shadow-primary/10">
                        <?= bloge_icon('check', 'w-6 h-6') ?>
                        Renew Free Plan
                    </button>
                    <p class="text-center text-[10px] text-slate-400 mt-4 leading-relaxed">
                        Extend your free API access instantly without leaving the dashboard.
                    </p>
                </div>
            </div>
        </div>
    </div>
    <!-- Create API Modal -->
    <div id="create-api-modal" class="fixed inset-0 z-[330] bg-black/60 backdrop-blur-sm hidden flex-col items-center justify-center transition-all duration-500 p-4">
        <div class="modal-content w-full max-w-md bg-white rounded-3xl overflow-hidden shadow-2xl transform translate-y-10 opacity-0 transition-all duration-500 scale-100 flex flex-col">
            <div class="bg-primary p-6 text-white flex justify-between items-center shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center">
                        <?= bloge_icon('plus', 'w-6 h-6') ?>
                    </div>
                    <div>
                        <h3 class="font-bold text-lg leading-none">Create New API Key</h3>
                        <p class="text-white/60 text-xs mt-1">Configure your new integration</p>
                    </div>
                </div>
                <button type="button" id="close-create-api-btn" class="w-10 h-10 bg-white/10 hover:bg-white/20 rounded-full flex items-center justify-center transition-all">
                    <?= bloge_icon('cancel-close', 'w-5 h-5') ?>
                </button>
            </div>

            <div class="p-8">
                <form id="create-api-modal-form" method="post">
                    <input type="hidden" name="csrf_token" value="<?= bloge_escape(bloge_csrf_token()) ?>" />
                    <input type="hidden" name="action" value="save_api_entry" />
                    <input type="hidden" name="api_package_slug" id="create-api-modal-slug" value="" />
                    
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-bold text-blue-900 mb-2">API Key Name</label>
                            <input 
                                type="text" 
                                name="api_label"
                                class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all"
                                placeholder="e.g. My Domain App"
                                required
                            />
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-blue-900 mb-2">Linked Website URL</label>
                            <input 
                                type="url" 
                                name="origin"
                                id="create-api-modal-origin"
                                class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all"
                                placeholder="https://example.com"
                                required
                            />
                            <p class="text-xs text-slate-500 mt-2 font-medium">This URL must match where you will be using the API.</p>
                        </div>
                    </div>
                    
                    <div class="mt-8 pt-6 border-t border-slate-100 flex justify-end gap-3">
                        <button type="button" id="cancel-create-api-btn" class="px-5 py-2.5 text-sm font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">Cancel</button>
                        <button type="submit" class="px-6 py-2.5 text-sm font-bold text-white bg-blue-900 hover:bg-blue-800 shadow-lg shadow-blue-900/20 rounded-xl transition-all">Create Key</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
    <script src="assets/js/globe.gl.min.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/globe.gl.min.js') ?>"></script>
    <script src="https://www.paypal.com/sdk/js?client-id=<?= bloge_paypal_setting('client_id') ?>&currency=USD"></script>
    <script>
    (function () {
        const ratingModal = document.getElementById('package-rating-modal');
        const ratingModalStars = Array.from(document.querySelectorAll('.rating-modal-star'));
        const ratingModalInput = document.getElementById('rating-modal-input');
        const ratingModalSlug = document.getElementById('rating-modal-slug');
        const ratingModalTitle = document.getElementById('rating-modal-title');
        const ratingModalImage = document.getElementById('rating-modal-image');

        const updateRatingModalStars = function (val) {
            if (ratingModalInput) ratingModalInput.value = val;
            ratingModalStars.forEach(function (star) {
                const starVal = parseInt(star.getAttribute('data-value') || '0');
                if (starVal <= val) {
                    star.classList.remove('text-slate-200');
                    star.classList.add('text-amber-400');
                } else {
                    star.classList.add('text-slate-200');
                    star.classList.remove('text-amber-400');
                }
            });
        };

        const openRatingModal = function (slug, name, rating, image) {
            if (!ratingModal) return;
            if (ratingModalSlug) ratingModalSlug.value = slug;
            if (ratingModalTitle) ratingModalTitle.textContent = 'Rate ' + name;
            if (ratingModalImage) ratingModalImage.src = image;
            
            updateRatingModalStars(parseInt(rating) || 0);

            ratingModal.classList.remove('opacity-0', 'pointer-events-none');
            const inner = ratingModal.querySelector('.relative.bg-white');
            if (inner) inner.classList.remove('scale-95');
        };

        const closeRatingModal = function () {
            if (!ratingModal) return;
            ratingModal.classList.add('opacity-0', 'pointer-events-none');
            const inner = ratingModal.querySelector('.relative.bg-white');
            if (inner) inner.classList.add('scale-95');
        };

        document.querySelectorAll('[data-open-rating-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openRatingModal(
                    btn.getAttribute('data-slug'),
                    btn.getAttribute('data-name'),
                    btn.getAttribute('data-rating'),
                    btn.getAttribute('data-image')
                );
            });
        });

        document.querySelectorAll('[data-close-rating-modal]').forEach(function (btn) {
            btn.addEventListener('click', closeRatingModal);
        });

        ratingModalStars.forEach(function (star) {
            star.addEventListener('click', function () {
                updateRatingModalStars(parseInt(this.getAttribute('data-value') || '0'));
            });
        });

        const showDashboardToast = function (message, isSuccess = true) {
            let capsule = document.getElementById('toast-capsule');
            if (!capsule) {
                const container = document.createElement('div');
                container.innerHTML = `
                    <div id="toast-capsule" class="fixed bottom-6 ${document.documentElement.dir === 'rtl' ? 'left-6' : 'right-6'} z-[9999] max-w-sm w-full bg-white/40 dark:bg-slate-800/40 backdrop-blur-xl rounded-full shadow-[0_8px_30px_rgb(0,0,0,0.08)] dark:shadow-none border border-white/60 dark:border-white/10 p-2 pr-4 flex items-center gap-3 transition-[transform,opacity] duration-500 ease-out translate-y-[150%] opacity-0 hover:bg-white/50 dark:hover:bg-slate-800/50">
                        <div id="toast-icon-bg" class="w-10 h-10 rounded-full flex items-center justify-center shrink-0">
                            <span id="toast-icon"></span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p id="toast-text" class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate"></p>
                        </div>
                        <button type="button" onclick="const t = document.getElementById('toast-capsule'); if(t) { t.classList.remove('translate-y-0', 'opacity-100'); t.classList.add('translate-y-[150%]', 'opacity-0'); }" class="p-1.5 rounded-full hover:bg-slate-100/50 dark:hover:bg-slate-700/50 text-slate-400 dark:text-slate-500 transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                `;
                document.body.appendChild(container.firstElementChild);
                capsule = document.getElementById('toast-capsule');
            }

            const iconBg = document.getElementById('toast-icon-bg');
            const icon = document.getElementById('toast-icon');
            const text = document.getElementById('toast-text');

            text.textContent = (window.BLOGE_I18N_API && typeof window.BLOGE_I18N_API.translateText === 'function')
                ? window.BLOGE_I18N_API.translateText(message)
                : message;
            
            if (isSuccess) {
                iconBg.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-emerald-400/20 text-emerald-600 dark:text-emerald-400';
                icon.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
            } else {
                iconBg.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-rose-400/20 text-rose-600 dark:text-rose-400';
                icon.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>';
            }

            capsule.classList.remove('translate-y-[150%]', 'opacity-0');
            capsule.classList.add('translate-y-0', 'opacity-100');

            setTimeout(() => {
                capsule.classList.remove('translate-y-0', 'opacity-100');
                capsule.classList.add('translate-y-[150%]', 'opacity-0');
            }, 3500);
        };

        const collectManagedFormData = function (form) {
            const formData = new FormData();
            const controls = [];
            const seen = new Set();

            const registerControl = function (control) {
                if (!control || !control.name || control.disabled || seen.has(control)) return;
                seen.add(control);
                controls.push(control);
            };

            form.querySelectorAll('[name]').forEach(registerControl);

            if (form.id) {
                document.querySelectorAll(`[form="${form.id}"][name]`).forEach(registerControl);
            }

            controls.forEach(function (control) {
                const tagName = (control.tagName || '').toUpperCase();
                const type = (control.type || '').toLowerCase();

                if ((type === 'checkbox' || type === 'radio') && !control.checked) {
                    return;
                }

                if (tagName === 'SELECT' && control.multiple) {
                    Array.from(control.options).forEach(function (option) {
                        if (option.selected) {
                            formData.append(control.name, option.value);
                        }
                    });
                    return;
                }

                formData.append(control.name, control.value);
            });

            return formData;
        };

        const syncLeagueScopeInput = function (form) {
            if (!form) return;
            const scopeInput = form.querySelector('[data-restrict-league-scope]');
            if (!scopeInput) return;

            const toggles = form.id
                ? Array.from(document.querySelectorAll(`[form="${form.id}"][data-item-toggle]`))
                : [];

            if (!toggles.length) {
                scopeInput.value = '0';
                return;
            }

            const checkedCount = toggles.filter(toggle => toggle.checked).length;
            scopeInput.value = checkedCount < toggles.length ? '1' : '0';
        };

        const submitManagedForm = function (form) {
            if (!form || form.dataset.submitting === '1') return;

            const actionInput = form.querySelector('input[name="action"]');
            if (actionInput && actionInput.value === 'save_api_entry') {
                syncLeagueScopeInput(form);
                const formData = collectManagedFormData(form);

                form.dataset.submitting = '1';

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    form.dataset.submitting = '0';
                    if (data.success) {
                        showDashboardToast(data.message || 'Saved successfully');
                    } else {
                        showDashboardToast(data.message || 'Failed to save changes.', false);
                    }
                })
                .catch(err => {
                    form.dataset.submitting = '0';
                    console.error('AJAX error:', err);
                    showDashboardToast('Network error while saving.', false);
                });
                return;
            }

            form.dataset.submitting = '1';
            if (typeof form.requestSubmit === 'function') form.requestSubmit();
            else form.submit();
        };

        const updateLeagueCount = function () {
            const countEl = document.getElementById('league-active-count');
            if (!countEl) return;
            const toggles = document.querySelectorAll('[data-item-toggle]');
            const checked = Array.from(toggles).filter(t => t.checked).length;
            countEl.textContent = `${checked}/${toggles.length}`;
        };

        document.querySelectorAll('[data-item-toggle]').forEach(function (toggle) {
            const item = toggle.closest('label');
            const formId = toggle.getAttribute('form');
            const form = formId ? document.getElementById(formId) : null;
            if (!item) return;

            const bgEl = item.querySelector('.relative.inline-flex');
            const dotEl = item.querySelector('.relative.inline-flex span');

            const syncState = function () {
                if(toggle.checked) {
                    if(bgEl) { bgEl.classList.remove('bg-slate-200'); bgEl.classList.add('bg-emerald-500'); }
                    if(dotEl) { dotEl.classList.remove('translate-x-1'); dotEl.classList.add('translate-x-4'); }
                } else {
                    if(bgEl) { bgEl.classList.add('bg-slate-200'); bgEl.classList.remove('bg-emerald-500'); }
                    if(dotEl) { dotEl.classList.add('translate-x-1'); dotEl.classList.remove('translate-x-4'); }
                }
            };

            syncState();
            syncLeagueScopeInput(form);
            toggle.addEventListener('change', function () {
                syncState();
                updateLeagueCount();
                syncLeagueScopeInput(form);
                submitManagedForm(form);
            });
        });

        document.querySelectorAll('[data-api-label-input]').forEach(function (input) {
            const formId = input.getAttribute('form');
            const form = formId ? document.getElementById(formId) : null;
            let initialValue = input.value;

            input.addEventListener('change', function () {
                if (input.value === initialValue) return;
                initialValue = input.value;
                submitManagedForm(form);
            });

            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    input.blur();
                }
            });
        });

        document.querySelectorAll('[data-copy-text]').forEach(function (button) {
            button.addEventListener('click', async function () {
                const text = button.getAttribute('data-copy-text') || '';
                if (!text) return;
                
                try {
                    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                        await navigator.clipboard.writeText(text);
                    } else {
                        const temp = document.createElement('textarea');
                        temp.value = text;
                        temp.setAttribute('readonly', '');
                        temp.style.position = 'absolute';
                        temp.style.left = '-9999px';
                        document.body.appendChild(temp);
                        temp.select();
                        document.execCommand('copy');
                        document.body.removeChild(temp);
                    }
                    
                    const origHtml = button.innerHTML;
                    button.innerHTML = '<span class="text-xs font-bold text-emerald-500">Done</span>';
                    window.setTimeout(function () {
                        button.innerHTML = origHtml;
                    }, 1200);
                } catch (error) {
                    console.error('Failed to copy API key:', error);
                }
            });
        });

        const accountTabLinks = Array.from(document.querySelectorAll('[data-account-tab]'));
        const accountPanels = Array.from(document.querySelectorAll('[data-account-panel]'));
        const activeAccountTabClass = 'flex items-center gap-3 px-4 py-3 bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-300 rounded-lg font-medium duration-200 ease-in-out';
        const inactiveAccountTabClass = 'flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-300 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-lg duration-200 ease-in-out';
        const defaultAccountTab = 'overview';
        const availableAccountPanels = new Set(
            accountPanels
                .map(function (panel) { return panel.getAttribute('data-account-panel') || ''; })
                .filter(Boolean)
        );

        const normalizeAccountTab = function (rawHash) {
            const nextTab = String(rawHash || '').replace(/^#/, '').trim();
            if (!nextTab || !availableAccountPanels.has(nextTab)) {
                return defaultAccountTab;
            }

            return nextTab;
        };

        const activateAccountTab = function (rawHash, updateHash) {
            const nextTab = normalizeAccountTab(rawHash);

            accountTabLinks.forEach(function (link) {
                const isActive = (link.getAttribute('data-account-tab') || '') === nextTab;
                link.className = isActive ? activeAccountTabClass : inactiveAccountTabClass;
                link.setAttribute('aria-current', isActive ? 'page' : 'false');
            });

            accountPanels.forEach(function (panel) {
                const isActive = (panel.getAttribute('data-account-panel') || '') === nextTab;
                panel.hidden = !isActive;
                panel.classList.toggle('hidden', !isActive);
            });

            // Handle "ALL PLANS" option visibility — only show in Overview tab
            const allPlanOption = document.querySelector('[data-api-plan-option][data-value="all"]');
            if (allPlanOption) {
                if (nextTab !== 'overview') {
                    allPlanOption.style.display = 'none';
                    // If 'all' is currently selected, switch to the first real plan
                    if (allPlanOption.classList.contains('bloge-selected')) {
                        const firstRealPlan = document.querySelector('[data-api-plan-option]:not([data-value="all"])');
                        if (firstRealPlan) {
                            const selectedSlug = firstRealPlan.getAttribute('data-value') || '';
                            // Update selection state and label
                            allPlanOption.classList.remove('bloge-selected');
                            firstRealPlan.classList.add('bloge-selected');
                            const control = firstRealPlan.closest('.bloge-language-switcher-control');
                            if (control) {
                                const label = control.querySelector('.bloge-language-switcher-label');
                                if (label) label.textContent = firstRealPlan.textContent.trim();
                            }
                            // Also toggle plan content visibility — show only selected plan
                            document.querySelectorAll('[data-api-plan-content]').forEach(function (content) {
                                if (content.getAttribute('data-api-plan-content') === selectedSlug) {
                                    content.classList.remove('hidden');
                                    content.removeAttribute('hidden');
                                } else {
                                    content.classList.add('hidden');
                                    content.setAttribute('hidden', '');
                                }
                            });
                        }
                    }
                } else {
                    allPlanOption.style.display = '';
                }
            }

            if (updateHash) {
                const nextHash = '#' + nextTab;
                if (window.location.hash !== nextHash) {
                    if (window.history && typeof window.history.replaceState === 'function') {
                        window.history.replaceState(null, '', window.location.pathname + window.location.search + nextHash);
                    } else {
                        window.location.hash = nextHash;
                    }
                }
            }

            window.dispatchEvent(new CustomEvent('account-panel-change', {
                detail: { panelKey: nextTab }
            }));

            if (nextTab === 'packages') {
                const unratedBtn = document.querySelector('[data-auto-rating-source][data-is-unrated="true"]');
                if (unratedBtn) {
                    openRatingModal(
                        unratedBtn.getAttribute('data-slug') || '',
                        unratedBtn.getAttribute('data-name') || '',
                        unratedBtn.getAttribute('data-rating') || '0',
                        unratedBtn.getAttribute('data-image') || ''
                    );
                }
            }
            window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
        };

        accountTabLinks.forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                activateAccountTab(link.getAttribute('href') || ('#' + defaultAccountTab), true);
            });
        });

        window.addEventListener('hashchange', function () {
            activateAccountTab(window.location.hash, false);
        });

        activateAccountTab(window.location.hash, false);

        const packageTabButtons = Array.from(document.querySelectorAll('[data-package-tab]'));
        const packageTabPanels = Array.from(document.querySelectorAll('[data-package-panel]'));
        const activePackageTabClass = 'bg-blue-900 text-white border-blue-900 shadow-sm shadow-blue-900/10 inline-flex items-center gap-3 rounded-full border px-4 py-2.5 text-sm font-bold transition-colors';
        const inactivePackageTabClass = 'bg-white text-slate-500 border-slate-200 hover:text-blue-700 hover:border-blue-200 hover:bg-blue-50/60 inline-flex items-center gap-3 rounded-full border px-4 py-2.5 text-sm font-bold transition-colors';
        const activePackageTabCountClass = 'bg-white/15 text-white rounded-full px-2.5 py-1 text-[11px] font-extrabold leading-none transition-colors';
        const inactivePackageTabCountClass = 'bg-slate-100 text-slate-500 rounded-full px-2.5 py-1 text-[11px] font-extrabold leading-none transition-colors';

        const setActivePackageTab = function (tabKey) {
            if (!tabKey) {
                return;
            }

            packageTabButtons.forEach(function (button) {
                const isActive = button.getAttribute('data-package-tab') === tabKey;
                button.className = isActive ? activePackageTabClass : inactivePackageTabClass;
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
                button.tabIndex = isActive ? 0 : -1;

            });

            packageTabPanels.forEach(function (panel) {
                const isActive = panel.getAttribute('data-package-panel') === tabKey;
                panel.hidden = !isActive;
                panel.classList.toggle('hidden', !isActive);
            });
        };

        packageTabButtons.forEach(function (button, index) {
            button.addEventListener('click', function () {
                setActivePackageTab(button.getAttribute('data-package-tab') || '');
            });

            if (index === 0) {
                setActivePackageTab(button.getAttribute('data-package-tab') || '');
            }
        });

    })();

    (function () {
        const planAnalytics = <?= $planAnalyticsJson ?>;
        const topChartDom = document.getElementById('accountApiTopCountriesChart');
        const historyChartDom = document.getElementById('accountApiHistoryChart');
        const globeDom = document.getElementById('accountGlobeCanvas');
        const globeLoader = document.getElementById('accountGlobeLoader');
        const geoLegend = document.getElementById('accountGeoLegend');
        const topBadge = document.getElementById('accountTop5TotalBadge');
        const historyBadge = document.getElementById('accountHistoryRangeBadge');
        const historyButtons = Array.from(document.querySelectorAll('[data-history-range]'));
        const chartCard = document.querySelector('.account-api-chart-card');
        const globeCard = document.querySelector('.account-api-globe-card');
        const globeBody = document.querySelector('.account-api-globe-body');
        if (!window.echarts || !topChartDom) return;

        const analyticsLookup = planAnalytics && typeof planAnalytics === 'object' ? planAnalytics : {};
        const historyLabels = {
            '7d': 'Week',
            '1m': 'Month',
            '1y': 'Year'
        };
        const historyRanges = ['7d', '1m', '1y'];
        let currentRangeIndex = 0;
        let currentPlanSlug = 'all';

        const normalizeAnalyticsPayload = function (rawAnalytics) {
            const payload = rawAnalytics && typeof rawAnalytics === 'object' ? rawAnalytics : {};
            const safeCountries = Array.isArray(payload.countries) ? payload.countries : [];
            const safeTimeline = Array.isArray(payload.timeline) ? payload.timeline : [];
            const safeHistory = payload.history && typeof payload.history === 'object' ? payload.history : {};
            const safeSummary = payload.summary && typeof payload.summary === 'object' ? payload.summary : {};

            return {
                countries: safeCountries,
                timeline: safeTimeline,
                history: {
                    '7d': Array.isArray(safeHistory['7d']) ? safeHistory['7d'] : [],
                    '1m': Array.isArray(safeHistory['1m']) ? safeHistory['1m'] : [],
                    '1y': Array.isArray(safeHistory['1y']) ? safeHistory['1y'] : []
                },
                summary: {
                    total_requests: Number(safeSummary.total_requests || 0),
                    requests_24h: Number(safeSummary.requests_24h || 0),
                    unique_visitors_24h: Number(safeSummary.unique_visitors_24h || 0)
                }
            };
        };

        const getAnalyticsForSlug = function (rawSlug) {
            const targetSlug = typeof rawSlug === 'string' && Object.prototype.hasOwnProperty.call(analyticsLookup, rawSlug)
                ? rawSlug
                : 'all';
            return normalizeAnalyticsPayload(analyticsLookup[targetSlug] || analyticsLookup.all || {});
        };

        const buildCountryStatsMap = function (countryRows) {
            return new Map(
                (Array.isArray(countryRows) ? countryRows : []).map(function (item) {
                    return [String(item.country_code || '').toUpperCase(), Number(item.count || 0)];
                })
            );
        };

        const topChart = echarts.init(topChartDom);
        let historyChart = null;
        if (historyChartDom) {
            historyChart = echarts.init(historyChartDom);
        }

        const renderTopChart = function (analytics) {
            const chartSeries = analytics.timeline.length ? analytics.timeline : [{ label: '--', requests: 0, bucket: '' }];
            const requestData = chartSeries.map((item) => Number(item.requests || 0));
            const labelInterval = chartSeries.length > 18 ? 3 : (chartSeries.length > 10 ? 1 : 0);

            if (topBadge) {
                topBadge.textContent = '24h: ' + Number(analytics.summary.requests_24h || 0).toLocaleString();
            }

            topChart.setOption({
                tooltip: {
                    trigger: 'axis',
                    axisPointer: {
                        type: 'line',
                        lineStyle: { color: 'rgba(37,99,235,0.18)' }
                    },
                    backgroundColor: 'rgba(15, 23, 42, 0.94)',
                    borderWidth: 0,
                    textStyle: { color: '#ffffff' },
                    formatter: function (params) {
                        const first = Array.isArray(params) && params.length ? params[0] : null;
                        if (!first) {
                            return '';
                        }

                        const label = String(first.axisValue || '--');
                        const requestsValue = Number(first.data || 0).toLocaleString();
                        return '<strong>' + label + '</strong><br/>Requests: ' + requestsValue;
                    }
                },
                legend: { show: false },
                grid: { left: 12, right: 12, top: 28, bottom: 26, containLabel: true },
                xAxis: {
                    type: 'category',
                    boundaryGap: false,
                    axisTick: { show: false },
                    axisLine: { lineStyle: { color: 'rgba(148,163,184,0.2)' } },
                    axisLabel: {
                        color: '#94a3b8',
                        fontSize: 11,
                        fontWeight: 700,
                        interval: labelInterval
                    },
                    data: chartSeries.map((item) => String(item.label || '--'))
                },
                yAxis: {
                    type: 'value',
                    minInterval: 1,
                    axisLabel: { color: '#64748b' },
                    splitLine: { lineStyle: { color: 'rgba(100,116,139,0.10)' } }
                },
                series: [{
                    type: 'line',
                    smooth: true,
                    showSymbol: false,
                    symbol: 'circle',
                    symbolSize: 7,
                    z: 10,
                    lineStyle: {
                        width: 3,
                        color: '#632ce5'
                    },
                    itemStyle: {
                        color: '#632ce5',
                        borderColor: '#ffffff',
                        borderWidth: 2
                    },
                    data: requestData,
                    areaStyle: {
                        color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                            { offset: 0, color: 'rgba(99,44,229,0.34)' },
                            { offset: 0.55, color: 'rgba(99,44,229,0.12)' },
                            { offset: 1, color: 'rgba(99,44,229,0.02)' }
                        ])
                    },
                    emphasis: {
                        focus: 'series'
                    }
                }]
            }, true);
        };

        const renderHistoryChart = function (rangeKey, analytics) {
            if (!historyChart) {
                return;
            }

            const selectedRange = Object.prototype.hasOwnProperty.call(analytics.history, rangeKey) ? rangeKey : '7d';
            const dataset = analytics.history[selectedRange].length
                ? analytics.history[selectedRange]
                : [{ label: '--', requests: 0, bucket: '' }];
            const values = dataset.map((item) => Number(item.requests || 0));
            const labels = dataset.map((item) => String(item.label || '--'));
            const total = values.reduce((sum, value) => sum + value, 0);
            const axisInterval = labels.length > 18 ? 3 : (labels.length > 10 ? 1 : 0);

            if (historyBadge) {
                historyBadge.textContent = historyLabels[selectedRange] + ': ' + total.toLocaleString();
            }

            historyButtons.forEach(function (button) {
                const isActive = button.getAttribute('data-history-range') === selectedRange;
                button.classList.toggle('is-active', isActive);
            });

            historyChart.setOption({
                tooltip: {
                    trigger: 'axis',
                    axisPointer: {
                        type: 'line',
                        lineStyle: { color: 'rgba(99,44,229,0.16)' }
                    },
                    backgroundColor: 'rgba(15, 23, 42, 0.94)',
                    borderWidth: 0,
                    textStyle: { color: '#ffffff' },
                    formatter: function (params) {
                        const first = Array.isArray(params) && params.length ? params[0] : null;
                        if (!first) {
                            return '';
                        }

                        return '<strong>' + String(first.axisValue || '--') + '</strong><br/>Requests: ' + Number(first.data || 0).toLocaleString();
                    }
                },
                grid: { left: 16, right: 16, top: 24, bottom: 26, containLabel: true },
                xAxis: {
                    type: 'category',
                    boundaryGap: false,
                    axisTick: { show: false },
                    axisLine: { lineStyle: { color: 'rgba(148,163,184,0.18)' } },
                    axisLabel: {
                        color: '#94a3b8',
                        fontSize: 11,
                        fontWeight: 700,
                        interval: axisInterval
                    },
                    data: labels
                },
                yAxis: {
                    type: 'value',
                    minInterval: 1,
                    axisLabel: { color: '#64748b' },
                    splitLine: { lineStyle: { color: 'rgba(100,116,139,0.10)' } }
                },
                series: [{
                    type: 'line',
                    smooth: true,
                    showSymbol: false,
                    symbol: 'circle',
                    symbolSize: 6,
                    lineStyle: {
                        width: 3,
                        color: '#632ce5'
                    },
                    itemStyle: {
                        color: '#632ce5',
                        borderColor: '#ffffff',
                        borderWidth: 2
                    },
                    data: values,
                    areaStyle: {
                        color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                            { offset: 0, color: 'rgba(99,44,229,0.32)' },
                            { offset: 0.55, color: 'rgba(99,44,229,0.11)' },
                            { offset: 1, color: 'rgba(99,44,229,0.02)' }
                        ])
                    },
                    emphasis: {
                        focus: 'series'
                    }
                }]
            }, true);
        };

        const updateGeoLegend = function (analytics) {
            if (!geoLegend) {
                return;
            }

            const topFive = analytics.countries.slice(0, 5).filter(function (item) {
                return Number(item.count || 0) > 0;
            });
            if (topFive.length) {
                geoLegend.innerHTML = topFive.map(function (item) {
                    return '<span class="account-geo-legend__item"><span class="account-geo-legend__dot"></span>' +
                        String(item.country_code || '--') + ': <strong>' + Number(item.count || 0).toLocaleString() + '</strong></span>';
                }).join('');
            } else {
                geoLegend.textContent = '';
            }
        };

        const syncAnalyticsHeights = function () {
            if (!chartCard || !globeCard || !globeBody) {
                return;
            }

            if (window.innerWidth < 1024) {
                globeCard.style.height = '';
                globeBody.style.height = '';
                return;
            }

            const targetHeight = chartCard.offsetHeight;
            if (!targetHeight || targetHeight < 10) {
                return;
            }

            globeCard.style.height = targetHeight + 'px';
            const globeHeader = globeCard.firstElementChild ? globeCard.firstElementChild.offsetHeight : 0;
            const bodyHeight = Math.max(300, targetHeight - globeHeader);
            globeBody.style.height = bodyHeight + 'px';
            if (window.fitGlobe) window.fitGlobe();
        };

        const resizeCallbacks = [
            function () { topChart.resize(); },
            function () { if (historyChart) { historyChart.resize(); } },
            syncAnalyticsHeights
        ];

        let accountGeoJson = null;
        let accountGlobe = null;

        const applyCountryStatsToGlobe = function (globe, analytics) {
            if (!globe || !accountGeoJson || !Array.isArray(accountGeoJson.features)) {
                return;
            }

            const statsByCode = buildCountryStatsMap(analytics.countries);
            globe
                .hexPolygonsData(accountGeoJson.features)
                .hexPolygonResolution(3)
                .hexPolygonMargin(0.15)
                .hexPolygonColor(function (feature) {
                    const countryCode = String(feature?.properties?.ISO_A2 || '').toUpperCase();
                    return statsByCode.has(countryCode) && Number(statsByCode.get(countryCode) || 0) > 0 ? '#632ce5' : '#ffffff';
                })
                .hexPolygonLabel(function (feature) {
                    const countryCode = String(feature?.properties?.ISO_A2 || '').toUpperCase();
                    const count = Number(statsByCode.get(countryCode) || 0);
                    const name = String(feature?.properties?.NAME || countryCode || 'Unknown');
                    return `<div style="background: rgba(255,255,255,0.95); padding: 12px; border-radius: 8px; border: 1px solid #632ce5; color: #1e293b; font-family: 'Outfit', sans-serif; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);"><b style="color: #632ce5;">${name}</b><br><span style="font-weight: 600;">Requests: ${count.toLocaleString()}</span></div>`;
                });
        };

        const applyPlanAnalytics = function (targetSlug) {
            currentPlanSlug = typeof targetSlug === 'string' && Object.prototype.hasOwnProperty.call(analyticsLookup, targetSlug)
                ? targetSlug
                : 'all';
            const analytics = getAnalyticsForSlug(currentPlanSlug);
            renderTopChart(analytics);
            renderHistoryChart(historyRanges[currentRangeIndex], analytics);
            updateGeoLegend(analytics);
            if (accountGlobe) {
                applyCountryStatsToGlobe(accountGlobe, analytics);
            }
        };

        if (historyChart) {
            const updateHistoryRange = function (indexOffset) {
                currentRangeIndex = (currentRangeIndex + indexOffset + historyRanges.length) % historyRanges.length;
                applyPlanAnalytics(currentPlanSlug);
            };

            const prevBtn = document.getElementById('historyRangePrev');
            const nextBtn = document.getElementById('historyRangeNext');

            if (prevBtn) {
                prevBtn.addEventListener('click', function () {
                    updateHistoryRange(-1);
                });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', function () {
                    updateHistoryRange(1);
                });
            }
        }

        window.addEventListener('account-panel-change', function (event) {
            if (!event.detail || event.detail.panelKey !== 'overview') {
                return;
            }

            window.setTimeout(function () {
                resizeCallbacks.forEach(function (callback) {
                    callback();
                });
            }, 80);
        });

        if (globeDom) {
            const initGlobe = async function () {
                if (!window.Globe) {
                    if (globeLoader) {
                        globeLoader.style.display = 'none';
                    }
                    return;
                }

                try {
                    const globe = window.Globe()(globeDom);
                    globe
                        .backgroundColor('rgba(255, 255, 255, 0)')
                        .showAtmosphere(true)
                        .atmosphereColor('#a0b0b8')
                        .atmosphereAltitude(0.12);

                    setTimeout(() => {
                        const mat = globe.globeMaterial();
                        if (mat) {
                            mat.color.set('#728c99'); // Oceanic Blue-Grey (matches image)
                            mat.emissive.set('#2c3e50'); // Midnight depth
                            mat.emissiveIntensity = 0.5;
                            mat.transparent = true;
                            mat.opacity = 0.6;
                        }
                    }, 50);

                    globe.pointOfView({ lat: 16, lng: 8, altitude: 2.0 });
                    globe.controls().autoRotate = true;
                    globe.controls().autoRotateSpeed = 2.5; // Increased speed
                    globe.controls().enableZoom = false;
                    globe.controls().enablePan = false;

                    accountGlobe = globe;

                    setTimeout(() => {
                        const scene = globe.scene();
                        scene.children.forEach(obj => {
                            if (obj.type === 'AmbientLight') {
                                obj.intensity = 3.5; // Brighter ambient for dots
                            }
                            if (obj.type === 'DirectionalLight') {
                                obj.intensity = 2.5;
                                obj.position.set(1, 1, 1);
                            }
                        });
                    }, 100);

                    const fitGlobe = function () {
                        const width = globeDom.clientWidth;
                        const height = globeDom.clientHeight;
                        if (width > 10 && height > 10) {
                            globe.width(width);
                            globe.height(height);
                        }
                    };

                    window.fitGlobe = fitGlobe;

                    let dataLoaded = false;
                    let timePassed = false;

                    const checkReady = function () {
                        if (!dataLoaded || !timePassed) {
                            return;
                        }
                        fitGlobe();
                        globeDom.style.opacity = '1';
                        if (globeLoader) {
                            globeLoader.style.opacity = '0';
                            setTimeout(function () {
                                globeLoader.style.display = 'none';
                            }, 300);
                        }
                    };

                    fitGlobe();
                    setTimeout(fitGlobe, 100);
                    setTimeout(fitGlobe, 300);
                    setTimeout(fitGlobe, 700);
                    setTimeout(function () {
                        timePassed = true;
                        checkReady();
                    }, 250);

                    if (!accountGeoJson) {
                        const response = await fetch('assets/js/world.geojson', { cache: 'force-cache' });
                        if (!response.ok) {
                            throw new Error('GeoJSON fetch failed with status ' + response.status);
                        }
                        accountGeoJson = await response.json();
                    }

                    applyCountryStatsToGlobe(globe, getAnalyticsForSlug(currentPlanSlug));
                    globe.pointOfView({ lat: 16, lng: 8, altitude: 2.0 }, 500);
                    dataLoaded = true;
                    checkReady();

                    resizeCallbacks.push(fitGlobe);
                    new ResizeObserver(fitGlobe).observe(globeDom);
                    if (chartCard) {
                        new ResizeObserver(syncAnalyticsHeights).observe(chartCard);
                    }
                } catch (error) {
                    console.error('Globe initialization failed:', error);
                    if (globeLoader) {
                        globeLoader.style.display = 'none';
                    }
                    globeDom.style.opacity = '1';
                }
            };

            initGlobe();
        } else if (globeLoader) {
            globeLoader.style.display = 'none';
        }

        applyPlanAnalytics('all');
        syncAnalyticsHeights();

        window.addEventListener('account-plan-change', function (event) {
            const targetSlug = event.detail && typeof event.detail.planSlug === 'string'
                ? event.detail.planSlug
                : 'all';
            applyPlanAnalytics(targetSlug);
            window.setTimeout(function () {
                resizeCallbacks.forEach(function (callback) {
                    callback();
                });
            }, 40);
        });

        window.addEventListener('resize', function () {
            resizeCallbacks.forEach(function (callback) { callback(); });
        });

        // League Search Filter
        const leagueSearchInput = document.getElementById('league-search-input');
        const loadMoreBtn = document.getElementById('load-more-leagues');
        let currentLeagueOffset = 15;
        const leaguePageSize = 15;

        if (leagueSearchInput) {
            leagueSearchInput.addEventListener('input', function(e) {
                const query = e.target.value.toLowerCase().trim();
                const items = document.querySelectorAll('[data-league-item]');
                const emptyState = document.getElementById('league-empty-state');
                const loadMoreContainer = document.getElementById('load-more-container');
                const grid = document.getElementById('league-grid');
                let visibleCount = 0;

                items.forEach(function(item) {
                    const name = (item.getAttribute('data-league-name') || '').toLowerCase();
                    const country = (item.getAttribute('data-league-country') || '').toLowerCase();
                    const isMatch = name.includes(query) || country.includes(query);
                    
                    if (query !== '') {
                        // If searching, show all matches regardless of offset
                        if (isMatch) {
                            item.classList.remove('hidden');
                            visibleCount++;
                        } else {
                            item.classList.add('hidden');
                        }
                    } else {
                        // If empty query, restore pagination state
                        const index = parseInt(item.getAttribute('data-league-index') || '0');
                        if (index < currentLeagueOffset) {
                            item.classList.remove('hidden');
                            visibleCount++;
                        } else {
                            item.classList.add('hidden');
                        }
                    }
                });

                if (loadMoreContainer) {
                    loadMoreContainer.style.display = (query !== '' || currentLeagueOffset >= items.length) ? 'none' : 'flex';
                }

                if (emptyState) {
                    emptyState.classList.toggle('hidden', visibleCount > 0);
                    if (grid) grid.classList.toggle('hidden', visibleCount === 0);
                }
            });
        }

        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', function() {
                const text = document.getElementById('load-more-text');
                const spinner = document.getElementById('load-more-spinner');
                const arrow = document.getElementById('load-more-arrow');
                const items = document.querySelectorAll('[data-league-item]');
                
                if (text) text.style.display = 'none';
                if (arrow) arrow.style.display = 'none';
                if (spinner) spinner.classList.remove('hidden');
                
                setTimeout(() => {
                    let newlyShown = 0;
                    for (let i = currentLeagueOffset; i < currentLeagueOffset + leaguePageSize; i++) {
                        const item = document.querySelector(`[data-league-item][data-league-index="${i}"]`);
                        if (item) {
                            item.classList.remove('hidden');
                            newlyShown++;
                        }
                    }
                    
                    currentLeagueOffset += leaguePageSize;
                    
                    if (text) text.style.display = 'inline';
                    if (arrow) arrow.style.display = 'inline';
                    if (spinner) spinner.classList.add('hidden');
                    
                    const loadMoreContainer = document.getElementById('load-more-container');
                    if (currentLeagueOffset >= items.length) {
                        if (loadMoreContainer) loadMoreContainer.style.display = 'none';
                    } else {
                        const countLabel = loadMoreContainer ? loadMoreContainer.querySelector('p') : null;
                        if (countLabel) {
                            const rawMsg = `Showing ${Math.min(currentLeagueOffset, items.length)} of ${items.length} leagues`;
                            countLabel.textContent = (window.BLOGE_I18N_API && typeof window.BLOGE_I18N_API.translateText === 'function')
                                ? window.BLOGE_I18N_API.translateText(rawMsg)
                                : rawMsg;
                        }
                    }
                }, 600);
            });
        }
    })();

    // Mobile Sidebar Toggle
    document.addEventListener('DOMContentLoaded', () => {
        const sidebar = document.getElementById('app-sidebar');
        const overlay = document.getElementById('mobile-sidebar-overlay');
        const openBtn = document.getElementById('mobile-menu-btn');
        const closeBtn = document.getElementById('sidebar-close-btn');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('opacity-0', 'pointer-events-none');
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('opacity-0', 'pointer-events-none');
        }

        if (openBtn) openBtn.addEventListener('click', openSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (overlay) overlay.addEventListener('click', closeSidebar);
    });

    window.overviewMetricsJson = <?= $overviewMetricsJson ?>;

    // API Plan Header Switching
    document.addEventListener('DOMContentLoaded', () => {
        const options = document.querySelectorAll('[data-api-plan-option]');
        const contents = document.querySelectorAll('[data-api-plan-content]');

        const switchPlan = (targetSlug, optionElement) => {
            // Update dropdown label if optionElement is provided
            if (optionElement) {
                const control = optionElement.closest('.bloge-language-switcher-control');
                if (control) {
                    const label = control.querySelector('.bloge-language-switcher-label');
                    if (label) label.textContent = optionElement.textContent.trim();
                }
            }

            // Update option styles
            options.forEach(opt => {
                if (opt.getAttribute('data-value') === targetSlug) {
                    opt.classList.add('bloge-selected');
                } else {
                    opt.classList.remove('bloge-selected');
                }
            });

            // Toggle content visibility
            contents.forEach(content => {
                if (targetSlug === 'all' || content.getAttribute('data-api-plan-content') === targetSlug) {
                    content.classList.remove('hidden');
                    content.removeAttribute('hidden');
                } else {
                    content.classList.add('hidden');
                    content.setAttribute('hidden', '');
                }
            });

            // Update Overview Metrics
            if (typeof window.overviewMetricsJson !== 'undefined') {
                const planMetrics = window.overviewMetricsJson[targetSlug];
                if (planMetrics) {
                    const formatMetricValue = (value) => Number(value || 0).toLocaleString();
                    const requestsTitleEl = document.getElementById('overviewMetricRequestsTitle');
                    const requests24hEl = document.getElementById('overviewMetricRequests24h');
                    const requestsLabelEl = document.getElementById('overviewMetricRequestsLabel');
                    const activeKeysEl = document.getElementById('overviewMetricActiveKeys');
                    const activeKeysLabelEl = document.getElementById('overviewMetricActiveKeysLabel');
                    const visitors24hEl = document.getElementById('overviewMetricVisitors24h');
                    const visitorsLabelEl = document.getElementById('overviewMetricVisitorsLabel');
                    const showRequests24h = targetSlug === 'all';
                    if (requestsTitleEl) {
                        requestsTitleEl.textContent = showRequests24h ? 'API Requests 24h' : 'Total API Requests';
                    }
                    if (requests24hEl) {
                        requests24hEl.textContent = showRequests24h
                            ? formatMetricValue(planMetrics.requests24h)
                            : formatMetricValue(planMetrics.totalRequests);
                    }
                    if (requestsLabelEl) {
                        requestsLabelEl.textContent = showRequests24h
                            ? formatMetricValue(planMetrics.totalRequests) + ' total requests'
                            : 'All-time usage for selected plan';
                    }
                    if (activeKeysEl) {
                        activeKeysEl.textContent = formatMetricValue(planMetrics.activeKeys);
                    }
                    if (activeKeysLabelEl) {
                        if (targetSlug === 'all') {
                            activeKeysLabelEl.textContent = 'Across all active plans';
                        } else {
                            activeKeysLabelEl.textContent = 'For selected plan';
                        }
                    }
                    if (visitors24hEl) {
                        visitors24hEl.textContent = formatMetricValue(planMetrics.uniqueVisitors24h);
                    }
                    if (visitorsLabelEl) {
                        if (targetSlug === 'all') {
                            visitorsLabelEl.textContent = 'Verified traffic across all active plans';
                        } else {
                            visitorsLabelEl.textContent = 'Verified traffic for selected plan';
                        }
                    }
                }
            }
            
            // Re-fit globe if visible
            window.dispatchEvent(new CustomEvent('account-plan-change', {
                detail: { planSlug: targetSlug }
            }));
            if (window.fitGlobe) window.fitGlobe();
        };

        options.forEach(option => {
            option.addEventListener('click', () => {
                const targetSlug = option.getAttribute('data-value');
                switchPlan(targetSlug, option);
            });
        });
    });
    </script>

    <?php if (is_array($dashboardRenewalPrompt)): ?>
    <?php
        $renewPromptExpired = !empty($dashboardRenewalPrompt['is_expired']);
        $renewPromptTitle = $renewPromptExpired
            ? 'Renew your API plan to restore access'
            : 'Renew your API plan before it expires';
        $renewPromptBody = $renewPromptExpired
            ? $dashboardRenewalPrompt['plan_name'] . ' expired on ' . $dashboardRenewalPrompt['expires_label'] . '. Renew now to keep your linked domains and API keys working without interruption.'
            : $dashboardRenewalPrompt['plan_name'] . ' expires on ' . $dashboardRenewalPrompt['expires_label'] . ' (' . $dashboardRenewalPrompt['remaining_label'] . '). Renew now to avoid any interruption in your API service.';
        
        $renewModalIcon = $renewPromptExpired ? 'danger-triangle' : 'clock';
        $renewModalIconClass = $renewPromptExpired ? 'bg-rose-50 text-rose-500' : 'bg-amber-50 text-amber-500';
        $renewModalBadge = $renewPromptExpired ? 'Expired' : 'Expiring Soon';
        $renewModalBadgeClass = $renewPromptExpired ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700';
    ?>
    <!-- Renewal Notice Modal -->
    <div id="renewal-notice-modal" class="fixed inset-0 z-[300] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="document.getElementById('renewal-notice-modal').remove()"></div>
        <div class="relative bg-white rounded-[2.5rem] shadow-2xl w-full max-w-md overflow-hidden transform border border-slate-100">
            <div class="p-8 text-center">
                <div class="w-24 h-24 mx-auto mb-6 rounded-3xl flex items-center justify-center ring-8 ring-slate-50 shadow-sm <?= $renewModalIconClass ?>">
                    <?= bloge_icon($renewModalIcon, 'w-12 h-12') ?>
                </div>

                <span class="inline-flex items-center justify-center px-4 py-1 rounded-full text-[10px] font-black uppercase tracking-widest mb-4 <?= $renewModalBadgeClass ?>">
                    <?= $renewModalBadge ?>
                </span>
                
                <h4 class="text-2xl font-black text-blue-900 mb-3 leading-tight">
                    <?= bloge_escape($renewPromptTitle) ?>
                </h4>
                
                <p class="text-sm text-slate-500 mb-8 leading-relaxed">
                    <?= bloge_escape($renewPromptBody) ?>
                </p>

                <?php if ((int) ($dashboardRenewalPrompt['additional_count'] ?? 0) > 0): ?>
                <div class="mb-8 p-3 bg-slate-50 rounded-2xl border border-slate-100">
                    <p class="text-[11px] font-bold text-slate-500 uppercase tracking-tight">
                        +<?= (int) $dashboardRenewalPrompt['additional_count'] ?> more plan<?= ((int) $dashboardRenewalPrompt['additional_count']) === 1 ? '' : 's' ?> also need attention
                    </p>
                </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-2 gap-4">
                    <button type="button" class="py-4 text-sm font-bold text-slate-500 bg-slate-100 rounded-2xl hover:bg-slate-200 transition-colors" onclick="document.getElementById('renewal-notice-modal').remove()">Later</button>
                    <a href="<?= bloge_escape((string) ($dashboardRenewalPrompt['renew_url'] ?? bloge_url('index#api'))) ?>" data-renew-plan-slug="<?= bloge_escape((string) ($dashboardRenewalPrompt['plan_slug'] ?? '')) ?>" class="py-4 text-sm font-bold text-white bg-blue-900 rounded-2xl hover:bg-blue-800 shadow-lg shadow-blue-900/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-center flex items-center justify-center">Renew Now</a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <script>
    (function () {
        const checkoutModal = document.getElementById('dashboard-checkout-modal');
        if (!checkoutModal) {
            return;
        }

        const modalContent = checkoutModal.querySelector('.dashboard-checkout-modal__content');
        const closeBtn = document.getElementById('dashboard-checkout-close-btn');
        const planNameEl = document.getElementById('dashboard-modal-plan-name');
        const planCaptionEl = document.getElementById('dashboard-modal-plan-caption');
        const planPriceEl = document.getElementById('dashboard-modal-plan-price');
        const planPriceSummaryEl = document.getElementById('dashboard-modal-plan-price-summary');
        const planTotalEl = document.getElementById('dashboard-modal-plan-total');
        const statusEl = document.getElementById('dashboard-payment-status');
        const paypalContainer = document.getElementById('dashboard-paypal-button-container');
        const paypalWrapper = document.getElementById('dashboard-paypal-buttons-wrapper');
        const freeWrapper = document.getElementById('dashboard-free-activation-wrapper');
        const freeBtn = document.getElementById('dashboard-activate-free-btn');
        const planCatalog = <?= json_encode(array_values(array_filter($apiCatalog, 'is_array')), $accountJsonFlags) ?>;

        let currentPlan = null;

        const formatPrice = function (rawPrice) {
            const numericPrice = Number.parseFloat(rawPrice);
            if (!Number.isFinite(numericPrice)) {
                return '$0';
            }

            return '$' + (Number.isInteger(numericPrice) ? numericPrice.toFixed(0) : numericPrice.toFixed(2));
        };

        const showStatus = function (variant, message) {
            statusEl.classList.remove('hidden');

            const variantClassMap = {
                success: 'p-4 bg-emerald-50 text-emerald-700 rounded-xl text-center font-bold',
                error: 'p-4 bg-red-50 text-red-700 rounded-xl text-center font-bold',
                loading: 'p-4 bg-blue-50 text-blue-700 rounded-xl text-center font-bold animate-pulse',
            };

            statusEl.className = variantClassMap[variant] || variantClassMap.error;
            statusEl.textContent = message;
        };

        const resetStatus = function () {
            statusEl.className = 'hidden';
            statusEl.innerHTML = '';
        };

        const closeModal = function () {
            modalContent.classList.add('translate-y-10', 'opacity-0');
            setTimeout(function () {
                checkoutModal.classList.add('hidden');
                checkoutModal.classList.remove('flex');
            }, 300);
        };

        const handleCaptureSuccess = function (details) {
            if (details && details.success) {
                const successMessage = details.message && String(details.message).trim()
                    ? String(details.message).trim()
                    : 'Plan renewed successfully. Redirecting...';
                showStatus('success', successMessage);
                setTimeout(function () {
                    window.location.href = 'dashboard#api-activity';
                }, 1400);
                return;
            }

            showStatus('error', 'Error: ' + ((details && details.error) ? details.error : 'Unknown error.'));
            freeBtn.disabled = false;
            freeBtn.classList.remove('opacity-50');
        };

        const renderPaypalButtons = function () {
            paypalContainer.innerHTML = '';

            if (!window.paypal || typeof window.paypal.Buttons !== 'function') {
                showStatus('error', 'Payment gateway is currently unavailable. Please try again.');
                return;
            }

            window.paypal.Buttons({
                createOrder: function (data, actions) {
                    return actions.order.create({
                        purchase_units: [{
                            amount: {
                                value: String(Number.parseFloat(currentPlan.price || '0') || 0),
                                currency_code: 'USD'
                            },
                            description: currentPlan.name + ' Renewal'
                        }]
                    });
                },
                onApprove: function (data) {
                    showStatus('loading', 'Processing renewal...');

                    return fetch('api/capture-paypal-order.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            orderID: data.orderID,
                            packageSlug: currentPlan.slug,
                            packageType: 'api'
                        })
                    }).then(function (res) {
                        return res.json();
                    }).then(handleCaptureSuccess).catch(function () {
                        showStatus('error', 'Network error while finalizing the renewal.');
                    });
                },
                onError: function () {
                    showStatus('error', 'An error occurred with PayPal. Please try again.');
                }
            }).render('#dashboard-paypal-button-container');
        };

        const openRenewCheckoutModal = function (plan) {
            currentPlan = plan;
            const displayPrice = formatPrice(plan.price);
            const isFree = Number.parseFloat(plan.price || '0') === 0;

            planNameEl.textContent = plan.name || 'API Plan';
            planCaptionEl.textContent = isFree
                ? 'Renew your free API access instantly'
                : 'Securely renew your current API subscription';
            planPriceEl.textContent = displayPrice;
            planPriceSummaryEl.textContent = displayPrice;
            planTotalEl.textContent = displayPrice;

            freeBtn.disabled = false;
            freeBtn.classList.remove('opacity-50');
            resetStatus();

            if (isFree) {
                paypalWrapper.classList.add('hidden');
                freeWrapper.classList.remove('hidden');
            } else {
                freeWrapper.classList.add('hidden');
                paypalWrapper.classList.remove('hidden');
                renderPaypalButtons();
            }

            const renewalPromptModal = document.getElementById('renewal-notice-modal');
            if (renewalPromptModal) {
                renewalPromptModal.remove();
            }

            checkoutModal.classList.remove('hidden');
            checkoutModal.classList.add('flex');
            setTimeout(function () {
                modalContent.classList.remove('translate-y-10', 'opacity-0');
            }, 10);
        };

        freeBtn.addEventListener('click', function () {
            if (!currentPlan) {
                return;
            }

            freeBtn.disabled = true;
            freeBtn.classList.add('opacity-50');
            showStatus('loading', 'Renewing free plan...');

            fetch('api/capture-paypal-order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    orderID: '',
                    packageSlug: currentPlan.slug,
                    packageType: 'api'
                })
            }).then(function (res) {
                return res.json();
            }).then(handleCaptureSuccess).catch(function () {
                showStatus('error', 'Network error. Please try again.');
                freeBtn.disabled = false;
                freeBtn.classList.remove('opacity-50');
            });
        });

        closeBtn.addEventListener('click', closeModal);
        checkoutModal.addEventListener('click', function (event) {
            if (event.target === checkoutModal) {
                closeModal();
            }
        });

        document.querySelectorAll('[data-renew-plan-slug]').forEach(function (trigger) {
            trigger.addEventListener('click', function (event) {
                const planSlug = String(trigger.getAttribute('data-renew-plan-slug') || '').trim();
                if (planSlug === '') {
                    return;
                }

                const matchedPlan = planCatalog.find(function (plan) {
                    return String(plan.slug || '').trim() === planSlug;
                });
                if (!matchedPlan) {
                    return;
                }

                event.preventDefault();
                openRenewCheckoutModal(matchedPlan);
            });
        });

        // Create API Modal Logic
        window.openCreateApiModal = function(slug, origin) {
            const modal = document.getElementById('create-api-modal');
            const slugInput = document.getElementById('create-api-modal-slug');
            const originInput = document.getElementById('create-api-modal-origin');
            
            slugInput.value = slug;
            if (origin && origin.trim() !== '') {
                originInput.value = origin;
            } else {
                originInput.value = '';
            }
            
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                modal.querySelector('.modal-content').classList.remove('translate-y-10', 'opacity-0');
            }, 10);
        };

        const createApiModal = document.getElementById('create-api-modal');
        const closeCreateApiBtn = document.getElementById('close-create-api-btn');
        const cancelCreateApiBtn = document.getElementById('cancel-create-api-btn');
        
        const closeCreateApiModal = () => {
             createApiModal.querySelector('.modal-content').classList.add('translate-y-10', 'opacity-0');
             setTimeout(() => {
                 createApiModal.classList.add('hidden');
                 createApiModal.classList.remove('flex');
             }, 300);
        };
        
        if (closeCreateApiBtn) closeCreateApiBtn.addEventListener('click', closeCreateApiModal);
        if (cancelCreateApiBtn) cancelCreateApiBtn.addEventListener('click', closeCreateApiModal);
        if (createApiModal) {
            createApiModal.addEventListener('click', (e) => {
                if (e.target === createApiModal) closeCreateApiModal();
            });
        }
    })();
    </script>
</body>
</html>
