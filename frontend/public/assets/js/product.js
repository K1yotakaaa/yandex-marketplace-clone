import { store } from './store.js'

;(function initGallery() {
	const root = document.querySelector('[data-gallery]')
	if (!root) return

	const count = +root.dataset.count
	if (count <= 1) return

	const mainImg = root.querySelector('[data-gallery-main]')
	const thumbs = root.querySelectorAll('[data-gallery-thumbs] [data-index]')
	const dots = root.querySelectorAll('.gallery__dot')
	const currentEl = root.querySelector('[data-gallery-current]')
	const prevBtn = root.querySelector('[data-gallery-prev]')
	const nextBtn = root.querySelector('[data-gallery-next]')
	const mainBox = root.querySelector('.gallery__main')

	const urls = Array.from(dots).map((d, i) => {
		const thumbImg = root.querySelector(
			`.gallery__thumb[data-index="${i}"] img`,
		)
		return thumbImg ? thumbImg.src : ''
	})

	let active = 0

	const render = () => {
		mainImg.src = urls[active]
		thumbs.forEach((t, i) => t.classList.toggle('is-active', i === active))
		dots.forEach((d, i) => d.classList.toggle('is-active', i === active))
		if (currentEl) currentEl.textContent = String(active + 1)
	}

	const goTo = i => {
		active = (i + count) % count
		render()
	}

	prevBtn?.addEventListener('click', () => goTo(active - 1))
	nextBtn?.addEventListener('click', () => goTo(active + 1))
	thumbs.forEach(t => t.addEventListener('click', () => goTo(+t.dataset.index)))
	dots.forEach(d => d.addEventListener('click', () => goTo(+d.dataset.index)))

	mainBox?.addEventListener('keydown', e => {
		if (e.key === 'ArrowLeft') {
			e.preventDefault()
			goTo(active - 1)
		}
		if (e.key === 'ArrowRight') {
			e.preventDefault()
			goTo(active + 1)
		}
	})
})()

;(function initBuyPanel() {
	const panel = document.querySelector('[data-buy-panel]')
	if (!panel) return

	const osku = panel.dataset.osku
	const favBtn = panel.querySelector('[data-action="fav"]')
	const favText = panel.querySelector('[data-fav-text]')
	const cartBtn = panel.querySelector('[data-action="add-cart"]')
	const buyNow = panel.querySelector('[data-action="buy-now"]')

	const sync = () => {
		const fav = store.isFavorite(osku)
		const inCart = store.isInCart(osku)
		if (favBtn) {
			favBtn.classList.toggle('is-active', fav)
			if (favText) favText.textContent = fav ? 'В избранном' : 'В избранное'
		}
		if (cartBtn) {
			cartBtn.classList.toggle('is-in-cart', inCart)
			cartBtn.textContent = inCart ? 'В корзине' : 'В корзину'
		}
	}

	favBtn?.addEventListener('click', () => {
		store.toggleFavorite(osku)
		sync()
	})

	cartBtn?.addEventListener('click', async () => {
		if (store.isInCart(osku)) {
			window.location.href = '/cart'
			return
		}
		const ok = await store.addToCart(osku)
		if (ok) sync()
	})

	buyNow?.addEventListener('click', async () => {
		const ok = await store.addToCart(osku)
		if (ok) window.location.href = '/cart'
	})

	store.syncCart().then(sync)
	document.addEventListener('cart:updated', sync)
	document.addEventListener('favorites:updated', sync)
})()