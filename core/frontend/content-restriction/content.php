<?php

namespace Membership\Core\Frontend\ContentRestriction;

defined( 'ABSPATH' ) || die();

use Membership\Utils\Helper;
use Membership\Core\Models\Plans;
use Membership\Utils\Singleton;

/**
 * Base Class
 *
 * @since 1.0.0
 */
class Content {

	use Singleton;
    
	/**
	 * Initialize all modules.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init() {
        extract(Helper::instance()->get_settings());
        if ( $filter_queries == 'yes' ) {
            add_filter( 'pre_get_posts', array( $this, 'search_filter' ) );
        }
        // Access Rules (posts) are always excluded from listings/search, independent of the
        // legacy "Filter searches and archives" setting above.
        add_filter( 'pre_get_posts', array( $this, 'access_rules_query_filter' ) );
        add_action( 'template_redirect', array($this,'search_filter_um_pages') );
        add_action( 'template_redirect', array( $this, 'maybe_redirect_restricted_post' ), 5 );
        add_filter('the_content', array( $this, 'content_filter' ), 10, 3);
        add_filter('the_content_rss', array( $this, 'content_filter' ), 5 );
        add_filter('comment_text_rss', array( $this, 'content_filter' ), 5 );
        add_filter("comments_array", array( $this, "comments_filter" ), 10, 2);
        add_filter("comments_open", array( $this, "comments_filter" ), 10, 2);
	}

    /**
     * Hide pages 
     * 
     * @param mixed $query
     * @return mixed
     */
    public function search_filter_um_pages() {
        global $current_user;
        $um_page_ids = array();

        if ( ! empty( $current_user->ID ) ) {
            $my_user = $current_user;
        } else{
            $my_user = null;
        }

        // We're good. Remove the pages from the results.

        $all_pages  = Helper::get_content_pages('ID');
        $plans      = Plans::get_membership_plan( 'wp_modules' );

        foreach ($all_pages as $key=>$value) {
            $result = $this->find_restrict_pages( $value, $my_user , $plans );
            if (!$result['has_access']) {
                array_push($um_page_ids,$value);
            }
        }
        if( ! empty( $um_page_ids ) && is_page( $um_page_ids ) ) {
            Helper::hide_page_redirect();
        }
    
    }

