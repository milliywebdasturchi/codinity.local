(function () {
  document.getElementById('y').textContent = new Date().getFullYear();

  var ru = document.documentElement.lang === 'ru';
  var T = ru ? {
    empty: 'Пожалуйста, заполните хотя бы одно поле: оценку или текст отзыва.',
    sending: 'Отправляется…',
    send: 'Отправить',
    ok: 'Спасибо! Ваш отзыв принят.',
    fail: 'Произошла ошибка. Попробуйте позже.',
    net: 'Нет связи с сервером. Проверьте интернет и попробуйте снова.'
  } : {
    empty: 'Iltimos, kamida bitta maydonni to\'ldiring: baho yoki fikr matni.',
    sending: 'Yuborilmoqda…',
    send: 'Yuborish',
    ok: 'Rahmat! Fikringiz qabul qilindi.',
    fail: 'Xatolik yuz berdi. Keyinroq urinib ko\'ring.',
    net: 'Server bilan aloqa yo\'q. Internetni tekshirib, qayta urinib ko\'ring.'
  };

  var form = document.getElementById('fb');
  var msg = document.getElementById('msg');
  var btn = document.getElementById('send');

  function show(kind, text) {
    msg.className = 'msg ' + kind;
    msg.textContent = text;
    msg.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    msg.className = 'msg';

    var d = new FormData(form);
    d.append('lang', ru ? 'ru' : 'uz');
    var hasText = ['likes', 'issues', 'wishes'].some(function (k) {
      return (d.get(k) || '').trim() !== '';
    });
    if (!hasText && !d.get('rating')) {
      show('err', T.empty);
      return;
    }

    btn.disabled = true;
    btn.textContent = T.sending;

    fetch(form.getAttribute('data-api'), { method: 'POST', body: d, headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (res.ok && res.j.ok) {
          form.reset();
          show('ok', T.ok);
        } else {
          show('err', ru ? T.fail : ((res.j && res.j.error) || T.fail));
        }
      })
      .catch(function () { show('err', T.net); })
      .then(function () {
        btn.disabled = false;
        btn.textContent = T.send;
      });
  });
})();
