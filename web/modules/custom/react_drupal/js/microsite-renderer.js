/**
 * @file
 * JavaScript para renderizar micrositios React en iframes.
 */

(function ($, Drupal, once) {
  'use strict';

  /**
   * Comportamiento para ajustar automáticamente la altura de los iframes de micrositios.
   */
  Drupal.behaviors.reactMicrositeRenderer = {
    attach: function (context, settings) {
      // Inicializar iframes de micrositios una sola vez
      once('microsite-iframe', '.react-microsite-iframe', context).forEach(function (iframe) {
        // Función para ajustar la altura del iframe
        const adjustIframeHeight = function() {
          try {
            // Intentar acceder al contenido del iframe (solo funciona si es del mismo origen)
            const height = iframe.contentWindow.document.body.scrollHeight;
            iframe.style.height = (height + 50) + 'px'; // Añadir margen extra
          } catch (e) {
            // Error de seguridad de origen cruzado, usar mensaje postMessage
            iframe.contentWindow.postMessage('getHeight', '*');
          }
        };

        // Ajustar altura cuando el iframe se carga
        $(iframe).on('load', function() {
          adjustIframeHeight();
          
          // Volver a intentar después de un tiempo para asegurar que todo el contenido se ha cargado
          setTimeout(adjustIframeHeight, 500);
        });

        // Escuchar mensajes del iframe (para comunicación entre dominios)
        window.addEventListener('message', function(event) {
          // Verificar que el mensaje viene del iframe correcto
          if (event.source === iframe.contentWindow) {
            if (event.data && event.data.type === 'iframeHeight') {
              iframe.style.height = (event.data.height + 50) + 'px';
            }
          }
        }, false);

        // Ajustar altura al cambiar el tamaño de la ventana
        $(window).on('resize', Drupal.debounce(adjustIframeHeight, 250));
      });
    }
  };

  /**
   * Comportamiento para manejar eventos de micrositios.
   */
  Drupal.behaviors.reactMicrositeEvents = {
    attach: function (context, settings) {
      // Inicializar contenedores de micrositios una sola vez
      once('microsite-container', '.react-microsite-container', context).forEach(function (container) {
        const iframe = container.querySelector('iframe');
        if (!iframe) return;

        // Escuchar mensajes del iframe
        window.addEventListener('message', function(event) {
          // Verificar que el mensaje viene del iframe correcto
          if (iframe && event.source === iframe.contentWindow) {
            // Manejar diferentes tipos de mensajes
            if (event.data && event.data.type === 'micrositeEvent') {
              // Disparar evento personalizado en Drupal
              $(document).trigger('reactMicrosite:' + event.data.action, [event.data.payload]);
              
              // Registrar evento en la consola para depuración
              if (window.console && window.console.log) {
                console.log('Microsite event:', event.data.action, event.data.payload);
              }
            }
          }
        }, false);
      });
    }
  };

})(jQuery, Drupal, once);
