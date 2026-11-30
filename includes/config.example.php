<?php
/**
 * Copy this file to includes/config.php and put YOUR OWN values in it.
 * includes/config.php is ignored by Git, never commit it.
 *
 * XAMPP default MySQL login:   user "root", empty password
 * Laragon default MySQL login: user "root", empty password
 */
return [
    'db_host'    => 'localhost',
    'db_name'    => 'bloom',
    'db_user'    => 'root',
    'db_pass'    => '',
    'db_charset' => 'utf8mb4',

    // URL path of the project on your local server, without a trailing slash.
    // http://localhost/bloom/  ->  '/bloom'
    'base_url'   => '/bloom',

    // true: show PHP errors on the page (development).
    // false: show a friendly error page and write details to the error log.
    // Set it to false before the demo.
    'debug'      => true,
];
