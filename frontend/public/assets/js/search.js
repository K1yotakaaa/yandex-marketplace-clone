import { store } from './store.js'

const page = document.querySelector('[data-search-page]')
if (page) {
	const els = {
		sidebar: page.querySelector('[data-filter-sidebar]'),
		results: page.querySelector('[data-search-results]'),
		empty: page.querySelector('[data-search-empty]'),
		count: page.querySelector('[data-search-count]'),
		title: page.querySelector('[data-search-title]'),
		pagination: page.querySelector('[data-search-pagination]'),
		sortToggle: page.querySelector('[data-sort-toggle]'),
		sortMenu: page.querySelector('[data-sort-menu]'),
		sortLabel: page.querySelector('[data-sort-label]'),
	}

	let state = readStateFromURL()
	let abortCtrl = null

	function readStateFromURL() {
		const p = new URLSearchParams(location.search)
		const getArr = k => p.getAll(k + '[]')
		const attrs = {}
		for (const [key, val] of p.entries()) {
			const m = key.match(/^attributes\[([^\]]+)\]\[\]$/)
			if (m) {
				;(attrs[m[1]] = attrs[m[1]] || []).push(val)
			}
		}
		return {
			q: p.get('q') || '',
			min_price: p.get('min_price') || '',
			max_price: p.get('max_price') || '',
			brands: getArr('brands'),
			colors: getArr('colors'),
			materials: getArr('materials'),
			min_rating: p.get('min_rating') || '',
			badges: getArr('badges'),
			services: getArr('services'),
			cross_border: p.get('cross_border') === '1',
			delivery: getArr('delivery'),
			attributes: attrs,
			sort: p.get('sort') || 'popular',
			page: parseInt(p.get('page') || '1', 10) || 1,
		}
	}

	function buildParams() {
		const p = new URLSearchParams()
		if (state.q) p.append('q', state.q)
		if (state.min_price) p.append('min_price', state.min_price)
		if (state.max_price) p.append('max_price', state.max_price)
		state.brands.forEach(b => p.append('brands[]', b))
		state.colors.forEach(c => p.append('colors[]', c))
		state.materials.forEach(m => p.append('materials[]', m))
		if (state.min_rating) p.append('min_rating', state.min_rating)
		state.badges.forEach(b => p.append('badges[]', b))
		state.services.forEach(s => p.append('services[]', s))
		if (state.cross_border) p.append('cross_border', '1')
		state.delivery.forEach(d => p.append('delivery[]', d))
		for (const [key, vals] of Object.entries(state.attributes)) {
			vals.forEach(v => p.append(`attributes[${key}][]`, v))
		}
		p.append('sort', state.sort)
		p.append('page', String(state.page))
		return p
	}

	async function refresh() {
		if (abortCtrl) abortCtrl.abort()
		abortCtrl = new AbortController()

		const params = buildParams()
		history.pushState(null, '', '/search?' + params.toString())

		try {
			const res = await fetch('/api/search/results?' + params.toString(), {
				signal: abortCtrl.signal,
			})
			const data = await res.json()

			els.results.innerHTML = data.html
			els.results.hidden = data.total === 0
			els.empty.hidden = data.total !== 0
			els.count.textContent = data.total
			els.title.textContent = state.q || 'Все товары'

			renderPagination(data.page, data.total_pages)
			syncChips()
			toggleResetButton()
			syncRowActions()
		} catch (e) {
			if (e.name !== 'AbortError') console.error(e)
		}
	}

	function renderPagination(current, total) {
		if (!els.pagination) return
		if (total <= 1) {
			els.pagination.hidden = true
			els.pagination.innerHTML = ''
			return
		}
		els.pagination.hidden = false
		let html = ''
		for (let i = 1; i <= total; i++) {
			html += `<button type="button" class="search-page__page${i === current ? ' is-active' : ''}" data-page="${i}">${i}</button>`
		}
		els.pagination.innerHTML = html
	}

	function syncChips() {
		els.sidebar.querySelectorAll('[data-filter]').forEach(chip => {
			const key = chip.dataset.filter
			const val = chip.dataset.value
			let active = false
			if (key === 'brands') active = state.brands.includes(val)
			else if (key === 'colors') active = state.colors.includes(val)
			else if (key === 'materials') active = state.materials.includes(val)
			else if (key === 'badges') active = state.badges.includes(val)
			else if (key === 'services') active = state.services.includes(val)
			else if (key === 'delivery') active = state.delivery.includes(val)
			else if (key === 'min_rating') active = state.min_rating === val
			else if (key === 'cross_border') active = state.cross_border
			else if (key === 'attributes') {
				const ak = chip.dataset.key
				active = (state.attributes[ak] || []).includes(val)
			}
			chip.classList.toggle('is-active', active)
		})
	}

	function toggleResetButton() {
		const hasActive =
			state.min_price !== '' ||
			state.max_price !== '' ||
			state.brands.length ||
			state.colors.length ||
			state.materials.length ||
			state.min_rating !== '' ||
			state.badges.length ||
			state.services.length ||
			state.cross_border ||
			state.delivery.length ||
			Object.values(state.attributes).some(v => v.length)

		let btn = els.sidebar.querySelector('[data-filter-reset]')
		if (hasActive && !btn) {
			btn = document.createElement('button')
			btn.type = 'button'
			btn.className = 'filter-sidebar__reset'
			btn.dataset.filterReset = ''
			btn.textContent = 'Сбросить фильтры'
			els.sidebar.appendChild(btn)
		} else if (!hasActive && btn) {
			btn.remove()
		}
	}

	function syncRowActions() {
		els.results.querySelectorAll('[data-result-osku]').forEach(row => {
			const osku = row.dataset.resultOsku
			const fav = store.isFavorite(osku)
			const inCart = store.isInCart(osku)
			const favBtn = row.querySelector('[data-action="fav"]')
			const cartBtn = row.querySelector('[data-action="cart"]')
			if (favBtn) {
				favBtn.classList.toggle('is-active', fav)
				favBtn.setAttribute('aria-pressed', fav ? 'true' : 'false')
			}
			if (cartBtn) cartBtn.classList.toggle('is-in-cart', inCart)
		})
	}


	els.sidebar?.addEventListener('click', e => {
		const reset = e.target.closest('[data-filter-reset]')
		if (reset) {
			Object.assign(state, {
				min_price: '',
				max_price: '',
				brands: [],
				colors: [],
				materials: [],
				min_rating: '',
				badges: [],
				services: [],
				cross_border: false,
				delivery: [],
				attributes: {},
				page: 1,
			})
			els.sidebar.querySelectorAll('[data-price]').forEach(i => (i.value = ''))
			refresh()
			return
		}
		const chip = e.target.closest('[data-filter]')
		if (!chip) return
		const key = chip.dataset.filter
		const val = chip.dataset.value

		if (
			key === 'brands' ||
			key === 'colors' ||
			key === 'materials' ||
			key === 'badges' ||
			key === 'services' ||
			key === 'delivery'
		) {
			const arr = state[key]
			const i = arr.indexOf(val)
			if (i >= 0) arr.splice(i, 1)
			else arr.push(val)
		} else if (key === 'attributes') {
			const ak = chip.dataset.key
			state.attributes[ak] = state.attributes[ak] || []
			const arr = state.attributes[ak]
			const i = arr.indexOf(val)
			if (i >= 0) arr.splice(i, 1)
			else arr.push(val)
			if (!arr.length) delete state.attributes[ak]
		} else if (key === 'min_rating') {
			state.min_rating = state.min_rating === val ? '' : val
		} else if (key === 'cross_border') {
			state.cross_border = !state.cross_border
		}
		state.page = 1
		refresh()
	})

	let priceTimer
	els.sidebar?.querySelectorAll('[data-price]').forEach(inp => {
		inp.addEventListener('input', () => {
			clearTimeout(priceTimer)
			priceTimer = setTimeout(() => {
				state[inp.dataset.price] = inp.value.trim()
				state.page = 1
				refresh()
			}, 400)
		})
	})

	els.sortToggle?.addEventListener('click', () => {
		els.sortMenu.hidden = !els.sortMenu.hidden
	})
	document.addEventListener('click', e => {
		if (!e.target.closest('.search-page__sort')) els.sortMenu.hidden = true
	})
	els.sortMenu?.addEventListener('click', e => {
		const btn = e.target.closest('[data-sort-value]')
		if (!btn) return
		state.sort = btn.dataset.sortValue
		state.page = 1
		els.sortLabel.textContent = btn.textContent.trim()
		els.sortMenu.hidden = true
		refresh()
	})

	page.addEventListener('click', e => {
		const pg = e.target.closest('[data-page]')
		if (!pg) return
		state.page = parseInt(pg.dataset.page, 10)
		refresh()
		window.scrollTo({ top: 0, behavior: 'smooth' })
	})

  els.results?.addEventListener('click', async e => {
		const row = e.target.closest('[data-result-osku]')
		if (!row) return
		const osku = row.dataset.resultOsku

		if (e.target.closest('[data-action="fav"]')) {
			e.preventDefault()
			e.stopPropagation()
			store.toggleFavorite(osku)
			syncRowActions()
			return
		}
		if (e.target.closest('[data-action="cart"]')) {
			e.preventDefault()
			e.stopPropagation()
			if (store.isInCart(osku)) {
				window.location.href = '/cart'
			} else {
				const ok = await store.addToCart(osku)
				if (ok) syncRowActions()
			}
			return
		}
		if (e.target.closest('a') || e.target.closest('button')) return
		window.location.href = '/product/' + encodeURIComponent(osku)
	})

	store.syncCart().then(syncRowActions)
	document.addEventListener('cart:updated', syncRowActions)
	document.addEventListener('favorites:updated', syncRowActions)

	window.addEventListener('popstate', () => {
		state = readStateFromURL()
		els.sidebar.querySelectorAll('[data-price]').forEach(i => {
			i.value = state[i.dataset.price] || ''
		})
		refresh()
	})
}
