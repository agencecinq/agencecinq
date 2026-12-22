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
 * Sitemap Menu location: every page under its parent, then the case studies after their archive, then every
 * post. The styleguide and the content that Yoast SEO marks as noindex are left out.
 */
class Sitemap {

	/**
	 * Returns the rubrics that have links, in the shape of the items of a menu.
	 *
	 * @return array<int, array{title: string, children: array<int, array<string, mixed>>}>
	 */
	public static function get(): array {
		$case_studies = self::tree( self::query( 'case-study', 'title', 'ASC' ) );
		$archive_url  = get_post_type_archive_link( 'case-study' );

		// The archive is not a post, so no query returns it.
		if ( $case_studies && $archive_url ) {
			array_unshift(
				$case_studies,
				array(
					'title'    => __( 'All case studies', 'agencecinq' ),
					'url'      => $archive_url,
					'children' => array(),
				)
			);
		}

		$rubrics = array(
			array(
				'title'    => __( 'Pages', 'agencecinq' ),
				'children' => self::tree( self::query( 'page', 'menu_order title', 'ASC' ) ),
			),
			array(
				'title'    => __( 'Case studies', 'agencecinq' ),
				'children' => $case_studies,
			),
			array(
				'title'    => __( 'Posts', 'agencecinq' ),
				'children' => self::tree( self::query( 'post', 'date', 'DESC' ) ),
			),
		);

		return array_values( array_filter( $rubrics, static fn( array $rubric ): bool => count( $rubric['children'] ) > 0 ) );
	}

	/**
	 * Returns the published posts of a type to list, those behind a password left out.
	 *
	 * @param string $post_type Post type.
	 * @param string $orderby   Order by.
	 * @param string $order     ASC or DESC.
	 * @return WP_Post[]
	 */
	private static function query( string $post_type, string $orderby, string $order ): array {
		$posts = get_posts(
			array(
				'post_type'    => $post_type,
				'post_status'  => 'publish',
				'numberposts'  => -1,
				'orderby'      => $orderby,
				'order'        => $order,
				'has_password' => false,
			)
		);

		$noindex = self::noindex_ids( wp_list_pluck( $posts, 'ID' ) );

		return array_values(
			array_filter(
				$posts,
				static fn( WP_Post $post ): bool => 'page-templates/styleguide-page.php' !== get_page_template_slug( $post )
					&& ! in_array( $post->ID, $noindex, true )
			)
		);
	}

	/**
	 * Returns the posts that Yoast SEO marks as noindex, on their own or through the setting of their type.
	 *
	 * @param int[] $ids Post IDs.
	 * @return int[] None without Yoast SEO.
	 */
	private static function noindex_ids( array $ids ): array {
		if ( ! function_exists( 'YoastSEO' ) || ! $ids ) {
			return array();
		}

		// One query for all the posts. False when Yoast SEO knows none of them.
		$metas   = YoastSEO()->meta->for_posts( $ids );
		$metas   = $metas ? $metas : array();
		$noindex = array_filter( $metas, static fn( $meta ): bool => in_array( 'noindex', (array) $meta->robots, true ) );

		return array_values( array_map( static fn( $meta ): int => (int) $meta->indexable->object_id, $noindex ) );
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
