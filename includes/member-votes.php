<?php
/**
 * Star votes of logged-in members.
 *
 * Each member has one vote per post. Voting again changes the earlier vote instead of adding
 * another one, on every device. Guests are handled as before (browser flag, strict IP check).
 *
 * The totals of the post stay the source of truth (`_init_review_total`, `_init_review_count`);
 * this table only remembers what each member chose.
 *
 * @package InitReviewSystem
 * @since   2.0.6
 */

defined( 'ABSPATH' ) || exit;

/**
 * Name of the table.
 *
 * @since 2.0.6
 *
 * @return string
 */
function init_plugin_suite_review_system_votes_table() {
	global $wpdb;
	return $wpdb->prefix . 'init_review_votes';
}

/**
 * Create or update {$prefix}init_review_votes.
 *
 * @since 2.0.6
 *
 * @return void
 */
function init_plugin_suite_review_system_create_votes_table() {
	global $wpdb;
	$table_name      = init_plugin_suite_review_system_votes_table();
	$charset_collate = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$sql = "CREATE TABLE $table_name (
        user_id BIGINT UNSIGNED NOT NULL,
        post_id BIGINT UNSIGNED NOT NULL,
        score DECIMAL(3,2) NOT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (user_id, post_id),
        KEY post_id (post_id)
    ) $charset_collate;";

	dbDelta( $sql );
}

/**
 * Whether the table is ready. After an update it is created on the first visit to wp-admin;
 * until then votes are counted as they were before 2.0.6.
 *
 * @since 2.0.6
 *
 * @return bool
 */
function init_plugin_suite_review_system_votes_ready() {
	return version_compare( (string) get_option( 'irs_plugin_db_version', '0.0.0' ), '2.0.6', '>=' );
}

/**
 * The star vote of a member for a post.
 *
 * @since 2.0.6
 *
 * @param int $post_id Post ID.
 * @param int $user_id User ID.
 * @return float 0 when the member has not voted.
 */
function init_plugin_suite_review_system_get_user_vote( $post_id, $user_id ) {
	$post_id = absint( $post_id );
	$user_id = absint( $user_id );
	if ( ! $post_id || ! $user_id || ! init_plugin_suite_review_system_votes_ready() ) {
		return 0.0;
	}

	$cache_key = "user_vote_{$post_id}_{$user_id}";
	$cached    = wp_cache_get( $cache_key, 'init_review_system' );
	if ( false !== $cached ) {
		return (float) $cached;
	}

	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table, cached below.
	$score = (string) (float) $wpdb->get_var( $wpdb->prepare( "SELECT score FROM {$wpdb->prefix}init_review_votes WHERE user_id = %d AND post_id = %d", $user_id, $post_id ) );

	// Saved as a string: "0" means "has not voted" and is still a cache hit.
	wp_cache_set( $cache_key, $score, 'init_review_system', HOUR_IN_SECONDS );

	return (float) $score;
}

/**
 * Remember the vote of a member.
 *
 * Safe when two requests arrive together: the primary key allows one row per member and post,
 * and a change only succeeds when the old score is still the one that was read.
 *
 * @since 2.0.6
 *
 * @param int   $post_id Post ID.
 * @param int   $user_id User ID.
 * @param float $score   Score, above 0 and up to 5.
 * @return float|null|false Earlier score, null for a first vote, false when nothing was saved.
 */
function init_plugin_suite_review_system_save_user_vote( $post_id, $user_id, $score ) {
	global $wpdb;

	$table   = init_plugin_suite_review_system_votes_table();
	$post_id = absint( $post_id );
	$user_id = absint( $user_id );
	$score   = number_format( (float) $score, 2, '.', '' );
	$now     = current_time( 'mysql' );
	$result  = false;

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $table is built from $wpdb->prefix; votes must be read from the database.
	$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (user_id, post_id, score, updated_at) VALUES (%d, %d, %s, %s)", $user_id, $post_id, $score, $now ) );

	if ( 1 === $inserted ) {
		$result = null;
	} elseif ( 0 === $inserted ) {
		for ( $i = 0; $i < 3; $i++ ) {
			$old = $wpdb->get_var( $wpdb->prepare( "SELECT score FROM {$table} WHERE user_id = %d AND post_id = %d", $user_id, $post_id ) );
			if ( null === $old ) {
				break;
			}
			if ( (float) $old === (float) $score ) {
				$result = (float) $old;
				break;
			}
			if ( 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET score = %s, updated_at = %s WHERE user_id = %d AND post_id = %d AND score = %s", $score, $now, $user_id, $post_id, $old ) ) ) {
				$result = (float) $old;
				break;
			}
		}
	}
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

	wp_cache_delete( "user_vote_{$post_id}_{$user_id}", 'init_review_system' );

	return $result;
}

/**
 * Count a star vote. The caller has already checked who may vote.
 *
 * Use this from PHP (a theme or another plugin) to vote for a member:
 * `init_plugin_suite_review_system_add_vote( $post_id, 5, get_current_user_id() )`.
 *
 * @since 2.0.6 Split out of init_plugin_suite_review_system_rest_submit_vote().
 *
 * @param int   $post_id Post ID.
 * @param float $score   Score, above 0 and up to 5.
 * @param int   $user_id Member, or 0 for a guest.
 * @return array|WP_Error {
 *     @type float $score       New average of the post.
 *     @type int   $total_votes Number of votes.
 *     @type float $user_score  The score that was given.
 *     @type bool  $changed     True when an earlier vote of the member was replaced.
 * }
 */
