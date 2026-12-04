import { formatPrice, escapeHtml } from './utils.js'

const page = document.querySelector('.admin-main')

// ========== ДАШБОРД ==========
if (page && window.location.pathname === '/admin') {
	async function loadDashboard() {
		try {
			const res = await fetch('/admin/api/dashboard')
			const { ok, data } = await res.json()
			if (!ok) return

			renderStats(data.stats)
			renderChart(data.chart)
			renderTopProducts(data.top_products)
			renderTopUsers(data.top_users)
			
			loadReports()
		} catch (e) {
			console.error('Failed to load dashboard', e)
		}
	}
	
	async function loadReports() {
		try {
			const res = await fetch('/admin/api/reports')
			const { ok, reports } = await res.json()
			if (!ok) return

			// 1. График: Топ категорий
			const catEl = document.querySelector('[data-report-sales-categories]')
			if (catEl && reports.sales_by_category.length) {
				const max = Math.max(...reports.sales_by_category.map(c => Number(c.revenue)))
				catEl.innerHTML = `<div class="chart-container">${reports.sales_by_category.map(c => {
					const h = Math.max((Number(c.revenue) / max) * 100, 5)
					return `
						<div class="chart-column">
							<div class="chart-bar-wrap" style="height: ${h}%;">
								<div class="chart-bar" style="background: var(--admin-accent); height: 100%;">
									<span class="chart-bar-value">${formatPrice(c.revenue)}</span>
								</div>
							</div>
							<span class="chart-label" title="${escapeHtml(c.category)}">${escapeHtml(c.category)}</span>
						</div>
					`
				}).join('')}</div>`
			}

			// 2. Список: Заказы по статусам
			const statusEl = document.querySelector('[data-report-orders-status]')
			const statusMap = { processing: 'В обработке', shipped: 'Отправлен', delivered: 'Доставлен', cancelled: 'Отменён' }
			if (statusEl && reports.orders_by_status.length) {
				statusEl.innerHTML = reports.orders_by_status.map(s => `
					<li class="admin-list__item">
						<span class="admin-list__item-title">${statusMap[s.status] || s.status}</span>
						<span class="admin-list__item-meta">${s.count} шт. (${formatPrice(s.total_value)})</span>
					</li>
				`).join('')
			}

			// 3. График: Средний чек
			const avgEl = document.querySelector('[data-report-avg-check]')
			if (avgEl && reports.avg_check_daily.length) {
				const maxAvg = Math.max(...reports.avg_check_daily.map(d => Number(d.avg_check)))
				avgEl.innerHTML = `<div class="chart-container">${reports.avg_check_daily.map(d => {
					const h = Math.max((Number(d.avg_check) / maxAvg) * 100, 5)
					const date = new Date(d.date).toLocaleDateString('ru-RU', { day: 'numeric', month: 'short' })
					return `
						<div class="chart-column">
							<div class="chart-bar-wrap" style="height: ${h}%;">
								<div class="chart-bar" style="background: var(--ym-success); height: 100%;">
									<span class="chart-bar-value">${formatPrice(d.avg_check)}</span>
								</div>
							</div>
							<span class="chart-label">${date}</span>
						</div>
					`
				}).join('')}</div>`
			}

			// 4. Список: Залежавшиеся товары
			const zeroEl = document.querySelector('[data-report-zero-sales]')
			if (zeroEl && reports.zero_sales.length) {
				zeroEl.innerHTML = reports.zero_sales.map(p => `
					<li class="admin-list__item">
						<span class="admin-list__item-title">${escapeHtml(p.title)}</span>
						<span class="admin-list__item-meta">${formatPrice(p.price)}</span>
					</li>
				`).join('')
			}
		} catch (e) {
			console.error('Ошибка загрузки отчётов', e)
		}
	}

	function renderStats(stats) {
		const container = document.querySelector('[data-dashboard-stats]')
		if (!container) return
		container.innerHTML = `
            <div class="admin-card stat-card">
                <span class="stat-label">Общая выручка</span>
                <span class="stat-value stat-value--accent">${formatPrice(stats.total_revenue)}</span>
            </div>
            <div class="admin-card stat-card">
                <span class="stat-label">Заказы</span>
                <span class="stat-value">${stats.total_orders}</span>
            </div>
            <div class="admin-card stat-card">
                <span class="stat-label">Пользователи</span>
                <span class="stat-value">${stats.total_users}</span>
            </div>
        `
	}

	function renderChart(chartData) {
		const container = document.querySelector('[data-dashboard-chart]')
		if (!container) return
		if (!chartData.length) {
			container.innerHTML = '<p style="color:var(--admin-text-muted)">Нет данных за период</p>'
			return
		}
		
		const max = Math.max(...chartData.map(d => Number(d.revenue)))
		
		const html = chartData.map(d => {
			const height = Math.max((Number(d.revenue) / max) * 100, 5)
			const date = new Date(d.date).toLocaleDateString('ru-RU', { day: 'numeric', month: 'short' })
			
			return `
				<div class="chart-column">
					<div class="chart-bar-wrap" style="height: ${height}%;">
						<div class="chart-bar" style="background: var(--admin-accent); height: 100%;">
							<span class="chart-bar-value">${formatPrice(d.revenue)}</span>
						</div>
					</div>
					<span class="chart-label">${date}</span>
				</div>
			`
		}).join('')
		
		container.innerHTML = `<div class="chart-grid">${html}</div>`
	}

	function renderTopProducts(products) {
		const container = document.querySelector('[data-dashboard-top-products]')
		if (!container) return
		if (!products.length) {
			container.innerHTML =
				'<li style="color:var(--admin-text-muted);font-size:14px">Нет данных</li>'
			return
		}
		container.innerHTML = products
			.map(
				p => `
            <li class="admin-list__item">
                <span class="admin-list__item-title">${escapeHtml(p.title)}</span>
                <span class="admin-list__item-meta">${p.total_sold} шт.</span>
            </li>
        `,
			)
			.join('')
	}

	function renderTopUsers(users) {
		const container = document.querySelector('[data-dashboard-top-users]')
		if (!container) return
		if (!users.length) {
			container.innerHTML =
				'<li style="color:var(--admin-text-muted);font-size:14px">Нет данных</li>'
			return
		}
		container.innerHTML = users
			.map(
				u => `
            <li class="admin-list__item">
                <span class="admin-list__item-title">@${escapeHtml(u.username)}</span>
                <span class="admin-list__item-meta">${formatPrice(u.total_spent)}</span>
            </li>
        `,
			)
			.join('')
	}

	loadDashboard()
}

