<?php
/**
 * ACF layout: Gallery
 *
 * @package WordPress
 * @subpackage AgenceCinq/Plugins/ACF/IncludeFields/Layouts
 * @author CINQ <contact@agencecinq.com> (https://agencecinq.com)
 */

namespace AgenceCinq\Plugins\ACF\IncludeFields\Layouts;

use AgenceCinq\Plugins\ACF\IncludeFields\AcfFieldHelpers;

/**
 * Gallery block layout.
 */
class Gallery {

	/**
	 * Returns the layout array for the Gallery block.
	 *
	 * @param string $key The field key prefix (e.g. 'blocks').
	 * @return array<string, mixed>
	 */
	public static function get_layout( string $key ): array {
		return array(
			'key'        => 'layout_' . $key . '_gallery',
			'name'       => 'gallery',
			'label'      => __( 'Gallery', 'agencecinq' ),
			'display'    => 'block',
			'sub_fields' => array(
				array(
					'key'        => 'field_' . $key . '_gallery_tab_content',
					'label'      => __( 'Content', 'agencecinq' ),
					'aria-label' => __( 'Content', 'agencecinq' ),
					'type'       => 'tab',
				),
				array(
					'key'        => 'field_' . $key . '_gallery_content',
					'label'      => __( 'Content', 'agencecinq' ),
					'name'       => 'content',
					'aria-label' => __( 'Content', 'agencecinq' ),
					'type'       => 'group',
					'layout'     => 'block',
					'sub_fields' => array(
						array(
							'key'         => 'field_' . $key . '_gallery_content_eyebrow',
							'label'       => __( 'Eyebrow', 'agencecinq' ),
							'name'        => 'eyebrow',
							'aria-label'  => __( 'Eyebrow', 'agencecinq' ),
							'type'        => 'text',
							'placeholder' => __( 'The theme stays in charge', 'agencecinq' ),
						),
						array(
							'key'          => 'field_' . $key . '_gallery_content_title',
							'label'        => __( 'Title', 'agencecinq' ),
							'name'         => 'title',
							'aria-label'   => __( 'Title', 'agencecinq' ),
							'type'         => 'text',
							'instructions' => __( 'Optional: without a title, the images follow the previous block.', 'agencecinq' ),
							'placeholder'  => __( '3 ways to show the same duration.', 'agencecinq' ),
						),
						array(
							'key'         => 'field_' . $key . '_gallery_content_text',
							'label'       => __( 'Text', 'agencecinq' ),
							'name'        => 'text',
							'aria-label'  => __( 'Text', 'agencecinq' ),
							'type'        => 'textarea',
							'rows'        => 3,
							'new_lines'   => '',
							'placeholder' => __( 'Enter the lead text of the block', 'agencecinq' ),
						),
						array(
							'key'        => 'field_' . $key . '_gallery_content_heading',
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
					'key'        => 'field_' . $key . '_gallery_tab_images',
					'label'      => __( 'Images', 'agencecinq' ),
					'aria-label' => __( 'Images', 'agencecinq' ),
					'type'       => 'tab',
				),
				array(
					'key'          => 'field_' . $key . '_gallery_images',
					'label'        => __( 'Images', 'agencecinq' ),
					'name'         => 'images',
					'aria-label'   => __( 'Images', 'agencecinq' ),
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Add Image', 'agencecinq' ),
					'instructions' => __( 'Three per row on desktop, in 16:10. Each alternative, in the media library, describes its image; the caption says what it shows.', 'agencecinq' ),
					'sub_fields'   => array(
						array(
							'key'             => 'field_' . $key . '_gallery_images_image',
							'label'           => __( 'Image', 'agencecinq' ),
							'name'            => 'image',
							'aria-label'      => __( 'Image', 'agencecinq' ),
							'type'            => 'image',
							'return_format'   => 'id',
							'preview_size'    => 'thumbnail',
							'required'        => 1,
							'wrapper'         => array(
								'width' => 4 * 100 / 12,
							),
							'parent_repeater' => 'field_' . $key . '_gallery_images',
						),
						array(
							'key'             => 'field_' . $key . '_gallery_images_caption',
							'label'           => __( 'Caption', 'agencecinq' ),
							'name'            => 'caption',
							'aria-label'      => __( 'Caption', 'agencecinq' ),
							'type'            => 'textarea',
							'rows'            => 2,
							'new_lines'       => '',
							'wrapper'         => array(
								'width' => 8 * 100 / 12,
							),
							'parent_repeater' => 'field_' . $key . '_gallery_images',
						),
					),
				),
				...AcfFieldHelpers::settings( $key . '_gallery' ),
			),
		);
	}
}
