<?php
/**
 * Catalogue
 *
 * Read model and pricing rules of the public catalogue (catalogue.v2).
 *
 * @see https://github.com/agencecinq/central-v3/blob/main/docs/api-catalogue-public.md
 *
 * @package WordPress
 * @subpackage AgenceCinq/Catalogue
 * @author CINQ <contact@agencecinq.com> (https://agencecinq.com)
 */

namespace AgenceCinq\Catalogue;

/**
 * Catalogue.
 *
 * Amounts are in euros excluding VAT. A null price is never shown as 0 €.
 * Labels and amounts follow the language of the site.
 */
class Catalogue {

	/**
	 * Price modes.
	 */
	public const FIRM  = 'ferme';
	public const FROM  = 'a_partir_de';
	public const QUOTE = 'sur_devis';

	/**
	 * Memoized instance for the request.
	 *
	 * @var self|null|false False until the first call.
	 */
	private static $instance = false;

	/**
	 * Raw payload.
	 *
	 * @var array<string, mixed>
	 */
	private array $data;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Payload of the root route.
	 */
	public function __construct( array $data ) {
		$this->data = $data;
	}

	/**
	 * Returns the catalogue for this request, or null when it is unavailable.
	 *
	 * @return self|null
	 */
	public static function instance(): ?self {
		if ( false === self::$instance ) {
			$data           = Client::get();
			self::$instance = null !== $data ? new self( $data ) : null;
		}

		return self::$instance;
	}

	/**
	 * Platforms with at least one published offer.
	 *
	 * @return array<int, array{id: string, label: string}>
	 */
	public function platforms(): array {
		return $this->list( 'platforms' );
	}

	/**
	 * Packages (socles), in the order of the API.
	 *
	 * @param string|null $platform Platform id, null for all.
	 * @return array<int, array<string, mixed>>
	 */
	public function packages( ?string $platform = null ): array {
		return $this->on_platform( $this->list( 'packages' ), $platform );
	}

	/**
	 * A package by platform and code (codes are unique per platform only).
	 *
	 * @param string $platform Platform id.
	 * @param string $code     Package code.
	 * @return array<string, mixed>|null
	 */
	public function package( string $platform, string $code ): ?array {
		foreach ( $this->packages( $platform ) as $package ) {
			if ( ( $package['code'] ?? '' ) === $code ) {
				return $package;
			}
		}

		return null;
	}

	/**
	 * Modules, in the order of the API.
	 *
	 * @param string|null $platform Platform id, null for all.
	 * @return array<int, array<string, mixed>>
	 */
	public function modules( ?string $platform = null ): array {
		return $this->on_platform( $this->list( 'modules' ), $platform );
	}

	/**
	 * Modules a package accepts, in the order of the API. The package decides, through its moduleIds.
	 *
	 * @param array<string, mixed> $package Package.
	 * @return array<int, array<string, mixed>>
	 */
	public function package_modules( array $package ): array {
		$ids = array_map( 'strval', (array) ( $package['moduleIds'] ?? array() ) );

		return array_values(
			array_filter(
				$this->modules(),
				static fn( array $module ): bool => in_array( (string) ( $module['id'] ?? '' ), $ids, true )
			)
		);
	}

	/**
	 * Modules that at least one package of a platform accepts, in the order of the API, each with the codes of
	 * those packages under packageCodes.
	 *
	 * @param string $platform Platform id.
	 * @return array<int, array<string, mixed>>
	 */
	public function platform_modules( string $platform ): array {
		$modules = array();

		foreach ( $this->packages( $platform ) as $package ) {
			foreach ( $this->package_modules( $package ) as $module ) {
				$modules[ $module['id'] ]                 ??= $module;
				$modules[ $module['id'] ]['packageCodes'][] = (string) ( $package['code'] ?? '' );
			}
		}

		$order = array_flip( array_column( $this->modules(), 'id' ) );

		uksort( $modules, static fn( $a, $b ): int => $order[ $a ] <=> $order[ $b ] );

		return array_values( $modules );
	}

	/**
	 * A package, a module or a retainer by id.
	 *
	 * @param string $id Line id.
	 * @return array<string, mixed>|null
	 */
	public function line( string $id ): ?array {
		foreach ( array( ...$this->packages(), ...$this->modules(), ...$this->retainers() ) as $line ) {
			if ( ( $line['id'] ?? '' ) === $id ) {
				return $line;
			}
		}

		return null;
	}

	/**
	 * Retainers (accompagnement), in the order of the API.
	 *
	 * @param string|null $platform Platform id, null for all.
	 * @return array<int, array<string, mixed>>
	 */
	public function retainers( ?string $platform = null ): array {
		return $this->on_platform( $this->list( 'retainers' ), $platform );
	}

