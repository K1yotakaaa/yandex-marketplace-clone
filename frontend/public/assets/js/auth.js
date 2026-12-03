import { store } from './store.js'

const card = document.querySelector('[data-auth-card]')
if (card) {
	const views = card.querySelectorAll('[data-auth-view]')
	const showView = name => {
		views.forEach(v => {
			v.hidden = v.dataset.authView !== name
		})
	}

	const showFieldError = (form, field, message) => {
		const p = form.querySelector(`[data-error-for="${field}"]`)
		const input = form.querySelector(`[data-field="${field}"]`)
		if (!p) return
		if (message) {
			p.textContent = message
			p.hidden = false
			input?.classList.add('is-error')
		} else {
			p.textContent = ''
			p.hidden = true
			input?.classList.remove('is-error')
		}
	}

	const showFormError = (form, message) => {
		const p = form.querySelector('[data-form-error]')
		if (!p) return
		if (message) {
			p.textContent = message
			p.hidden = false
		} else {
			p.textContent = ''
			p.hidden = true
		}
	}

	const vUsername = v => {
		v = v.trim()
		if (!v) return 'Введите имя пользователя'
		if (v.length < 3) return 'Минимум 3 символа'
		if (v.length > 20) return 'Максимум 20 символов'
		if (!/^[a-zA-Z]/.test(v)) return 'Должно начинаться с буквы'
		if (!/^[a-zA-Z0-9_]+$/.test(v)) return 'Только буквы, цифры и _'
		if (/__/.test(v)) return 'Два подряд идущих _ не допускаются'
		return null
	}
	const vEmail = v => {
		v = v.trim()
		if (!v) return 'Введите email'
		if (v.length > 254) return 'Слишком длинный email'
		if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return 'Некорректный email'
		return null
	}
	const vPassword = v => {
		if (!v) return 'Введите пароль'
		if (v.length < 8) return 'Минимум 8 символов'
		if (!/[A-Z]/.test(v)) return 'Нужна заглавная буква'
		if (!/[a-z]/.test(v)) return 'Нужна строчная буква'
		if (!/\d/.test(v)) return 'Нужна цифра'
		if (!/[^a-zA-Z0-9]/.test(v)) return 'Нужен спецсимвол (!@#$…)'
		return null
	}
	const vConfirm = (pwd, confirm) => {
		if (!confirm) return 'Повторите пароль'
		if (pwd !== confirm) return 'Пароли не совпадают'
		return null
	}

	const strengthOf = v => {
		if (!v) return { level: 0, label: '' }
		let score = 0
		if (v.length >= 8) score++
		if (/[A-Z]/.test(v)) score++
		if (/\d/.test(v)) score++
		if (/[^a-zA-Z0-9]/.test(v)) score++
		if (score <= 1) return { level: 1, label: 'Слабый' }
		if (score <= 3) return { level: 2, label: 'Средний' }
		return { level: 3, label: 'Сильный' }
	}

	async function migrateGuestFavorites() {
		const ids = store.getFavorites()
		if (!Array.isArray(ids) || ids.length === 0) return
		try {
			await fetch('/api/favorites/migrate', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ ids }),
			})
		} catch {}
	}

	card.querySelectorAll('[data-goto]').forEach(el => {
		el.addEventListener('click', e => {
			e.preventDefault()
			showView(el.dataset.goto)
		})
	})

	const loginForm = card.querySelector('[data-auth-form="login"]')
	if (loginForm) {
		const username = loginForm.querySelector('[data-field="username"]')
		const password = loginForm.querySelector('[data-field="password"]')

		username.addEventListener('blur', () =>
			showFieldError(loginForm, 'username', vUsername(username.value)),
		)
		password.addEventListener('blur', () =>
			showFieldError(loginForm, 'password', vPassword(password.value)),
		)
		username.addEventListener('input', () => {
			if (username.classList.contains('is-error'))
				showFieldError(loginForm, 'username', vUsername(username.value))
		})
		password.addEventListener('input', () => {
			if (password.classList.contains('is-error'))
				showFieldError(loginForm, 'password', vPassword(password.value))
		})

		loginForm.addEventListener('submit', async e => {
			e.preventDefault()
			showFormError(loginForm, '')

			const uErr = vUsername(username.value)
			const pErr = vPassword(password.value)
			showFieldError(loginForm, 'username', uErr)
			showFieldError(loginForm, 'password', pErr)
			if (uErr || pErr) return

			const submitBtn = loginForm.querySelector('[type="submit"]')
			submitBtn.disabled = true

			try {
				const res = await fetch('/api/auth/login', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({
						username: username.value.trim(),
						password: password.value,
					}),
				})
				const data = await res.json()
				if (data.ok) {
					await migrateGuestFavorites()
					window.location.href = '/profile'
				} else {
					showFormError(loginForm, data.error || 'Ошибка входа')
				}
			} catch {
				showFormError(loginForm, 'Не удалось подключиться к серверу')
			} finally {
				submitBtn.disabled = false
			}
		})
	}

	const regForm = card.querySelector('[data-auth-form="register"]')
	if (regForm) {
		const username = regForm.querySelector('[data-field="username"]')
		const email = regForm.querySelector('[data-field="email"]')
		const password = regForm.querySelector('[data-field="password"]')
		const confirm = regForm.querySelector('[data-field="confirm"]')
		const strength = regForm.querySelector('[data-strength]')
		const bars = regForm.querySelectorAll('[data-bar]')
		const strLabel = regForm.querySelector('[data-strength-label]')

		const updateStrength = () => {
			const { level, label } = strengthOf(password.value)
			if (level === 0) {
				strength.hidden = true
				return
			}
			strength.hidden = false
			bars.forEach((bar, i) => {
				bar.classList.toggle('is-' + (i + 1), level >= i + 1)
			})
			strLabel.textContent = label
			strLabel.className =
				'auth-strength__label' + (level ? ' is-' + level : '')
		}

		password.addEventListener('input', updateStrength)

		const liveValidate = (field, validator) => {
			field.addEventListener('blur', () =>
				showFieldError(regForm, field.dataset.field, validator()),
			)
			field.addEventListener('input', () => {
				if (field.classList.contains('is-error'))
					showFieldError(regForm, field.dataset.field, validator())
			})
		}

		liveValidate(username, () => vUsername(username.value))
		liveValidate(email, () => vEmail(email.value))
		liveValidate(password, () => vPassword(password.value))
		liveValidate(confirm, () => vConfirm(password.value, confirm.value))

		regForm.addEventListener('submit', async e => {
			e.preventDefault()
			showFormError(regForm, '')

			const errors = {
				username: vUsername(username.value),
				email: vEmail(email.value),
				password: vPassword(password.value),
				confirm: vConfirm(password.value, confirm.value),
			}
			Object.entries(errors).forEach(([f, err]) =>
				showFieldError(regForm, f, err),
			)
			if (Object.values(errors).some(Boolean)) return

			const submitBtn = regForm.querySelector('[type="submit"]')
			submitBtn.disabled = true

			try {
				const res = await fetch('/api/auth/register', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({
						username: username.value.trim(),
						email: email.value.trim(),
						password: password.value,
						confirm: confirm.value,
					}),
				})
				const data = await res.json()
				if (data.ok) {
					await migrateGuestFavorites()
					window.location.href = '/profile'
				} else if (data.field) {
					showFieldError(regForm, data.field, data.error)
				} else {
					showFormError(regForm, data.error || 'Ошибка регистрации')
				}
			} catch {
				showFormError(regForm, 'Не удалось подключиться к серверу')
			} finally {
				submitBtn.disabled = false
			}
		})
	}

	const forgotForm = card.querySelector('[data-auth-form="forgot"]')
	if (forgotForm) {
		const email = forgotForm.querySelector('[data-field="email"]')
		const success = card.querySelector('[data-forgot-success]')

		email.addEventListener('blur', () =>
			showFieldError(forgotForm, 'email', vEmail(email.value)),
		)
		email.addEventListener('input', () => {
			if (email.classList.contains('is-error'))
				showFieldError(forgotForm, 'email', vEmail(email.value))
		})

		forgotForm.addEventListener('submit', e => {
			e.preventDefault()
			const err = vEmail(email.value)
			showFieldError(forgotForm, 'email', err)
			if (err) return
			card.querySelector('[data-forgot-email]').textContent = email.value.trim()
			forgotForm.hidden = true
			success.hidden = false
		})
	}
}
