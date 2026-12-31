document.addEventListener('DOMContentLoaded', function() {
  const toastBox = document.getElementById('homeToast');
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  let toastTimer;

  function toast(message) {
    if (!toastBox) { return; }
    toastBox.textContent = message;
    toastBox.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function() { toastBox.hidden = true; }, 3500);
  }

  function post(url, body) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify(body)
    });
  }

  // Speed: tells a moving row when it comes near the screen (true) and when it is far away again (false),
  // so rows nobody can see cost nothing
  function watchNear(el, callback) {
    if (!('IntersectionObserver' in window)) { callback(true); return; }
    new IntersectionObserver(function(entries) {
      callback(entries[entries.length - 1].isIntersecting);
    }, { rootMargin: '400px 0px' }).observe(el);
  }

  // Header menus (and the search field) close when something else is clicked
  document.addEventListener('click', function(event) {
    document.querySelectorAll('.mh-menu[open], .mh-categories[open], .mh-search-menu[open]').forEach(function(menu) {
      if (!menu.contains(event.target)) { menu.open = false; }
    });
  });

  // Categories menu: the arrow opens a category's subcategories (phones; on larger screens hover and focus do it)
  document.querySelectorAll('.mh-subcats-toggle').forEach(function(button) {
    button.addEventListener('click', function() {
      button.setAttribute('aria-expanded', button.parentNode.classList.toggle('open') ? 'true' : 'false');
    });
  });

  // Header search: the cursor goes straight into the field; Esc closes it.
  // On the search results page the page already has a search field, so the button jumps to that instead.
  const pageSearch = document.querySelector('#resultsSearch input');
  document.querySelectorAll('.mh-search-menu').forEach(function(menu) {
    const field = menu.querySelector('input');
    if (pageSearch) {
      menu.querySelector('summary').addEventListener('click', function(event) {
        event.preventDefault();
        pageSearch.scrollIntoView({ behavior: 'smooth', block: 'center' });
        pageSearch.focus({ preventScroll: true });
        pageSearch.select();
      });
    }
    menu.addEventListener('toggle', function() {
      if (menu.open) { field.focus(); field.select(); }
    });
    menu.addEventListener('keydown', function(event) {
      if (event.key === 'Escape') { menu.open = false; menu.querySelector('summary').focus(); }
    });
  });

  // A message left by the last page, e.g. a photo that couldn't be read
  if (toastBox && toastBox.dataset.message) { toast(toastBox.dataset.message); }

  // Things that arrive later
  document.querySelectorAll('[data-soon]').forEach(function(button) {
    button.addEventListener('click', function() { toast(this.dataset.soon); });
  });

  const searchInput = document.getElementById('homeSearch');
  document.querySelectorAll('[data-focus-search]').forEach(function(button) {
    button.addEventListener('click', function() { searchInput.focus(); });
  });

  // Voice search, where the browser supports it
  const voiceButton = document.getElementById('voiceSearch');
  if (voiceButton) {
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    let listening = null;
    if (!Recognition) {
      voiceButton.addEventListener('click', function() { toast('Voice search isn\'t available in this browser.'); });
    } else {
      voiceButton.addEventListener('click', function() {
        if (listening) { listening.stop(); return; } // a second press ends it
        const recognition = new Recognition();
        recognition.lang = 'en-US'; // product names are in English
        recognition.interimResults = true; // the words appear while they are spoken
        recognition.onstart = function() {
          listening = recognition;
          voiceButton.classList.add('listening');
          toast('Listening... say what you are looking for.');
        };
        recognition.onend = function() {
          listening = null;
          voiceButton.classList.remove('listening');
        };
        recognition.onerror = function(event) {
          if (event.error === 'aborted') { return; }
          if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
            toast('Please allow the microphone for this website, then try again.');
          } else if (event.error === 'audio-capture') {
            toast('No microphone was found on this device.');
          } else if (event.error === 'network') {
            toast('Voice search needs an internet connection. Please type your search.');
          } else {
            toast('We couldn\'t hear that. Please try again or type your search.');
          }
        };
        recognition.onresult = function(event) {
          const words = Array.from(event.results).map(function(result) { return result[0].transcript; }).join('').trim();
          searchInput.value = words.slice(0, 100);
          if (words && event.results[event.results.length - 1].isFinal) { searchInput.form.requestSubmit(); }
        };
        recognition.start();
      });
    }
  }

  // Search with a picture: made smaller first (phone photos are large), then sent to find the product
  const photoForm = document.getElementById('homePhotoForm');
  if (photoForm) {
    const photoInput = photoForm.elements.photo;
    const photoButtons = document.querySelectorAll('[data-photo-search]');
    const photoBusy = function(busy) {
      photoButtons.forEach(function(button) { button.disabled = busy; });
    };
    photoButtons.forEach(function(button) {
      button.addEventListener('click', function() { photoInput.click(); });
    });
    photoInput.addEventListener('change', async function() {
      const file = photoInput.files[0];
      if (!file) { return; }
      photoBusy(true);
      toast('Looking for your product...');
      let ready = /^image\/(jpeg|png|webp)$/.test(file.type) && file.size <= 8 * 1024 * 1024;
      try {
        const picture = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, 1000 / Math.max(picture.width, picture.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(picture.width * scale));
        canvas.height = Math.max(1, Math.round(picture.height * scale));
        const pen = canvas.getContext('2d');
        pen.fillStyle = '#fff'; // see-through pictures get a white background
        pen.fillRect(0, 0, canvas.width, canvas.height);
        pen.drawImage(picture, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise(function(done) { canvas.toBlob(done, 'image/jpeg', 0.9); });
        const small = new DataTransfer();
        small.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
        photoInput.files = small.files;
        ready = true;
      } catch (e) { /* the browser can't open it: send the picture as it is, if the server can read it */ }
      if (ready) {
        photoForm.submit();
      } else {
        photoForm.reset();
        photoBusy(false);
        toast('Please choose a photo (JPG, PNG or WEBP) of 8 MB or smaller.');
      }
    });
    // Back from the results: ready for another picture
    window.addEventListener('pageshow', function(event) {
      if (event.persisted) { photoForm.reset(); photoBusy(false); }
    });
  }

  // New arrivals: every few seconds the row slides on by a full set of cards (5 on a
  // desktop screen, fewer on smaller ones), looping back to the start. A card that
  // leaves on the left joins the end of the row, with copies added when too few
  // products would otherwise leave a gap.
  // The same carousel runs New Arrivals and Featured Products.
  function setupCarousel(name) {
    const track = document.getElementById(name + 'Track');
    if (!track || track.children.length < 2) { return; }
    const prev = document.getElementById(name + 'Prev');
    const next = document.getElementById(name + 'Next');
    const dotsBox = document.getElementById(name + 'Dots');
    const carousel = track.closest('.mh-carousel');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const products = Array.from(track.children);
    const count = products.length;
    const SLIDE_EVERY_MS = 5000;
    let offset = 0;
    let nudge = 0; // distance still to travel after a slide
    let stepSize = 0;
    let perSlide = 0;
    let pages = 1;
    let page = 0;
    let lastSlide = Date.now();
    let hovering = false;
    let touching = false;
    let near = false; // on the screen, or almost
    let moving = false;
    let lastFrame = null;

    products.forEach(function(card, i) {
      card.dataset.slide = i;
    });

    function addCopy() {
      products.forEach(function(card) {
        const copy = card.cloneNode(true);
        copy.setAttribute('aria-hidden', 'true');
        copy.querySelectorAll('a, button').forEach(function(el) { el.tabIndex = -1; });
        track.appendChild(copy);
      });
    }

    function refreshDots() {
      Array.from(dotsBox.children).forEach(function(dot, i) {
        dot.classList.toggle('active', i === page);
        dot.setAttribute('aria-current', i === page ? 'true' : 'false');
      });
    }

    function buildDots() {
      dotsBox.innerHTML = '';
      if (pages < 2) { return; }
      for (let i = 0; i < pages; i++) {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.setAttribute('aria-label', 'Show set ' + (i + 1) + ' of ' + pages);
        dot.addEventListener('click', function() { goToPage(i, i < page ? -1 : 1); });
        dotsBox.appendChild(dot);
      }
      refreshDots();
    }

    function measure() {
      if (!near) { return; } // measured when it comes near the screen
      const width = track.children[0].getBoundingClientRect().width;
      if (width <= 0) { return; } // hidden for now: keep the last measurement
      const styles = getComputedStyle(track);
      const gap = parseFloat(styles.columnGap) || 0;
      const inner = track.clientWidth - parseFloat(styles.paddingLeft) - parseFloat(styles.paddingRight);
      stepSize = width + gap;
      const fits = Math.max(1, Math.floor((inner + gap + 1) / stepSize));

      if (fits !== perSlide) {
        perSlide = fits;
        pages = count > perSlide ? Math.ceil(count / perSlide) : 1;
        page = 0;
        dotsBox.hidden = pages < 2;
        buildDots();
      }
      // Always enough cards to fill the row while it moves
      while (track.children.length * stepSize < track.clientWidth + stepSize * (perSlide + 1)) { addCopy(); }
      // Back to the start of the current set, in case the card size changed
      nudge = 0;
      offset = 0;
      const start = page * perSlide;
      let guard = track.children.length;
      while (Number(track.children[0].dataset.slide) !== start && guard-- > 0) {
        track.appendChild(track.children[0]);
      }
      track.style.setProperty('--shift', '0px');
    }

    // Moves to a set of cards, forwards or backwards, always the short way round the loop
    function goToPage(target, direction) {
      if (pages < 2 || target === page) { return; }
      const from = page * perSlide;
      const to = target * perSlide;
      const cards = direction > 0 ? (to - from + count) % count : (from - to + count) % count;
      nudge += direction * cards * stepSize;
      page = target;
      lastSlide = Date.now();
      refreshDots();
      startMoving();
    }

    // With no more products than fit in the row, it still slides, round to the same products
    function slideRound(direction) {
      nudge += direction * perSlide * stepSize;
      lastSlide = Date.now();
      startMoving();
    }

    function slideNext() {
      if (pages < 2) { slideRound(1); } else { goToPage((page + 1) % pages, 1); }
    }

    function slidePrev() {
      if (pages < 2) { slideRound(-1); } else { goToPage((page - 1 + pages) % pages, -1); }
    }

    function isHeld() {
      return hovering || touching || carousel.querySelector(':focus-visible') !== null;
    }

    function place() {
      if (stepSize <= 0) { return; }
      while (offset >= stepSize) {
        track.appendChild(track.children[0]);
        offset -= stepSize;
      }
      while (offset < 0) {
        track.insertBefore(track.children[track.children.length - 1], track.children[0]);
        offset += stepSize;
      }
      track.style.setProperty('--shift', (-offset) + 'px');
    }

    function frame(now) {
      const seconds = lastFrame === null ? 0 : Math.min((now - lastFrame) / 1000, 0.05);
      lastFrame = now;
      if (nudge !== 0) {
        const part = reducedMotion || Math.abs(nudge) < 0.5 ? nudge : nudge * Math.min(1, seconds * 6);
        offset += part;
        nudge -= part;
        if (nudge === 0) { offset = Math.round(offset / stepSize) * stepSize; } // land exactly on a card
        place();
      }
      if (nudge !== 0) { requestAnimationFrame(frame); } else { moving = false; }
    }

    // Runs only while the row slides
    function startMoving() {
      if (moving) { return; }
      moving = true;
      lastFrame = null;
      requestAnimationFrame(frame);
    }

    next.addEventListener('click', slideNext);
    prev.addEventListener('click', slidePrev);

    // Holds still only while the mouse is on a card, so it can be clicked
    track.addEventListener('pointerenter', function(event) {
      if (event.pointerType === 'mouse') { hovering = true; }
    });
    track.addEventListener('pointerleave', function(event) {
      if (event.pointerType === 'mouse') { hovering = false; }
    });

    // Swipe on touch screens
    let touchX = null;
    let touchY = null;
    track.addEventListener('touchstart', function(event) {
      touchX = event.touches[0].clientX;
      touchY = event.touches[0].clientY;
      touching = true;
    }, { passive: true });
    track.addEventListener('touchend', function(event) {
      touching = false;
      if (touchX === null) { return; }
      const dx = event.changedTouches[0].clientX - touchX;
      const dy = event.changedTouches[0].clientY - touchY;
      touchX = null;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
        if (dx < 0) { slideNext(); } else { slidePrev(); }
      }
    }, { passive: true });
    track.addEventListener('touchcancel', function() { touching = false; touchX = null; }, { passive: true });

    setInterval(function() {
      if (near && !document.hidden && !isHeld() && Date.now() - lastSlide >= SLIDE_EVERY_MS) { slideNext(); }
    }, 250);

    window.addEventListener('resize', measure);
    window.addEventListener('load', measure);
    watchNear(carousel, function(isNear) {
      if (isNear && !near) { near = true; lastSlide = Date.now(); if (stepSize <= 0) { measure(); } }
      near = isNear;
    });
  }
  setupCarousel('arrivals');
  setupCarousel('featured');
  // Category sections (partials/home-category-section)
  document.querySelectorAll('[data-home-carousel]').forEach(function(el) { setupCarousel(el.dataset.homeCarousel); });

  // Search by Category: on computers and tablets the section stays in view while scrolling down moves the row
  // sideways, first category to last. On phones, very low windows or with reduced motion the row is swiped.
  const cats = document.getElementById('homeCategories');
  if (cats) {
    const catsTrack = cats.querySelector('.mh-cats-track');
    const catsViewport = cats.querySelector('.mh-cats-viewport');
    const catsBar = cats.querySelector('.mh-cats-progress span');
    const scrolly = window.matchMedia('(min-width: 768px) and (min-height: 520px) and (prefers-reduced-motion: no-preference)');
    let distance = 0;
    let ticking = false;

    function catsUpdate() {
      ticking = false;
      if (!cats.classList.contains('is-scrolly')) {
        const max = catsViewport.scrollWidth - catsViewport.clientWidth;
        catsBar.style.transform = 'scaleX(' + (max > 0 ? catsViewport.scrollLeft / max : 0) + ')';
        return;
      }
      const progress = distance > 0 ? Math.min(1, Math.max(0, -cats.getBoundingClientRect().top / distance)) : 0;
      catsTrack.style.transform = 'translateX(' + (-progress * distance) + 'px)';
      catsBar.style.transform = 'scaleX(' + progress + ')';
    }

    function catsQueue() {
      if (!ticking) { ticking = true; requestAnimationFrame(catsUpdate); }
    }

    function catsLayout() {
      cats.classList.toggle('is-scrolly', scrolly.matches);
      catsTrack.style.transform = '';
      cats.style.height = '';
      if (scrolly.matches) {
        // The section is as tall as the screen plus the sideways distance, so scrolling through it moves the row end
        // to end (the row fills the screen height while it holds still; see .is-scrolly in home.css)
        distance = Math.max(0, catsTrack.scrollWidth - catsViewport.clientWidth);
        cats.style.height = (window.innerHeight + distance) + 'px';
      }
      catsUpdate();
    }

    // A keyboard user tabbing to a card off to the side: scroll the page to where that card is in view
    catsTrack.addEventListener('focusin', function(e) {
      if (!cats.classList.contains('is-scrolly') || distance <= 0) { return; }
      const card = e.target.closest('.mh-cat');
      if (!card) { return; }
      const progress = Math.min(1, Math.max(0, (card.offsetLeft - catsViewport.clientWidth / 2 + card.offsetWidth / 2) / distance));
      const top = cats.getBoundingClientRect().top + window.scrollY;
      window.scrollTo(0, top + progress * distance);
    });

    window.addEventListener('scroll', catsQueue, { passive: true });
    catsViewport.addEventListener('scroll', catsQueue, { passive: true });
    window.addEventListener('resize', catsLayout);
    window.addEventListener('load', catsLayout); // pictures loaded: widths are final
    if (scrolly.addEventListener) { scrolly.addEventListener('change', catsLayout); }
    catsLayout();
  }

  // Our Brands and Our Clientele: each row of logos moves in a never-ending loop. Every logo is in the row once: the one
  // that leaves on the left goes to the end, so the same logo is never on the screen twice.
  document.querySelectorAll('.mh-logo-row').forEach(function(row) {
    const logos = Array.from(row.children);
    if (!logos.length) { return; }
    const SPEED = 30; // pixels per second
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let offset = 0;
    let ready = false;
    let hovering = false;
    let near = false; // on the screen, or almost
    let moving = false;
    let width = 0; // of the first logo, kept so it isn't measured on every frame
    let lastFrame = null;

    let space = 0; // extra space either side of each logo, when the logos alone don't fill the row

    // Each logo is as wide as its picture (plus the same small space either side), so widths differ
    function firstWidth() {
      return row.children[0].getBoundingClientRect().width + space * 2;
    }

    function measure() {
      if (!near) { return; } // measured when it comes near the screen
      // Every picture has to be there first: their widths decide how the row is filled
      if (!logos.every(function(logo) { return logo.complete; })) { return; }
      const widths = logos.map(function(logo) { return logo.getBoundingClientRect().width; });
      const setWidth = widths.reduce(function(sum, one) { return sum + one; }, 0);
      const rowWidth = row.clientWidth;
      if (setWidth <= 0 || rowWidth <= 0) { return; } // hidden: try again later
      // One or two logos stand still in the middle; three or more are spread so the row is full while one of them leaves
      const still = logos.length < 3;
      const missing = rowWidth + Math.max.apply(null, widths) - setWidth;
      space = still ? 0 : Math.max(0, Math.ceil(missing / (2 * (logos.length - 1))));
      row.classList.toggle('is-still', still);
      row.style.setProperty('--space', space + 'px');
      ready = !still;
      width = firstWidth();
    }

    function move(distance) {
      if (!ready) { return; }
      offset += distance;
      while (width > 0 && offset >= width) {
        row.appendChild(row.children[0]);
        offset -= width;
        width = firstWidth();
      }
      row.style.setProperty('--shift', (-offset) + 'px');
    }

    logos.forEach(function(logo) {
      logo.addEventListener('load', measure);
      logo.addEventListener('error', measure);
    });

    function frame(now) {
      const seconds = lastFrame === null ? 0 : Math.min((now - lastFrame) / 1000, 0.05);
      lastFrame = now;
      if (!near) { moving = false; return; }
      if (!hovering) { move(SPEED * seconds); }
      requestAnimationFrame(frame);
    }

    row.addEventListener('pointerenter', function(event) {
      if (event.pointerType === 'mouse') { hovering = true; }
    });
    row.addEventListener('pointerleave', function(event) {
      if (event.pointerType === 'mouse') { hovering = false; }
    });
    window.addEventListener('resize', measure);
    window.addEventListener('load', measure);
    watchNear(row, function(isNear) {
      near = isNear;
      if (!near) { return; }
      logos.forEach(function(logo) { logo.loading = 'eager'; }); // also the ones still outside the row
      measure();
      if (!reducedMotion && !moving) {
        moving = true;
        lastFrame = null;
        requestAnimationFrame(frame);
      }
    });

    // With reduced motion the row changes one logo at a time, without moving
    if (reducedMotion) {
      setInterval(function() {
        if (near && !hovering && !document.hidden && ready) { move(firstWidth()); }
      }, 3500);
    }
  });

  // Newsletter
  const newsletter = document.getElementById('newsletterForm');
  if (newsletter) {
    const message = document.getElementById('newsletterMsg');
    newsletter.addEventListener('submit', function(event) {
      event.preventDefault();
      const input = newsletter.elements.email;
      message.hidden = false;
      if (!input.checkValidity()) {
        message.textContent = 'Please enter a valid email address.';
        return;
      }
      post(newsletter.dataset.url, { email: input.value.trim() })
        .then(function(response) {
          if (!response.ok) { throw new Error('Request failed'); }
          return response.text();
        })
        .then(function(text) {
          message.textContent = text;
          input.value = '';
        })
        .catch(function() { message.textContent = 'Something went wrong. Please try again.'; });
    });
  }
});
