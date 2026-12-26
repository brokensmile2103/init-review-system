<?php
/**
 * Replies to criteria reviews (2.0.7).
 *
 * - One level under the review. Replies never change the scores.
 * - Settings → Review replies: every member (default), only the site team and the author of the
 *   post, or off. Replying always needs an account.
 * - A list of reviews costs two small indexed queries (totals and first replies), none at all on
 *   sites without replies or when an object cache already has them.
 *
 * @package InitReviewSystem
 * @since 2.0.7
 */

defined( 'ABSPATH' ) || exit;

define( 'INIT_PLUGIN_SUITE_RS_REPLIES_PREVIEW', 2 ); // Replies shown under a review before "Show more".
define( 'INIT_PLUGIN_SUITE_RS_REPLIES_PER_PAGE', 20 );

// ==========================
// Table
// ==========================

/**
 * Table name.
 *
 * @since 2.0.7
 *
 * @return string
 */
function init_plugin_suite_review_system_replies_table() {
	global $wpdb;
	return $wpdb->prefix . 'init_review_replies';
}

/**
 * Create / update the table {$prefix}init_review_replies, then check that it is really there.
 *
 * @since 2.0.7
 *
 * @return bool
 */
function init_plugin_suite_review_system_create_replies_table() {
	global $wpdb;
	$table_name      = init_plugin_suite_review_system_replies_table();
	$charset_collate = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        review_id BIGINT UNSIGNED NOT NULL,
        post_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        content TEXT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'approved',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        edited_at DATETIME DEFAULT NULL,
        PRIMARY KEY  (id),
        KEY review_status (review_id, status, id),
        KEY user_id (user_id, id),
        KEY status_id (status, id)
    ) $charset_collate;";

	dbDelta( $sql );
	$error = $wpdb->last_error;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) ) !== $table_name ) {
		update_option( 'irs_replies_table', 'error: ' . $error, true );
		return false;
	}

	update_option( 'irs_replies_table', '1', true );
	return true;
}

add_action( 'admin_init', 'init_plugin_suite_review_system_maybe_create_replies_table', 20 );

/**
 * Create the table on the first visit to wp-admin. This does not depend on the saved DB version:
 * that number can already be current while the table is missing, for example when the server was
 * still running cached code during the update.
 *
 * @since 2.0.7
 *
 * @return void
 */
function init_plugin_suite_review_system_maybe_create_replies_table() {
	if ( init_plugin_suite_review_system_replies_ready() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! init_plugin_suite_review_system_create_replies_table() && ! wp_doing_ajax() ) {
		add_action( 'admin_notices', 'init_plugin_suite_review_system_replies_table_notice' );
	}
}

/**
 * Tell administrators why the table could not be created.
 *
 * @since 2.0.7
 *
 * @return void
 */
function init_plugin_suite_review_system_replies_table_notice() {
	$error = trim( substr( (string) get_option( 'irs_replies_table' ), 6 ) );
	echo '<div class="notice notice-error"><p>' . esc_html__( 'Init Review System could not create the database table for replies, so replies are hidden. Please check that the database user can create tables.', 'init-review-system' ) . '</p>';
	if ( '' !== $error ) {
		echo '<p><code>' . esc_html( $error ) . '</code></p>';
	}
	echo '</div>';
}

/**
 * Whether the table is ready. After an update it is created on the first visit to wp-admin;
 * until then replies stay hidden.
 *
 * @since 2.0.7
 *
 * @return bool
 */
function init_plugin_suite_review_system_replies_ready() {
	return '1' === (string) get_option( 'irs_replies_table' );
}

// ==========================
// Who can do what
// ==========================

/**
 * Who can reply: 'members', 'team' or 'off'.
 *
 * @since 2.0.7
 *
 * @return string
 */
function init_plugin_suite_review_system_reply_mode() {
	if ( ! init_plugin_suite_review_system_replies_ready() ) {
		return 'off';
	}

	$options = get_option( INIT_PLUGIN_SUITE_RS_OPTION, array() );
	$mode    = is_array( $options ) && isset( $options['reply_mode'] ) ? $options['reply_mode'] : 'members';

	/**
	 * Filters who can reply to reviews.
	 *
	 * @since 2.0.7
	 *
	 * @param string $mode 'members', 'team' or 'off'.
	 */
	$mode = (string) apply_filters( 'init_plugin_suite_review_system_reply_mode', $mode );

	return in_array( $mode, array( 'members', 'team', 'off' ), true ) ? $mode : 'members';
}

/**
 * Role of a member in the conversation: 'team' (can moderate comments), 'author' (author of the
 * post), 'reviewer' (wrote the review) or ''.
 *
 * @since 2.0.7
 *
 * @param int   $user_id User ID.
 * @param array $review  Review (needs post_id and user_id).
 * @return string
 */