	/**
	 * Lines a pricing table shows, as the catalogue holds them: the packages ticked on a platform, its
	 * retainers, or a selection of packages, modules and retainers of any platform, in the order chosen.
	 *
	 * @param string               $source   'catalogue' (packages), 'retainers' or 'selection'.
	 * @param array<string, mixed> $settings Platform, packages and lines of the block.
	 * @return array<int, array<string, mixed>>
	 */
	public function lines( string $source, array $settings ): array {
		$platform = (string) ( $settings['platform'] ?? '' );

		return match ( $source ) {
			'retainers' => $this->retainers( $platform ),
			'selection' => $this->selection( (array) ( $settings['lines'] ?? array() ) ),
			default     => self::pick( $this->packages( $platform ), 'code', (array) ( $settings['packages'] ?? array() ) ),
		};
	}

	/**
	 * Pricing cards: name, price, badge and the first four included lines, from the catalogue.
	 * The badge is the lead time of a package, the response time of a retainer, « Module » for a module.
	 * A module without included lines shows its benefit instead. The featured card shows the badge of the
	 * block instead of its own, when there is one.
	 *
	 * @param string               $source   'catalogue' (packages), 'retainers' or 'selection'.
	 * @param array<string, mixed> $settings Platform, packages, lines, featured and badge of the block.
	 * @return array<int, array<string, mixed>>
	 */
	public function tiers( string $source, array $settings ): array {
		return array_map(
			static function ( array $line ) use ( $settings ): array {
				$kind     = self::kind( $line );
				$included = array_values( array_filter( (array) ( $line['included'] ?? array() ) ) );
				$featured = ( $line['code'] ?? $line['id'] ?? '' ) === ( $settings['featured'] ?? '' );
				$badge    = $featured ? (string) ( $settings['badge'] ?? '' ) : '';

				if ( 'module' === $kind && ! $included ) {
					$included = array_values( array_filter( array( (string) ( $line['benefit'] ?? '' ) ) ) );
				}

				return array_merge(
					$line,
					array(
						'name'     => 'retainer' === $kind ? self::retainer_tier( $line ) : (string) ( $line['name'] ?? '' ),
						'price'    => 'retainer' === $kind ? self::retainer_price( $line ) : self::price( $line ),
						'included' => array_slice( $included, 0, 4 ),
						'featured' => $featured,
						'badge'    => $badge ? $badge : match ( $kind ) {
							'retainer' => self::response_time( $line ),
							'module'   => __( 'Module', 'agencecinq' ),
							default    => self::lead_time( $line ),
						},
					)
				);
			},
			$this->lines( $source, $settings )
		);
	}

	/**
	 * Price of an offer: a package and the modules it accepts, « From €9,900 excl. VAT », with the retainer that
	 * follows it « €4,900 excl. VAT, then €1,200 excl. VAT per month », or a retainer alone « From €190 excl. VAT
	 * per month ». A module the package does not accept in the catalogue is left out. Empty without a package
	 * nor a retainer.
	 *
	 * @param string|null $package_id  Package the offer starts at.
	 * @param mixed       $module_ids  Modules added to the package.
	 * @param string|null $retainer_id Retainer after the package, or alone.
	 * @return string
	 */
	public function offer( ?string $package_id, mixed $module_ids = array(), ?string $retainer_id = null ): string {
		$package  = $package_id ? $this->line( $package_id ) : null;
		$retainer = $retainer_id ? $this->line( $retainer_id ) : null;

		if ( ! $package ) {
			return $retainer ? self::retainer_from( $retainer ) : '';
		}

		$accepted = array_map( 'strval', (array) ( $package['moduleIds'] ?? array() ) );
		$lines    = array( $package );

		foreach ( (array) $module_ids as $module_id ) {
			$module = in_array( (string) $module_id, $accepted, true ) ? $this->line( (string) $module_id ) : null;

			if ( $module ) {
				$lines[] = $module;
			}
		}

		list( $amount, $mode ) = self::total( $lines );

		if ( $retainer ) {
			return sprintf(
				/* translators: 1: price of the package and its modules, 2: monthly price of the retainer. */
				_x( '%1$s, then %2$s', 'offer price', 'agencecinq' ),
				self::label( $amount, $mode, false ),
				self::retainer_price( $retainer )
			);
		}

		return self::label( $amount, self::QUOTE === $mode ? self::QUOTE : self::FROM, false );
	}

