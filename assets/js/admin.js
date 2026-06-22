(function ($) {
	'use strict';
	$( document ).ready(
		function () {
			/**
			 * Settings Tab
			 */
			const $settings_tab_li = $( '.settings_tab_pan li' );
			const active_tab       =
			window.location?.hash.slice( 1 ) == ''
			? 'settings'
			: window.location?.hash.slice( 1 );

			$settings_tab_li.removeClass( 'active' );
			$( '.tab-content div' ).removeClass( 'active' );
			$( `li[data-item="${active_tab}"]` ).addClass( 'active' );
			$( `#${active_tab}` ).addClass( 'active' );

			$settings_tab_li.on(
				'click',
				function () {
					const $this = $( this );
					let current = `#${$this.data( 'item' )}`;
					$settings_tab_li.removeClass();
					$( '.tab-content > div' ).hide();
					$( this ).addClass( 'active' );
					const index = $settings_tab_li.index( this );
					hide_submit_btn( current );
					$( '.tab-content > div:eq(' + index + ')' ).show();
					window.history.replaceState( null, null, current );
				}
			);

			hide_submit_btn( `#${active_tab}` );
			function hide_submit_btn(index) {
				$( '.admin-button' ).show();
			}

			if ( typeof membership_admin !== 'undefined' && membership_admin.woo_module_enabled === false ) {
				hideWooSubscriptionProductFeatures();
			}

			function hideWooSubscriptionProductFeatures() {
				const subscriptionTypes = [ 'mh_plan', 'subscription', 'variable-subscription' ];
				const $productType = $( '#product-type' );

				if ( $productType.length ) {
					if ( subscriptionTypes.indexOf( $productType.val() ) !== -1 ) {
						$productType.val( 'simple' ).trigger( 'change' );
					}

					subscriptionTypes.forEach( function( type ) {
						$productType.find( 'option[value="' + type + '"]' ).remove();
					} );
				}

				$( '.show_if_mh_plan, .show_if_subscription, .show_if_variable-subscription, .show_if_subscription_variation, .options_group.subscription_pricing, .subscription_pricing' ).hide();
				$( '#woocommerce-product-data ul.wc-tabs li.subscription_options, #woocommerce-product-data ul.wc-tabs li.variable_subscription_options' ).hide();
			}

			/**
			 * Block show / hide
			 */
			const input_arr = ['#hide_price','#access_type','#non_member_offer','#discount_in',
			'#recurring_subscription','#enable_hide_price'];
			input_arr.forEach(
				(item) => {
                $( item ).on(
						'change',
						function () {
							let $this 	= $( this );
							const id 	= $this.attr( 'id' );
							const input = $( `.${id}` );
							toggle_show_hide( $this,input );
						}
				);
				}
			);

			function toggle_show_hide($this,input) {
				let input_type = $this.prop( 'type' );
				switch (input_type) {
					case 'select-one':
						if (input.hasClass( 'd-none' )) {
							input.css( 'display','grid' );
							input.removeClass( 'd-none' );
						} else {
							input.addClass( "d-none" );
							input.removeAttr( "style" )
						}
						if ($this.prop( 'name' ) == 'discount_in') {
							let val      = $this.val();
							let product  = $( '.product' );
							let category = $( '.category' );
							if (val == 'product') {
								category.fadeOut();
								product.fadeIn();
								if (product.hasClass( 'd-none' )) {
									product.removeClass( 'd-none' );
								}
							} else {
								product.fadeOut();
								category.removeAttr( 'style' ).removeClass( 'd-none' );
							}
						}

						break;
					case 'checkbox':
						if ($this.is( ':checked' ) == 'yes' || $this.is( ':checked' ) == true) {							
							input.css( 'display','flex' );
							if ($this.attr( 'id' ) == 'recurring_subscription') {
								$( '.recurring_section' ).removeClass( 'd-none' ).fadeOut();
							}
							if (input.hasClass( 'd-none' )) {
								input.removeClass( 'd-none' );
							}
						} else {
							input.fadeOut();
							if ($this.attr( 'id' ) == 'recurring_subscription') {
								$( '.recurring_section' ).removeClass( 'd-none' ).fadeIn();
							}
						}
						break;
					default:
						break;
				}

			}

			/**
			 * Discount type on change
			 */
			$( '#discount_type' ).on(
				'change',
				function () {
					const $this = $( this );
					if ($this.val() == 'percent_product') {
						$( '.discount_number_label' ).html( '' ).html( '%' );
					} else if ($this.val() == 'fixed_product') {
						$( '.discount_number_label' )
						.html( '' )
						.html( membership_admin.currency );
					}
				}
			);

			/**
			 * Restriction product type toggle
			 */
			$( '#restriction_product_type' ).on(
				'change',
				function () {
					const val = $( this ).val();
					if ( val === 'products' ) {
						$( '.restriction_products_wrap' ).removeClass( 'd-none' ).css( 'display', 'grid' );
						$( '.restriction_categories_wrap' ).addClass( 'd-none' ).removeAttr( 'style' );
					} else {
						$( '.restriction_categories_wrap' ).removeClass( 'd-none' ).css( 'display', 'grid' );
						$( '.restriction_products_wrap' ).addClass( 'd-none' ).removeAttr( 'style' );
					}
				}
			);

			/**
			 * Restriction type toggle (show redirect URL only for Redirection)
			 */
			$( '#restriction_type' ).on(
				'change',
				function () {
					const val = $( this ).val();
					if ( val === 'redirection' ) {
						$( '.restriction_redirect_url_wrap' ).removeClass( 'd-none' ).css( 'display', 'flex' );
					} else {
						$( '.restriction_redirect_url_wrap' ).addClass( 'd-none' ).removeAttr( 'style' );
					}
				}
			);

			/**
			 * Select 2
			 */
			$('#restrict_prices').select2({
				dropdownParent: $('#restrict_prices').closest('.input-wrap')
			});

			const ids = ['#hide_price_product','#restrict_products','#plan_product',
			'#restrict_contents','#member_plan_id','#member_user','#redirect_content',
			'#filter_by_products','#filter_by_category', '#short_code_module', '#wp_hide_pages',
			'#post_categories','#packages','#single_post',
			'#restriction_products','#restriction_categories',
			'#membership_page',
			];
			// #message_plan uses full width in the bulk-meta-row flex layout.
			$( '#message_plan' ).select2({ placeholder: 'Select plan', allowClear: false, width: '100%', multiple: true });
			$.each(
				ids,
				function (index, value) {
					let  single_selects = [ '#member_user' , '#member_plan_id',
					'#redirect_content', '#plan_product', '#membership_page' ];
					let multiple        = ( $.inArray( value, single_selects ) !== -1  ) ? false : true;
					$( value ).select2(
						{
							placeholder: 'Select',
							allowClear: false,
							width: '240px',
							multiple: multiple,
						}
					);
				}
			);
			// Post/page subscription package select — width controlled by wrapper div.
			$( '#post_packages' ).select2({
				placeholder: 'Select',
				allowClear: false,
				width: 'style',
				multiple: true,
			});

			// Membership plan multi-selects (category/product pages).
			$( '#memberhub_plans, #memberhub_product_plans' ).each( function() {
				$( this ).select2({
					placeholder: 'Select',
					allowClear: false,
					width: '100%',
					multiple: true,
				});
			});

			let packages     = $( '#packages' );
			let packaged_ids = packages.data( 'packages' );
			let package_ids  = packaged_ids;

			if ( ! $.isNumeric( package_ids ) && packaged_ids ?.indexOf( ',' ) > -1) {
				package_ids = packaged_ids.split( ',' )
			}

			packages.val( package_ids ).trigger( 'change' );

			let post_packages     = $( '#post_packages' );
			let post_packaged_ids = post_packages.data( 'packages' );

			if ( post_packaged_ids ) {
				let post_package_ids = post_packaged_ids;
				if ( ! $.isNumeric( post_package_ids ) && post_packaged_ids.indexOf( ',' ) > -1 ) {
					post_package_ids = post_packaged_ids.split( ',' );
				}
				post_packages.val( post_package_ids ).trigger( 'change' );
			}

			$( document ).on(
				'select2:open',
				() => {
					const field = document.querySelector( '.select2-search__field' );
					if ( field ) field.focus( { preventScroll: true } );
				}
			);

			// Toggle subscription plan list when membership_page is selected.
			$( '#membership_page' ).on( 'change', function () {
				const list = $( '#mh-subscription-plan-list' );
				if ( $( this ).val() ) {
					list.addClass( 'is-visible' );
				} else {
					list.removeClass( 'is-visible' );
				}
			} );

			// Block editor for email templates.
			const mhEmailTypes = {
				new_member:      { label: mh_i18n.welcome,       subject: 'new_member_subject', title: 'new_member_title', message: 'new_member_message', hasMeta: true  },
				expiry_reminder: { label: mh_i18n.expiry,        subject: 'expiry_reminder_subject', title: 'expiry_reminder_title', message: 'expiry_reminder_message', hasMeta: true  },
				cancel_member:   { label: mh_i18n.cancellation,  subject: 'cancel_subject',     title: 'cancel_title',     message: 'cancel_message',     hasMeta: true  },
			};
			let mhCurrentType  = 'new_member';
			let mhEditorSetters = {};

			function mhSaveCurrentType() {
				const cfg = mhEmailTypes[ mhCurrentType ];
				if ( cfg.subject ) $( '#store_' + cfg.subject ).val( $( '#mh_active_subject' ).val() );
				if ( cfg.title )   $( '#store_' + cfg.title ).val( $( '#mh_active_title' ).val() );
			}

			function mhLoadType( type ) {
				const cfg = mhEmailTypes[ type ];
				$( '#mh-active-type-label' ).text( cfg.label );
				if ( cfg.subject ) $( '#mh_active_subject' ).val( $( '#store_' + cfg.subject ).val() );
				if ( cfg.title )   $( '#mh_active_title' ).val( $( '#store_' + cfg.title ).val() );
				$( '#mh-meta-fields' ).toggle( cfg.hasMeta );
				$( '#mh-editor-wrap' ).toggle( cfg.hasMeta );
				$( '.mh-template-editor' ).hide().removeClass( 'active' );
				$( '.mh-template-editor[data-type="' + type + '"]' ).show().addClass( 'active' );
				mhMountTemplateEditor( type );
			}

			// Fallback textarea when block editor unavailable.
			function mhFallbackTextarea( container, hiddenSelector, setterRef ) {
				if ( container.dataset.mhMounted ) return;
				container.dataset.mhMounted = '1';
				const ta = document.createElement( 'textarea' );
				ta.style.cssText = 'width:100%;min-height:180px;padding:12px;font-size:13px;box-sizing:border-box;border:none;outline:none;resize:vertical;';
				ta.value = container.dataset.initial ? JSON.parse( container.dataset.initial ) : '';
				ta.addEventListener( 'input', function () { $( hiddenSelector ).val( ta.value ); } );
				$( hiddenSelector ).val( ta.value );
				container.appendChild( ta );
				if ( setterRef ) setterRef( function ( c ) { ta.value = c; $( hiddenSelector ).val( c ); } );
			}

			// Mount a WP block editor; retries up to maxTries if blocks aren't registered yet.
			function mhMountBlockEditor( containerId, hiddenSelector, setterRef, attempt ) {
				attempt = attempt || 0;
				const container = document.getElementById( containerId );
				if ( ! container || container.dataset.mhMounted ) return;

				const hasPackages = window.wp
					&& wp.blocks && wp.element && wp.blockEditor
					&& wp.blockEditor.BlockEditorProvider
					&& wp.blockEditor.BlockList;

				if ( ! hasPackages ) {
					mhFallbackTextarea( container, hiddenSelector, setterRef );
					return;
				}

				// Wait until at least one block type is registered (max 10 retries × 200 ms).
				const blockTypes = wp.blocks.getBlockTypes();
				if ( blockTypes.length === 0 ) {
					if ( attempt < 10 ) {
						setTimeout( function () { mhMountBlockEditor( containerId, hiddenSelector, setterRef, attempt + 1 ); }, 200 );
					} else {
						mhFallbackTextarea( container, hiddenSelector, setterRef );
					}
					return;
				}

				container.dataset.mhMounted = '1';

				const { createElement, useState, useCallback } = wp.element;
				const {
					BlockEditorProvider,
					BlockList,
					BlockToolbar,
					BlockTools,
					BlockInspector,
					Inserter,
					ObserveTyping,
					WritingFlow,
				} = wp.blockEditor;
				const { parse, serialize, createBlock } = wp.blocks;

				// Safe block creation — never throws.
				function toBlocks( html ) {
					if ( ! html || ! html.trim() ) {
						try { return [ createBlock( 'core/paragraph' ) ]; } catch ( _ ) { return []; }
					}
					try { return parse( html ); } catch ( _ ) {
						try { return [ createBlock( 'core/paragraph', { content: html } ) ]; } catch ( __ ) { return []; }
					}
				}

				function MHEmailEditor( { init, onChange, onReady } ) {
					const [ blocks, setBlocks ] = useState( function () { return toBlocks( init ); } );
					const editorSettings = {
						hasFixedToolbar: true,
						disableCustomColors: false,
						disableCustomGradients: false,
						enableCustomUnits: [ 'px', 'em', 'rem', '%' ],
						colors: [
							{ name: 'Black', slug: 'black', color: '#000000' },
							{ name: 'White', slug: 'white', color: '#ffffff' },
							{ name: 'Accent', slug: 'accent', color: '#2563eb' },
							{ name: 'Dark', slug: 'dark', color: '#111827' },
							{ name: 'Muted', slug: 'muted', color: '#6b7280' },
						],
						gradients: [
							{ name: 'Blue to Purple', slug: 'blue-purple', gradient: 'linear-gradient(135deg, #2563eb 0%, #7c3aed 100%)' },
							{ name: 'Dark to Blue', slug: 'dark-blue', gradient: 'linear-gradient(135deg, #111827 0%, #2563eb 100%)' },
						],
						__experimentalFeatures: {
							color: {
								background: true,
								button: true,
								custom: true,
								customDuotone: true,
								customGradient: true,
								defaultDuotone: true,
								defaultGradients: true,
								defaultPalette: true,
								duotone: true,
								gradients: true,
								link: true,
								palette: {
									default: [
										{ name: 'Black', slug: 'black', color: '#000000' },
										{ name: 'White', slug: 'white', color: '#ffffff' },
										{ name: 'Accent', slug: 'accent', color: '#2563eb' },
										{ name: 'Dark', slug: 'dark', color: '#111827' },
										{ name: 'Muted', slug: 'muted', color: '#6b7280' },
									],
									theme: [],
								},
								text: true,
							},
							border: {
								color: true,
								radius: true,
								style: true,
								width: true,
							},
							spacing: {
								margin: true,
								padding: true,
								units: [ 'px', 'em', 'rem', '%' ],
							},
							typography: {
								fontSize: true,
								lineHeight: true,
							},
						},
					};

					if ( onReady ) onReady( function ( newContent ) { setBlocks( toBlocks( newContent ) ); } );

					const update = useCallback( function ( b ) {
						setBlocks( b );
						try { onChange( serialize( b ) ); } catch ( _ ) {}
					}, [] );

					const blockList = createElement( 'div',
						{ className: 'mh-block-editor-body editor-styles-wrapper' },
						WritingFlow
							? createElement( WritingFlow, null, ObserveTyping ? createElement( ObserveTyping, null, createElement( BlockList, null ) ) : createElement( BlockList, null ) )
							: createElement( BlockList, null )
					);

					const editorContent = BlockTools
						? createElement( BlockTools, null, blockList )
						: blockList;
					const editorLayout = createElement( 'div',
						{ className: 'mh-block-editor-layout' },
						createElement( 'div', { className: 'mh-block-editor-main' }, editorContent ),
						BlockInspector ? createElement( 'aside', { className: 'mh-block-editor-sidebar' }, createElement( BlockInspector, null ) ) : null
					);

					return createElement( BlockEditorProvider,
						{ value: blocks, onChange: update, onInput: update, settings: editorSettings },
						createElement( 'div',
							{ className: 'mh-block-editor-toolbar' },
							Inserter ? createElement( Inserter, {
								renderToggle: function ( props ) {
									return createElement( 'button', {
										type: 'button',
										className: 'button button-small mh-block-editor-inserter',
										disabled: props.disabled,
										onClick: props.onToggle,
									}, '+ Add block' );
								},
							} ) : null,
							BlockToolbar ? createElement( BlockToolbar, { hideDragHandle: true } ) : null
						),
						editorLayout
					);
				}

				try {
					const init = container.dataset.initial ? JSON.parse( container.dataset.initial ) : '';
					$( hiddenSelector ).val( init );
					const onC  = function ( c ) { $( hiddenSelector ).val( c ); };
					const onR  = setterRef ? function ( fn ) { setterRef( fn ); } : null;
					const el   = createElement( MHEmailEditor, { init: init, onChange: onC, onReady: onR } );
					if ( wp.element.createRoot ) {
						wp.element.createRoot( container ).render( el );
					} else {
						wp.element.render( el, container );
					}
				} catch ( e ) {
					console.error( 'MH block editor error:', e );
					container.dataset.mhMounted = '';
					mhFallbackTextarea( container, hiddenSelector, setterRef );
				}
			}

			function mhMountTemplateEditor( type ) {
				const cfg = mhEmailTypes[ type ];
				if ( ! cfg || ! cfg.message ) return;

				mhMountBlockEditor(
					'mh-email-block-editor-' + type,
					'#store_' + cfg.message,
					function ( s ) { mhEditorSetters[ type ] = s; }
				);
			}

			setTimeout( function () {
				// Register core blocks — only happens automatically on the post editor screen.
				if ( window.wp && wp.blocks && wp.blocks.getBlockTypes().length === 0 ) {
					try {
						if ( wp.blockLibrary && typeof wp.blockLibrary.registerCoreBlocks === 'function' ) {
							wp.blockLibrary.registerCoreBlocks();
						}
					} catch ( e ) {
						console.warn( 'MH registerCoreBlocks failed:', e );
					}
				}

				mhMountTemplateEditor( mhCurrentType );
				mhMountBlockEditor( 'mh-bulk-block-editor',  '#mh_bulk_message', null );
			}, 0 );

			// Notification checkbox → email tab visibility.
			const mhNotifMap = {
				email_welcome:         'new_member',
				email_expiry_reminder: 'expiry_reminder',
				email_cancellation:    'cancel_member',
			};

			function mhSyncEmailTab( checkboxId, checked ) {
				const type = mhNotifMap[ checkboxId ];
				const tab  = $( '.mh-email-type-tab[data-type="' + type + '"]' );
				if ( checked ) {
					tab.show();
				} else {
					tab.hide();
					// If this tab was active, switch to first visible tab.
					if ( mhCurrentType === type ) {
						const firstVisible = $( '.mh-email-type-tab:visible' ).first();
						if ( firstVisible.length ) {
							firstVisible.trigger( 'click' );
						}
					}
				}
			}

			function mhActivateEmailType( newType, skipSave ) {
				if ( ! mhEmailTypes[ newType ] ) return;
				if ( ! skipSave && newType === mhCurrentType ) return;
				if ( ! skipSave ) {
					try { mhSaveCurrentType(); } catch ( e ) {}
				}
				mhCurrentType = newType;
				$( '.mh-email-type-tab' ).removeClass( 'active' );
				$( '.mh-email-type-tab[data-type="' + newType + '"]' ).addClass( 'active' );
				mhLoadType( newType );
			}

			$( '.mh-email-type-tab' ).on( 'click', function () {
				mhActivateEmailType( $( this ).data( 'type' ), false );
			} );

			// Apply on checkbox change.
			Object.keys( mhNotifMap ).forEach( function ( id ) {
				$( '#' + id ).on( 'change', function () {
					mhSyncEmailTab( id, this.checked );
				} );
				// Apply current state on load.
				mhSyncEmailTab( id, $( '#' + id ).is( ':checked' ) );
			} );

			// Init first visible tab.
			const initialTab = $( '.mh-email-type-tab.active:visible' ).first().length
				? $( '.mh-email-type-tab.active:visible' ).first()
				: $( '.mh-email-type-tab:visible' ).first();
			if ( initialTab.length ) {
				mhActivateEmailType( initialTab.data( 'type' ), true );
			}

			// Flush active type values to hidden stores before submit.
			$( '#membership-settings' ).on( 'submit', function () {
				mhSaveCurrentType();
			} );

			/**
			 * Save settings / Add plans
			 */
			const save_settings = $( '#membership-settings' );
			save_settings.submit(
				function (e) {
					e.preventDefault();
					const form       = $( this );
					const form_data  = form.serializeArray();
					let message_plan = $( '#message_plan' );

					let obj              = {};
					let submit_button    = $( '.admin-button' );
					let settings_message = $( '.settings_message' );
					form_data.map(
						function (x, item) {
							obj[x.name] = x.value;
						}
					);

					// checkboxes (IMPORTANT)
					$('form input[type="checkbox"]').each(function () {
						obj[this.name] = this.checked ? 'yes' : 'no';
					});
					console.log(obj);
					
					if ( message_plan.length > 0 ) {
						obj.message_plan = message_plan.val();
					}
	

					obj        = membership_plan_data( obj );
					const data = {
						action: 'save_membership_settings',
						params: obj,
						ult_mem_nonce: membership_admin.ult_mem_nonce,
					};

					$.ajax(
						{
							url: membership_admin.ajax_url,
							method: 'POST',
							data,
							dataType: 'json',
							beforeSend() {
								submit_button.addClass( 'loading' );
							},
							success( response ) {
								if ( $( '.membership-plan' ).length > 0 || $( '.membership-plan' ).length > 0 ) {
									window.location.href = membership_admin.subscription_page;
								} else if ( $( '.add-member' ).length > 0 ) {
									window.location.href = membership_admin.MH_MEMBER_PAGE;
								} else {
									message_plan.val( '' ).trigger( 'change' );
									$( '#members_email_subject' ).val( '' );
									$( '#members_email_title' ).val( '' );
									$( '#Message' ).val( '' );
									settings_message.removeClass( 'd-none' ).
									html( '' ).html( response ?.data ?.message ).fadeOut( 'slow' );
									submit_button.removeClass( 'loading' );
								}
							},
						}
					);
				}
			);

			function membership_plan_data(obj) {
				if ( $( '.new-plan' ).length > 0 ) {
					let $single_post           = $( '#single_post' ).val();
					let $wp_hide_pages         = $( '#wp_hide_pages' ).val();
					let $post_categories       = $( '#post_categories' ).val();
					let $filter_by_products    = $( '#filter_by_products' ).val();
					let $filter_by_category    = $( '#filter_by_category' ).val();
					let $rest_prod             = $( '#restrict_products' ).val();
					let $rest_prices           = $( '#restrict_prices' ).val();
					let $rest_cont             = $( '#restrict_contents' ).val();
					obj.status                 = $( '#status' ).is( ':checked' ) == false ? 'no' : 'yes';
					obj.recurring_subscription = $( '#recurring_subscription' ).is( ':checked' ) == false ? 'no' : 'yes';
					obj.free_shipping          = $( '#free_shipping' ).is( ':checked' ) == false ? 'no' : 'yes';
					obj.restrict_contents      = $rest_cont?.length == 0 ? '' : $rest_cont;
					obj.restrict_products      = $rest_prod?.length == 0 ? '' : $rest_prod;
					obj.restrict_prices        = $rest_prices?.length == 0 ? '' : $rest_prices;
					obj.filter_by_products     = $filter_by_products?.length == 0 ? '' : $filter_by_products;
					obj.filter_by_category     = $filter_by_category?.length == 0 ? '' : $filter_by_category;
					obj.wp_hide_pages          = $wp_hide_pages?.length == 0 ? '' : $wp_hide_pages;
					obj.post_categories        = $post_categories?.length == 0 ? '' : $post_categories;
					obj.single_post            = $single_post?.length == 0 ? '' : $single_post;

					// Product Restriction Section fields.
					let $restriction_products   = $( '#restriction_products' ).val();
					let $restriction_categories = $( '#restriction_categories' ).val();
					obj.restriction_product_type = $( '#restriction_product_type' ).val() || 'products';
					obj.restriction_type         = $( '#restriction_type' ).val() || 'not_purchasable';
					obj.restriction_products     = $restriction_products?.length == 0 ? '' : $restriction_products;
					obj.restriction_categories   = $restriction_categories?.length == 0 ? '' : $restriction_categories;
					obj.restriction_redirect_url         = $( '#restriction_redirect_url' ).val() || '';
					obj.restriction_redirect_button_text = $( '#restriction_redirect_button_text' ).val() || '';
					obj.restriction_hide_price             = $( '#restriction_hide_price' ).is( ':checked' ) == false ? 'no' : 'yes';
					obj.restriction_hide_description       = $( '#restriction_hide_description' ).is( ':checked' ) == false ? 'no' : 'yes';
					obj.restriction_hide_short_description = $( '#restriction_hide_short_description' ).is( ':checked' ) == false ? 'no' : 'yes';
				}
				return obj;
			}

			/**
			 * Open modal
			 */
			// const $modal_content = '#membership-modal';
			// $('.add-new-member').on('click', function (e) {
			// e.preventDefault();
			// $($modal_content).show();
			// });

			// closing
			// const $modal_close = $('.modal-close');
			// $modal_close.on('click', function () {
			// $($modal_content).fadeOut(500);
			// });

			// $(document).click(function (e) {
			// if ($(e.target).is($modal_content)) {
			// $($modal_content).fadeOut(500);
			// }
			// });

			let expire_date = $( "#expire_date" );
			// reset expire date
			$( ".reset_expire" ).on(
				'click',
				function () {
					expire_date.val( '' );
				}
			);

			/**
			 * Call flatpickr
			 */
			expire_date.flatpickr(
				{
					minDate: "today",
				}
			);

			/**
			 * Update Plan
			 */
			const $update_member = $( '.update-member' );
			$update_member.click(
				function () {
					const $this       = $( this );
					const ID          = $this.data( 'id' );
					const show_values = {
						ID: ID,
						member_user: $this.data( 'member_user' ),
						member_plan_id: $this.data( 'member_plan_id' ),
						status: $this.data( 'status' )
					};

					$.each(
						show_values,
						function (key, valueObj) {
							const input = $( '.membership-plan' ).find( '#' + key );
							if ( input.prop( 'type' ) == 'select-one' || input.prop( 'type' ) == 'select-multiple' ) {
								let data = typeof valueObj === 'string' ? valueObj.split( ',' ) : [valueObj];
								input.val( data ).trigger( 'change' );
							} else if ( input.prop( 'type' ) == 'checkbox' ) {
								if ( valueObj == 'yes' ) {
									input.prop( 'checked', true );
								} else {
									input.prop( 'checked', false );
								}
							} else {
								input.val( valueObj );
							}
						}
					);

					$( $modal_content ).show();
				}
			);

			/**
			 * Resend New member email
			 */
			$( '.new-mem-resend' ).on(
				'click',
				function () {
					let $this = $( this );

					if ( $this.data( 'id' ) !== 'new-mem-resend' ) {
						return;
					}
					const data = {
						action: 'resend_email',
						re_send_email: $this.data( 'id' ),
						user_id: $this.data( 'user_id' ),
						plan_id: $this.data( 'plan_id' ),
						ult_mem_nonce: membership_admin.ult_mem_nonce,
					};

					$.ajax(
						{
							url: membership_admin.ajax_url,
							method: 'POST',
							data,
							dataType: 'json',
							beforeSend() {
								$this.addClass( 'loading' );
							},
							success( response ) {
								$this.html( '' ).html( response ?.data ?.txt );
								$this.removeClass( 'loading' );
							},
						}
					);
				}
			)
		}
	);

	/**
	 * Set Plan id
	 */
	$( '.member_plan_id' ).on(
		'change',
		function (e) {
			e.preventDefault();
			let $this = $( this );
			$( '.plan_id' ).val( $this.val() );
		}
	);

	/**
	 * Change Email notification section
	 */
	$( '#notification_type' ).on(
		'change',
		function (e) {
			e.preventDefault();
			let $this         = $( this );
			let $mail_section = `.${$this.val()}`;

			$( $mail_section ).removeClass( 'd-none' ).show();
			if ( $this.val() == 'all_members') {
				$( '.new_member' ).hide();
				$( '.cancel_member' ).hide();
			} else if ( $this.val() == 'new_member') {
				$( '.all_members' ).hide();
				$( '.cancel_member' ).hide();
			} else if ( $this.val() == 'cancel_member') {
				$( '.all_members' ).hide();
				$( '.new_member' ).hide();
			}

		}
	);

	let level_type 	= $( '#level_type' ),
	woo_subs 	= $( `.woo_subscription` ),
	woo_modules = 'woo_modules',
	wp_modules  = 'wp_modules';


	level_type.on(
		'change',
		function (e) {
			e.preventDefault();
			let $this  = $( this );
			let $class = $( `.${$( this ).val()}` );
			$class.fadeIn();
			$class.removeClass( 'd-none' );
			if ( $this.val() == 'wp_modules' ) {
				woo_subs.removeClass( 'd-none' ).fadeIn();
				$( `.${woo_modules}` ).fadeOut();
			} else if ( $this.val() == 'woo_modules'  ) {
				woo_subs.removeClass( 'd-none' ).fadeIn();
			} else if ( $this.val() == 'woo_modules' ) {
				woo_subs.addClass( 'd-none' ).fadeOut();
				$( `.${wp_modules}` ).fadeOut();
			}
		}
	);
	let checked_value = ['#woo_modules','#wp_modules'];
	checked_value.forEach(
		(item) => {
			$( item ).on(
			'change',
			function () {
				if ($( item ).is( ':checked' ) == 'yes' || $( item ).is( ':checked' ) == true) {
					$( item ).val( 'yes' );
				} else {
					$( item ).val( 'no' );
				}
			}
			);
		}
	);

	/**
	 * ShortCode generator
	 */
	generateShortCode();
	function generateShortCode() {
		$( '.generate-block' ).each(
			function (index, value) {
				const _this = $( this );
				_this.on(
					'click',
					function (e) {
						e.preventDefault();
						if (_this.hasClass( 'disable' )) {
							return; }

						const results        = _this.siblings().find( '#full_input' );
						const parent_block   = _this.parents( '.shortcode-block' );
						const shortcode_name = parent_block.data( 'name' );
						const input_value    = findInputValue(
							parent_block.find( '.shortcode_value' )
						);
						const shortcode      = `[${shortcode_name} ${input_value}]`;
						results.val( '' ).val( shortcode );
						copyTextData( results );
					}
				);
			}
		);
	}

	// find input value
	function findInputValue(_this) {
		let result       = '';
		const checkbox   = _this.find( 'input:checkbox' );
		const input_text = _this.find( 'input:text' );
		const select_box = _this.find( 'select' );

		// select box
		if (select_box.length > 0) {
			select_box.each(
				function () {
					const $this   = $( this );
					const is_true = shortcode_input_disable( $this );
					if (is_true) {
						return;
					}
					// select option
					if ($.isArray( $this.val() )) {
						result += ` ${$this.data( 'option' )}="${$this.val().toString()}"`;
					} else {
						result += ` ${$this.data( 'option' )}="${$this.val()}"`;
					}
				}
			);
		}

		// check box
		if (checkbox.length > 0) {
			checkbox.each(
				function () {
					const $this   = $( this );
					const is_true = shortcode_input_disable( $this );
					if (is_true) {
						return;
					}
					const value = $this.is( ':checked' ) ? 'yes' : 'no';

					result += ` ${$this.data( 'label' )}="${value}"`;
				}
			);
		}

		// input text
		result = shortcode_input_value( input_text, result );

		return result;
	}

	function shortcode_input_value(input_data, result) {
		if (input_data.length > 0) {
			input_data.each(
				function () {
					const $this   = $( this );
					const is_true = shortcode_input_disable( $this );
					if (is_true) {
						return;
					}
					// input value
					if ($.isArray( $this.val() )) {
						result += ` ${$this.data( 'option' )} = "${$this.val().toString()}"`;
					} else {
						result += ` ${$this.data( 'option' )} = "${$this.val()}"`;
					}
				}
			);
		}

		return result;
	}

	function shortcode_input_disable($this) {
		const disable     = $this.parent().hasClass( 'disable' );
		const disable_pro = $this.parent().hasClass( 'pro-disable' );
		const d_none      = $this.parents( '.d-none' );
		if (disable_pro || disable || d_none.length > 0) {
			return true;
		}
		return false;
	}

	// copy text
	function copyTextData(fieldId) {
		if (fieldId.length > 0) {
			fieldId.select();
			document.execCommand( 'copy' );
			alert( 'Copied On clipboard' );
		}
	}

	/**
	 * Admin report filter
	 */
	$( '.filter_modules_type' ).on(
		'change',
		function (e) {
			e.preventDefault();
			$( '.modules_type' ).val( $( this ).val() );

		}
	);

	/**
	 * Save onboard data
	 */
	let save_onboard = $('#onboard-submit');
	save_onboard.submit(function (e) {
		e.preventDefault();
		let $button = $('.onboard-submit');
		let form_data  = $(this).serializeArray();
		let params = {};
		form_data.map(
			function (x, item) {
				params[x.name] = x.value;
			}
		);
		const data = {
			action: 'send_onboard_data',
			params,
			ult_mem_nonce: membership_admin.ult_mem_nonce,
		};

		$.ajax(
			{
				url: membership_admin.ajax_url,
				method: 'POST',
				data,
				dataType: 'json',
				beforeSend() {
					$button.addClass( 'loading' );
				},
				success( response ) {
					$button.removeClass( 'loading' );
					$('.newsletter_email').val('');
					if (response?.data?.location) {
						window.location.href = response?.data?.location;
					}
				},
			}
		);
	});

})( jQuery );