function init_plugin_suite_review_system_reply_role( $user_id, $review ) {
	$user_id = (int) $user_id;
	$role    = '';

	if ( $user_id > 0 ) {
		$post = get_post( (int) ( $review['post_id'] ?? 0 ) );
		if ( $post && (int) $post->post_author === $user_id ) {
			$role = 'author';
		} elseif ( user_can( $user_id, 'moderate_comments' ) ) {
			$role = 'team';
		} elseif ( (int) ( $review['user_id'] ?? 0 ) === $user_id ) {
			$role = 'reviewer';
		}
	}

	/**
	 * Filters the role shown next to the name in a reply.
	 *
	 * @since 2.0.7
	 *
	 * @param string $role    'team', 'author', 'reviewer' or ''.
	 * @param int    $user_id User ID.
	 * @param array  $review  Review.
	 */
	return (string) apply_filters( 'init_plugin_suite_review_system_reply_role', $role, $user_id, $review );
}

/**
 * Label of a role.
 *
 * @since 2.0.7
 *
 * @param string $role Role.
 * @return string
 */
function init_plugin_suite_review_system_reply_role_label( $role ) {
	$labels = array(
		'team'     => __( 'Site team', 'init-review-system' ),
		'author'   => __( 'Author', 'init-review-system' ),
		'reviewer' => __( 'Reviewer', 'init-review-system' ),
	);
	return $labels[ $role ] ?? '';
}

/**
 * Whether a member can reply to a review.
 *
 * @since 2.0.7
 *
 * @param array $review  Review (needs post_id, user_id and status).
 * @param int   $user_id User ID (default: current user).
 * @return bool
 */
function init_plugin_suite_review_system_can_reply( $review, $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	$mode    = init_plugin_suite_review_system_reply_mode();
	$can     = false;

	if ( $user_id > 0 && 'off' !== $mode && 'approved' === ( $review['status'] ?? 'approved' ) ) {
		$can = 'members' === $mode || in_array( init_plugin_suite_review_system_reply_role( $user_id, $review ), array( 'team', 'author' ), true );
	}

	/**
	 * Filters whether a member can reply to a review.
	 *
	 * @since 2.0.7
	 *
	 * @param bool  $can     Can reply.
	 * @param array $review  Review.
	 * @param int   $user_id User ID.
	 */
	return $user_id > 0 && (bool) apply_filters( 'init_plugin_suite_review_system_can_reply', $can, $review, $user_id );
}

/**
 * Whether a member can edit a reply: only the person who wrote it.
 *
 * @since 2.0.7
 *
 * @param array $reply   Reply.
 * @param int   $user_id User ID (default: current user).
 * @return bool
 */
function init_plugin_suite_review_system_can_edit_reply( $reply, $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	return $user_id > 0 && (int) $reply['user_id'] === $user_id && 'off' !== init_plugin_suite_review_system_reply_mode();
}

/**
 * Whether a member can delete a reply: the person who wrote it, or a moderator.
 *
 * @since 2.0.7
 *
 * @param array $reply   Reply.
 * @param int   $user_id User ID (default: current user).
 * @return bool
 */
function init_plugin_suite_review_system_can_delete_reply( $reply, $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( $user_id <= 0 ) {
		return false;
	}
	return (int) $reply['user_id'] === $user_id || user_can( $user_id, 'moderate_comments' );
}

/**
 * Maximum length of a reply.
 *
 * @since 2.0.7
 *
 * @return int
 */
function init_plugin_suite_review_system_reply_max_length() {
	/**
	 * Filters the maximum length of a reply, in characters.
	 *
	 * @since 2.0.7
	 *
	 * @param int $length Length.
	 */
	return max( 1, (int) apply_filters( 'init_plugin_suite_review_system_reply_max_length', 1000 ) );
}

// ==========================
// Read
// ==========================

/**
 * One reply.
 *
 * @since 2.0.7
 *
 * @param int $reply_id Reply ID.
 * @return array|null
 */
function init_plugin_suite_review_system_get_reply( $reply_id ) {
	global $wpdb;
	if ( ! init_plugin_suite_review_system_replies_ready() ) {
		return null;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}init_review_replies WHERE id = %d", (int) $reply_id ), ARRAY_A );
	return $row ? $row : null;
}

/**
 * First replies and totals of many reviews.
 *
 * @since 2.0.7
 *
 * @param int[] $review_ids Review IDs.
 * @return array review_id => array( 'total' => int, 'items' => array[] )
 */
