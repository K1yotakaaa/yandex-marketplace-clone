export const $ = (sel, root = document) => root.querySelector(sel)
export const $$ = (sel, root = document) =>
	Array.from(root.querySelectorAll(sel))

export const formatPrice = v => Number(v).toLocaleString('ru-RU') + ' ₽'

export const formatCount = v => Number(v).toLocaleString('ru-RU')

export const escapeHtml = s =>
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

export function debounce(fn, ms = 200) {
	let t
	return (...args) => {
		clearTimeout(t)
		t = setTimeout(() => fn(...args), ms)
	}
}
