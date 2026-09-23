<?php
/**
 * JSON-LD structured data for documents containing the sizer.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Emits WebApplication, HowTo and FAQPage graphs in the footer.
 */
class SRSZ_Schema {

	/**
	 * Settings repository.
	 *
	 * @var SRSZ_Settings
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param SRSZ_Settings $settings Settings repository.
	 */
	public function __construct( SRSZ_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_footer', array( $this, 'output' ), 20 );
	}

	/**
	 * Prints the graph when a sizer was rendered on this request.
	 *
	 * @return void
	 */
	public function output() {
		if ( ! SRSZ_Render::was_rendered() ) {
			return;
		}

		if ( empty( $this->settings->get( 'schema', 'enable' ) ) ) {
			return;
		}

		if ( 'off' === $this->settings->get( 'schema', 'context', 'auto' ) ) {
			return;
		}

		$graph = $this->graph();

		if ( empty( $graph ) ) {
			return;
		}

		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

		printf(
			'<script type="application/ld+json" class="srsz-schema">%s</script>',
			wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
		);
	}

	/**
	 * Which kind of document the sizer is sitting on.
	 *
	 * On a shop product the sizer is a tool that belongs to that product, so it
	 * is linked to the Product node the store already publishes rather than
	 * described as a page of its own. On a guide page it stands alone.
	 *
	 * @return string Either 'product' or 'guide'.
	 */
	protected function context() {
		$context = $this->settings->get( 'schema', 'context', 'auto' );

		if ( 'product' === $context || 'guide' === $context ) {
			return $context;
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			return 'product';
		}

		/**
		 * Filters whether the current document should be treated as a product.
		 *
		 * Useful for shop plugins other than WooCommerce.
		 *
		 * @param bool $is_product Detection result.
		 */
		if ( apply_filters( 'srsz_is_product_page', false ) ) {
			return 'product';
		}

		return 'guide';
	}

	/**
	 * The product this page is about, when there is one.
	 *
	 * @return array|null Node reference, or null.
	 */
	protected function product_reference() {
		if ( 'product' !== $this->context() ) {
			return null;
		}

		$url = $this->current_url();

		// WooCommerce and the major SEO plugins publish the Product node under
		// this id, so referencing it links the tool to the item instead of
		// repeating product markup that is already on the page.
		$reference = array( '@id' => $url . '#product' );

		/**
		 * Filters the product node the sizer points at.
		 *
		 * @param array  $reference Node reference.
		 * @param string $url       Current document URL.
		 */
		return apply_filters( 'srsz_schema_product_reference', $reference, $url );
	}