// ТАБЛИЦА ТОВАРОВ
if (window.location.pathname === '/admin/products') {
	const tbody = document.getElementById('products-tbody')
	const searchInput = document.getElementById('search-products')
	const csrfToken = searchInput?.dataset.csrf

	async function loadProducts(q = '') {
		tbody.innerHTML =
			'<tr><td colspan="7" style="text-align:center;padding:40px">Загрузка...</td></tr>'
		try {
			const res = await fetch(`/admin/api/products?q=${encodeURIComponent(q)}`)
			const data = await res.json()

			if (!data.products || !data.products.length) {
				tbody.innerHTML =
					'<tr><td colspan="7" style="text-align:center;padding:40px">Товары не найдены</td></tr>'
				return
			}

			tbody.innerHTML = data.products
				.map(
					p => `
                <tr>
                    <td>#${p.id}</td>
                    <td style="font-family:monospace;color:var(--admin-text-muted)">${escapeHtml(p.osku_id)}</td>
                    <td style="font-weight:500">${escapeHtml(p.title)}</td>
                    <td>${escapeHtml(p.brand_name || '—')}</td>
                    <td style="font-weight:600">${formatPrice(p.price)}</td>
                    <td>
                        <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:${p.is_available ? 'var(--ym-success)' : 'var(--ym-danger)'}; margin-right:6px;"></span>
                        ${p.is_available ? 'Активен' : 'Скрыт'}
                    </td>
                    <td>
                        <div class="admin-table__actions">
                            <button class="admin-btn" onclick="window.location.href='/admin/products/${p.id}/edit'">✎</button>
                            <button class="admin-btn admin-btn--danger" onclick="deleteProduct(${p.id})">✕</button>
                        </div>
                    </td>
                </tr>
            `,
				)
				.join('')
		} catch (e) {
			tbody.innerHTML =
				'<tr><td colspan="7" style="text-align:center;padding:40px;color:red">Ошибка загрузки</td></tr>'
		}
	}

	let timeout
	searchInput?.addEventListener('input', e => {
		clearTimeout(timeout)
		timeout = setTimeout(() => loadProducts(e.target.value), 300)
	})

	window.deleteProduct = async id => {
		if (!confirm('Вы уверены, что хотите удалить этот товар?')) return
		try {
			const res = await fetch('/admin/api/products/delete', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-CSRF-Token': csrfToken,
				},
				body: JSON.stringify({ id }),
			})
			const data = await res.json()
			if (data.ok) loadProducts(searchInput.value)
			else alert(data.error)
		} catch (e) {
			alert('Ошибка сети')
		}
	}

	document.getElementById('btn-add-product')?.addEventListener('click', () => {
		window.location.href = '/admin/products/create'
	})

	loadProducts()
}