function init_plugin_suite_review_system_add_vote( $post_id, $score, $user_id = 0 ) {
	$post_id = absint( $post_id );
	$user_id = absint( $user_id );
	$score   = round( (float) $score, 2 );

	if ( ! $post_id || ! init_plugin_suite_review_system_can_view_post( $post_id ) || $score <= 0 || $score > 5 ) {
		return new WP_Error( 'invalid_request', __( 'Invalid post ID or score.', 'init-review-system' ), array( 'status' => 400 ) );
	}

	$options  = (array) get_option( INIT_PLUGIN_SUITE_RS_OPTION );
	$remember = $user_id && init_plugin_suite_review_system_votes_ready();
	$previous = null;

	// Changing one's own vote is not a duplicate, so the IP check only guards new votes.
	$is_change = $remember && init_plugin_suite_review_system_get_user_vote( $post_id, $user_id ) > 0;
	if ( ! $is_change && ! empty( $options['strict_ip_check'] ) && init_plugin_suite_review_system_is_ip_recent( $post_id, 'simple' ) ) {
		return new WP_Error( 'duplicate_ip', __( 'You have already voted recently.', 'init-review-system' ), array( 'status' => 429 ) );
	}

	if ( $remember ) {
		$previous = init_plugin_suite_review_system_save_user_vote( $post_id, $user_id, $score );
		if ( false === $previous ) {
			return new WP_Error( 'vote_failed', __( 'Submission failed. Please try again later.', 'init-review-system' ), array( 'status' => 500 ) );
		}
	}

	if ( null === $previous ) {
		// Cộng dồn atomic (tránh lost update khi nhiều vote xảy ra cùng lúc).
		$total = init_plugin_suite_review_system_atomic_increment_meta( $post_id, '_init_review_total', $score );
		$count = (int) init_plugin_suite_review_system_atomic_increment_meta( $post_id, '_init_review_count', 1 );
	} else {
		$total = $previous === $score
			? (float) get_post_meta( $post_id, '_init_review_total', true )
			: init_plugin_suite_review_system_atomic_increment_meta( $post_id, '_init_review_total', $score - $previous );
		$count = (int) get_post_meta( $post_id, '_init_review_count', true );
	}

	$avg = $count > 0 ? min( 5, max( 0, round( $total / $count, 2 ) ) ) : 0;

	if ( null === $previous || $previous !== $score ) {
		// Avg/weighted chỉ là giá trị hiển thị được tính lại từ total/count (nguồn
		// sự thật) mỗi lần vote, nên tự "chữa lành" ngay ở lượt vote kế tiếp.
		update_post_meta( $post_id, '_init_review_avg', $avg );

		// Weighted score dùng điểm trung bình toàn site (cache 1 giờ). Trước đây
		// transient này bị xoá sau MỖI lượt vote, khiến gần như lượt vote nào cũng
		// phải chạy lại AVG() trên toàn bảng postmeta — rất nặng với site lớn,
		// trong khi trung bình toàn site gần như không đổi sau một lượt vote.
		$weighted_score = init_plugin_suite_review_system_refresh_weighted_score( $post_id, $avg, $count );

		if ( null === $previous ) {
			/**
			 * Fires after a new star vote. Not fired when a member changes an earlier vote.
			 *
			 * @since 2.0.6 Added `$user_id`.
			 *
			 * @param int   $post_id        Post ID.
			 * @param float $score          Score that was given.
			 * @param float $avg            New average.
			 * @param int   $count          Number of votes.
			 * @param float $weighted_score New weighted score.
			 * @param int   $user_id        Member, or 0 for a guest.
			 */
			do_action( 'init_plugin_suite_review_system_after_vote', $post_id, $score, $avg, $count, $weighted_score, $user_id );
		} else {
			/**
			 * Fires after a member changed an earlier star vote.
			 *
			 * @since 2.0.6
			 *
			 * @param int   $post_id  Post ID.
			 * @param float $score    New score.
			 * @param float $previous Earlier score.
			 * @param float $avg      New average.
			 * @param int   $count    Number of votes.
			 * @param int   $user_id  Member.
			 */
			do_action( 'init_plugin_suite_review_system_vote_changed', $post_id, $score, $previous, $avg, $count, $user_id );
		}
	}

	return array(
		'score'       => $avg,
		'total_votes' => $count,
		'user_score'  => $score,
		'changed'     => null !== $previous,
	);
}

/**
 * Forget the votes of a post: after its ratings are reset, or when it is deleted.
 * Without this, changing a vote from before the reset would lower the new total.
 *
 * @since 2.0.6
 *
 * @param int $post_id Post ID.
 * @return void
 */
function init_plugin_suite_review_system_delete_post_votes( $post_id ) {
	global $wpdb;

	$post_id = absint( $post_id );
	if ( ! $post_id || ! init_plugin_suite_review_system_votes_ready() ) {
		return;
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$user_ids = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$wpdb->prefix}init_review_votes WHERE post_id = %d", $post_id ) );
	if ( ! $user_ids ) {
		return;
	}
	$wpdb->delete( init_plugin_suite_review_system_votes_table(), array( 'post_id' => $post_id ), array( '%d' ) );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	if ( wp_using_ext_object_cache() ) {
		foreach ( $user_ids as $user_id ) {
			wp_cache_delete( "user_vote_{$post_id}_{$user_id}", 'init_review_system' );
		}
	}
}
add_action( 'init_plugin_suite_review_system_after_admin_reset', 'init_plugin_suite_review_system_delete_post_votes' );
add_action( 'deleted_post', 'init_plugin_suite_review_system_delete_post_votes' );
