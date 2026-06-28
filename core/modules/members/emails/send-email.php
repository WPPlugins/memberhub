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
		$message = $this->inline_button_styles( (string) $message );
		ob_start();
		include $template_path;
		return ob_get_clean();
	}
}
