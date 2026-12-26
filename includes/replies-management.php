<?php
/**
 * Manage Reviews → Replies (2.0.7): list, search, reply and delete.
 *
 * @package InitReviewSystem
 * @since 2.0.7
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL of the Replies tab.
 *
 * @since 2.0.7
 *
 * @param int $review_id Only the replies of this review (0 = all).
 * @return string
 */
function init_plugin_suite_review_system_replies_url( $review_id = 0 ) {
	return init_plugin_suite_review_system_management_url( array_filter( array( 'view' => 'replies', 'review' => absint( $review_id ) ) ) );
}

/**
 * Tabs of the Manage Reviews screen.
 *
 * @since 2.0.7
 *
 * @param string $current 'reviews' or 'replies'.
 * @return void
 */
function init_plugin_suite_review_system_render_management_tabs( $current ) {
	if ( ! init_plugin_suite_review_system_replies_ready() ) {
		return;
	}
	$tabs = array(
		'reviews' => array( init_plugin_suite_review_system_management_url(), __( 'Reviews', 'init-review-system' ) ),
		'replies' => array( init_plugin_suite_review_system_replies_url(), __( 'Replies', 'init-review-system' ) ),
	);
	echo '<nav class="nav-tab-wrapper" style="margin-bottom:12px">';
	foreach ( $tabs as $key => $tab ) {
		printf( '<a href="%1$s" class="nav-tab%2$s">%3$s</a>', esc_url( $tab[0] ), $key === $current ? ' nav-tab-active' : '', esc_html( $tab[1] ) );
	}
	echo '</nav>';
}

add_action( 'admin_init', 'init_plugin_suite_review_system_handle_replies_actions' );

/**
 * Add and delete replies from the Replies tab, then go back to it.
 *
 * @since 2.0.7
 *
 * @return void
 */
