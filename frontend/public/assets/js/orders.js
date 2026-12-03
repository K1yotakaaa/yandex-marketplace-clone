import { formatPrice } from './utils.js'
import { escapeHtml } from './utils.js'

const page = document.querySelector('[data-orders-page]')
if (page) {
	const els = {
		loading: page.querySelector('[data-orders-loading]'),
		empty: page.querySelector('[data-orders-empty]'),
		list: page.querySelector('[data-orders-list]'),
		count: page.querySelector('[data-orders-count]'),
	}

	const STATUS_LABELS = {
		processing: 'В обработке',
		shipped: 'Отправлен',
		delivered: 'Доставлен',
		cancelled: 'Отменён',
	}

	const formatDate = iso => {
		try {
			return new Date(iso).toLocaleDateString('ru-RU', {
				day: 'numeric',
				month: 'long',
				year: 'numeric',
			})
		} catch {
			return iso
		}
	}

	const deliveryLabel = m => {
		switch (m) {
			case 'courier':
				return 'Курьер'
			case 'pickup':
				return 'Пункт выдачи'
			case 'post':
				return 'Почта'
			default:
				return m
		}
	}

	async function load() {
		els.loading.hidden = false
		els.empty.hidden = true
		els.list.hidden = true
		els.count.textContent = ''

		let orders = []
		try {
			const res = await fetch('/api/orders')
			if (res.status === 401) {
				window.location.href = '/auth?next=/orders'
				return
			}
			const data = await res.json()
			orders = Array.isArray(data.orders) ? data.orders : []
		} catch {
			orders = []
		}

		els.loading.hidden = true

		if (!orders.length) {
			els.empty.hidden = false
			return
		}

		els.count.textContent = orders.length
		els.list.hidden = false
		els.list.innerHTML = orders.map(cardHtml).join('')
	}

	function cardHtml(o) {
		const status = String(o.status || 'processing')
		const statusLabel = STATUS_LABELS[status] || status
		const itemsCount = Number(o.items_count || 0)
		const itemWord =
			itemsCount === 1 ? 'товар' : itemsCount < 5 ? 'товара' : 'товаров'

		return `
			<li>
				<article class="order-card" data-order="${escapeHtml(o.order_number)}">
					<div class="order-card__head">
						<span class="order-card__number">Заказ #${escapeHtml(o.order_number)}</span>
						<span class="order-card__status order-card__status--${status}">${statusLabel}</span>
					</div>
					<div class="order-card__meta">
						<span class="order-card__date">${formatDate(o.created_at)}</span>
						<span class="order-card__dot">·</span>
						<span class="order-card__items">${itemsCount} ${itemWord}</span>
						<span class="order-card__dot">·</span>
						<span class="order-card__delivery">${deliveryLabel(o.delivery_method)}</span>
					</div>
					<div class="order-card__bottom">
						<span class="order-card__total">${formatPrice(o.total)}</span>
					</div>
				</article>
			</li>
		`
	}

	load()
}
