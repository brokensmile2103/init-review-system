<?php
/**
 * Template: một review (có thể override trong theme tại
 * {theme}/init-review-system/review-item.php).
 *
 * Vars:
 * - $review   (array)    Dữ liệu review (kèm display_name, avatar_url).
 * - $criteria (string[]) Danh sách tiêu chí.
 * - $post_id  (int)      ID bài viết.
 *
 * Template luôn được include bên trong scope của một hàm, nên các biến dưới
 * đây là biến cục bộ, không phải biến global.
 *
 * @package InitReviewSystem
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

defined( 'ABSPATH' ) || exit;

$user_id     = intval( $review['user_id'] ?? 0 );
$scores      = $review['criteria_scores'] ?? array();
$author_name = $review['display_name'] ?? __( 'Anonymous', 'init-review-system' );
$avatar_url  = $review['avatar_url'] ?? init_plugin_suite_review_system_get_default_avatar_url();
$criteria    = isset( $criteria ) && is_array( $criteria ) ? $criteria : array();
?>

<div class="init-review-item">
	<div class="init-review-top">
		<div class="init-review-avatar">
			<img src="<?php echo esc_url( $avatar_url ); ?>" width="48" height="48" alt="<?php echo esc_attr( $author_name ); ?>">
		</div>
		<div class="init-review-header">
			<div class="author-and-stars">
				<h3 class="author"><?php echo esc_html( $author_name ); ?></h3>
				<div class="init-review-stars">
					<?php
					$avg = floatval( $review['avg_score'] ?? 0 );
					for ( $i = 1; $i <= 5; $i++ ) :
						$active = $i <= round( $avg );
						?>
						<svg class="star <?php echo $active ? 'active' : ''; ?>" width="20" height="20" viewBox="80 -920 800 800">
							<path fill="currentColor" d="m233-120 65-281L80-590l288-25 112-265 112 265 288 25-218 189 65 281-247-149-247 149Z"></path>
						</svg>
					<?php endfor; ?>
				</div>
			</div>
			<div class="review-date">
				<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $review['created_at'] ?? 'now' ) ) ); ?>
			</div>
		</div>
	</div>

	<div class="init-review-body">
		<div class="init-review-text">
			<?php echo esc_html( $review['review_content'] ?? '' ); ?>
		</div>
		<div class="init-review-criteria-breakdown">
			<?php foreach ( $criteria as $label ) : ?>
				<?php if ( isset( $scores[ $label ] ) ) : ?>
					<span class="criteria-score">
						<strong><?php echo esc_html( $label ); ?></strong>: <?php echo esc_html( floatval( $scores[ $label ] ) ); ?> / 5
					</span><br class="visible-mobile">
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php echo init_plugin_suite_review_system_render_replies( $review ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 2.0.7: escaped in the template. ?>
	</div>
</div>
