<?php
/**
 * Template: one reply (override it in {theme}/init-review-system/review-reply.php).
 *
 * Vars:
 * - $reply  (array) Reply: id, review_id, user_id, content, created_at, edited_at, display_name, avatar_url,
 *                   role, role_label, can_edit, can_delete.
 * - $review (array) Review.
 *
 * Keep the data-* attributes: replies.js uses them, the classes are free.
 *
 * @package InitReviewSystem
 * @since 2.0.7
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

defined( 'ABSPATH' ) || exit;
?>

<div class="init-review-reply<?php echo $reply['role'] ? ' is-' . esc_attr( $reply['role'] ) : ''; ?>" id="review-reply-<?php echo esc_attr( $reply['review_id'] . '-' . $reply['id'] ); ?>" data-irs-reply-id="<?php echo esc_attr( $reply['id'] ); ?>">
	<img class="init-review-reply-avatar" src="<?php echo esc_url( $reply['avatar_url'] ); ?>" width="32" height="32" alt="" loading="lazy">
	<div class="init-review-reply-main">
		<div class="init-review-reply-head">
			<strong class="init-review-reply-name"><?php echo esc_html( $reply['display_name'] ); ?></strong>
			<?php if ( $reply['role_label'] ) : ?>
				<span class="init-review-reply-role"><?php echo esc_html( $reply['role_label'] ); ?></span>
			<?php endif; ?>
			<time class="init-review-reply-date" datetime="<?php echo esc_attr( mysql2date( 'c', $reply['created_at'], false ) ); ?>">
				<?php
				// translators: %s is a period of time, for example "2 days".
				echo esc_html( sprintf( __( '%s ago', 'init-review-system' ), human_time_diff( (int) mysql2date( 'U', $reply['created_at'], false ), strtotime( current_time( 'mysql' ) ) ) ) );
				?>
			</time>
			<?php if ( ! empty( $reply['edited_at'] ) ) : ?>
				<span class="init-review-reply-date"><?php esc_html_e( '(edited)', 'init-review-system' ); ?></span>
			<?php endif; ?>
		</div>
		<div class="init-review-reply-text" data-irs-text="<?php echo $reply['can_edit'] ? esc_attr( $reply['content'] ) : ''; ?>"><?php echo nl2br( esc_html( $reply['content'] ) ); ?></div>
		<?php if ( $reply['can_edit'] || $reply['can_delete'] ) : ?>
			<div class="init-review-reply-actions">
				<?php if ( $reply['can_edit'] ) : ?>
					<button type="button" data-irs-edit><?php esc_html_e( 'Edit', 'init-review-system' ); ?></button>
				<?php endif; ?>
				<?php if ( $reply['can_delete'] ) : ?>
					<button type="button" data-irs-delete><?php esc_html_e( 'Delete', 'init-review-system' ); ?></button>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