// ========== ФОРМА ТОВАРА ==========
if (
	(window.location.pathname.includes('/admin/products/') &&
		window.location.pathname.includes('/edit')) ||
	window.location.pathname === '/admin/products/create'
) {
	const form = document.getElementById('product-form')
	if (form) {
		const id = form.dataset.id
		const csrfToken = form.dataset.csrf
		const imagesContainer = document.getElementById('images-container')
		const addImageBtn = document.getElementById('add-image-btn')

		// --- ВКЛАДКИ ---
		const tabBtns = document.querySelectorAll('.tab-btn')
		const tabContents = document.querySelectorAll('.tab-content')
		tabBtns.forEach(btn => {
			btn.addEventListener('click', () => {
				tabBtns.forEach(b => b.classList.remove('is-active'))
				tabContents.forEach(c => (c.style.display = 'none'))
				btn.classList.add('is-active')
				document.querySelector(
					`[data-tab-content="${btn.dataset.tab}"]`,
				).style.display = 'block'
			})
		})

		// --- СПЕЦИФИКАЦИИ (SPECS) ---
		const specsContainer = document.getElementById('specs-container')
		const addSpecBtn = document.getElementById('add-spec-btn')
		const groupTemplate = document.getElementById('spec-group-template')
		const itemTemplate = document.getElementById('spec-item-template')

		function addSpecItem(container, label = '', value = '') {
			const clone = itemTemplate.content.cloneNode(true)
			const row = clone.querySelector('.spec-item-row')
			row.querySelector('.spec-label').value = label
			row.querySelector('.spec-value').value = value
			row
				.querySelector('.remove-spec-item')
				.addEventListener('click', () => row.remove())
			container.appendChild(row)
		}

		function addSpecGroup(groupName = '', items = []) {
			const clone = groupTemplate.content.cloneNode(true)
			const group = clone.querySelector('.spec-group')
			group.querySelector('.spec-group-name').value = groupName

			const itemsContainer = group.querySelector('.spec-items-container')
			if (items.length) {
				items.forEach(it => addSpecItem(itemsContainer, it[0], it[1]))
			} else {
				addSpecItem(itemsContainer)
			}

			group
				.querySelector('.remove-spec-group')
				.addEventListener('click', () => group.remove())
			group
				.querySelector('.add-spec-item')
				.addEventListener('click', () => addSpecItem(itemsContainer))

			specsContainer.appendChild(group)
		}

		if (addSpecBtn) addSpecBtn.addEventListener('click', () => addSpecGroup())

		// --- ЗАГРУЗКА ФАЙЛОВ ---
		const uploadInput = document.getElementById('image-upload-input')
		const triggerBtn = document.getElementById('trigger-upload-btn')
		const uploadStatus = document.getElementById('upload-status')

		if (triggerBtn && uploadInput) {
			triggerBtn.addEventListener('click', () => uploadInput.click())
			uploadInput.addEventListener('change', async e => {
				const files = Array.from(e.target.files)
				if (!files.length) return
				triggerBtn.disabled = true
				uploadStatus.textContent = 'Загрузка...'
				for (const file of files) {
					const formData = new FormData()
					formData.append('image', file)
					try {
						const res = await fetch('/admin/api/upload-image', {
							method: 'POST',
							headers: { 'X-CSRF-Token': csrfToken },
							body: formData,
						})
						const data = await res.json()
						if (data.ok) addImageInput(data.url)
						else alert(data.error)
					} catch {
						alert('Ошибка сети')
					}
				}
				uploadInput.value = ''
				triggerBtn.disabled = false
				uploadStatus.textContent = ''
			})
		}

		function addImageInput(url = '') {
			const div = document.createElement('div')
			div.style.display = 'flex'
			div.style.gap = '8px'
			div.innerHTML = `
                <input type="text" name="images[]" class="admin-input" style="flex:1;" value="${escapeHtml(url)}" placeholder="https://...">
                <button type="button" class="admin-btn admin-btn--danger" onclick="this.parentElement.remove()">✕</button>
            `
			imagesContainer.appendChild(div)
		}
		if (addImageBtn)
			addImageBtn.addEventListener('click', () => addImageInput())

		// --- ЗАГРУЗКА СПРАВОЧНИКОВ ---
		Promise.all([
			fetch('/admin/api/brands').then(r => r.json()),
			fetch('/admin/api/categories').then(r => r.json()),
		]).then(([brandsData, catsData]) => {
			if (brandsData.ok) {
				const select = form.querySelector('[name="brand_id"]')
				brandsData.brands.forEach(b => {
					select.innerHTML += `<option value="${b.id}">${escapeHtml(b.name)}</option>`
				})
			}
			if (catsData.ok) {
				const select = form.querySelector('[name="category_id"]')
				catsData.categories.forEach(c => {
					const prefix = '—'.repeat(c.level) + (c.level > 0 ? ' ' : '')
					const disabled = c.has_children ? 'disabled' : ''
					select.innerHTML += `<option value="${c.id}" ${disabled}>${prefix}${escapeHtml(c.name)}</option>`
				})
			}
		})

		// --- ЗАГРУЗКА ДАННЫХ (РЕДАКТИРОВАНИЕ) ---
		if (id) {
			fetch(`/admin/api/products/${id}`)
				.then(r => r.json())
				.then(data => {
					if (data.ok) {
						const p = data.product
						form.querySelector('[name="title"]').value = p.title || ''
						form.querySelector('[name="osku_id"]').value = p.osku_id || ''
						form.querySelector('[name="price"]').value = p.price || ''
						form.querySelector('[name="description"]').value =
							p.description || ''
						form.querySelector('[name="is_available"]').checked =
							p.is_available === 't' || p.is_available === true
						form.querySelector('[name="is_express"]').checked =
							p.is_express === 't' || p.is_express === true
						form.querySelector('[name="is_cross_border"]').checked =
							p.is_cross_border === 't' || p.is_cross_border === true
						form.querySelector('[name="color"]').value = p.color || ''
						form.querySelector('[name="material"]').value = p.material || ''
						form.querySelector('[name="warranty"]').value = p.warranty || ''
						form.querySelector('[name="attributes_json"]').value =
							JSON.stringify(p.attributes || {}, null, 2)

						setTimeout(() => {
							if (p.brand_id)
								form.querySelector('[name="brand_id"]').value = p.brand_id
							if (p.category_id)
								form.querySelector('[name="category_id"]').value = p.category_id
						}, 200)

						imagesContainer.innerHTML = ''
						if (p.images && p.images.length)
							p.images.forEach(url => addImageInput(url))
						else addImageInput()

						specsContainer.innerHTML = ''
						if (p.specs && p.specs.length) {
							const grouped = {}
							p.specs.forEach(s => {
								if (!grouped[s.group_name]) grouped[s.group_name] = []
								grouped[s.group_name].push([s.label, s.value])
							})
							Object.entries(grouped).forEach(([name, items]) =>
								addSpecGroup(name, items),
							)
						}
					}
				})
		} else {
			addImageInput()
		}

		// --- ОТПРАВКА ФОРМЫ ---
		form.addEventListener('submit', async e => {
			e.preventDefault()

			let attrs = {}
			try {
				const attrsRaw = form.querySelector('[name="attributes_json"]').value
				if (attrsRaw.trim()) attrs = JSON.parse(attrsRaw)
			} catch {
				alert('Ошибка в JSON атрибутах')
				return
			}

			const imageInputs = form.querySelectorAll('[name="images[]"]')
			const images = Array.from(imageInputs)
				.map(inp => inp.value.trim())
				.filter(Boolean)

			const specs = []
			document.querySelectorAll('.spec-group').forEach(g => {
				const groupName = g.querySelector('.spec-group-name').value.trim()
				if (!groupName) return
				const items = []
				g.querySelectorAll('.spec-item-row').forEach(row => {
					const label = row.querySelector('.spec-label').value.trim()
					const val = row.querySelector('.spec-value').value.trim()
					if (label && val) items.push([label, val])
				})
				if (items.length) specs.push({ group: groupName, items })
			})

			const payload = {
				title: form.querySelector('[name="title"]').value.trim(),
				osku_id: form.querySelector('[name="osku_id"]').value.trim(),
				price: form.querySelector('[name="price"]').value,
				description: form.querySelector('[name="description"]').value.trim(),
				is_available: form.querySelector('[name="is_available"]').checked,
				is_express: form.querySelector('[name="is_express"]').checked,
				is_cross_border: form.querySelector('[name="is_cross_border"]').checked,
				brand_id: form.querySelector('[name="brand_id"]').value || null,
				category_id: form.querySelector('[name="category_id"]').value || null,
				color: form.querySelector('[name="color"]').value.trim(),
				material: form.querySelector('[name="material"]').value.trim(),
				warranty: form.querySelector('[name="warranty"]').value.trim(),
				attributes: attrs,
				images: images,
				specs: specs,
			}

			const url = id
				? '/admin/api/products/update'
				: '/admin/api/products/create'
			if (id) payload.id = id

			try {
				const res = await fetch(url, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-CSRF-Token': csrfToken,
					},
					body: JSON.stringify(payload),
				})
				const data = await res.json()

				if (data.warning) {
					if (confirm('⚠️ ВНИМАНИЕ\n\n' + data.warning)) {
						payload.ignore_warning = true
						const retryRes = await fetch(url, {
							method: 'POST',
							headers: {
								'Content-Type': 'application/json',
								'X-CSRF-Token': csrfToken,
							},
							body: JSON.stringify(payload),
						})
						const retryData = await retryRes.json()
						if (retryData.ok) window.location.href = '/admin/products'
						else alert(retryData.error)
					}
				} else if (data.ok) {
					window.location.href = '/admin/products'
				} else {
					alert(data.error)
				}
			} catch {
				alert('Ошибка сети')
			}
		})
	}
}

