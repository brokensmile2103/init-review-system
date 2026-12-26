<?php
/**
 * Personal data export and erasure (Tools → Export Personal Data / Erase Personal Data).
 *
 * Export: the member's reviews (post, date, status, scores, text) and reactions.
 *
 * Erase (each part can be changed with the 'init_plugin_suite_review_system_privacy_erase_mode' filter):
 * - Reviews are anonymized: the text and scores stay, so the post's score does not change,
 *   but they are no longer linked to the member (shown as "Anonymous"). Can be switched to
 *   'delete' or 'retain'.
 * - Reactions are deleted and the post's reaction counts are recounted. Can be switched to 'retain'.
 *
 * Star votes of members are exported, and erased by forgetting who voted: the total of the post
 * does not change (since 2.0.6). Votes of guests are only totals. Guest reviews are not linked to
 * an email address.
 *
 * @package Init_Review_System
 * @since   2.0.4
 */

defined( 'ABSPATH' ) || exit;

// ==========================
// Helpers
// ==========================

/**
 * Rows handled per page of the export or the erasure.
 *
 * @since 2.0.4
 *
 * @return int
 */
function init_plugin_suite_review_system_privacy_per_page() {
	/**
	 * Filters the reviews or reactions exported or erased per page.
	 *
	 * @since 2.0.4
	 *
	 * @param int $per_page Default 500.
	 */
	return max( 50, min( 5000, (int) apply_filters( 'init_plugin_suite_review_system_privacy_per_page', 500 ) ) );
}

/**
 * User ID of an email address, or 0.
 *
 * @since 2.0.4
 *
 * @param string $email_address Email address of the request.
 * @return int
 */
function init_plugin_suite_review_system_privacy_user_id( $email_address ) {
	$user = get_user_by( 'email', (string) $email_address );
	return $user ? (int) $user->ID : 0;
}

/**
 * Keep only the items that have a value.
 *
 * @since 2.0.4
 *
 * @param array[] $items Items of an export group: array( name, value ).
 * @return array[]
 */
function init_plugin_suite_review_system_privacy_items( array $items ) {
	$data = array();
	foreach ( $items as $item ) {
		$value = is_scalar( $item[1] ) ? trim( (string) $item[1] ) : '';
		if ( '' !== $value ) {
			$data[] = array(
				'name'  => (string) $item[0],
				'value' => $value,
			);
		}
	}
	return $data;
}

/**
 * Title of a post, or its ID when it no longer exists.
 *
 * @since 2.0.4
 *
 * @param int $post_id Post ID.
 * @return string
 */
function init_plugin_suite_review_system_privacy_post_title( $post_id ) {
	$title = get_the_title( (int) $post_id );
	return '' !== $title ? $title : '#' . (int) $post_id;
}

/**
 * Date and time of a MySQL datetime, in the site's format.
 *
 * @since 2.0.4
 *
 * @param string|null $datetime Y-m-d H:i:s.
 * @return string
 */
function init_plugin_suite_review_system_privacy_date( $datetime ) {
	if ( empty( $datetime ) ) {
		return '';
	}
	return (string) mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (string) $datetime );
}

// ==========================
// Exporters
// ==========================

add_filter( 'wp_privacy_personal_data_exporters', 'init_plugin_suite_review_system_register_privacy_exporters' );

/**
 * Register the exporters.
 *
 * @since 2.0.4
 *
 * @param array $exporters Exporters.
 * @return array
 */
function init_plugin_suite_review_system_register_privacy_exporters( $exporters ) {
	$exporters['init-review-system-reviews']   = array(
		'exporter_friendly_name' => __( 'Init Review System: reviews', 'init-review-system' ),
		'callback'               => 'init_plugin_suite_review_system_privacy_export_reviews',
	);
	$exporters['init-review-system-reactions'] = array(
		'exporter_friendly_name' => __( 'Init Review System: reactions', 'init-review-system' ),
		'callback'               => 'init_plugin_suite_review_system_privacy_export_reactions',
	);
	$exporters['init-review-system-votes']     = array(
		'exporter_friendly_name' => __( 'Init Review System: star votes', 'init-review-system' ),
		'callback'               => 'init_plugin_suite_review_system_privacy_export_votes',
	);
	$exporters['init-review-system-replies']   = array(
		'exporter_friendly_name' => __( 'Init Review System: replies', 'init-review-system' ),
		'callback'               => 'init_plugin_suite_review_system_privacy_export_replies',
	);
	return $exporters;
}