    /**
     * Hide posts from search and archive page
     *
     * @param [type] $query
     * @return void
     */
    public function search_filter( $query ) {
        global $current_user, $wpdb;
        $hidden_posts = array();
        /**
         * Filter which post types to hide members-only content from search.
         *
         * @param array $search_filter_post_types The post types to include in the search filter.
         * The default included post types are page and post.
         *
         * @return array $search_filter_post_types.
         */
        $search_filter_post_types = apply_filters( 'search_filter_post_types', array( 'page', 'post' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        if ( ! is_array( $search_filter_post_types ) ) {
            $search_filter_post_types = array( $search_filter_post_types );		
        }

        // Ignore queries from the admin dashboard.
        if ( $query->is_admin ) {
            return $query;
        }

        // Ignore single post queries.
        if ( $query->is_singular ) {
            return $query;
        }

        // Ignore REST API requests.
        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return $query;
        }

        // If post_parent is set, this is probably a menu/submenu query. Ignore it.
        if ( ! empty( $query->query['post_parent'] ) ) {
            return $query;
        }

        // If post_type is set, make sure it's in the array of post types to filter.
        if ( ! empty( $query->query_vars['post_type'] ) && ! array_intersect( (array)$query->query_vars['post_type'], $search_filter_post_types ) ) {
            return $query;
        }

        // If posts aren't being filtered, don't filter categories either.
        if ( ! in_array( 'post', $search_filter_post_types ) && $query->is_category() ) {
            return $query;
        }
        
        // If posts aren't being filtered, don't filter tags either.
        if ( ! in_array( 'post', $search_filter_post_types ) && $query->is_tag() ) {
            return $query;
        }

        if ( ! empty( $current_user->ID ) ) {
            $my_user = $current_user;
        } else{
            $my_user = null;
        }

        // Query B: All posts 
        $sql_A = "SELECT p.ID
        FROM {$wpdb->posts} p
        WHERE p.post_type IN('" . implode( "', '", array_map('esc_sql', array('post') )) . "')";
        $all_posts = $wpdb->get_col( $sql_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        
        $plans   = Plans::get_membership_plan( 'wp_modules' );
        foreach ($all_posts as $value) {
            $my_post = get_post($value);
            $result = $this->find_restrict_post( $my_post , $my_user , $plans );
            if (!$result['has_access']) {
                array_push($hidden_posts,$value);
            }
        }

        $final_hidden_posts = $hidden_posts;

        // If we have posts to hide, add them to the query.
        if( ! empty( $final_hidden_posts ) ) {
            $query->set( 'post__not_in', array_merge( $query->get('post__not_in'), $final_hidden_posts ) );
        }

        return $query;
    }

    /**
     * Exclude posts restricted by an Access Rule (assigned to a plan) from
     * listings/search/archives, regardless of the legacy "Filter searches and
     * archives" setting — Access Rules are expected to always take effect.
     *
     * @param mixed $query
     * @return mixed
     */
    public function access_rules_query_filter( $query ) {
        static $in_progress = false;

        if ( $in_progress || is_admin() || ! empty( $query->is_admin ) || $query->is_singular ) {
            return $query;
        }
        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return $query;
        }

        // Only a "Hide content" rule should remove a post from listings/search —
        // "Show restricted message" and "Redirect to login" rules should leave the
        // post visible/discoverable and only gate it when actually opened.
        $rules = get_option( 'mh_access_rules', array() );
        $has_hide_posts_rule = false;
        foreach ( $rules as $rule ) {
            if ( is_array( $rule ) && ! empty( $rule['id'] ) && empty( $rule['disabled'] ) && ( $rule['type'] ?? '' ) === 'posts'
                && ( ! empty( $rule['action'] ) ? $rule['action'] : 'hide' ) === 'hide' ) {
                $has_hide_posts_rule = true;
                break;
            }
        }
        if ( ! $has_hide_posts_rule ) {
            return $query;
        }

        // Re-entry guard: get_all_plans()/get_all_post() below run their own
        // get_posts() calls, which would otherwise re-trigger this same
        // pre_get_posts filter and recurse until memory is exhausted.
        $in_progress = true;

        global $wpdb;
        $candidate_ids = array();
        foreach ( $rules as $rule ) {
            if ( ! is_array( $rule ) || empty( $rule['id'] ) || ( $rule['type'] ?? '' ) !== 'posts' ) {
                continue;
            }
            if ( ( ! empty( $rule['action'] ) ? $rule['action'] : 'hide' ) !== 'hide' ) {
                continue;
            }
            $ids = isset( $rule['content_ids'] ) && is_array( $rule['content_ids'] ) ? array_map( 'absint', $rule['content_ids'] ) : array();
            if ( empty( $ids ) ) {
                // Rule applies to ALL posts — query IDs directly, bypassing get_posts().
                $all_post_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish'" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $candidate_ids = array_merge( $candidate_ids, array_map( 'absint', $all_post_ids ) );
            } else {
                $candidate_ids = array_merge( $candidate_ids, $ids );
            }
        }
        $candidate_ids = array_unique( array_filter( $candidate_ids ) );

        $hidden = array();
        if ( ! empty( $candidate_ids ) ) {
            global $current_user;
            $my_user = ! empty( $current_user->ID ) ? $current_user : null;

            foreach ( $candidate_ids as $post_id ) {
                $restriction = $this->get_access_rule_restriction( 'posts', $post_id, 'hide' );
                if ( empty( $restriction['level_ids'] ) ) {
                    continue;
                }
                $check = $this->check_membership_access( $my_user, array(
                    'level_ids'   => $restriction['level_ids'],
                    'level_names' => $restriction['level_names'],
                    'has_access'  => true,
                ) );
                if ( ! $check['has_access'] ) {
                    $hidden[] = $post_id;
                }
            }
        }

        $in_progress = false;

        if ( ! empty( $hidden ) ) {
            $query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $hidden ) );
        }

