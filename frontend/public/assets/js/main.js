import { store } from './store.js'

;(function initBannerCarousel() {
	const scroller = document.querySelector('[data-banner-scroller]')
	if (!scroller) return

	const slides = scroller.querySelectorAll('[data-banner-slide]')
	if (!slides.length) return

	const total = Math.floor(slides.length / 3)
	let copyWidth = 0

	function measure() {
		const first = slides[0]
		const firstOfNextCopy = slides[total]
		if (!first || !firstOfNextCopy) return
		copyWidth = firstOfNextCopy.offsetLeft - first.offsetLeft
	}

	function updateFocus() {
		const sRect = scroller.getBoundingClientRect()
		const center = sRect.left + sRect.width / 2
		slides.forEach(slide => {
			const rect = slide.getBoundingClientRect()
			const slideCenter = rect.left + rect.width / 2
			const distance = Math.abs(slideCenter - center)
			const maxDistance = rect.width * 1.4
			const proximity = Math.max(0, 1 - distance / maxDistance)
			slide.style.setProperty('--focus', proximity.toFixed(3))
		})
	}

	function wrapIfNeeded() {
		if (!copyWidth) return
		if (scroller.scrollLeft < copyWidth * 0.5) {
			scroller.scrollLeft += copyWidth
		} else if (scroller.scrollLeft >= copyWidth * 2.5) {
			scroller.scrollLeft -= copyWidth
		}
	}

	measure()

	const ro = new ResizeObserver(() => {
		measure()
		requestAnimationFrame(() => {
			if (copyWidth > 0)
				scroller.scrollLeft = copyWidth + (scroller.scrollLeft % copyWidth)
			updateFocus()
		})
	})
	ro.observe(scroller)

	requestAnimationFrame(() => {
		if (copyWidth > 0) scroller.scrollLeft = copyWidth
		updateFocus()
	})

	scroller.addEventListener('scroll', updateFocus, { passive: true })
	scroller.addEventListener('scrollend', wrapIfNeeded)

	let fallbackTimer
	const onScrollFallback = () => {
		clearTimeout(fallbackTimer)
		fallbackTimer = setTimeout(wrapIfNeeded, 120)
	}
	if (!('onscrollend' in window)) {
		scroller.addEventListener('scroll', onScrollFallback, { passive: true })
	}
})()

;(function initProductCards() {
	const grid = document.querySelector('[data-product-grid]')
	if (!grid) return

	const sync = card => {
		const osku = card.dataset.osku
		const fav = store.isFavorite(osku)
		const inCart = store.isInCart(osku)
		card
			.querySelector('[data-action="fav"]')
			?.classList.toggle('is-active', fav)
		card
			.querySelector('[data-action="cart"]')
			?.classList.toggle('is-in-cart', inCart)
	}

	grid.addEventListener('click', async e => {
		const card = e.target.closest('.product-card')
		if (!card) return
		const osku = card.dataset.osku

		if (e.target.closest('[data-action="fav"]')) {
			e.preventDefault()
			e.stopPropagation()
			store.toggleFavorite(osku)
			sync(card)
			return
		}
		if (e.target.closest('[data-action="cart"]')) {
			e.preventDefault()
			e.stopPropagation()
			window.location.href = '/product/' + encodeURIComponent(osku)
			return
		}
		window.location.href = '/product/' + encodeURIComponent(osku)
	})

	store.syncCart().then(() => {
		grid.querySelectorAll('.product-card').forEach(sync)
	})
	document.addEventListener('cart:updated', () => {
		grid.querySelectorAll('.product-card').forEach(sync)
	})
	document.addEventListener('favorites:updated', () => {
		grid.querySelectorAll('.product-card').forEach(sync)
	})
})()