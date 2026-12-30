/**
 * LineaDeTiempoWP — Frontend Engine (100% Zero-jQuery Vanilla ES6+)
 * Maneja: Scroll Progress Line, Year Navigator, Live Search + Filtros combinados,
 * AJAX Load More + Skeleton, Galerías, Video Lazy Facade, Modal accesible,
 * Carrusel Horizontal con teclado, Pestañas y Dark Mode Toggle.
 */
(() => {
	'use strict';

	const prefersReducedMotion = () =>
		window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/**
	 * Construye un embed seguro a partir de una URL de YouTube, Vimeo o MP4.
	 */
	function createVideoElement(url) {
		if (!url) return null;

		const ytMatch = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
		if (ytMatch) {
			const iframe = document.createElement('iframe');
			iframe.src = `https://www.youtube-nocookie.com/embed/${ytMatch[1]}?autoplay=1&rel=0`;
			iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
			iframe.allowFullscreen = true;
			iframe.title = 'YouTube video';
			return iframe;
		}

		const vimeoMatch = url.match(/vimeo\.com\/(?:video\/)?(\d+)/);
		if (vimeoMatch) {
			const iframe = document.createElement('iframe');
			iframe.src = `https://player.vimeo.com/video/${vimeoMatch[1]}?autoplay=1`;
			iframe.allow = 'autoplay; fullscreen; picture-in-picture';
			iframe.allowFullscreen = true;
			iframe.title = 'Vimeo video';
			return iframe;
		}

		const video = document.createElement('video');
		video.src = url;
		video.controls = true;
		video.autoplay = true;
		video.playsInline = true;
		return video;
	}

	/**
	 * Inicializa galerías slideshow dentro de un contenedor.
	 */
	function initGalleries(root) {
		root.querySelectorAll('[data-ldtwp-gallery]:not([data-gal-init])').forEach((gal) => {
			gal.setAttribute('data-gal-init', '1');
			const slides = Array.from(gal.querySelectorAll('.ldtwp-gallery-slide'));
			if (slides.length <= 1) return;

			let index = 0;
			const counter = gal.querySelector('.ldtwp-gal-counter');
			const show = (nextIdx) => {
				index = (nextIdx + slides.length) % slides.length;
				slides.forEach((s, i) => s.classList.toggle('is-active', i === index));
				if (counter) counter.textContent = `${index + 1} / ${slides.length}`;
			};

			gal.querySelector('.ldtwp-gal-prev')?.addEventListener('click', () => show(index - 1));
			gal.querySelector('.ldtwp-gal-next')?.addEventListener('click', () => show(index + 1));
		});
	}

	/**
	 * Inicializa Video Lazy Facade: al hacer clic abre el video en un popup individual.
	 */
	function initVideoFacades(root, openVideoPopup) {
		root.querySelectorAll('.ldtwp-video-facade:not([data-vid-init])').forEach((facade) => {
			facade.setAttribute('data-vid-init', '1');
			const triggerPlay = (e) => {
				e.stopPropagation();
				const url = facade.getAttribute('data-video-url') || '';
				if (!url) return;
				if (typeof openVideoPopup === 'function') {
					openVideoPopup(url, facade);
				} else {
					const el = createVideoElement(url);
					if (!el) return;
					facade.innerHTML = '';
					facade.appendChild(el);
				}
			};
			facade.addEventListener('click', triggerPlay);
		});
	}

	/**
	 * Observador IntersectionObserver para animaciones de entrada.
	 */
	function initAnimations(wrapper) {
		const anim = wrapper.getAttribute('data-animation') || 'fade-up';
		const items = wrapper.querySelectorAll('.ldtwp-item:not(.is-visible)');
		if (!items.length) return;

		if (anim === 'none' || prefersReducedMotion() || !('IntersectionObserver' in window)) {
			items.forEach((el) => el.classList.add('is-visible'));
			return;
		}

		const observer = new IntersectionObserver(
			(entries, obs) => {
				entries.forEach((entry) => {
					if (entry.isIntersecting) {
						entry.target.classList.add('is-visible');
						obs.unobserve(entry.target);
					}
				});
			},
			{ threshold: 0.12, rootMargin: '0px 0px -30px 0px' }
		);

		items.forEach((el) => observer.observe(el));
	}

	/**
	 * Inicializa una instancia completa de LineaDeTiempoWP.
	 */
	function initTimeline(wrapper) {
		if (wrapper.getAttribute('data-ldtwp-booted') === '1') return;
		wrapper.setAttribute('data-ldtwp-booted', '1');

		// Popup individual exclusivo para videos.
		const videoModal = wrapper.querySelector('.ldtwp-video-modal');
		let openVideoPopup = null;
		if (videoModal) {
			const vDialog = videoModal.querySelector('.ldtwp-video-modal-dialog');
			const vStage = videoModal.querySelector('.ldtwp-video-modal-stage');
			let vLastTrigger = null;

			const closeVideoModal = () => {
				videoModal.hidden = true;
				if (vStage) vStage.innerHTML = '';
				document.body.style.overflow = '';
				if (vLastTrigger) vLastTrigger.focus?.();
			};

			openVideoPopup = (url, trigger) => {
				const el = createVideoElement(url);
				if (!el || !vStage) return;
				vLastTrigger = trigger || null;
				vStage.innerHTML = '';
				vStage.appendChild(el);
				videoModal.hidden = false;
				document.body.style.overflow = 'hidden';
				vDialog?.focus();
			};

			videoModal.querySelectorAll('[data-video-modal-close]').forEach((el) => {
				el.addEventListener('click', closeVideoModal);
			});
			videoModal.addEventListener('keydown', (e) => {
				if (e.key === 'Escape') closeVideoModal();
			});
		}

		initGalleries(wrapper);
		initVideoFacades(wrapper, openVideoPopup);
		initAnimations(wrapper);

		// 1. Dark Mode Toggle.
		const darkToggle = wrapper.querySelector('.ldtwp-dark-toggle');
		if (darkToggle) {
			darkToggle.addEventListener('click', () => {
				const isDarkNow =
					wrapper.classList.contains('is-dark') ||
					(wrapper.classList.contains('ldtwp-theme-dark') && !wrapper.classList.contains('is-light')) ||
					(wrapper.classList.contains('ldtwp-theme-auto') &&
						!wrapper.classList.contains('is-light') &&
						window.matchMedia('(prefers-color-scheme: dark)').matches);

				wrapper.classList.toggle('is-dark', !isDarkNow);
				wrapper.classList.toggle('is-light', isDarkNow);
				darkToggle.setAttribute('aria-pressed', String(!isDarkNow));
			});
		}

		// 2. Scroll Progress Line.
		const axisProgress = wrapper.querySelector('.ldtwp-axis-progress');
		const trackWrap = wrapper.querySelector('.ldtwp-track-wrap');
		if (axisProgress && trackWrap && wrapper.getAttribute('data-scroll-progress') === '1') {
			let ticking = false;
			const updateProgress = () => {
				ticking = false;
				const rect = trackWrap.getBoundingClientRect();
				const viewH = window.innerHeight || document.documentElement.clientHeight;
				const total = rect.height;
				if (total <= 0) return;
				const passed = viewH * 0.55 - rect.top;
				const pct = Math.max(0, Math.min(100, (passed / total) * 100));
				axisProgress.style.height = `${pct.toFixed(1)}%`;
			};

			const onScroll = () => {
				if (!ticking) {
					ticking = true;
					window.requestAnimationFrame(updateProgress);
				}
			};
			window.addEventListener('scroll', onScroll, { passive: true });
			window.addEventListener('resize', onScroll, { passive: true });
			updateProgress();
		}

		// 3. Year Navigator.
		const yearBtns = Array.from(wrapper.querySelectorAll('.ldtwp-year-nav-btn'));
		yearBtns.forEach((btn) => {
			btn.addEventListener('click', () => {
				const targetGroup = btn.getAttribute('data-target-group');
				const targetItem = wrapper.querySelector(`.ldtwp-item[data-group="${CSS.escape(targetGroup || '')}"]:not(.is-filtered-out)`);
				if (targetItem) {
					targetItem.scrollIntoView({
						behavior: prefersReducedMotion() ? 'auto' : 'smooth',
						block: 'center',
					});
					yearBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
				}
			});
		});

		// 4. Compact Live Search + Badges Bar Combined Filters.
		const searchInput = wrapper.querySelector('.ldtwp-search-input');
		const badgeBtns = Array.from(wrapper.querySelectorAll('.ldtwp-badge-pill'));
		const noResults = wrapper.querySelector('.ldtwp-no-results');

		let activeBadge = 'all';

		const applyFilters = () => {
			const term = (searchInput?.value || '').trim().toLowerCase();
			const items = Array.from(wrapper.querySelectorAll('.ldtwp-item'));

			let visibleCount = 0;
			items.forEach((item) => {
				const itemSearch = (item.getAttribute('data-search') || '').toLowerCase();
				const itemBadges = (item.getAttribute('data-badge') || '').toLowerCase().split(',').filter(Boolean);

				const matchText = !term || itemSearch.includes(term);
				const matchBadge = activeBadge === 'all' || itemBadges.includes(activeBadge);

				const visible = matchText && matchBadge;
				item.classList.toggle('is-filtered-out', !visible);
				if (visible) {
					item.classList.add('is-visible');
					visibleCount++;

					// Si es un año agrupado con múltiples hitos, activar el primer sub-hito que coincida con el badge.
					if (activeBadge !== 'all' && item.hasAttribute('data-ldtwp-cluster')) {
						const matchTab = item.querySelector(`.ldtwp-cluster-tab[data-sub-badge="${CSS.escape(activeBadge)}"]`);
						if (matchTab) matchTab.click();
					}
				}
			});

			if (noResults) {
				noResults.hidden = visibleCount > 0;
			}
		};

		// Popup explicativo al presionar una categoría/Badge (excepto TODOS).
		const badgeModal = wrapper.querySelector('.ldtwp-badge-modal');
		let openBadgePopup = null;
		if (badgeModal) {
			const bDialog = badgeModal.querySelector('.ldtwp-badge-modal-dialog');
			const bPill = badgeModal.querySelector('.ldtwp-badge-modal-pill');
			const bTitle = badgeModal.querySelector('.ldtwp-badge-modal-title');
			const bDesc = badgeModal.querySelector('.ldtwp-badge-modal-desc');
			let bLastTrigger = null;

			const closeBadgeModal = () => {
				badgeModal.hidden = true;
				document.body.style.overflow = '';
				if (bLastTrigger) bLastTrigger.focus?.();
			};

			openBadgePopup = (btn) => {
				const desc = (btn.getAttribute('data-badge-desc') || '').trim();
				if (!desc) return;
				const label = btn.getAttribute('data-badge-label') || btn.textContent?.trim() || '';
				const bg = btn.getAttribute('data-badge-bg') || '';
				const fg = btn.getAttribute('data-badge-fg') || '';
				bLastTrigger = btn;
				if (bPill) {
					bPill.textContent = label;
					bPill.style.background = bg;
					bPill.style.color = fg;
				}
				if (bTitle) bTitle.textContent = label;
				if (bDesc) bDesc.textContent = desc;
				badgeModal.hidden = false;
				document.body.style.overflow = 'hidden';
				bDialog?.focus();
			};

			badgeModal.querySelectorAll('[data-badge-modal-close]').forEach((el) => {
				el.addEventListener('click', closeBadgeModal);
			});
			badgeModal.addEventListener('keydown', (e) => {
				if (e.key === 'Escape') closeBadgeModal();
			});
		}

		searchInput?.addEventListener('input', applyFilters);
		badgeBtns.forEach((btn) => {
			btn.addEventListener('click', () => {
				activeBadge = (btn.getAttribute('data-badge-filter') || 'all').toLowerCase();
				badgeBtns.forEach((b) => {
					const active = b === btn;
					b.classList.toggle('is-active', active);
					b.setAttribute('aria-pressed', String(active));
				});
				applyFilters();
				if (activeBadge !== 'all' && typeof openBadgePopup === 'function') {
					openBadgePopup(btn);
				}
			});
		});

		// 5. Horizontal Carousel + Sync Active Year Pill with Prev/Next & Scroll.
		const hViewport = wrapper.querySelector('.ldtwp-horizontal-viewport');
		if (hViewport) {
			const hDots = Array.from(wrapper.querySelectorAll('.ldtwp-h-dot'));
			let currentSlideIdx = 0;
			let isProgrammaticScroll = false;
			let scrollReleaseTimer = null;

			const getAllSlides = () => Array.from(hViewport.querySelectorAll('.ldtwp-items > .ldtwp-item'));

			const setActiveDot = (idx, centerDot = true) => {
				currentSlideIdx = idx;
				hDots.forEach((d, i) => {
					const active = i === idx;
					d.classList.toggle('is-active', active);
					d.setAttribute('aria-selected', String(active));
					if (active && centerDot) {
						d.scrollIntoView({
							behavior: prefersReducedMotion() ? 'auto' : 'smooth',
							inline: 'center',
							block: 'nearest',
						});
					}
				});
			};

			const goToSlide = (idx) => {
				const slides = getAllSlides();
				if (!slides.length) return;
				const clamped = Math.max(0, Math.min(slides.length - 1, idx));
				const target = slides[clamped];
				if (!target) return;

				isProgrammaticScroll = true;
				clearTimeout(scrollReleaseTimer);
				setActiveDot(clamped, true);

				const leftPos = target.offsetLeft - hViewport.offsetLeft;
				hViewport.scrollTo({
					left: Math.max(0, leftPos),
					behavior: prefersReducedMotion() ? 'auto' : 'smooth',
				});
				scrollReleaseTimer = setTimeout(() => {
					isProgrammaticScroll = false;
				}, 450);
			};

			const stepSlide = (dir) => {
				const slides = getAllSlides();
				if (!slides.length) return;
				let next = currentSlideIdx + dir;
				// Saltar tarjetas ocultas por filtro si las hubiera.
				while (next >= 0 && next < slides.length && slides[next].classList.contains('is-filtered-out')) {
					next += dir;
				}
				if (next >= 0 && next < slides.length) {
					goToSlide(next);
				}
			};

			wrapper.querySelector('.ldtwp-h-prev')?.addEventListener('click', () => stepSlide(-1));
			wrapper.querySelector('.ldtwp-h-next')?.addEventListener('click', () => stepSlide(1));

			hDots.forEach((dot) => {
				dot.addEventListener('click', () => {
					const idx = parseInt(dot.getAttribute('data-slide-index') || '0', 10);
					goToSlide(idx);
				});
			});

			let scrollRaf = false;
			hViewport.addEventListener(
				'scroll',
				() => {
					if (isProgrammaticScroll || scrollRaf) return;
					scrollRaf = true;
					window.requestAnimationFrame(() => {
						scrollRaf = false;
						const slides = getAllSlides();
						if (!slides.length) return;
						const vpLeft = hViewport.scrollLeft;
						let bestIdx = currentSlideIdx;
						let bestDist = Infinity;
						slides.forEach((slide, i) => {
							if (slide.classList.contains('is-filtered-out')) return;
							const dist = Math.abs(slide.offsetLeft - vpLeft);
							if (dist < bestDist) {
								bestDist = dist;
								bestIdx = i;
							}
						});
						if (bestIdx !== currentSlideIdx) {
							setActiveDot(bestIdx, true);
						}
					});
				},
				{ passive: true }
			);

			hViewport.addEventListener('keydown', (e) => {
				if (e.key === 'ArrowRight') {
					e.preventDefault();
					stepSlide(1);
				} else if (e.key === 'ArrowLeft') {
					e.preventDefault();
					stepSlide(-1);
				}
			});

			// Selector interactivo para años con 2 o más hitos agrupados en Horizontal.
			wrapper.querySelectorAll('[data-ldtwp-cluster]').forEach((cluster) => {
				const cTabs = Array.from(cluster.querySelectorAll('.ldtwp-cluster-tab'));
				const cPanels = Array.from(cluster.querySelectorAll('.ldtwp-cluster-panel'));
				cTabs.forEach((tab) => {
					tab.addEventListener('click', (e) => {
						e.stopPropagation();
						const idx = tab.getAttribute('data-cluster-idx');
						const col = tab.getAttribute('data-cluster-color') || '';
						cTabs.forEach((t) => {
							const active = t === tab;
							t.classList.toggle('is-active', active);
							t.setAttribute('aria-selected', String(active));
						});
						cPanels.forEach((p) => {
							const match = p.getAttribute('data-cluster-panel') === idx;
							p.classList.toggle('is-active', match);
							p.hidden = !match;
						});
						if (col) {
							cluster.style.setProperty('--ldtwp-item-accent', col);
						}
					});
				});
			});
		}

		// 6. Tabs Layout with Keyboard Navigation.
		const tabBtns = Array.from(wrapper.querySelectorAll('.ldtwp-tab-btn'));
		const tabPanels = Array.from(wrapper.querySelectorAll('.ldtwp-tab-panel'));
		if (tabBtns.length) {
			const activateTab = (btn) => {
				const group = btn.getAttribute('data-tab-group');
				tabBtns.forEach((b) => {
					const active = b === btn;
					b.classList.toggle('is-active', active);
					b.setAttribute('aria-selected', String(active));
				});
				tabPanels.forEach((panel) => {
					const match = panel.getAttribute('data-tab-panel') === group;
					panel.classList.toggle('is-active', match);
					panel.hidden = !match;
					if (match) {
						panel.querySelectorAll('.ldtwp-item').forEach((it) => it.classList.add('is-visible'));
					}
				});
			};

			tabBtns.forEach((btn, idx) => {
				btn.addEventListener('click', () => activateTab(btn));
				btn.addEventListener('keydown', (e) => {
					if (e.key === 'ArrowRight') {
						e.preventDefault();
						const next = tabBtns[(idx + 1) % tabBtns.length];
						next.focus();
						activateTab(next);
					} else if (e.key === 'ArrowLeft') {
						e.preventDefault();
						const prev = tabBtns[(idx - 1 + tabBtns.length) % tabBtns.length];
						prev.focus();
						activateTab(prev);
					}
				});
			});
		}

		// 7. Accessible Modal Popup.
		const modal = wrapper.querySelector('.ldtwp-modal');
		if (modal) {
			const dialog = modal.querySelector('.ldtwp-modal-dialog');
			const mTitle = modal.querySelector('.ldtwp-modal-title');
			const mDate = modal.querySelector('.ldtwp-modal-date');
			const mBadge = modal.querySelector('.ldtwp-modal-badge');
			const mMedia = modal.querySelector('.ldtwp-modal-media');
			const mContent = modal.querySelector('.ldtwp-modal-content');
			let lastTrigger = null;

			const closeModal = () => {
				modal.hidden = true;
				mMedia.innerHTML = '';
				document.body.style.overflow = '';
				if (lastTrigger) lastTrigger.focus();
			};

			const openModal = (data, trigger) => {
				lastTrigger = trigger;
				mTitle.textContent = data.title || '';
				mDate.textContent = data.date || '';
				if (data.badge) {
					mBadge.textContent = data.badge;
					mBadge.style.background = data.badge_color || '';
					mBadge.hidden = false;
				} else {
					mBadge.hidden = true;
				}

				mMedia.innerHTML = '';
				if (data.media_type === 'video' && data.video_url) {
					const wrap = document.createElement('div');
					wrap.className = 'ldtwp-media ldtwp-video-facade';
					const el = createVideoElement(data.video_url);
					if (el) wrap.appendChild(el);
					mMedia.appendChild(wrap);
				} else if (data.media_type === 'gallery' && Array.isArray(data.gallery) && data.gallery.length) {
					const galWrap = document.createElement('div');
					galWrap.className = 'ldtwp-media ldtwp-gallery';
					galWrap.setAttribute('data-ldtwp-gallery', '');
					const track = document.createElement('div');
					track.className = 'ldtwp-gallery-track';
					data.gallery.forEach((img, i) => {
						const fig = document.createElement('figure');
						fig.className = `ldtwp-gallery-slide${i === 0 ? ' is-active' : ''}`;
						const image = document.createElement('img');
						image.src = img.url;
						image.alt = img.alt || data.title || '';
						fig.appendChild(image);
						track.appendChild(fig);
					});
					galWrap.appendChild(track);
					if (data.gallery.length > 1) {
						const prev = document.createElement('button');
						prev.type = 'button';
						prev.className = 'ldtwp-gal-btn ldtwp-gal-prev';
						prev.innerHTML = '&#8249;';
						const next = document.createElement('button');
						next.type = 'button';
						next.className = 'ldtwp-gal-btn ldtwp-gal-next';
						next.innerHTML = '&#8250;';
						const counter = document.createElement('span');
						counter.className = 'ldtwp-gal-counter';
						counter.textContent = `1 / ${data.gallery.length}`;
						galWrap.append(prev, next, counter);
					}
					mMedia.appendChild(galWrap);
					initGalleries(mMedia);
				} else if (data.featured_url) {
					const image = document.createElement('img');
					image.src = data.featured_url;
					image.alt = data.title || '';
					mMedia.appendChild(image);
				}

				mContent.innerHTML = data.content || '';

				modal.hidden = false;
				document.body.style.overflow = 'hidden';
				dialog?.focus();
			};

			wrapper.addEventListener('click', (e) => {
				if (e.target.closest('.ldtwp-gal-btn, .ldtwp-video-facade, .ldtwp-video-play, a, input, form')) return;
				const trigger = e.target.closest('.ldtwp-open-modal');
				if (!trigger) return;
				try {
					const payload = JSON.parse(trigger.getAttribute('data-modal') || '{}');
					openModal(payload, trigger);
				} catch {
					// Ignorar JSON inválido.
				}
			});

			wrapper.addEventListener('keydown', (e) => {
				if (e.key !== 'Enter' && e.key !== ' ') return;
				const trigger = e.target.closest('.ldtwp-card-clickable.ldtwp-open-modal');
				if (!trigger) return;
				e.preventDefault();
				try {
					const payload = JSON.parse(trigger.getAttribute('data-modal') || '{}');
					openModal(payload, trigger);
				} catch {
					// Ignorar JSON inválido.
				}
			});

			modal.querySelectorAll('[data-modal-close]').forEach((el) => {
				el.addEventListener('click', closeModal);
			});

			modal.addEventListener('keydown', (e) => {
				if (e.key === 'Escape') closeModal();
			});
		}

		// 8. AJAX Load More + Skeleton Loader.
		const loadMoreBtn = wrapper.querySelector('.ldtwp-load-more-btn');
		const skeleton = wrapper.querySelector('.ldtwp-skeleton-grid');
		if (loadMoreBtn && window.ldtwpFrontend) {
			loadMoreBtn.addEventListener('click', async () => {
				const currentPage = parseInt(wrapper.getAttribute('data-page') || '1', 10);
				const nextPage = currentPage + 1;
				const itemsContainer = wrapper.querySelector('.ldtwp-items');
				if (!itemsContainer) return;

				const currentCount = itemsContainer.querySelectorAll('.ldtwp-item').length;
				loadMoreBtn.disabled = true;
				if (skeleton) skeleton.hidden = false;

				const body = new URLSearchParams();
				body.append('action', 'ldtwp_load_more');
				body.append('nonce', window.ldtwpFrontend.nonce);
				body.append('page', String(nextPage));
				body.append('offset', String(currentCount));
				body.append('config', wrapper.getAttribute('data-config') || '{}');

				try {
					const res = await fetch(window.ldtwpFrontend.ajaxUrl, {
						method: 'POST',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
						body: body.toString(),
					});
					const json = await res.json();
					if (json.success && json.data && json.data.html) {
						itemsContainer.insertAdjacentHTML('beforeend', json.data.html);
						wrapper.setAttribute('data-page', String(nextPage));
						initGalleries(wrapper);
						initVideoFacades(wrapper, openVideoPopup);
						initAnimations(wrapper);
						applyFilters();

						if (!json.data.has_more) {
							loadMoreBtn.remove();
						}
					}
				} catch {
					// Mantener botón disponible para reintentar.
				} finally {
					loadMoreBtn.disabled = false;
					if (skeleton) skeleton.hidden = true;
				}
			});
		}
	}

	const bootAll = () => {
		document.querySelectorAll('.ldtwp-wrapper[data-ldtwp-instance]').forEach(initTimeline);
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', bootAll);
	} else {
		bootAll();
	}

	// Exponer inicializador para vistas previas dinámicas (Gutenberg, Elementor, Generador).
	window.LineaDeTiempoWP = { init: initTimeline, initAll: bootAll };
})();
