<?php
/**
 * Settings repository: defaults, reads, sanitisation.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores every option in a single autoloaded array.
 */
class SRSZ_Settings {

	const OPTION     = 'srsz_settings';
	const GROUP      = 'srsz_settings_group';
	const CAPABILITY = 'manage_options';

	/**
	 * Memoised settings.
	 *
	 * @var array|null
	 */
	protected $cache = null;

	/**
	 * Ships the defaults on activation so the tool works before it is configured.
	 *
	 * @return void
	 */
	public static function on_activate() {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	/**
	 * Default configuration.
	 *
	 * @return array
	 */
	public static function defaults() {
		$defaults = array(
			'flow'       => array(
				'layout'         => 'stepper',
				'show_intro'     => 1,
				'show_result'    => 1,
				'methods'        => array( 'ring', 'thread' ),
				'default_method' => 'ring',
				'show_table'     => 1,
				'show_tips'      => 1,
				'show_faq'       => 0,
				'zoom_warning'   => 1,
				'unknown_device' => 'estimate',
			),
			'sizing'     => array(
				'system'        => 'iso',
				'extra_systems' => array( 'us', 'uk' ),
				'min_mm'        => 44.0,
				'max_mm'        => 72.0,
				'step_mm'       => 0.5,
				'default_mm'    => 54.0,
				'table_step'    => 2.0,
				'digits'        => 'auto',
			),
			'style'      => array(
				'primary'     => '#6E1F32',
				'primary_alt' => '#4A1622',
				'on_primary'  => '#FFFFFF',
				'accent'      => '#C8A97A',
				'text'        => '#2A1F22',
				'muted'       => '#5F4D62',
				'surface'     => '#FBF7F2',
				'background'  => '#FFFFFF',
				'border'      => '#E6DDD6',
				'ring_stroke' => '#6E1F32',
				'ring_width'  => 2,
				'ring_fill'   => 'rgba(255,255,255,0.55)',
				'board'       => 'checker',
				'radius'      => 6,
				'padding'     => 22,
				'max_width'   => 1100,
				'shadow'      => 1,
			),
			'typography' => array(
				'font_family' => '',
				'base'        => 15.0,
				'h2'          => 22.0,
				'h3'          => 16.0,
				'result'      => 34.0,
				'small'       => 12.5,
				'line_height' => 1.9,
			),
			'content'    => array(
				'title'      => '',
				'subtitle'   => '',
				'cta_enable' => 1,
				'cta_text'   => '',
				'cta_url'    => '',
				'cta_target' => 0,
				'credit'     => 0,
				'credit_text' => '',
				'credit_url' => SRSZ_PRODUCT_URL,
			),
			'schema'     => array(
				'enable'    => 1,
				'context'   => 'auto',
				'app_name'  => '',
				'howto'     => 1,
				'faq'       => 1,
				'publisher' => '',
				'faq_items' => self::default_faq(),
			),
		);

		/**
		 * Filters the plugin default settings.
		 *
		 * @param array $defaults Default settings tree.
		 */
		return apply_filters( 'srsz_default_settings', $defaults );
	}

	/**
	 * Starter FAQ entries used by the schema and the optional FAQ section.
	 *
	 * @return array
	 */
	public static function default_faq() {
		return array(
			array(
				'q' => __( 'How do I find my ring size without a ring?', 'ws-scale-ring-size' ),
				'a' => __( 'Wrap a strip of paper or a piece of thread around your finger, mark where the ends meet, then measure the length in millimetres. That number is your finger circumference; enter it in the thread tab.', 'ws-scale-ring-size' ),
			),
			array(
				'q' => __( 'How does the page know how big my screen is?', 'ws-scale-ring-size' ),
				'a' => __( 'Your browser reports the size of the screen in pixels and how densely those pixels are packed. From those two numbers the page works out how many pixels make a millimetre on your device and draws the circle at its true size. Keep the browser zoom at 100% so the result stays accurate.', 'ws-scale-ring-size' ),
			),
			array(
				'q' => __( 'When is the best time to measure?', 'ws-scale-ring-size' ),
				'a' => __( 'Measure at the end of the day at room temperature. Fingers are smaller in the morning and in the cold, and larger in heat.', 'ws-scale-ring-size' ),
			),
			array(
				'q' => __( 'I am between two sizes. Which should I order?', 'ws-scale-ring-size' ),
				'a' => __( 'Choose the larger size, especially if your knuckle is wide or the band is broad.', 'ws-scale-ring-size' ),
			),
		);
	}

	/**
	 * Returns the full settings tree, merged over the defaults.
	 *
	 * @return array
	 */
	public function all() {
		if ( null !== $this->cache ) {
			return $this->cache;
		}

		$stored   = get_option( self::OPTION, array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$defaults = self::defaults();
		$merged   = $defaults;

		foreach ( $defaults as $section => $fields ) {
			if ( isset( $stored[ $section ] ) && is_array( $stored[ $section ] ) ) {
				$merged[ $section ] = array_merge( $fields, $stored[ $section ] );
			}
		}

		/**
		 * Filters the resolved settings tree.
		 *
		 * @param array $merged Settings after merging stored values over defaults.
		 */
		$this->cache = apply_filters( 'srsz_settings', $merged );

		return $this->cache;
	}

	/**
	 * Reads one value.
	 *
	 * @param string $section  Section key.
	 * @param string $key      Field key, or null for the whole section.
	 * @param mixed  $fallback Value when the field is missing.
	 * @return mixed
	 */
	public function get( $section, $key = null, $fallback = null ) {
		$all = $this->all();

		if ( null === $key ) {
			return isset( $all[ $section ] ) ? $all[ $section ] : $fallback;
		}

		return isset( $all[ $section ][ $key ] ) ? $all[ $section ][ $key ] : $fallback;
	}

	/**
	 * Drops the memoised copy. Used after a save.
	 *
	 * @return void
	 */
	public function flush() {
		$this->cache = null;
	}

	/**
	 * Registers the option with the Settings API.
	 *
	 * @return void
	 */
	public function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitises a submitted settings tree.
	 *
	 * @param mixed $input Raw submission.
	 * @return array
	 */
	public function sanitize( $input ) {
		$defaults = self::defaults();

		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$out = $defaults;

		/* ---------- Flow ---------- */
		$flow = isset( $input['flow'] ) && is_array( $input['flow'] ) ? $input['flow'] : array();

		$layout = self::str( $flow, 'layout', 'stepper' );

		$out['flow']['layout']         = in_array( $layout, array( 'stepper', 'compact' ), true ) ? $layout : 'stepper';
		$out['flow']['show_intro']     = self::bool( $flow, 'show_intro' );
		$out['flow']['show_result']    = self::bool( $flow, 'show_result' );
		$out['flow']['show_table']     = self::bool( $flow, 'show_table' );
		$out['flow']['show_tips']      = self::bool( $flow, 'show_tips' );
		$out['flow']['show_faq']       = self::bool( $flow, 'show_faq' );
		$out['flow']['zoom_warning']   = self::bool( $flow, 'zoom_warning' );

		$unknown = self::str( $flow, 'unknown_device', 'estimate' );

		$out['flow']['unknown_device'] = in_array( $unknown, array( 'estimate', 'thread' ), true ) ? $unknown : 'estimate';

		$methods = isset( $flow['methods'] ) && is_array( $flow['methods'] ) ? $flow['methods'] : array();
		$methods = array_values( array_intersect( array( 'ring', 'thread' ), array_map( 'sanitize_key', $methods ) ) );

		if ( empty( $methods ) ) {
			$methods = array( 'ring' );
		}

		$out['flow']['methods'] = $methods;

		$default_method = sanitize_key( self::str( $flow, 'default_method', 'ring' ) );

		$out['flow']['default_method'] = in_array( $default_method, $methods, true ) ? $default_method : $methods[0];

		/* ---------- Sizing ---------- */
		$sizing  = isset( $input['sizing'] ) && is_array( $input['sizing'] ) ? $input['sizing'] : array();
		$systems = array_keys( SRSZ_Sizes::systems() );
		$system  = self::str( $sizing, 'system', 'iso' );

		$out['sizing']['system'] = in_array( $system, $systems, true ) ? $system : 'iso';

		$extra = isset( $sizing['extra_systems'] ) && is_array( $sizing['extra_systems'] ) ? $sizing['extra_systems'] : array();
		$extra = array_values( array_intersect( $systems, array_map( 'sanitize_key', $extra ) ) );
		$extra = array_values( array_diff( $extra, array( $out['sizing']['system'] ) ) );

		$out['sizing']['extra_systems'] = $extra;

		$min = self::num( $sizing, 'min_mm', 44.0, 30.0, 90.0 );
		$max = self::num( $sizing, 'max_mm', 72.0, 30.0, 110.0 );

		if ( $max - $min < 4 ) {
			$max = $min + 4;
		}

		$out['sizing']['min_mm']     = $min;
		$out['sizing']['max_mm']     = $max;
		$out['sizing']['step_mm']    = self::num( $sizing, 'step_mm', 0.5, 0.1, 5.0 );
		$out['sizing']['default_mm'] = min( $max, max( $min, self::num( $sizing, 'default_mm', 54.0, 30.0, 110.0 ) ) );
		$out['sizing']['table_step'] = self::num( $sizing, 'table_step', 2.0, 0.5, 10.0 );

		$digits = self::str( $sizing, 'digits', 'auto' );

		$out['sizing']['digits'] = in_array( $digits, array( 'auto', 'latin', 'persian', 'arabic' ), true ) ? $digits : 'auto';

		/* ---------- Style ---------- */
		$style      = isset( $input['style'] ) && is_array( $input['style'] ) ? $input['style'] : array();
		$color_keys = array( 'primary', 'primary_alt', 'on_primary', 'accent', 'text', 'muted', 'surface', 'background', 'border', 'ring_stroke' );

		foreach ( $color_keys as $key ) {
			$out['style'][ $key ] = self::color( $style, $key, $defaults['style'][ $key ] );
		}

		$out['style']['ring_fill'] = self::css_color( $style, 'ring_fill', $defaults['style']['ring_fill'] );

		$board = self::str( $style, 'board', 'checker' );

		$out['style']['board']      = in_array( $board, array( 'checker', 'plain', 'dark', 'grid' ), true ) ? $board : 'checker';
		$out['style']['ring_width'] = self::num( $style, 'ring_width', 2, 1, 12 );
		$out['style']['radius']     = self::num( $style, 'radius', 6, 0, 40 );
		$out['style']['padding']    = self::num( $style, 'padding', 22, 0, 64 );
		$out['style']['max_width']  = self::num( $style, 'max_width', 1100, 320, 2000 );
		$out['style']['shadow']     = self::bool( $style, 'shadow' );

		/* ---------- Typography ---------- */
		$typo = isset( $input['typography'] ) && is_array( $input['typography'] ) ? $input['typography'] : array();

		$out['typography']['font_family'] = self::font_family( self::str( $typo, 'font_family' ) );
		$out['typography']['base']        = self::num( $typo, 'base', 15.0, 10.0, 30.0 );
		$out['typography']['h2']          = self::num( $typo, 'h2', 22.0, 12.0, 60.0 );
		$out['typography']['h3']          = self::num( $typo, 'h3', 16.0, 10.0, 40.0 );
		$out['typography']['result']      = self::num( $typo, 'result', 34.0, 14.0, 96.0 );
		$out['typography']['small']       = self::num( $typo, 'small', 12.5, 8.0, 24.0 );
		$out['typography']['line_height'] = self::num( $typo, 'line_height', 1.9, 1.0, 3.0 );

		/* ---------- Content ---------- */
		$content = isset( $input['content'] ) && is_array( $input['content'] ) ? $input['content'] : array();

		$out['content']['title']      = sanitize_text_field( self::str( $content, 'title' ) );
		$out['content']['subtitle']   = sanitize_textarea_field( self::str( $content, 'subtitle' ) );
		$out['content']['cta_enable'] = self::bool( $content, 'cta_enable' );
		$out['content']['cta_text']   = sanitize_text_field( self::str( $content, 'cta_text' ) );
		$out['content']['cta_url']    = esc_url_raw( self::str( $content, 'cta_url' ) );
		$out['content']['cta_target'] = self::bool( $content, 'cta_target' );
		$out['content']['credit']     = self::bool( $content, 'credit' );
		$out['content']['credit_text'] = sanitize_text_field( self::str( $content, 'credit_text' ) );

		$credit_url = esc_url_raw( self::str( $content, 'credit_url' ) );

		$out['content']['credit_url'] = '' !== $credit_url ? $credit_url : SRSZ_PRODUCT_URL;

		/* ---------- Schema ---------- */
		$schema = isset( $input['schema'] ) && is_array( $input['schema'] ) ? $input['schema'] : array();

		$out['schema']['enable']    = self::bool( $schema, 'enable' );

		$context = self::str( $schema, 'context', 'auto' );

		$out['schema']['context']   = in_array( $context, array( 'auto', 'guide', 'product', 'off' ), true ) ? $context : 'auto';
		$out['schema']['howto']     = self::bool( $schema, 'howto' );
		$out['schema']['faq']       = self::bool( $schema, 'faq' );
		$out['schema']['app_name']  = sanitize_text_field( self::str( $schema, 'app_name' ) );
		$out['schema']['publisher'] = sanitize_text_field( self::str( $schema, 'publisher' ) );

		$items = array();

		if ( isset( $schema['faq_items'] ) && is_array( $schema['faq_items'] ) ) {
			foreach ( $schema['faq_items'] as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}

				$question = isset( $item['q'] ) ? sanitize_text_field( $item['q'] ) : '';
				$answer   = isset( $item['a'] ) ? sanitize_textarea_field( $item['a'] ) : '';

				if ( '' === $question || '' === $answer ) {
					continue;
				}

				$items[] = array(
					'q' => $question,
					'a' => $answer,
				);
			}
		}

		$out['schema']['faq_items'] = $items;

		$this->flush();

		/**
		 * Filters sanitised settings right before they are stored.
		 *
		 * @param array $out   Sanitised settings.
		 * @param array $input Raw submission.
		 */
		return apply_filters( 'srsz_sanitize_settings', $out, $input );
	}

	/* ------------------------------------------------------------------ */
	/* Field helpers                                                       */
	/* ------------------------------------------------------------------ */

	/**
	 * Reads a string field.
	 *
	 * @param array  $src      Source array.
	 * @param string $key      Field key.
	 * @param string $fallback Fallback value.
	 * @return string
	 */
	protected static function str( $src, $key, $fallback = '' ) {
		if ( ! isset( $src[ $key ] ) || is_array( $src[ $key ] ) ) {
			return $fallback;
		}

		return trim( (string) $src[ $key ] );
	}

	/**
	 * Reads a checkbox field.
	 *
	 * @param array  $src Source array.
	 * @param string $key Field key.
	 * @return int
	 */
	protected static function bool( $src, $key ) {
		return ( isset( $src[ $key ] ) && '' !== $src[ $key ] && '0' !== (string) $src[ $key ] ) ? 1 : 0;
	}

	/**
	 * Reads and clamps a numeric field.
	 *
	 * @param array  $src      Source array.
	 * @param string $key      Field key.
	 * @param float  $fallback Fallback value.
	 * @param float  $min      Lower bound.
	 * @param float  $max      Upper bound.
	 * @return float
	 */
	protected static function num( $src, $key, $fallback, $min, $max ) {
		if ( ! isset( $src[ $key ] ) || '' === $src[ $key ] || ! is_numeric( $src[ $key ] ) ) {
			return (float) $fallback;
		}

		return (float) min( $max, max( $min, (float) $src[ $key ] ) );
	}

	/**
	 * Reads a hex colour.
	 *
	 * @param array  $src      Source array.
	 * @param string $key      Field key.
	 * @param string $fallback Fallback colour.
	 * @return string
	 */
	protected static function color( $src, $key, $fallback ) {
		$value = sanitize_hex_color( self::str( $src, $key ) );

		return $value ? $value : $fallback;
	}

	/**
	 * Reads a colour that may also be rgb()/rgba()/transparent.
	 *
	 * @param array  $src      Source array.
	 * @param string $key      Field key.
	 * @param string $fallback Fallback colour.
	 * @return string
	 */
	protected static function css_color( $src, $key, $fallback ) {
		$value = self::str( $src, $key );

		if ( '' === $value ) {
			return $fallback;
		}

		$hex = sanitize_hex_color( $value );

		if ( $hex ) {
			return $hex;
		}

		if ( 'transparent' === strtolower( $value ) ) {
			return 'transparent';
		}

		if ( preg_match( '/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/i', $value ) ) {
			return $value;
		}

		return $fallback;
	}

	/**
	 * Keeps a font-family stack to safe characters.
	 *
	 * @param string $value Raw stack.
	 * @return string
	 */
	protected static function font_family( $value ) {
		$value = preg_replace( '/[^A-Za-z0-9\p{L}\s,\'"\-_]/u', '', (string) $value );

		return trim( (string) $value );
	}
}
