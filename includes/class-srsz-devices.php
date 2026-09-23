<?php
/**
 * Screen density profiles used to size the ring circle in real millimetres.
 *
 * A CSS pixel has no fixed physical length, so the only way to draw a true
 * 17 mm circle is to know the display's pixel density. The browser never
 * reports it, but it does report the CSS viewport of the screen and the device
 * pixel ratio, and those two together identify a handset closely enough.
 *
 * Every profile maps "cssWidth x cssHeight @ devicePixelRatio", measured in
 * portrait, to the panel's pixels per inch. The front end then computes
 * ppmm = ppi / 25.4 / devicePixelRatio, which also cancels out desktop browser
 * zoom because zoom is folded into devicePixelRatio.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Device density catalogue.
 */
class SRSZ_Devices {

	/**
	 * Apple profiles, matched only when the user agent is an Apple device.
	 *
	 * Apple publishes exact panel densities, so these are precise.
	 *
	 * @return array<string,int>
	 */
	public static function apple() {
		return array(
			/* iPhone */
			'320x480@2'   => 326, // 4, 4s.
			'320x568@2'   => 326, // 5, 5s, 5c, SE (1st gen).
			'375x667@2'   => 326, // 6, 6s, 7, 8, SE (2nd and 3rd gen).
			'414x736@3'   => 401, // 6 Plus, 6s Plus, 7 Plus, 8 Plus.
			'375x812@3'   => 458, // X, XS, 11 Pro.
			'414x896@2'   => 326, // XR, 11.
			'414x896@3'   => 458, // XS Max, 11 Pro Max.
			'360x780@3'   => 476, // 12 mini, 13 mini.
			'390x844@3'   => 460, // 12, 12 Pro, 13, 13 Pro, 14, 16e.
			'428x926@3'   => 458, // 12 Pro Max, 13 Pro Max, 14 Plus.
			'393x852@3'   => 460, // 14 Pro, 15, 15 Pro, 16.
			'430x932@3'   => 460, // 14 Pro Max, 15 Plus, 15 Pro Max, 16 Plus.
			'402x874@3'   => 460, // 16 Pro.
			'440x956@3'   => 460, // 16 Pro Max.

			/* iPad */
			'768x1024@2'  => 264, // 9.7 inch family.
			'810x1080@2'  => 264, // 10.2 inch.
			'834x1112@2'  => 264, // 10.5 inch.
			'820x1180@2'  => 264, // 10.9 inch Air and iPad 10.
			'834x1194@2'  => 264, // 11 inch Pro.
			'1024x1366@2' => 264, // 12.9 inch Pro.
			'1032x1376@2' => 264, // 11 inch Pro (M4).
			'1064x1376@2' => 264, // 13 inch Pro (M4).
			'744x1133@2'  => 326, // 8.3 inch mini.
		);
	}

	/**
	 * Profiles for everything else, mostly Android handsets.
	 *
	 * Where one key covers several models the value is the middle of the range,
	 * which keeps the error inside a couple of per cent.
	 *
	 * @return array<string,int>
	 */
	public static function generic() {
		return array(
			'412x915@2.625' => 418, // Pixel 6, 7, 8.
			'412x892@3.5'   => 512, // Pixel 6 Pro, 7 Pro.
			'448x998@3'     => 489, // Pixel 8 Pro, 9 Pro XL.
			'412x869@3.5'   => 537, // Pixel 4 XL.
			'411x823@2.625' => 443, // Pixel 3, 3a, 4.
			'393x851@2.75'  => 437, // Pixel 4a, 5.
			'360x780@3'     => 425, // Galaxy S22, S23, S24.
			'360x800@3'     => 421, // Galaxy S20, S21, S20 FE.
			'360x800@2'     => 270, // Budget 720 x 1600 handsets around 6.5 inch.
			'360x640@3'     => 424, // Older 1080 x 1920 handsets around 5.2 inch.
			'360x640@4'     => 550, // 1440 x 2560 handsets around 5.2 inch.
			'360x720@3'     => 412, // 1080 x 2160 handsets around 5.8 inch.
			'384x854@2.8125' => 395, // Xiaomi 1080 x 2400 around 6.67 inch.
			'393x873@2.75'  => 400, // 1080 x 2400 around 6.6 inch.
		);
	}

	/**
	 * Typical screen diagonals in inches, used when no profile matches.
	 *
	 * The front end turns the physical pixel diagonal into a density against
	 * these priors, which tracks real devices far better than a flat constant
	 * because a bigger panel almost always carries more pixels.
	 *
	 * @return array<string,float>
	 */
	public static function priors() {
		return array(
			'phone'      => 6.3,
			'phone_wide' => 6.7,
			'tablet'     => 10.5,
		);
	}

	/**
	 * The whole catalogue, ready to hand to the front-end script.
	 *
	 * @return array
	 */
	public static function profiles() {
		$profiles = array(
			'apple'   => self::apple(),
			'generic' => self::generic(),
			'priors'  => self::priors(),
		);

		/**
		 * Filters the screen density profiles.
		 *
		 * Add a device with its CSS portrait viewport, its device pixel ratio and
		 * the panel density in pixels per inch:
		 *
		 *     add_filter( 'srsz_device_profiles', function ( $profiles ) {
		 *         $profiles['generic']['360x772@3'] = 409;
		 *         return $profiles;
		 *     } );
		 *
		 * @param array $profiles Profiles keyed by apple, generic and priors.
		 */
		return apply_filters( 'srsz_device_profiles', $profiles );
	}
}
