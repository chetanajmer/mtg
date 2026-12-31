// The homepage's AI shopping assistant. A question in the hero search ("Do you deliver to Oman?") goes to
// /assistant/ask and its answer, with product cards, is shown in a chat panel. Product names and other short
// searches open the normal search results, as does everything when the assistant isn't available: the form
// then has no data-assistant (home.blade.php).
document.addEventListener('DOMContentLoaded', function() {
  const heroForm = document.querySelector('.mh-hero form[data-assistant]');
  const panel = document.getElementById('shopAssistant');
  if (!heroForm || !panel) { return; }

  const heroInput = heroForm.querySelector('input[name="q"]');
  const log = document.getElementById('shopAssistantLog');
  const form = document.getElementById('shopAssistantForm');
  const input = document.getElementById('shopAssistantInput');
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  let busy = false;
  let fresh = true; // the next question starts a new conversation on the server

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) { node.className = className; }
    if (text !== undefined) { node.textContent = text; }
    return node;
  }

  // The model's reply as safe HTML: text only, with **bold**, "- " list lines and links to this website
  function addInline(parent, text) {
    const pattern = /\*\*([^*]+)\*\*|(https?:\/\/[^\s)]+)/g;
    let last = 0;
    let match;
    while ((match = pattern.exec(text))) {
      parent.appendChild(document.createTextNode(text.slice(last, match.index)));
      if (match[1]) {
        parent.appendChild(el('strong', '', match[1]));
      } else {
        const url = match[2].replace(/[.,;:]+$/, '');
        let local = false;
        try { local = new URL(url).origin === window.location.origin; } catch (e) { local = false; }
        if (local) {
          const link = el('a', '', url.replace(window.location.origin, '') || '/');
          link.href = url;
          parent.appendChild(link);
        } else {
          parent.appendChild(document.createTextNode(url));
        }
        parent.appendChild(document.createTextNode(match[2].slice(url.length)));
      }
      last = pattern.lastIndex;
    }
    parent.appendChild(document.createTextNode(text.slice(last)));
  }

  function renderAnswer(text) {
    const box = el('div', 'mh-ai-text');
    let list = null;
    text.split(/\n/).forEach(function(line) {
      const item = line.match(/^\s*[-*•]\s+(.*)$/);
      if (item) {
        if (!list) { list = el('ul'); box.appendChild(list); }
        const li = el('li');
        addInline(li, item[1]);
        list.appendChild(li);
        return;
      }
      list = null;
      if (line.trim() === '') { return; }
      const p = el('p');
      addInline(p, line);
      box.appendChild(p);
    });
    return box;
  }

  function renderCards(products) {
    const grid = el('div', 'mh-ai-cards');
    products.forEach(function(product) {
      const card = el('a', 'mh-ai-card');
      card.href = product.url;
      const picture = el('span', 'mh-ai-card-img');
      if (product.image) {
        const img = el('img');
        img.src = product.image;
        img.alt = '';
        img.loading = 'lazy';
        picture.appendChild(img);
      } else {
        picture.appendChild(el('i', 'bi bi-gift'));
      }
      card.appendChild(picture);
      card.appendChild(el('strong', '', product.name));
      card.appendChild(el('span', 'mh-ai-card-meta', (product.sku ? product.sku + ' · ' : '') + 'MOQ ' + product.moq));
      card.appendChild(el('span', 'mh-ai-card-price', 'AED ' + product.price));
      grid.appendChild(card);
    });
    return grid;
  }

  function scrollToEnd() { log.scrollTop = log.scrollHeight; }

  function open() {
    panel.hidden = false;
    document.body.style.overflow = 'hidden';
  }

  function close() {
    panel.hidden = true;
    document.body.style.overflow = '';
    heroInput.focus();
  }

  function ask(question) {
    if (busy || !question) { return; }
    busy = true;
    open();
    log.appendChild(el('div', 'mh-ai-msg mh-ai-user', question));
    const reply = el('div', 'mh-ai-msg mh-ai-bot');
    const typing = el('span', 'mh-ai-typing');
    typing.setAttribute('aria-label', 'The assistant is thinking');
    typing.append(el('i'), el('i'), el('i'));
    reply.appendChild(typing);
    log.appendChild(reply);
    scrollToEnd();

    fetch(heroForm.dataset.assistant, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify({ question: question, new: fresh })
    })
      .then(function(response) {
        if (response.status === 401) {
          // The assistant is for logged-in customers: log in, then come back to the homepage
          return response.json().then(function(data) {
            window.location.href = data.login_url + '?redirect=' + encodeURIComponent('/');
            return new Promise(function() {}); // leaving the page
          });
        }
        if (!response.ok) { throw new Error('HTTP ' + response.status); }
        return response.json();
      })
      .then(function(data) {
        if (!data.ok) {
          // The assistant isn't available right now: run the normal product search
          window.location.href = data.search_url;
          return;
        }
        fresh = false;
        reply.innerHTML = '';
        reply.appendChild(renderAnswer(data.answer));
        if (data.products && data.products.length) { reply.appendChild(renderCards(data.products)); }
        const more = el('a', 'mh-ai-more', 'See all search results for "' + question + '"');
        more.href = data.search_url;
        reply.appendChild(more);
      })
      .catch(function() {
        reply.innerHTML = '';
        reply.appendChild(el('p', '', 'Sorry, something went wrong. '));
        const retry = el('a', 'mh-ai-more', 'Search the catalogue instead');
        retry.href = heroForm.action + '?q=' + encodeURIComponent(question.slice(0, 100));
        reply.appendChild(retry);
      })
      .finally(function() {
        busy = false;
        scrollToEnd();
        input.focus();
      });
  }

  // Asks something, rather than naming a product
  function isQuestion(text) {
    return /\?\s*$/.test(text) || /^(what|which|how|when|where|why|who|do|does|can|could|is|are|suggest|recommend|help)\s/i.test(text);
  }

  heroForm.addEventListener('submit', function(e) {
    const question = heroInput.value.trim();
    if (!isQuestion(question)) { return; } // the normal search
    e.preventDefault();
    // A question from the hero always starts a new chat
    log.innerHTML = '';
    fresh = true;
    ask(question);
  });

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    const question = input.value.trim();
    input.value = '';
    ask(question);
  });

  document.getElementById('shopAssistantNew').addEventListener('click', function() {
    log.innerHTML = '';
    fresh = true;
    input.focus();
  });
  document.getElementById('shopAssistantClose').addEventListener('click', close);
  panel.addEventListener('click', function(e) { if (e.target === panel) { close(); } });
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !panel.hidden) { close(); }
  });
});
