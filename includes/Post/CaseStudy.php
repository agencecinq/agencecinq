<?php
/**
 * Case Study post type
 *
 * @package AgenceCinq
 * @subpackage AgenceCinq/Post
 * @author CINQ <contact@agencecinq.com> (https://agencecinq.com)
 */

namespace AgenceCinq\Post;

use AgenceCinq\Service;

/**
 * CaseStudy class
 */
class CaseStudy implements Service {

	/**
	 * Option of the page whose blocks the archive shows, set in Settings > Reading like the page for posts.
	 *
	 * @var string
	 */
	public const PAGE_OPTION = 'page_for_case_studies';

	/**
	 * Runs initialization tasks.
	 *
	 * @access public
	 */
	public function run(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'admin_init', array( $this, 'register_page_setting' ) );
		add_filter( 'display_post_states', array( $this, 'display_post_states' ), 10, 2 );
		add_action( 'template_redirect', array( $this, 'redirect_page' ) );
		add_action( 'pre_get_posts', array( $this, 'unpaginate_archive' ) );
	}

	/**
	 * Returns the id of the page whose blocks the archive shows, 0 when none is set.
	 *
	 * @return int
	 */
	public static function page_id(): int {
		return absint( get_option( self::PAGE_OPTION ) );
	}

	/**
	 * Registers the case studies page in Settings > Reading, under the page for posts.
	 *
	 * @return void
	 */
	public function register_page_setting(): void {
		register_setting(
			'reading',
			self::PAGE_OPTION,
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 0,
			)
		);

		add_settings_field(
			self::PAGE_OPTION,
			__( 'Case studies page', 'agencecinq' ),
			array( $this, 'render_page_setting' ),
			'reading',
			'default',
			array( 'label_for' => self::PAGE_OPTION )
		);
	}

	/**
	 * Renders the case studies page setting.
	 *
	 * @return void
	 */
	public function render_page_setting(): void {
		wp_dropdown_pages(
			array(
				'name'              => esc_attr( self::PAGE_OPTION ),
				'id'                => esc_attr( self::PAGE_OPTION ),
				'selected'          => absint( self::page_id() ),
				'show_option_none'  => esc_html__( '&mdash; Select &mdash;', 'agencecinq' ),
				'option_none_value' => '0',
			)
		);
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'The case study archive shows the blocks of this page, which uses the Blocks template.', 'agencecinq' )
		);
	}

	/**
	 * Marks the case studies page in the list of pages, as WordPress does for the page for posts.
	 *
	 * @param array<string, string> $states Post states.
	 * @param \WP_Post              $post   Post.
	 * @return array<string, string>
	 */
	public function display_post_states( array $states, \WP_Post $post ): array {
		if ( self::page_id() === $post->ID ) {
			$states[ self::PAGE_OPTION ] = __( 'Case studies page', 'agencecinq' );
		}

		return $states;
	}

	/**
	 * Redirects the case studies page, and any page of the archive past the first, to the archive, its only address.
	 *
	 * @return void
	 */
	public function redirect_page(): void {
		$is_page  = self::page_id() && is_page( self::page_id() );
		$is_paged = is_post_type_archive( 'case-study' ) && is_paged();

		if ( $is_page || $is_paged ) {
			wp_safe_redirect( get_post_type_archive_link( 'case-study' ), 301 );
			exit;
		}
	}

	/**
	 * Keeps the archive on a single page: it shows the blocks of the case studies page, not its main query,
	 * so a paginated query would only announce pages that repeat the first.
	 *
	 * @param \WP_Query $query Query.
	 * @return void
	 */
	public function unpaginate_archive( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'case-study' ) ) {
			return;
		}

		$query->set( 'nopaging', true );
	}

	/**
	 * Registers the Case study post type.
	 *
	 * @return void
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'                     => _x( 'Case studies', 'Post type general name', 'agencecinq' ),
			'singular_name'            => _x( 'Case study', 'Post type singular name', 'agencecinq' ),
			'menu_name'                => _x( 'Case studies', 'Admin Menu text', 'agencecinq' ),
			'name_admin_bar'           => _x( 'Case study', 'Add New on Toolbar', 'agencecinq' ),
			'add_new'                  => __( 'Add New', 'agencecinq' ),
			'add_new_item'             => __( 'Add New Case study', 'agencecinq' ),
			'new_item'                 => __( 'New Case study', 'agencecinq' ),
			'edit_item'                => __( 'Edit Case study', 'agencecinq' ),
			'view_item'                => __( 'View Case study', 'agencecinq' ),
			'view_items'               => __( 'View Case studies', 'agencecinq' ),
			'all_items'                => __( 'All Case studies', 'agencecinq' ),
			'search_items'             => __( 'Search Case studies', 'agencecinq' ),
			'parent_item_colon'        => __( 'Parent Case study:', 'agencecinq' ),
			'not_found'                => __( 'No case studies found.', 'agencecinq' ),
			'not_found_in_trash'       => __( 'No case studies found in Trash.', 'agencecinq' ),
			'archives'                 => __( 'Case study archives', 'agencecinq' ),
			'attributes'               => __( 'Case study attributes', 'agencecinq' ),
			'insert_into_item'         => __( 'Insert into case study', 'agencecinq' ),
			'uploaded_to_this_item'    => __( 'Uploaded to this case study', 'agencecinq' ),
			'featured_image'           => __( 'Featured image', 'agencecinq' ),
			'set_featured_image'       => __( 'Set featured image', 'agencecinq' ),
			'remove_featured_image'    => __( 'Remove featured image', 'agencecinq' ),
			'use_featured_image'       => __( 'Use as featured image', 'agencecinq' ),
			'filter_items_list'        => __( 'Filter case studies list', 'agencecinq' ),
			'items_list_navigation'    => __( 'Case studies list navigation', 'agencecinq' ),
			'items_list'               => __( 'Case studies list', 'agencecinq' ),
			'item_published'           => __( 'Case study published.', 'agencecinq' ),
			'item_published_privately' => __( 'Case study published privately.', 'agencecinq' ),
			'item_reverted_to_draft'   => __( 'Case study reverted to draft.', 'agencecinq' ),
			'item_trashed'             => __( 'Case study trashed.', 'agencecinq' ),
			'item_scheduled'           => __( 'Case study scheduled.', 'agencecinq' ),
			'item_updated'             => __( 'Case study updated.', 'agencecinq' ),
			'item_link'                => __( 'Case study Link', 'agencecinq' ),
			'item_link_description'    => __( 'A link to a case study.', 'agencecinq' ),
		);

		register_post_type(
			'case-study',
			array(
				'labels'              => $labels,
				'label'               => __( 'Case study', 'agencecinq' ),
				'description'         => __( 'Case studies', 'agencecinq' ),
				'public'              => true,
				'hierarchical'        => false,
				'exclude_from_search' => false,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => true,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'menu_position'       => 21,
				'menu_icon'           => 'dashicons-portfolio',
				'capability_type'     => 'post',
				'supports'            => array( 'title', 'thumbnail', 'excerpt', 'revisions', 'page-attributes' ),
				'has_archive'         => true,
				'rewrite'             => array(
					'slug'       => 'case-study',
					'with_front' => false,
				),
				'query_var'           => true,
				'can_export'          => true,
				'delete_with_user'    => false,
			)
		);
	}
}
