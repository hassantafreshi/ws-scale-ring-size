<?php
/**
 * Front-end markup for the ring sizer.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns settings plus per-instance attributes into HTML.
 */
class SRSZ_Render {

	/**
	 * Settings repository.
	 *
	 * @var SRSZ_Settings
	 */
	protected $settings;

	/**
	 * Instance counter, used for unique ids.
	 *
	 * @var int
	 */
	protected static $count = 0;

	/**
	 * True once an instance has been rendered on the current request.
	 *
	 * @var bool
	 */
	protected static $rendered = false;

	/**
	 * Constructor.
	 *
	 * @param SRSZ_Settings $settings Settings repository.
	 */
	public function __construct( SRSZ_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Whether the sizer has been rendered on this request.
	 *
	 * @return bool
	 */
	public static function was_rendered() {
		return self::$rendered;
	}

	/**
	 * Attributes a block, shortcode or page builder may override.
	 *
	 * @return array
	 */
	public static function default_atts() {
		return array(
			'layout'         => '',
			'show_intro'     => '',
			'show_result'    => '',
			'show_table'     => '',
			'show_tips'      => '',
			'show_faq'       => '',
			'methods'        => '',
			'title'          => '',
			'subtitle'       => '',
			'cta_text'       => '',
			'cta_url'        => '',
			'primary'        => '',
			'class'          => '',
		);
	}

	/**
	 * Resolves per-instance attributes over the saved settings.
	 *
	 * @param array $atts Raw attributes.
	 * @return array Config tree with 'flow', 'sizing', 'style', 'typography', 'content'.
	 */
	public function resolve( $atts ) {
		$atts   = wp_parse_args( is_array( $atts ) ? $atts : array(), self::default_atts() );
		$config = $this->settings->all();

		$bool_map = array(
			'show_intro'     => 'show_intro',
			'show_result'    => 'show_result',
			'show_table'     => 'show_table',
			'show_tips'      => 'show_tips',
			'show_faq'       => 'show_faq',
		);

		foreach ( $bool_map as $att => $key ) {
			if ( '' !== $atts[ $att ] && null !== $atts[ $att ] ) {
				$config['flow'][ $key ] = self::truthy( $atts[ $att ] ) ? 1 : 0;
			}
		}

		if ( in_array( $atts['layout'], array( 'stepper', 'compact' ), true ) ) {
			$config['flow']['layout'] = $atts['layout'];
		}

		if ( '' !== $atts['methods'] ) {
			$methods = is_array( $atts['methods'] ) ? $atts['methods'] : explode( ',', (string) $atts['methods'] );
			$methods = array_values( array_intersect( array( 'ring', 'thread' ), array_map( 'sanitize_key', array_map( 'trim', $methods ) ) ) );

			if ( ! empty( $methods ) ) {
				$config['flow']['methods'] = $methods;

				if ( ! in_array( $config['flow']['default_method'], $methods, true ) ) {
					$config['flow']['default_method'] = $methods[0];
				}
			}
		}

		foreach ( array( 'title', 'subtitle', 'cta_text' ) as $key ) {
			if ( '' !== $atts[ $key ] ) {
				$config['content'][ $key ] = sanitize_text_field( $atts[ $key ] );
			}
		}

		if ( '' !== $atts['cta_url'] ) {
			$config['content']['cta_url'] = esc_url_raw( $atts['cta_url'] );
		}

		$primary = sanitize_hex_color( (string) $atts['primary'] );

		if ( $primary ) {
			$config['style']['primary']     = $primary;
			$config['style']['ring_stroke'] = $primary;
		}

		// The compact layout is the measuring tool on its own.
		if ( 'compact' === $config['flow']['layout'] ) {
			$config['flow']['show_intro']  = 0;
			$config['flow']['show_result'] = 0;
		}

		$config['_atts'] = $atts;

		/**
		 * Filters the resolved per-instance configuration.
		 *
		 * @param array $config Resolved configuration.
		 * @param array $atts   Raw instance attributes.
		 */
		return apply_filters( 'srsz_instance_config', $config, $atts );
	}

	/**
	 * Renders one sizer instance.
	 *
	 * @param array $atts Instance attributes.
	 * @return string HTML.
	 */
	public function render( $atts = array() ) {
		$config = $this->resolve( $atts );
		$flow   = $config['flow'];
		$sizing = $config['sizing'];

		self::$count++;
		self::$rendered = true;

		$uid     = 'srsz-' . self::$count;
		$compact = 'compact' === $flow['layout'];
		$panels  = $this->panel_order( $flow );

		$classes = array(
			'srsz',
			'srsz--' . $flow['layout'],
			'srsz--board-' . $config['style']['board'],
		);

		if ( ! empty( $config['style']['shadow'] ) ) {
			$classes[] = 'srsz--shadow';
		}

		if ( is_rtl() ) {
			$classes[] = 'srsz--rtl';
		}

		$extra = isset( $config['_atts']['class'] ) ? $config['_atts']['class'] : '';

		if ( $extra ) {
			$classes[] = sanitize_html_class( str_replace( ' ', '-', $extra ) );
		}

		ob_start();
		?>
		<div id="<?php echo esc_attr( $uid ); ?>" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( $this->css_vars( $config ) ); ?>" data-srsz-root>
			<script type="application/json" class="srsz-config"><?php echo wp_json_encode( $this->js_config( $config ) ); ?></script>

			<div class="srsz__inner">
				<?php $this->head( $config ); ?>

				<?php if ( ! $compact && count( $panels ) > 1 ) : ?>
					<ol class="srsz__stepper" data-srsz-stepper>
						<?php foreach ( $panels as $index => $panel ) : ?>
							<li class="srsz__step-item">
								<button type="button" class="srsz__step<?php echo 0 === $index ? ' is-active' : ''; ?>" data-srsz-step="<?php echo esc_attr( $panel ); ?>" aria-current="<?php echo 0 === $index ? 'step' : 'false'; ?>">
									<span class="srsz__step-dot" aria-hidden="true"><?php echo esc_html( number_format_i18n( $index + 1 ) ); ?></span>
									<span class="srsz__step-label"><?php echo esc_html( $this->panel_label( $panel ) ); ?></span>
								</button>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>

				<div class="srsz__alerts" data-srsz-alerts>
					<?php if ( ! empty( $flow['zoom_warning'] ) ) : ?>
						<p class="srsz__alert srsz__alert--warn" data-srsz-zoom hidden>
							<?php echo esc_html__( 'Your browser is not at 100% zoom. Reset it so the circle matches real millimetres — on a phone pinch back out, on a desktop press Ctrl and 0.', 'ws-scale-ring-size' ); ?>
						</p>
					<?php endif; ?>
				</div>

				<div class="srsz__panels">
					<?php
					foreach ( $panels as $index => $panel ) {
						$method = 'panel_' . $panel;

						if ( ! method_exists( $this, $method ) ) {
							continue;
						}

						printf(
							'<section class="srsz__panel" data-srsz-panel="%1$s" aria-label="%2$s"%3$s>',
							esc_attr( $panel ),
							esc_attr( $this->panel_label( $panel ) ),
							0 === $index ? '' : ' hidden'
						);

						$this->$method( $config );

						echo '</section>';
					}
					?>
				</div>
			</div>

			<?php
			if ( ! empty( $flow['show_table'] ) ) {
				$this->section_table( $config );
			}

			if ( ! empty( $flow['show_tips'] ) ) {
				$this->section_tips( $config );
			}

			if ( ! empty( $flow['show_faq'] ) ) {
				$this->section_faq( $config );
			}

			$this->credit( $config );
			?>
		</div>
		<?php

		$html = (string) ob_get_clean();

		/**
		 * Filters the rendered sizer markup.
		 *
		 * @param string $html   Markup.
		 * @param array  $config Resolved configuration.
		 */
		return apply_filters( 'srsz_render', $html, $config );
	}

	/* ------------------------------------------------------------------ */
	/* Panels                                                              */
	/* ------------------------------------------------------------------ */

	/**
	 * Which panels are shown, in order.
	 *
	 * @param array $flow Flow settings.
	 * @return array
	 */
	protected function panel_order( $flow ) {
		$panels = array();

		if ( ! empty( $flow['show_intro'] ) ) {
			$panels[] = 'intro';
		}

		$panels[] = 'measure';

		if ( ! empty( $flow['show_result'] ) ) {
			$panels[] = 'result';
		}

		return $panels;
	}

	/**
	 * Human label for a panel.
	 *
	 * @param string $panel Panel slug.
	 * @return string
	 */
	protected function panel_label( $panel ) {
		$labels = array(
			'intro'   => __( 'How it works', 'ws-scale-ring-size' ),
			'measure' => __( 'Measure', 'ws-scale-ring-size' ),
			'result'  => __( 'Your size', 'ws-scale-ring-size' ),
		);

		return isset( $labels[ $panel ] ) ? $labels[ $panel ] : $panel;
	}

	/**
	 * Title and subtitle.
	 *
	 * @param array $config Configuration.
	 * @return void
	 */
	protected function head( $config ) {
		$title    = '' !== $config['content']['title'] ? $config['content']['title'] : __( 'Find your ring size with your phone', 'ws-scale-ring-size' );
		$subtitle = '' !== $config['content']['subtitle'] ? $config['content']['subtitle'] : __( 'The page sizes itself to your screen automatically. Lay a ring you already own on the circle, or measure your finger with a piece of thread.', 'ws-scale-ring-size' );

		if ( '' === trim( $title ) && '' === trim( $subtitle ) ) {
			return;
		}
		?>
		<div class="srsz__head">
			<?php if ( '' !== trim( $title ) ) : ?>
				<h2 class="srsz__title"><?php echo esc_html( $title ); ?></h2>
			<?php endif; ?>
			<?php if ( '' !== trim( $subtitle ) ) : ?>
				<p class="srsz__subtitle"><?php echo esc_html( $subtitle ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Intro panel.
	 *
	 * @param array $config Configuration.
	 * @return void
	 */
	protected function panel_intro( $config ) {
		$steps = array(
			array(
				'title' => __( 'Find a ring that already fits', 'ws-scale-ring-size' ),
				'text'  => __( 'One you wear on the finger you are buying for. The page sizes itself to your screen on its own, so there is nothing to set up.', 'ws-scale-ring-size' ),
			),
			array(
				'title' => __( 'Put a ring on the circle', 'ws-scale-ring-size' ),
				'text'  => __( 'Lay your phone flat on a table and place a ring that fits the right finger on top of the circle.', 'ws-scale-ring-size' ),
			),
			array(
				'title' => __( 'Shrink the circle to the inner edge', 'ws-scale-ring-size' ),
				'text'  => __( 'When the outline disappears exactly under the inside edge of the band, the number on screen is your size.', 'ws-scale-ring-size' ),
			),
		);
		?>
		<div class="srsz__cols">
			<div class="srsz__col">
				<ol class="srsz__howto">
					<?php foreach ( $steps as $index => $step ) : ?>
						<li class="srsz__howto-item">
							<span class="srsz__howto-num" aria-hidden="true"><?php echo esc_html( number_format_i18n( $index + 1 ) ); ?></span>
							<span class="srsz__howto-body">
								<strong class="srsz__howto-title"><?php echo esc_html( $step['title'] ); ?></strong>
								<span class="srsz__howto-text"><?php echo esc_html( $step['text'] ); ?></span>
							</span>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
			<div class="srsz__col srsz__col--aside">
				<div class="srsz__figure">
					<?php $this->illustration(); ?>
					<p class="srsz__figure-caption"><?php echo esc_html__( 'Place the ring on the circle, then shrink the circle until it hides underneath.', 'ws-scale-ring-size' ); ?></p>
				</div>
			</div>
		</div>

		<div class="srsz__actions">
			<button type="button" class="srsz__btn srsz__btn--primary" data-srsz-next>
				<?php echo esc_html__( 'Start measuring', 'ws-scale-ring-size' ); ?>
			</button>
			<?php if ( in_array( 'thread', $config['flow']['methods'], true ) ) : ?>
				<button type="button" class="srsz__btn srsz__btn--link" data-srsz-goto="measure" data-srsz-method="thread">
					<?php echo esc_html__( 'I have no ring — measure with thread', 'ws-scale-ring-size' ); ?>
				</button>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Measuring panel.
	 *
	 * @param array $config Configuration.
	 * @return void
	 */
	protected function panel_measure( $config ) {
		$flow    = $config['flow'];
		$methods = $flow['methods'];
		$compact = 'compact' === $flow['layout'];
		$has_ring   = in_array( 'ring', $methods, true );
		$has_thread = in_array( 'thread', $methods, true );
		$tabbed     = $has_ring && $has_thread;
		$ring_id    = wp_unique_id( 'srsz-ring-' );
		$thread_id  = wp_unique_id( 'srsz-thread-panel-' );
		$ring_tab   = $ring_id . '-tab';
		$thread_tab = $thread_id . '-tab';
		?>
		<?php if ( $tabbed ) : ?>
			<div class="srsz__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Measuring method', 'ws-scale-ring-size' ); ?>">
				<button type="button" class="srsz__tab" role="tab" id="<?php echo esc_attr( $ring_tab ); ?>" aria-controls="<?php echo esc_attr( $ring_id ); ?>" data-srsz-tab="ring" aria-selected="<?php echo 'ring' === $flow['default_method'] ? 'true' : 'false'; ?>">
					<?php echo esc_html__( 'With a ring', 'ws-scale-ring-size' ); ?>
				</button>
				<button type="button" class="srsz__tab" role="tab" id="<?php echo esc_attr( $thread_tab ); ?>" aria-controls="<?php echo esc_attr( $thread_id ); ?>" data-srsz-tab="thread" aria-selected="<?php echo 'thread' === $flow['default_method'] ? 'true' : 'false'; ?>">
					<?php echo esc_html__( 'With thread', 'ws-scale-ring-size' ); ?>
				</button>
			</div>
		<?php endif; ?>

		<?php if ( $has_ring ) : ?>
			<div class="srsz__method" id="<?php echo esc_attr( $ring_id ); ?>" data-srsz-method-panel="ring"<?php echo $tabbed ? ' role="tabpanel" aria-labelledby="' . esc_attr( $ring_tab ) . '"' : ''; ?><?php echo 'ring' === $flow['default_method'] ? '' : ' hidden'; ?>>
				<div class="srsz__cols">
					<div class="srsz__col">
						<div class="srsz__board-wrap">
							<div class="srsz__board" data-srsz-board>
								<div class="srsz__circle" data-srsz-circle>
									<span class="srsz__circle-value" data-srsz-out="size-short"></span>
									<span class="srsz__circle-handle" data-srsz-circle-handle aria-hidden="true"></span>
								</div>
							</div>

							<div class="srsz__field">
								<input type="range" class="srsz__range" data-srsz-mm-range
									min="<?php echo esc_attr( $config['sizing']['min_mm'] ); ?>"
									max="<?php echo esc_attr( $config['sizing']['max_mm'] ); ?>"
									step="<?php echo esc_attr( $config['sizing']['step_mm'] ); ?>"
									value="<?php echo esc_attr( $config['sizing']['default_mm'] ); ?>"
									aria-label="<?php esc_attr_e( 'Ring inner circumference', 'ws-scale-ring-size' ); ?>">
							</div>

							<div class="srsz__readout">
								<button type="button" class="srsz__icon-btn" data-srsz-mm-step="-1" aria-label="<?php esc_attr_e( 'Smaller', 'ws-scale-ring-size' ); ?>">&minus;</button>
								<div class="srsz__readout-main">
									<span class="srsz__readout-label"><?php echo esc_html__( 'Your size', 'ws-scale-ring-size' ); ?></span>
									<output class="srsz__readout-value" data-srsz-out="size" aria-live="polite"></output>
								</div>
								<button type="button" class="srsz__icon-btn" data-srsz-mm-step="1" aria-label="<?php esc_attr_e( 'Larger', 'ws-scale-ring-size' ); ?>">+</button>
							</div>

							<p class="srsz__note" data-srsz-out="dims"></p>
						</div>
					</div>

					<div class="srsz__col srsz__col--aside">
						<div class="srsz__screen-panel" data-srsz-screen>
							<p class="srsz__screen-title">
								<span class="srsz__screen-dot" aria-hidden="true"></span>
								<span data-srsz-out="screen-title"><?php echo esc_html__( 'Screen detected automatically', 'ws-scale-ring-size' ); ?></span>
							</p>
							<p class="srsz__note" data-srsz-out="ppmm"></p>
						</div>
						<p class="srsz__hint">
							<?php echo esc_html__( 'Lay the phone flat and rest the ring on the circle without pressing. Looking at the screen from an angle skews the result.', 'ws-scale-ring-size' ); ?>
						</p>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $has_thread ) : ?>
			<div class="srsz__method" id="<?php echo esc_attr( $thread_id ); ?>" data-srsz-method-panel="thread"<?php echo $tabbed ? ' role="tabpanel" aria-labelledby="' . esc_attr( $thread_tab ) . '"' : ''; ?><?php echo 'thread' === $flow['default_method'] ? '' : ' hidden'; ?>>
				<div class="srsz__cols">
					<div class="srsz__col">
						<ol class="srsz__howto">
							<li class="srsz__howto-item">
								<span class="srsz__howto-num" aria-hidden="true"><?php echo esc_html( number_format_i18n( 1 ) ); ?></span>
								<span class="srsz__howto-body">
									<strong class="srsz__howto-title"><?php echo esc_html__( 'Wrap thread or a paper strip around your finger', 'ws-scale-ring-size' ); ?></strong>
									<span class="srsz__howto-text"><?php echo esc_html__( 'Snug but not tight — it has to slide over the knuckle.', 'ws-scale-ring-size' ); ?></span>
								</span>
							</li>
							<li class="srsz__howto-item">
								<span class="srsz__howto-num" aria-hidden="true"><?php echo esc_html( number_format_i18n( 2 ) ); ?></span>
								<span class="srsz__howto-body">
									<strong class="srsz__howto-title"><?php echo esc_html__( 'Mark where the ends overlap', 'ws-scale-ring-size' ); ?></strong>
									<span class="srsz__howto-text"><?php echo esc_html__( 'Draw a line across the overlap with a pen.', 'ws-scale-ring-size' ); ?></span>
								</span>
							</li>
							<li class="srsz__howto-item">
								<span class="srsz__howto-num" aria-hidden="true"><?php echo esc_html( number_format_i18n( 3 ) ); ?></span>
								<span class="srsz__howto-body">
									<strong class="srsz__howto-title"><?php echo esc_html__( 'Measure the length with a ruler', 'ws-scale-ring-size' ); ?></strong>
									<span class="srsz__howto-text"><?php echo esc_html__( 'That length in millimetres is your finger circumference.', 'ws-scale-ring-size' ); ?></span>
								</span>
							</li>
						</ol>
					</div>
					<div class="srsz__col srsz__col--aside">
						<?php $thread_field = wp_unique_id( 'srsz-thread-field-' ); ?>
						<div class="srsz__thread-card">
							<label class="srsz__label" for="<?php echo esc_attr( $thread_field ); ?>">
								<?php echo esc_html__( 'Finger circumference (mm)', 'ws-scale-ring-size' ); ?>
							</label>
							<input type="number" class="srsz__input" id="<?php echo esc_attr( $thread_field ); ?>" data-srsz-thread-input inputmode="decimal"
								min="<?php echo esc_attr( $config['sizing']['min_mm'] ); ?>"
								max="<?php echo esc_attr( $config['sizing']['max_mm'] ); ?>"
								step="<?php echo esc_attr( $config['sizing']['step_mm'] ); ?>"
								value="<?php echo esc_attr( $config['sizing']['default_mm'] ); ?>">
							<div class="srsz__readout srsz__readout--stacked">
								<span class="srsz__readout-label"><?php echo esc_html__( 'Matching size', 'ws-scale-ring-size' ); ?></span>
								<output class="srsz__readout-value" data-srsz-out="size" aria-live="polite"></output>
								<p class="srsz__note" data-srsz-out="dims"></p>
							</div>
						</div>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $flow['show_result'] ) ) : ?>
			<div class="srsz__actions">
				<button type="button" class="srsz__btn srsz__btn--primary" data-srsz-next>
					<?php echo esc_html__( 'See my size', 'ws-scale-ring-size' ); ?>
				</button>
			</div>
		<?php elseif ( ! empty( $config['content']['cta_enable'] ) && '' !== $config['content']['cta_url'] ) : ?>
			<div class="srsz__actions">
				<?php $this->cta( $config ); ?>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Result panel.
	 *
	 * @param array $config Configuration.
	 * @return void
	 */
	protected function panel_result( $config ) {
		$systems = array_merge( array( $config['sizing']['system'] ), $config['sizing']['extra_systems'] );
		$labels  = SRSZ_Sizes::short_labels();
		?>
		<div class="srsz__result">
			<p class="srsz__result-label"><?php echo esc_html__( 'Your ring size', 'ws-scale-ring-size' ); ?></p>
			<output class="srsz__result-value" data-srsz-out="size" aria-live="polite"></output>
			<p class="srsz__note" data-srsz-out="dims"></p>

			<ul class="srsz__conversions">
				<?php foreach ( $systems as $system ) : ?>
					<li class="srsz__conversion">
						<span class="srsz__conversion-key"><?php echo esc_html( isset( $labels[ $system ] ) ? $labels[ $system ] : $system ); ?></span>
						<span class="srsz__conversion-val" data-srsz-out="system" data-srsz-system="<?php echo esc_attr( $system ); ?>"></span>
					</li>
				<?php endforeach; ?>
			</ul>

			<div class="srsz__actions">
				<?php if ( ! empty( $config['content']['cta_enable'] ) && '' !== $config['content']['cta_url'] ) : ?>
					<?php $this->cta( $config ); ?>
				<?php endif; ?>
				<button type="button" class="srsz__btn srsz__btn--link" data-srsz-goto="measure">
					<?php echo esc_html__( 'Measure again', 'ws-scale-ring-size' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Call-to-action link.
	 *
	 * @param array $config Configuration.
	 * @return void
	 */
	protected function cta( $config ) {
		$text = '' !== $config['content']['cta_text'] ? $config['content']['cta_text'] : __( 'Browse rings in this size', 'ws-scale-ring-size' );
		$url  = $config['content']['cta_url'];

		if ( '' === $url ) {
			return;
		}

		printf(
			'<a class="srsz__btn srsz__btn--primary" href="%1$s"%2$s data-srsz-cta>%3$s</a>',
			esc_url( $url ),
			empty( $config['content']['cta_target'] ) ? '' : ' target="_blank" rel="noopener noreferrer"',
			esc_html( $text )
		);
	}

	/**
	 * Optional credit line linking back to the plugin.
	 *
	 * @param array $config Configuration.
	 * @return void
	 */
	protected function credit( $config ) {
		if ( empty( $config['content']['credit'] ) ) {
			return;
		}

		$url = '' !== $config['content']['credit_url'] ? $config['content']['credit_url'] : SRSZ_PRODUCT_URL;

		if ( '' !== $config['content']['credit_text'] ) {
			$text = $config['content']['credit_text'];
		} else {
			$text = __( 'Ring sizer by WS Scale Ring Size', 'ws-scale-ring-size' );
		}
		?>
		<p class="srsz__credit">
			<a class="srsz__credit-link" href="<?php echo esc_url( $url ); ?>" rel="nofollow noopener" target="_blank">
				<?php echo esc_html( $text ); ?>
			</a>
		</p>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Supporting sections                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Conversion table.
	 *
	 * @param array $config Configuration.
	 * @return void
	 */
	protected function section_table( $config ) {
		$sizing  = $config['sizing'];
		$systems = array_merge( array( $sizing['system'] ), $sizing['extra_systems'] );
		$labels  = SRSZ_Sizes::short_labels();
		$rows    = SRSZ_Sizes::table_rows( $sizing['min_mm'], $sizing['max_mm'], $sizing['table_step'] );
		?>
		<section class="srsz__section srsz__section--table">
			<h3 class="srsz__section-title"><?php echo esc_html__( 'Ring size conversion table', 'ws-scale-ring-size' ); ?></h3>
			<div class="srsz__table-wrap">
				<table class="srsz__table">
					<thead>
						<tr>
							<?php foreach ( $systems as $system ) : ?>
								<th scope="col"><?php echo esc_html( isset( $labels[ $system ] ) ? $labels[ $system ] : $system ); ?></th>
							<?php endforeach; ?>
							<th scope="col"><?php echo esc_html__( 'Inner diameter (mm)', 'ws-scale-ring-size' ); ?></th>
							<th scope="col"><?php echo esc_html__( 'Circumference (mm)', 'ws-scale-ring-size' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rows as $row ) : ?>
							<tr data-srsz-row-mm="<?php echo esc_attr( $row['mm'] ); ?>">
								<?php foreach ( $systems as $system ) : ?>
									<td><?php echo esc_html( isset( $row['systems'][ $system ] ) ? $row['systems'][ $system ] : '' ); ?></td>
								<?php endforeach; ?>
								<td><?php echo esc_html( number_format_i18n( $row['diameter'], 1 ) ); ?></td>
								<td><?php echo esc_html( number_format_i18n( $row['mm'], 0 ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>
		<?php
	}

	/**
	 * Measuring tips.
	 *
	 * @param array $config Configuration.
	 * @return void
	 */
	protected function section_tips( $config ) {
		$tips = array(
			array(
				'title' => __( 'Measure at the end of the day', 'ws-scale-ring-size' ),
				'text'  => __( 'Fingers are smaller in the morning and in the cold, and a little larger in the evening.', 'ws-scale-ring-size' ),
			),
			array(
				'title' => __( 'Between two sizes? Take the larger one', 'ws-scale-ring-size' ),
				'text'  => __( 'Especially if your knuckle is wide or the band is broad.', 'ws-scale-ring-size' ),
			),
			array(
				'title' => __( 'Wide bands run tight', 'ws-scale-ring-size' ),
				'text'  => __( 'For a band wider than about 6 mm, go up half a size.', 'ws-scale-ring-size' ),
			),
			array(
				'title' => __( 'Keep the browser at 100%', 'ws-scale-ring-size' ),
				'text'  => __( 'The circle is drawn in real millimetres at 100% zoom. Zooming in or out changes what you see on the glass.', 'ws-scale-ring-size' ),
			),
		);

		/**
		 * Filters the measuring tips.
		 *
		 * @param array $tips Tip list with title and text keys.
		 */
		$tips = apply_filters( 'srsz_tips', $tips );
		?>
		<section class="srsz__section srsz__section--tips">
			<h3 class="srsz__section-title"><?php echo esc_html__( 'Tips for an accurate measurement', 'ws-scale-ring-size' ); ?></h3>
			<div class="srsz__tips">
				<?php foreach ( $tips as $tip ) : ?>
					<div class="srsz__tip">
						<strong class="srsz__tip-title"><?php echo esc_html( $tip['title'] ); ?></strong>
						<p class="srsz__tip-text"><?php echo esc_html( $tip['text'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * FAQ section, sharing its content with the FAQ schema.
	 *
	 * @param array $config Configuration.
	 * @return void
	 */
	protected function section_faq( $config ) {
		$items = $config['schema']['faq_items'];

		if ( empty( $items ) ) {
			return;
		}
		?>
		<section class="srsz__section srsz__section--faq">
			<h3 class="srsz__section-title"><?php echo esc_html__( 'Frequently asked questions', 'ws-scale-ring-size' ); ?></h3>
			<div class="srsz__faq">
				<?php foreach ( $items as $item ) : ?>
					<details class="srsz__disclosure">
						<summary class="srsz__disclosure-summary"><?php echo esc_html( $item['q'] ); ?></summary>
						<div class="srsz__disclosure-body">
							<p class="srsz__faq-answer"><?php echo esc_html( $item['a'] ); ?></p>
						</div>
					</details>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * Decorative animation shown in the intro.
	 *
	 * @return void
	 */
	protected function illustration() {
		?>
		<svg class="srsz__illustration" viewBox="0 0 220 200" role="img" aria-label="<?php esc_attr_e( 'Animation: a ring is placed on the on-screen circle and the circle shrinks to match it', 'ws-scale-ring-size' ); ?>">
			<rect x="46" y="8" width="128" height="184" rx="16" class="srsz__ill-phone" />
			<rect x="94" y="14" width="32" height="5" rx="2.5" class="srsz__ill-speaker" />
			<circle cx="110" cy="104" r="34" class="srsz__ill-target" />
			<circle cx="110" cy="104" r="34" class="srsz__ill-guide" />
			<g class="srsz__ill-ring">
				<circle cx="110" cy="104" r="27" class="srsz__ill-band" />
			</g>
			<g class="srsz__ill-finger">
				<circle cx="152" cy="150" r="9" class="srsz__ill-finger-halo" />
				<circle cx="152" cy="150" r="5" class="srsz__ill-finger-dot" />
			</g>
		</svg>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Data plumbing                                                       */
	/* ------------------------------------------------------------------ */

	/**
	 * Builds the inline custom-property declaration for one instance.
	 *
	 * @param array $config Configuration.
	 * @return string
	 */
	protected function css_vars( $config ) {
		$style = $config['style'];
		$typo  = $config['typography'];

		$vars = array(
			'--srsz-primary'      => $style['primary'],
			'--srsz-primary-alt'  => $style['primary_alt'],
			'--srsz-on-primary'   => $style['on_primary'],
			'--srsz-accent'       => $style['accent'],
			'--srsz-text'         => $style['text'],
			'--srsz-muted'        => $style['muted'],
			'--srsz-surface'      => $style['surface'],
			'--srsz-bg'           => $style['background'],
			'--srsz-border'       => $style['border'],
			'--srsz-ring-stroke'  => $style['ring_stroke'],
			'--srsz-ring-width'   => $this->px( $style['ring_width'] ),
			'--srsz-ring-fill'    => $style['ring_fill'],
			'--srsz-radius'       => $this->px( $style['radius'] ),
			'--srsz-pad'          => $this->px( $style['padding'] ),
			'--srsz-max-width'    => $this->px( $style['max_width'] ),
			'--srsz-fs-base'      => $this->px( $typo['base'] ),
			'--srsz-fs-h2'        => $this->px( $typo['h2'] ),
			'--srsz-fs-h3'        => $this->px( $typo['h3'] ),
			'--srsz-fs-result'    => $this->px( $typo['result'] ),
			'--srsz-fs-small'     => $this->px( $typo['small'] ),
			'--srsz-line-height'  => (string) (float) $typo['line_height'],
		);

		if ( '' !== $typo['font_family'] ) {
			$vars['--srsz-font'] = $typo['font_family'];
		}

		$out = '';

		foreach ( $vars as $name => $value ) {
			$out .= $name . ':' . $value . ';';
		}

		return $out;
	}

	/**
	 * Formats a number as a CSS pixel length.
	 *
	 * @param float $value Number.
	 * @return string
	 */
	protected function px( $value ) {
		$value = (float) $value;

		return rtrim( rtrim( number_format( $value, 2, '.', '' ), '0' ), '.' ) . 'px';
	}

	/**
	 * Configuration handed to the front-end script.
	 *
	 * @param array $config Configuration.
	 * @return array
	 */
	protected function js_config( $config ) {
		$sizing  = $config['sizing'];
		$systems = array_merge( array( $sizing['system'] ), $sizing['extra_systems'] );

		return array(
			'minMm'       => (float) $sizing['min_mm'],
			'maxMm'       => (float) $sizing['max_mm'],
			'stepMm'      => (float) $sizing['step_mm'],
			'defaultMm'   => (float) $sizing['default_mm'],
			'system'      => $sizing['system'],
			'systems'     => array_values( array_unique( $systems ) ),
			'digits'      => $sizing['digits'],
			'locale'      => get_locale(),
			'rtl'         => is_rtl(),
			'zoomWarning' => (bool) $config['flow']['zoom_warning'],
			'layout'      => $config['flow']['layout'],
			'method'      => $config['flow']['default_method'],
			'ukTable'     => SRSZ_Sizes::uk_table(),
			'devices'     => SRSZ_Devices::profiles(),
			'onUnknown'   => $config['flow']['unknown_device'],
			'i18n'        => array(
				/* translators: 1: inner diameter in millimetres, 2: inner circumference in millimetres. */
				'dims'          => __( 'Inner diameter %1$s mm · circumference %2$s mm', 'ws-scale-ring-size' ),
				'matched'       => __( 'Screen detected automatically', 'ws-scale-ring-size' ),
				'estimated'     => __( 'Screen size estimated', 'ws-scale-ring-size' ),
				/* translators: 1: kind of device, such as Phone or Tablet, 2: screen density in pixels per inch, 3: CSS pixels per millimetre. */
				'ppmmMatched'   => __( '%1$s screen, %2$s pixels per inch — 1 mm is drawn as %3$s px.', 'ws-scale-ring-size' ),
				/* translators: %s: CSS pixels per millimetre. */
				'ppmmEstimated' => __( 'Your device is not in our list, so the size is worked out from the screen resolution: 1 mm is drawn as %s px. Use the thread method if the result looks off.', 'ws-scale-ring-size' ),
				'unknownThread' => __( 'We cannot size the circle reliably on this device, so use the thread method below.', 'ws-scale-ring-size' ),
				'classPhone'    => __( 'Phone', 'ws-scale-ring-size' ),
				'classTablet'   => __( 'Tablet', 'ws-scale-ring-size' ),
				'classDesktop'  => __( 'Desktop', 'ws-scale-ring-size' ),
			),
		);
	}

	/**
	 * Interprets a loosely typed truthy attribute.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	protected static function truthy( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}

		return in_array( strtolower( (string) $value ), array( '1', 'true', 'yes', 'on' ), true );
	}
}