function init_plugin_suite_review_system_get_replies_preview( $review_ids ) {
	global $wpdb;

	$review_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $review_ids ) ) ) );
	$out        = array();
	$empty      = array(
		'total' => 0,
		'items' => array(),
	);

	if ( ! $review_ids || ! init_plugin_suite_review_system_replies_ready() || '1' !== get_option( 'irs_review_replies_used' ) ) {
		return $review_ids ? array_fill_keys( $review_ids, $empty ) : $out;
	}

	$keys = array();
	foreach ( $review_ids as $id ) {
		$keys[ $id ] = 'review_replies_' . $id;
	}
	$cached  = wp_cache_get_multiple( array_values( $keys ), 'init_review_system' );
	$missing = array();
	foreach ( $keys as $id => $key ) {
		if ( isset( $cached[ $key ] ) && is_array( $cached[ $key ] ) ) {
			$out[ $id ] = $cached[ $key ];
		} else {
			$out[ $id ] = $empty;
			$missing[]  = $id;
		}
	}
	if ( ! $missing ) {
		return $out;
	}

	$table = init_plugin_suite_review_system_replies_table();
	$in    = implode( ',', $missing ); // Integers from absint() above.

	// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only integers and the table name.
	$totals = $wpdb->get_results( "SELECT review_id, COUNT(*) AS total FROM {$table} WHERE review_id IN ({$in}) AND status = 'approved' GROUP BY review_id", ARRAY_A );

	$parts = array();
	foreach ( (array) $totals as $row ) {
		$id                  = (int) $row['review_id'];
		$out[ $id ]['total'] = (int) $row['total'];
		$parts[]             = "(SELECT * FROM {$table} WHERE review_id = {$id} AND status = 'approved' ORDER BY id ASC LIMIT " . (int) INIT_PLUGIN_SUITE_RS_REPLIES_PREVIEW . ')';
	}
	if ( $parts ) {
		foreach ( (array) $wpdb->get_results( implode( ' UNION ALL ', $parts ), ARRAY_A ) as $row ) {
			$out[ (int) $row['review_id'] ]['items'][] = $row;
		}
	}
	// phpcs:enable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter

	foreach ( $missing as $id ) {
		wp_cache_set( $keys[ $id ], $out[ $id ], 'init_review_system', DAY_IN_SECONDS );
	}
	return $out;
}

/**
 * Load the replies of a whole list of reviews, and the people who wrote them, before it is shown.
 *
 * @since 2.0.7
 *
 * @param array $reviews Reviews (arrays with an id).
 * @return void
 */
function init_plugin_suite_review_system_prime_replies( $reviews ) {
	if ( 'off' === init_plugin_suite_review_system_reply_mode() ) {
		return;
	}
	$users = array();
	foreach ( init_plugin_suite_review_system_get_replies_preview( wp_list_pluck( (array) $reviews, 'id' ) ) as $row ) {
		foreach ( $row['items'] as $reply ) {
			$users[] = (int) $reply['user_id'];
		}
	}
	$users = array_unique( array_filter( $users ) );
	if ( $users ) {
		cache_users( $users );
	}
}

/**
 * Replies of a review after a given one, oldest first.
 *
 * @since 2.0.7
 *
 * @param int $review_id Review ID.
 * @param int $after     Only replies newer than this ID.
 * @param int $per_page  Replies per page (max 50).
 * @return array array( 'items' => array[], 'has_more' => bool )
 */
function init_plugin_suite_review_system_get_replies( $review_id, $after = 0, $per_page = INIT_PLUGIN_SUITE_RS_REPLIES_PER_PAGE ) {
	global $wpdb;
	if ( ! init_plugin_suite_review_system_replies_ready() ) {
		return array(
			'items'    => array(),
			'has_more' => false,
		);
	}
	$per_page = min( 50, max( 1, (int) $per_page ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$rows = (array) $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}init_review_replies WHERE review_id = %d AND status = 'approved' AND id > %d ORDER BY id ASC LIMIT %d",
			(int) $review_id,
			(int) $after,
			$per_page + 1
		),
		ARRAY_A
	);
	$more = count( $rows ) > $per_page;
	$rows = array_slice( $rows, 0, $per_page );
	$ids  = array_unique( array_filter( array_map( 'intval', wp_list_pluck( $rows, 'user_id' ) ) ) );
	if ( $ids ) {
		cache_users( $ids );
	}
	return array(
		'items'    => $rows,
		'has_more' => $more,
	);
}

/**
 * Link to a reply. Opening it shows the reply even when it is behind "Show more".
 *
 * @since 2.0.7
 *
 * @param array $reply Reply.
 * @return string
 */
