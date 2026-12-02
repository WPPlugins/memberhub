<?php

namespace Membership\Core\Modules\Members\Emails;

defined( 'ABSPATH' ) || exit;

use Membership\Base\Email;
use Membership\Utils\Singleton;
use CreateMembers;

class Send_Email extends Email {

	use Singleton;

	public $data;
	private $subject   = '';
	private $recipient = '';
	private $title     = '';
	private $message   = '';

	/**
	 * Send Email to all Members
	 */
	public function __construct( $args ) {
		$this->data      = $args['data'];
		$this->subject   = $args['subject'];
		$this->recipient = $args['recipient'];
		$this->title     = $args['title'];
		$this->message   = $args['message'];

		parent::__construct();
	}

	/**
	 * Get email recipient
	 *
	 * @return string
	 */
	public function get_recipient() {
		return $this->recipient;
	}

	/**
	 * Get new event email
	 *
	 * @return string
	 */
	public function get_subject() {
		return $this->subject;
	}

	/**
	 * Get email title
	 *
	 * @return string
	 */
	public function get_title() {
		return $this->title;
	}

	private function inline_button_styles( $html ) {
		if ( empty( $html ) ) {
			return $html;
		}

		$layout = 'display:inline-block;text-decoration:none !important;padding:14px 32px;border-radius:8px;font-size:16px;font-weight:600;line-height:1.4;color:#ffffff !important;';

		// Inject layout styles. If a style attr exists, prepend layout so the
		// block editor's colour (declared last) wins. Otherwise add with default blue.
		$html = preg_replace_callback(
			'/(<a\s[^>]*class="[^"]*wp-block-button__link[^"]*"[^>]*)(>)/is',
			function ( $m ) use ( $layout ) {
				$attrs = $m[1];
				if ( preg_match( '/\sstyle="([^"]*)"/i', $attrs, $s ) ) {
					$attrs = preg_replace( '/\sstyle="[^"]*"/i', ' style="' . $layout . $s[1] . '"', $attrs );
				} else {
					$attrs .= ' style="' . $layout . 'background-color:#1d4ed8;"';
				}
				return $attrs . $m[2];
			},
			$html
		);

		if ( ! is_string( $html ) ) {
			return '';
		}

		return str_replace(
			'class="wp-block-buttons"',
			'class="wp-block-buttons" style="margin:28px 0 8px;text-align:center;"',
			$html
		);
	}

	/**
	 * Block editor palette choices are saved as classes (has-vivid-red-color,
	 * has-pale-cyan-blue-background-color, has-large-font-size) that need the theme's
	 * CSS. Email clients don't have it, so turn them into inline styles.
	 *
	 * @param string $html Rendered blocks.
	 * @return string
	 */
	public static function inline_preset_styles( $html ) {
		if ( '' === $html || false === strpos( $html, 'has-' ) || ! function_exists( 'wp_get_global_settings' ) ) {
			return $html;
		}

		$flatten = function ( $groups, $value_key ) {
			$map = array();
			foreach ( array( 'default', 'theme', 'custom' ) as $origin ) { // Later origins win, like in themes.
				foreach ( (array) ( $groups[ $origin ] ?? array() ) as $item ) {
					if ( ! empty( $item['slug'] ) && ! empty( $item[ $value_key ] ) && is_string( $item[ $value_key ] ) ) {
						$map[ $item['slug'] ] = $item[ $value_key ];
					}
				}
			}
			return $map;
		};
		// The email editor's own palette (keep in sync with mhMountBlockEditor in assets/js/admin.js) wins over the theme's.
		$colors = array_merge(
			$flatten( wp_get_global_settings( array( 'color', 'palette' ) ), 'color' ),
			array(
				'black'  => '#000000',
				'white'  => '#ffffff',
				'accent' => '#2563eb',
				'dark'   => '#111827',
				'muted'  => '#6b7280',
			)
		);
		$grads  = array_merge(
			$flatten( wp_get_global_settings( array( 'color', 'gradients' ) ), 'gradient' ),
			array(
				'blue-purple' => 'linear-gradient(135deg, #2563eb 0%, #7c3aed 100%)',
				'dark-blue'   => 'linear-gradient(135deg, #111827 0%, #2563eb 100%)',
			)
		);
		$sizes  = $flatten( wp_get_global_settings( array( 'typography', 'fontSizes' ) ), 'size' );
		/** Filter the preset slug → value maps used to inline email styles. */
		$colors = (array) apply_filters( 'memberhub_email_preset_colors', $colors );

		return preg_replace_callback(
			'/<([a-z][a-z0-9]*)(\s[^>]*?\bclass="([^"]*\bhas-[^"]*)"[^>]*)>/i',
			function ( $m ) use ( $colors, $grads, $sizes ) {
				$css = array();
				foreach ( preg_split( '/\s+/', $m[3] ) as $class ) {
					if ( preg_match( '/^has-(.+)-background-color$/', $class, $c ) && isset( $colors[ $c[1] ] ) ) {
						$css[] = 'background-color:' . $colors[ $c[1] ];
					} elseif ( preg_match( '/^has-(.+)-gradient-background$/', $class, $c ) && isset( $grads[ $c[1] ] ) ) {
						$css[] = 'background:' . $grads[ $c[1] ];
					} elseif ( preg_match( '/^has-(.+)-border-color$/', $class, $c ) && isset( $colors[ $c[1] ] ) ) {
						$css[] = 'border-color:' . $colors[ $c[1] ];
					} elseif ( preg_match( '/^has-(.+)-font-size$/', $class, $c ) && isset( $sizes[ $c[1] ] ) ) {
						$css[] = 'font-size:' . $sizes[ $c[1] ];
					} elseif ( preg_match( '/^has-(.+)-color$/', $class, $c ) && isset( $colors[ $c[1] ] ) && 'text' !== $c[1] && 'link' !== $c[1] ) {
						$css[] = 'color:' . $colors[ $c[1] ];
					}
				}
				if ( ! $css ) {
					return $m[0];
				}
				$css   = implode( ';', array_map( 'esc_attr', $css ) );
				$attrs = $m[2];
				// Existing inline style (custom colours, spacing) is kept and wins over presets.
				if ( preg_match( '/\sstyle="([^"]*)"/i', $attrs, $s ) ) {
					$attrs = preg_replace( '/\sstyle="[^"]*"/i', ' style="' . $css . ';' . $s[1] . '"', $attrs, 1 );
				} else {
					$attrs .= ' style="' . $css . '"';
				}
				return '<' . $m[1] . $attrs . '>';
			},
			$html
		);
	}

	/**
	 * Get template new event email
	 */
	public function get_template() {
		$template_path = \Memberhub::modules_dir() . 'members/views/emails/all-members.php';
		if ( ! file_exists( $template_path ) ) {
			return '';
		}
		$member  = $this->data;
		$message = html_entity_decode( $this->message );
		$message = has_blocks( $message ) ? do_blocks( $message ) : wpautop( $message );
		$message = self::inline_preset_styles( (string) $message );
		$message = $this->inline_button_styles( (string) $message );
		ob_start();
		include $template_path;
		return ob_get_clean();
	}
}
