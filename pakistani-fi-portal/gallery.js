// Opens gallery pictures full screen, and loads YouTube only on request.
{
	const links = [...document.querySelectorAll('.pf-gallery a')];
	if (links.length && window.HTMLDialogElement) {
		const d = document.createElement('dialog');
		d.className = 'pf-box';
		d.setAttribute('aria-label', 'Pictures');
		d.innerHTML = '<img alt=""><p></p><div><button type="button">Previous</button><button type="button">Next</button><button type="button">Close</button></div>';
		document.body.append(d);
		const [img, note] = d.children, [prev, next, close] = d.querySelectorAll('button');
		let at = 0;
		const go = i => {
			at = (i + links.length) % links.length;
			img.src = links[at].href;
			img.alt = links[at].querySelector('img').alt;
			note.textContent = [links[at].dataset.note, `${at + 1} of ${links.length}`].filter(Boolean).join(', ');
		};
		links.forEach((a, i) => a.addEventListener('click', e => {
			if (e.ctrlKey || e.metaKey || e.shiftKey) return;
			e.preventDefault();
			go(i);
			d.showModal();
		}));
		prev.hidden = next.hidden = links.length < 2;
		prev.onclick = () => go(at - 1);
		next.onclick = () => go(at + 1);
		close.onclick = () => d.close();
		d.addEventListener('click', e => e.target === d && d.close());
		d.addEventListener('keydown', e => {
			if (e.key === 'ArrowLeft') go(at - 1);
			if (e.key === 'ArrowRight') go(at + 1);
		});
	}
	document.querySelectorAll('[data-video]').forEach(a => a.addEventListener('click', e => {
		e.preventDefault();
		const f = document.createElement('iframe');
		f.src = `https://www.youtube-nocookie.com/embed/${a.dataset.video}?autoplay=1`;
		f.title = 'YouTube video';
		f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
		f.referrerPolicy = 'strict-origin-when-cross-origin';
		f.allowFullscreen = true;
		a.replaceWith(f);
	}));
}
