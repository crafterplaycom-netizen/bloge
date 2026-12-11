<?php
require_once __DIR__ . '/includes/config.php';

bloge_logout_user();
bloge_set_flash('success', 'You have been logged out.');
bloge_redirect_to_path('login.php');
