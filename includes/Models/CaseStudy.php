<?php
/**
 * Case Study model
 *
 * @package WordPress
 * @subpackage AgenceCinq/Models
 * @author CINQ <contact@agencecinq.com> (https://agencecinq.com)
 */

namespace AgenceCinq\Models;

use AgenceCinq\Taxonomy\CaseStudyCategory;
use Timber\Post;

/**
 * CaseStudy
 *
 * Custom Timber model for the case-study post type.
 */
class CaseStudy extends Post {

	/**
	 * Returns the client name, falling back to the post title.
	 *
	 * @return string
	 */
	public function client(): string {
		$content = $this->hero_content();
		$client  = isset( $content['client'] ) ? (string) $content['client'] : '';

		return '' !== $client ? $client : (string) $this->title();
	}

	/**
	 * Returns the platform (e.g. WordPress, Shopify).
	 *
	 * @return string
	 */
	public function platform(): string {
		$content = $this->hero_content();

		return isset( $content['platform'] ) ? (string) $content['platform'] : '';
	}

	/**
	 * Returns the delivery year.
	 *
	 * @return string
	 */
	public function year(): string {
		$content = $this->hero_content();

		return isset( $content['year'] ) ? (string) $content['year'] : '';
	}

	/**
	 * Returns the situation the client started from, the badge of its Image card.
	 *
	 * @return string
	 */
	public function situation(): string {
		return (string) ( $this->card()['situation'] ?? '' );
	}

	/**
	 * Returns the sentence of its Image card on what the site does now.
	 *
	 * @return string
	 */
	public function summary(): string {
		return (string) ( $this->card()['summary'] ?? '' );
	}

	/**
	 * Returns the screenshot of the delivered site, the after of the hero.
	 *
	 * @return int Attachment ID, 0 without one.
	 */
	public function screenshot(): int {
		return (int) ( $this->hero()['image'] ?? 0 );
	}

	/**
	 * Returns the screenshot of the site before, the before of the hero.
	 *
	 * @return int Attachment ID, 0 without one.
	 */
	public function before(): int {
		return (int) ( $this->hero()['before'] ?? 0 );
	}

	/**
	 * Returns the case studies closest to this one, newest first in each step: those sharing one of its
	 * categories, then those under the parents of these categories (the same platform), then the latest others
	 * until the count is reached.
	 *
	 * @param int $count Number of case studies to return.
	 * @return int[] Post IDs, this case study excluded.
	 */
	public function related( int $count = 3 ): array {
		$categories = wp_get_post_terms( $this->ID, CaseStudyCategory::TAXONOMY, array( 'fields' => 'ids' ) );
		$categories = is_wp_error( $categories ) ? array() : array_map( 'intval', $categories );
		$ancestors  = array();

		foreach ( $categories as $category ) {
			$ancestors = array( ...$ancestors, ...get_ancestors( $category, CaseStudyCategory::TAXONOMY, 'taxonomy' ) );
		}

		$ancestors = array_values( array_diff( array_unique( $ancestors ), $categories ) );
		$related   = array();

		foreach ( array( $categories, $ancestors, null ) as $terms ) {
			$related = array( ...$related, ...$this->query_related( $count - count( $related ), $related, $terms ) );
		}

		return $related;
	}

	/**
	 * Returns the latest case studies other than this one and the excluded ones, in the given categories (their
	 * children included) or in any.
	 *
	 * @param int        $count   Number of case studies to return.
	 * @param int[]      $exclude Post IDs already picked.
	 * @param int[]|null $terms   Category IDs, null for any category.
	 * @return int[] Post IDs.
	 */
	private function query_related( int $count, array $exclude, ?array $terms ): array {
		if ( $count < 1 || ( null !== $terms && ! count( $terms ) ) ) {
			return array();
		}

		$args = array(
			'post_type'      => 'case-study',
			'posts_per_page' => $count,
			'post__not_in'   => array( $this->ID, ...$exclude ),
			'fields'         => 'ids',
		);

		if ( null !== $terms ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded query on a handful of case studies.
				array(
					'taxonomy' => CaseStudyCategory::TAXONOMY,
					'terms'    => $terms,
				),
			);
		}

		return array_map( 'intval', get_posts( $args ) );
	}

	/**
	 * Returns the hero field group.
	 *
	 * @return array<string, mixed>
	 */
	private function hero(): array {
		$hero = $this->meta( 'hero' );

		return is_array( $hero ) ? $hero : array();
	}

	/**
	 * Returns the card field group.
	 *
	 * @return array<string, mixed>
	 */
	private function card(): array {
		$card = $this->meta( 'card' );

		return is_array( $card ) ? $card : array();
	}

	/**
	 * Returns the hero content sub group.
	 *
	 * @return array<string, mixed>
	 */
	private function hero_content(): array {
		$hero    = $this->hero();
		$content = $hero['content'] ?? array();

		return is_array( $content ) ? $content : array();
	}
}
