async function request(url, opts = {}) {
	const res = await fetch(url, {
		headers: { Accept: 'application/json', ...(opts.headers || {}) },
		...opts,
	})
	if (!res.ok) throw new Error(`${res.status} ${res.statusText}`)
	return res.json()
}

export const api = {
	products: () => request('/api/products'),
	product: id => request('/api/products/' + encodeURIComponent(id)),
	categories: () => request('/api/categories'),
	categoryStrip: () => request('/api/categories/strip'),
	banners: () => request('/api/banners'),
	searchSuggest: q => request('/api/search?q=' + encodeURIComponent(q)),
}
