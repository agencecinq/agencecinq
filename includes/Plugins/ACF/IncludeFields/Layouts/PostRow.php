<?php
/**
 * ACF layout: Post row
 *
 * @package WordPress
 * @subpackage AgenceCinq/Plugins/ACF/IncludeFields/Layouts
 * @author CINQ <contact@agencecinq.com> (https://agencecinq.com)
 */

namespace AgenceCinq\Plugins\ACF\IncludeFields\Layouts;

use AgenceCinq\Plugins\ACF\IncludeFields\AcfFieldHelpers;

/**
 * Post row block layout.
 */
class PostRow {

	/**
	 * Returns the layout array for the Post row block.
	 *
	 * @param string $key The field key prefix (e.g. 'blocks').
	 * @return array<string, mixed>
	 */
	public static function get_layout( string $key ): array {
		return array(
			'key'        => 'layout_' . $key . '_post_row',
			'name'       => 'post_row',
			'label'      => __( 'Post row', 'agencecinq' ),
			'display'    => 'block',
			'sub_fields' => array(
				array(
					'key'        => 'field_' . $key . '_post_row_tab_content',
					'label'      => __( 'Content', 'agencecinq' ),
					'aria-label' => __( 'Content', 'agencecinq' ),
					'type'       => 'tab',
				),
				array(
					'key'        => 'field_' . $key . '_post_row_content',
					'label'      => __( 'Content', 'agencecinq' ),
					'name'       => 'content',
					'aria-label' => __( 'Content', 'agencecinq' ),
					'type'       => 'group',
					'layout'     => 'block',
					'sub_fields' => array(
						array(
							'key'         => 'field_' . $key . '_post_row_content_title',
							'label'       => __( 'Title', 'agencecinq' ),
							'name'        => 'title',
							'aria-label'  => __( 'Title', 'agencecinq' ),
							'type'        => 'text',
							'placeholder' => __( 'Read next', 'agencecinq' ),
						),
						array(
							'key'        => 'field_' . $key . '_post_row_content_heading',
							'label'      => __( 'Heading', 'agencecinq' ),
							'name'       => 'heading',
							'aria-label' => __( 'Heading', 'agencecinq' ),
							'type'       => 'clone',
							'clone'      => array( 'field_clones_heading' ),
							'display'    => 'seamless',
							'layout'     => 'block',
						),
					),
				),
				array(
					'key'           => 'field_' . $key . '_post_row_posts',
					'label'         => __( 'Posts', 'agencecinq' ),
					'name'          => 'posts',
					'aria-label'    => __( 'Posts', 'agencecinq' ),
					'type'          => 'relationship',
					'post_type'     => array( 'post' ),
					'filters'       => array( 'search', 'taxonomy' ),
					'max'           => 3,
					'return_format' => 'id',
					'instructions'  => __( 'Up to three, in one row on desktop. None chosen: the three latest posts, other than the current page.', 'agencecinq' ),
				),
				...AcfFieldHelpers::settings( $key . '_post_row' ),
			),
		);
	}
}