	/**
	 * Assembles the graph nodes.
	 *
	 * @return array
	 */
	protected function graph() {
		$schema    = $this->settings->get( 'schema' );
		$url       = $this->current_url();
		$publisher = '' !== $schema['publisher'] ? $schema['publisher'] : get_bloginfo( 'name' );
		$app_name  = '' !== $schema['app_name'] ? $schema['app_name'] : __( 'Ring size calculator', 'ws-scale-ring-size' );
		$language  = str_replace( '_', '-', get_locale() );
		$context   = $this->context();
		$product   = $this->product_reference();
		$graph     = array();

		$app = array(
			'@type'                  => 'WebApplication',
			'@id'                    => $url . '#srsz-app',
			'name'                   => $app_name,
			'url'                    => $url,
			'applicationCategory'    => 'UtilitiesApplication',
			'applicationSubCategory' => __( 'Ring size finder', 'ws-scale-ring-size' ),
			'operatingSystem'        => 'Web',
			'inLanguage'             => $language,
			'isAccessibleForFree'    => true,
			'browserRequirements'    => 'Requires JavaScript',
			'offers'                 => array(
				'@type'         => 'Offer',
				'price'         => '0',
				'priceCurrency' => $this->currency(),
			),
			'publisher'              => array(
				'@type' => 'Organization',
				'name'  => $publisher,
				'url'   => home_url( '/' ),
			),
			'featureList'            => array(
				__( 'Automatic screen sizing from the device resolution and pixel density', 'ws-scale-ring-size' ),
				__( 'Measure by placing a ring on the screen', 'ws-scale-ring-size' ),
				__( 'Measure the finger with thread or a paper strip', 'ws-scale-ring-size' ),
				__( 'Conversion between ISO, US, UK and Japanese sizes', 'ws-scale-ring-size' ),
			),
			'mainEntityOfPage'       => array( '@id' => $url ),
		);

		if ( $product ) {
			// The tool measures the item this page is selling, so point at the
			// Product node instead of competing with it.
			$app['about'] = $product;
		} else {
			$app['isPartOf'] = array( '@id' => home_url( '/' ) . '#website' );
		}

		$graph[] = $app;

		if ( ! empty( $schema['howto'] ) ) {
			$howto = array(
				'@type'      => 'HowTo',
				'@id'        => $url . '#srsz-howto',
				'name'       => __( 'How to find your ring size with your phone', 'ws-scale-ring-size' ),
				'inLanguage' => $language,
				'totalTime'  => 'PT1M',
				'tool'       => array(
					array(
						'@type' => 'HowToTool',
						'name'  => __( 'A ring that already fits', 'ws-scale-ring-size' ),
					),
					array(
						'@type' => 'HowToTool',
						'name'  => __( 'A phone or tablet', 'ws-scale-ring-size' ),
					),
				),
				'step'       => array(
					array(
						'@type'    => 'HowToStep',
						'position' => 1,
						'name'     => __( 'Open the page at 100% zoom', 'ws-scale-ring-size' ),
						'text'     => __( 'The page sizes itself to your screen automatically. Leave the browser zoom at 100% so the circle is drawn in real millimetres.', 'ws-scale-ring-size' ),
					),
					array(
						'@type'    => 'HowToStep',
						'position' => 2,
						'name'     => __( 'Place the ring on the circle', 'ws-scale-ring-size' ),
						'text'     => __( 'Lay the phone flat on a table and rest a ring that fits on top of the circle.', 'ws-scale-ring-size' ),
					),
					array(
						'@type'    => 'HowToStep',
						'position' => 3,
						'name'     => __( 'Match the circle to the band', 'ws-scale-ring-size' ),
						'text'     => __( 'Shrink or grow the circle until its outline sits exactly under the inside edge of the band.', 'ws-scale-ring-size' ),
					),
					array(
						'@type'    => 'HowToStep',
						'position' => 4,
						'name'     => __( 'Read the size', 'ws-scale-ring-size' ),
						'text'     => __( 'The number shown on screen is your ring size. Use it when you order.', 'ws-scale-ring-size' ),
					),
				),
			);

			if ( $product ) {
				$howto['about'] = $product;
			} else {
				$howto['mainEntityOfPage'] = array( '@id' => $url );
			}

			$graph[] = $howto;
		}

		if ( ! empty( $schema['faq'] ) && ! empty( $schema['faq_items'] ) ) {
			$questions = array();

			foreach ( $schema['faq_items'] as $item ) {
				$questions[] = array(
					'@type'          => 'Question',
					'name'           => $item['q'],
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => $item['a'],
					),
				);
			}

			if ( $product ) {
				// A shop page is an ItemPage about the product, not an FAQPage, so
				// the questions hang off the item rather than retyping the document.
				$graph[] = array(
					'@type'      => 'ItemPage',
					'@id'        => $url . '#srsz-faq',
					'url'        => $url,
					'inLanguage' => $language,
					'about'      => $product,
					'mainEntity' => $questions,
				);
			} else {
				$graph[] = array(
					'@type'      => 'FAQPage',
					'@id'        => $url . '#srsz-faq',
					'inLanguage' => $language,
					'mainEntity' => $questions,
				);
			}
		}

		/**
		 * Filters the JSON-LD graph emitted for the sizer.
		 *
		 * @param array  $graph   Graph nodes.
		 * @param string $url     Canonical URL of the current document.
		 * @param string $context Either 'product' or 'guide'.
		 */
		return apply_filters( 'srsz_schema_graph', $graph, $url, $context );
	}

	/**
	 * Canonical URL of the current document.
	 *
	 * @return string
	 */
	protected function current_url() {
		if ( is_singular() ) {
			$permalink = get_permalink();

			if ( $permalink ) {
				return $permalink;
			}
		}

		return home_url( add_query_arg( array() ) );
	}

	/**
	 * Store currency when WooCommerce is present, otherwise a neutral default.
	 *
	 * @return string
	 */
	protected function currency() {
		if ( function_exists( 'get_woocommerce_currency' ) ) {
			return get_woocommerce_currency();
		}

		return 'USD';
	}
}