function init_plugin_suite_review_system_reply_url( $reply ) {
	return (string) get_permalink( (int) $reply['post_id'] ) . '#review-reply-' . (int) $reply['review_id'] . '-' . (int) $reply['id'];
}

/**
 * Forget the cached replies of a review.
 *
 * @since 2.0.7
 *
 * @param int $review_id Review ID.
 * @return void
 */
function init_plugin_suite_review_system_flush_replies( $review_id ) {
	wp_cache_delete( 'review_replies_' . absint( $review_id ), 'init_review_system' );
}

// ==========================
// Write
// ==========================

/**
 * Clean and check the text of a reply.
 *
 * @since 2.0.7
 *
 * @param string $content Text.
 * @return string|WP_Error
 */
function init_plugin_suite_review_system_prepare_reply( $content ) {
	$content = trim( sanitize_textarea_field( (string) $content ) );
	if ( '' === $content ) {
		return new WP_Error( 'empty_reply', __( 'Please write something first.', 'init-review-system' ), array( 'status' => 400 ) );
	}

	$max = init_plugin_suite_review_system_reply_max_length();
	$len = function_exists( 'mb_strlen' ) ? mb_strlen( $content, 'UTF-8' ) : strlen( $content );
	if ( $len > $max ) {
		return new WP_Error(
			'reply_too_long',
			// translators: %d is the maximum number of characters.
			sprintf( __( 'Your reply is too long (%d characters at most).', 'init-review-system' ), $max ),
			array( 'status' => 400 )
		);
	}

	// Same banned words and quality checks as reviews, with messages about the reply.
	$check = init_plugin_suite_review_system_moderate_review_content( $content, (array) get_option( INIT_PLUGIN_SUITE_RS_OPTION, array() ) );
	if ( is_wp_error( $check ) ) {
		$messages = array(
			'banned_word_detected'   => __( 'Your reply contains banned words.', 'init-review-system' ),
			'banned_phrase_detected' => __( 'Your reply contains banned phrases.', 'init-review-system' ),
			'no_whitespace'          => __( 'Your reply appears to contain no whitespace. Please rewrite it more naturally.', 'init-review-system' ),
			'excessive_repetition'   => __( 'Your reply repeats the same word too many times.', 'init-review-system' ),
		);
		$code     = $check->get_error_code();
		return new WP_Error( $code, $messages[ $code ] ?? $check->get_error_message(), $check->get_error_data() );
	}

	return $content;
}

/**
 * Add a reply to a review. Checks who can reply, the text and how fast the member is posting.
 *
 * @since 2.0.7
 *
 * @param int    $review_id Review ID.
 * @param string $content   Text.
 * @param int    $user_id   User ID (default: current user).
 * @return array|WP_Error The reply.
 */
