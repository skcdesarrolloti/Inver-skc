/* ============================================================
   Helpers JS globales
   - Overlay de carga (spinner global)
   - Hook automatico sobre fetch y formularios para mostrarlo
   ============================================================ */
(function(){
  var overlay=document.getElementById('app-loading-overlay');
  var overlayMsg=document.getElementById('app-loading-overlay-message');
  if(!overlay){ return; }

  var hideTimer=null;
  var pendingCount=0;
  var defaultMsg='Procesando solicitud...';

  window.AppLoading={
    show:function(message){
      pendingCount=Math.max(pendingCount+1,1);
      if(overlayMsg && message){ overlayMsg.textContent=message; }
      overlay.setAttribute('aria-hidden','false');
      overlay.style.display='flex';
    },
    hide:function(){
      pendingCount=Math.max(pendingCount-1,0);
      if(pendingCount===0){
        if(hideTimer){ clearTimeout(hideTimer); }
        hideTimer=setTimeout(function(){
          overlay.setAttribute('aria-hidden','true');
          overlay.style.display='none';
        },120);
      }
    },
    reset:function(message){
      pendingCount=0;
      if(hideTimer){ clearTimeout(hideTimer); hideTimer=null; }
      if(overlayMsg){ overlayMsg.textContent=message || defaultMsg; }
      overlay.setAttribute('aria-hidden','true');
      overlay.style.display='none';
    },
    setMessage:function(message){
      if(overlayMsg){ overlayMsg.textContent=message || defaultMsg; }
    }
  };

  // Hook automatico sobre fetch: muestra el overlay solo en escrituras.
  // Las peticiones de fondo (polling, refrescos automaticos) pueden omitirlo
  // pasando `silent: true` en init o el header 'X-Silent-Fetch: 1'.
  // Para forzarlo en una peticion GET se puede pasar `showLoading: true`.
  if(window.fetch && !window.fetch.__inverskcPatched){
    var originalFetch=window.fetch.bind(window);
    window.fetch=function(input, init){
      var opts = init || {};
      var url=(typeof input==='string') ? input : (input && input.url ? input.url : '');
      var method=String(opts.method || (input && input.method) || 'GET').toUpperCase();
      var backgroundUrl = /ruta=valoracion-propuestas-(autosave|master-catalog|master-preview|academia)\b/.test(url);
      var silent = opts.silent === true ||
        backgroundUrl ||
        (opts.headers && (
          (typeof opts.headers.get === 'function' && opts.headers.get('X-Silent-Fetch') === '1') ||
          opts.headers['X-Silent-Fetch'] === '1' ||
          opts.headers['x-silent-fetch'] === '1'
        ));
      var showLoading = opts.showLoading === true ||
        (opts.headers && (
          (typeof opts.headers.get === 'function' && opts.headers.get('X-Show-Loading') === '1') ||
          opts.headers['X-Show-Loading'] === '1' ||
          opts.headers['x-show-loading'] === '1'
        ));
      var shouldShow = !silent && url && url.indexOf('data:') !== 0 && (showLoading || method !== 'GET');
      if(shouldShow){ window.AppLoading.show(); }
      return originalFetch(input, init).finally(function(){
        if(shouldShow){ window.AppLoading.hide(); }
      });
    };
    window.fetch.__inverskcPatched=true;
  }

  // Hook sobre formularios: muestra el overlay al enviar.
  document.addEventListener('submit', function(ev){
    var form=ev.target;
    if(form && form.tagName==='FORM'){
      window.AppLoading.show('Enviando formulario...');
      // safety net: si el envio es bloqueado o la pagina no recarga,
      // lo ocultamos despues de 8s.
      setTimeout(function(){ window.AppLoading.hide(); }, 8000);
    }
  }, true);

  // Garantizar estado inicial oculto.
  window.AppLoading.reset();
})();
