<?php
/**
 * Template: replies under a review (override it in {theme}/init-review-system/review-replies.php).
 *
 * Vars:
 * - $review    (array)   Review.
 * - $replies   (array[]) First replies.
 * - $total     (int)     Total number of replies.
 * - $can_reply (bool)    The current member can reply.
 * - $ask_login (bool)    A visitor who can reply after logging in.
 *
 * Keep the data-* attributes: replies.js uses them, the classes are free.
 *
 * @package InitReviewSystem
 * @since 2.0.7
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

defined( 'ABSPATH' ) || exit;

$left = max( 0, $total - count( $replies ) );
?>

<div class="init-review-replies" data-irs-replies="<?php echo esc_attr( (string) absint( $review['id'] ) ); ?>">
	<div class="init-review-replies-list" data-irs-list>
		<?php
		foreach ( $replies as $reply ) {
			echo init_plugin_suite_review_system_render_reply( $reply, $review ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
		}
		?>
	</div>
	<?php if ( $left ) : ?>
		<button type="button" class="init-review-replies-more" data-irs-more="<?php echo esc_attr( (string) $left ); ?>">
			<?php
			// translators: %s is a number.
			echo esc_html( sprintf( __( 'Show more replies (%s)', 'init-review-system' ), number_format_i18n( $left ) ) );
			?>
		</button>
	<?php endif; ?>
	<?php if ( $can_reply || $ask_login ) : ?>
		<button type="button" class="init-review-reply-btn" data-irs-reply><?php esc_html_e( 'Reply', 'init-review-system' ); ?></button>
	<?php endif; ?>
</div>