/**
 * Export the member's replies, one page at a time.
 *
 * @since 2.0.7
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_review_system_privacy_export_replies( $email_address, $page = 1 ) {
	global $wpdb;

	$user_id = init_plugin_suite_review_system_privacy_user_id( $email_address );
	if ( ! $user_id || ! init_plugin_suite_review_system_replies_ready() ) {
		return array(
			'data' => array(),
			'done' => true,
		);
	}

	$per_page = init_plugin_suite_review_system_privacy_per_page();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin export, one page at a time.
	$rows = (array) $wpdb->get_results(
		$wpdb->prepare( "SELECT id, post_id, content, created_at FROM {$wpdb->prefix}init_review_replies WHERE user_id = %d ORDER BY id ASC LIMIT %d OFFSET %d", $user_id, $per_page, ( max( 1, (int) $page ) - 1 ) * $per_page ),
		ARRAY_A
	);

	$data = array();
	foreach ( $rows as $row ) {
		$data[] = array(
			'group_id'          => 'init-review-system-replies',
			'group_label'       => __( 'Replies to reviews', 'init-review-system' ),
			'group_description' => __( 'Replies you wrote under reviews.', 'init-review-system' ),
			'item_id'           => 'init-review-reply-' . (int) $row['id'],
			'data'              => init_plugin_suite_review_system_privacy_items(
				array(
					array( __( 'Post', 'init-review-system' ), init_plugin_suite_review_system_privacy_post_title( (int) $row['post_id'] ) ),
					array( __( 'Date', 'init-review-system' ), init_plugin_suite_review_system_privacy_date( $row['created_at'] ) ),
					array( __( 'Reply', 'init-review-system' ), $row['content'] ),
				)
			),
		);
	}

	return array(
		'data' => $data,
		'done' => count( $rows ) < $per_page,
	);
}

/**
 * Remove the member's name from one batch of replies, or delete them.
 *
 * @since 2.0.7
 *
 * @param int    $user_id User ID.
 * @param string $mode    'anonymize' or 'delete'.
 * @param int    $limit   Rows per batch.
 * @return int Rows found in the batch.
 */