function init_plugin_suite_review_system_add_reply( $review_id, $content, $user_id = 0 ) {
	global $wpdb;

	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( $user_id <= 0 ) {
		return new WP_Error( 'login_required', __( 'Please log in to reply.', 'init-review-system' ), array( 'status' => 401 ) );
	}

	$review = init_plugin_suite_review_system_replies_ready() ? init_plugin_suite_review_system_get_review_by_id( $review_id ) : null;
	if ( ! $review || 'approved' !== $review['status'] || ! init_plugin_suite_review_system_can_view_post( (int) $review['post_id'] ) ) {
		return new WP_Error( 'review_not_found', __( 'This review is no longer available.', 'init-review-system' ), array( 'status' => 404 ) );
	}
	if ( ! init_plugin_suite_review_system_can_reply( $review, $user_id ) ) {
		return new WP_Error( 'cannot_reply', __( 'You cannot reply to this review.', 'init-review-system' ), array( 'status' => 403 ) );
	}

	$content = init_plugin_suite_review_system_prepare_reply( $content );
	if ( is_wp_error( $content ) ) {
		return $content;
	}

	// Flood and duplicate checks: the last replies of the member, read from the user_id index.
	$team = in_array( init_plugin_suite_review_system_reply_role( $user_id, $review ), array( 'team', 'author' ), true );

	/**
	 * Filters the limits for members (the site team and the author of the post have none): seconds between two replies and replies per hour.
	 *
	 * @since 2.0.7
	 *
	 * @param int[] $limits  array( 'seconds' => 10, 'per_hour' => 30 ). 0 = no limit.
	 * @param int   $user_id User ID.
	 */
	$limits = (array) apply_filters(
		'init_plugin_suite_review_system_reply_limits',
		array(
			'seconds'  => 10,
			'per_hour' => 30,
		),
		$user_id
	);
	$hourly = $team ? 0 : max( 0, (int) ( $limits['per_hour'] ?? 0 ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$last = (array) $wpdb->get_results(
		$wpdb->prepare( "SELECT review_id, content, created_at FROM {$wpdb->prefix}init_review_replies WHERE user_id = %d ORDER BY id DESC LIMIT %d", $user_id, max( 1, $hourly ) ),
		ARRAY_A
	);
	if ( $last ) {
		$now = strtotime( current_time( 'mysql' ) );
		$gap = $now - strtotime( $last[0]['created_at'] );
		if ( (int) $last[0]['review_id'] === (int) $review_id && $last[0]['content'] === $content ) {
			return new WP_Error( 'duplicate_reply', __( 'You have already sent this reply.', 'init-review-system' ), array( 'status' => 409 ) );
		}
		if ( ! $team && $gap < (int) ( $limits['seconds'] ?? 0 ) ) {
			return new WP_Error( 'too_fast', __( 'You are replying too fast. Please wait a few seconds.', 'init-review-system' ), array( 'status' => 429 ) );
		}
		if ( $hourly && count( $last ) >= $hourly && $now - strtotime( $last[ $hourly - 1 ]['created_at'] ) < HOUR_IN_SECONDS ) {
			return new WP_Error( 'too_many', __( 'You have sent many replies. Please try again later.', 'init-review-system' ), array( 'status' => 429 ) );
		}
	}

	/**
	 * Lets other code refuse a reply before it is saved.
	 *
	 * @since 2.0.7
	 *
	 * @param null|WP_Error $error   Return a WP_Error to refuse the reply.
	 * @param array         $review  Review.
	 * @param string        $content Text.
	 * @param int           $user_id User ID.
	 */
	$error = apply_filters( 'init_plugin_suite_review_system_pre_add_reply', null, $review, $content, $user_id );
	if ( is_wp_error( $error ) ) {
		return $error;
	}

	$reply = array(
		'review_id'  => (int) $review['id'],
		'post_id'    => (int) $review['post_id'],
		'user_id'    => $user_id,
		'content'    => $content,
		'status'     => 'approved',
		'created_at' => current_time( 'mysql' ),
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
	if ( false === $wpdb->insert( init_plugin_suite_review_system_replies_table(), $reply, array( '%d', '%d', '%d', '%s', '%s', '%s' ) ) ) {
		return new WP_Error( 'db_error', __( 'Could not save your reply. Please try again.', 'init-review-system' ), array( 'status' => 500 ) );
	}
	$reply = array( 'id' => (int) $wpdb->insert_id ) + $reply + array( 'edited_at' => null );

	if ( '1' !== get_option( 'irs_review_replies_used' ) ) {
		update_option( 'irs_review_replies_used', '1', true );
	}
	init_plugin_suite_review_system_flush_replies( $review['id'] );

	/**
	 * Fires after a reply has been added.
	 *
	 * @since 2.0.7
	 *
	 * @param array $reply  Reply: id, review_id, post_id, user_id, content, status, created_at.
	 * @param array $review Review.
	 */
	do_action( 'init_plugin_suite_review_system_reply_added', $reply, $review );

	return $reply;
}

/**
 * Change the text of a reply.
 *
 * @since 2.0.7
 *
 * @param int    $reply_id Reply ID.
 * @param string $content  Text.
 * @param int    $user_id  User ID (default: current user).
 * @return array|WP_Error The reply.
 */
function init_plugin_suite_review_system_update_reply( $reply_id, $content, $user_id = 0 ) {
	global $wpdb;

	$reply = init_plugin_suite_review_system_get_reply( $reply_id );
	if ( ! $reply || 'approved' !== $reply['status'] ) {
		return new WP_Error( 'reply_not_found', __( 'This reply is no longer available.', 'init-review-system' ), array( 'status' => 404 ) );
	}
	if ( ! init_plugin_suite_review_system_can_edit_reply( $reply, $user_id ) ) {
		return new WP_Error( 'cannot_edit', __( 'You cannot edit this reply.', 'init-review-system' ), array( 'status' => 403 ) );
	}

	$content = init_plugin_suite_review_system_prepare_reply( $content );
	if ( is_wp_error( $content ) ) {
		return $content;
	}
	if ( $content === $reply['content'] ) {
		return $reply;
	}

	$reply['content']   = $content;
	$reply['edited_at'] = current_time( 'mysql' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$done = $wpdb->update(
		init_plugin_suite_review_system_replies_table(),
		array(
			'content'   => $content,
			'edited_at' => $reply['edited_at'],
		),
		array( 'id' => (int) $reply['id'] ),
		array( '%s', '%s' ),
		array( '%d' )
	);
	if ( false === $done ) {
		return new WP_Error( 'db_error', __( 'Could not save your reply. Please try again.', 'init-review-system' ), array( 'status' => 500 ) );
	}
	init_plugin_suite_review_system_flush_replies( $reply['review_id'] );

	/**
	 * Fires after a reply has been edited.
	 *
	 * @since 2.0.7
	 *
	 * @param array $reply Reply.
	 */
	do_action( 'init_plugin_suite_review_system_reply_updated', $reply );

	return $reply;
}

/**
 * Delete replies.
 *
 * @since 2.0.7
 *
 * @param int[] $reply_ids Reply IDs.
 * @return int Replies deleted.
 */
function init_plugin_suite_review_system_delete_replies( $reply_ids ) {
	global $wpdb;

	$reply_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $reply_ids ) ) ) );
	if ( ! $reply_ids || ! init_plugin_suite_review_system_replies_ready() ) {
		return 0;
	}

	$table = init_plugin_suite_review_system_replies_table();
	$in    = implode( ',', $reply_ids ); // Integers from absint() above.

	// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only integers and the table name.
	$rows    = (array) $wpdb->get_results( "SELECT * FROM {$table} WHERE id IN ({$in})", ARRAY_A );
	$deleted = $rows ? (int) $wpdb->query( "DELETE FROM {$table} WHERE id IN ({$in})" ) : 0;
	// phpcs:enable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter

	foreach ( $rows as $row ) {
		init_plugin_suite_review_system_flush_replies( $row['review_id'] );
	}
	if ( $deleted ) {
		/**
		 * Fires after replies have been deleted.
		 *
		 * @since 2.0.7
		 *
		 * @param array[] $rows Deleted replies.
		 */
		do_action( 'init_plugin_suite_review_system_replies_deleted', $rows );
	}
	return $deleted;
}