	/**
	 * Kind of a line: 'package', 'module' or 'retainer'.
	 *
	 * @param array<string, mixed> $line Package, module or retainer.
	 * @return string
	 */
	public static function kind( array $line ): string {
		if ( array_key_exists( 'monthlyPriceExclVat', $line ) ) {
			return 'retainer';
		}

		return isset( $line['code'] ) ? 'package' : 'module';
	}

	/**
	 * Price mode of a line.
	 *
	 * @param array<string, mixed> $line Package, module or retainer.
	 * @return string
	 */
	public static function mode( array $line ): string {
		return (string) ( $line['priceMode']['id'] ?? self::QUOTE );
	}

	/**
	 * Formats an amount in the language of the site: « €24,900 ».
	 *
	 * @param float $amount Amount in euros.
	 * @return string
	 */
	public static function amount( float $amount ): string {
		$decimals = floor( $amount ) === $amount ? 0 : 2;

		return sprintf(
			/* translators: %s: amount with the separators of the language, e.g. « 24,900 ». */
			_x( '€%s', 'amount in euros', 'agencecinq' ),
			number_format_i18n( $amount, $decimals )
		);
	}

	/**
	 * Formats an amount excluding VAT: « €24,900 excl. VAT ».
	 *
	 * @param float $amount Amount in euros.
	 * @return string
	 */
	public static function amount_excl_vat( float $amount ): string {
		return sprintf(
			/* translators: %s: amount, e.g. « €14,900 ». */
			_x( '%s excl. VAT', 'price long label', 'agencecinq' ),
			self::amount( $amount )
		);
	}

	/**
	 * Displayed price of a line.
	 * Long: fixed price « €14,900 excl. VAT », starting price « From €6,000 excl. VAT », on quote « On quote ».
	 * Short: fixed price « €14,900 », starting price « From €6,000 », on quote « On quote ».
	 *
	 * @param array<string, mixed> $line  Package or module.
	 * @param bool                 $short Short form, for chips and lists.
	 * @return string
	 */
	public static function price( array $line, bool $short = false ): string {
		$price = $line['priceExclVat'] ?? null;

		return self::label( is_numeric( $price ) ? (float) $price : null, self::mode( $line ), $short );
	}

	/**
	 * Tier of a retainer: « Essentiel » out of « Accompagnement Shopify · Essentiel ».
	 *
	 * @param array<string, mixed> $retainer Retainer.
	 * @return string
	 */
	public static function retainer_tier( array $retainer ): string {
		$name  = (string) ( $retainer['name'] ?? '' );
		$range = (string) ( $retainer['range'] ?? '' );

		if ( '' !== $range && str_starts_with( $name, $range ) ) {
			return trim( ltrim( substr( $name, strlen( $range ) ), " ·\u{00B7}" ) );
		}

		return $name;
	}

	/**
	 * Monthly price of a retainer: « €390 excl. VAT per month », « from €1,200 excl. VAT per month », « On quote ».
	 *
	 * @param array<string, mixed> $retainer Retainer.
	 * @return string
	 */
	public static function retainer_price( array $retainer ): string {
		$price = $retainer['monthlyPriceExclVat'] ?? null;

		if ( ! is_numeric( $price ) || self::QUOTE === self::mode( $retainer ) ) {
			return __( 'On quote', 'agencecinq' );
		}

		$amount = self::amount( (float) $price );

		if ( self::FROM === self::mode( $retainer ) ) {
			/* translators: %s: monthly amount, e.g. « €1,200 ». */
			return sprintf( _x( 'from %s excl. VAT per month', 'retainer price', 'agencecinq' ), $amount );
		}

		/* translators: %s: monthly amount, e.g. « €390 ». */
		return sprintf( _x( '%s excl. VAT per month', 'retainer price', 'agencecinq' ), $amount );
	}

	/**
	 * Lead time of a package: « 6 weeks », « After scoping » without one.
	 *
	 * @param array<string, mixed> $package Package.
	 * @return string
	 */
	public static function lead_time( array $package ): string {
		$weeks = $package['leadTimeWeeks'] ?? null;

		if ( ! is_numeric( $weeks ) ) {
			return __( 'After scoping', 'agencecinq' );
		}

		/* translators: %s: number of weeks. */
		return sprintf( _n( '%s week', '%s weeks', (int) $weeks, 'agencecinq' ), number_format_i18n( (int) $weeks ) );
	}

	/**
	 * Response time of a retainer: « Response: 3 working days », nothing without one.
	 *
	 * @param array<string, mixed> $retainer Retainer.
	 * @return string
	 */
	public static function response_time( array $retainer ): string {
		$time = trim( (string) ( $retainer['responseTime'] ?? '' ) );

		if ( '' === $time ) {
			return '';
		}

		/* translators: %s: response time, e.g. « 3 working days ». */
		return sprintf( _x( 'Response: %s', 'retainer badge', 'agencecinq' ), mb_strtolower( mb_substr( $time, 0, 1 ) ) . mb_substr( $time, 1 ) );
	}

