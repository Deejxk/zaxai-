<?php
/** Shared, animatable line-icon set for every ZaxMS surface. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SWM_Icons {
	public static function map() {
		return array(
			'home'      => '<path d="M3.5 11 12 4l8.5 7"/><path class="zx-i-a" d="M5.5 9.5V19a1 1 0 0 0 1 1H10v-5.5h4V20h3.5a1 1 0 0 0 1-1V9.5"/>',
			'devices'   => '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect class="zx-i-a" x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><path class="zx-i-b" d="M17 14v6m-3-3h6"/>',
			'pulse'     => '<path class="zx-i-a" d="M2.5 12h4l2.2-6 4.3 12 2.4-6h6.1"/>',
			'shield'    => '<path d="M12 3 19.5 6v5.2c0 4.9-3.2 8-7.5 9.8-4.3-1.8-7.5-4.9-7.5-9.8V6z"/><path class="zx-i-a" d="m8.8 12 2.2 2.2 4.3-4.6"/>',
			'user'      => '<circle class="zx-i-a" cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
			'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path class="zx-i-a" d="M15.5 4.6a3.5 3.5 0 0 1 0 6.8M17.5 14.2a6 6 0 0 1 4 5.8"/>',
			'settings'  => '<path class="zx-i-a" d="M4 7h9m4 0h3M4 17h3m4 0h9"/><circle class="zx-i-b" cx="15" cy="7" r="2.2"/><circle class="zx-i-c" cx="9" cy="17" r="2.2"/>',
			'phone'     => '<rect class="zx-i-a" x="6.5" y="2.5" width="11" height="19" rx="2.6"/><path d="M10.5 5.5h3M11 18.5h2"/>',
			'monitor'   => '<rect class="zx-i-a" x="2.5" y="4" width="19" height="12.5" rx="2"/><path d="M8.5 20.5h7M12 16.5v4"/>',
			'tablet'    => '<rect class="zx-i-a" x="4" y="2.5" width="16" height="19" rx="2.4"/><path d="M11 18.5h2"/>',
			'mobile'    => '<rect class="zx-i-a" x="7" y="3" width="10" height="18" rx="2.2"/><path d="M11 18h2"/>',
			'globe'     => '<circle cx="12" cy="12" r="9"/><path class="zx-i-a" d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
			'plus'      => '<path class="zx-i-a" d="M12 5v14M5 12h14"/>',
			'play'      => '<path class="zx-i-a" d="M8 5.5v13l10.5-6.5z"/>',
			'stop'      => '<rect class="zx-i-a" x="6.5" y="6.5" width="11" height="11" rx="2"/>',
			'edit'      => '<path class="zx-i-a" d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
			'trash'     => '<path class="zx-i-a" d="M4 7h16M9.5 7V4.5h5V7"/><path d="M6 7l1 13h10l1-13M10 11v5M14 11v5"/>',
			'more'      => '<circle cx="5.5" cy="12" r="1.3"/><circle class="zx-i-a" cx="12" cy="12" r="1.3"/><circle cx="18.5" cy="12" r="1.3"/>',
			'switch'    => '<path class="zx-i-a" d="M7 7h11l-3-3m3 3-3 3"/><path class="zx-i-b" d="M17 17H6l3 3m-3-3 3-3"/>',
			'sun'       => '<circle cx="12" cy="12" r="3.8"/><path class="zx-i-a" d="M12 2.5v2M12 19.5v2M4.6 4.6 6 6M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4 6 18M18 6l1.4-1.4"/>',
			'moon'      => '<path class="zx-i-a" d="M20 15.2A8.4 8.4 0 0 1 8.8 4a8.5 8.5 0 1 0 11.2 11.2Z"/>',
			'logout'    => '<path d="M14 4h4.5a1.5 1.5 0 0 1 1.5 1.5v13a1.5 1.5 0 0 1-1.5 1.5H14"/><path class="zx-i-a" d="M10 8l-4 4 4 4M6 12h10"/>',
			'lock'      => '<rect x="4.5" y="10.5" width="15" height="10.5" rx="2.6"/><path class="zx-i-a" d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><path d="M12 14.5v2.5"/>',
			'key'       => '<circle cx="8" cy="15" r="4"/><path class="zx-i-a" d="m11 12 8-8m-3 3 2.2 2.2"/>',
			'clock'     => '<circle cx="12" cy="12" r="9"/><path class="zx-i-a" d="M12 7v5l3.2 2"/>',
			'network'   => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path class="zx-i-a" d="m8.3 10.8 7.4-3.6M8.3 13.2l7.4 3.6"/>',
			'search'    => '<circle cx="11" cy="11" r="6.5"/><path class="zx-i-a" d="m16 16 4.5 4.5"/>',
			'check'     => '<path class="zx-i-a" d="m5 12.5 4.5 4.5L19 7.5"/>',
			'x'         => '<path class="zx-i-a" d="M6 6l12 12M18 6 6 18"/>',
			'alert'     => '<path d="M12 3.5 21.5 20h-19z"/><path class="zx-i-a" d="M12 10v4.5M12 17.2v.3"/>',
			'info'      => '<circle cx="12" cy="12" r="9"/><path class="zx-i-a" d="M12 11v5.5M12 7.8v.3"/>',
			'chevron'   => '<path class="zx-i-a" d="m9 5.5 6.5 6.5L9 18.5"/>',
			'chevdown'  => '<path class="zx-i-a" d="m5.5 9 6.5 6.5L18.5 9"/>',
			'arrow'     => '<path class="zx-i-a" d="M4.5 12h14.5M13.5 6.5 19 12l-5.5 5.5"/>',
			'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2.4"/><path class="zx-i-a" d="m3.8 6.5 8.2 6.5 8.2-6.5"/>',
			'help'      => '<circle cx="12" cy="12" r="9"/><path class="zx-i-a" d="M9.4 9.3a2.7 2.7 0 0 1 5.2 1c0 1.8-2.6 2.2-2.6 4M12 17.2v.3"/>',
			'doc'       => '<path d="M6 2.8h8.2L19 7.6V20a1.2 1.2 0 0 1-1.2 1.2H6A1.2 1.2 0 0 1 4.8 20V4A1.2 1.2 0 0 1 6 2.8Z"/><path class="zx-i-a" d="M14 3v5h5M8.5 12.5h7M8.5 16.5h5"/>',
			'receipt'   => '<path d="M5.5 3h13v18l-2.2-1.5-2.1 1.5-2.2-1.5-2.2 1.5-2.1-1.5L5.5 21z"/><path class="zx-i-a" d="M9 8.5h6M9 12.5h6M9 16h3.5"/>',
			'menu'      => '<path class="zx-i-a" d="M4 7h16M4 12h16M4 17h16"/>',
			'external'  => '<path d="M18 13.5V19a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 4 19V7.5A1.5 1.5 0 0 1 5.5 6H11"/><path class="zx-i-a" d="M14.5 3.5H20.5v6M20 4l-9 9"/>',
			'refresh'   => '<path class="zx-i-a" d="M20 6.5v5h-5M4 17.5v-5h5"/><path class="zx-i-a" d="M5.8 9a7 7 0 0 1 12.4-1.6L20 11.5M18.2 15a7 7 0 0 1-12.4 1.6L4 12.5"/>',
			'eye'       => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle class="zx-i-a" cx="12" cy="12" r="3"/>',
			'bolt'      => '<path class="zx-i-a" d="M13 2.5 4.5 13.5H12l-1 8 8.5-11H12z"/>',
			'layers'    => '<path class="zx-i-a" d="m12 3 9 5-9 5-9-5z"/><path class="zx-i-b" d="m3 13 9 5 9-5"/>',
			'server'    => '<rect x="3.5" y="4" width="17" height="7" rx="2"/><rect x="3.5" y="13" width="17" height="7" rx="2"/><path class="zx-i-a" d="M7.5 7.5h.2M7.5 16.5h.2"/>',
			'cloud'     => '<path class="zx-i-a" d="M7 18.5h10.5a4 4 0 0 0 .6-8 6 6 0 0 0-11.5-1.4A4.5 4.5 0 0 0 7 18.5Z"/>',
			'sparkle'   => '<path class="zx-i-a" d="M12 3.5 13.8 9.2 19.5 11 13.8 12.8 12 18.5 10.2 12.8 4.5 11 10.2 9.2z"/><path d="M19 3v3M17.5 4.5h3"/>',
			'chart'     => '<path d="M3.5 20.5h17"/><path class="zx-i-a" d="M7 17v-5M12 17V7M17 17v-8"/>',
			'filter'    => '<path class="zx-i-a" d="M4 5.5h16l-6.2 7.2v5.8l-3.6 1.8v-7.6z"/>',
			'camera'    => '<path d="M4 8h3l1.6-2.5h6.8L17 8h3a1 1 0 0 1 1 1v9.5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Z"/><circle class="zx-i-a" cx="12" cy="13.2" r="3.4"/>',
			'fingerprint' => '<path class="zx-i-a" d="M6.5 18.5A10 10 0 0 1 5 12a7 7 0 0 1 14 0v1M9 20a12 12 0 0 1-1-8 4 4 0 0 1 8 0c0 3-.4 5.5-1.6 8M12 12c0 3.5-.6 6-2 8.5M17.6 17.5c.3-1 .4-2 .4-3"/>',
			'wallet'    => '<path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H18v4"/><rect x="4" y="9" width="16.5" height="11" rx="2.4"/><circle class="zx-i-a" cx="16.2" cy="14.5" r="1.2"/>',
			'rocket'    => '<path class="zx-i-a" d="M14.5 4.5c3-1 5-1 5-1s0 2-1 5L12 15l-3-3z"/><path d="M9 12 5.5 11 8 8.5h4M12 15l1 3.5 2.5-2.5v-4M6.5 17.5 4 20"/>',
			'support'   => '<path d="M4.5 13v-1.5a7.5 7.5 0 0 1 15 0V13"/><rect class="zx-i-a" x="3.5" y="12.5" width="4" height="6" rx="1.6"/><rect class="zx-i-a" x="16.5" y="12.5" width="4" height="6" rx="1.6"/><path d="M18.5 18.5c0 1.5-1.8 2.5-4.5 2.5"/>',
		);
	}

	/** Render an icon. $class adds extra classes; animations are triggered by CSS on hover, focus, and active states. */
	public static function svg( $name, $class = '' ) {
		$map  = self::map();
		$path = isset( $map[ $name ] ) ? $map[ $name ] : $map['sparkle'];
		// pathLength lets CSS "draw" any icon with the same dash values.
		$path = str_replace( array( '<path ', '<circle ', '<rect ', '<ellipse ' ), array( '<path pathLength="100" ', '<circle pathLength="100" ', '<rect pathLength="100" ', '<ellipse pathLength="100" ' ), $path );
		return '<svg class="zx-i ' . esc_attr( $class ) . '" data-i="' . esc_attr( $name ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $path . '</svg>';
	}

	/** The ten available logo concepts (see assets/logos). */
	public static function logos() {
		return array( '01' => 'Prism', '02' => 'Stacked Spaces', '03' => 'Hex Node', '04' => 'Orbit', '05' => 'Multi Grid', '06' => 'Gold Monogram', '07' => 'Linked Spaces', '08' => 'Shield', '09' => 'Device Duo', '10' => 'Ribbon Z' );
	}

	public static function logo_id() {
		$s  = get_option( 'zaxms_site_settings', array() );
		$id = isset( $s['logo'] ) ? (string) $s['logo'] : '05';
		return isset( self::logos()[ $id ] ) ? $id : '05';
	}

	public static function logo_url( $kind = 'svg', $id = null ) {
		$id = $id ?: self::logo_id();
		return SWM_URL . 'assets/logos/' . ( 'svg' === $kind ? 'mark-' . $id . '.svg' : 'icon-' . $id . '-' . $kind . '.png' );
	}

	/** Inline SVG of a logo mark; gradient ids are made unique so several marks can share a page. */
	public static function mark_svg( $id = null ) {
		static $n = 0;
		$id   = $id ?: self::logo_id();
		$file = SWM_DIR . 'assets/logos/mark-' . $id . '.svg';
		$svg  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$n++;
		$svg = preg_replace( '/id="(l\d+[a-z])"/', 'id="$1_' . $n . '"', $svg );
		$svg = preg_replace( '/url\(#(l\d+[a-z])\)/', 'url(#$1_' . $n . ')', $svg );
		return str_replace( '<svg ', '<svg aria-hidden="true" focusable="false" ', trim( $svg ) );
	}

	/** The ZaxMultiSpace brand mark, using the logo chosen in admin settings. */
	public static function logo( $class = '' ) {
		return '<span class="zx-logo ' . esc_attr( $class ) . '" data-logo="' . esc_attr( self::logo_id() ) . '" aria-hidden="true">' . self::mark_svg() . '</span>';
	}

	public static function platform_short() {
		return array( 'facebook' => 'Fb', 'instagram' => 'Ig', 'tiktok' => 'Tk', 'x' => 'X', 'linkedin' => 'in', 'youtube' => 'Yt', 'pinterest' => 'Pi', 'reddit' => 'Rd', 'other' => '•••' );
	}

	public static function platform_colors() {
		return array(
			'facebook' => '#1877F2', 'instagram' => '#E1306C', 'tiktok' => '#111827', 'x' => '#0F1419',
			'linkedin' => '#0A66C2', 'youtube' => '#FF0033', 'pinterest' => '#E60023', 'reddit' => '#FF4500', 'other' => '#6366F1',
		);
	}
}