function init_plugin_suite_review_system_privacy_erase_replies_batch( $user_id, $mode, $limit ) {
	global $wpdb;

	if ( ! init_plugin_suite_review_system_replies_ready() ) {
		return 0;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Erasure, one batch at a time.
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, review_id FROM {$wpdb->prefix}init_review_replies WHERE user_id = %d ORDER BY id ASC LIMIT %d", (int) $user_id, (int) $limit ), ARRAY_A );
	$ids  = array_map( 'intval', wp_list_pluck( $rows, 'id' ) );
	if ( ! $ids ) {
		return 0;
	}

	if ( 'delete' === $mode ) {
		init_plugin_suite_review_system_delete_replies( $ids );
		return count( $ids );
	}

	$in = implode( ',', $ids );
	// phpcs:ignore WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only integers.
	$wpdb->query( "UPDATE {$wpdb->prefix}init_review_replies SET user_id = 0 WHERE id IN ({$in})" );
	foreach ( array_unique( wp_list_pluck( $rows, 'review_id' ) ) as $review_id ) {
		init_plugin_suite_review_system_flush_replies( $review_id );
	}
	return count( $ids );
}

/**
 * Export the member's reviews, one page at a time.
 *
 * @since 2.0.4
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_review_system_privacy_export_reviews( $email_address, $page = 1 ) {
	global $wpdb;

	$user_id = init_plugin_suite_review_system_privacy_user_id( $email_address );
	if ( ! $user_id ) {
		return array(
			'data' => array(),
			'done' => true,
		);
	}

	$per_page = init_plugin_suite_review_system_privacy_per_page();
	$offset   = ( max( 1, (int) $page ) - 1 ) * $per_page;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin export, one page at a time.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, post_id, criteria_scores, avg_score, review_content, created_at, status
			FROM {$wpdb->prefix}init_criteria_reviews
			WHERE user_id = %d
			ORDER BY id ASC
			LIMIT %d OFFSET %d",
			$user_id,
			$per_page,
			$offset
		),
		ARRAY_A
	);
	$rows = is_array( $rows ) ? $rows : array();

	$statuses = array(
		'approved' => __( 'Approved', 'init-review-system' ),
		'pending'  => __( 'Pending', 'init-review-system' ),
		'rejected' => __( 'Rejected', 'init-review-system' ),
	);

	$data = array();
	foreach ( $rows as $row ) {
		$scores = maybe_unserialize( $row['criteria_scores'] );
		$parts  = array();
		foreach ( is_array( $scores ) ? $scores : array() as $label => $score ) {
			$parts[] = ( is_string( $label ) ? $label . ': ' : '' ) . (float) $score;
		}

		$post_id = (int) $row['post_id'];
		$status  = (string) $row['status'];

		$data[] = array(
			'group_id'          => 'init-review-system-reviews',
			'group_label'       => __( 'Reviews', 'init-review-system' ),
			'group_description' => __( 'Reviews you wrote, with your scores.', 'init-review-system' ),
			'item_id'           => 'init-review-' . (int) $row['id'],
			'data'              => init_plugin_suite_review_system_privacy_items(
				array(
					array( __( 'Post', 'init-review-system' ), init_plugin_suite_review_system_privacy_post_title( $post_id ) ),
					array( __( 'Date', 'init-review-system' ), init_plugin_suite_review_system_privacy_date( $row['created_at'] ) ),
					array( __( 'Status', 'init-review-system' ), isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status ),
					array( __( 'Average score', 'init-review-system' ), round( (float) $row['avg_score'], 2 ) ),
					array( __( 'Scores', 'init-review-system' ), implode( ', ', $parts ) ),
					array( __( 'Review', 'init-review-system' ), $row['review_content'] ),
					array( __( 'Link', 'init-review-system' ), 'publish' === get_post_status( $post_id ) ? get_permalink( $post_id ) : '' ),
				)
			),
		);
	}

	return array(
		'data' => $data,
		'done' => count( $rows ) < $per_page,
	);
}

/**
 * Export the member's reactions, one page at a time.
 *
 * @since 2.0.4
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_review_system_privacy_export_reactions( $email_address, $page = 1 ) {
	global $wpdb;

	$user_id = init_plugin_suite_review_system_privacy_user_id( $email_address );
	if ( ! $user_id ) {
		return array(
			'data' => array(),
			'done' => true,
		);
	}

	$per_page = init_plugin_suite_review_system_privacy_per_page();
	$offset   = ( max( 1, (int) $page ) - 1 ) * $per_page;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin export, one page at a time.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, post_id, reaction, created_at
			FROM {$wpdb->prefix}init_reactions
			WHERE user_id = %d
			ORDER BY id ASC
			LIMIT %d OFFSET %d",
			$user_id,
			$per_page,
			$offset
		),
		ARRAY_A
	);
	$rows = is_array( $rows ) ? $rows : array();

	$types = init_plugin_suite_review_system_get_reaction_types();
	$data  = array();
	foreach ( $rows as $row ) {
		$key   = (string) $row['reaction'];
		$label = isset( $types[ $key ][0] ) ? $types[ $key ][0] : $key;

		$data[] = array(
			'group_id'          => 'init-review-system-reactions',
			'group_label'       => __( 'Reactions', 'init-review-system' ),
			'group_description' => __( 'Your reactions to posts.', 'init-review-system' ),
			'item_id'           => 'init-reaction-' . (int) $row['id'],
			'data'              => init_plugin_suite_review_system_privacy_items(
				array(
					array( __( 'Post', 'init-review-system' ), init_plugin_suite_review_system_privacy_post_title( (int) $row['post_id'] ) ),
					array( __( 'Reaction', 'init-review-system' ), $label ),
					array( __( 'Date', 'init-review-system' ), init_plugin_suite_review_system_privacy_date( $row['created_at'] ) ),
				)
			),
		);
	}

	return array(
		'data' => $data,
		'done' => count( $rows ) < $per_page,
	);
}

/**
 * Export the member's star votes, one page at a time.
 *
 * @since 2.0.6
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_review_system_privacy_export_votes( $email_address, $page = 1 ) {
	global $wpdb;

	$user_id = init_plugin_suite_review_system_privacy_user_id( $email_address );
	if ( ! $user_id || ! init_plugin_suite_review_system_votes_ready() ) {
		return array(
			'data' => array(),
			'done' => true,
		);
	}

	$per_page = init_plugin_suite_review_system_privacy_per_page();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin export, one page at a time.
	$rows = (array) $wpdb->get_results(
		$wpdb->prepare(
			"SELECT post_id, score, updated_at FROM {$wpdb->prefix}init_review_votes WHERE user_id = %d ORDER BY post_id ASC LIMIT %d OFFSET %d",
			$user_id,
			$per_page,
			( max( 1, (int) $page ) - 1 ) * $per_page
		),
		ARRAY_A
	);

	$data = array();
	foreach ( $rows as $row ) {
		$data[] = array(
			'group_id'          => 'init-review-system-votes',
			'group_label'       => __( 'Star votes', 'init-review-system' ),
			'group_description' => __( 'Your star votes.', 'init-review-system' ),
			'item_id'           => 'init-review-vote-' . (int) $row['post_id'],
			'data'              => init_plugin_suite_review_system_privacy_items(
				array(
					array( __( 'Post', 'init-review-system' ), init_plugin_suite_review_system_privacy_post_title( (int) $row['post_id'] ) ),
					array( __( 'Scores', 'init-review-system' ), (float) $row['score'] ),
					array( __( 'Date', 'init-review-system' ), init_plugin_suite_review_system_privacy_date( $row['updated_at'] ) ),
				)
			),
		);
	}

	return array(
		'data' => $data,
		'done' => count( $rows ) < $per_page,
	);
}

// ==========================
// Eraser
// ==========================

add_filter( 'wp_privacy_personal_data_erasers', 'init_plugin_suite_review_system_register_privacy_eraser' );

/**
 * Register the eraser.
 *
 * @since 2.0.4
 *
 * @param array $erasers Erasers.
 * @return array
 */
function init_plugin_suite_review_system_register_privacy_eraser( $erasers ) {
	$erasers['init-review-system'] = array(
		'eraser_friendly_name' => __( 'Init Review System', 'init-review-system' ),
		'callback'             => 'init_plugin_suite_review_system_privacy_erase',
	);
	return $erasers;
}

/**
 * How one part of the member's data is erased.
 *
 * @since 2.0.4
 *
 * @param string $part 'reviews', 'replies' (anonymize | delete | retain) or 'reactions' (delete | retain).
 * @return string
 */
function init_plugin_suite_review_system_privacy_erase_mode( $part ) {
	$defaults = array(
		'reviews'   => 'anonymize',
		'reactions' => 'delete',
		'replies'   => 'anonymize',
	);
	$allowed  = array(
		'reviews'   => array( 'anonymize', 'delete', 'retain' ),
		'reactions' => array( 'delete', 'retain' ),
		'replies'   => array( 'anonymize', 'delete', 'retain' ),
	);

	if ( ! isset( $defaults[ $part ] ) ) {
		return 'retain';
	}

	/**
	 * Filters how one part of a member's data is erased by Tools → Erase Personal Data
	 * (and when the account is deleted).
	 *
	 * @since 2.0.4
	 *
	 * @param string $mode Default mode of the part.
	 * @param string $part 'reviews', 'replies' or 'reactions'.
	 */
	$mode = (string) apply_filters( 'init_plugin_suite_review_system_privacy_erase_mode', $defaults[ $part ], $part );

	return in_array( $mode, $allowed[ $part ], true ) ? $mode : $defaults[ $part ];
}

/**
 * Anonymize or delete one batch of a member's reviews.
 *
 * The rows handled leave the "user_id = X" set, so the next batch always starts from the top.
 *
 * @since 2.0.4
 *
 * @param int    $user_id User ID.
 * @param string $mode    'anonymize' or 'delete'.
 * @param int    $limit   Rows per batch.
 * @return int Rows found in the batch.
 */
function init_plugin_suite_review_system_privacy_erase_reviews_batch( $user_id, $mode, $limit ) {
	global $wpdb;

	$table = $wpdb->prefix . 'init_criteria_reviews';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Erasure, one batch at a time.
	$rows = $wpdb->get_results(
		$wpdb->prepare( "SELECT id, post_id FROM {$wpdb->prefix}init_criteria_reviews WHERE user_id = %d ORDER BY id ASC LIMIT %d", (int) $user_id, (int) $limit ),
		ARRAY_A
	);
	$ids  = array_map( 'intval', wp_list_pluck( (array) $rows, 'id' ) );

	if ( ! $ids ) {
		return 0;
	}

	if ( 'delete' === $mode ) {
		// Same path as the Reviews screen: removes review meta and clears the caches.
		init_plugin_suite_review_system_apply_review_action( 'delete', $ids );
		return count( $ids );
	}

	$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $placeholders only holds '%d' built here; the values are bound by prepare().
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET user_id = 0, ip_hash = '' WHERE id IN ( {$placeholders} )", $ids ) );
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

	foreach ( array_unique( array_map( 'intval', wp_list_pluck( $rows, 'post_id' ) ) ) as $post_id ) {
		init_plugin_suite_review_system_invalidate_review_cache( $post_id, $user_id );
	}

	return count( $ids );
}

/**
 * Delete one batch of a member's reactions and recount the posts.
 *
 * @since 2.0.4
 *
 * @param int $user_id User ID.
 * @param int $limit   Rows per batch.
 * @return int Rows found in the batch.
 */
function init_plugin_suite_review_system_privacy_erase_reactions_batch( $user_id, $limit ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Erasure, one batch at a time.
	$post_ids = $wpdb->get_col(
		$wpdb->prepare( "SELECT post_id FROM {$wpdb->prefix}init_reactions WHERE user_id = %d ORDER BY id ASC LIMIT %d", (int) $user_id, (int) $limit )
	);

	foreach ( (array) $post_ids as $post_id ) {
		$post_id = (int) $post_id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete(
			$wpdb->prefix . 'init_reactions',
			array(
				'post_id' => $post_id,
				'user_id' => (int) $user_id,
			),
			array( '%d', '%d' )
		);
		wp_cache_delete( "user_reaction_{$post_id}_{$user_id}", 'init_review_system' );

		// Counts are rebuilt from the table (the post may no longer exist: then only the row goes).
		if ( get_post( $post_id ) ) {
			$counts = init_plugin_suite_review_system_query_reaction_counts_from_table( $post_id );
			wp_cache_set( "reaction_counts_{$post_id}", $counts, 'init_review_system', HOUR_IN_SECONDS );
			init_plugin_suite_review_system_set_reaction_counts( $post_id, $counts );
		}
	}

	return count( (array) $post_ids );
}

/**
 * Erase the member's reviews and reactions.
 *
 * @since 2.0.4
 *
 * @param string $email_address Email address.
 * @param int    $page          Page.
 * @return array
 */
function init_plugin_suite_review_system_privacy_erase( $email_address, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature of WordPress erasers.
	global $wpdb;

	$out = array(
		'items_removed'  => false,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => true,
	);

	$user_id = init_plugin_suite_review_system_privacy_user_id( $email_address );
	if ( ! $user_id ) {
		return $out;
	}

	$per_page = init_plugin_suite_review_system_privacy_per_page();

	// Reviews.
	$mode = init_plugin_suite_review_system_privacy_erase_mode( 'reviews' );
	if ( 'retain' === $mode ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}init_criteria_reviews WHERE user_id = %d", $user_id ) ) ) {
			$out['items_retained'] = true;
			$out['messages'][]     = __( 'Reviews were kept, as set by the site.', 'init-review-system' );
		}
	} else {
		$found = init_plugin_suite_review_system_privacy_erase_reviews_batch( $user_id, $mode, $per_page );
		if ( $found ) {
			$out['items_removed'] = true;
			if ( 'anonymize' === $mode ) {
				$out['messages'][] = __( 'Reviews were kept without your name, so the scores of the posts do not change.', 'init-review-system' );
			}
		}
		if ( $found >= $per_page ) {
			$out['done'] = false;
			return $out;
		}
	}

	// Reactions.
	if ( 'retain' === init_plugin_suite_review_system_privacy_erase_mode( 'reactions' ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}init_reactions WHERE user_id = %d", $user_id ) ) ) {
			$out['items_retained'] = true;
			$out['messages'][]     = __( 'Reactions were kept, as set by the site.', 'init-review-system' );
		}
	} else {
		$found = init_plugin_suite_review_system_privacy_erase_reactions_batch( $user_id, $per_page );
		if ( $found ) {
			$out['items_removed'] = true;
		}
		if ( $found >= $per_page ) {
			$out['done'] = false;
			return $out;
		}
	}

	// Replies (2.0.7).
	$mode = init_plugin_suite_review_system_privacy_erase_mode( 'replies' );
	if ( 'retain' !== $mode ) {
		$found = init_plugin_suite_review_system_privacy_erase_replies_batch( $user_id, $mode, $per_page );
		if ( $found ) {
			$out['items_removed'] = true;
		}
		if ( $found >= $per_page ) {
			$out['done'] = false;
			return $out;
		}
	} elseif ( init_plugin_suite_review_system_replies_ready() ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}init_review_replies WHERE user_id = %d LIMIT 1", $user_id ) ) ) {
			$out['items_retained'] = true;
			$out['messages'][]     = __( 'Replies to reviews were kept, as set by the site.', 'init-review-system' );
		}
	}

	// Star votes: forget who voted, the total of the post stays.
	if ( init_plugin_suite_review_system_privacy_erase_votes( $user_id ) ) {
		$out['items_removed'] = true;
	}

	return $out;
}