        return $query;
    }

    /**
     * Hide comments section
     * @param mixed $comments
     * @param mixed $post_id
     * @return mixed
     */
    public function comments_filter($comments, $post_id = NULL) {
        global $current_user;
    
        if(!$comments)
            return $comments;	//if they are closed anyway, we don't need to check
    
        extract($this->has_membership_access(NULL, NULL, true));

        if($has_access){
            //all good, return content
            return $comments;
        } 
        else {
            //get the correct message
            if(is_feed())
            {
                if(is_array($comments))
                    return array();
                else
                    return false;
            }
            elseif($current_user->ID){
                //not a member
                if(is_array($comments))
                    return array();
                else
                    return false;
            }
            else{
                //not logged in!
                if(is_array($comments))
                    return array();
                else
                    return false;
            }
        }

        return $comments;
    }

    /**
     *
     * @return void
     */
    public function content_filter( $content, $skip_check = false ) {
        if( ! $skip_check ) {
            extract($this->has_membership_access(NULL, NULL, true));
        }
        if( $has_access ) {
            return $content;
        }

        $content = $this->get_no_access_message( '', $level_ids, $level_names, $rule_message ?? '', $rule_subscription_url ?? '' );
        return $content;
    }

    /**
     * Redirect away from a single post/page restricted by an Access Rule
     * whose action is "redirect" (to login/custom URL) or "hide" (content
     * should never be reachable — no inline message, unlike "message").
     *
     * @return void
     */
    public function maybe_redirect_restricted_post() {
        if ( is_admin() || ! is_singular( array( 'post', 'page' ) ) ) {
            return;
        }
        extract( $this->has_membership_access( NULL, NULL, true ) );
        if ( $has_access || empty( $rule_action ) ) {
            return;
        }

        if ( $rule_action === 'redirect' ) {
            if ( ! empty( $rule_redirect_url ) ) {
                // Admin-configured URL (sanitized via esc_url_raw() on save) — may be an
                // external domain, so wp_safe_redirect()'s same-host check would silently
                // fall back to wp-admin here; wp_redirect() honors it as intended.
                wp_redirect( $rule_redirect_url ); // phpcs:ignore WordPress.Security.SafeRedirect
            } else {
                wp_safe_redirect( wp_login_url( get_permalink() ) );
            }
            exit;
        }

        if ( $rule_action === 'hide' ) {
            // "Hide content" means invisible, not a visible restricted-message —
            // reuses the same redirect-away behavior legacy hidden pages already use.
            Helper::hide_page_redirect();
        }
    }

    /**
     * No access message
     *
     * @param mixed $content
     * @param mixed $level_ids
     * @param mixed $level_names
     * @param string $custom_message
     * @param string $subscription_url Rule-level purchase URL; adds a "Become a Member" button.
     * @return mixed
     */
    public function get_no_access_message( $content, $level_ids, $level_names, $custom_message = '', $subscription_url = '' ) {
        extract(Helper::instance()->get_settings());
        $message_pre    = '<div class="mh-non-mem-msg">';
        $message_post   = '</div>';
        if ( ! empty( $subscription_url ) ) {
            $message_post = '<p class="mh-non-mem-cta"><a class="mh-non-mem-btn" href="' . esc_url( $subscription_url ) . '">'
                . esc_html( apply_filters( 'memberhub_become_member_label', __( 'Become a Member', 'memberhub' ) ) )
                . '</a></p>' . $message_post;
        }
        $package_url    = ! empty( $subscription_url ) ? esc_url( $subscription_url ) : $subscription_page;
        $sr_search      = array( '{package}','{package_url}' );
        $sr_replace     = array(implode(',',$level_names),$package_url);
        $base_text      = ! empty( $custom_message ) ? $custom_message : stripslashes( html_entity_decode($non_member_text) );
        $new_content    = apply_filters( 'um_non_member_text_filter', $base_text ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        $content        .= $message_pre . str_replace( $sr_search, $sr_replace, $new_content ) . $message_post;

        return $content;
    }

    /**
     * Check if has access
     * @param mixed $post_id
     * @param mixed $user_id
     * @param mixed $return_membership_levels
     * @return array
     */
    public function has_membership_access($post_id = NULL, $user_id = NULL, $return_membership_levels = false){
        global $post, $current_user;
        $result = array( 'level_ids' => array() , 'level_names' => array() , 'has_access' => true );
	    //get queried object in case we check against that
        if(!is_admin())
            $queried_object = get_queried_object();
        else
            $queried_object = NULL;

        //use post global or queried object if no $post_id was passed in
        if(!$post_id && !empty($post) && !empty($post->ID))
        $post_id = $post->ID;
        elseif(!$post_id && !empty($queried_object) && !empty($queried_object->ID))
            $post_id = $queried_object->ID;

        if(!$post_id)
        return $result;

        if(!$user_id)
		$user_id = $current_user->ID;

        //if no post or current_user object, set them up
        if(isset($queried_object->ID) && !empty($queried_object->ID) && $post_id == $queried_object->ID)
            $my_post = $queried_object;
        elseif(isset($post->ID) && !empty($post->ID) && $post_id == $post->ID)
            $my_post = $post;
        else
            $my_post = get_post($post_id);

        if($user_id == $current_user->ID)
            $my_user = $current_user;
        else
            $my_user = get_userdata($user_id);

        //for these post types, we want to check the parent
        if(isset($my_post->post_type) && in_array( $my_post->post_type, array("attachment", "revision"))){
            $my_post = get_post($my_post->post_parent);
        }

        // Allow plugins and themes to find the protected post        
        $my_post = apply_filters( 'um_membership_access_post', $my_post, $my_user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        $plans   = Plans::get_membership_plan( 'wp_modules' );
        $result  = $this->find_restrict_post($my_post , $my_user , $plans);

        return $result;
    }

    /**
     * 
     * 
     * @param mixed $my_post
     * @return array
     */
    public function find_restrict_post( $my_post , $my_user , $plans ) {
        $result = array( 'level_ids' => array() , 'level_names' => array() , 'has_access' => true, 'rule_action' => '', 'rule_message' => '', 'rule_redirect_url' => '', 'rule_subscription_url' => '' );
        /**
         * Restrict Post categories,tags start
         */
        if(isset($my_post->post_type) && $my_post->post_type == "post") {
            /**
             * Restrict single Post start
             */
            $restrict_posts = $this->get_membership_data( $my_post->ID , $plans , 'single_post' );
            if ( ! empty( $restrict_posts['level_ids'] ) ) {
                $result['level_names']  = $restrict_posts['level_names'];
                $result['level_ids']    = $restrict_posts['level_ids'];
            }
            /**
             * Restrict single Post start
             */
            // Get the categories for this post.
            $post_terms = wp_get_post_categories( $my_post->ID );
            // Get the tags for this post.
            $post_terms = array_merge( $post_terms, wp_get_post_tags( $my_post->ID, array('fields' => 'ids' ) ) );
        }

        if( !empty( $post_terms ) ){
            $restrict_categories = $this->get_membership_data( $post_terms , $plans );
            if ( ! empty( $restrict_categories['level_ids'] ) ) {
                foreach ($restrict_categories['level_names'] as $index => $level) {
                    array_push($result['level_names'],$level);
                    array_push($result['level_ids'],$restrict_categories['level_ids'][$index]);
                }
            }

            foreach ($post_terms as $term_id) {
                $term_ids = get_term_meta( $term_id , 'membership_packages', true);
                if (!empty($term_ids)) {
                    foreach ($term_ids as $id) { 
                        $package_name = get_post_meta($id,'plan_name',true);
                        array_push( $result['level_names'] , $package_name );
                        array_push( $result['level_ids'] , $id );
                    }
                }
            }
        }
        /**
         * Restrict Post categories,tags end
         */

        // Check post-level subscription package meta.
        $post_packages = get_post_meta( $my_post->ID, '_membership_packages', true );
        if ( ! empty( $post_packages ) && is_array( $post_packages ) ) {
            foreach ( $post_packages as $pkg_id ) {
                $pkg_id = absint( $pkg_id );
                if ( $pkg_id && ! in_array( $pkg_id, $result['level_ids'] ) ) {
                    array_push( $result['level_ids'], $pkg_id );
                    array_push( $result['level_names'], get_post_meta( $pkg_id, 'plan_name', true ) );
                }
            }
        }

        // Access Rules assigned directly to a plan (Posts / Post Categories content types).
        if ( isset( $my_post->post_type ) && $my_post->post_type === 'post' ) {
            $this->merge_access_rule_restriction( $result, 'posts', $my_post->ID );
            if ( ! empty( $post_terms ) ) {
                foreach ( $post_terms as $term_id ) {
                    $this->merge_access_rule_restriction( $result, 'categories', $term_id );
                }
            }
        } elseif ( isset( $my_post->post_type ) && $my_post->post_type === 'page' ) {
            // Access Rules assigned directly to a plan (Pages content type) — this is what
            // lets `content_filter` (the_content) swap the page body for the rule's message
            // instead of always hard-redirecting like the legacy wp_hide_pages check does.
            $this->merge_access_rule_restriction( $result, 'pages', $my_post->ID );
        }

        return $this->check_membership_access($my_user,$result);
    }
    public function find_restrict_pages( $id , $my_user , $plans ) {
        $result = array( 'level_ids' => array() , 'level_names' => array() , 'has_access' => true, 'rule_action' => '', 'rule_message' => '', 'rule_redirect_url' => '', 'rule_subscription_url' => '' );
        $pages = $this->get_membership_data( $id , $plans , 'wp_hide_pages' );
        if ( ! empty( $pages['level_ids'] ) ) {
            $result['level_names']  = $pages['level_names'];
            $result['level_ids']    = $pages['level_ids'];
        }

        // Check page-level subscription package meta.
        $page_packages = get_post_meta( absint( $id ), '_membership_packages', true );
        if ( ! empty( $page_packages ) && is_array( $page_packages ) ) {
            foreach ( $page_packages as $pkg_id ) {
                $pkg_id = absint( $pkg_id );
                if ( $pkg_id && ! in_array( $pkg_id, $result['level_ids'] ) ) {
                    array_push( $result['level_ids'], $pkg_id );
                    array_push( $result['level_names'], get_post_meta( $pkg_id, 'plan_name', true ) );
                }
            }
        }

        // Access Rules assigned directly to a plan (Pages content type) — only "Hide content"
        // rules should force the hard redirect this function feeds (search_filter_um_pages).
        // "Show restricted message" / "Redirect to login" are handled by content_filter and
        // maybe_redirect_restricted_post instead, so the page stays reachable to swap its body.
        $restriction = $this->get_access_rule_restriction( 'pages', $id, 'hide' );
        if ( ! empty( $restriction['level_ids'] ) ) {
            $result['level_ids']   = array_merge( $result['level_ids'], $restriction['level_ids'] );
            $result['level_names'] = array_merge( $result['level_names'], $restriction['level_names'] );
        }

        return $this->check_membership_access($my_user,$result);
    }

    public function check_membership_access($my_user,$result) {
        if ( !empty($result['level_ids']) ) {
            $result['has_access'] = false;
            if(is_feed()) {
                //always block restricted feeds
                $result['has_access'] = false;
            }
            elseif(!empty($my_user->ID)){
                $plan_details   = get_user_meta($my_user->ID, MH_MEM_PLAN_DETAILS ,true);
                if( !empty($plan_details) &&
                 in_array($plan_details['plan_id'],$result['level_ids'])){
                    //the users membership id is one that will grant access
                    $result['has_access'] = true;
                }
                else{
                    //user isn't a member of a level with access
                    $result['has_access'] = false;
                }
            }
            else{
                //user is not logged in and this content requires membership
                $result['has_access'] = false;
            }
        }

        return $result;
    }

    /**
     * Merge Access Rule based restrictions (assigned to a plan via
     * `plan_access_rules`) into an in-progress restriction $result.
     *
     * @param array  $result  Restriction result, passed by reference.
     * @param string $type    Rule content type: posts|pages|categories|products.
     * @param mixed  $item_id The specific post/page/category ID being checked.
     * @return void
     */
    private function merge_access_rule_restriction( array &$result, $type, $item_id ) {
        $restriction = $this->get_access_rule_restriction( $type, $item_id );
        if ( empty( $restriction['level_ids'] ) ) {
            return;
        }
        $result['level_ids']   = array_merge( $result['level_ids'], $restriction['level_ids'] );
        $result['level_names'] = array_merge( $result['level_names'], $restriction['level_names'] );
        if ( empty( $result['rule_action'] ) ) {
            $result['rule_action']       = $restriction['action'];
            $result['rule_message']      = $restriction['message'];
            $result['rule_redirect_url'] = $restriction['redirect_url'];
            $result['rule_subscription_url'] = $restriction['subscription_url'];
        }
    }

    /**
     * Find plans that restrict a given item through an Access Rule
     * (`mh_access_rules` option) assigned to the plan's `plan_access_rules`.
     *
     * @param string      $type        Rule content type: posts|pages|categories|products.
     * @param mixed       $item_id     The specific post/page/category ID being checked.
     * @param string|null $only_action When set, only rules whose action matches this are considered
     *                                 (e.g. 'hide' — used for archive/search exclusion, since a
     *                                 "message"/"redirect" rule should still list the item and only
     *                                 gate it when actually opened).
     * @return array
     */
    private function get_access_rule_restriction( $type, $item_id, $only_action = null ) {
        $result = array( 'level_ids' => array(), 'level_names' => array(), 'action' => '', 'message' => '', 'redirect_url' => '', 'subscription_url' => '' );

        $rules = get_option( 'mh_access_rules', array() );
        if ( empty( $rules ) ) {
            return $result;
        }

        $matching_rule_ids = array();
        foreach ( $rules as $rule ) {
            if ( ! is_array( $rule ) || empty( $rule['id'] ) || ! empty( $rule['disabled'] ) || ( $rule['type'] ?? '' ) !== $type ) {
                continue;
            }
            $action = ! empty( $rule['action'] ) ? $rule['action'] : 'hide';
            if ( $only_action !== null && $action !== $only_action ) {
                continue;
            }
            $ids = isset( $rule['content_ids'] ) && is_array( $rule['content_ids'] ) ? array_map( 'strval', $rule['content_ids'] ) : array();
            // Empty content_ids means the rule applies to ALL items of this content type.
            if ( ! empty( $ids ) && ! in_array( (string) $item_id, $ids, true ) ) {
                continue;
            }
            $matching_rule_ids[ $rule['id'] ] = array(
                'action'       => $action,
                'message'      => ! empty( $rule['message'] ) ? $rule['message'] : '',
                'redirect_url' => ! empty( $rule['redirect_url'] ) ? $rule['redirect_url'] : '',
                'subscription_url' => ! empty( $rule['subscription_url'] ) ? $rule['subscription_url'] : '',
            );
        }

        if ( empty( $matching_rule_ids ) ) {
            return $result;
        }

        $plans = Plans::get_all_plans( -1, false, false );
        if ( empty( $plans ) ) {
            return $result;
        }

        foreach ( $plans as $plan ) {
            $plan_rules = isset( $plan['plan_access_rules'] ) && is_array( $plan['plan_access_rules'] ) ? $plan['plan_access_rules'] : array();
            foreach ( $plan_rules as $rule_id ) {
                if ( ! isset( $matching_rule_ids[ $rule_id ] ) ) {
                    continue;
                }
                $result['level_ids'][]   = $plan['ID'];
                $result['level_names'][] = $plan['plan_name'];
                if ( empty( $result['action'] ) ) {
                    $result['action']       = $matching_rule_ids[ $rule_id ]['action'];
                    $result['message']      = $matching_rule_ids[ $rule_id ]['message'];
                    $result['redirect_url'] = $matching_rule_ids[ $rule_id ]['redirect_url'];
                    $result['subscription_url'] = $matching_rule_ids[ $rule_id ]['subscription_url'];
                }
            }
        }

        return $result;
    }

    /**
     * Get membership categories,posts,pages
     * @param mixed $post_terms
     * @param mixed $plans
     * @return array
     */
    public function get_membership_data($post_terms,$plans,$item='post_categories') {
        $result = array('level_ids'=>array(),'level_names'=>array(),);
		if ( empty($plans) ) {
			return $result;
		}
		foreach ($plans as $key => $value) {
			$plan_id 	= $value['ID'];
            if (!empty($value[$item])) {
                if ($item == 'post_categories') {
                    $post_categories = is_array($value[$item]) ? $value[$item] : array( (int) $value['post_categories']);
                    $is_exits   = array_intersect( $post_categories , $post_terms );
                    $is_exits   = !empty($is_exits) ? true : false;
                } else {
                    $pages_post = is_array($value[$item]) ? $value[$item] : array((int)$value[$item]);
                    $is_exits   = in_array( $post_terms , $pages_post );
                }
                if ( $is_exits ) {
                    array_push($result['level_ids'],$plan_id);
                    array_push($result['level_names'],$value['plan_name']);
                }
            }
        }

        return $result;
    }


}