// ПОЛЬЗОВАТЕЛИ
if (window.location.pathname === '/admin/users') {
    const tbody = document.getElementById('users-tbody')
    const csrfToken = document.querySelector('[data-csrf]')?.dataset.csrf

    async function loadUsers() {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:40px">Загрузка...</td></tr>'
        try {
            const res = await fetch('/admin/api/users')
            const data = await res.json()

            if (!data.users || !data.users.length) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:40px">Нет пользователей</td></tr>'
                return
            }

            tbody.innerHTML = data.users.map(u => {
                const isAdmin = u.role === 'admin'
                const roleBadge = isAdmin 
                    ? '<span style="background:var(--admin-accent);color:#000;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:700;">ADMIN</span>'
                    : '<span style="background:var(--admin-border);color:var(--admin-text);padding:4px 8px;border-radius:6px;font-size:11px;font-weight:600;">USER</span>'

                const avatar = `<div style="width:32px;height:32px;border-radius:50%;background:${isAdmin ? 'var(--admin-accent)' : '#3f3f46'};color:${isAdmin ? '#000' : '#fff'};display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;">${u.username.charAt(0).toUpperCase()}</div>`

                return `
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:12px;">
                                ${avatar}
                                <span style="font-weight:600;">${escapeHtml(u.username)}</span>
                            </div>
                        </td>
                        <td style="color:var(--admin-text-muted)">${escapeHtml(u.email)}</td>
                        <td>${roleBadge}</td>
                        <td style="font-weight:500">${u.orders_count}</td>
                        <td style="color:var(--admin-text-muted);font-size:13px">${new Date(u.created_at).toLocaleDateString('ru-RU')}</td>
                        <td>
                            ${window.__USER__ && window.__USER__.username === 'admin' ? `
                                <div class="admin-table__actions">
                                    <button class="admin-btn" onclick="toggleRole(${u.id}, '${u.role}')" title="Сменить роль">
                                        ${isAdmin ? 'Сделать User' : 'Сделать Admin'}
                                    </button>
                                    <button class="admin-btn admin-btn--danger" onclick="deleteUser(${u.id})" title="Удалить">✕</button>
                                </div>
                            ` : '<div style="text-align:right;color:var(--admin-text-muted);font-size:12px;">Нет прав</div>'}
                        </td>
                    </tr>
                `
            }).join('')
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:40px;color:red">Ошибка загрузки</td></tr>'
        }
    }

    // Смена роли
    window.toggleRole = async (id, currentRole) => {
        const newRole = currentRole === 'admin' ? 'user' : 'admin'
        if (!confirm(`Сменить роль на ${newRole.toUpperCase()}?`)) return
        try {
            const res = await fetch('/admin/api/users/role', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify({ id, role: newRole })
            })
            const data = await res.json()
            if (data.ok) loadUsers()
            else alert(data.error)
        } catch { alert('Ошибка сети') }
    }

    // Удаление
    window.deleteUser = async id => {
        if (!confirm('Удалить пользователя навсегда? Это действие нельзя отменить.')) return
        try {
            const res = await fetch('/admin/api/users/delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify({ id })
            })
            const data = await res.json()
            if (data.ok) loadUsers()
            else alert(data.error)
        } catch { alert('Ошибка сети') }
    }

    loadUsers()
}

