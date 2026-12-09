(function () {
  const i18nNode = document.getElementById('i18n-js');
  const i18n = i18nNode ? JSON.parse(i18nNode.textContent || '{}') : {};

  if ('serviceWorker' in navigator && document.body.dataset.sw) {
    navigator.serviceWorker.register(document.body.dataset.sw).catch(() => {});
  }

  document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
      const value = button.getAttribute('data-copy') || '';
      try {
        await navigator.clipboard.writeText(value);
        const previous = button.textContent;
        button.textContent = i18n.copied || previous;
        setTimeout(() => {
          button.textContent = previous;
        }, 1200);
      } catch (err) {
        /* Clipboard may be unavailable; the handle is still on screen. */
      }
    });
  });

  document.querySelectorAll('[data-repeater]').forEach((box) => {
    const add = box.querySelector('[data-add]');
    add?.addEventListener('click', () => addRow(box));
    box.addEventListener('click', (event) => {
      const button = event.target.closest('[data-remove]');
      if (!button || !box.contains(button)) return;
      const rows = box.querySelectorAll('.repeat');
      const row = button.closest('.repeat');
      if (!row) return;
      if (rows.length <= 1) {
        row.querySelectorAll('input').forEach((input) => {
          input.value = '';
          delete input.dataset.dirty;
        });
        return;
      }
      row.remove();
    });
  });

  document.querySelectorAll('[data-shot]').forEach((shot) => {
    const side = shot.dataset.shot;
    const camera = shot.querySelector('#cam-' + side);
    const library = shot.querySelector('input[name="photo_' + side + '"]');
    shot.querySelector('[data-camera]')?.addEventListener('click', () => camera?.click());
    shot.querySelector('[data-library]')?.addEventListener('click', () => library?.click());
    camera?.addEventListener('change', () => {
      const file = camera.files && camera.files[0];
      if (!file || !library) return;
      try {
        const transfer = new DataTransfer();
        transfer.items.add(file);
        library.files = transfer.files;
      } catch (err) {
        camera.name = library.name;
        library.removeAttribute('name');
      }
      preview(shot, file);
    });
    library?.addEventListener('change', () => {
      const file = library.files && library.files[0];
      if (file) preview(shot, file);
    });
  });

  const form = document.querySelector('.card-form');
  form?.addEventListener('submit', (event) => {
    const button = form.querySelector('[type="submit"]');
    if (!button) return;
    if (button.dataset.sent === '1') {
      event.preventDefault();
      return;
    }
    button.dataset.sent = '1';
  });

  if (!document.body.dataset.ocr || !window.CardOcr) return;

  const status = document.getElementById('ocr-status');
  const raw = document.getElementById('ocr-text');
  const nameKo = document.getElementById('name_ko');
  const nameRoman = document.getElementById('name_roman');
  const csrf = document.body.dataset.csrf || '';

  document.querySelectorAll('[data-fill], [data-list]').forEach((el) => {
    el.addEventListener('input', () => {
      el.dataset.dirty = '1';
    });
  });

  document.getElementById('ocr-run')?.addEventListener('click', async () => {
    const files = ['photo_front', 'photo_back']
      .map((name) => document.querySelector('input[name="' + name + '"]')?.files?.[0])
      .filter(Boolean);
    if (!files.length) {
      setStatus(i18n.needPhoto);
      return;
    }
    const button = document.getElementById('ocr-run');
    button.disabled = true;
    try {
      setStatus(i18n.prep);
      const chunks = [];
      for (const file of files) {
        const result = await window.CardOcr.recognize(file, {
          onProgress: (message) => setStatus(progressText(message)),
        });
        if (result.text) chunks.push(result.text);
      }
      const text = chunks.join('\n').trim();
      if (raw && raw.dataset.dirty !== '1') raw.value = text;
      if (text.length < 2) {
        setStatus(i18n.empty);
        return;
      }
      await fillFromText(raw ? raw.value : text);
      setStatus(i18n.done);
    } catch (err) {
      setStatus(i18n.fail);
    } finally {
      button.disabled = false;
    }
  });

  document.getElementById('ocr-reparse')?.addEventListener('click', async () => {
    await fillFromText(raw ? raw.value : '');
  });

  let romanTimer = 0;
  nameKo?.addEventListener('input', () => {
    window.clearTimeout(romanTimer);
    romanTimer = window.setTimeout(() => suggestRoman(nameKo.value), 350);
  });

  function setStatus(text) {
    if (status) status.textContent = text || '';
  }

  function progressText(message) {
    const state = message?.status || '';
    if (state === 'preparing') return i18n.prep;
    if (state === 'recognizing text') {
      const pct = Math.round((message.progress || 0) * 100);
      return (i18n.read || '') + (pct ? ' ' + pct + '%' : '');
    }
    return i18n.load;
  }

  async function fillFromText(text) {
    if (!text || !text.trim()) {
      setStatus(i18n.empty);
      return;
    }
    const body = new FormData();
    body.set('text', text);
    body.set('_csrf', csrf);
    const response = await fetch(document.body.dataset.parse, {
      method: 'POST',
      body,
      headers: { 'X-CSRF-Token': csrf },
    });
    if (!response.ok) throw new Error('parse');
    const data = await response.json();
    fill('name_ko', data.name_ko);
    fill('name_roman', data.name_roman);
    fill('company', data.company);
    fill('role_title', data.role);
    fill('category', data.category);
    fill('website', data.website);
    fillList('emails', data.emails || []);
    fillList('phones', data.phones || []);
    fillSocials(data.socials || []);
    showAlts(data.alternates || []);
    if (nameRoman && data.name_roman && data.romanization_rr && data.name_roman !== data.romanization_rr) {
      nameRoman.dataset.dirty = '1';
    }
    setStatus(i18n.done);
  }

  async function suggestRoman(value) {
    if (!nameRoman || nameRoman.dataset.dirty === '1' || !value.trim()) return;
    const body = new FormData();
    body.set('name_ko', value);
    body.set('_csrf', csrf);
    const response = await fetch(document.body.dataset.roman, {
      method: 'POST',
      body,
      headers: { 'X-CSRF-Token': csrf },
    });
    if (!response.ok || nameRoman.dataset.dirty === '1') return;
    const data = await response.json();
    if (data.rr && nameRoman.dataset.dirty !== '1') nameRoman.value = data.rr;
    showAlts(data.alternates || []);
  }

  function fill(key, value) {
    const el = document.querySelector('[data-fill="' + key + '"]');
    if (!el || el.dataset.dirty === '1' || !value) return;
    el.value = value;
  }

  function fillList(name, values) {
    const box = document.querySelector('[data-repeater="' + name + '"]');
    if (!box) return;
    const inputs = () => [...box.querySelectorAll('[data-list]')];
    if (inputs().some((el) => el.dataset.dirty === '1')) return;
    while (inputs().length < values.length && inputs().length < 8) addRow(box);
    inputs().forEach((el, index) => {
      el.value = values[index] || '';
    });
  }

  function fillSocials(socials) {
    const box = document.querySelector('[data-repeater="socials"]');
    if (!box) return;
    const rows = () => [...box.querySelectorAll('.repeat')];
    if (rows().some((row) => row.querySelector('input')?.dataset.dirty === '1')) return;
    while (rows().length < socials.length && rows().length < 8) addRow(box);
    rows().forEach((row, index) => {
      const item = socials[index];
      const select = row.querySelector('select');
      const input = row.querySelector('input');
      if (!item) {
        if (input) input.value = '';
        return;
      }
      if (select) select.value = item.network || 'other';
      if (input) input.value = item.handle || '';
    });
  }

  function showAlts(list) {
    const box = document.getElementById('roman-alts');
    const hint = document.getElementById('roman-hint');
    if (!box) return;
    box.innerHTML = '';
    const unique = [...new Set((list || []).filter(Boolean))];
    if (hint) hint.hidden = unique.length === 0;
    unique.forEach((alt) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.textContent = alt;
      button.addEventListener('click', () => {
        if (!nameRoman) return;
        nameRoman.value = alt;
        nameRoman.dataset.dirty = '1';
      });
      box.appendChild(button);
    });
  }

  function addRow(box) {
    const row = box.querySelector('.repeat');
    if (!row || box.querySelectorAll('.repeat').length >= 8) return;
    const clone = row.cloneNode(true);
    clone.querySelectorAll('input').forEach((input) => {
      input.value = '';
      delete input.dataset.dirty;
    });
    const anchor = box.querySelector('[data-add]');
    box.insertBefore(clone, anchor);
  }

  function preview(shot, file) {
    const img = shot.querySelector('img');
    const empty = shot.querySelector('.shot-empty');
    if (!img) return;
    if (shot.dataset.url) URL.revokeObjectURL(shot.dataset.url);
    const url = URL.createObjectURL(file);
    shot.dataset.url = url;
    img.hidden = false;
    img.alt = file.name;
    img.src = url;
    if (empty) empty.hidden = true;
  }
})();
