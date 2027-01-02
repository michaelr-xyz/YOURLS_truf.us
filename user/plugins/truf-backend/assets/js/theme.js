(function () {
  function initializeTheme() {
    var body = document.body;
    var themeMeta = document.querySelector('meta[name="truf-theme-mode"]');
    var logoUrl = document.querySelector('meta[name="truf-theme-logo"]');
    var navigation = document.querySelector('nav[role="navigation"]');

    if (themeMeta && (themeMeta.content === 'light' || themeMeta.content === 'dark')) {
      localStorage.setItem('truf-admin-theme', themeMeta.content);
    } else if (body.classList.contains('truf-help-page')) {
      var savedTheme = localStorage.getItem('truf-admin-theme');
      if (savedTheme === 'light' || savedTheme === 'dark') {
        body.classList.remove('truf-theme-light', 'truf-theme-dark');
        body.classList.add('truf-theme-' + savedTheme);
      }
    }

    if (body.classList.contains('login')) {
      var login = document.getElementById('login');
      if (login && logoUrl) {
        var loginMark = document.createElement('img');
        loginMark.className = 'truf-login-mark';
        loginMark.src = logoUrl.content;
        loginMark.alt = 'TRUF';
        login.prepend(loginMark);
      }
      return;
    }

    if (!navigation) {
      return;
    }

    var menu = navigation.querySelector('#admin_menu');
    var frontendUrl = document.querySelector('meta[name="truf-theme-frontend"]');

    navigation.setAttribute('aria-label', 'Admin navigation');

    if (logoUrl) {
      var brand = document.createElement('a');
      var mark = document.createElement('img');
      var name = document.createElement('span');

      brand.className = 'truf-brand';
      brand.href = frontendUrl ? frontendUrl.content : '/';
      mark.src = logoUrl.content;
      mark.alt = '';
      mark.width = 32;
      mark.height = 36;
      name.textContent = 'RUF';
      brand.appendChild(mark);
      brand.appendChild(name);
      navigation.insertBefore(brand, navigation.firstChild);
    }

    var newUrlForm = document.getElementById('new_url');
    if (body.classList.contains('index') && newUrlForm) {
      navigation.appendChild(newUrlForm);
    }

    if (menu && !menu.querySelector('.truf-frontend-link')) {
      var item = document.createElement('li');
      var link = document.createElement('a');

      item.className = 'truf-frontend-link';
      link.href = frontendUrl ? frontendUrl.content : '/';
      link.textContent = 'Frontend site';
      item.appendChild(link);
      menu.appendChild(item);
    }

    var toggle = document.createElement('button');
    toggle.className = 'truf-menu-toggle';
    toggle.type = 'button';
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', 'Open admin navigation');
    toggle.textContent = 'Menu';
    navigation.parentNode.insertBefore(toggle, navigation);

    toggle.addEventListener('click', function () {
      var isOpen = body.classList.toggle('truf-nav-open');
      toggle.setAttribute('aria-expanded', String(isOpen));
      toggle.setAttribute('aria-label', isOpen ? 'Close admin navigation' : 'Open admin navigation');
    });

    if (menu) {
      menu.addEventListener('click', function (event) {
        if (event.target.closest('a')) {
          body.classList.remove('truf-nav-open');
          toggle.setAttribute('aria-expanded', 'false');
          toggle.setAttribute('aria-label', 'Open admin navigation');
        }
      });
    }

    window.addEventListener('resize', function () {
      if (window.innerWidth > 900) {
        body.classList.remove('truf-nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open admin navigation');
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeTheme);
  } else {
    initializeTheme();
  }
})();
