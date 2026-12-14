<?php
/**
 * ACF layout: Image cards
 *
 * @package WordPress
 * @subpackage AgenceCinq/Plugins/ACF/IncludeFields/Layouts
 * @author CINQ <contact@agencecinq.com> (https://agencecinq.com)
 */

namespace AgenceCinq\Plugins\ACF\IncludeFields\Layouts;

use AgenceCinq\Plugins\ACF\IncludeFields\AcfFieldHelpers;

/**
 * Image cards block layout.
 */
class ImageCards {

	/**
	 * Returns the layout array for the Image cards block.
	 *
	 * @param string $key The field key prefix (e.g. 'blocks').
	 * @return array<string, mixed>
	 */
	public static function get_layout( string $key ): array {
		return array(
			'key'        => 'layout_' . $key . '_image_cards',
			'name'       => 'image_cards',
			'label'      => __( 'Image cards', 'agencecinq' ),
			'display'    => 'block',
			'sub_fields' => array(
				array(
					'key'        => 'field_' . $key . '_image_cards_tab_content',
					'label'      => __( 'Content', 'agencecinq' ),
					'aria-label' => __( 'Content', 'agencecinq' ),
					'type'       => 'tab',
				),
				array(
					'key'        => 'field_' . $key . '_image_cards_content',
					'label'      => __( 'Content', 'agencecinq' ),
					'name'       => 'content',
					'aria-label' => __( 'Content', 'agencecinq' ),
					'type'       => 'group',
					'layout'     => 'block',
					'sub_fields' => array(
						array(
							'key'         => 'field_' . $key . '_image_cards_content_eyebrow',
							'label'       => __( 'Eyebrow', 'agencecinq' ),
							'name'        => 'eyebrow',
							'aria-label'  => __( 'Eyebrow', 'agencecinq' ),
							'type'        => 'text',
							'placeholder' => __( 'Case studies', 'agencecinq' ),
						),
						array(
							'key'         => 'field_' . $key . '_image_cards_content_title',
							'label'       => __( 'Title', 'agencecinq' ),
							'name'        => 'title',
							'aria-label'  => __( 'Title', 'agencecinq' ),
							'type'        => 'text',
							'placeholder' => __( 'They started from the same situation as you.', 'agencecinq' ),
						),
						array(
							'key'         => 'field_' . $key . '_image_cards_content_text',
							'label'       => __( 'Text', 'agencecinq' ),
							'name'        => 'text',
							'aria-label'  => __( 'Text', 'agencecinq' ),
							'type'        => 'textarea',
							'rows'        => 3,
							'new_lines'   => '',
							'placeholder' => __( 'Enter the lead text of the block', 'agencecinq' ),
						),
						array(
							'key'        => 'field_' . $key . '_image_cards_content_heading',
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
					'key'        => 'field_' . $key . '_image_cards_tab_cards',
					'label'      => __( 'Cards', 'agencecinq' ),
					'aria-label' => __( 'Cards', 'agencecinq' ),
					'type'       => 'tab',
				),
				array(
					'key'           => 'field_' . $key . '_image_cards_source',
					'label'         => __( 'Source', 'agencecinq' ),
					'name'          => 'source',
					'aria-label'    => __( 'Source', 'agencecinq' ),
					'type'          => 'button_group',
					'choices'       => array(
						'cases'  => __( 'Case studies', 'agencecinq' ),
						'manual' => __( 'Written cards', 'agencecinq' ),
					),
					'default_value' => 'cases',
					'return_format' => 'value',
				),
				array(
					'key'               => 'field_' . $key . '_image_cards_cases',
					'label'             => __( 'Case studies', 'agencecinq' ),
					'name'              => 'cases',
					'aria-label'        => __( 'Case studies', 'agencecinq' ),
					'type'              => 'relationship',
					'post_type'         => array( 'case-study' ),
					'filters'           => array( 'search' ),
					'return_format'     => 'id',
					'instructions'      => __( 'Three per row on desktop. None chosen: on a case study, those in the same category, then under the same parent category, then the latest; elsewhere, the three latest case studies, other than the current page. Only clients who gave their written consent. Each card shows the screenshot, the client, the situation and the summary of the case study.', 'agencecinq' ),
					'conditional_logic' => array(
						array(
							array(
								'field'    => 'field_' . $key . '_image_cards_source',
								'operator' => '!=',
								'value'    => 'manual',
							),
						),
					),
				),
				array(
					'key'               => 'field_' . $key . '_image_cards_cards',
					'label'             => __( 'Written cards', 'agencecinq' ),
					'name'              => 'cards',
					'aria-label'        => __( 'Written cards', 'agencecinq' ),
					'type'              => 'repeater',
					'layout'            => 'block',
					'button_label'      => __( 'Add Card', 'agencecinq' ),
					'instructions'      => __( 'Three per row on desktop, four when there are exactly four. The image carries information: write its alternative in the media library. Without a link, the card ends with its text.', 'agencecinq' ),
					'conditional_logic' => array(
						array(
							array(
								'field'    => 'field_' . $key . '_image_cards_source',
								'operator' => '==',
								'value'    => 'manual',
							),
						),
					),
					'sub_fields'        => array(
						array(
							'key'             => 'field_' . $key . '_image_cards_cards_image',
							'label'           => __( 'Image', 'agencecinq' ),
							'name'            => 'image',
							'aria-label'      => __( 'Image', 'agencecinq' ),
							'type'            => 'image',
							'return_format'   => 'id',
							'preview_size'    => 'medium',
							'instructions'    => __( 'Shown at 16:10.', 'agencecinq' ),
							'parent_repeater' => 'field_' . $key . '_image_cards_cards',
						),
						array(
							'key'             => 'field_' . $key . '_image_cards_cards_badge',
							'label'           => __( 'Badge', 'agencecinq' ),
							'name'            => 'badge',
							'aria-label'      => __( 'Badge', 'agencecinq' ),
							'type'            => 'text',
							'placeholder'     => __( 'Sign 1 · cost of changes', 'agencecinq' ),
							'parent_repeater' => 'field_' . $key . '_image_cards_cards',
						),
						array(
							'key'             => 'field_' . $key . '_image_cards_cards_title',
							'label'           => __( 'Title', 'agencecinq' ),
							'name'            => 'title',
							'aria-label'      => __( 'Title', 'agencecinq' ),
							'type'            => 'text',
							'required'        => 1,
							'parent_repeater' => 'field_' . $key . '_image_cards_cards',
						),
						array(
							'key'             => 'field_' . $key . '_image_cards_cards_text',
							'label'           => __( 'Text', 'agencecinq' ),
							'name'            => 'text',
							'aria-label'      => __( 'Text', 'agencecinq' ),
							'type'            => 'textarea',
							'rows'            => 3,
							'new_lines'       => '',
							'parent_repeater' => 'field_' . $key . '_image_cards_cards',
						),
						array(
							'key'             => 'field_' . $key . '_image_cards_cards_link',
							'label'           => __( 'Link', 'agencecinq' ),
							'name'            => 'link',
							'aria-label'      => __( 'Link', 'agencecinq' ),
							'type'            => 'link',
							'return_format'   => 'array',
							'instructions'    => __( 'Optional. Its label reads on its own.', 'agencecinq' ),
							'parent_repeater' => 'field_' . $key . '_image_cards_cards',
						),
					),
				),
				...AcfFieldHelpers::settings( $key . '_image_cards' ),
			),
		);
	}
}
