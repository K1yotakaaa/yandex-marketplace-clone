import { api } from './api.js'
import { formatPrice, debounce } from './utils.js'
import { store } from './store.js'

const q = (s, r = document) => r.querySelector(s)

const search = q('[data-search]')

if (search) {
	const input = q('[data-search-input]', search)
	const clearBtn = q('[data-search-clear]', search)
	const submit = q('[data-search-submit]', search)
	const dropdown = q('[data-search-dropdown]', search)

	let items = []
	let active = 0
	let open = false

	const setOpen = v => {
		open = v
		dropdown.hidden = !v
	}
	const setClear = () => {
		const hasText = input.value.length > 0
		clearBtn.hidden = !hasText
		submit.hidden = !hasText
	}

	const escapeHtml = s =>
		String(s).replace(
			/[&<>"']/g,
			c =>
				({
					'&': '&amp;',
					'<': '&lt;',
					'>': '&gt;',
					'"': '&quot;',
					"'": '&#39;',
				})[c],
		)

	const highlight = (text, query) => {
		const t = String(text)
		const qq = query.trim()
		if (!qq) return escapeHtml(t)
		const i = t.toLowerCase().indexOf(qq.toLowerCase())
		if (i === -1) return escapeHtml(t)
		return (
			escapeHtml(t.slice(0, i)) +
			'<mark>' +
			escapeHtml(t.slice(i, i + qq.length)) +
			'</mark>' +
			escapeHtml(t.slice(i + qq.length))
		)
	}

	const renderDropdown = () => {
		if (!items.length) {
			dropdown.innerHTML = `<li class="search__empty">Ничего не найдено</li>`
			return
		}
		dropdown.innerHTML = items
			.map(
				(p, i) => `
            <li>
                <button type="button" class="search__item${i === active ? ' is-active' : ''}" data-idx="${i}">
                    ${p.image ? `<img src="${escapeHtml(p.image)}" alt="" class="search__item-img" loading="lazy">` : ''}
                    <span class="search__item-body">
                        <span class="search__item-title">${highlight(p.title, input.value)}</span>
                        <span class="search__item-price">${formatPrice(p.price)}</span>
                    </span>
                </button>
            </li>
        `,
			)
			.join('')
		dropdown.querySelectorAll('[data-idx]').forEach(btn => {
			btn.addEventListener('mouseenter', () => {
				active = +btn.dataset.idx
				renderActive()
			})
			btn.addEventListener('click', () => goToProduct(items[+btn.dataset.idx]))
		})
	}

	const renderActive = () => {
		dropdown.querySelectorAll('.search__item').forEach((el, i) => {
			el.classList.toggle('is-active', i === active)
		})
	}

	const goToProduct = p => {
		if (!p) return
		window.location.href = '/product/' + encodeURIComponent(p.osku_id)
	}

	const goToSearch = () => {
		const v = input.value.trim()
		if (!v) return
		window.location.href = '/search?q=' + encodeURIComponent(v)
	}

	const doFetch = debounce(async () => {
		const v = input.value.trim()
		if (v.length === 0) {
			items = []
			setOpen(false)
			return
		}
		try {
			const data = await api.searchSuggest(v)
			items = data.items || []
			active = 0
			renderDropdown()
			setOpen(items.length > 0)
		} catch {
			items = []
			setOpen(false)
		}
	}, 180)

	input.addEventListener('input', () => {
		setClear()
		doFetch()
	})
	input.addEventListener('focus', () => {
		if (items.length) setOpen(true)
	})
	input.addEventListener('keydown', e => {
		if (e.key === 'ArrowDown') {
			e.preventDefault()
			if (!open) setOpen(true)
			active = Math.min(active + 1, items.length - 1)
			renderActive()
		} else if (e.key === 'ArrowUp') {
			e.preventDefault()
			active = Math.max(active - 1, 0)
			renderActive()
		} else if (e.key === 'Enter') {
			e.preventDefault()
			if (open && items[active]) goToProduct(items[active])
			else goToSearch()
		} else if (e.key === 'Escape') {
			setOpen(false)
		}
	})
	submit.addEventListener('click', goToSearch)
	clearBtn.addEventListener('click', () => {
		input.value = ''
		setClear()
		setOpen(false)
		input.focus()
	})
	document.addEventListener('mousedown', e => {
		if (!search.contains(e.target)) setOpen(false)
	})

	setClear()
}

document.querySelectorAll('[data-lang-switcher] [data-lang]').forEach(btn => {
	btn.addEventListener('click', () => {
		btn
			.closest('[data-lang-switcher]')
			.querySelectorAll('[data-lang]')
			.forEach(b => b.classList.toggle('is-active', b === btn))
		try {
			localStorage.setItem('ym_lang', btn.dataset.lang)
		} catch {}
	})
})

function updateFavoritesCounter() {
	const el = document.querySelector('[data-fav-label]')
	if (!el) return
	const c = store.getFavoritesCount()
	el.textContent = c > 0 ? `Избранное · ${c}` : 'Избранное'
}

async function updateCartCounter() {
	const el = document.querySelector('[data-cart-label]')
	if (!el) return
	const c = await store.getCartCount()
	el.textContent = c > 0 ? `Корзина · ${c}` : 'Корзина'
}

store.syncFavorites().finally(() => {
	updateFavoritesCounter()
	updateCartCounter()
})

document.addEventListener('cart:updated', updateCartCounter)
document.addEventListener('favorites:updated', updateFavoritesCounter)