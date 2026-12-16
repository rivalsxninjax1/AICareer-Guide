/* AICareer Guide — progressive enhancement. Every form also works without JavaScript. */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var csrf = function () { var m = $('meta[name="csrf-token"]'); return m ? m.content : ''; };
  var loggedIn = document.body && document.body.dataset.user === '1';

  function post(url, data) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf() },
      body: JSON.stringify(data || {})
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: 'Unexpected response (' + r.status + ')' }; })
        .then(function (j) { j._status = r.status; return j; });
    });
  }

  function toast(msg) {
    var t = document.createElement('div');
    t.className = 'toast';
    t.setAttribute('role', 'status');
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 3200);
  }

  // ── Visual values (set via JS because the CSP blocks inline style attributes) ──
  function paint(root) {
    $$('[data-progress]', root).forEach(function (el) { el.style.width = Math.max(0, Math.min(100, +el.dataset.progress || 0)) + '%'; });
    $$('.spark i[data-height]', root).forEach(function (el) { el.style.height = Math.max(6, +el.dataset.height) + '%'; });
    $$('[data-readiness]', root).forEach(paintReadiness);
  }
  function paintReadiness(box) {
    var base = +box.dataset.base, now = +box.dataset.now, target = +box.dataset.target;
    var fill = $('[data-fill]', box), zone = $('[data-target-zone]', box);
    if (fill) fill.style.width = now + '%';
    if (zone) { zone.style.left = now + '%'; zone.style.right = (100 - Math.max(now, target)) + '%'; }
    $$('.mark', box).forEach(function (m) {
      var p = Math.max(4, Math.min(96, +m.dataset.pos));
      m.style.left = p + '%';
    });
    // avoid overlapping labels at the top row (start vs goal)
    var marks = $$('.mark:not(.now)', box);
    if (marks.length === 2 && Math.abs(+marks[0].dataset.pos - +marks[1].dataset.pos) < 12) marks[0].classList.add('hidden');
  }
  paint(document);

  // Profile photos that fail to load (expired Google photo links) fall back to initials.
  $$('img.avatar[data-initials]').forEach(function (img) {
    var swap = function () {
      var span = document.createElement('span');
      span.className = img.className; span.textContent = img.dataset.initials; span.setAttribute('aria-hidden', 'true');
      img.replaceWith(span);
    };
    if (img.complete && img.naturalWidth === 0) swap(); else img.addEventListener('error', swap);
  });

  // ── Navigation & theme ───────────────────────────────────────────────────────
  var navBtn = $('[data-toggle-nav]'), sidebar = $('#sidebar');
  if (navBtn && sidebar) {
    navBtn.addEventListener('click', function () {
      var open = sidebar.classList.toggle('open');
      navBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') sidebar.classList.remove('open'); });
  }
  $$('[data-theme-toggle]').forEach(function (b) {
    var label = $('span', b);
    var sync = function () { if (label) label.textContent = document.documentElement.dataset.theme === 'dark' ? 'Light mode' : 'Dark mode'; };
    sync();
    b.addEventListener('click', function () {
      var next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.theme = next;
      try { localStorage.setItem('theme', next); } catch (e) {}
      sync();
    });
  });

  // ── Confirm, print, dialogs ──────────────────────────────────────────────────
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.dataset && f.dataset.confirm && !window.confirm(f.dataset.confirm)) e.preventDefault();
  }, true);
  $$('[data-print]').forEach(function (b) {
    b.addEventListener('click', function () { $$('details').forEach(function (d) { d.open = true; }); window.print(); });
  });
  $$('[data-open]').forEach(function (b) {
    b.addEventListener('click', function () { var d = document.getElementById(b.dataset.open); if (d) d.showModal(); });
  });
  $$('dialog [data-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
  $$('dialog').forEach(function (d) {
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); }); // click on backdrop
  });

  // ── Learning path: jump to task, open its week ──────────────────────────────
  function revealTask(id) {
    var el = document.getElementById('task-' + id);
    if (!el) return;
    var det = el.closest('details');
    if (det) det.open = true;
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  if (/^#task-\d+$/.test(location.hash)) revealTask(location.hash.slice(6));
  if (/^#unit-\d+$/.test(location.hash)) { var u = $(location.hash); if (u) u.open = true; }
  $$('[data-jump]').forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); history.replaceState(null, '', '#task-' + a.dataset.jump); revealTask(a.dataset.jump); });
  });

  // ── Task status toggles (AJAX) ───────────────────────────────────────────────
  $$('form[data-task-toggle]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var task = form.closest('.task');
      var input = $('input[name="status"]', form);
      var status = input.value;
      var btn = $('button', form);
      btn.disabled = true;
      post(form.action, { status: status }).then(function (res) {
        btn.disabled = false;
        if (!res.ok) { toast(res.error || 'Could not save. Please refresh and try again.'); return; }
        updateTask(task, status);
        updateProgress(res);
        if (status === 'done') toast(res.path && res.path.status === 'completed' ? 'Path complete. Time to re-run your analysis!' : 'Nice work. Task done.');
        // Refresh "Where you left off" when it pointed at the task that just changed.
        var cont = $('[data-continue-id]');
        if (cont && task && cont.dataset.continueId === task.dataset.task) setTimeout(function () { location.reload(); }, 900);
      }).catch(function () { btn.disabled = false; toast('You seem to be offline. Try again.'); });
    });
  });

  function updateTask(task, status) {
    if (!task) return;
    task.classList.toggle('is-done', status === 'done');
    task.classList.toggle('is-progress', status === 'in_progress');
    var main = $('form[data-task-toggle] input[name="status"]', task);
    var check = $('.task-check', task);
    if (main && check) {
      var title = $('.task-title', task).textContent;
      main.value = status === 'done' ? 'todo' : 'done';
      check.setAttribute('aria-pressed', status === 'done' ? 'true' : 'false');
      check.setAttribute('aria-label', (status === 'done' ? 'Mark as not done: ' : 'Mark as done: ') + title);
    }
    if (status !== 'todo') {
      var play = $$('form[data-task-toggle]', task)[1];
      if (play) play.remove();
    }
  }

  function updateProgress(res) {
    if (res.unit) {
      var box = $('[data-unit-box="' + res.unit.id + '"]');
      if (box) {
        var bar = $('[data-unit-bar]', box);
        if (bar) { bar.dataset.progress = res.unit.percent; paint(box); bar.parentElement.classList.toggle('done', res.unit.percent >= 100); }
        var c = $('[data-unit-count]', box);
        if (c) c.textContent = res.unit.tasks_done + '/' + res.unit.tasks_total;
      }
    }
    if (res.module) {
      var mod = $('[data-module="' + res.module.id + '"]');
      if (mod) {
        var p = $('[data-module-pct]', mod);
        if (p) p.textContent = res.module.percent + '%';
        mod.classList.toggle('complete', res.module.percent >= 100);
      }
    }
    if (res.path) {
      ['percent', 'tasks_done', 'tasks_total', 'hours_done'].forEach(function (k) {
        var el = $('[data-stat="' + k + '"]');
        if (el) el.textContent = res.path[k] + (k === 'percent' ? '%' : '');
      });
      var r = $('[data-readiness]');
      if (r) {
        r.dataset.now = res.path.readiness;
        var nowLabel = $('[data-now-label]', r);
        if (nowLabel) { nowLabel.dataset.pos = res.path.readiness; nowLabel.textContent = 'Now ' + res.path.readiness; }
        paintReadiness(r);
      }
    }
    var s = $('[data-stat="streak"]');
    if (s && typeof res.streak === 'number') s.textContent = res.streak;
  }

  // ── Edit / add task dialog ───────────────────────────────────────────────────
  var dlgTask = $('#dlg-task');
  if (dlgTask) {
    var form = $('[data-task-form]', dlgTask), del = $('[data-task-delete]', dlgTask);
    var setMode = function (mode) {
      $$('[data-only]', dlgTask).forEach(function (el) { el.classList.toggle('hidden', el.dataset.only !== mode); });
      del.classList.toggle('hidden', mode !== 'edit');
      $('[data-task-form-title]', dlgTask).textContent = mode === 'edit' ? 'Edit task' : 'Add a task';
    };
    $$('[data-edit-task]').forEach(function (b) {
      b.addEventListener('click', function () {
        var t = JSON.parse(b.dataset.editTask);
        form.action = '/tasks/' + t.id;
        del.action = '/tasks/' + t.id + '/delete';
        form.title.value = t.title; form.description.value = t.description; form.type.value = t.type;
        form.estimated_hours.value = t.estimated_hours; form.due_date.value = t.due_date; form.notes.value = t.notes;
        if (form.unit_id) form.unit_id.value = t.unit_id;
        setMode('edit');
        dlgTask.showModal();
      });
    });
    $$('[data-add-task]').forEach(function (b) {
      b.addEventListener('click', function () {
        form.reset();
        form.action = '/units/' + b.dataset.addTask + '/tasks';
        form.type.value = 'practice'; form.estimated_hours.value = 1; form.due_date.value = b.dataset.defaultDue || '';
        setMode('add');
        dlgTask.showModal();
        form.title.focus();
      });
    });
  }

  // ── AI coach for a task (explanation, steps, self-test questions) ────────────
  var dlgCoach = $('#dlg-coach');
  if (dlgCoach) {
    var cBody = $('[data-coach-body]', dlgCoach), cLoad = $('[data-coach-loading]', dlgCoach),
        cErr = $('[data-coach-error]', dlgCoach), cRefresh = $('[data-coach-refresh]', dlgCoach), currentId = null;
    var fillList = function (el, items) {
      el.textContent = '';
      (items || []).forEach(function (t) { var li = document.createElement('li'); li.textContent = t; el.appendChild(li); });
    };
    var render = function (c) {
      $('[data-coach-explain]', dlgCoach).textContent = c.explain;
      fillList($('[data-coach-steps]', dlgCoach), c.steps);
      $('[data-coach-done]', dlgCoach).textContent = c.done_when;
      fillList($('[data-coach-mistakes]', dlgCoach), c.mistakes);
      var tests = $('[data-coach-tests]', dlgCoach);
      tests.textContent = '';
      (c.self_test || []).forEach(function (t, i) {
        var box = document.createElement('div'); box.className = 'selftest';
        var q = document.createElement('p'); var strong = document.createElement('strong');
        strong.textContent = (i + 1) + '. '; q.appendChild(strong); q.appendChild(document.createTextNode(t.q));
        var det = document.createElement('details'); var sum = document.createElement('summary'); sum.textContent = 'Show answer';
        var a = document.createElement('p'); a.textContent = t.a;
        det.appendChild(sum); det.appendChild(a); box.appendChild(q); box.appendChild(det); tests.appendChild(box);
      });
    };
    var load = function (id, refresh) {
      currentId = id;
      cBody.classList.add('hidden'); cErr.classList.add('hidden'); cLoad.classList.remove('hidden'); cRefresh.hidden = true;
      post('/tasks/' + id + '/coach', refresh ? { refresh: '1' } : {}).then(function (r) {
        cLoad.classList.add('hidden');
        if (!r.ok) { cErr.textContent = r.error || 'The coach is unavailable right now.'; cErr.classList.remove('hidden'); return; }
        render(r.coach); cBody.classList.remove('hidden'); cRefresh.hidden = false;
      }).catch(function () { cLoad.classList.add('hidden'); cErr.textContent = 'Connection problem. Try again.'; cErr.classList.remove('hidden'); });
    };
    $$('[data-coach]').forEach(function (b) {
      b.addEventListener('click', function () {
        $('[data-coach-heading]', dlgCoach).textContent = b.dataset.coachTitle || 'Help with this task';
        dlgCoach.showModal();
        load(b.dataset.coach, false);
      });
    });
    cRefresh.addEventListener('click', function () { if (currentId) load(currentId, true); });
  }

  // ── Copy buttons ─────────────────────────────────────────────────────────────
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var input = $(b.dataset.copy);
      if (!input) return;
      input.select();
      var done = function () { toast('Copied.'); };
      if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { document.execCommand('copy'); done(); });
      else { document.execCommand('copy'); done(); }
    });
  });

  // ── Rename month / week ──────────────────────────────────────────────────────
  var dlgRename = $('#dlg-rename');
  if (dlgRename) {
    var rf = $('[data-rename-form]', dlgRename), sub = $('#r-sub', dlgRename);
    $$('[data-rename]').forEach(function (b) {
      b.addEventListener('click', function (e) {
        e.preventDefault();
        var d = JSON.parse(b.dataset.rename);
        rf.action = d.action;
        $('[data-rename-heading]', dlgRename).textContent = 'Edit ' + d.label.toLowerCase();
        $('[data-rename-sublabel]', dlgRename).textContent = d.subName === 'goal' ? 'Goal' : 'Focus';
        rf.title.value = d.title;
        sub.name = d.subName; sub.value = d.sub;
        dlgRename.showModal();
      });
    });
  }

  // ── Report building: drive the step-by-step generation ───────────────────────
  var build = $('[data-build]');
  if (build) {
    var id = build.dataset.build, msg = $('[data-build-message]'), bar = $('[data-build-bar]'),
        stepEl = $('[data-build-step]'), totalEl = $('[data-build-total]'), failures = 0;
    var tick = function () {
      post('/reports/' + id + '/step').then(function (s) {
        if (s._status === 401) { location.href = '/login'; return; }
        if (!s.ok && s.error) { msg.textContent = s.error; failures++; return setTimeout(tick, 8000); }
        failures = 0;
        msg.textContent = s.message;
        stepEl.textContent = s.step; totalEl.textContent = s.total;
        bar.dataset.progress = Math.round(s.step / Math.max(1, s.total) * 100); paint(build);
        if (s.status === 'ready' || s.status === 'failed' || s.status === 'missing') { location.reload(); return; }
        if (s.wait) {
          var left = s.wait;
          var cd = setInterval(function () {
            left--; if (left <= 0) { clearInterval(cd); tick(); return; }
            msg.textContent = s.message.replace(/\d+s…$/, left + 's…');
          }, 1000);
          return;
        }
        setTimeout(tick, 400);
      }).catch(function () {
        failures++;
        msg.textContent = 'Connection problem. Retrying…';
        setTimeout(tick, Math.min(30000, 3000 * failures));
      });
    };
    tick();
  }

  // ── Analyse form: prevent double submit ──────────────────────────────────────
  $$('[data-analyze-form]').forEach(function (f) {
    f.addEventListener('submit', function () { var b = $('button[type="submit"]', f); setTimeout(function () { b.disabled = true; b.textContent = 'Starting…'; }, 0); });
  });

  // ── Profile: CV / LinkedIn file → text, entirely in the browser ─────────────
  // The file never leaves the device: only the text the person sees (and can edit) is saved.
  $$('[data-doc-text]').forEach(function (ta) {
    var c = document.getElementById(ta.getAttribute('data-counter'));
    if (c) ta.addEventListener('input', function () { c.textContent = ta.value.length; });
  });

  function pdfText(buf) {
    return import('/assets/vendor/pdfjs/pdf.min.mjs').then(function (pdfjs) {
      pdfjs.GlobalWorkerOptions.workerSrc = '/assets/vendor/pdfjs/pdf.worker.min.mjs';
      return pdfjs.getDocument({ data: buf, isEvalSupported: false, disableFontFace: true }).promise;
    }).then(function (doc) {
      var pages = [], chain = Promise.resolve();
      for (var i = 1; i <= Math.min(doc.numPages, 15); i++) {
        (function (n) {
          chain = chain.then(function () { return doc.getPage(n); }).then(function (page) { return page.getTextContent(); }).then(function (tc) {
            var out = '', lastY = null;
            tc.items.forEach(function (it) {
              var y = it.transform ? Math.round(it.transform[5]) : null;
              if (lastY !== null && y !== lastY) out += '\n';
              out += it.str;
              if (it.hasEOL) out += '\n';
              lastY = y;
            });
            pages.push(out);
          });
        })(i);
      }
      return chain.then(function () { return pages.join('\n\n').replace(/Page \d+ of \d+/g, ''); });
    });
  }

  // .docx is a zip file: find word/document.xml through the zip's central directory, inflate it
  // with the browser's built-in DecompressionStream, then read paragraph text from the XML.
  function docxText(buf) {
    var v = new DataView(buf), eocd = -1;
    for (var i = buf.byteLength - 22; i >= Math.max(0, buf.byteLength - 65557); i--) {
      if (v.getUint32(i, true) === 0x06054b50) { eocd = i; break; }
    }
    if (eocd < 0) return Promise.reject(new Error('not a zip'));
    var count = v.getUint16(eocd + 10, true), p = v.getUint32(eocd + 16, true), dec = new TextDecoder();
    for (var n = 0; n < count && p + 46 <= buf.byteLength; n++) {
      if (v.getUint32(p, true) !== 0x02014b50) break;
      var method = v.getUint16(p + 10, true), size = v.getUint32(p + 20, true);
      var nameLen = v.getUint16(p + 28, true), extraLen = v.getUint16(p + 30, true), commentLen = v.getUint16(p + 32, true);
      var local = v.getUint32(p + 42, true);
      var name = dec.decode(new Uint8Array(buf, p + 46, nameLen));
      if (name === 'word/document.xml') {
        var start = local + 30 + v.getUint16(local + 26, true) + v.getUint16(local + 28, true);
        var data = new Uint8Array(buf, start, size);
        var xmlPromise = method === 0 ? Promise.resolve(dec.decode(data))
          : method === 8 && window.DecompressionStream
            ? new Response(new Blob([data]).stream().pipeThrough(new DecompressionStream('deflate-raw'))).text()
            : Promise.reject(new Error('unsupported'));
        return xmlPromise.then(function (xml) {
          var doc = new DOMParser().parseFromString(xml, 'application/xml');
          var W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main', lines = [];
          Array.prototype.forEach.call(doc.getElementsByTagNameNS(W, 'p'), function (para) {
            var line = '';
            Array.prototype.forEach.call(para.getElementsByTagNameNS(W, '*'), function (el) {
              if (el.localName === 't') line += el.textContent;
              else if (el.localName === 'tab') line += ' ';
              else if (el.localName === 'br') line += '\n';
            });
            lines.push(line);
          });
          return lines.join('\n');
        });
      }
      p += 46 + nameLen + extraLen + commentLen;
    }
    return Promise.reject(new Error('no document'));
  }

  $$('[data-doc-input]').forEach(function (input) {
    var ta = document.getElementById(input.getAttribute('data-doc-input'));
    var status = document.getElementById(input.getAttribute('data-status'));
    var counter = ta && document.getElementById(ta.getAttribute('data-counter'));
    if (!ta || !status) return;
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) return;
      var name = file.name.toLowerCase();
      if (file.size > 10 * 1024 * 1024) { status.textContent = 'That file is larger than 10 MB.'; return; }
      if (/\.doc$/.test(name)) { status.textContent = 'Old .doc files cannot be read. In Word, use File > Save As > .docx or PDF, then try again.'; return; }
      var isPdf = /\.pdf$/.test(name) || file.type === 'application/pdf';
      var isDocx = /\.docx$/.test(name);
      if (!isPdf && !isDocx) { status.textContent = 'Please choose a PDF or Word (.docx) file.'; return; }
      status.textContent = 'Reading your file on this device…';
      file.arrayBuffer().then(function (buf) { return isPdf ? pdfText(buf) : docxText(buf); }).then(function (text) {
        text = text.replace(/[ \t]+/g, ' ').replace(/\n{3,}/g, '\n\n').trim();
        if (text.length < 50) { status.textContent = 'No text found in that file (it may be a scanned image). Paste your text instead.'; return; }
        ta.value = text.slice(0, 20000);
        if (counter) counter.textContent = ta.value.length;
        input.value = '';
        status.textContent = 'Read ' + file.name + '. The file was not uploaded. Check the text, remove anything private (phone, address), then save.';
      }).catch(function () { status.textContent = 'Could not read that file. Paste the text instead.'; });
    });
  });

  // ── Role picker: "Other" shows a box to type any role + its field ───────────
  $$('[data-role-select]').forEach(function (sel) {
    var box = document.getElementById(sel.getAttribute('data-role-select'));
    if (!box) return;
    var sync = function () {
      var other = sel.value === '__other';
      box.hidden = !other;
      $$('input, select', box).forEach(function (el) { el.required = other; });
    };
    sel.addEventListener('change', sync);
    sync();
  });

  // ── Time zone helper ─────────────────────────────────────────────────────────
  var tzSel = $('[data-timezone]');
  if (tzSel) {
    var device = '';
    try { device = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
    // Browsers sometimes report old names (e.g. Chrome: "Asia/Katmandu"); map them to the official ones.
    var aliases = { 'Asia/Katmandu': 'Asia/Kathmandu', 'Asia/Calcutta': 'Asia/Kolkata', 'Asia/Saigon': 'Asia/Ho_Chi_Minh',
      'Asia/Rangoon': 'Asia/Yangon', 'Asia/Dacca': 'Asia/Dhaka', 'Asia/Thimbu': 'Asia/Thimphu', 'Europe/Kiev': 'Europe/Kyiv',
      'America/Buenos_Aires': 'America/Argentina/Buenos_Aires', 'Pacific/Truk': 'Pacific/Chuuk' };
    if (aliases[device]) device = aliases[device];
    var hasOption = $$('option', tzSel).some(function (o) { return o.value === device || o.textContent === device; });
    var hint = $('[data-tz-hint]');
    if (device && hasOption && device !== tzSel.dataset.current && hint) {
      hint.textContent = 'Your device uses ' + device + '. ';
      var use = document.createElement('button');
      use.type = 'button'; use.className = 'link-btn'; use.textContent = 'Use it';
      use.addEventListener('click', function () { tzSel.value = device; hint.textContent = 'Set to ' + device + '. Remember to save.'; });
      hint.appendChild(use);
    }
  }

  // ── Service worker + push notifications ──────────────────────────────────────
  var swReady = null;
  if ('serviceWorker' in navigator && loggedIn) {
    swReady = navigator.serviceWorker.register('/sw.js', { scope: '/' }).then(function () { return navigator.serviceWorker.ready; }).catch(function () { return null; });
  }

  function b64ToBytes(b64) {
    var pad = '='.repeat((4 - b64.length % 4) % 4);
    var raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    var arr = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) arr[i] = raw.charCodeAt(i);
    return arr;
  }

  var pushBox = $('[data-push-box]');
  if (pushBox) {
    var st = $('[data-push-status]', pushBox), en = $('[data-push-enable]', pushBox), dis = $('[data-push-disable]', pushBox), test = $('[data-push-test]', pushBox);
    var show = function (el, on) { el.hidden = !on; };
    var refresh = function () {
      if (!swReady || !('PushManager' in window) || !('Notification' in window)) {
        st.textContent = 'This browser doesn\'t support push notifications. On iPhone, add the site to your Home Screen first.';
        return;
      }
      swReady.then(function (reg) {
        if (!reg) { st.textContent = 'Notifications need a secure (https) connection.'; return; }
        return reg.pushManager.getSubscription().then(function (sub) {
          var perm = Notification.permission;
          if (perm === 'denied') { st.textContent = 'Notifications are blocked for this site. Allow them in your browser\'s site settings.'; show(en, false); show(dis, false); show(test, false); return; }
          st.textContent = sub ? 'On for this device.' : 'Off for this device.';
          show(en, !sub); show(dis, !!sub); show(test, !!sub);
        });
      });
    };
    en.addEventListener('click', function () {
      en.disabled = true;
      Notification.requestPermission().then(function (perm) {
        if (perm !== 'granted') { en.disabled = false; refresh(); return; }
        return Promise.all([swReady, fetch('/push/key', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); })])
          .then(function (v) {
            return v[0].pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ToBytes(v[1].key) });
          })
          .then(function (sub) { return post('/push/subscribe', { subscription: sub.toJSON() }); })
          .then(function (res) { en.disabled = false; toast(res.ok ? 'Notifications are on.' : (res.error || 'Could not turn on notifications.')); refresh(); });
      }).catch(function () { en.disabled = false; toast('Could not turn on notifications in this browser.'); refresh(); });
    });
    dis.addEventListener('click', function () {
      swReady.then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
        if (!sub) return refresh();
        var ep = sub.endpoint;
        return sub.unsubscribe().then(function () { return post('/push/unsubscribe', { endpoint: ep }); }).then(function () { toast('Notifications turned off for this device.'); refresh(); });
      });
    });
    test.addEventListener('click', function () {
      post('/push/test').then(function (r) { toast(r.ok ? (r.sent ? 'Test sent. It should appear in a few seconds.' : 'No device accepted the test. Try turning notifications off and on.') : (r.error || 'Could not send.')); });
    });
    refresh();
  }

  // While the app is open, also show reminders that push could not deliver (e.g. hosts without cron).
  if (loggedIn && swReady && 'Notification' in window && Notification.permission === 'granted') {
    var last = 0;
    try { last = +sessionStorage.getItem('notif-check') || 0; } catch (e) {}
    if (Date.now() - last > 10 * 60 * 1000) {
      try { sessionStorage.setItem('notif-check', String(Date.now())); } catch (e) {}
      fetch('/api/notifications', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok || !d.notifications.length) return;
          swReady.then(function (reg) {
            d.notifications.forEach(function (n) { reg && reg.showNotification(n.title, { body: n.body, icon: '/assets/img/icon-192.png', badge: '/assets/img/badge-72.png', data: { url: n.url }, tag: 'reminder' }); });
          });
        }).catch(function () {});
    }
  }
})();