/**
 * Forget the star votes of a member. The totals of the posts do not change.
 *
 * @since 2.0.6
 *
 * @param int $user_id User ID.
 * @return int Votes forgotten.
 */
function init_plugin_suite_review_system_privacy_erase_votes( $user_id ) {
	global $wpdb;

	if ( ! init_plugin_suite_review_system_votes_ready() ) {
		return 0;
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$post_ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->prefix}init_review_votes WHERE user_id = %d", (int) $user_id ) );
	if ( ! $post_ids ) {
		return 0;
	}
	$deleted = (int) $wpdb->delete( init_plugin_suite_review_system_votes_table(), array( 'user_id' => (int) $user_id ), array( '%d' ) );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	foreach ( $post_ids as $post_id ) {
		wp_cache_delete( "user_vote_{$post_id}_{$user_id}", 'init_review_system' );
	}

	return $deleted;
}

// ==========================
// Deleted accounts
// ==========================

add_action( 'deleted_user', 'init_plugin_suite_review_system_privacy_deleted_user' );

/**
 * When an account is deleted, its reviews are anonymized and its reactions deleted (or as
 * set by the 'init_plugin_suite_review_system_privacy_erase_mode' filter). Before 2.0.4 they
 * kept pointing to the deleted account.
 *
 * @since 2.0.4
 *
 * @param int $user_id User ID.
 * @return void
 */
