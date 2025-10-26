(function(){
  function el(id){ return document.getElementById(id); }

  function appendMessage(text, sender){
    const container = document.getElementById('aicc-messages');
    if (!container) return;
    const div = document.createElement('div');
    div.className = 'aicc-msg ' + (sender || 'bot');
    div.textContent = text;
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
  }

  function streamChat(query){
    const url = (window.AICC_CFG ? AICC_CFG.restUrl : '/wp-json/aicc/v1') + '/chat';
    return fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': (window.AICC_CFG ? AICC_CFG.nonce : '')
      },
      body: JSON.stringify({ query })
    }).then(async (res) => {
      if (!res.ok) {
        const text = await res.text();
        appendMessage('Error: ' + text, 'bot');
        return;
      }
      const reader = res.body.getReader();
      const decoder = new TextDecoder('utf-8');
      let partial = '';
      while(true){
        const {done, value} = await reader.read();
        if (done) break;
        const chunk = decoder.decode(value, {stream: true});
        // Works if server uses SSE or just text streaming
        partial += chunk;
        appendMessage(chunk, 'bot'); // simplistic append
      }
    }).catch((e)=>{
      appendMessage('Network error: ' + e.message, 'bot');
    });
  }

  function onReady(){
    const form = el('aicc-form');
    const input = el('aicc-query');
    const toggle = el('aicc-toggle');
    const popup = el('aicc-popup');

    if (toggle && popup){
      toggle.addEventListener('click', ()=>{
        popup.classList.toggle('aicc-hidden');
      });
    }

    if (form && input){
      form.addEventListener('submit', function(ev){
        ev.preventDefault();
        const q = input.value.trim();
        if (!q) return;
        appendMessage(q, 'user');
        input.value = '';
        streamChat(q);
      });
    }
  }

  if (document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', onReady);
  } else {
    onReady();
  }
})();
