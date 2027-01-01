// Shrinks chosen pictures in the browser, shows them, and lets the sender remove any.
{
	// Check links and dates before sending, so nothing typed is lost.
	const videos = document.getElementById('pf_videos'), day = document.getElementById('pf_day'), start = document.getElementById('pf_start');
	videos?.addEventListener('input', () => {
		const lines = videos.value.split(/[\s,]+/).filter(Boolean);
		const ok = lines.length <= 5 && lines.every(l => /^(https?:\/\/)?((www|m|music)\.)?(youtu\.be\/|youtube(-nocookie)?\.com\/(watch|shorts\/|live\/|embed\/))/i.test(l));
		videos.setCustomValidity(ok ? '' : 'Please use YouTube links only, at most five.');
	});
	const now = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString();
	if (day) day.max = now.slice(0, 10);
	if (start) start.min = now.slice(0, 16);

	const input = document.getElementById('pf_images');
	if (input && window.DataTransfer) {
		const max = +input.dataset.max, list = document.getElementById('pf_chosen'), say = document.getElementById('pf_say');
		const form = input.form, button = form.querySelector('button:not([type=button])');
		let files = [], busy = 0;

		const shrink = async file => {
			try {
				const pic = await createImageBitmap(file, { imageOrientation: 'from-image' });
				const k = Math.min(1, 1920 / Math.max(pic.width, pic.height));
				const c = document.createElement('canvas');
				c.width = Math.round(pic.width * k);
				c.height = Math.round(pic.height * k);
				const g = c.getContext('2d');
				g.fillStyle = '#fff';
				g.fillRect(0, 0, c.width, c.height);
				g.drawImage(pic, 0, 0, c.width, c.height);
				const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', .85));
				return blob ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : null;
			} catch {
				return null;
			}
		};
		// Each tap averages the area down to a few colours, so the face cannot be brought back.
		const box = document.createElement('dialog');
		box.className = 'pf-blur';
		box.setAttribute('aria-label', 'Blur faces');
		box.innerHTML = '<p>Tap a face, or drag across it.</p><canvas></canvas><label>Size <input type="range" min="2" max="25" value="7"></label><div><button type="button">Undo</button><button type="button">Cancel</button><button type="button">Done</button></div>';
		document.body.append(box);
		const canvas = box.querySelector('canvas'), size = box.querySelector('input'), [undo, cancel, done] = box.querySelectorAll('button');
		const ctx = canvas.getContext('2d'), tiny = document.createElement('canvas');
		let now, base, marks = [], down = false;
		tiny.width = tiny.height = 3;
		const mark = ({ x, y, r }) => {
			const x0 = Math.max(0, x - r), y0 = Math.max(0, y - r), w = Math.min(canvas.width, x + r) - x0, h = Math.min(canvas.height, y + r) - y0;
			if (w < 1 || h < 1) return;
			const t = tiny.getContext('2d');
			t.imageSmoothingQuality = 'high';
			t.drawImage(canvas, x0, y0, w, h, 0, 0, 3, 3);
			ctx.save();
			ctx.beginPath();
			ctx.arc(x, y, r, 0, 7);
			ctx.clip();
			ctx.drawImage(tiny, 0, 0, 3, 3, x0, y0, w, h);
			ctx.restore();
		};
		const redraw = () => {
			ctx.drawImage(base, 0, 0);
			marks.forEach(mark);
			undo.disabled = !marks.length;
		};
		const openBlur = async f => {
			now = f;
			base = await createImageBitmap(f.file);
			marks = [];
			canvas.width = base.width;
			canvas.height = base.height;
			redraw();
			box.showModal();
		};
		const at = e => {
			const b = canvas.getBoundingClientRect(), k = canvas.width / b.width;
			const m = { x: (e.clientX - b.left) * k, y: (e.clientY - b.top) * k, r: Math.max(canvas.width, canvas.height) * size.value / 100 };
			const last = marks[marks.length - 1];
			if (e.type === 'pointermove' && last && Math.hypot(m.x - last.x, m.y - last.y) < m.r / 2) return;
			marks.push(m);
			mark(m);
			undo.disabled = false;
		};
		canvas.addEventListener('pointerdown', e => { down = true; at(e); });
		canvas.addEventListener('pointermove', e => down && at(e));
		addEventListener('pointerup', () => { down = false; });
		undo.onclick = () => { marks.pop(); redraw(); };
		cancel.onclick = () => box.close();
		done.onclick = () => canvas.toBlob(b => {
			URL.revokeObjectURL(now.url);
			now.file = new File([b], now.file.name, { type: 'image/jpeg' });
			now.url = URL.createObjectURL(b);
			box.close();
			show();
			say.textContent = marks.length ? 'The blurred picture will be sent. The original stays with you' : say.textContent;
		}, 'image/jpeg', .85);

		const show = () => {
			const d = new DataTransfer();
			files.forEach(f => d.items.add(f.file));
			input.files = d.files;
			list.replaceChildren(...files.map(f => {
				const li = document.createElement('li'), img = document.createElement('img'), b = document.createElement('button');
				img.src = f.url;
				img.alt = f.file.name;
				b.type = 'button';
				b.textContent = 'Remove';
				b.setAttribute('aria-label', 'Remove ' + f.file.name);
				b.onclick = () => {
					URL.revokeObjectURL(f.url);
					files = files.filter(x => x !== f);
					say.textContent = `${files.length} of ${max} pictures`;
					show();
				};
				const blur = document.createElement('button');
				blur.type = 'button';
				blur.textContent = 'Blur faces';
				blur.setAttribute('aria-label', 'Blur faces in ' + f.file.name);
				blur.onclick = () => openBlur(f);
				li.append(img, blur, b);
				return li;
			}));
		};
		input.addEventListener('change', async () => {
			const chosen = [...input.files], room = max - files.length;
			let bad = 0;
			busy++;
			button.disabled = true;
			say.textContent = 'Preparing pictures…';
			for (const f of chosen.slice(0, room)) {
				const small = await shrink(f);
				small ? files.push({ file: small, url: URL.createObjectURL(small) }) : bad++;
			}
			busy--;
			button.disabled = busy > 0;
			show();
			say.textContent = `${files.length} of ${max} pictures` + (chosen.length > room ? `. Only ${max} can be sent, so the rest were left out` : '') + (bad ? `. ${bad} could not be read as a picture` : '');
		});
		form.addEventListener('submit', () => {
			button.disabled = true;
			button.textContent = 'Sending…';
		});
		addEventListener('pageshow', e => e.persisted && location.reload());
	}
}
