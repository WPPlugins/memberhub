<?php

namespace Membership\Base;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Singleton;
use Membership\Utils\Helper;
use Membership\Core\Models\Members as MemberModel;
use Membership\Core\Models\Plans;
use Membership\Core\Modules\Members\Emails\Send_Email;

class Actions {

	use Singleton;

	/**
	 * Initialize
	 */
	public function init() {
		$callback = array( 'save_membership_settings', 'resend_email', 'send_members_email', 'retry_members_email', 'preview_members_email' );
		if ( ! empty( $callback ) ) {
			foreach ( $callback as $key => $value ) {
				add_action( 'wp_ajax_' . $value, array( $this, $value ) );
			}
		}
	}

	/**
	 * Save settings
	 */
	public function save_membership_settings() {
		Helper::instance()->verify_nonce( 'ult_mem_nonce', isset( $_POST['ult_mem_nonce'] ) ? sanitize_key( wp_unslash( $_POST['ult_mem_nonce'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		if ( ! current_user_can( apply_filters( 'memberhub_admin_capability', 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You are not allowed to do this.', 'memberhub' ), 'code' => 403 ), 403 );
		}
		$post_data = filter_input_array( INPUT_POST, FILTER_SANITIZE_SPECIAL_CHARS );
		$params    = ! empty( $post_data['params'] ) ? $post_data['params'] : array();
		$message = '';
		if ( empty( $params['status'] ) ) {
			$params['status'] = 'no';
		}

		if ( ! empty( $params['membership_settings'] ) && $params['membership_settings'] == 'membership_settings' ) {
			if ( isset( $_POST['params']['non_member_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$params['non_member_msg'] = wp_kses_post( wp_unslash( $_POST['params']['non_member_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			}
			$settings_key = Helper::get_settings_key();
			foreach ( $settings_key as $key => $value ) {
				$settings_key[ $key ] = ! empty( $params[ $key ] ) ? $params[ $key ] : '';
			}
			update_option( 'membership_settings', $settings_key );
			$message = esc_html__( 'Settings Save Successfully', 'memberhub' );
		} elseif ( ! empty( $params['membership_plans'] ) && $params['membership_plans'] == 'membership_plans' ) {
			$title = ! empty( $params['plan_name'] ) ? $params['plan_name'] : esc_html__( 'Membership Plan', 'memberhub' );
			if ( ! empty( $params['plan_features'] ) ) {
				$params['plan_features'] = wp_specialchars_decode( $params['plan_features'], ENT_QUOTES );
			}
			if ( ! empty( $params['plan_packages'] ) ) {
				$params['plan_packages'] = wp_specialchars_decode( $params['plan_packages'], ENT_QUOTES );
			}
			// FILTER_SANITIZE_SPECIAL_CHARS stores ' as &#39;, which the edit form's
			// esc_textarea() then re-encodes on every save. Store plain text instead.
			if ( isset( $_POST['params']['description'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$params['description'] = sanitize_textarea_field( Helper::decode_entities( wp_unslash( $_POST['params']['description'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			}
			$is_new_plan = empty( $params['ID'] );
			$plan_id     = $this->insert_membership_data( $params, $title, MH_MEMBER_PLAN );
			$message     = $is_new_plan
				? esc_html__( 'Membership Plan Added Successfully', 'memberhub' )
				: esc_html__( 'Subscription saved.', 'memberhub' );

			// Plan editor stays on the edit screen after saving.
			wp_send_json_success(
				array(
					'message'  => $message,
					'plan_id'  => (int) $plan_id,
					'edit_url' => admin_url( 'admin.php?page=um-plans&plan=update_plan&plan_id=' . (int) $plan_id ),
				)
			);
		} elseif ( ! empty( $params['membership_members'] ) && $params['membership_members'] == 'membership_members' ) {
			// Quick action "Cancel": a cancelled membership (stops Stripe / PayPal billing), not just disabled.
			if ( ( $params['mh_cancel_membership'] ?? '' ) === 'yes' ) {
				$params['status'] = MH_MEMBER_CANCEL_STATUS;
			}
			unset( $params['mh_cancel_membership'] );
			if ( ! empty( $params['member_user'] ) ) {
				$is_edit = ! empty( $params['ID'] );
				$this->save_member( $params, ! $is_edit );
				$message = $is_edit
					? esc_html__( 'Member Updated Successfully', 'memberhub' )
					: esc_html__( 'Member Added Successfully', 'memberhub' );
			} else {
				$message = esc_html__( 'User Missing', 'memberhub' );
			}
		}

		wp_send_json_success( array( 'message' => $message ) );

		wp_die();
	}

	/**
	 * Nonce + capability check for the Member Emails AJAX actions.
	 */
	private function member_email_guard() {
		Helper::instance()->verify_nonce( 'ult_mem_nonce', isset( $_POST['ult_mem_nonce'] ) ? sanitize_key( wp_unslash( $_POST['ult_mem_nonce'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! current_user_can( apply_filters( 'memberhub_admin_capability', 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You are not allowed to do this.', 'memberhub' ) ), 403 );
		}
	}

	/**
	 * Subject, heading, message and audience from the compose form.
	 */
	private function member_email_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in member_email_guard().
		$ids  = function ( $key ) {
			return isset( $_POST[ $key ] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST[ $key ] ) ) ) ) : array();
		};
		$type = isset( $_POST['audience'] ) ? sanitize_key( wp_unslash( $_POST['audience'] ) ) : 'all';
		$data = array(
			'subject'  => isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '',
			'title'    => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
			'message'  => isset( $_POST['message'] ) ? wp_kses_post( wp_unslash( $_POST['message'] ) ) : '',
			'audience' => array(
				'type'    => in_array( $type, array( 'all', 'plans', 'specific' ), true ) ? $type : 'all',
				'plans'   => $ids( 'plans' ),
				'include' => $ids( 'include' ),
				'exclude' => $ids( 'exclude' ),
			),
			'id'       => isset( $_POST['record_id'] ) ? absint( $_POST['record_id'] ) : 0,
		);
		// phpcs:enable

		return $data;
	}

	/**
	 * Active members an audience selects.
	 *
	 * @param array $audience type (all|plans|specific), plans, include, exclude.
	 * @return array user_id => person (see MemberModel::active_recipients()).
	 */
	public static function member_email_recipients( $audience ) {
		$people = MemberModel::active_recipients();
		$type   = $audience['type'] ?? 'all';
		if ( 'plans' === $type ) {
			$plans  = array_map( 'absint', (array) ( $audience['plans'] ?? array() ) );
			$people = array_filter(
				$people,
				function ( $p ) use ( $plans ) {
					return (bool) array_intersect( $p['plan_ids'], $plans );
				}
			);
		} elseif ( 'specific' === $type ) {
			$people = array_intersect_key( $people, array_flip( array_map( 'absint', (array) ( $audience['include'] ?? array() ) ) ) );
		}

		return array_diff_key( $people, array_flip( array_map( 'absint', (array) ( $audience['exclude'] ?? array() ) ) ) );
	}

	/**
	 * The email one member receives, with {user_name}, {plan_name} and {site_name} filled in.
	 */
	private function member_email_for( $user_id, $person, $subject, $title, $message ) {
		$values = array(
			is_array( $person['plans'] ) ? implode( ', ', $person['plans'] ) : (string) $person['plans'],
			$person['name'],
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		);
		$tags   = array( '{plan_name}', '{user_name}', '{site_name}' );

		return new Send_Email(
			array(
				'data'      => array(
					'mail_type'   => 'all_members',
					'member_user' => (int) $user_id,
					'user_name'   => $person['name'],
					'user_email'  => $person['email'],
				),
				'recipient' => $person['email'],
				'subject'   => str_replace( $tags, $values, $subject ),
				'title'     => str_replace( $tags, $values, $title ),
				'message'   => str_replace( $tags, array_map( 'esc_html', $values ), $message ),
			)
		);
	}

	/**
	 * Member Emails → Send / Send test to me / Save draft.
	 */
	public function send_members_email() {
		$this->member_email_guard();
		$req  = $this->member_email_request();
		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'send'; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( 'draft' === $mode ) {
			$id = MemberModel::save_member_email_record( array_merge( $req, array( 'draft' => true ) ) );
			if ( ! $id ) {
				wp_send_json_error( array( 'message' => esc_html__( 'The draft could not be saved.', 'memberhub' ) ) );
			}
			wp_send_json_success(
				array(
					'message'   => esc_html__( 'Draft saved.', 'memberhub' ),
					'record_id' => $id,
				)
			);
		}

		if ( '' === $req['subject'] ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter a subject.', 'memberhub' ) ) );
		}
		if ( '' === trim( wp_strip_all_tags( $req['message'] ) ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please write a message.', 'memberhub' ) ) );
		}

		$recipients = self::member_email_recipients( $req['audience'] );

		if ( 'test' === $mode ) {
			$me     = wp_get_current_user();
			$sample = $recipients ? reset( $recipients ) : array( 'plans' => array( __( 'Your plan', 'memberhub' ) ) );
			$person = array(
				'name'  => $me->display_name,
				'email' => $me->user_email,
				'plans' => $sample['plans'],
			);
			$mail   = $this->member_email_for( $me->ID, $person, '[' . __( 'Test', 'memberhub' ) . '] ' . $req['subject'], $req['title'], $req['message'] );
			if ( ! $mail->send() ) {
				wp_send_json_error( array( 'message' => esc_html__( 'The test email could not be sent. Check your site\'s mail settings (e.g. an SMTP plugin).', 'memberhub' ) ) );
			}
			wp_send_json_success(
				array(
					/* translators: %s: admin email address. */
					'message' => sprintf( esc_html__( 'Test email sent to %s.', 'memberhub' ), $me->user_email ),
				)
			);
		}

		if ( 'specific' === $req['audience']['type'] && empty( $req['audience']['include'] ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please select at least one member.', 'memberhub' ) ) );
		}
		if ( 'plans' === $req['audience']['type'] && empty( $req['audience']['plans'] ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please select at least one plan.', 'memberhub' ) ) );
		}
		if ( empty( $recipients ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'No active members match your selection.', 'memberhub' ) ) );
		}

		$log = array();
		foreach ( $recipients as $user_id => $person ) {
			$log[] = array(
				'user_id' => (int) $user_id,
				'name'    => $person['name'],
				'email'   => $person['email'],
				'plans'   => implode( ', ', $person['plans'] ),
				'sent'    => (bool) $this->member_email_for( $user_id, $person, $req['subject'], $req['title'], $req['message'] )->send(),
			);
		}

		$record_id = MemberModel::save_member_email_record( array_merge( $req, array( 'log' => $log ) ) );
		$view_url  = $record_id ? admin_url( 'admin.php?page=um-member-emails&action=view&id=' . $record_id ) : '';
		$sent      = count( array_filter( wp_list_pluck( $log, 'sent' ) ) );
		$total     = count( $log );

		if ( 0 === $sent ) {
			wp_send_json_error(
				array(
					'message'  => esc_html__( 'The email could not be sent. Check your site\'s mail settings (e.g. an SMTP plugin).', 'memberhub' ),
					'view_url' => $view_url,
				)
			);
		}
		wp_send_json_success(
			array(
				'view_url' => $view_url,
				'message'  => $sent === $total
					/* translators: %d: number of members emailed. */
					? sprintf( _n( 'Email sent to %d member.', 'Email sent to %d members.', $sent, 'memberhub' ), $sent )
					/* translators: 1: sent count, 2: total count. */
					: sprintf( __( 'Email sent to %1$d of %2$d members. Some could not be sent; check your mail settings.', 'memberhub' ), $sent, $total ),
			)
		);
	}

	/**
	 * Member Emails → Retry: resend a record to the members it failed for.
	 */
	public function retry_members_email() {
		$this->member_email_guard();
		$id = isset( $_POST['record_id'] ) ? absint( $_POST['record_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! $id || get_post_type( $id ) !== MemberModel::EMAIL_RECORD_TYPE || 'publish' !== get_post_status( $id ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Email not found.', 'memberhub' ) ) );
		}
		$log     = (array) get_post_meta( $id, '_mh_recipients', true );
		$subject = (string) get_post_field( 'post_title', $id, 'raw' );
		$title   = (string) get_post_meta( $id, '_mh_email_title', true );
		$message = (string) get_post_field( 'post_content', $id, 'raw' );
		$fixed   = 0;
		foreach ( $log as $i => $row ) {
			if ( ! empty( $row['sent'] ) || empty( $row['email'] ) ) {
				continue;
			}
			$person = array(
				'name'  => $row['name'] ?? '',
				'email' => $row['email'],
				'plans' => (string) ( $row['plans'] ?? '' ),
			);
			if ( $this->member_email_for( (int) ( $row['user_id'] ?? 0 ), $person, $subject, $title, $message )->send() ) {
				$log[ $i ]['sent'] = true;
				++$fixed;
			}
		}
		MemberModel::update_member_email_log( $id, $log );
		$left = count( $log ) - count( array_filter( wp_list_pluck( $log, 'sent' ) ) );

		$payload = array(
			/* translators: 1: number resent, 2: number still failing. */
			'message' => $left ? sprintf( __( 'Resent to %1$d. %2$d still failed; check your mail settings.', 'memberhub' ), $fixed, $left ) : sprintf( _n( 'Resent to %d member. Everyone has it now.', 'Resent to %d members. Everyone has it now.', $fixed, 'memberhub' ), $fixed ),
		);
		$left ? wp_send_json_error( $payload ) : wp_send_json_success( $payload );
	}

	/**
	 * Member Emails → live preview: the email as one member would receive it.
	 */
	public function preview_members_email() {
		$this->member_email_guard();
		$req     = $this->member_email_request();
		$user_id = isset( $_POST['preview_user'] ) ? absint( $_POST['preview_user'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$people  = MemberModel::active_recipients();
		if ( $user_id && isset( $people[ $user_id ] ) ) {
			$person = $people[ $user_id ];
		} else {
			$me      = wp_get_current_user();
			$user_id = $me->ID;
			$person  = array(
				'name'  => $me->display_name,
				'email' => $me->user_email,
				'plans' => array( __( 'Your plan', 'memberhub' ) ),
			);
		}
		$mail = $this->member_email_for( $user_id, $person, $req['subject'], $req['title'], $req['message'] );
		wp_send_json_success(
			array(
				'subject' => $mail->get_subject(),
				'to'      => $person['email'],
				'html'    => $mail->get_template_content(),
			)
		);
	}

	/**
	 * Insert member
	 *
	 * @param [type] $params
	 */
	public function save_member( $params, $mail = true ) {
		$member    = esc_html__( 'Member', 'memberhub' );
		$title     = ! empty( $params['member_user'] ) ? $member . ' ' . $params['member_user'] : $member;

		$member_id = $this->insert_membership_data( $params, $title, MH_MEMBERSHIP_MEMBER );
		// A pending (unpaid) membership grants no access and sends no welcome mail until activated.
		if ( ! empty( $member_id ) && ( $params['status'] ?? '' ) !== 'pending' ) {
			MemberModel::save_member_data( $params['member_user'], $params['member_plan_id'], $member_id );
			if ( $mail ) {
				MemberModel::new_member_mail( $params['member_user'], $params['member_plan_id'] );
			}
		}

		return $member_id;
	}

	/**
	 * insert plan,member
	 */
	private function insert_membership_data( $params, $title, $post_type ) {
		$id = null;
		$ID = ! empty( $params['ID'] ) ? $params['ID'] : '';
		if ( $ID == '' ) {
			$id = wp_insert_post(
				array(
					'post_title'   => $title,
					'post_type'    => $post_type,
					'post_content' => '',
					'post_status'  => 'publish',
				)
			);
		} else {
			$post_update = array(
				'ID'         => $ID,
				'post_title' => $title,
			);
			wp_update_post( $post_update );
			$id = $ID;
		}

		if ( ! empty( $id ) ) {
			if ( $post_type == MH_MEMBER_PLAN && ( !empty( $params['subscription_price'] )
			 && $params['subscription_price'] !== '' ) ) {
				Plans::set_package_price( $id, $params['subscription_price'] );
			}
			if ( $post_type == MH_MEMBER_PLAN ) {
				// Changing the slug of an existing plan is a Pro feature.
				if ( $ID !== '' && ! class_exists( 'MemberHubPro' ) ) {
					$params['plan_slug'] = get_post_meta( $ID, 'plan_slug', true );
				}
				$slug_source         = ! empty( $params['plan_slug'] ) ? $params['plan_slug'] : $title;
				$params['plan_slug'] = Plans::unique_slug( $slug_source, $id );

				// Feature image: store attachment ID and mirror it as the post thumbnail.
				if ( isset( $params['plan_image'] ) ) {
					$image_id = absint( $params['plan_image'] );
					if ( $image_id && wp_attachment_is_image( $image_id ) ) {
						$params['plan_image'] = $image_id;
						set_post_thumbnail( $id, $image_id );
					} else {
						$params['plan_image'] = '';
						delete_post_thumbnail( $id );
					}
				}
			}
			foreach ( $params as $key => $value ) {
				update_post_meta( $id, $key, $value );
			}
			if ( $post_type == MH_MEMBERSHIP_MEMBER ) {
				MemberModel::membership_end_date( $id, $params['member_plan_id'] );
			}
		}

		return $id;
	}

	/**
	 * Resend email
	 */
	public function resend_email() {
		Helper::instance()->verify_nonce( 'ult_mem_nonce', isset( $_POST['ult_mem_nonce'] ) ? sanitize_key( wp_unslash( $_POST['ult_mem_nonce'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		if ( ! current_user_can( apply_filters( 'memberhub_admin_capability', 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You are not allowed to do this.', 'memberhub' ), 'code' => 403 ), 403 );
		}
		$post_data     = filter_input_array( INPUT_POST, FILTER_SANITIZE_SPECIAL_CHARS );
		$re_send_email = ! empty( $post_data['re_send_email'] ) ? $post_data['re_send_email'] : 're_send_email';
		$user_id       = ! empty( $post_data['user_id'] ) ? $post_data['user_id'] : '';
		$plan_id       = ! empty( $post_data['plan_id'] ) ? $post_data['plan_id'] : '';
		$txt           = esc_html__( 'Sent', 'memberhub' );

		if ( $re_send_email == 'new-mem-resend' ) {
			$result = MemberModel::new_member_mail( $user_id, $plan_id );
			$txt    = $result == true ? esc_html__( 'Sent', 'memberhub' ) : esc_html__( 'Re-Send', 'memberhub' );
		}

		wp_send_json_success( array( 'txt' => $txt ) );
	}
}
