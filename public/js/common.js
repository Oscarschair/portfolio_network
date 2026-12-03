(function () {
	var pushEvent = function (payload) {
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push(payload);
	};

	var navSearcher = function () {
		$('#OSCSS-nav-search').on('click', function () {
			var searcher = $('#OSCSS-searcher');
			searcher.toggleClass('active');

			if (searcher.hasClass('active')) {
				$('#OSCSS-canvas').css('height', '100%');
				$('#headerKeyword').trigger('focus');
			} else {
				$('#OSCSS-canvas').css('height', '0');
			}
		});
		$('#OSCSS-canvas').on('click', function () {
			$('#OSCSS-searcher').removeClass('active');
			$('#OSCSS-canvas').css('height', '0');
		});
	};

	var contentWayPoint = function () {
		var i = 0;
		$('.animate-box-up').waypoint(function (direction) {
			if (direction === 'down' && !$(this.element).hasClass('animated')) {
				i++;
				$(this.element).addClass('item-animate');
				setTimeout(function () {
					$('body .animate-box-up.item-animate').each(function (k) {
						var el = $(this);
						setTimeout(function () {
							el.addClass('fadeInUp animated');
							el.removeClass('item-animate');
						}, k * 200, 'easeInOutExpo');
					});
				}, 100);
			}
		}, { offset: '85%' });
	};

	var bindGa4Tracking = function () {
		var pagePath = window.location.pathname || '/';

		// 1. 主要CTAボタンクリック (hero_cta_click)
		$(document).on('click', '[data-track-cta], .btn-hero-cta, .btn-hero-sub, .btn-cta-banner', function () {
			var $el = $(this);
			pushEvent({
				event: 'hero_cta_click',
				cta_button_text: $.trim($el.text()).slice(0, 80),
				cta_destination_url: $el.attr('href') || '',
				cta_location: pagePath,
				cta_click_count: 1
			});
		});

		// 2. 職種カテゴリークリック (category_filter_click)
		$(document).on('click', 'a.category-pill-btn, a.portfolio-type-badge', function () {
			var $el = $(this);
			pushEvent({
				event: 'category_filter_click',
				portfolio_type_name: $el.attr('data-portfolio-type') || $.trim($el.text()),
				cta_location: pagePath,
				category_filter_click_count: 1
			});
		});

		// 3. ポートフォリオカードクリック (portfolio_card_click)
		$(document).on('click', 'a.OSCSS-portfolio-card-link, a.search-card, .recent-portfolios-grid a.portfolio-card', function () {
			var $el = $(this);
			pushEvent({
				event: 'portfolio_card_click',
				card_list_section: $el.attr('data-card-section') || 'list',
				portfolio_id: String($el.attr('data-portfolio-id') || ''),
				portfolio_title: $el.attr('data-portfolio-title') || $.trim($el.find('h3').text()),
				portfolio_type_name: $el.attr('data-portfolio-type') || 'クリエイター',
				portfolio_card_click_count: 1
			});
		});

		// 4. 外部ポートフォリオサイト訪問クリック (cv_portfolio_outbound_click)
		$(document).on('submit', 'form#clickPortfolio', function () {
			var $form = $(this);
			var $card = $form.closest('.portfolio-detail-card');
			pushEvent({
				event: 'cv_portfolio_outbound_click',
				portfolio_id: String($card.attr('data-portfolio-id') || ''),
				portfolio_title: $card.attr('data-portfolio-title') || '',
				portfolio_type_name: $card.attr('data-portfolio-type') || '',
				outbound_url: $form.attr('data-outbound-url') || '',
				cv_outbound_click_count: 1
			});
		});
		$(document).on('click', 'a.js-portfolio-outbound-link', function () {
			var $el = $(this);
			var $card = $el.closest('.portfolio-detail-card');
			pushEvent({
				event: 'cv_portfolio_outbound_click',
				portfolio_id: String($card.attr('data-portfolio-id') || ''),
				portfolio_title: $card.attr('data-portfolio-title') || '',
				portfolio_type_name: $card.attr('data-portfolio-type') || '',
				outbound_url: $el.attr('data-outbound-url') || $el.attr('href') || '',
				cv_outbound_click_count: 1
			});
		});

		// 5. クリエイタープロフィール回遊クリック (creator_profile_click)
		$(document).on('click', 'a.portfolio-author-box', function () {
			var $el = $(this);
			pushEvent({
				event: 'creator_profile_click',
				creator_id: String($el.attr('data-creator-id') || ''),
				portfolio_id: String($el.attr('data-portfolio-id') || ''),
				creator_profile_click_count: 1
			});
		});

		// 6. SNSシェアクリック (social_share_click)
		$(document).on('click', '.portfolio-share-bar a, a.js-social-share', function () {
			var $el = $(this);
			pushEvent({
				event: 'social_share_click',
				share_platform: $el.attr('data-share-platform') || 'social',
				portfolio_id: String($el.attr('data-portfolio-id') || ''),
				social_share_click_count: 1
			});
		});

		// 7. ログイン・会員登録手段クリック (auth_method_click)
		$(document).on('click', 'a.btn-google', function () {
			var isRegister = pagePath.indexOf('/register') === 0;
			pushEvent({
				event: 'auth_method_click',
				auth_method: 'google',
				auth_action_type: isRegister ? 'register' : 'login',
				auth_attempt_count: 1
			});
		});
		$(document).on('submit', 'form#email-login-form, .auth-card form[action$="/register"]', function () {
			var isRegister = pagePath.indexOf('/register') === 0;
			pushEvent({
				event: 'auth_method_click',
				auth_method: 'email',
				auth_action_type: isRegister ? 'register' : 'login',
				auth_attempt_count: 1
			});
		});

		// 8. 所有者認証操作 (portfolio_verify_attempt) & コードコピー
		$(document).on('submit', 'form#PortfolioModForm_downloadAuthentication', function () {
			var match = pagePath.match(/\/portfolio\/mod\/(\d+)/);
			pushEvent({
				event: 'portfolio_verify_attempt',
				verify_step: 'download_file',
				portfolio_id: match ? match[1] : '',
				verify_attempt_count: 1
			});
		});

		var copyTextToClipboard = function (text, onSuccess) {
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(onSuccess).catch(function () {
					var ta = document.createElement('textarea');
					ta.value = text;
					ta.setAttribute('readonly', '');
					ta.style.position = 'absolute';
					ta.style.left = '-9999px';
					document.body.appendChild(ta);
					ta.select();
					try { document.execCommand('copy'); } catch (e) {}
					document.body.removeChild(ta);
					onSuccess();
				});
			} else {
				var ta = document.createElement('textarea');
				ta.value = text;
				ta.setAttribute('readonly', '');
				ta.style.position = 'absolute';
				ta.style.left = '-9999px';
				document.body.appendChild(ta);
				ta.select();
				try { document.execCommand('copy'); } catch (e) {}
				document.body.removeChild(ta);
				onSuccess();
			}
		};

		var flashCopiedLabel = function ($btn, labelText) {
			var originalLabel = $btn.data('original-label') || $.trim($btn.text());
			$btn.data('original-label', originalLabel);
			$btn.text(labelText || 'コピーしました');
			setTimeout(function () {
				$btn.text(originalLabel);
			}, 2000);
		};

		$(document).on('click', '.js-copy-code', function () {
			var $btn = $(this);
			var targetSelector = $btn.attr('data-copy-target');
			var targetEl = targetSelector ? document.querySelector(targetSelector) : null;
			if (!targetEl) return;

			var text = targetEl.textContent || targetEl.innerText || '';
			copyTextToClipboard(text, function () {
				flashCopiedLabel($btn, 'コピーしました');
			});

			pushEvent({
				event: 'portfolio_verify_attempt',
				verify_step: $btn.attr('data-verify-step') || 'copy_snippet',
				portfolio_id: String($btn.attr('data-portfolio-id') || ''),
				verify_attempt_count: 1
			});
		});

		$(document).on('click', '.js-copy-share-url', function () {
			var $btn = $(this);
			var text = $btn.attr('data-copy-text') || '';
			if (!text) return;

			copyTextToClipboard(text, function () {
				flashCopiedLabel($btn, 'URLをコピーしました');
			});

			pushEvent({
				event: 'social_share_click',
				share_platform: 'copy_url',
				portfolio_id: String($btn.attr('data-portfolio-id') || ''),
				social_share_click_count: 1
			});
		});

		// 9. ヘッダーナビクリック (header_nav_click)
		$(document).on('click', '#header a.OSCSS-brand, #header .OSCSS-nav a, #header .hamburger', function () {
			var $el = $(this);
			pushEvent({
				event: 'header_nav_click',
				nav_item_text: $el.attr('data-nav-label') || $.trim($el.text()) || 'header_item',
				cta_location: pagePath,
				header_nav_click_count: 1
			});
		});

		// 10. フッターナビクリック (footer_nav_click)
		$(document).on('click', 'footer a', function () {
			var $el = $(this);
			pushEvent({
				event: 'footer_nav_click',
				nav_item_text: $.trim($el.text()).slice(0, 60),
				outbound_url: $el.attr('href') || '',
				footer_nav_click_count: 1
			});
		});

		// 11. ご利用ガイドのアコーディオン展開 (guide_accordion_open)
		$(document).on('click', '.guide-accordion-item label', function () {
			var $label = $(this);
			var targetId = $label.attr('for');
			var checkbox = targetId ? document.getElementById(targetId) : null;
			if (!checkbox || !checkbox.checked) {
				pushEvent({
					event: 'guide_accordion_open',
					guide_topic_title: $.trim($label.text()).slice(0, 80),
					guide_open_count: 1
				});
			}
		});

		// 12. 関連コラム記事末尾到達読了 (column_article_complete_read)
		var endMarker = document.querySelector('.column-article-end');
		if (endMarker && 'IntersectionObserver' in window) {
			var firedRead = false;
			var timerId = null;
			var observer = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (firedRead) return;
					if (entry.isIntersecting && entry.intersectionRatio >= 0.5) {
						timerId = setTimeout(function () {
							if (!firedRead) {
								firedRead = true;
								pushEvent({
									event: 'column_article_complete_read',
									article_slug: endMarker.getAttribute('data-article-slug') || pagePath,
									article_category: endMarker.getAttribute('data-article-category') || 'column',
									article_complete_count: 1
								});
								observer.disconnect();
							}
						}, 1000);
					} else if (timerId) {
						clearTimeout(timerId);
						timerId = null;
					}
				});
			}, { threshold: [0.5] });
			observer.observe(endMarker);
		}
	};

	$(function () {
		contentWayPoint();
		navSearcher();
		bindGa4Tracking();
	});
}());
