# React Drupal

Un módulo de Drupal para gestionar micrositios React integrados en Drupal.

## Descripción

Este módulo permite subir, configurar y servir aplicaciones React como micrositios dentro de un sitio Drupal. Los micrositios pueden ser accedidos a través de rutas personalizadas y se integran perfectamente con el sistema de permisos y routing de Drupal.

## Características

- **Gestión de Micrositios**: Interfaz administrativa para subir y configurar micrositios React
- **Routing Dinámico**: Creación automática de rutas para cada micrositio
- **Servicio de Assets**: Manejo automático de archivos CSS, JS e imágenes
- **Integración con React Router**: Soporte para aplicaciones SPA con routing interno
- **Configuración Flexible**: Personalización de rutas, archivos de entrada y tipos de contenido

## Instalación

1. Copiar el módulo a `web/modules/custom/react_drupal`
2. Habilitar el módulo: `drush en react_drupal`
3. Configurar permisos para el rol apropiado

## Configuración

### Permisos

Asignar el permiso "Administer React Drupal" a los roles que necesiten gestionar micrositios.

### Gestión de Micrositios

1. Navegar a **Administrar > Estructura > React Drupal**
2. Hacer clic en "Crear nuevo micrositio"
3. Completar el formulario:
   - **Nombre**: Nombre descriptivo del micrositio
   - **Nombre de máquina**: Identificador único (se genera automáticamente)
   - **Descripción**: Descripción opcional
   - **Ruta**: Ruta donde será accesible el micrositio (ej: `mi-app`)
   - **Archivo ZIP**: Subir el build de la aplicación React
   - **Archivo de entrada**: Archivo HTML principal (por defecto: `index.html`)

## Estructura de Archivos

Los micrositios se almacenan en `sites/default/files/react_microsites/[nombre_micrositio]/`

### Estructura Esperada del ZIP

```
mi-app.zip
├── index.html
├── assets/
│   ├── index.js
│   ├── index.css
│   └── [otros assets]
└── [otros archivos]
```

O alternativamente:

```
mi-app.zip
├── dist/
│   ├── index.html
│   └── assets/
│       ├── index.js
│       ├── index.css
│       └── [otros assets]
└── [otros archivos]
```

## Routing

El módulo crea automáticamente las siguientes rutas para cada micrositio:

- `/{ruta_micrositio}` - Ruta principal del micrositio
- `/{ruta_micrositio}/{subruta}` - Rutas internas para React Router
- `/assets/{archivo}` - Servicio de assets estáticos
- `/react-microsite/{ruta}/{archivo}` - Archivos estáticos específicos

## Integración con React Router

El módulo incluye soporte automático para React Router:

1. **Configuración de Basename**: Se inyecta automáticamente el basename correcto
2. **Manejo de Rutas Internas**: Las subrutas se pasan a la aplicación React
3. **History API**: Soporte completo para navegación con History API

## API del Servicio

### MicrositeManager

```php
// Obtener el servicio
$microsite_manager = \Drupal::service('react_drupal.microsite_manager');

// Crear un micrositio
$microsite_manager->createMicrosite($data);

// Obtener un micrositio por ID
$microsite = $microsite_manager->getMicrosite($id);

// Obtener un micrositio por ruta
$microsite = $microsite_manager->getMicrositeByPath($path);

// Listar todos los micrositios
$microsites = $microsite_manager->getAllMicrosites();

// Actualizar un micrositio
$microsite_manager->updateMicrosite($id, $data);

// Eliminar un micrositio
$microsite_manager->deleteMicrosite($id);
```

## Hooks Disponibles

### hook_react_drupal_microsite_info_alter()

Permite modificar la información de un micrositio antes de ser servido:

```php
function mymodule_react_drupal_microsite_info_alter(&$microsite_info, $path) {
  // Modificar la información del micrositio
  if ($microsite_info['machine_name'] == 'mi_app') {
    $microsite_info['custom_setting'] = 'valor';
  }
}
```

## Solución de Problemas

### Error 404 en Assets

1. Verificar que los archivos estén en la carpeta `assets/` o `dist/assets/`
2. Comprobar permisos de archivos en `sites/default/files/react_microsites/`
3. Limpiar caché de Drupal: `drush cr`

### Problemas de Routing

1. Verificar que la ruta del micrositio no conflicte con rutas existentes de Drupal
2. Reconstruir rutas: `drush cr` o desde la interfaz administrativa
3. Verificar que el micrositio esté activo en la base de datos

### Aplicación React no Carga

1. Verificar que `index.html` esté en la raíz del ZIP o en la carpeta `dist/`
2. Comprobar que las rutas de assets en el HTML sean correctas
3. Revisar la consola del navegador para errores JavaScript

## Requisitos del Sistema

- Drupal 9.x o 10.x
- PHP 7.4+
- Extensión ZIP de PHP habilitada
- Permisos de escritura en `sites/default/files/`

## Seguridad

- Los archivos subidos se almacenan fuera del document root web cuando es posible
- Validación de tipos de archivo permitidos
- Sanitización de nombres de archivo y rutas
- Control de acceso basado en permisos de Drupal

## Desarrollo

### Estructura del Módulo

```
react_drupal/
├── src/
│   ├── Controller/
│   │   └── MicrositeController.php
│   ├── Form/
│   │   ├── MicrositesForm.php
│   │   ├── MicrositeEditForm.php
│   │   └── MicrositeDeleteForm.php
│   ├── Service/
│   │   └── MicrositeManager.php
│   └── Routing/
│       └── MicrositeRouteSubscriber.php
├── templates/
│   └── react-microsite.html.twig
├── css/
│   └── microsites.css
├── js/
│   ├── microsites.js
│   └── microsite-renderer.js
└── [archivos de configuración]
```

## Licencia

Este módulo está licenciado bajo GPL-2.0+

## Soporte

Para reportar problemas o solicitar características, crear un issue en el repositorio del proyecto.