add_action( 'init_plugin_suite_review_system_after_admin_review_action', 'init_plugin_suite_review_system_replies_of_deleted_reviews', 10, 2 );

/**
 * A deleted review takes its replies with it.
 *
 * @since 2.0.7
 *
 * @param string $action     approve | reject | delete.
 * @param int[]  $review_ids Review IDs.
 * @return void
 */
function init_plugin_suite_review_system_replies_of_deleted_reviews( $action, $review_ids ) {
	global $wpdb;
	$review_ids = array_filter( array_map( 'absint', (array) $review_ids ) );
	if ( 'delete' !== $action || ! $review_ids || '1' !== get_option( 'irs_review_replies_used' ) || ! init_plugin_suite_review_system_replies_ready() ) {
		return;
	}
	$table = init_plugin_suite_review_system_replies_table();
	$in    = implode( ',', $review_ids );
	// phpcs:ignore WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only integers and the table name.
	$wpdb->query( "DELETE FROM {$table} WHERE review_id IN ({$in})" );
	array_map( 'init_plugin_suite_review_system_flush_replies', $review_ids );
}

// ==========================
// Show
// ==========================

/**
 * Name, avatar, role and rights of a reply, ready for the template.
 *
 * @since 2.0.7
 *
 * @param array $reply  Reply.
 * @param array $review Review (needs post_id and user_id).
 * @return array
 */
function init_plugin_suite_review_system_enrich_reply( $reply, $review ) {
	$user_id = (int) $reply['user_id'];
	$user    = $user_id > 0 ? get_userdata( $user_id ) : false;
	$avatar  = $user ? get_avatar_url( $user_id, array( 'size' => 64 ) ) : '';

	$reply['display_name'] = $user ? $user->display_name : __( 'Anonymous', 'init-review-system' );
	$reply['avatar_url']   = $avatar ? $avatar : init_plugin_suite_review_system_get_default_avatar_url();
	$reply['role']         = $user ? init_plugin_suite_review_system_reply_role( $user_id, $review ) : '';
	$reply['role_label']   = init_plugin_suite_review_system_reply_role_label( $reply['role'] );
	$reply['can_edit']     = init_plugin_suite_review_system_can_edit_reply( $reply );
	$reply['can_delete']   = init_plugin_suite_review_system_can_delete_reply( $reply );
	return $reply;
}

/**
 * HTML of one reply. Themes can override templates/review-reply.php.
 *
 * @since 2.0.7
 *
 * @param array $reply  Reply.
 * @param array $review Review.
 * @return string
 */
function init_plugin_suite_review_system_render_reply( $reply, $review ) {
	ob_start();
	init_plugin_suite_review_system_render_template(
		'review-reply.php',
		array(
			'reply'  => init_plugin_suite_review_system_enrich_reply( $reply, $review ),
			'review' => $review,
		)
	);
	return (string) ob_get_clean();
}

/**
 * HTML under a review: first replies, "Show more" and the Reply button. Call it from review-item.php.
 *
 * @since 2.0.7
 *
 * @param array $review Review (needs id, post_id and user_id).
 * @return string '' when replies are off.
 */
