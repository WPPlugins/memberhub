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
		$callback = array( 'save_membership_settings', 'resend_email' );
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
				$this->send_email_all_members( $params );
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
	 * Send Message to all members
	 *
	 * @param [type] $params
	 */
	private function send_email_all_members( $params ) {
		if ( ! empty( $params['members_message'] ) && ! empty( $params['message_plan'] ) ) {
			$meta_data      = array(
				'key'     => 'member_plan',
				'value'   => is_array( $params['message_plan'] ) ? $params['message_plan'] : array( $params['message_plan'] ),
				'compare' => 'IN',
			);
			$recipient_data = MemberModel::instance()->get_all_data( -1, false, $meta_data );
			if ( empty( $recipient_data ) ) {
				return;
			}

			foreach ( $recipient_data as $key => $value ) {
				$value['mail_type'] = 'all_members';
				$args               = array(
					'data'      => $value,
					'recipient' => $value['user_email'],
					'subject'   => $params['members_email_subject'],
					'title'     => $params['members_email_title'],
					'message'   => $params['members_message'],
				);
				$obj                = new Send_Email( $args );
				$obj->send();
			}
		}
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
