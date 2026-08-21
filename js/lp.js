(function($) {
	// (SPフローティング制御はPC/SP共通のプレースホルダー方式に統合)

	// --- PC: サイドバーナビのアクティブ状態制御 ---
	$(document).ready(function() {
		var $navBtns = $('.lp03-nav-btn');
		var $sections = $('.lp03-section');
		var $phoneFrame = $('.lp03-phone-frame');

		// スムーズスクロール（ページ全体スクロール）
		$navBtns.on('click', function(e) {
			e.preventDefault();
			var target = $(this).attr('href');
			var $target = $(target);
			if ($target.length) {
				$('html, body').animate({ scrollTop: $target.offset().top - 80 }, 600);
			}
		});

		// スクロール監視でアクティブボタン切り替え（ページ全体）
		$(window).on('scroll', function() {
			var scrollPos = $(window).scrollTop() + 160;
			var windowBottom = $(window).scrollTop() + $(window).height();
			var $lastSection = $sections.last();

			// 最後のセクションの下端が画面内に入ったら最後のナビボタンをアクティブに
			if ($lastSection.length && windowBottom >= $lastSection.offset().top + $lastSection.outerHeight()) {
				$navBtns.removeClass('is-active');
				$navBtns.last().addClass('is-active');
				return;
			}

			// 現在表示中のセクションを特定
			var currentSection = 0;
			$sections.each(function(i) {
				if ($(this).offset().top <= scrollPos) {
					currentSection = i;
				}
			});

			// そのセクションに対応するボタンがあればアクティブ、なければ全て非アクティブ
			$navBtns.removeClass('is-active');
			var $btn = $navBtns.filter('[data-section="' + currentSection + '"]');
			if ($btn.length) {
				$btn.addClass('is-active');
			}
		});
	});

	// --- PC: 固定要素の位置をコンテンツに合わせる ---
		function positionFixedElements() {
			var $main = $('.lp03-main');
			var $sidebar = $('.lp03-sidebar');
			if ($main.length && window.innerWidth >= 769) {
				var mainLeft = $main.offset().left;
				var mainWidth = $main.outerWidth();
				$('.lp03-header').css({ left: mainLeft + 'px', width: mainWidth + 'px' });
				$('.lp03-fixed-line').css({ left: mainLeft + 'px', width: mainWidth + 'px' });
				if ($sidebar.length) {
					var sidebarWidth = $sidebar.outerWidth();
					$sidebar.css('left', (mainLeft - sidebarWidth - 20) + 'px');
				}
			}
		}
		positionFixedElements();
		$(window).on('resize', positionFixedElements);

		// フッター付近でLINEボタンを非表示にし、プレースホルダーに表示（PC/SP共通）
		var $fixedLine = $('.lp03-fixed-line');
		var $placeholder = $('.lp03-line-placeholder');
		if ($fixedLine.length && $placeholder.length) {
			$placeholder.append($fixedLine.clone().removeClass('lp03-fixed-line').addClass('lp03-line-settled').css({position:'static',width:'100%'}).show());
			// プレースホルダー内のアニメーションを無効化
			$placeholder.find('[class*="lp03-anim-"]').each(function() {
				var cls = $(this).attr('class').match(/lp03-anim-\S+/);
				if (cls) $(this).removeClass(cls[0]);
			});

			$(window).on('scroll', function() {
				var placeholderTop = $placeholder.offset().top;
				var windowBottom = $(window).scrollTop() + $(window).height();
				if (windowBottom >= placeholderTop) {
					$fixedLine.hide();
				} else {
					$fixedLine.show();
				}
			});
		}

	// --- 背景パララックス（微妙に動く・はみ出し防止） ---
	$(document).ready(function() {
		var $bg = $('.lp03-bg--scroll');
		if ($bg.length) {
			// 高さ120%で上に-10%配置。移動可能範囲は上下10%分（=ビューポート高さの10%）
			var maxMove = $(window).height() * 0.10;
			$(window).on('scroll', function() {
				var scrollTop = $(window).scrollTop();
				var docHeight = $(document).height() - $(window).height();
				var progress = docHeight > 0 ? scrollTop / docHeight : 0;
				// 0〜maxMoveの範囲で上方向に移動
				var moveY = -(progress * maxMove);
				$bg.css('transform', 'translate3d(0,' + moveY + 'px, 0)');
			});
		}
	});

	// --- delay-link ---
	$(document).on('click', '#delay-link', function(e) {
		e.preventDefault();
		var url = this.href;
		setTimeout(function() { window.location.href = url; }, 2000);
	});

	// --- モーダル ---
	$('.js-modal-open').on('click', function() {
		var target = $(this).data('target');
		var modal = document.getElementById(target);
		scrollPosition = $(window).scrollTop();
		$('body').addClass('fixed').css({ 'top': -scrollPosition });
		$(modal).fadeIn();
		return false;
	});
	$('.js-modal-close').on('click', function() {
		$('body').removeClass('fixed');
		window.scrollTo(0, scrollPosition);
		$('.js-modal').fadeOut();
		return false;
	});
	// --- 漫画カルーセル ---
	(function() {
		var $carousel = $('.manga-carousel__track');
		if (!$carousel.length) return;

		var $slides = $carousel.find('.manga-carousel__slide');
		var total = $slides.length;
		var current = 0;

		function goTo(idx) {
			if (idx < 0) idx = 0;
			if (idx >= total) idx = total - 1;
			current = idx;
			$carousel.css('transform', 'translateX(-' + (current * 100) + '%)');
		}

		$('.manga-carousel__arrow--prev').on('click', function(e) { e.stopPropagation(); goTo(current - 1); });
		$('.manga-carousel__arrow--next').on('click', function(e) { e.stopPropagation(); goTo(current + 1); });

		// タッチスワイプ
		var startX = 0, isDragging = false;
		$carousel[0].addEventListener('touchstart', function(e) {
			startX = e.touches[0].clientX;
			isDragging = true;
		}, { passive: true });
		$carousel[0].addEventListener('touchend', function(e) {
			if (!isDragging) return;
			isDragging = false;
			var dx = e.changedTouches[0].clientX - startX;
			if (Math.abs(dx) > 50) {
				dx < 0 ? goTo(current + 1) : goTo(current - 1);
			}
		});

		// サムネクリック → ビューア起動
		$slides.find('.manga-card__thumb').on('click', function() {
			var workIdx = $(this).closest('.manga-carousel__slide').data('work');
			openMangaViewer(workIdx);
		});
	})();

	// --- 漫画ビューア ---
	var mangaWorksData = [];
	try { mangaWorksData = JSON.parse($('#manga-works-data').text() || '[]'); } catch(e) {}

	var mangaViewerCurrent = 0;
	var mangaViewerTotal = 0;
	var mangaScrollPos = 0;

	function openMangaViewer(workIdx) {
		var work = mangaWorksData[workIdx];
		if (!work || !work.pages || !work.pages.length) return;

		var $overlay = $('#manga-viewer-overlay');
		var $track = $overlay.find('.manga-viewer__track');
		var $bg = $overlay.find('.manga-viewer-overlay__bg');

		// ページ画像を生成
		$track.empty();
		$.each(work.pages, function(i, src) {
			$track.append('<div class="manga-viewer__page"><img src="' + src + '" alt=""></div>');
		});

		// 背景画像
		if (work.bg) {
			$bg.css('background-image', 'url(' + work.bg + ')');
		} else {
			$bg.css('background-image', 'none');
		}

		// 初期化
		mangaViewerCurrent = 0;
		mangaViewerTotal = work.pages.length;
		updateViewerPosition();

		// 表示
		mangaScrollPos = $(window).scrollTop();
		$('body').addClass('fixed').css('top', -mangaScrollPos);
		$overlay.fadeIn(300);
	}

	function updateViewerPosition() {
		var $track = $('#manga-viewer-overlay .manga-viewer__track');
		$track.css('transform', 'translateX(-' + (mangaViewerCurrent * 100) + 'vw)');
		$('#manga-viewer-overlay .manga-viewer__current').text(mangaViewerCurrent + 1);
		$('#manga-viewer-overlay .manga-viewer__total').text(mangaViewerTotal);
	}

	function mangaViewerGoTo(idx) {
		if (idx < 0) idx = 0;
		if (idx >= mangaViewerTotal) idx = mangaViewerTotal - 1;
		mangaViewerCurrent = idx;
		updateViewerPosition();
	}

	function closeMangaViewer() {
		var $overlay = $('#manga-viewer-overlay');
		$('body').removeClass('fixed').css('top', '');
		window.scrollTo(0, mangaScrollPos);
		$overlay.fadeOut(200);
	}

	// ビューア矢印
	$('.manga-viewer__arrow--prev').on('click', function() { mangaViewerGoTo(mangaViewerCurrent - 1); });
	$('.manga-viewer__arrow--next').on('click', function() { mangaViewerGoTo(mangaViewerCurrent + 1); });

	// ビューア閉じる
	$('.manga-viewer__close').on('click', closeMangaViewer);
	$('.manga-viewer-overlay__bg').on('click', closeMangaViewer);

	// ビューア タッチスワイプ
	(function() {
		var el = document.getElementById('manga-viewer-overlay');
		if (!el) return;
		var startX = 0, isDragging = false;
		el.querySelector('.manga-viewer__container').addEventListener('touchstart', function(e) {
			startX = e.touches[0].clientX;
			isDragging = true;
		}, { passive: true });
		el.querySelector('.manga-viewer__container').addEventListener('touchend', function(e) {
			if (!isDragging) return;
			isDragging = false;
			var dx = e.changedTouches[0].clientX - startX;
			if (Math.abs(dx) > 50) {
				dx < 0 ? mangaViewerGoTo(mangaViewerCurrent + 1) : mangaViewerGoTo(mangaViewerCurrent - 1);
			}
		});
	})();

})(jQuery);
