const nav = document.querySelector('[data-about-nav]')
const links = document.querySelectorAll('.about-nav__link')
const sections = document.querySelectorAll('.about-section')

if (nav && links.length) {
	links.forEach(link => {
		link.addEventListener('click', e => {
			e.preventDefault()
			const targetId = link.getAttribute('href').substring(1)
			const targetSection = document.getElementById(targetId)
			if (targetSection) {
				targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' })
				history.pushState(null, null, `#${targetId}`)
			}
		})
	})

	const observer = new IntersectionObserver(
		entries => {
			entries.forEach(entry => {
				if (entry.isIntersecting) {
					links.forEach(l => l.classList.remove('is-active'))
					const activeLink = document.querySelector(
						`.about-nav__link[data-target="${entry.target.id}"]`,
					)
					if (activeLink) activeLink.classList.add('is-active')
				}
			})
		},
		{
			rootMargin: '-20% 0px -60% 0px',
			threshold: 0,
		},
	)

	sections.forEach(section => observer.observe(section))
}
