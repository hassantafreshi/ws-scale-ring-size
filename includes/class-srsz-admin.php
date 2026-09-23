<?php
/**
 * Admin screen under Tools.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders and saves the settings screen.
 */
class SRSZ_Admin {

	const PAGE_SLUG = 'ws-scale-ring-size';

	/**
	 * Settings repository.
	 *
	 * @var SRSZ_Settings
	 */
	protected $settings;

	/**
	 * Markup renderer, used for the live preview.
	 *
	 * @var SRSZ_Render
	 */
	protected $render;

	/**
	 * Constructor.
	 *
	 * @param SRSZ_Settings $settings Settings repository.
	 * @param SRSZ_Render   $render   Markup renderer.
	 */
	public function __construct( SRSZ_Settings $settings, SRSZ_Render $render ) {
		$this->settings = $settings;
		$this->render   = $render;
	}

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this->settings, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Adds the Tools submenu entry.
	 *
	 * @return void
	 */
	public function menu() {
		add_management_page(
			__( 'WS Scale Ring Size', 'ws-scale-ring-size' ),
			__( 'Ring Sizer', 'ws-scale-ring-size' ),
			SRSZ_Settings::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'page' )
		);
	}

	/**
	 * Loads admin assets on this screen only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( 'tools_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style( SRSZ_Assets::ADMIN_STYLE );
		wp_enqueue_script( SRSZ_Assets::ADMIN_SCRIPT );

		wp_enqueue_style( SRSZ_Assets::FRONT_STYLE );
		wp_enqueue_script( SRSZ_Assets::FRONT_SCRIPT );

		wp_localize_script(
			SRSZ_Assets::ADMIN_SCRIPT,
			'srszAdmin',
			array(
				'confirmReset' => __( 'Reset every option back to the defaults?', 'ws-scale-ring-size' ),
				'removeRow'    => __( 'Remove this question?', 'ws-scale-ring-size' ),
				'question'     => __( 'Question', 'ws-scale-ring-size' ),
				'answer'       => __( 'Answer', 'ws-scale-ring-size' ),
				'remove'       => __( 'Remove', 'ws-scale-ring-size' ),
			)
		);
	}

	/**
	 * Outputs the settings screen.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( SRSZ_Settings::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'ws-scale-ring-size' ) );
		}

		$this->maybe_reset();

		$s    = $this->settings->all();
		$tabs = array(
			'flow'    => __( 'Flow & steps', 'ws-scale-ring-size' ),
			'design'  => __( 'Design', 'ws-scale-ring-size' ),
			'type'    => __( 'Typography', 'ws-scale-ring-size' ),
			'sizing'  => __( 'Sizes', 'ws-scale-ring-size' ),
			'content' => __( 'Content & button', 'ws-scale-ring-size' ),
			'schema'  => __( 'Schema (SEO)', 'ws-scale-ring-size' ),
			'usage'   => __( 'How to add it', 'ws-scale-ring-size' ),
		);
		?>
		<div class="wrap srsz-admin">
			<h1 class="srsz-admin__heading"><?php echo esc_html__( 'WS Scale Ring Size', 'ws-scale-ring-size' ); ?></h1>
			<p class="srsz-admin__lead">
				<?php echo esc_html__( 'Configure the ring sizer once here. Every Gutenberg block, Elementor widget, WPBakery element and shortcode inherits these settings unless it overrides them.', 'ws-scale-ring-size' ); ?>
			</p>

			<?php settings_errors(); ?>

			<div class="srsz-admin__layout">
				<form method="post" action="options.php" class="srsz-admin__form" data-srsz-admin-form>
					<?php settings_fields( SRSZ_Settings::GROUP ); ?>

					<nav class="srsz-admin__tabs nav-tab-wrapper" data-srsz-tabs>
						<?php $first = true; ?>
						<?php foreach ( $tabs as $key => $label ) : ?>
							<button type="button" class="nav-tab<?php echo $first ? ' nav-tab-active' : ''; ?>" data-srsz-tab="<?php echo esc_attr( $key ); ?>">
								<?php echo esc_html( $label ); ?>
							</button>
							<?php $first = false; ?>
						<?php endforeach; ?>
					</nav>

					<?php
					$this->tab_flow( $s );
					$this->tab_design( $s );
					$this->tab_type( $s );
					$this->tab_sizing( $s );
					$this->tab_content( $s );
					$this->tab_schema( $s );
					$this->tab_usage();
					?>

					<p class="srsz-admin__submit">
						<?php submit_button( __( 'Save settings', 'ws-scale-ring-size' ), 'primary', 'submit', false ); ?>
						<a class="button button-link-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'tools.php?page=' . self::PAGE_SLUG . '&srsz_reset=1' ), 'srsz_reset' ) ); ?>" data-srsz-reset>
							<?php echo esc_html__( 'Reset to defaults', 'ws-scale-ring-size' ); ?>
						</a>
					</p>
				</form>

				<aside class="srsz-admin__preview">
					<div class="srsz-admin__preview-head">
						<h2><?php echo esc_html__( 'Live preview', 'ws-scale-ring-size' ); ?></h2>
						<div class="srsz-admin__preview-modes">
							<button type="button" class="button button-small is-active" data-srsz-preview-width="100%"><?php echo esc_html__( 'Full', 'ws-scale-ring-size' ); ?></button>
							<button type="button" class="button button-small" data-srsz-preview-width="390px"><?php echo esc_html__( 'Phone', 'ws-scale-ring-size' ); ?></button>
						</div>
					</div>
					<p class="description">
						<?php echo esc_html__( 'Colours, spacing and type update as you edit. Sections and steps refresh after you save.', 'ws-scale-ring-size' ); ?>
					</p>
					<div class="srsz-admin__preview-stage" data-srsz-preview-stage>
						<?php
						// Escaping happens inside the renderer, which builds the markup field by field.
						echo $this->render->render( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
					</div>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Handles the reset link.
	 *
	 * @return void
	 */
	protected function maybe_reset() {
		if ( ! isset( $_GET['srsz_reset'] ) ) {
			return;
		}

		if ( ! current_user_can( SRSZ_Settings::CAPABILITY ) ) {
			return;
		}

		check_admin_referer( 'srsz_reset' );

		update_option( SRSZ_Settings::OPTION, SRSZ_Settings::defaults() );
		$this->settings->flush();

		add_settings_error(
			SRSZ_Settings::OPTION,
			'srsz_reset_done',
			__( 'Settings restored to their defaults.', 'ws-scale-ring-size' ),
			'updated'
		);
	}

	/* ------------------------------------------------------------------ */
	/* Tabs                                                                */
	/* ------------------------------------------------------------------ */

	/**
	 * Flow tab.
	 *
	 * @param array $s Settings.
	 * @return void
	 */
	protected function tab_flow( $s ) {
		$this->open_panel( 'flow', true );
		?>
		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'What the visitor sees', 'ws-scale-ring-size' ); ?></h2>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php echo esc_html__( 'Layout', 'ws-scale-ring-size' ); ?></th>
				<td>
					<fieldset class="srsz-admin__cards">
						<label class="srsz-admin__card">
							<input type="radio" name="<?php $this->name( 'flow', 'layout' ); ?>" value="stepper" <?php checked( $s['flow']['layout'], 'stepper' ); ?>>
							<span class="srsz-admin__card-body">
								<strong><?php echo esc_html__( 'Guided steps', 'ws-scale-ring-size' ); ?></strong>
								<span><?php echo esc_html__( 'Intro, measuring and result as numbered steps. Best on a dedicated size guide page.', 'ws-scale-ring-size' ); ?></span>
							</span>
						</label>
						<label class="srsz-admin__card">
							<input type="radio" name="<?php $this->name( 'flow', 'layout' ); ?>" value="compact" <?php checked( $s['flow']['layout'], 'compact' ); ?>>
							<span class="srsz-admin__card-body">
								<strong><?php echo esc_html__( 'Measuring tool only', 'ws-scale-ring-size' ); ?></strong>
								<span><?php echo esc_html__( 'Just the measuring tool, with no intro or result step. Best inside a product page.', 'ws-scale-ring-size' ); ?></span>
							</span>
						</label>
					</fieldset>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php echo esc_html__( 'Steps', 'ws-scale-ring-size' ); ?></th>
				<td>
					<fieldset>
						<?php
						$this->checkbox( 'flow', 'show_intro', $s, __( 'Intro step explaining how it works', 'ws-scale-ring-size' ) );
						$this->checkbox( 'flow', 'show_result', $s, __( 'Separate result step with size conversions', 'ws-scale-ring-size' ) );
						?>
						<p class="description"><?php echo esc_html__( 'There is no calibration step: the sizer reads the screen resolution and pixel density from the device and draws the circle at its true size.', 'ws-scale-ring-size' ); ?></p>
					</fieldset>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php echo esc_html__( 'Measuring methods', 'ws-scale-ring-size' ); ?></th>
				<td>
					<fieldset>
						<?php
						$this->checkbox_multi( 'flow', 'methods', 'ring', in_array( 'ring', $s['flow']['methods'], true ), __( 'Place a ring on the screen', 'ws-scale-ring-size' ) );
						$this->checkbox_multi( 'flow', 'methods', 'thread', in_array( 'thread', $s['flow']['methods'], true ), __( 'Measure the finger with thread', 'ws-scale-ring-size' ) );
						?>
					</fieldset>
					<p>
						<label>
							<?php echo esc_html__( 'Opens on', 'ws-scale-ring-size' ); ?>
							<select name="<?php $this->name( 'flow', 'default_method' ); ?>">
								<option value="ring" <?php selected( $s['flow']['default_method'], 'ring' ); ?>><?php echo esc_html__( 'Ring on screen', 'ws-scale-ring-size' ); ?></option>
								<option value="thread" <?php selected( $s['flow']['default_method'], 'thread' ); ?>><?php echo esc_html__( 'Thread', 'ws-scale-ring-size' ); ?></option>
							</select>
						</label>
					</p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php echo esc_html__( 'Extra sections', 'ws-scale-ring-size' ); ?></th>
				<td>
					<fieldset>
						<?php
						$this->checkbox( 'flow', 'show_table', $s, __( 'Size conversion table', 'ws-scale-ring-size' ) );
						$this->checkbox( 'flow', 'show_tips', $s, __( 'Measuring tips', 'ws-scale-ring-size' ) );
						$this->checkbox( 'flow', 'show_faq', $s, __( 'FAQ accordion (uses the questions on the Schema tab)', 'ws-scale-ring-size' ) );
						?>
					</fieldset>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php echo esc_html__( 'Unrecognised devices', 'ws-scale-ring-size' ); ?></th>
				<td>
					<select name="<?php $this->name( 'flow', 'unknown_device' ); ?>">
						<option value="estimate" <?php selected( $s['flow']['unknown_device'], 'estimate' ); ?>><?php echo esc_html__( 'Show the circle anyway, using an estimate', 'ws-scale-ring-size' ); ?></option>
						<option value="thread" <?php selected( $s['flow']['unknown_device'], 'thread' ); ?>><?php echo esc_html__( 'Hide the circle and offer the thread method only', 'ws-scale-ring-size' ); ?></option>
					</select>
					<p class="description"><?php echo esc_html__( 'Most phones and tablets are recognised exactly. For anything else the density is worked out from the screen resolution, which is usually within a few per cent. Choose the thread method if you would rather not show an approximate circle.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php echo esc_html__( 'Browser zoom', 'ws-scale-ring-size' ); ?></th>
				<td>
					<?php $this->checkbox( 'flow', 'zoom_warning', $s, __( 'Warn the visitor when the browser is not at 100%', 'ws-scale-ring-size' ) ); ?>
					<p class="description"><?php echo esc_html__( 'Nothing is stored on the visitor device, no cookie is set and nothing is sent to the server. The measurement happens entirely in the browser.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
		$this->close_panel();
	}

	/**
	 * Design tab.
	 *
	 * @param array $s Settings.
	 * @return void
	 */
	protected function tab_design( $s ) {
		$this->open_panel( 'design' );

		$colors = array(
			'primary'     => __( 'Accent', 'ws-scale-ring-size' ),
			'primary_alt' => __( 'Accent (hover)', 'ws-scale-ring-size' ),
			'on_primary'  => __( 'Text on accent', 'ws-scale-ring-size' ),
			'ring_stroke' => __( 'Ring outline', 'ws-scale-ring-size' ),
			'accent'      => __( 'Secondary accent', 'ws-scale-ring-size' ),
			'text'        => __( 'Body text', 'ws-scale-ring-size' ),
			'muted'       => __( 'Muted text', 'ws-scale-ring-size' ),
			'surface'     => __( 'Panel background', 'ws-scale-ring-size' ),
			'background'  => __( 'Base background', 'ws-scale-ring-size' ),
			'border'      => __( 'Borders', 'ws-scale-ring-size' ),
		);
		?>
		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Colours', 'ws-scale-ring-size' ); ?></h2>
		<div class="srsz-admin__grid">
			<?php $style_defaults = SRSZ_Settings::defaults()['style']; ?>
			<?php foreach ( $colors as $key => $label ) : ?>
				<p class="srsz-admin__field">
					<label for="srsz-color-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
					<input type="text" class="srsz-color" id="srsz-color-<?php echo esc_attr( $key ); ?>"
						name="<?php $this->name( 'style', $key ); ?>"
						value="<?php echo esc_attr( $s['style'][ $key ] ); ?>"
						data-srsz-var="--srsz-<?php echo esc_attr( $this->var_name( $key ) ); ?>"
						data-default-color="<?php echo esc_attr( $style_defaults[ $key ] ); ?>">
				</p>
			<?php endforeach; ?>
		</div>

		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'The ring outline', 'ws-scale-ring-size' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="srsz-ring_width"><?php echo esc_html__( 'Outline thickness', 'ws-scale-ring-size' ); ?></label></th>
				<td>
					<?php $this->slider( 'style', 'ring_width', $s['style']['ring_width'], 1, 12, 1, 'px', '--srsz-ring-width' ); ?>
					<p class="description"><?php echo esc_html__( 'A thin outline is easier to line up with the inside edge of a band.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-style-ring_fill"><?php echo esc_html__( 'Circle fill', 'ws-scale-ring-size' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="srsz-style-ring_fill" name="<?php $this->name( 'style', 'ring_fill' ); ?>" value="<?php echo esc_attr( $s['style']['ring_fill'] ); ?>" data-srsz-var="--srsz-ring-fill">
					<p class="description"><?php echo esc_html__( 'A hex colour, an rgba() value, or transparent. A translucent fill helps the visitor see where the circle is.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'Board behind the circle', 'ws-scale-ring-size' ); ?></th>
				<td>
					<select name="<?php $this->name( 'style', 'board' ); ?>">
						<option value="checker" <?php selected( $s['style']['board'], 'checker' ); ?>><?php echo esc_html__( 'Chequerboard', 'ws-scale-ring-size' ); ?></option>
						<option value="grid" <?php selected( $s['style']['board'], 'grid' ); ?>><?php echo esc_html__( 'Millimetre grid', 'ws-scale-ring-size' ); ?></option>
						<option value="plain" <?php selected( $s['style']['board'], 'plain' ); ?>><?php echo esc_html__( 'Plain', 'ws-scale-ring-size' ); ?></option>
						<option value="dark" <?php selected( $s['style']['board'], 'dark' ); ?>><?php echo esc_html__( 'Dark', 'ws-scale-ring-size' ); ?></option>
					</select>
					<p class="description"><?php echo esc_html__( 'A dark board makes a silver or white-gold band easier to see.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>
		</table>

		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Frame', 'ws-scale-ring-size' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="srsz-radius"><?php echo esc_html__( 'Corner radius', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'style', 'radius', $s['style']['radius'], 0, 40, 1, 'px', '--srsz-radius' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-padding"><?php echo esc_html__( 'Inner padding', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'style', 'padding', $s['style']['padding'], 0, 64, 1, 'px', '--srsz-pad' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-max_width"><?php echo esc_html__( 'Maximum width', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'style', 'max_width', $s['style']['max_width'], 320, 2000, 10, 'px', '--srsz-max-width' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'Shadow', 'ws-scale-ring-size' ); ?></th>
				<td><?php $this->checkbox( 'style', 'shadow', $s, __( 'Lift panels with a soft shadow', 'ws-scale-ring-size' ) ); ?></td>
			</tr>
		</table>
		<?php
		$this->close_panel();
	}

	/**
	 * Typography tab.
	 *
	 * @param array $s Settings.
	 * @return void
	 */
	protected function tab_type( $s ) {
		$this->open_panel( 'type' );
		?>
		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Typography', 'ws-scale-ring-size' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="srsz-font"><?php echo esc_html__( 'Font family', 'ws-scale-ring-size' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="srsz-font" name="<?php $this->name( 'typography', 'font_family' ); ?>" value="<?php echo esc_attr( $s['typography']['font_family'] ); ?>" data-srsz-var="--srsz-font" placeholder="<?php esc_attr_e( 'Inherit from the theme', 'ws-scale-ring-size' ); ?>">
					<p class="description"><?php echo esc_html__( 'Leave empty to inherit the theme font. The plugin does not load web fonts; add the font through your theme.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-base"><?php echo esc_html__( 'Body text', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'typography', 'base', $s['typography']['base'], 10, 30, 0.5, 'px', '--srsz-fs-base' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-h2"><?php echo esc_html__( 'Main heading', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'typography', 'h2', $s['typography']['h2'], 12, 60, 0.5, 'px', '--srsz-fs-h2' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-h3"><?php echo esc_html__( 'Section heading', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'typography', 'h3', $s['typography']['h3'], 10, 40, 0.5, 'px', '--srsz-fs-h3' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-result"><?php echo esc_html__( 'Size number', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'typography', 'result', $s['typography']['result'], 14, 96, 1, 'px', '--srsz-fs-result' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-small"><?php echo esc_html__( 'Small print', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'typography', 'small', $s['typography']['small'], 8, 24, 0.5, 'px', '--srsz-fs-small' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-line_height"><?php echo esc_html__( 'Line height', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'typography', 'line_height', $s['typography']['line_height'], 1, 3, 0.05, '', '--srsz-line-height' ); ?></td>
			</tr>
		</table>
		<?php
		$this->close_panel();
	}

	/**
	 * Sizing tab.
	 *
	 * @param array $s Settings.
	 * @return void
	 */
	protected function tab_sizing( $s ) {
		$this->open_panel( 'sizing' );
		$systems = SRSZ_Sizes::systems();
		?>
		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Size systems', 'ws-scale-ring-size' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php echo esc_html__( 'Primary system', 'ws-scale-ring-size' ); ?></th>
				<td>
					<select name="<?php $this->name( 'sizing', 'system' ); ?>">
						<?php foreach ( $systems as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['sizing']['system'], $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php echo esc_html__( 'The big number shown to the visitor. In Iran and most of Europe the size number is the inner circumference in millimetres.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'Also show', 'ws-scale-ring-size' ); ?></th>
				<td>
					<fieldset>
						<?php foreach ( $systems as $key => $label ) : ?>
							<?php $this->checkbox_multi( 'sizing', 'extra_systems', $key, in_array( $key, $s['sizing']['extra_systems'], true ), $label ); ?>
						<?php endforeach; ?>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'Digits', 'ws-scale-ring-size' ); ?></th>
				<td>
					<select name="<?php $this->name( 'sizing', 'digits' ); ?>">
						<option value="auto" <?php selected( $s['sizing']['digits'], 'auto' ); ?>><?php echo esc_html__( 'Follow the site language', 'ws-scale-ring-size' ); ?></option>
						<option value="latin" <?php selected( $s['sizing']['digits'], 'latin' ); ?>><?php echo esc_html__( 'Latin (123)', 'ws-scale-ring-size' ); ?></option>
						<option value="persian" <?php selected( $s['sizing']['digits'], 'persian' ); ?>><?php echo esc_html__( 'Persian (۱۲۳)', 'ws-scale-ring-size' ); ?></option>
						<option value="arabic" <?php selected( $s['sizing']['digits'], 'arabic' ); ?>><?php echo esc_html__( 'Arabic-Indic (١٢٣)', 'ws-scale-ring-size' ); ?></option>
					</select>
				</td>
			</tr>
		</table>

		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Range you sell', 'ws-scale-ring-size' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="srsz-min_mm"><?php echo esc_html__( 'Smallest circumference', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'sizing', 'min_mm', $s['sizing']['min_mm'], 30, 90, 0.5, 'mm' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-max_mm"><?php echo esc_html__( 'Largest circumference', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'sizing', 'max_mm', $s['sizing']['max_mm'], 30, 110, 0.5, 'mm' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-default_mm"><?php echo esc_html__( 'Starting value', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'sizing', 'default_mm', $s['sizing']['default_mm'], 30, 110, 0.5, 'mm' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-step_mm"><?php echo esc_html__( 'Slider increment', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'sizing', 'step_mm', $s['sizing']['step_mm'], 0.1, 5, 0.1, 'mm' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-table_step"><?php echo esc_html__( 'Table increment', 'ws-scale-ring-size' ); ?></label></th>
				<td><?php $this->slider( 'sizing', 'table_step', $s['sizing']['table_step'], 0.5, 10, 0.5, 'mm' ); ?></td>
			</tr>
		</table>
		<?php
		$this->close_panel();
	}

	/**
	 * Content tab.
	 *
	 * @param array $s Settings.
	 * @return void
	 */
	protected function tab_content( $s ) {
		$this->open_panel( 'content' );
		?>
		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Wording', 'ws-scale-ring-size' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="srsz-title"><?php echo esc_html__( 'Title', 'ws-scale-ring-size' ); ?></label></th>
				<td>
					<input type="text" class="large-text" id="srsz-title" name="<?php $this->name( 'content', 'title' ); ?>" value="<?php echo esc_attr( $s['content']['title'] ); ?>" placeholder="<?php esc_attr_e( 'Find your ring size with your phone', 'ws-scale-ring-size' ); ?>">
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-subtitle"><?php echo esc_html__( 'Subtitle', 'ws-scale-ring-size' ); ?></label></th>
				<td>
					<textarea class="large-text" rows="3" id="srsz-subtitle" name="<?php $this->name( 'content', 'subtitle' ); ?>"><?php echo esc_textarea( $s['content']['subtitle'] ); ?></textarea>
					<p class="description"><?php echo esc_html__( 'Leave both empty to use the built-in translated text.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>
		</table>

		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Button after the result', 'ws-scale-ring-size' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php echo esc_html__( 'Show button', 'ws-scale-ring-size' ); ?></th>
				<td><?php $this->checkbox( 'content', 'cta_enable', $s, __( 'Send the visitor somewhere after they find their size', 'ws-scale-ring-size' ) ); ?></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-cta_text"><?php echo esc_html__( 'Label', 'ws-scale-ring-size' ); ?></label></th>
				<td><input type="text" class="regular-text" id="srsz-cta_text" name="<?php $this->name( 'content', 'cta_text' ); ?>" value="<?php echo esc_attr( $s['content']['cta_text'] ); ?>" placeholder="<?php esc_attr_e( 'Browse rings in this size', 'ws-scale-ring-size' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-cta_url"><?php echo esc_html__( 'Link', 'ws-scale-ring-size' ); ?></label></th>
				<td>
					<input type="url" class="regular-text" id="srsz-cta_url" name="<?php $this->name( 'content', 'cta_url' ); ?>" value="<?php echo esc_attr( $s['content']['cta_url'] ); ?>" placeholder="https://">
					<p><?php $this->checkbox( 'content', 'cta_target', $s, __( 'Open in a new tab', 'ws-scale-ring-size' ) ); ?></p>
				</td>
			</tr>
		</table>

		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Credit line', 'ws-scale-ring-size' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php echo esc_html__( 'Show credit', 'ws-scale-ring-size' ); ?></th>
				<td>
					<?php $this->checkbox( 'content', 'credit', $s, __( 'Show a small credit line under the sizer', 'ws-scale-ring-size' ) ); ?>
					<p class="description"><?php echo esc_html__( 'Off by default. Turn it on to link back to the plugin from the front end.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-credit_text"><?php echo esc_html__( 'Credit text', 'ws-scale-ring-size' ); ?></label></th>
				<td><input type="text" class="regular-text" id="srsz-credit_text" name="<?php $this->name( 'content', 'credit_text' ); ?>" value="<?php echo esc_attr( $s['content']['credit_text'] ); ?>" placeholder="<?php esc_attr_e( 'Ring sizer by WS Scale Ring Size', 'ws-scale-ring-size' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-credit_url"><?php echo esc_html__( 'Credit link', 'ws-scale-ring-size' ); ?></label></th>
				<td>
					<input type="url" class="regular-text" id="srsz-credit_url" name="<?php $this->name( 'content', 'credit_url' ); ?>" value="<?php echo esc_attr( $s['content']['credit_url'] ); ?>" placeholder="<?php echo esc_attr( SRSZ_PRODUCT_URL ); ?>">
					<p class="description"><?php echo esc_html__( 'Defaults to the plugin product page. The link is marked nofollow.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
		$this->close_panel();
	}

	/**
	 * Schema tab.
	 *
	 * @param array $s Settings.
	 * @return void
	 */
	protected function tab_schema( $s ) {
		$this->open_panel( 'schema' );
		?>
		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Structured data', 'ws-scale-ring-size' ); ?></h2>
		<p class="description srsz-admin__note">
			<?php echo esc_html__( 'JSON-LD is printed only on pages that actually contain the sizer, so search engines see the tool and the questions in context.', 'ws-scale-ring-size' ); ?>
		</p>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php echo esc_html__( 'Page type', 'ws-scale-ring-size' ); ?></th>
				<td>
					<select name="<?php $this->name( 'schema', 'context' ); ?>">
						<option value="auto" <?php selected( $s['schema']['context'], 'auto' ); ?>><?php echo esc_html__( 'Detect automatically', 'ws-scale-ring-size' ); ?></option>
						<option value="guide" <?php selected( $s['schema']['context'], 'guide' ); ?>><?php echo esc_html__( 'Always treat as a size guide page', 'ws-scale-ring-size' ); ?></option>
						<option value="product" <?php selected( $s['schema']['context'], 'product' ); ?>><?php echo esc_html__( 'Always treat as a product page', 'ws-scale-ring-size' ); ?></option>
						<option value="off" <?php selected( $s['schema']['context'], 'off' ); ?>><?php echo esc_html__( 'Do not output any schema', 'ws-scale-ring-size' ); ?></option>
					</select>
					<p class="description"><?php echo esc_html__( 'On a shop product the tool and its questions are attached to the Product your store already publishes, so nothing competes with it. On a guide page the tool is described in its own right as a WebApplication with a HowTo and an FAQ.', 'ws-scale-ring-size' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'Output', 'ws-scale-ring-size' ); ?></th>
				<td>
					<fieldset>
						<?php
						$this->checkbox( 'schema', 'enable', $s, __( 'Add JSON-LD to pages containing the sizer', 'ws-scale-ring-size' ) );
						$this->checkbox( 'schema', 'howto', $s, __( 'Include the HowTo steps', 'ws-scale-ring-size' ) );
						$this->checkbox( 'schema', 'faq', $s, __( 'Include the FAQ questions', 'ws-scale-ring-size' ) );
						?>
						<p class="description"><?php echo esc_html__( 'If your SEO plugin already outputs an FAQ block on the same page, turn the FAQ off here to avoid duplicates.', 'ws-scale-ring-size' ); ?></p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-app_name"><?php echo esc_html__( 'Tool name', 'ws-scale-ring-size' ); ?></label></th>
				<td><input type="text" class="regular-text" id="srsz-app_name" name="<?php $this->name( 'schema', 'app_name' ); ?>" value="<?php echo esc_attr( $s['schema']['app_name'] ); ?>" placeholder="<?php esc_attr_e( 'Ring size calculator', 'ws-scale-ring-size' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="srsz-publisher"><?php echo esc_html__( 'Publisher', 'ws-scale-ring-size' ); ?></label></th>
				<td><input type="text" class="regular-text" id="srsz-publisher" name="<?php $this->name( 'schema', 'publisher' ); ?>" value="<?php echo esc_attr( $s['schema']['publisher'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></td>
			</tr>
		</table>

		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Questions', 'ws-scale-ring-size' ); ?></h2>
		<div class="srsz-admin__repeater" data-srsz-repeater>
			<?php foreach ( $s['schema']['faq_items'] as $index => $item ) : ?>
				<div class="srsz-admin__repeater-row" data-srsz-repeater-row>
					<p class="srsz-admin__field">
						<label><?php echo esc_html__( 'Question', 'ws-scale-ring-size' ); ?></label>
						<input type="text" class="large-text" name="<?php echo esc_attr( sprintf( '%s[schema][faq_items][%d][q]', SRSZ_Settings::OPTION, $index ) ); ?>" value="<?php echo esc_attr( $item['q'] ); ?>">
					</p>
					<p class="srsz-admin__field">
						<label><?php echo esc_html__( 'Answer', 'ws-scale-ring-size' ); ?></label>
						<textarea class="large-text" rows="3" name="<?php echo esc_attr( sprintf( '%s[schema][faq_items][%d][a]', SRSZ_Settings::OPTION, $index ) ); ?>"><?php echo esc_textarea( $item['a'] ); ?></textarea>
					</p>
					<button type="button" class="button-link button-link-delete" data-srsz-repeater-remove><?php echo esc_html__( 'Remove', 'ws-scale-ring-size' ); ?></button>
				</div>
			<?php endforeach; ?>
		</div>
		<p>
			<button type="button" class="button" data-srsz-repeater-add data-srsz-option="<?php echo esc_attr( SRSZ_Settings::OPTION ); ?>">
				<?php echo esc_html__( 'Add a question', 'ws-scale-ring-size' ); ?>
			</button>
		</p>
		<?php
		$this->close_panel();
	}

	/**
	 * Usage tab.
	 *
	 * @return void
	 */
	protected function tab_usage() {
		$this->open_panel( 'usage' );
		?>
		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Adding the sizer to a page', 'ws-scale-ring-size' ); ?></h2>

		<div class="srsz-admin__howto-grid">
			<div class="srsz-admin__howto-card">
				<h3><?php echo esc_html__( 'Block editor', 'ws-scale-ring-size' ); ?></h3>
				<p><?php echo esc_html__( 'Add the block called Ring Sizer. It sits in its own “WS Scale Ring Size” category. Each block can override the steps, wording and accent colour in the sidebar.', 'ws-scale-ring-size' ); ?></p>
			</div>
			<div class="srsz-admin__howto-card">
				<h3><?php echo esc_html__( 'Elementor', 'ws-scale-ring-size' ); ?></h3>
				<p><?php echo esc_html__( 'Search the widget panel for “Ring Sizer”. Flow and content controls are in the Content tab, the accent colour in the Style tab.', 'ws-scale-ring-size' ); ?></p>
			</div>
			<div class="srsz-admin__howto-card">
				<h3><?php echo esc_html__( 'WPBakery', 'ws-scale-ring-size' ); ?></h3>
				<p><?php echo esc_html__( 'Add the element “Ring Sizer” from the WS Scale Ring Size category.', 'ws-scale-ring-size' ); ?></p>
			</div>
			<div class="srsz-admin__howto-card">
				<h3><?php echo esc_html__( 'Shortcode', 'ws-scale-ring-size' ); ?></h3>
				<p><?php echo esc_html__( 'Works anywhere a shortcode does, including widgets and theme templates.', 'ws-scale-ring-size' ); ?></p>
				<code class="srsz-admin__code">[ws_scale_ring_size]</code>
				<code class="srsz-admin__code">[ws_scale_ring_size layout="compact" methods="ring" show_table="0"]</code>
			</div>
			<div class="srsz-admin__howto-card">
				<h3><?php echo esc_html__( 'PHP template', 'ws-scale-ring-size' ); ?></h3>
				<code class="srsz-admin__code">&lt;?php echo do_shortcode( '[ws_scale_ring_size]' ); ?&gt;</code>
			</div>
		</div>

		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'Shortcode attributes', 'ws-scale-ring-size' ); ?></h2>
		<table class="widefat striped srsz-admin__ref">
			<thead>
				<tr>
					<th><?php echo esc_html__( 'Attribute', 'ws-scale-ring-size' ); ?></th>
					<th><?php echo esc_html__( 'Values', 'ws-scale-ring-size' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				$rows = array(
					'layout'         => 'stepper | compact',
					'methods'        => 'ring | thread | ring,thread',
					'show_intro'     => '0 | 1',
					'show_result'    => '0 | 1',
					'show_table'     => '0 | 1',
					'show_tips'      => '0 | 1',
					'show_faq'       => '0 | 1',
					'title'          => __( 'any text', 'ws-scale-ring-size' ),
					'subtitle'       => __( 'any text', 'ws-scale-ring-size' ),
					'cta_text'       => __( 'any text', 'ws-scale-ring-size' ),
					'cta_url'        => __( 'a URL', 'ws-scale-ring-size' ),
					'primary'        => __( 'a hex colour such as #6E1F32', 'ws-scale-ring-size' ),
					'class'          => __( 'an extra CSS class', 'ws-scale-ring-size' ),
				);

				foreach ( $rows as $attribute => $values ) {
					printf(
						'<tr><td><code>%1$s</code></td><td>%2$s</td></tr>',
						esc_html( $attribute ),
						esc_html( $values )
					);
				}
				?>
			</tbody>
		</table>

		<h2 class="srsz-admin__section-title"><?php echo esc_html__( 'A note on accuracy', 'ws-scale-ring-size' ); ?></h2>
		<p class="srsz-admin__note">
			<?php echo esc_html__( 'A CSS pixel is not a fixed physical length, so a circle drawn without knowing the display would be about 40% too small on a phone. The sizer reads the screen resolution and pixel density the browser reports, looks the device up in a profile table, and works out how many pixels make a millimetre. Known devices are exact; anything else is derived from the screen resolution and is usually within a few per cent. Browser zoom is folded into the pixel ratio and cancels out of the calculation, but the visitor is still told to stay at 100% because a zoomed page can crop the circle.', 'ws-scale-ring-size' ); ?>
		</p>
		<p class="srsz-admin__note">
			<?php
			printf(
				/* translators: %s: name of the PHP filter. */
				esc_html__( 'To add a device of your own, hook the %s filter with the CSS portrait viewport, the device pixel ratio and the panel density in pixels per inch.', 'ws-scale-ring-size' ),
				'<code>srsz_device_profiles</code>'
			);
			?>
		</p>
		<code class="srsz-admin__code">add_filter( 'srsz_device_profiles', function ( $p ) { $p['generic']['360x772@3'] = 409; return $p; } );</code>
		<?php
		$this->close_panel();
	}

	/* ------------------------------------------------------------------ */
	/* Field helpers                                                       */
	/* ------------------------------------------------------------------ */

	/**
	 * Opens a tab panel.
	 *
	 * @param string $key    Panel key.
	 * @param bool   $active Whether it starts visible.
	 * @return void
	 */
	protected function open_panel( $key, $active = false ) {
		printf(
			'<div class="srsz-admin__panel" data-srsz-panel="%1$s"%2$s>',
			esc_attr( $key ),
			$active ? '' : ' hidden'
		);
	}

	/**
	 * Closes a tab panel.
	 *
	 * @return void
	 */
	protected function close_panel() {
		echo '</div>';
	}

	/**
	 * Prints a field name attribute value.
	 *
	 * @param string $section Section key.
	 * @param string $key     Field key.
	 * @return void
	 */
	protected function name( $section, $key ) {
		echo esc_attr( sprintf( '%s[%s][%s]', SRSZ_Settings::OPTION, $section, $key ) );
	}

	/**
	 * Renders a checkbox with a paired hidden input.
	 *
	 * @param string $section Section key.
	 * @param string $key     Field key.
	 * @param array  $s       Settings.
	 * @param string $label   Label text.
	 * @return void
	 */
	protected function checkbox( $section, $key, $s, $label ) {
		$name    = sprintf( '%s[%s][%s]', SRSZ_Settings::OPTION, $section, $key );
		$checked = ! empty( $s[ $section ][ $key ] );
		?>
		<label class="srsz-admin__check">
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0">
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?>>
			<span><?php echo esc_html( $label ); ?></span>
		</label>
		<?php
	}

	/**
	 * Renders one checkbox of a multi-value field.
	 *
	 * @param string $section Section key.
	 * @param string $key     Field key.
	 * @param string $value   Checkbox value.
	 * @param bool   $checked Whether it is selected.
	 * @param string $label   Label text.
	 * @return void
	 */
	protected function checkbox_multi( $section, $key, $value, $checked, $label ) {
		$name = sprintf( '%s[%s][%s][]', SRSZ_Settings::OPTION, $section, $key );
		?>
		<label class="srsz-admin__check">
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $checked ); ?>>
			<span><?php echo esc_html( $label ); ?></span>
		</label>
		<?php
	}

	/**
	 * Renders a range plus number pair that can drive a CSS variable live.
	 *
	 * @param string $section Section key.
	 * @param string $key     Field key.
	 * @param float  $value   Current value.
	 * @param float  $min     Minimum.
	 * @param float  $max     Maximum.
	 * @param float  $step    Increment.
	 * @param string $unit    Unit appended in the preview, e.g. px.
	 * @param string $var     CSS variable to update live, if any.
	 * @return void
	 */
	protected function slider( $section, $key, $value, $min, $max, $step, $unit = '', $var = '' ) {
		$name = sprintf( '%s[%s][%s]', SRSZ_Settings::OPTION, $section, $key );
		$id   = 'srsz-' . $key;
		?>
		<span class="srsz-admin__slider">
			<input type="range" class="srsz-admin__slider-range"
				min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>"
				value="<?php echo esc_attr( $value ); ?>" aria-hidden="true" tabindex="-1">
			<input type="number" class="small-text srsz-admin__slider-num" id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( $name ); ?>"
				min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				<?php echo $var ? 'data-srsz-var="' . esc_attr( $var ) . '"' : ''; ?>
				<?php echo $unit ? 'data-srsz-unit="' . esc_attr( $unit ) . '"' : ''; ?>>
			<?php if ( $unit ) : ?>
				<span class="srsz-admin__unit"><?php echo esc_html( $unit ); ?></span>
			<?php endif; ?>
		</span>
		<?php
	}

	/**
	 * Maps an option key to its CSS variable suffix.
	 *
	 * @param string $key Option key.
	 * @return string
	 */
	protected function var_name( $key ) {
		$map = array(
			'primary_alt' => 'primary-alt',
			'on_primary'  => 'on-primary',
			'background'  => 'bg',
			'ring_stroke' => 'ring-stroke',
		);

		return isset( $map[ $key ] ) ? $map[ $key ] : $key;
	}
}
