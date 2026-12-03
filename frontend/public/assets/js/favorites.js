import { store } from './store.js'
import { formatPrice, escapeHtml } from './utils.js'

const page = document.querySelector('[data-favorites-page]')
if (page) {
	const $ = s => page.querySelector(s)

	const els = {
		loading: $('[data-favorites-loading]'),
		empty: $('[data-favorites-empty]'),
		grid: $('[data-favorites-grid]'),
		count: $('[data-favorites-count]'),
		addAll: $('[data-favorites-add-all]'),
	}

	let products = []

	async function load() {
		els.loading.hidden = false
		els.empty.hidden = true
		els.grid.hidden = true
		els.addAll.hidden = true
		els.count.textContent = ''

		await store.syncFavorites()
		const favorites = store.getFavorites() // osku_id[]
		if (!favorites.length) {
			els.loading.hidden = true
			els.empty.hidden = false
			return
		}

		let list = []
		try {
			const res = await fetch('/api/products/by-osku', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ ids: favorites }),
			})
			list = await res.json()
		} catch {
			list = []
		}

		const byId = new Map(list.map(p => [p.osku_id, p]))
		products = favorites.map(id => byId.get(id)).filter(Boolean)

		els.loading.hidden = true

		if (!products.length) {
			els.empty.hidden = false
			return
		}

		await store.syncCart()

		render()
	}

	function render() {
		els.grid.hidden = false
		els.addAll.hidden = false
		els.count.textContent = products.length

		els.grid.innerHTML = products.map(p => cardHtml(p)).join('')
	}

	function cardHtml(p) {
		const img = p.images?.[0]?.url || ''
		const osku = escapeHtml(p.osku_id)
		const title = escapeHtml(p.title)
		const price = Number(p.price)
		const isFav = store.isFavorite(p.osku_id)
		const inCart = store.isInCart(p.osku_id)

		return `
            <li>
                <article class="product-mini-card" data-osku="${osku}">
                    <a href="/product/${encodeURIComponent(p.osku_id)}" class="product-mini-card__link">
                        <div class="product-mini-card__image-wrap">
                            ${img ? `<img src="${escapeHtml(img)}" alt="${title}" class="product-mini-card__image" loading="lazy">` : ''}
                        </div>
                    </a>
                    <button
                        type="button"
                        class="product-mini-card__fav${isFav ? ' is-active' : ''}"
                        data-action="fav"
                        aria-label="В избранное"
                        aria-pressed="${isFav}"
                    >${heartIcon()}</button>
                    <div class="product-mini-card__body">
                        <a href="/product/${encodeURIComponent(p.osku_id)}" class="product-mini-card__title">${title}</a>
                        <div class="product-mini-card__bottom">
                            <span class="product-mini-card__price">${formatPrice(price)}</span>
                            <button
                                type="button"
                                class="product-mini-card__cart${inCart ? ' is-in-cart' : ''}"
                                data-action="cart"
                                aria-label="${inCart ? 'В корзине' : 'В корзину'}"
                            >${cartIcon()}</button>
                        </div>
                    </div>
                </article>
            </li>
        `
	}

	els.grid.addEventListener('click', async e => {
		const card = e.target.closest('[data-osku]')
		if (!card) return
		const osku = card.dataset.osku

		if (e.target.closest('[data-action="fav"]')) {
			e.preventDefault()
			e.stopPropagation()
			store.toggleFavorite(osku)
			if (!store.isFavorite(osku)) {
				const li = card.closest('li')
				li?.remove()
				products = products.filter(p => p.osku_id !== osku)
				if (!products.length) {
					els.grid.hidden = true
					els.empty.hidden = false
					els.addAll.hidden = true
				} else {
					els.count.textContent = products.length
				}
			}
			return
		}

		if (e.target.closest('[data-action="cart"]')) {
			e.preventDefault()
			e.stopPropagation()
			const p = products.find(x => x.osku_id === osku)
			if (!p) return
			const btn = e.target.closest('[data-action="cart"]')
			const wasIn = store.isInCart(osku)
			const ok = wasIn ? true : await store.addToCart(osku)
			if (!ok) return
			if (!wasIn) {
				btn.classList.add('is-in-cart')
				btn.setAttribute('aria-label', 'В корзине')
			} else {
				window.location.href = '/cart'
			}
		}
	})

	els.addAll.addEventListener('click', async () => {
		els.addAll.disabled = true
		try {
			for (const p of products) {
				if (!store.isInCart(p.osku_id)) {
					await store.addToCart(p.osku_id)
				}
			}
			page.querySelectorAll('[data-action="cart"]').forEach(btn => {
				btn.classList.add('is-in-cart')
				btn.setAttribute('aria-label', 'В корзине')
			})
		} finally {
			els.addAll.disabled = false
		}
	})

	document.addEventListener('favorites:updated', load)

	load()
}

function heartIcon() {
	return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.5A4 4 0 0 1 19 10c0 5.5-7 10-7 10z" fill="currentColor"/></svg>'
}
function cartIcon() {
	return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16l-1.5 12h-13L4 6z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M9 10V6a3 3 0 0 1 6 0v4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>'
}