function init_plugin_suite_review_system_render_replies( $review ) {
	$mode = init_plugin_suite_review_system_reply_mode();
	$id   = absint( $review['id'] ?? 0 );
	if ( ! $id || 'off' === $mode ) {
		return '';
	}

	$data      = init_plugin_suite_review_system_get_replies_preview( array( $id ) );
	$data      = $data[ $id ];
	$can_reply = init_plugin_suite_review_system_can_reply( $review );
	// Visitors see the button too when any member can reply: pressing it asks them to log in.
	$ask_login = ! is_user_logged_in() && 'members' === $mode;
	if ( ! $data['total'] && ! $can_reply && ! $ask_login ) {
		return '';
	}

	ob_start();
	init_plugin_suite_review_system_render_template(
		'review-replies.php',
		array(
			'review'    => $review,
			'replies'   => $data['items'],
			'total'     => $data['total'],
			'can_reply' => $can_reply,
			'ask_login' => $ask_login,
		)
	);
	return (string) ob_get_clean();
}

/**
 * CSS and JS of the replies (once per page).
 *
 * @since 2.0.7
 *
 * @return void
 */
function init_plugin_suite_review_system_enqueue_reply_assets() {
	if ( wp_script_is( 'init-review-system-replies', 'enqueued' ) || 'off' === init_plugin_suite_review_system_reply_mode() ) {
		return;
	}

	/** This filter is documented in init-review-system.php */
	if ( apply_filters( 'init_plugin_suite_review_system_enqueue_style', true ) ) {
		wp_enqueue_style( 'init-review-system-replies', INIT_PLUGIN_SUITE_RS_ASSETS_URL . 'css/replies.css', array(), INIT_PLUGIN_SUITE_RS_VERSION );
	}
	wp_enqueue_script(
		'init-review-system-replies',
		INIT_PLUGIN_SUITE_RS_ASSETS_URL . 'js/replies.js',
		array(),
		INIT_PLUGIN_SUITE_RS_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'init-review-system-replies',
		'InitReviewSystemReplies',
		array(
			'rest_url'     => rest_url( INIT_PLUGIN_SUITE_RS_NAMESPACE . '/review-replies' ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'is_logged_in' => is_user_logged_in(),
			'login_url'    => wp_login_url( (string) get_permalink() ),
			'max_length'   => init_plugin_suite_review_system_reply_max_length(),
			'i18n'         => array(
				'placeholder' => __( 'Write a reply...', 'init-review-system' ),
				'send'        => __( 'Send', 'init-review-system' ),
				'save'        => __( 'Save', 'init-review-system' ),
				'cancel'      => __( 'Cancel', 'init-review-system' ),
				'confirm'     => __( 'Delete this reply?', 'init-review-system' ),
				'error'       => __( 'Something went wrong. Please try again.', 'init-review-system' ),
				// translators: %s is a number.
				'more'        => __( 'Show more replies (%s)', 'init-review-system' ),
			),
		)
	);
}

// ==========================
// REST
// ==========================

add_action( 'rest_api_init', 'init_plugin_suite_review_system_register_reply_routes' );

/**
 * Routes.
 *
 * @since 2.0.7
 *
 * @return void
 */
function init_plugin_suite_review_system_register_reply_routes() {
	$id      = array(
		'required' => true,
		'type'     => 'integer',
		'minimum'  => 1,
	);
	$content = array(
		'required' => true,
		'type'     => 'string',
	);

	register_rest_route(
		INIT_PLUGIN_SUITE_RS_NAMESPACE,
		'/review-replies',
		array(
			// Public endpoint: only replies of approved reviews on posts the visitor can read.
			array(
				'methods'             => 'GET',
				'callback'            => 'init_plugin_suite_review_system_rest_get_replies',
				'permission_callback' => '__return_true',
				'args'                => array(
					'review_id' => $id,
					'after'     => array(
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					),
					'per_page'  => array(
						'type'    => 'integer',
						'default' => INIT_PLUGIN_SUITE_RS_REPLIES_PER_PAGE,
						'minimum' => 1,
						'maximum' => 50,
					),
				),
			),
			array(
				'methods'             => 'POST',
				'callback'            => 'init_plugin_suite_review_system_rest_add_reply',
				'permission_callback' => 'is_user_logged_in',
				'args'                => array(
					'review_id' => $id,
					'content'   => $content,
				),
			),
		)
	);
	register_rest_route(
		INIT_PLUGIN_SUITE_RS_NAMESPACE,
		'/review-replies/(?P<id>\d+)',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => 'init_plugin_suite_review_system_rest_update_reply',
				'permission_callback' => 'is_user_logged_in',
				'args'                => array( 'content' => $content ),
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => 'init_plugin_suite_review_system_rest_delete_reply',
				'permission_callback' => 'is_user_logged_in',
			),
		)
	);
}

