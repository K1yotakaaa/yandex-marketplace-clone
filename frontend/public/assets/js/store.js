const FAV_KEY = 'ym_favorites'

const isLoggedIn = () => !!window.__USER__

function loadLocal(key) {
	try {
		return JSON.parse(localStorage.getItem(key) || '[]')
	} catch {
		return []
	}
}
function saveLocal(key, val) {
	try {
		localStorage.setItem(key, JSON.stringify(val))
	} catch {}
}
function dispatch(name) {
	document.dispatchEvent(new CustomEvent(name))
}

let favorites = loadLocal(FAV_KEY)
let _cachedCart = null

export const store = {
	isLoggedIn,

	getFavorites: () => [...favorites],
	getFavoritesCount: () => favorites.length,
	isFavorite: id => favorites.includes(id),

	async syncFavorites() {
		if (!isLoggedIn()) {
			favorites = loadLocal(FAV_KEY)
			return favorites
		}
		try {
			const res = await fetch('/api/favorites/list')
			const data = await res.json()
			favorites = Array.isArray(data.items) ? data.items : []
		} catch {
			favorites = []
		}
		try {
			localStorage.removeItem(FAV_KEY)
		} catch {}
		return favorites
	},

	async toggleFavorite(id) {
		if (!isLoggedIn()) {
			favorites = favorites.includes(id)
				? favorites.filter(x => x !== id)
				: [...favorites, id]
			saveLocal(FAV_KEY, favorites)
			dispatch('favorites:updated')
			return favorites.includes(id)
		}

		const wasFav = favorites.includes(id)
		favorites = wasFav ? favorites.filter(x => x !== id) : [...favorites, id]
		dispatch('favorites:updated')

		try {
			const res = await fetch('/api/favorites/toggle', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ osku_id: id }),
			})
			const data = await res.json()

			if (!data.ok) {
				favorites = wasFav
					? [...favorites, id]
					: favorites.filter(x => x !== id)
				dispatch('favorites:updated')
				return wasFav
			}

			await this.syncFavorites()
			dispatch('favorites:updated')
			return data.active
		} catch {
			favorites = wasFav ? [...favorites, id] : favorites.filter(x => x !== id)
			dispatch('favorites:updated')
			return wasFav
		}
	},

	async getCart() {
		if (!isLoggedIn()) return []
		try {
			const res = await fetch('/api/cart')
			const data = await res.json()
			return data.items || []
		} catch {
			return []
		}
	},

	async getCartCount() {
		if (!isLoggedIn()) return 0
		try {
			const res = await fetch('/api/cart/count')
			const data = await res.json()
			return data.count || 0
		} catch {
			return 0
		}
	},

	isInCart(oskuId) {
		if (!_cachedCart) return false
		return _cachedCart.some(i => i.osku_id === oskuId)
	},

	async syncCart() {
		_cachedCart = await this.getCart()
		return _cachedCart
	},

	_redirectToLogin() {
		window.location.href =
			'/auth?next=' +
			encodeURIComponent(window.location.pathname + window.location.search)
		return false
	},

	async addToCart(oskuId, qty = 1) {
		if (!isLoggedIn()) return this._redirectToLogin()
		try {
			const res = await fetch('/api/cart/add', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ osku_id: oskuId, qty }),
			})
			const data = await res.json()
			if (!data.ok) return false
			await this.syncCart()
			dispatch('cart:updated')
			return true
		} catch {
			return false
		}
	},

	async setCartQty(oskuId, qty) {
		if (!isLoggedIn()) return this._redirectToLogin()
		if (qty <= 0) return this.removeFromCart(oskuId)
		try {
			const res = await fetch('/api/cart/set-qty', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ osku_id: oskuId, qty }),
			})
			const data = await res.json()
			if (!data.ok) return false
			await this.syncCart()
			dispatch('cart:updated')
			return true
		} catch {
			return false
		}
	},

	async removeFromCart(oskuId) {
		if (!isLoggedIn()) return this._redirectToLogin()
		try {
			const res = await fetch('/api/cart/remove', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ osku_id: oskuId }),
			})
			const data = await res.json()
			if (!data.ok) return false
			await this.syncCart()
			dispatch('cart:updated')
			return true
		} catch {
			return false
		}
	},

	async clearCart() {
		if (!isLoggedIn()) return this._redirectToLogin()
		try {
			const res = await fetch('/api/cart/clear', { method: 'POST' })
			const data = await res.json()
			if (!data.ok) return false
			await this.syncCart()
			dispatch('cart:updated')
			return true
		} catch {
			return false
		}
	},
}
