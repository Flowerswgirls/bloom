<?php
/**
 * "My account" layout, part 2: closes what _account_nav.php opened.
 * Owner: Aruuke (M4). Included right before the shared footer.
 */

// Opened directly: show nothing.
if (!function_exists('require_login')) {
    http_response_code(404);
    exit;
}
?>
    </div><!-- .account-main -->
</div><!-- .account-layout -->