	/**
	 * Starting price of a retainer, for an offer that is the retainer alone: « From €190 excl. VAT per month ».
	 *
	 * @param array<string, mixed> $retainer Retainer.
	 * @return string
	 */
	private static function retainer_from( array $retainer ): string {
		$price = $retainer['monthlyPriceExclVat'] ?? null;

		if ( ! is_numeric( $price ) || self::QUOTE === self::mode( $retainer ) ) {
			return __( 'On quote', 'agencecinq' );
		}

		/* translators: %s: monthly amount, e.g. « €190 ». */
		return sprintf( _x( 'From %s excl. VAT per month', 'offer price', 'agencecinq' ), self::amount( (float) $price ) );
	}

	/**
	 * Total of packages and modules, and its price mode: on quote as soon as one line is, a starting price as
	 * soon as one line is, a fixed price otherwise.
	 *
	 * @param array<int, array<string, mixed>> $lines Packages and modules.
	 * @return array{0: float|null, 1: string}
	 */
	public static function total( array $lines ): array {
		$amount = 0.0;
		$mode   = self::FIRM;

		foreach ( $lines as $line ) {
			$price = $line['priceExclVat'] ?? null;

			if ( ! is_numeric( $price ) || self::QUOTE === self::mode( $line ) ) {
				return array( null, self::QUOTE );
			}

			$amount += (float) $price;
			$mode    = self::FROM === self::mode( $line ) ? self::FROM : $mode;
		}

		return array( $amount, $mode );
	}

	/**
	 * Lines by id, in the order given. An id the catalogue no longer holds is left out.
	 *
	 * @param array<int, mixed> $ids Line ids.
	 * @return array<int, array<string, mixed>>
	 */
	private function selection( array $ids ): array {
		return array_values( array_filter( array_map( fn( $id ) => $this->line( (string) $id ), $ids ) ) );
	}

	/**
	 * Builds a price label.
	 *
	 * @param float|null $amount Amount, null on quote.
	 * @param string     $mode   Price mode.
	 * @param bool       $short  Short form.
	 * @return string
	 */
	private static function label( ?float $amount, string $mode, bool $short ): string {
		if ( null === $amount || self::QUOTE === $mode ) {
			return __( 'On quote', 'agencecinq' );
		}

		$text = $short ? self::amount( $amount ) : self::amount_excl_vat( $amount );

		if ( self::FROM === $mode ) {
			$from = $short
				/* translators: %s: amount, e.g. « €6,000 ». */
				? _x( 'From %s', 'price short label', 'agencecinq' )
				/* translators: %s: amount excluding VAT, e.g. « €6,000 excl. VAT ». */
				: _x( 'From %s', 'price long label', 'agencecinq' );

			return sprintf( $from, $text );
		}

		return $text;
	}

	/**
	 * A list from the payload, never anything else than an array of arrays.
	 *
	 * @param string $key Payload key.
	 * @return array<int, array<string, mixed>>
	 */
	private function list( string $key ): array {
		$items = $this->data[ $key ] ?? array();

		return is_array( $items ) ? array_values( array_filter( $items, 'is_array' ) ) : array();
	}

	/**
	 * Keeps the lines whose key is in a selection, in the order of the catalogue. No selection keeps them all.
	 *
	 * @param array<int, array<string, mixed>> $items     Lines.
	 * @param string                           $key       Key the selection holds: 'code' or 'id'.
	 * @param array<int, mixed>                $selection Selected values.
	 * @return array<int, array<string, mixed>>
	 */
	private static function pick( array $items, string $key, array $selection ): array {
		$selection = array_filter( array_map( 'strval', $selection ) );

		if ( ! $selection ) {
			return $items;
		}

		return array_values(
			array_filter(
				$items,
				static fn( array $item ): bool => in_array( (string) ( $item[ $key ] ?? '' ), $selection, true )
			)
		);
	}

	/**
	 * Keeps the lines of a platform.
	 *
	 * @param array<int, array<string, mixed>> $items    Lines with a category.
	 * @param string|null                      $platform Platform id, null for all.
	 * @return array<int, array<string, mixed>>
	 */
	private function on_platform( array $items, ?string $platform ): array {
		if ( null === $platform || '' === $platform ) {
			return $items;
		}

		return array_values(
			array_filter(
				$items,
				static fn( array $item ): bool => ( $item['category']['id'] ?? '' ) === $platform
			)
		);
	}
}
