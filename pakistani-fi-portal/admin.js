// Pictures box in the editor: add, reorder, remove.
{
	const list = document.getElementById('pf_pics'), field = document.getElementById('pf_pictures');
	if (list) {
		const save = () => { field.value = [...list.children].map(li => li.dataset.id).join(','); };
		const tool = (li, text, label, act) => {
			const b = document.createElement('button');
			b.type = 'button';
			b.className = 'button button-small';
			b.textContent = text;
			b.setAttribute('aria-label', label);
			b.onclick = () => { act(); save(); };
			li.append(b, ' ');
		};
		const dress = li => {
			tool(li, '←', 'Move earlier', () => li.previousElementSibling?.before(li));
			tool(li, '→', 'Move later', () => li.nextElementSibling?.after(li));
			tool(li, 'Remove', 'Remove picture', () => li.remove());
		};
		[...list.children].forEach(dress);
		let frame;
		document.getElementById('pf_add').onclick = () => {
			frame ??= wp.media({ title: 'Add pictures', library: { type: 'image' }, multiple: 'add', button: { text: 'Add to post' } });
			frame.off('select').on('select', () => {
				frame.state().get('selection').toJSON().forEach(p => {
					if ([...list.children].some(li => +li.dataset.id === p.id)) return;
					const li = document.createElement('li'), img = new Image(120, 120);
					li.dataset.id = p.id;
					img.src = (p.sizes?.thumbnail || p).url;
					img.alt = '';
					img.style.cssText = 'object-fit:cover;display:block';
					li.append(img);
					dress(li);
					list.append(li);
				});
				save();
			});
			frame.open();
		};
	}
}