// ЗАКАЗЫ
if (window.location.pathname === '/admin/orders') {
	const tbody = document.getElementById('orders-tbody')
	const csrfToken = document.querySelector('[data-csrf]')?.dataset.csrf

	const statusMap = {
		processing: 'В обработке',
		shipped: 'Отправлен',
		delivered: 'Доставлен',
		cancelled: 'Отменён',
	}

	const allowedTransitions = {
		processing: ['processing', 'shipped', 'cancelled'],
		shipped: ['shipped', 'delivered', 'cancelled'],
		delivered: ['delivered'],
		cancelled: ['cancelled'],
	}

	async function loadOrders() {
		tbody.innerHTML =
			'<tr><td colspan="6" style="text-align:center;padding:40px">Загрузка...</td></tr>'
		try {
			const res = await fetch('/admin/api/orders')
			const data = await res.json()

			if (!data.orders || !data.orders.length) {
				tbody.innerHTML =
					'<tr><td colspan="6" style="text-align:center;padding:40px">Заказов пока нет</td></tr>'
				return
			}

			tbody.innerHTML = data.orders
				.map(o => {
					const options = allowedTransitions[o.status]
						.map(
							val =>
								`<option value="${val}" ${o.status === val ? 'selected' : ''}>${statusMap[val]}</option>`,
						)
						.join('')

					const isFinal = o.status === 'delivered' || o.status === 'cancelled'
					const disabled = isFinal ? 'disabled' : ''

					return `
                    <tr>
                        <td><div style="font-weight:600;color:#fff;">#${escapeHtml(o.order_number)}</div></td>
                        <td>
                            <div style="font-weight:500;">${escapeHtml(o.username)}</div>
                            <div style="font-size:12px;color:var(--admin-text-muted);">${escapeHtml(o.email)}</div>
                        </td>
                        <td style="font-weight:600;">${formatPrice(o.total)}</td>
                        <td style="color:var(--admin-text-muted);font-size:13px;">
                            ${new Date(o.created_at).toLocaleDateString('ru-RU')}
                        </td>
                        <td>
                            <select class="admin-input" style="width:100%; height:36px; padding:0 8px; cursor:pointer; ${isFinal ? 'opacity:0.5;' : ''}"
                                onchange="changeOrderStatus(${o.id}, this.value)" ${disabled}>
                                ${options}
                            </select>
                        </td>
                        <td>
                            <button class="admin-btn" onclick="openOrderDetails(${o.id})">Детали</button>
                        </td>
                    </tr>
                `
				})
				.join('')
		} catch (e) {
			tbody.innerHTML =
				'<tr><td colspan="6" style="text-align:center;padding:40px;color:red">Ошибка загрузки</td></tr>'
		}
	}

	window.changeOrderStatus = async (id, newStatus) => {
		try {
			const res = await fetch('/admin/api/orders/status', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-CSRF-Token': csrfToken,
				},
				body: JSON.stringify({ id, status: newStatus }),
			})
			const data = await res.json()
			if (!data.ok) {
				alert(data.error)
				loadOrders() // Откат UI при ошибке
			}
		} catch {
			alert('Ошибка сети')
			loadOrders()
		}
	}

	// МОДАЛКА ДЕТАЛЕЙ С ТРЕКЕРОМ
	window.openOrderDetails = async id => {
		const modal = document.getElementById('order-modal')
		const content = document.getElementById('order-modal-content')
		const title = document.getElementById('order-modal-title')

		modal.style.display = 'flex'
		content.innerHTML =
			'<div style="padding:40px;text-align:center">Загрузка...</div>'

		try {
			const res = await fetch(`/admin/api/orders/details?id=${id}`)
			const data = await res.json()

			if (!data.ok) {
				content.innerHTML = `<div style="padding:20px;color:red">${data.error}</div>`
				return
			}

			const o = data.order
			title.textContent = `Заказ #${o.order_number}`

			// 1. Список товаров
			const itemsHtml = o.items
				.map(
					item => `
                <div style="display:flex; gap:12px; padding:12px 0; border-bottom:1px solid var(--admin-border);">
                    ${item.image ? `<img src="${escapeHtml(item.image)}" style="width:48px;height:48px;border-radius:6px;object-fit:contain;background:#fff;">` : '<div style="width:48px;height:48px;border-radius:6px;background:var(--admin-border);"></div>'}
                    <div style="flex:1;">
                        <div style="font-size:14px;font-weight:500;">${escapeHtml(item.title)}</div>
                        <div style="font-size:12px;color:var(--admin-text-muted);">${item.qty} шт. × ${formatPrice(item.price)}</div>
                    </div>
                    <div style="font-weight:600;">${formatPrice(item.price * item.qty)}</div>
                </div>
            `,
				)
				.join('')

			// 2. Трекер (Зависит от статуса)
			const icons = {
				box: document.querySelector('[data-icon="box"]')?.innerHTML || '',
				truck: document.querySelector('[data-icon="truck"]')?.innerHTML || '',
				check: document.querySelector('[data-icon="check"]')?.innerHTML || '',
			}

			const steps = [
				{ key: 'processing', label: 'Оформлен', icon: icons.box },
				{ key: 'shipped', label: 'В пути', icon: icons.truck },
				{ key: 'delivered', label: 'Доставлен', icon: icons.check },
			]

			let activeStepIndex = 0
			if (o.status === 'shipped') activeStepIndex = 1
			if (o.status === 'delivered') activeStepIndex = 2
			if (o.status === 'cancelled') activeStepIndex = -1

			const isDelivered = o.status === 'delivered'
			const isCancelled = o.status === 'cancelled'

			// 3. Сборка Карты (HTML-структура, которую заполнит JS)
			const mapHtml = isCancelled
				? ''
				: `
				<svg class="delivery-map" id="dm-svg" viewBox="0 0 500 180" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Маршрут доставки">
					<defs>
						<pattern id="dm-blocks" x="11" y="13" width="100" height="60" patternUnits="userSpaceOnUse">
							<rect x="0"  y="0"  width="40" height="20" rx="2" fill="var(--map-block-a)"/>
							<rect x="50" y="0"  width="40" height="20" rx="2" fill="var(--map-block-b)"/>
							<rect x="0"  y="30" width="40" height="20" rx="2" fill="var(--map-block-b)"/>
							<rect x="50" y="30" width="40" height="20" rx="2" fill="var(--map-block-a)"/>
						</pattern>
						<radialGradient id="dm-vignette" cx="50%" cy="50%" r="75%">
							<stop offset="55%" stop-color="var(--admin-bg)" stop-opacity="0"/>
							<stop offset="100%" stop-color="var(--admin-bg)" stop-opacity=".85"/>
						</radialGradient>
						<path id="route" d="M60 128 H140 Q156 128 156 112 V84 Q156 68 172 68 H290 Q306 68 306 84 V104 Q306 120 322 120 H390 Q406 120 406 104 V54 Q406 38 422 38 H450"/>
						<filter id="dm-glow" filterUnits="userSpaceOnUse" x="0" y="0" width="500" height="180">
							<feGaussianBlur stdDeviation="3.5"/>
						</filter>
					</defs>

					<rect width="500" height="180" fill="var(--admin-bg)"/>
					<rect width="500" height="180" fill="url(#dm-blocks)"/>
					<g stroke="var(--admin-border)" stroke-width="1" opacity=".55" fill="none"><path d="M0 98 H500"/><path d="M356 0 V180"/></g>
					<g id="dm-park"></g>
					<path d="M-10 176 C80 154 170 172 260 158 S420 154 510 172" fill="none" stroke="var(--map-water)" stroke-width="16" stroke-linecap="round"/>
					<path d="M-10 176 C80 154 170 172 260 158 S420 154 510 172" fill="none" stroke="#0e1d2e" stroke-width="1" opacity=".8" transform="translate(0 -8)"/>
					<rect width="500" height="180" fill="url(#dm-vignette)" pointer-events="none"/>

					<g fill="none" stroke-linecap="round" stroke-linejoin="round">
						<use href="#route" stroke="var(--admin-accent)" stroke-width="8" opacity=".45" filter="url(#dm-glow)"/>
						<use href="#route" stroke="var(--admin-bg)" stroke-width="9"/>
						<use href="#route" stroke="var(--admin-accent)" stroke-width="5.5"/>
						<use href="#route" stroke="var(--admin-bg)" stroke-width="1" stroke-dasharray="3 5" opacity=".55"/>
					</g>

					<g id="dm-start" transform="translate(60 128)">
						<circle r="13" fill="var(--admin-card)" stroke="var(--admin-accent)" stroke-width="1.5"/>
						<g fill="none" stroke="var(--admin-accent)" stroke-width="1.3" stroke-linejoin="round" stroke-linecap="round">
							<path d="M0 -6 L6 -3 V3.5 L0 6.5 L-6 3.5 V-3 Z"/><path d="M-6 -3 L0 0 L6 -3 M0 0 V6.5"/>
						</g>
						<circle cx="10" cy="-10" r="3.5" fill="var(--ym-success)" stroke="var(--admin-card)" stroke-width="1.5"/>
						<text y="26" text-anchor="middle">Склад</text>
					</g>

					<g id="dm-end" transform="translate(450 38)">
						<ellipse class="dm-pulse" rx="7" ry="3" fill="var(--admin-accent)" opacity=".5"/>
						<path d="M0 0 C-3 -5 -9 -9 -9 -15 A9 9 0 0 1 9 -15 C9 -9 3 -5 0 0 Z" fill="var(--admin-accent)" stroke="var(--admin-bg)" stroke-width="1.5" stroke-linejoin="round"/>
						<circle cy="-15" r="3.4" fill="var(--admin-bg)"/>
						<text y="14" text-anchor="middle">Клиент</text>
					</g>

					<g class="dm-truck ${isDelivered ? 'dm-truck--stopped' : ''} ${isCancelled ? 'dm-truck--cancelled' : ''}" id="dm-truck">
						<rect x="-12" y="-5.5" width="26" height="11" rx="3" fill="var(--admin-bg)" opacity=".5" transform="translate(0 1.5)"/>
						<rect x="-11" y="-4.5" width="14" height="9" rx="1.5" fill="#fafafa" stroke="var(--admin-bg)" stroke-width="1"/>
						<path d="M4 -4.5 H9 Q12 -4.5 12 -2 V2 Q12 4.5 9 4.5 H4 Z" fill="var(--admin-card)" stroke="var(--admin-bg)" stroke-width="1"/>
						<path d="M8 -3 H10.2 Q11 -3 11 -2 V2 Q11 3 10.2 3 H8 Z" fill="var(--admin-text-muted)"/>
					</g>
				</svg>
			`

			const trackerHtml = `
                <div style="margin: 24px 0; padding: 20px; background: var(--admin-bg); border-radius: 12px;">
                    <h3 style="font-size:14px; color:var(--admin-text-muted); margin-bottom:20px;">Статус доставки</h3>
                    ${
											isCancelled
												? '<div style="color:#ff3b30; font-weight:600; display:flex; align-items:center; gap:8px;"><span>❌</span> Заказ отменен</div>'
												: `
                        <div style="display:flex; align-items:center; justify-content:space-between; position:relative;">
                            <div style="position:absolute; top:16px; left:10%; right:10%; height:2px; background:var(--admin-border); z-index:1;"></div>
                            <div style="position:absolute; top:16px; left:10%; height:2px; background:var(--admin-accent); z-index:1; width:${(activeStepIndex / (steps.length - 1)) * 80}%; transition:width 0.3s;"></div>
                            
                            ${steps
															.map((step, idx) => {
																const isActive = idx <= activeStepIndex
																const isCurrent = idx === activeStepIndex
																return `
                                    <div style="display:flex; flex-direction:column; align-items:center; gap:8px; z-index:2; width:60px;">
                                        <div style="width:32px; height:32px; border-radius:50%; background:${isActive ? 'var(--admin-accent)' : 'var(--admin-border)'}; color:${isActive ? '#000' : 'var(--admin-text-muted)'}; display:flex; align-items:center; justify-content:center; font-size:14px; transition:all 0.3s;">
                                            ${step.icon}
                                        </div>
                                        <span style="font-size:12px; font-weight:${isCurrent ? '700' : '500'}; color:${isActive ? '#fff' : 'var(--admin-text-muted)'};">${step.label}</span>
                                    </div>
                                `
															})
															.join('')}
                        </div>
                        `
										}
                </div>
            `

			content.innerHTML = `
                <div style="padding: 0 24px 24px;">
                    ${mapHtml}
                    ${trackerHtml}
                    
                    <h3 style="font-size:14px; color:var(--admin-text-muted); margin-bottom:12px;">Товары (${o.items.length})</h3>
                    <div style="margin-bottom: 24px;">${itemsHtml}</div>
                    
                    <h3 style="font-size:14px; color:var(--admin-text-muted); margin-bottom:12px;">Доставка</h3>
                    <div style="font-size:14px; margin-bottom:24px;">
                        <div>Способ: <b>${o.delivery_method}</b></div>
                        <div>Телефон: <b>${escapeHtml(o.phone || 'Не указан')}</b></div>
                        <div>Адрес: <b>${escapeHtml(o.address || 'Не указан')}</b></div>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; padding-top:16px; border-top:1px solid var(--admin-border);">
                        <span style="color:var(--admin-text-muted);">Итого:</span>
                        <span style="font-size:20px; font-weight:800; color:var(--admin-accent);">${formatPrice(o.total)}</span>
                    </div>
                </div>
            `

			// 4. Инициализация Генератора маршрутов (если карта есть)
			if (!isCancelled) {
				setTimeout(() => {
					const svgEl = document.getElementById('dm-svg')
					if (!svgEl) return

					const XS = [],
						YS = [8, 38, 68, 98, 128]
					for (let x = 6; x <= 456; x += 50) XS.push(x)
					const ROW = [38, 68, 98, 128]
					const R = 16
					const rnd = a => a[Math.floor(Math.random() * a.length)]
					const q = id => svgEl.querySelector(id)

					function makePoints() {
						const sx = rnd([56, 106]),
							ex = rnd([406, 456])
						const sy = rnd(ROW),
							ey = rnd(ROW)
						const mid = XS.filter(x => x > sx && x < ex)
						const k = 3 + Math.floor(Math.random() * 3)
						const cols = mid
							.sort(() => Math.random() - 0.5)
							.slice(0, Math.min(k, mid.length))
							.sort((a, b) => a - b)
						const pts = [[sx, sy]]
						let row = sy
						cols.forEach(c => {
							pts.push([c, row])
							let next
							do {
								next = rnd(ROW)
							} while (next === row)
							pts.push([c, next])
							row = next
						})
						pts.push([ex, row])
						pts.push([ex, ey])
						const clean = pts.filter(
							(p, i) =>
								i === 0 || p[0] !== pts[i - 1][0] || p[1] !== pts[i - 1][1],
						)
						return clean.filter((p, i, a) => {
							if (i === 0 || i === a.length - 1) return true
							const [a0, b0] = [a[i - 1], a[i + 1]]
							return !(
								(a0[0] === p[0] && p[0] === b0[0]) ||
								(a0[1] === p[1] && p[1] === b0[1])
							)
						})
					}

					function toPath(pts) {
						const dist = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1])
						const toward = (a, b, d) => {
							const l = dist(a, b)
							return [
								a[0] + ((b[0] - a[0]) * d) / l,
								a[1] + ((b[1] - a[1]) * d) / l,
							]
						}
						let d = `M${pts[0][0]} ${pts[0][1]}`
						for (let i = 1; i < pts.length - 1; i++) {
							const r = Math.min(
								R,
								dist(pts[i - 1], pts[i]) / 2,
								dist(pts[i], pts[i + 1]) / 2,
							)
							const a = toward(pts[i], pts[i - 1], r),
								b = toward(pts[i], pts[i + 1], r)
							d += ` L${a[0]} ${a[1]} Q${pts[i][0]} ${pts[i][1]} ${b[0]} ${b[1]}`
						}
						const last = pts[pts.length - 1]
						return d + ` L${last[0]} ${last[1]}`
					}

					function makePark(pts) {
						const hits = r =>
							pts.slice(1).some((p, i) => {
								const q = pts[i],
									x1 = Math.min(p[0], q[0]),
									x2 = Math.max(p[0], q[0]),
									y1 = Math.min(p[1], q[1]),
									y2 = Math.max(p[1], q[1])
								return x2 > r.x && x1 < r.x + r.w && y2 > r.y && y1 < r.y + r.h
							})
						for (let t = 0; t < 40; t++) {
							const i = Math.floor(Math.random() * (XS.length - 2)),
								j = Math.floor(Math.random() * (YS.length - 1))
							const w = 50 * (1 + Math.floor(Math.random() * 3)),
								h = 30 * (1 + Math.floor(Math.random() * 2))
							const x = XS[i] + 5,
								y = YS[j] + 5
							if (y + h > 150 || x + w > 495) continue
							const r = { x, y, w: w - 10, h: h - 10 }
							if (!hits(r)) return r
						}
						return null
					}

					function drawPark(r) {
						const g = q('#dm-park')
						if (!r) {
							g.innerHTML = ''
							return
						}
						const trees = Array.from(
							{ length: Math.max(3, Math.round((r.w * r.h) / 450)) },
							() =>
								`<circle cx="${(r.x + 8 + Math.random() * (r.w - 16)).toFixed(1)}" cy="${(r.y + 8 + Math.random() * (r.h - 16)).toFixed(1)}" r="${(2.5 + Math.random() * 1.8).toFixed(1)}"/>`,
						).join('')
						g.innerHTML =
							`<rect x="${r.x}" y="${r.y}" width="${r.w}" height="${r.h}" rx="6" fill="var(--map-park)" stroke="#12251b"/>` +
							`<path d="M${r.x + 8} ${r.y + r.h - 8} Q${r.x + r.w / 2} ${r.y + r.h / 2 - 12} ${r.x + r.w - 8} ${r.y + 8}" fill="none" stroke="#12251b" stroke-width="2" stroke-linecap="round"/>` +
							`<g fill="#0f2218">${trees}</g>`
					}

					function generate() {
						const pts = makePoints(),
							d = toPath(pts)
						q('#route').setAttribute('d', d)
						drawPark(makePark(pts))
						const a = pts[0],
							b = pts[pts.length - 1]
						q('#dm-start').setAttribute(
							'transform',
							`translate(${a[0]} ${a[1]})`,
						)
						q('#dm-end').setAttribute('transform', `translate(${b[0]} ${b[1]})`)

						const truck = q('#dm-truck')
						truck.style.animation = 'none'
						truck.style.offsetPath = `path("${d}")`
						void truck.getBoundingClientRect()
						truck.style.animation = ''
						const len = q('#route').getTotalLength()
						truck.style.animationDuration =
							Math.min(14, Math.max(7, len / 40)) + 's'
					}

					generate()
				}, 50)
			}
		} catch (e) {
			content.innerHTML = `<div style="padding:20px;color:red">Ошибка сети</div>`
		}
	}

	loadOrders()
}