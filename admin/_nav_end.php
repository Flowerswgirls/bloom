<?php
/**
 * Admin layout, part 2: closes what _nav.php opened.
 * Owner: Aruuke (M4). Included right before the shared footer.
 */

// Opened directly: show nothing.
if (!function_exists('require_admin')) {
    http_response_code(404);
    exit;
}
?>
    </div><!-- .admin-main -->
</div><!-- .admin-layout -->
