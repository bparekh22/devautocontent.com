<?php
define('WP_DEBUG', true);
define('WP_DEBUG_DISPLAY', false);
define('WP_DEBUG_LOG', true);



/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://wordpress.org/documentation/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'devac_wp' );

/** Database username */
define( 'DB_USER', 'devac_wp' );

/** Database password */
define( 'DB_PASSWORD', 'Cadence@77' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define('DB_CHARSET', 'utf8mb4');

/** The database collate type. Don't change this if in doubt. */
define('DB_COLLATE', '');

define('FS_METHOD', 'direct');


/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         't*pxNm=Lsb<)gmwVUoxR!9|/mO M*fD%st!E#p&*k%9@bIs>6!uRgc=x8994c`Z*' );
define( 'SECURE_AUTH_KEY',  '<,d1etV|exv60!NplY%;5LaD6zuYgze3z~P9p{s&q=6sNGj.x=r0&d}Z%rY1MO2>' );
define( 'LOGGED_IN_KEY',    '6EX}~o>!1`.6__XY[0?<rSf^[*M*m9nN~}z:&D6qj?1;tEB_+Fy*jK%M[P>MdVX-' );
define( 'NONCE_KEY',        '2!l=p8jSf?_`#L&xnoK$|Zx^5?^0;c&`AgN3^`E`*`v`vQ2Z#)*H$4^v6sV0~b7j' );
define( 'AUTH_SALT',        '*SdZ[g@+Wf:l80I7rLe4`GX~>A?L/h<H_Ve/x1;)$^2@*(AxFOy8paDpkJlt,|gS' );
define( 'SECURE_AUTH_SALT', 'hAX*.S1QeB(Q1%^dl)WawC 4?|)>T&iYAG4A Ub#uZ7FUFO_UftD*$cUmW)g^pA3' );
define( 'LOGGED_IN_SALT',   'o%`v;|jL26%`JvC20{nEjR{Xo>-$6wo(z#_o<~*xsp ]YhK:C;<6 J]<_pm`d7Aw' );
define( 'NONCE_SALT',       '/of,.f:NARrBLjJ,8GRqBz1Q`7nR8|2`_KfLLPRyKP/Bv>.4&Xw/^LKeCTu F-9W' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'ac_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/documentation/article/debugging-in-wordpress/
 */
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', true);

//	define( 'WP_DEBUG', true );			// Enable WP_DEBUG mode
//	define( 'WP_DEBUG_LOG', true );		// Enable Debug logging to the /wp-content/debug.log file


/* Add any custom values between this line and the "stop editing" line. */

function write_log($log) {
    if (is_array($log) || is_object($log)) {
        error_log(print_r($log, true));
    } else {
        error_log($log);
    }
}

/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
