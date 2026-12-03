import { store } from './store.js'
import { formatPrice, escapeHtml } from './utils.js'

const page = document.querySelector('[data-profile-page]')
if (page) {
	const avatarImg = page.querySelector('[data-avatar-img]')
	const avatarPlaceholder = page.querySelector('[data-avatar-placeholder]')
	const avatarPick = page.querySelector('[data-avatar-pick]')
	const avatarInput = page.querySelector('[data-avatar-input]')
	const avatarRemove = page.querySelector('[data-avatar-remove]')
	const logoutBtn = page.querySelector('[data-logout]')
	const favGrid = page.querySelector('[data-fav-grid]')
	const favEmpty = page.querySelector('[data-fav-empty]')
	const favCount = page.querySelector('[data-fav-count]')
	const favTitleCount = page.querySelector('[data-fav-title-count]')
	const orderCount = page.querySelector('[data-order-count]')
	const panels = page.querySelectorAll('[data-panel]')
	const statBtns = page.querySelectorAll('[data-tab]')

	/* — Tabs — */
	const switchTab = name => {
		panels.forEach(p => {
			p.hidden = p.dataset.panel !== name
		})
		statBtns.forEach(b =>
			b.classList.toggle('is-active', b.dataset.tab === name),
		)
	}

	statBtns.forEach(btn => {
		btn.addEventListener('click', () => switchTab(btn.dataset.tab))
	})
	switchTab('overview')

	/* — Avatar — */
	const resizeToDataUrl = file =>
		new Promise((resolve, reject) => {
			const reader = new FileReader()
			reader.onerror = () => reject(new Error('read fail'))
			reader.onload = () => {
				const img = new Image()
				img.onerror = () => reject(new Error('not image'))
				img.onload = () => {
					const MAX = 240
					const scale = Math.min(1, MAX / Math.max(img.width, img.height))
					const w = Math.round(img.width * scale)
					const h = Math.round(img.height * scale)
					const canvas = document.createElement('canvas')
					canvas.width = w
					canvas.height = h
					const ctx = canvas.getContext('2d')
					if (!ctx) return reject(new Error('no canvas'))
					ctx.drawImage(img, 0, 0, w, h)
					resolve(canvas.toDataURL('image/jpeg', 0.85))
				}
				img.src = reader.result
			}
			reader.readAsDataURL(file)
		})

	avatarPick?.addEventListener('click', () => avatarInput?.click())

	avatarInput?.addEventListener('change', async e => {
		const file = e.target.files?.[0]
		e.target.value = ''
		if (!file) return
		try {
			const dataUrl = await resizeToDataUrl(file)
			const res = await fetch('/api/auth/avatar', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ dataUrl }),
			})
			const data = await res.json()
			if (data.ok) {
				if (avatarImg) {
					avatarImg.src = data.avatarUrl + '?t=' + Date.now()
					avatarImg.hidden = false
				}
				if (avatarPlaceholder) avatarPlaceholder.hidden = true
				if (avatarRemove) avatarRemove.hidden = false

				const headerAvatar = document.querySelector('.user-btn__avatar')
				if (headerAvatar) headerAvatar.src = data.avatarUrl + '?t=' + Date.now()
			} else {
				alert(data.error || 'Ошибка загрузки')
			}
		} catch (err) {
			alert('Не удалось загрузить изображение')
		}
	})

	avatarRemove?.addEventListener('click', async () => {
		const res = await fetch('/api/auth/avatar/remove', { method: 'POST' })
		const data = await res.json()
		if (data.ok) {
			if (avatarImg) {
				avatarImg.hidden = true
				avatarImg.removeAttribute('src')
			}
			if (avatarPlaceholder) avatarPlaceholder.hidden = false
			if (avatarRemove) avatarRemove.hidden = true
			const headerAvatar = document.querySelector('.user-btn__avatar')
			const headerInitial = document.querySelector('.user-btn__initial')
			if (headerAvatar && headerInitial) {
				headerAvatar.replaceWith(headerInitial)
				headerInitial.hidden = false
			}
		}
	})

	/* — Logout — */
	logoutBtn?.addEventListener('click', async () => {
		await fetch('/api/auth/logout', { method: 'POST' })
		try {
			localStorage.removeItem('ym_cart')
		} catch {}
		window.location.href = '/'
	})

	/* — Favorites — */
	async function loadFavorites() {
		await store.syncFavorites()
		const ids = store.getFavorites()
		favCount.textContent = ids.length
		favTitleCount.textContent = ids.length

		if (!ids.length) {
			favGrid.innerHTML = ''
			favEmpty.hidden = false
			return
		}

		favEmpty.hidden = true
		try {
			const res = await fetch('/api/products/by-osku', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ ids }),
			})
			const items = await res.json()
			renderFavorites(items)
		} catch {
			favGrid.innerHTML = ''
		}
	}

	function renderFavorites(items) {
		if (!items.length) {
			favGrid.innerHTML = ''
			favEmpty.hidden = false
			return
		}
		favEmpty.hidden = true
		favGrid.innerHTML = items
			.map(p => {
				const img = p.images[0]?.url || ''
				return `
                <li class="profile-fav-card">
                    <a href="/product/${encodeURIComponent(p.osku_id)}">
                        <div class="profile-fav-image">
                            ${img ? `<img src="${escapeHtml(img)}" alt="" loading="lazy">` : ''}
                        </div>
                        <p class="profile-fav-title">${escapeHtml(p.title)}</p>
                        <p class="profile-fav-price">${formatPrice(p.price)}</p>
                    </a>
                </li>
            `
			})
			.join('')
	}

	loadFavorites()
	document.addEventListener('favorites:updated', loadFavorites)

	/* — Orders preview — */
	const ordersPreview = page.querySelector('[data-orders-preview]')

	async function loadOrdersPreview() {
		if (!ordersPreview) return
		try {
			const res = await fetch('/api/orders')
			if (!res.ok) {
				ordersPreview.innerHTML = ''
				if (orderCount) orderCount.textContent = 0
				return
			}
			const data = await res.json()
			const allOrders = data.orders || []
			if (orderCount) orderCount.textContent = allOrders.length
			const orders = allOrders.slice(0, 3)
			if (!orders.length) {
				ordersPreview.innerHTML = `
					<div class="profile-empty">
						${iconPackage()}
						<p>У вас пока нет заказов</p>
						<span>Ваши заказы появятся здесь после оформления</span>
					</div>`
				return
			}
			ordersPreview.innerHTML = `
				<ul class="profile-orders-preview__list">
					${orders
						.map(
							o => `
						<li class="profile-orders-preview__item">
							<div class="profile-orders-preview__head">
								<span class="profile-orders-preview__num">#${escapeHtml(o.order_number)}</span>
								<span class="profile-orders-preview__status profile-orders-preview__status--${escapeHtml(o.status)}">${statusLabel(o.status)}</span>
							</div>
							<div class="profile-orders-preview__meta">
								<span>${formatDate(o.created_at)}</span>
								<span class="order-card__dot">·</span>
								<span>${formatPrice(o.total)}</span>
							</div>
						</li>
					`,
						)
						.join('')}
				</ul>`
		} catch {
			ordersPreview.innerHTML = ''
		}
	}

	function statusLabel(s) {
		return (
			{
				processing: 'В обработке',
				shipped: 'Отправлен',
				delivered: 'Доставлен',
				cancelled: 'Отменён',
			}[s] || s
		)
	}
	function formatDate(iso) {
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
	function iconPackage() {
		return '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8l8-4 8 4v8l-8 4-8-4V8z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M4 8l8 4 8-4M12 12v8" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>'
	}

	loadOrdersPreview()
	document.addEventListener('cart:updated', loadOrdersPreview)
}