function init_plugin_suite_review_system_handle_replies_actions() {
	if ( ! init_plugin_suite_review_system_is_management_request() || ! isset( $_POST['irs_replies_action'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'irs_replies' );

	$action    = sanitize_key( wp_unslash( $_POST['irs_replies_action'] ) );
	$review_id = isset( $_POST['review'] ) ? absint( $_POST['review'] ) : 0;
	$args      = array();

	if ( 'add' === $action ) {
		$text   = isset( $_POST['content'] ) ? sanitize_textarea_field( wp_unslash( $_POST['content'] ) ) : '';
		$result = init_plugin_suite_review_system_add_reply( $review_id, $text );
		if ( is_wp_error( $result ) ) {
			set_transient( 'irs_reply_error_' . get_current_user_id(), $result->get_error_message(), MINUTE_IN_SECONDS );
			$args['irs_replies'] = 'error';
		} else {
			$args['irs_replies'] = 'added';
		}
	} elseif ( 'delete' === $action ) {
		$ids                 = isset( $_POST['replies'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['replies'] ) ) : array();
		$args['irs_replies'] = 'deleted';
		$args['irs_count']   = init_plugin_suite_review_system_delete_replies( $ids );
	}

	$back = wp_get_referer();
	$back = $back ? remove_query_arg( array( 'irs_replies', 'irs_count' ), $back ) : init_plugin_suite_review_system_replies_url( $review_id );
	wp_safe_redirect( add_query_arg( $args, $back ) );
	exit;
}

/**
 * The Replies tab.
 *
 * @since 2.0.7
 *
 * @return void
 */
function init_plugin_suite_review_system_render_replies_page() {
	global $wpdb;

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read only.
	$review_id = isset( $_GET['review'] ) ? absint( $_GET['review'] ) : 0;
	$search    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$paged     = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$notice    = isset( $_GET['irs_replies'] ) ? sanitize_key( wp_unslash( $_GET['irs_replies'] ) ) : '';
	$count     = isset( $_GET['irs_count'] ) ? absint( $_GET['irs_count'] ) : 0;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$rows     = array();
	$total    = 0;
	$per_page = 20;
	$table    = init_plugin_suite_review_system_replies_table();
	$review   = $review_id ? init_plugin_suite_review_system_get_review_by_id( $review_id ) : null;

	if ( init_plugin_suite_review_system_replies_ready() ) {
		$where = $review_id ? $wpdb->prepare( 'WHERE review_id = %d', $review_id ) : 'WHERE 1=1';
		if ( '' !== $search ) {
			$where .= $wpdb->prepare( ' AND content LIKE %s', '%' . $wpdb->esc_like( $search ) . '%' );
		}
		// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where is prepared above.
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where}" );
		$rows  = $total ? (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} {$where} ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, ( $paged - 1 ) * $per_page ), ARRAY_A ) : array();

		$reviews = array();
		$ids     = array_unique( array_map( 'intval', wp_list_pluck( $rows, 'review_id' ) ) );
		if ( $ids ) {
			$in = implode( ',', $ids );
			foreach ( (array) $wpdb->get_results( "SELECT id, post_id, user_id, review_content FROM {$wpdb->prefix}init_criteria_reviews WHERE id IN ({$in})", ARRAY_A ) as $r ) {
				$reviews[ (int) $r['id'] ] = $r;
			}
		}
		// phpcs:enable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		if ( $rows ) {
			cache_users( array_filter( array_unique( array_map( 'intval', wp_list_pluck( $rows, 'user_id' ) ) ) ) );
			_prime_post_caches( array_unique( array_map( 'intval', wp_list_pluck( $rows, 'post_id' ) ) ), false, false );
		}
	}

	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Manage Reviews', 'init-review-system' ); ?></h1>
		<?php
		if ( 'added' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Reply sent.', 'init-review-system' ) . '</p></div>';
		} elseif ( 'deleted' === $notice ) {
			// translators: %s is the number of replies deleted.
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%s reply deleted.', '%s replies deleted.', $count, 'init-review-system' ), number_format_i18n( $count ) ) ) . '</p></div>';
		} elseif ( 'error' === $notice ) {
			$error = (string) get_transient( 'irs_reply_error_' . get_current_user_id() );
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $error ? $error : __( 'Something went wrong. Please try again.', 'init-review-system' ) ) . '</p></div>';
		}
		init_plugin_suite_review_system_render_management_tabs( 'replies' );
		?>

		<?php if ( $review ) : ?>
			<?php $author = (int) $review['user_id'] ? get_userdata( (int) $review['user_id'] ) : false; ?>
			<div class="card" style="max-width:900px;margin-bottom:16px">
				<p>
					<strong><?php echo esc_html( $author ? $author->display_name : __( 'Guest', 'init-review-system' ) ); ?></strong>
					· <?php echo esc_html( number_format_i18n( (float) $review['avg_score'], 1 ) ); ?>/5
					· <a href="<?php echo esc_url( (string) get_permalink( (int) $review['post_id'] ) ); ?>" target="_blank"><?php echo esc_html( get_the_title( (int) $review['post_id'] ) ); ?></a>
				</p>
				<p><?php echo nl2br( esc_html( (string) $review['review_content'] ) ); ?></p>
				<?php if ( init_plugin_suite_review_system_can_reply( $review ) ) : ?>
					<form method="post" action="<?php echo esc_url( init_plugin_suite_review_system_replies_url( $review_id ) ); ?>">
						<?php wp_nonce_field( 'irs_replies' ); ?>
						<input type="hidden" name="irs_replies_action" value="add">
						<input type="hidden" name="review" value="<?php echo esc_attr( (string) $review_id ); ?>">
						<textarea name="content" rows="3" class="large-text" required maxlength="<?php echo esc_attr( (string) init_plugin_suite_review_system_reply_max_length() ); ?>" placeholder="<?php esc_attr_e( 'Write a reply...', 'init-review-system' ); ?>"></textarea>
						<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Send', 'init-review-system' ); ?></button></p>
					</form>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<form method="get" class="search-form" style="margin-bottom:10px">
			<input type="hidden" name="page" value="<?php echo esc_attr( INIT_PLUGIN_SUITE_RS_MANAGEMENT_PAGE ); ?>">
			<input type="hidden" name="view" value="replies">
			<?php if ( $review_id ) : ?>
				<input type="hidden" name="review" value="<?php echo esc_attr( (string) $review_id ); ?>">
			<?php endif; ?>
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search content...', 'init-review-system' ); ?>">
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'init-review-system' ); ?></button>
			<?php if ( $review_id || '' !== $search ) : ?>
				<a class="button" href="<?php echo esc_url( init_plugin_suite_review_system_replies_url() ); ?>"><?php esc_html_e( 'Clear', 'init-review-system' ); ?></a>
			<?php endif; ?>
		</form>

		<?php if ( ! $rows ) : ?>
			<p><?php esc_html_e( 'No replies found.', 'init-review-system' ); ?></p>
		<?php else : ?>
			<form method="post" onsubmit="return confirm('<?php echo esc_attr( esc_js( __( 'Delete the selected replies?', 'init-review-system' ) ) ); ?>')">
				<?php wp_nonce_field( 'irs_replies' ); ?>
				<input type="hidden" name="irs_replies_action" value="delete">
				<input type="hidden" name="review" value="<?php echo esc_attr( (string) $review_id ); ?>">
				<table class="wp-list-table widefat striped">
					<thead>
						<tr>
							<td class="manage-column column-cb check-column"><input type="checkbox" id="cb-select-all-1" aria-label="<?php esc_attr_e( 'Select all', 'init-review-system' ); ?>"></td>
							<th><?php esc_html_e( 'Reply', 'init-review-system' ); ?></th>
							<th><?php esc_html_e( 'User', 'init-review-system' ); ?></th>
							<th><?php esc_html_e( 'Review', 'init-review-system' ); ?></th>
							<th><?php esc_html_e( 'Date', 'init-review-system' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rows as $row ) : ?>
							<?php
							$user   = (int) $row['user_id'] ? get_userdata( (int) $row['user_id'] ) : false;
							$parent = $reviews[ (int) $row['review_id'] ] ?? null;
							?>
							<tr>
								<th class="check-column"><input type="checkbox" name="replies[]" value="<?php echo esc_attr( $row['id'] ); ?>"></th>
								<td><?php echo nl2br( esc_html( $row['content'] ) ); ?></td>
								<td>
									<?php if ( $user ) : ?>
										<a href="<?php echo esc_url( (string) get_edit_user_link( $user->ID ) ); ?>"><?php echo esc_html( $user->display_name ); ?></a>
									<?php else : ?>
										<?php esc_html_e( 'Anonymous', 'init-review-system' ); ?>
									<?php endif; ?>
								</td>
								<td>
									<a href="<?php echo esc_url( init_plugin_suite_review_system_replies_url( (int) $row['review_id'] ) ); ?>"><?php echo esc_html( $parent ? wp_trim_words( (string) $parent['review_content'], 12 ) : '#' . (int) $row['review_id'] ); ?></a>
									<br><small><?php echo esc_html( get_the_title( (int) $row['post_id'] ) ); ?></small>
								</td>
								<td><?php echo esc_html( mysql2date( 'Y/m/d g:i A', $row['created_at'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<div class="tablenav bottom">
					<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete selected', 'init-review-system' ); ?></button>
					<?php
					$links = paginate_links(
						array(
							'base'    => remove_query_arg( array( 'irs_replies', 'irs_count' ), add_query_arg( 'paged', '%#%' ) ),
							'format'  => '',
							'total'   => (int) ceil( $total / $per_page ),
							'current' => $paged,
						)
					);
					if ( $links ) {
						echo '<div class="tablenav-pages">' . wp_kses_post( $links ) . '</div>';
					}
					?>
				</div>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
