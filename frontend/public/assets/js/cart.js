import { store } from './store.js'
import { formatPrice, escapeHtml } from './utils.js'

const page = document.querySelector('[data-cart-page]')
if (page) {
	const $ = s => page.querySelector(s)

	const els = {
		loading: $('[data-cart-loading]'),
		empty: $('[data-cart-empty]'),
		layout: $('[data-cart-layout]'),
		list: $('[data-cart-items]'),
		count: $('[data-cart-count]'),
		itemsCount: $('[data-cart-items-count]'),
		subtotal: $('[data-cart-subtotal]'),
		total: $('[data-cart-total]'),
		checkoutBtn: $('[data-cart-checkout]'),
		clearBtn: $('[data-cart-clear]'),
	}

	let items = []

	async function load() {
		els.loading.hidden = false
		els.empty.hidden = true
		els.layout.hidden = true

		const raw = await store.getCart()
		if (!raw.length) {
			els.loading.hidden = true
			els.empty.hidden = false
			els.count.textContent = ''
			return
		}

		const ids = raw.map(i => i.osku_id)
		let products = []
		try {
			const res = await fetch('/api/products/by-osku', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ ids }),
			})
			products = await res.json()
		} catch {
			products = []
		}

		const map = new Map(products.map(p => [p.osku_id, p]))
		items = raw
			.map(i => ({
				osku_id: i.osku_id,
				qty: i.qty,
				product: map.get(i.osku_id),
			}))
			.filter(i => i.product)

		render()
	}

	function render() {
		els.loading.hidden = true

		if (!items.length) {
			els.empty.hidden = false
			els.layout.hidden = true
			els.count.textContent = ''
			return
		}

		els.empty.hidden = true
		els.layout.hidden = false

		const totalQty = items.reduce((s, i) => s + i.qty, 0)
		const totalPrice = items.reduce(
			(s, i) => s + Number(i.product.price) * i.qty,
			0,
		)

		els.count.textContent = totalQty
		els.itemsCount.textContent = totalQty
		els.subtotal.textContent = formatPrice(totalPrice)
		els.total.textContent = formatPrice(totalPrice)

		els.list.innerHTML = items
			.map(item => {
				const p = item.product
				const img = p.images?.[0]?.url || ''
				const line = Number(p.price) * item.qty
				const osku = escapeHtml(item.osku_id)
				const title = escapeHtml(p.title)
				const brand = p.brand_name
					? `<span class="cart-row__brand">${escapeHtml(p.brand_name)}</span>`
					: ''
				const deliv = p.is_express
					? '<span class="cart-row__delivery">Завтра, курьер</span>'
					: ''
				const unit =
					item.qty > 1
						? `<span class="cart-row__unit">${formatPrice(p.price)} × ${item.qty}</span>`
						: ''

				return `
                <li class="cart-row" data-osku="${osku}">
                    <a class="cart-row__image-link" href="/product/${encodeURIComponent(item.osku_id)}">
                        ${img ? `<img src="${escapeHtml(img)}" alt="" loading="lazy">` : ''}
                    </a>
                    <div class="cart-row__body">
                        <a class="cart-row__title" href="/product/${encodeURIComponent(item.osku_id)}">${title}</a>
                        ${brand}
                        ${deliv}
                    </div>
                    <div class="cart-row__controls">
                        <button type="button" class="cart-row__qty-btn" data-action="dec" aria-label="Уменьшить">−</button>
                        <span class="cart-row__qty">${item.qty}</span>
                        <button type="button" class="cart-row__qty-btn" data-action="inc" aria-label="Увеличить">+</button>
                    </div>
                    <div class="cart-row__prices">
                        <span class="cart-row__line-total">${formatPrice(line)}</span>
                        ${unit}
                    </div>
                    <button type="button" class="cart-row__remove" data-action="remove" aria-label="Удалить">
                        ${trashIcon()}
                    </button>
                </li>
            `
			})
			.join('')
	}

	els.list.addEventListener('click', async e => {
		const row = e.target.closest('[data-osku]')
		if (!row) return
		const osku = row.dataset.osku
		const item = items.find(i => i.osku_id === osku)
		if (!item) return

		if (e.target.closest('[data-action="inc"]')) {
			await store.setCartQty(osku, item.qty + 1)
		} else if (e.target.closest('[data-action="dec"]')) {
			await store.setCartQty(osku, item.qty - 1)
		} else if (e.target.closest('[data-action="remove"]')) {
			await store.removeFromCart(osku)
		} else {
			return
		}
		await load()
	})

	els.clearBtn.addEventListener('click', async () => {
		if (!confirm('Очистить корзину?')) return
		await store.clearCart()
		await load()
	})

	els.checkoutBtn.addEventListener('click', async () => {
		if (!store.isLoggedIn()) {
			window.location.href = '/auth?next=/cart'
			return
		}

		const phone = document.getElementById('checkout-phone')?.value.trim()
		const address = document.getElementById('checkout-address')?.value.trim()

		if (!phone || !address) {
			alert('Пожалуйста, заполните телефон и адрес доставки')
			return
		}

		els.checkoutBtn.disabled = true
		try {
			const res = await fetch('/api/checkout', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({
					delivery_method: 'courier',
					address: address,
					phone: phone,
				}),
			})
			const data = await res.json()
			if (data.ok) {
				window.location.href =
					'/checkout/success?n=' + encodeURIComponent(data.order_number)
			} else {
				alert(data.error || 'Ошибка оформления')
			}
		} catch {
			alert('Ошибка сети')
		} finally {
			els.checkoutBtn.disabled = false
		}
	})

	document.addEventListener('cart:updated', load)
	load()
}

function trashIcon() {
	return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M9 6V4h6v2M6 6l1 14h10l1-14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>'
}