function init_plugin_suite_review_system_privacy_deleted_user( $user_id ) {
	$user_id = (int) $user_id;

	// Multisite: the user may only have been removed from this site.
	if ( $user_id <= 0 || get_userdata( $user_id ) ) {
		return;
	}

	// Bounded loops: very large histories are finished by the eraser.
	$mode = init_plugin_suite_review_system_privacy_erase_mode( 'reviews' );
	if ( 'retain' !== $mode ) {
		$i = 0;
		while ( $i++ < 20 ) {
			if ( init_plugin_suite_review_system_privacy_erase_reviews_batch( $user_id, $mode, 500 ) < 500 ) {
				break;
			}
		}
	}

	if ( 'delete' === init_plugin_suite_review_system_privacy_erase_mode( 'reactions' ) ) {
		$i = 0;
		while ( $i++ < 20 ) {
			if ( init_plugin_suite_review_system_privacy_erase_reactions_batch( $user_id, 500 ) < 500 ) {
				break;
			}
		}
	}

	$mode = init_plugin_suite_review_system_privacy_erase_mode( 'replies' );
	if ( 'retain' !== $mode ) {
		$i = 0;
		while ( $i++ < 20 ) {
			if ( init_plugin_suite_review_system_privacy_erase_replies_batch( $user_id, $mode, 500 ) < 500 ) {
				break;
			}
		}
	}

	init_plugin_suite_review_system_privacy_erase_votes( $user_id );
}

