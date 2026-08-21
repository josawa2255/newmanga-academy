<?php
/*
Template Name: NewLP03
*/

function include_manga_carousel($manga_arrow_color) {
	$manga_title_en = get_field('lp03_manga_title_en') ?: '';
	$manga_title_ja = get_field('lp03_manga_title_ja') ?: '';
?>
	<section class="lp03-section lp03-manga-section">
		<?php if ($manga_title_en || $manga_title_ja) : ?>
			<div class="manga-section__title">
				<?php if ($manga_title_en) : ?><span class="manga-section__title-en"><?php echo esc_html($manga_title_en); ?></span><?php endif; ?>
				<?php if ($manga_title_ja) : ?><span class="manga-section__title-ja"><?php echo esc_html($manga_title_ja); ?></span><?php endif; ?>
			</div>
		<?php endif; ?>
		<div class="manga-carousel">
			<div class="manga-carousel__track">
				<?php $work_index = 0; while (have_rows('lp03_manga_works')) : the_row(); ?>
					<div class="manga-carousel__slide" data-work="<?php echo $work_index; ?>">
						<div class="manga-card">
							<?php if (get_sub_field('manga_thumbnail')) : ?>
								<div class="manga-card__thumb">
									<img src="<?php echo esc_url(get_sub_field('manga_thumbnail')); ?>" alt="">
								</div>
							<?php endif; ?>
							<?php if (get_sub_field('manga_title')) : ?>
								<p class="manga-card__title"><?php echo esc_html(get_sub_field('manga_title')); ?></p>
							<?php endif; ?>
						</div>
					</div>
				<?php $work_index++; endwhile; ?>
			</div>
			<button class="manga-carousel__arrow manga-carousel__arrow--prev" style="color: <?php echo esc_attr($manga_arrow_color); ?>">&#10094;</button>
			<button class="manga-carousel__arrow manga-carousel__arrow--next" style="color: <?php echo esc_attr($manga_arrow_color); ?>">&#10095;</button>
		</div>
	</section>

	<script type="application/json" id="manga-works-data">
	<?php
		$works_data = array();
		if (have_rows('lp03_manga_works')) {
			while (have_rows('lp03_manga_works')) {
				the_row();
				$pages = array();
				if (have_rows('manga_pages')) {
					while (have_rows('manga_pages')) {
						the_row();
						$pages[] = get_sub_field('manga_page_image');
					}
				}
				$works_data[] = array(
					'bg' => get_sub_field('manga_bg_image') ?: '',
					'pages' => $pages,
				);
			}
		}
		echo json_encode($works_data, JSON_UNESCAPED_SLASHES);
	?>
	</script>
<?php
}
?>
<!doctype html>
<html>
<?php
/*
 * 下記ACFの設定がある場合、恒久リダイレクトを行う
 */
if (get_field('redirect_to_new_lp')) {
	$url = get_field('redirect_to_new_lp');
	header("Location:$url", true, 301);
	exit();
}
?>
<head>
	<script type="text/javascript">
		(function(c, l, a, r, i, t, y) {
			c[a] = c[a] || function() {
				(c[a].q = c[a].q || []).push(arguments)
			};
			t = l.createElement(r);
			t.async = 1;
			t.src = "https://www.clarity.ms/tag/" + i;
			y = l.getElementsByTagName(r)[0];
			y.parentNode.insertBefore(t, y);
		})(window, document, "clarity", "script", "mq218izwpy");
	</script>
	<meta charset="UTF-8">
	<link rel="stylesheet" type="text/css" href="<?php bloginfo('stylesheet_directory'); ?>/css/style_temp03.css">
	<?php if (get_field('is__induction_link')) : ?>
		<link rel="stylesheet" type="text/css" href="<?php bloginfo('stylesheet_directory'); ?>/css/induction_link.css">
		<style>
			.btn_line::before {
				position: absolute;
				content: "<?php echo get_field('induction_up_text'); ?>";
				font-size: 14px;
				width: 100%;
				top: -45px;
				left: 50%;
				transform: translateX(-50%);
				color: black;
			}
		</style>
	<?php endif ?>
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=2.0, user-scalable=yes" />
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
	<?php wp_head(); ?>
	<!-- Global site tag (gtag.js) - Google Analytics -->
	<script async src="https://www.googletagmanager.com/gtag/js?id=UA-209088333-1"></script>
	<script>
		window.dataLayer = window.dataLayer || [];
		function gtag() { dataLayer.push(arguments); }
		gtag('js', new Date());
		gtag('config', 'UA-209088333-1');
	</script>
	<!-- X conversion tracking base code -->
	<script>
	!function(e,t,n,s,u,a){e.twq||(s=e.twq=function(){s.exe?s.exe.apply(s,arguments):s.queue.push(arguments);
	},s.version='1.1',s.queue=[],u=t.createElement(n),u.async=!0,u.src='https://static.ads-twitter.com/uwt.js',
	a=t.getElementsByTagName(n)[0],a.parentNode.insertBefore(u,a))}(window,document,'script');
	twq('config','o3evd');
	</script>
	<script type="text/javascript">
	  twq('event', 'tw-o3evd-rabtz', {
	    conversion_id: null, email_address: null, phone_number: null
	  });
	</script>
	<?php the_field('tag'); ?>
	<script src="https://l-tra.com/lp/ltrack_lp.js"></script>
