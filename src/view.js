/**
 * Products Showcase – Shopify Integration for WordPress - Frontend View Script
 * 
 * Handles carousel functionality using Embla Carousel
 * and product image swatch hover interactions
 * 
 * @package ProductsShowcase
 */

import { WheelGesturesPlugin } from 'embla-carousel-wheel-gestures';

/**
 * Find the elements that have not been initialized yet
 *
 * @param {Document|HTMLElement} root     - Where to search
 * @param {string}               selector - CSS selector
 * @return {HTMLElement[]} New elements
 */
function takeNew(root, selector) {
	return Array.from(root.querySelectorAll(selector)).filter(function(element) {
		if (element.prodshowReady) {
			return false;
		}
		element.prodshowReady = true;
		return true;
	});
}

/**
 * Initialize product image hover interactions
 *
 * @param {Document|HTMLElement} root - Where to search
 */
function initProductHovers(root) {
	const productCards = takeNew(root, '.prodshow-product-card');

	productCards.forEach(function(card) {
		const imageWrapper = card.querySelector('.prodshow-product-image-wrapper');
		const primaryImage = card.querySelector('.prodshow-product-image-primary');
		const swatches = card.querySelectorAll('.prodshow-swatch');

		if (!imageWrapper || !primaryImage) {
			return;
		}

		const original = {
			src: primaryImage.src,
			srcset: primaryImage.srcset,
			alt: primaryImage.alt,
		};

		// The browser prefers srcset over src, so both have to change together
		function showImage(image) {
			if (image.srcset) {
				primaryImage.srcset = image.srcset;
			} else {
				primaryImage.removeAttribute('srcset');
			}
			primaryImage.src = image.src;
			primaryImage.alt = image.alt;
		}

		// Add hover listeners to each swatch
		swatches.forEach(function(swatch) {
			const variantImage = swatch.getAttribute('data-variant-image');
			const variantAlt = swatch.getAttribute('data-variant-alt');

			// Only add listeners if this swatch has variant image data
			if (!variantImage) {
				return;
			}

			// Prevent link click when hovering on swatch
			swatch.addEventListener('click', function(e) {
				e.preventDefault();
				e.stopPropagation();
			});

			swatch.addEventListener('mouseenter', function(e) {
				e.stopPropagation();
				// Update primary image to show variant image
				showImage({
					src: variantImage,
					srcset: swatch.getAttribute('data-variant-srcset'),
					alt: variantAlt || original.alt,
				});
			});

			swatch.addEventListener('mouseleave', function(e) {
				e.stopPropagation();
				// Restore original image
				showImage(original);
			});
		});

		// Ensure original image is restored when mouse leaves the product content
		const productContent = card.querySelector('.prodshow-product-content');
		if (productContent) {
			productContent.addEventListener('mouseleave', function() {
				showImage(original);
			});
		}
	});
}

/**
 * Initialize carousel for a single block instance
 * 
 * @param {HTMLElement} carouselElement - The carousel container
 */
function initCarousel(carouselElement) {
	if (!carouselElement || typeof EmblaCarousel === 'undefined') {
		// Silently fail if carousel element or library not found
		return;
	}

	const viewport = carouselElement.querySelector('.prodshow-carousel-viewport');
	const prevBtn = carouselElement.querySelector('.prodshow-carousel-prev');
	const nextBtn = carouselElement.querySelector('.prodshow-carousel-next');

	if (!viewport) {
		// Silently fail if viewport not found
		return;
	}

	// Initialize Embla Carousel
	// slidesToScroll: 1 advances the carousel one card per click. A block can
	// be placed in any width container (sidebars, narrow columns, the editor),
	// so scrolling by a fixed multiple tied to the viewport could page past
	// more cards than are actually visible and skip products. Moving one card
	// at a time guarantees every product can be brought fully into view at any
	// block width.
	const embla = EmblaCarousel(viewport, {
		align: 'start',
		loop: false,
		skipSnaps: false,
		slidesToScroll: 1,
		containScroll: 'trimSnaps'
	}, [
		// Sideways trackpad swipes move the carousel.
		// Vertical scrolling is ignored, so the page still scrolls normally.
		WheelGesturesPlugin()
	]);

	// Update button states
	function updateButtons() {
		if (!prevBtn || !nextBtn) return;

		if (embla.canScrollPrev()) {
			prevBtn.removeAttribute('disabled');
			prevBtn.style.opacity = '1';
		} else {
			prevBtn.setAttribute('disabled', 'true');
			prevBtn.style.opacity = '0.3';
		}

		if (embla.canScrollNext()) {
			nextBtn.removeAttribute('disabled');
			nextBtn.style.opacity = '1';
		} else {
			nextBtn.setAttribute('disabled', 'true');
			nextBtn.style.opacity = '0.3';
		}
	}

	// Attach button click handlers
	if (prevBtn) {
		prevBtn.addEventListener('click', function() {
			embla.scrollPrev();
		});
	}

	if (nextBtn) {
		nextBtn.addEventListener('click', function() {
			embla.scrollNext();
		});
	}

	// Update buttons on scroll and init
	embla.on('select', updateButtons);
	embla.on('init', updateButtons);
	embla.on('reInit', updateButtons);

	// Initial button state
	updateButtons();

	// Handle window resize
	let resizeTimer;
	window.addEventListener('resize', function() {
		clearTimeout(resizeTimer);
		resizeTimer = setTimeout(function() {
			embla.reInit();
		}, 250);
	});
}

/**
 * Initialize all functionality
 *
 * @param {Document|HTMLElement} root - Where to search
 */
function initAll(root) {
	takeNew(root, '.prodshow-carousel').forEach(initCarousel);
	initProductHovers(root);
}

/**
 * Initialize when DOM is ready
 */
if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', function() {
		initAll(document);
	});
} else {
	// DOM is already loaded
	initAll(document);
}

/**
 * Re-initialize on Gutenberg block updates (for editor preview)
 */
if (typeof wp !== 'undefined' && wp.domReady) {
	wp.domReady(function() {
		initAll(document);
	});
}

/**
 * Elementor adds widgets later, in its editor and in popups
 */
if (window.jQuery) {
	window.jQuery(window).on('elementor/frontend/init', function() {
		window.elementorFrontend.hooks.addAction('frontend/element_ready/products-showcase.default', function($widget) {
			initAll($widget[0]);
		});
	});
}
