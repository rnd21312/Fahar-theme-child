<?php
if (!defined('ABSPATH')) { exit; }
$fahar_watch_svg = array(
	'play'       => '<path d="M8 5.5v13l11-6.5z" />',
	'pause'      => '<path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" />',
	'replay'     => '<path d="M12 5V2L7 6l5 4V7a6 6 0 1 1-6 6H4a8 8 0 1 0 8-8z" />',
	'next'       => '<path d="M6 5.5v13l9-6.5zM17 5h2v14h-2z" />',
	'prev'       => '<path d="M18 5.5v13L9 12zM5 5h2v14H5z" />',
	'volume'     => '<path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5zM15.5 8.5a5 5 0 0 1 0 7M17.8 6a8.5 8.5 0 0 1 0 12" class="s" />',
	'mute'       => '<path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5zM16 9.5l5 5m0-5-5 5" class="s" />',
	'settings'   => '<path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7zM19.4 13.5a7.7 7.7 0 0 0 0-3l1.8-1.4-1.8-3.1-2.2.8a7.5 7.5 0 0 0-2.6-1.5L14.3 3h-3.6l-.4 2.3a7.5 7.5 0 0 0-2.6 1.5l-2.2-.8-1.8 3.1 1.8 1.4a7.7 7.7 0 0 0 0 3l-1.8 1.4 1.8 3.1 2.2-.8a7.5 7.5 0 0 0 2.6 1.5l.4 2.3h3.6l.4-2.3a7.5 7.5 0 0 0 2.6-1.5l2.2.8 1.8-3.1z" class="s" />',
	'pip'        => '<path d="M3 5h18v14H3zM12 12h7v5h-7z" class="s" />',
	'fullscreen' => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" class="s" />',
	'exit'       => '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" class="s" />',
	'back10'     => '<path d="M12 5V2L7 6l5 4V7a6 6 0 1 1-6 6H4a8 8 0 1 0 8-8z" class="s" /><text x="12" y="16" text-anchor="middle" font-size="7" font-weight="700">10</text>',
	'fwd10'      => '<path d="M12 5V2l5 4-5 4V7a6 6 0 1 0 6 6h2a8 8 0 1 1-8-8z" class="s" /><text x="12" y="16" text-anchor="middle" font-size="7" font-weight="700">10</text>',
	'share'      => '<path d="M12 16V4m0 0L8 8m4-4 4 4M5 15v3a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3" class="s" />',
	'download'   => '<path d="M12 4v11m0 0-4-4m4 4 4-4M5 19h14" class="s" />',
	'telegram'   => '<path d="M21 4 3 11l7 2.5L21 4zm0 0L10 13.500V19l3.500-3.500" class="s" />',
	'whatsapp'   => '<path d="M12 3a9 9 0 0 0-7.700 13.600L3 21l4.500-1.200A9 9 0 1 0 12 3zM9 8.500c0 3.500 3 6.500 6.500 6.500l1-1.500-2-1-.8.800c-1-.4-2-1.400-2.400-2.400l.8-.8-1-2z" class="s" />',
	'x'          => '<path d="M5 5l14 14M19 5 5 19" class="s" />',
	'email'      => '<path d="M4 6h16v12H4zM4 7l8 6 8-6" class="s" />',
	'copy'       => '<path d="M9 9h10v11H9zM5 15V4h10" class="s" />',
	'down'       => '<path d="m6 10 6 6 6-6" class="s" />',
	'autoplay'   => '<path d="M10 8.500v7l6-3.500zM12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z" class="s" />',
	'chevron'    => '<path d="m10 6 6 6-6 6" class="s" />',
	'check'      => '<path d="m5 12.5 4.5 4.5L19 7.5" class="s" />',
	'close'      => '<path d="M6 6l12 12M18 6 6 18" class="s" />',
);
$fahar_watch_icon_markup = static function ( $name, $class = '' ) use ( $fahar_watch_svg ) {
	$markup = isset( $fahar_watch_svg[ $name ] ) ? $fahar_watch_svg[ $name ] : '';
	$class .= in_array( $name, array( 'next', 'prev' ), true ) ? ' fahar-icon--dir' : '';

	return '<svg class="fahar-icon' . ( $class ? ' ' . esc_attr( trim( $class ) ) : '' ) . '" viewBox="0 0 24 24" focusable="false" aria-hidden="true">' . $markup . '</svg>';
};
$fahar_watch_button = static function ( $attribute, $icon, $label, $class = '' ) use ( $fahar_watch_icon_markup ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon markup and an escaped label.
	echo '<button class="fahar-player__button ' . esc_attr( $class ) . '" type="button" ' . esc_attr( $attribute ) . ' aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '">' . $fahar_watch_icon_markup( $icon ) . '</button>';
};
