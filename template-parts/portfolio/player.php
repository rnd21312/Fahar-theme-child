<?php
/** Shared player markup used by portfolio watch pages and landing videos. */
if (!defined('ABSPATH')) { exit; }
$fahar_watch_player = $args['player'];
$fahar_watch_title = $args['title'];
$fahar_watch_sources = $fahar_watch_player['sources'];
$fahar_watch_poster = $fahar_watch_player['poster'];
$fahar_watch_first = $fahar_watch_sources ? $fahar_watch_sources[0] : null;
foreach ($fahar_watch_sources as $source) { if ($source['height'] <= 720) { $fahar_watch_first = $source; } }
$fahar_watch_data = wp_json_encode($args['config']);
$fahar_watch_deferred = !empty($args['deferred']);
require __DIR__ . '/player-icons.php';
?>
				<div
					class="fahar-player<?php echo $fahar_watch_deferred?' fahar-media__play is-enhanced is-paused':''; ?>"
					data-fahar-player
					data-fahar-watch-config="<?php echo esc_attr( (string) $fahar_watch_data ); ?>"
					tabindex="-1"
					aria-label="<?php echo esc_attr( $fahar_watch_title ); ?>"
				>
					<?php if ( $fahar_watch_deferred ) : ?>
						<?php if($fahar_watch_poster): ?><img class="fahar-player__video" src="<?php echo esc_url($fahar_watch_poster); ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
					<?php elseif ( $fahar_watch_sources ) : ?>
						<video
							class="fahar-player__video"
							data-fahar-video
							controls
							playsinline
							preload="metadata"
							<?php if ( $fahar_watch_poster ) : ?>
								poster="<?php echo esc_url( $fahar_watch_poster ); ?>"
							<?php endif; ?>
							src="<?php echo esc_url( $fahar_watch_first['url'] ); ?>"
						></video>
					<?php elseif ( $fahar_watch_player['embed'] ) : ?>
						<?php // No file could be resolved: the provider's own frame plays it, unskinned. ?>
						<iframe
							class="fahar-player__frame"
							src="<?php echo esc_url( $fahar_watch_player['embed'] ); ?>"
							title="<?php echo esc_attr( $fahar_watch_title ); ?>"
							allow="autoplay; fullscreen; picture-in-picture"
							allowfullscreen
							loading="eager"
						></iframe>
					<?php else : ?>
						<a class="fahar-player__fallback" href="<?php echo esc_url( $fahar_watch_player['url'] ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'پخش ویدیو', 'fahar-theme-child' ); ?>
						</a>
					<?php endif; ?>

					<?php if ( $fahar_watch_sources || $fahar_watch_deferred ) : ?>
						<div class="fahar-player__chrome" data-fahar-chrome <?php echo $fahar_watch_deferred?'':'hidden'; ?>>
							<div class="fahar-player__scrim" aria-hidden="true"></div>

							<button class="fahar-player__surface" type="button" data-fahar-surface aria-label="<?php esc_attr_e( 'پخش یا توقف', 'fahar-theme-child' ); ?>"></button>

							<div class="fahar-player__seekflash fahar-player__seekflash--back" data-fahar-flash="back" aria-hidden="true">
								<?php echo $fahar_watch_icon_markup( 'back10' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?>
							</div>
							<div class="fahar-player__seekflash fahar-player__seekflash--fwd" data-fahar-flash="fwd" aria-hidden="true">
								<?php echo $fahar_watch_icon_markup( 'fwd10' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline icon. ?>
							</div>

							<div class="fahar-player__spinner" data-fahar-spinner aria-hidden="true"></div>

							<div class="fahar-player__center">
								<?php $fahar_watch_button( 'data-fahar-prev', 'prev', __( 'ویدیوی قبلی', 'fahar-theme-child' ), 'fahar-player__button--side' ); ?>
								<?php $fahar_watch_button( 'data-fahar-toggle', 'play', __( 'پخش', 'fahar-theme-child' ), 'fahar-player__button--big' ); ?>
								<?php $fahar_watch_button( 'data-fahar-next', 'next', __( 'ویدیوی بعدی', 'fahar-theme-child' ), 'fahar-player__button--side' ); ?>
							</div>

							<div class="fahar-player__bar">
								<div
									class="fahar-player__timeline"
									data-fahar-timeline
									role="slider"
									tabindex="0"
									aria-label="<?php esc_attr_e( 'موقعیت پخش', 'fahar-theme-child' ); ?>"
									aria-valuemin="0"
									aria-valuemax="100"
									aria-valuenow="0"
								>
									<span class="fahar-player__track" aria-hidden="true">
										<span class="fahar-player__buffered" data-fahar-buffered></span>
										<span class="fahar-player__played" data-fahar-played></span>
										<span class="fahar-player__hover" data-fahar-hover></span>
										<span class="fahar-player__thumb" data-fahar-thumb></span>
									</span>
									<span class="fahar-player__tip" data-fahar-tip aria-hidden="true">0:00</span>
								</div>

								<div class="fahar-player__row">
									<div class="fahar-player__group">
										<?php $fahar_watch_button( 'data-fahar-prev-small', 'prev', __( 'ویدیوی قبلی', 'fahar-theme-child' ), 'fahar-player__button--hide-touch' ); ?>
										<?php $fahar_watch_button( 'data-fahar-toggle-small', 'play', __( 'پخش', 'fahar-theme-child' ), 'fahar-player__button--play' ); ?>
										<?php $fahar_watch_button( 'data-fahar-next-small', 'next', __( 'ویدیوی بعدی', 'fahar-theme-child' ), 'fahar-player__button--hide-touch' ); ?>
										<div class="fahar-player__volume">
											<?php $fahar_watch_button( 'data-fahar-mute', 'volume', __( 'قطع صدا', 'fahar-theme-child' ) ); ?>
											<input class="fahar-player__range" type="range" min="0" max="1" step="0.02" value="1" data-fahar-volume aria-label="<?php esc_attr_e( 'میزان صدا', 'fahar-theme-child' ); ?>">
										</div>
										<p class="fahar-player__time" dir="ltr"><span data-fahar-current>۰:۰۰</span><span aria-hidden="true"> / </span><span data-fahar-total>۰:۰۰</span></p>
									</div>

									<div class="fahar-player__group">
										<button class="fahar-player__switch" type="button" role="switch" aria-checked="true" data-fahar-autoplay title="<?php esc_attr_e( 'پخش خودکار', 'fahar-theme-child' ); ?>" aria-label="<?php esc_attr_e( 'پخش خودکار', 'fahar-theme-child' ); ?>">
											<span class="fahar-player__switch-knob"></span>
										</button>
										<?php $fahar_watch_button( 'data-fahar-settings', 'settings', __( 'تنظیمات', 'fahar-theme-child' ), 'fahar-player__button--settings' ); ?>
										<?php $fahar_watch_button( 'data-fahar-pip', 'pip', __( 'تصویر در تصویر', 'fahar-theme-child' ), 'fahar-player__button--hide-touch' ); ?>
										<?php $fahar_watch_button( 'data-fahar-fullscreen', 'fullscreen', __( 'تمام‌صفحه', 'fahar-theme-child' ) ); ?>
									</div>
								</div>
							</div>

							<div class="fahar-player__menu fahar-lg fahar-lg--thick" data-fahar-menu hidden role="menu"></div>

							<div class="fahar-player__upnext" data-fahar-upnext hidden role="dialog" aria-live="polite" aria-label="<?php esc_attr_e( 'ویدیوی بعدی', 'fahar-theme-child' ); ?>">
								<div class="fahar-player__upnext-card">
									<p class="fahar-player__upnext-label"><?php esc_html_e( 'ویدیوی بعدی', 'fahar-theme-child' ); ?></p>
									<p class="fahar-player__upnext-title" data-fahar-upnext-title></p>
									<div class="fahar-player__upnext-actions">
										<span class="fahar-player__count" data-fahar-count aria-hidden="true"></span>
										<?php $fahar_watch_button( 'data-fahar-upnext-go', 'play', __( 'پخش حالا', 'fahar-theme-child' ), 'fahar-player__button--go' ); ?>
										<?php $fahar_watch_button( 'data-fahar-upnext-cancel', 'close', __( 'لغو', 'fahar-theme-child' ), 'fahar-player__button--cancel' ); ?>
									</div>
								</div>
							</div>
						</div>
					<?php endif; ?>
				</div>