/**
 * Public data of a reply for REST.
 *
 * @since 2.0.7
 *
 * @param array $reply  Reply.
 * @param array $review Review.
 * @return array
 */
function init_plugin_suite_review_system_reply_data( $reply, $review ) {
	$r = init_plugin_suite_review_system_enrich_reply( $reply, $review );
	return array(
		'id'         => (int) $r['id'],
		'review_id'  => (int) $r['review_id'],
		'user_id'    => (int) $r['user_id'],
		'name'       => $r['display_name'],
		'avatar_url' => $r['avatar_url'],
		'role'       => $r['role'],
		'content'    => $r['content'],
		'date'       => mysql_to_rfc3339( $r['created_at'] ),
		'edited'     => ! empty( $r['edited_at'] ),
		'can_edit'   => $r['can_edit'],
		'can_delete' => $r['can_delete'],
		'html'       => init_plugin_suite_review_system_render_reply( $reply, $review ),
	);
}

/**
 * GET /review-replies
 *
 * @since 2.0.7
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_review_system_rest_get_replies( WP_REST_Request $request ) {
	$review = 'off' === init_plugin_suite_review_system_reply_mode() ? null : init_plugin_suite_review_system_get_review_by_id( (int) $request['review_id'] );
	if ( ! $review || 'approved' !== $review['status'] || ! init_plugin_suite_review_system_can_view_post( (int) $review['post_id'] ) ) {
		return new WP_Error( 'review_not_found', __( 'This review is no longer available.', 'init-review-system' ), array( 'status' => 404 ) );
	}

	$list = init_plugin_suite_review_system_get_replies( (int) $review['id'], (int) $request['after'], (int) $request['per_page'] );
	$out  = array();
	foreach ( $list['items'] as $reply ) {
		$out[] = init_plugin_suite_review_system_reply_data( $reply, $review );
	}
	$preview = init_plugin_suite_review_system_get_replies_preview( array( (int) $review['id'] ) );

	return rest_ensure_response(
		array(
			'success'  => true,
			'replies'  => $out,
			'has_more' => $list['has_more'],
			'total'    => $preview[ (int) $review['id'] ]['total'],
		)
	);
}

/**
 * POST /review-replies
 *
 * @since 2.0.7
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_review_system_rest_add_reply( WP_REST_Request $request ) {
	$reply = init_plugin_suite_review_system_add_reply( (int) $request['review_id'], (string) $request['content'] );
	if ( is_wp_error( $reply ) ) {
		return $reply;
	}
	$review  = init_plugin_suite_review_system_get_review_by_id( $reply['review_id'] );
	$preview = init_plugin_suite_review_system_get_replies_preview( array( $reply['review_id'] ) );
	return rest_ensure_response(
		array(
			'success' => true,
			'reply'   => init_plugin_suite_review_system_reply_data( $reply, $review ),
			'total'   => $preview[ $reply['review_id'] ]['total'],
		)
	);
}

/**
 * POST /review-replies/{id}
 *
 * @since 2.0.7
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_review_system_rest_update_reply( WP_REST_Request $request ) {
	$reply = init_plugin_suite_review_system_update_reply( (int) $request['id'], (string) $request['content'] );
	if ( is_wp_error( $reply ) ) {
		return $reply;
	}
	$review = init_plugin_suite_review_system_get_review_by_id( $reply['review_id'] );
	return rest_ensure_response(
		array(
			'success' => true,
			'reply'   => init_plugin_suite_review_system_reply_data( $reply, (array) $review ),
		)
	);
}

/**
 * DELETE /review-replies/{id}
 *
 * @since 2.0.7
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function init_plugin_suite_review_system_rest_delete_reply( WP_REST_Request $request ) {
	$reply = init_plugin_suite_review_system_get_reply( (int) $request['id'] );
	if ( ! $reply ) {
		return new WP_Error( 'reply_not_found', __( 'This reply is no longer available.', 'init-review-system' ), array( 'status' => 404 ) );
	}
	if ( ! init_plugin_suite_review_system_can_delete_reply( $reply ) ) {
		return new WP_Error( 'cannot_delete', __( 'You cannot delete this reply.', 'init-review-system' ), array( 'status' => 403 ) );
	}
	init_plugin_suite_review_system_delete_replies( array( (int) $reply['id'] ) );
	return rest_ensure_response(
		array(
			'success'   => true,
			'review_id' => (int) $reply['review_id'],
		)
	);
}
