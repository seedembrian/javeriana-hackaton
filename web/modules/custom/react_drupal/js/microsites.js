/**
 * @file
 * JavaScript para la funcionalidad de micrositios React.
 */

(function ($, Drupal, once) {
  'use strict';

  /**
   * Comportamiento para el formulario de micrositios.
   */
  Drupal.behaviors.reactMicrositesForm = {
    attach: function (context, settings) {
      // Inicializar elementos del formulario una sola vez
      once('microsites-form', '.microsites-form-container', context).forEach(function (element) {
        // Manejar la generación automática del nombre máquina
        const nameField = $(element).find('input[name="name"]');
        const machineNameField = $(element).find('input[name="machine_name"]');
        
        nameField.on('keyup', function () {
          // Solo actualizar si el campo de nombre máquina está vacío o no ha sido modificado manualmente
          if (!machineNameField.data('manual-input')) {
            const machineName = Drupal.behaviors.reactMicrositesForm.generateMachineName($(this).val());
            machineNameField.val(machineName);
          }
        });
        
        machineNameField.on('keyup', function () {
          // Marcar que el usuario ha modificado manualmente el campo
          machineNameField.data('manual-input', true);
        });
        
        // Manejar la generación automática de la ruta
        const pathField = $(element).find('input[name="path"]');
        
        nameField.on('keyup', function () {
          // Solo actualizar si el campo de ruta está vacío o no ha sido modificado manualmente
          if (!pathField.data('manual-input')) {
            const path = 'microsites/' + Drupal.behaviors.reactMicrositesForm.generateMachineName($(this).val());
            pathField.val(path);
          }
        });
        
        pathField.on('keyup', function () {
          // Marcar que el usuario ha modificado manualmente el campo
          pathField.data('manual-input', true);
        });
        
        // Manejar la visualización de opciones de integración con tipos de contenido
        const contentTypeSelect = $(element).find('select[name="content_type"]');
        const paragraphOptions = $(element).find('.form-item-create-paragraph');
        
        contentTypeSelect.on('change', function () {
          if ($(this).val()) {
            paragraphOptions.show();
          } else {
            paragraphOptions.hide();
          }
        });
        
        // Disparar el evento change para establecer el estado inicial
        contentTypeSelect.trigger('change');
      });
    },
    
    /**
     * Genera un nombre máquina a partir de un texto.
     *
     * @param {string} text
     *   El texto a convertir en nombre máquina.
     *
     * @return {string}
     *   El nombre máquina generado.
     */
    generateMachineName: function (text) {
      return text.toLowerCase()
        .replace(/[^a-z0-9_]+/g, '_') // Reemplazar caracteres no permitidos por guiones bajos
        .replace(/^[^a-z]+/, '') // Eliminar caracteres no alfabéticos al inicio
        .replace(/_+$/, '') // Eliminar guiones bajos al final
        .substring(0, 32); // Limitar a 32 caracteres
    }
  };

  /**
   * Comportamiento para la previsualización de micrositios.
   */
  Drupal.behaviors.reactMicrositesPreview = {
    attach: function (context, settings) {
      once('microsites-preview', '.microsite-preview-iframe', context).forEach(function (iframe) {
        // Ajustar altura del iframe automáticamente
        $(iframe).on('load', function () {
          try {
            const height = this.contentWindow.document.body.scrollHeight;
            $(this).height(height + 50); // Añadir un poco de espacio extra
          } catch (e) {
            // Error de seguridad de origen cruzado, establecer altura fija
            $(this).height(600);
          }
        });
      });
    }
  };

  /**
   * Comportamiento para la tabla de micrositios.
   */
  Drupal.behaviors.reactMicrositesTable = {
    attach: function (context, settings) {
      once('microsites-table', '.microsites-table', context).forEach(function (table) {
        // Añadir funcionalidad de ordenamiento
        $(table).find('th[data-sort]').on('click', function () {
          const column = $(this).data('sort');
          const direction = $(this).hasClass('sort-asc') ? 'desc' : 'asc';
          
          // Eliminar clases de ordenamiento de todas las columnas
          $(table).find('th').removeClass('sort-asc sort-desc');
          
          // Añadir clase de ordenamiento a la columna actual
          $(this).addClass('sort-' + direction);
          
          // Ordenar filas
          const rows = $(table).find('tbody tr').toArray();
          rows.sort(function (a, b) {
            const aValue = $(a).find('td[data-' + column + ']').data(column) || 
                          $(a).find('td[data-' + column + ']').text();
            const bValue = $(b).find('td[data-' + column + ']').data(column) || 
                          $(b).find('td[data-' + column + ']').text();
            
            if (direction === 'asc') {
              return aValue > bValue ? 1 : -1;
            } else {
              return aValue < bValue ? 1 : -1;
            }
          });
          
          // Reemplazar filas en la tabla
          $.each(rows, function (index, row) {
            $(table).find('tbody').append(row);
          });
        });
      });
    }
  };

})(jQuery, Drupal, once);
