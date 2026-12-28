(() => {
	'use strict';
	function faq(box) {
		const toolbar = box.querySelector('.rqs-filters');
		if (!toolbar) return;
		const search = toolbar.querySelector('input'),
			topic = toolbar.querySelector('select');
		const entries = [...box.querySelectorAll('details')],
			empty = box.querySelector('.rqs-empty'),
			status = box.querySelector('[data-faq-status]');
		const norm = (s) =>
			s
				.toLocaleLowerCase()
				.normalize('NFKD')
				.replace(/[\u0300-\u036f\u064b-\u065f\u0670\u0640]/g, '')
				.replace(/[إأآٱ]/g, 'ا')
				.replace(/ى/g, 'ي')
				.trim();
		const texts = entries.map((e) => norm(e.textContent));
		function apply() {
			const terms = norm(search?.value || '')
				.split(/\s+/)
				.filter(Boolean)
				.map((word) => (word.length > 4 ? word.replace(/^ال/, '') : word));
			let count = 0;
			entries.forEach((e, i) => {
				e.hidden =
					!!(topic?.value && topic.value !== e.dataset.topic) ||
					!terms.every((term) => texts[i].includes(term));
				if (!e.hidden) count++;
			});
			empty.hidden = count !== 0;
			status.textContent = status.dataset.label + ' · ' + count;
		}
		toolbar.hidden = false;
		toolbar.addEventListener('input', apply);
		toolbar.addEventListener('change', apply);
	}
	function reviews(box) {
		const track = box.querySelector('.rqs-track'),
			nav = box.querySelector('.rqs-nav');
		if (!nav) return;
		const cards = [...track.children],
			back = nav.querySelector('[data-back]'),
			next = nav.querySelector('[data-forward]'),
			play = nav.querySelector('[data-play]'),
			counter = nav.querySelector('[data-position]');
		const motion = matchMedia('(prefers-reduced-motion: reduce)');
		let stops = [],
			at = 0,
			timer = 0,
			playing = !!play && !motion.matches,
			hover = false,
			inView = true,
			raf = 0;
		const rtl = () => getComputedStyle(track).direction === 'rtl';
		function schedule() {
			clearTimeout(timer);
			if (playing && inView && !hover && !document.hidden && stops.length > 1)
				timer = setTimeout(() => {
					go((at + 1) % stops.length);
				}, 6500);
			if (play) {
				play.textContent = playing ? play.dataset.pause : play.dataset.resume;
				play.setAttribute('aria-pressed', String(playing));
			}
		}
		function refresh() {
			const max = Math.max(0, track.scrollWidth - track.clientWidth),
				first = cards[0].getBoundingClientRect(),
				offset = Math.abs(track.scrollLeft);
			stops = [];
			cards.forEach((card) => {
				const r = card.getBoundingClientRect(),
					delta = Math.min(
						max,
						Math.abs(rtl() ? first.right - r.right : r.left - first.left),
					);
				if (!stops.length || delta - stops[stops.length - 1] > 2)
					stops.push(delta);
			});
			at = stops.reduce(
				(best, v, i) =>
					Math.abs(v - offset) < Math.abs(stops[best] - offset) ? i : best,
				0,
			);
			nav.hidden = stops.length < 2;
			back.disabled = at === 0;
			next.disabled = at === stops.length - 1;
			counter.textContent = at + 1 + ' / ' + stops.length;
			schedule();
		}
		function go(i) {
			if (i < 0 || i >= stops.length) return;
			track.scrollTo({
				left: (rtl() ? -1 : 1) * stops[i],
				behavior: motion.matches ? 'instant' : 'smooth',
			});
		}
		function stop() {
			playing = false;
			schedule();
		}
		back.onclick = () => {
			stop();
			go(at - 1);
		};
		next.onclick = () => {
			stop();
			go(at + 1);
		};
		track.onkeydown = (e) => {
			let dest;
			if (e.key === 'Home') dest = 0;
			else if (e.key === 'End') dest = stops.length - 1;
			else if (e.key === 'ArrowRight') dest = at + (rtl() ? -1 : 1);
			else if (e.key === 'ArrowLeft') dest = at + (rtl() ? 1 : -1);
			else return;
			e.preventDefault();
			stop();
			go(dest);
		};
		if (play) {
			play.onclick = () => {
				playing = !playing;
				schedule();
			};
			box.addEventListener('focusin', (e) => {
				if (e.target !== play) stop();
			});
		}
		box.addEventListener('mouseenter', () => {
			hover = true;
			schedule();
		});
		box.addEventListener('mouseleave', () => {
			hover = false;
			schedule();
		});
		track.addEventListener('pointerdown', stop, { passive: true });
		const onScroll = () => {
			cancelAnimationFrame(raf);
			raf = requestAnimationFrame(refresh);
		};
		track.addEventListener('scroll', onScroll, { passive: true });
		const onMotion = () => {
			if (motion.matches) stop();
		};
		motion.addEventListener?.('change', onMotion);
		const size = new ResizeObserver(refresh);
		size.observe(track);
		const visible = new IntersectionObserver(([entry]) => {
			inView = entry.isIntersecting;
			schedule();
		});
		visible.observe(box);
		document.addEventListener('visibilitychange', schedule);
		refresh();
		return () => {
			clearTimeout(timer);
			cancelAnimationFrame(raf);
			visible.disconnect();
			size.disconnect();
			document.removeEventListener('visibilitychange', schedule);
			motion.removeEventListener?.('change', onMotion);
		};
	}
	function comparisons(box) {
		box.querySelectorAll('.rqs-scrubber').forEach((label) => {
			const container = label.previousElementSibling,
				input = label.querySelector('input');
			container.classList.add('rqs-interactive');
			label.hidden = false;
			const set = () =>
				container.style.setProperty('--rqs-crop', input.value + '%');
			input.addEventListener('input', set);
			set();
		});
	}
	const cleanups = new WeakMap();
	function each(root, cb) {
		if (root.nodeType !== 1 && root.nodeType !== 9) return;
		if (root.matches?.('[data-rqs]')) cb(root);
		root.querySelectorAll('[data-rqs]').forEach(cb);
	}
	function mount(box) {
		if (cleanups.has(box)) return;
		const clean =
			box.dataset.rqs === 'faq'
				? faq(box)
				: box.dataset.rqs === 'reviews'
					? reviews(box)
					: box.dataset.rqs === 'beforeafter'
						? comparisons(box)
						: null;
		cleanups.set(box, clean || (() => {}));
	}
	function off(box) {
		if (box.isConnected) return;
		cleanups.get(box)?.();
		cleanups.delete(box);
	}
	each(document, mount);
	new MutationObserver((records) =>
		records.forEach((r) => {
			r.removedNodes.forEach((n) => each(n, off));
			r.addedNodes.forEach((n) => each(n, mount));
		}),
	).observe(document.body, { subtree: true, childList: true });
})();
