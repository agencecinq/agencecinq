<?php
/**
 * Sitemap
 *
 * @package WordPress
 * @subpackage AgenceCinq/Template
 * @author CINQ <contact@agencecinq.com> (https://agencecinq.com)
 */

namespace AgenceCinq\Template;

use WP_Post;

/**
 * Sitemap built from the published content, for the Link columns block when no menu is assigned to the
 * Sitemap Menu location: every page under its parent, then every case study and every post.
 */
class Sitemap {

	/**
	 * Returns the rubrics that have links, in the shape of the items of a menu.
	 *
	 * @return array<int, array{title: string, children: array<int, array<string, mixed>>}>
	 */
	public static function get(): array {
		$rubrics = array(
			array(
				'title'    => __( 'Pages', 'agencecinq' ),
				'children' => self::tree( self::query( 'page', 'menu_order title', 'ASC' ) ),
			),
			array(
				'title'    => __( 'Case studies', 'agencecinq' ),
				'children' => self::tree( self::query( 'case-study', 'title', 'ASC' ) ),
			),
			array(
				'title'    => __( 'Posts', 'agencecinq' ),
				'children' => self::tree( self::query( 'post', 'date', 'DESC' ) ),
			),
		);

		return array_values( array_filter( $rubrics, static fn( array $rubric ): bool => count( $rubric['children'] ) > 0 ) );
	}

	/**
	 * Returns the published posts of a type, those behind a password left out.
	 *
	 * @param string $post_type Post type.
	 * @param string $orderby   Order by.
	 * @param string $order     ASC or DESC.
	 * @return WP_Post[]
	 */
	private static function query( string $post_type, string $orderby, string $order ): array {
		return get_posts(
			array(
				'post_type'    => $post_type,
				'post_status'  => 'publish',
				'numberposts'  => -1,
				'orderby'      => $orderby,
				'order'        => $order,
				'has_password' => false,
			)
		);
	}

	/**
	 * Nests posts under their parent. A post whose parent is not listed, a draft for instance, stays at the
	 * first level, so it is never lost.
	 *
	 * @param WP_Post[] $posts     Posts.
	 * @param int       $parent_id Parent to start from.
	 * @return array<int, array<string, mixed>>
	 */
	private static function tree( array $posts, int $parent_id = 0 ): array {
		$ids   = wp_list_pluck( $posts, 'ID' );
		$items = array();

		foreach ( $posts as $post ) {
			$parent = in_array( $post->post_parent, $ids, true ) ? $post->post_parent : 0;

			if ( $parent !== $parent_id ) {
				continue;
			}

			$items[] = array(
				'title'    => get_the_title( $post ),
				'url'      => get_permalink( $post ),
				'children' => self::tree( $posts, $post->ID ),
			);
		}

		return $items;
	}
}