// ==========================
// Privacy policy
// ==========================

add_action( 'admin_init', 'init_plugin_suite_review_system_privacy_policy_content' );

/**
 * Suggested text for the site's privacy policy (Settings → Privacy → Policy Guide).
 *
 * @since 2.0.4
 *
 * @return void
 */
function init_plugin_suite_review_system_privacy_policy_content() {
	if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
		return;
	}

	$content  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Init Review System stores the following data about people who rate, review or react to posts. Adjust the text to match your settings (guest reviews, duplicate checks).', 'init-review-system' ) . '</p>';
	$content .= '<p>' . esc_html__( 'When you write a review, we store your scores, your text, the time and, if you are logged in, your account. To stop duplicate reviews and votes, we may keep a short code made from your IP address with the review and, for up to a week, with the post. If you are logged in, we remember the stars you gave to a post so you can change them later. Star votes of visitors are only added to the total of the post. When you react to a post while logged in, we store your reaction and the time. When you reply to a review, we store your text, the time and your account.', 'init-review-system' ) . '</p>';
	$content .= '<p>' . esc_html__( 'Logged-in members can ask us to export or erase this data. When it is erased, your reactions and the record of your star votes are deleted and your reviews and replies stay on the post without your name, so its score does not change. Reviews written as a guest are not linked to an email address, so we cannot find them for you.', 'init-review-system' ) . '</p>';

	wp_add_privacy_policy_content( 'Init Review System', wp_kses_post( $content ) );
}