</head>

<?php
// ACFフィールド取得
$bg_image = get_field('lp03_bg_image');
$bg_scroll = get_field('lp03_bg_scroll'); // ON/OFF
$logo_image = get_field('lp03_logo');
$entry_url = get_field('thanksurl');
$entry_btn_image = get_field('lp03_entry_btn_image');
$line_btn_image = get_field('lp03_line_btn_image');
$line_url = get_field('lp03_line_url');
$btn_animation = get_field('lp03_btn_animation'); // none / pulse / sparkle
$header_logo = get_field('lp03_header_logo') ? get_field('lp03_header_logo') : $logo_image;
$header_entry_image = get_field('lp03_header_entry_image') ? get_field('lp03_header_entry_image') : $entry_btn_image;
$manga_arrow_color = get_field('lp03_manga_arrow_color') ?: '#333333';
$manga_position = get_field('lp03_manga_position') ? intval(get_field('lp03_manga_position')) : 0;
?>

<?php if (get_field('color')) : ?>
	<style>
		html { background: #<?php the_field('color'); ?>; }
	</style>
<?php endif; ?>

<body id="totop" class="newlp3-body">
	<?php echo get_field('l_ad_script'); ?>

	<!-- ===== PC固定ヘッダー ===== -->
	<header class="lp03-header">
		<div class="lp03-header__inner">
			<div class="lp03-header__logo">
				<?php if ($header_logo) : ?>
					<img src="<?php echo esc_url($header_logo); ?>" alt="<?php bloginfo('name'); ?>">
				<?php endif; ?>
			</div>
			<div class="lp03-header__entry">
				<?php if ($line_url) : ?>
					<a href="<?php echo esc_url($line_url); ?>" class="lp03-header__entry-link" data-cats="lineFriendsFollowLink" target="_blank" rel="noopener noreferrer" onClick="gtag('event', 'click', {'event_category': '<?php the_field('slugname'); ?>', 'event_label': 'header_entry', 'value': '1'});">
						<?php if ($header_entry_image) : ?>
							<img src="<?php echo esc_url($header_entry_image); ?>" alt="エントリー">
						<?php elseif ($line_btn_image) : ?>
							<img src="<?php echo esc_url($line_btn_image); ?>" alt="エントリー">
						<?php else : ?>
							<span>エントリー</span>
						<?php endif; ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</header>

	<!-- ===== PC背景 ===== -->
	<?php if ($bg_image) : ?>
		<div class="lp03-bg pconly <?php echo $bg_scroll ? 'lp03-bg--scroll' : ''; ?>" style="background-image: url('<?php echo esc_url($bg_image); ?>');">
		</div>
	<?php endif; ?>

	<!-- ===== PCレイアウト ===== -->
	<div class="lp03-wrapper">

		<!-- 左サイドバー（PCのみ） -->
		<aside class="lp03-sidebar pconly">
			<div class="lp03-sidebar__inner">
				<!-- ロゴ -->
				<div class="lp03-sidebar__logo">
					<?php if ($logo_image) : ?>
						<img src="<?php echo esc_url($logo_image); ?>" alt="<?php bloginfo('name'); ?>">
					<?php endif; ?>
				</div>

				<!-- セクションナビボタン -->
				<?php if (have_rows('lp03_nav_buttons')) : ?>
					<nav class="lp03-sidebar__nav">
						<ul>
							<?php $nav_index = 0; while (have_rows('lp03_nav_buttons')) : the_row();
								$nav_img = get_sub_field('nav_btn_image');
								$nav_img_active = get_sub_field('nav_btn_image_active');
								$nav_label = get_sub_field('nav_btn_label');
								$nav_target = get_sub_field('nav_btn_target'); // セクション番号
							?>
								<li>
									<a href="#lp03-section-<?php echo $nav_target ? $nav_target : $nav_index; ?>" class="lp03-nav-btn" data-section="<?php echo $nav_target ? $nav_target : $nav_index; ?>">
										<?php if ($nav_img) : ?>
											<img src="<?php echo esc_url($nav_img); ?>" alt="<?php echo esc_attr($nav_label); ?>" class="lp03-nav-btn__img">
											<?php if ($nav_img_active) : ?>
												<img src="<?php echo esc_url($nav_img_active); ?>" alt="<?php echo esc_attr($nav_label); ?>" class="lp03-nav-btn__img--active">
											<?php endif; ?>
										<?php else : ?>
											<span><?php echo esc_html($nav_label); ?></span>
										<?php endif; ?>
									</a>
								</li>
							<?php $nav_index++; endwhile; ?>
						</ul>
					</nav>
				<?php endif; ?>

				<!-- エントリーボタン（大きめ） -->
				<div class="lp03-sidebar__entry">
					<?php if ($entry_url) : ?>
						<a href="<?php echo esc_url($entry_url); ?>" class="lp03-sidebar__entry-link <?php echo ($btn_animation && $btn_animation !== 'none') ? 'lp03-anim-' . $btn_animation : ''; ?>" onClick="gtag('event', 'click', {'event_category': '<?php the_field('slugname'); ?>', 'event_label': 'sidebar_entry', 'value': '1'});">
							<?php if ($entry_btn_image) : ?>
								<img src="<?php echo esc_url($entry_btn_image); ?>" alt="エントリー">
							<?php else : ?>
								<span>エントリー</span>
							<?php endif; ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</aside>

		<!-- 右側：スマホLP表示エリア -->
		<main class="lp03-main">
			<div class="lp03-phone-frame">
				<article class="lp03-content">

					<!-- メインビジュアル -->
					<section id="lp03-section-0" class="lp03-section">
						<div class="mv_inner">
							<?php if (get_field('lp03_mv_video')) : ?>
								<video width="100%" src="<?php the_field('lp03_mv_video'); ?>" muted autoplay loop playsinline></video>
							<?php elseif (get_field('lpmovie')) : ?>
								<video width="100%" src="<?php the_field('lpmovie'); ?>" muted autoplay loop playsinline></video>
							<?php elseif (get_field('lpimg')) : ?>
								<img src="<?php the_field('lpimg'); ?>" alt="">
							<?php endif; ?>
						</div>
					</section>

					<!-- LP画像セクション（lp02imgsと互換） -->
					<?php $manga_inserted = false; ?>
					<?php if (have_rows('lp02imgs')) : ?>
						<?php $section_index = 1; ?>
						<?php while (have_rows('lp02imgs')) : the_row(); ?>
							<section id="lp03-section-<?php echo $section_index; ?>" class="lp03-section">
								<?php if (get_sub_field('line_url')) : ?>
									<a id="delay-link" class="line-btn <?php echo ($btn_animation && $btn_animation !== 'none') ? 'lp03-anim-' . $btn_animation : ''; ?>" data-cats="lineFriendsFollowLink" target="_blank" rel="noopener noreferrer" href="<?php the_sub_field('line_url'); ?>"><img src="<?php the_sub_field('lp02img'); ?>" alt=""></a>
								<?php elseif (get_sub_field('lp02imglink')) : ?>
									<a href="<?php the_sub_field('lp02imglink'); ?>"><img src="<?php the_sub_field('lp02img'); ?>" alt=""></a>
								<?php else : ?>
									<?php if (get_sub_field('youtube_iframe')) : ?>
										<div class="lp03-video-wrap"><?php echo get_sub_field('youtube_iframe'); ?></div>
									<?php elseif (get_sub_field('lp03_mp4_video')) : ?>
										<div class="lp03-video-wrap">
											<video width="100%" src="<?php the_sub_field('lp03_mp4_video'); ?>" controls playsinline></video>
										</div>
									<?php else : ?>
										<img src="<?php the_sub_field('lp02img'); ?>" alt="">
									<?php endif; ?>
								<?php endif; ?>
							</section>

							<?php // 指定位置に漫画カルーセルを挿入 ?>
							<?php if ($manga_position > 0 && $section_index === $manga_position && !$manga_inserted && have_rows('lp03_manga_works')) : $manga_inserted = true; ?>
								<?php include_manga_carousel($manga_arrow_color); ?>
							<?php endif; ?>

						<?php $section_index++; endwhile; ?>
					<?php endif; ?>

					<?php // 位置未指定(0)または画像数より大きい場合は末尾に表示 ?>
					<?php if (!$manga_inserted && have_rows('lp03_manga_works')) : ?>
						<?php include_manga_carousel($manga_arrow_color); ?>
					<?php endif; ?>

				</article>

				<!-- LINEボタン着地用プレースホルダー -->
				<div class="lp03-line-placeholder"></div>

				<!-- フッター（コンテンツ幅に揃える） -->
				<footer class="lp03-footer">
					<section class="footer_menu">
						<ul>
							<li><a href="https://contact-form.jp">お問い合わせ</a></li>
							<li><a href="<?php echo home_url('/'); ?>privacy-policycontentsx">個人情報保護方針</a></li>
							<li><a href="https://kirinz.tokyo/modecon/tokuteisyouhou/">特定商法に基づく表示</a></li>
							<li><a href="https://contentsx.jp/company" target="_blank">会社概要(ContentsX株式会社)</a></li>
						</ul>
					</section>
					<section id="copyright">
						<p>Copyright &copy;  <?php echo date('Y'); ?>ContentsX株式会社 All rights reserved.</p>
					</section>
				</footer>

			</div><!-- .lp03-phone-frame -->
		</main>

	</div><!-- .lp03-wrapper -->

	<!-- PC/SP共通：固定LINEボタン（body直下に配置） -->
	<?php if ($line_btn_image && $line_url) : ?>
		<div class="lp03-fixed-line">
			<a href="<?php echo esc_url($line_url); ?>" class="lp03-fixed-line__link <?php echo ($btn_animation && $btn_animation !== 'none') ? 'lp03-anim-' . $btn_animation : ''; ?>" data-cats="lineFriendsFollowLink" target="_blank" rel="noopener noreferrer" onClick="gtag('event', 'click', {'event_category': '<?php the_field('slugname'); ?>', 'event_label': 'fixed_line', 'value': '1'});">
				<img src="<?php echo esc_url($line_btn_image); ?>" alt="LINEで詳しく見る">
			</a>
		</div>
	<?php elseif (get_field('floatbtn')) : ?>
		<div class="lp03-fixed-line">
			<a href="<?php echo esc_url($entry_url); ?>" class="lp03-fixed-line__link <?php echo ($btn_animation && $btn_animation !== 'none') ? 'lp03-anim-' . $btn_animation : ''; ?>" onClick="gtag('event', 'click', {'event_category': '<?php the_field('slugname'); ?>', 'event_label': 'fixed_line', 'value': '1'});">
				<img src="<?php the_field('floatbtn'); ?>" alt="">
			</a>
		</div>
	<?php endif; ?>

	<!-- 漫画ビューア ポップアップ -->
	<div id="manga-viewer-overlay" class="manga-viewer-overlay" style="display:none;">
		<div class="manga-viewer-overlay__bg"></div>
		<div class="manga-viewer__container">
			<button class="manga-viewer__close">&times;</button>
			<div class="manga-viewer__track"></div>
			<button class="manga-viewer__arrow manga-viewer__arrow--prev" style="color: <?php echo esc_attr($manga_arrow_color); ?>">&#10094;</button>
			<button class="manga-viewer__arrow manga-viewer__arrow--next" style="color: <?php echo esc_attr($manga_arrow_color); ?>">&#10095;</button>
			<div class="manga-viewer__counter"><span class="manga-viewer__current">1</span> / <span class="manga-viewer__total">1</span></div>
		</div>
	</div>

	<!-- ===== JavaScript ===== -->
	<script type="text/javascript">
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
	</script>

	<?php if (get_field('is__induction_link')) : ?>
		<?php if (get_field('induction_link')) : ?>
			<a href=<?php echo get_field('induction_link'); ?> class="btn_line" data-cats="lineFriendsFollowLink">
				<?php echo get_field('induction_text'); ?>
			</a>
		<?php endif ?>
	<?php endif ?>
</body>
</html>
<?php wp_footer(); ?>

