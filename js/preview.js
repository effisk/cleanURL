/*global dotclear */
'use strict';

// Shows, under the title, the URL the entry will get when saved.
dotclear.ready(() => {
  const data = dotclear.getData('cleanurl');
  const title = document.getElementById('post_title');
  if (!data || !title) return;

  const url = document.getElementById('post_url');
  const dt = document.getElementById('post_dt');
  const id = new URLSearchParams(window.location.search).get('id') || '0';

  const line = document.createElement('p');
  line.className = 'form-note cleanurl-preview';
  line.setAttribute('aria-live', 'polite');
  const label = document.createElement('span');
  label.textContent = `${data.msg.label} `;
  const code = document.createElement('code');
  const how = document.createElement('span');
  line.append(label, code, how);
  title.closest('p, div')?.after(line);

  let timer = null;
  let last = '';

  const update = () => {
    const params = {
      title: title.value,
      url: url ? url.value : '',
      dt: dt ? dt.value : '',
      id,
      type: data.type,
    };
    const key = JSON.stringify(params);
    if (key === last) return;
    last = key;
    if (params.title.trim() === '' && params.url.trim() === '') {
      line.hidden = true;
      return;
    }
    dotclear.jsonServicesGet(
      'cleanUrlPreview',
      (payload) => {
        if (key !== last) return; // a newer request is on its way
        if (!payload.active) {
          line.hidden = true;
          return;
        }
        line.hidden = false;
        code.textContent = payload.public || payload.url;
        how.textContent = data.msg[payload.from] ? ` (${data.msg[payload.from]})` : '';
      },
      params,
      () => {
        line.hidden = false;
        code.textContent = '';
        how.textContent = data.msg.error;
      },
    );
  };

  const later = () => {
    clearTimeout(timer);
    timer = setTimeout(update, 400);
  };

  for (const field of [title, url, dt]) {
    if (!field) continue;
    field.addEventListener('input', later);
    field.addEventListener('change', later);
  }
  update();
});
