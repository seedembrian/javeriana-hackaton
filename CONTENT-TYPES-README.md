# Tipos de Contenido - Radio Javeriana

Este proyecto incluye 3 tipos de contenido personalizados para el sitio web de Radio Javeriana:

## Tipos de Contenido Creados

### 1. **Programa** (`programa`)
Tipo de contenido para programas de radio de la emisora.

**Campos:**
- **Título**: Nombre del programa
- **Categoría**: Actualidad, Debate, Universidad, Institucional, Cultural, Deportivo
- **Imagen Destacada**: Imagen principal del programa
- **Descripción**: Descripción detallada del programa
- **Equipo Periodístico**: Nombre del equipo o presentadores
- **Destacado**: Marcar si debe aparecer destacado

### 2. **Noticia** (`noticia`)
Tipo de contenido para noticias de la emisora.

**Campos:**
- **Título**: Título de la noticia
- **Categoría**: Actualidad, Debate, Universidad, Institucional, Cultural, Deportivo
- **Imagen Destacada**: Imagen principal de la noticia
- **Contenido**: Contenido completo con resumen
- **Tiempo de Lectura**: Tiempo estimado en minutos
- **Destacado**: Marcar si debe aparecer destacada

### 3. **Podcast** (`podcast`)
Tipo de contenido para podcasts de la emisora.

**Campos:**
- **Título**: Nombre del podcast
- **Imagen Destacada**: Imagen principal del podcast
- **Descripción**: Descripción del podcast
- **Duración**: Duración en minutos
- **Reproducciones**: Número de reproducciones
- **Archivo de Audio**: Archivo MP3/WAV/OGG
- **Destacado**: Marcar si debe aparecer destacado

## Instalación con DDEV

### Prerequisitos
- DDEV instalado y funcionando
- Proyecto Drupal 11 configurado en DDEV

### Pasos de instalación

1. **Verificar DDEV**:
```bash
ddev status
```

2. **Ejecutar el script de instalación**:
```bash
./install-content-types.sh
```

3. **O importar manualmente con DDEV**:
```bash
# Habilitar módulos
ddev drush en rest serialization basic_auth hal views_ui radio_javeriana_api -y

# Importar configuraciones
ddev drush config:import -y

# Limpiar caché
ddev drush cache:rebuild
```

4. **Verificar instalación**:
```bash
# Ver tipos de contenido
ddev drush entity:info node_type

# Ver vistas API
ddev drush views:list --tag=API

# Obtener link de admin
ddev drush uli
```

## Archivos JSON para ReactJS

Se han creado 3 archivos JSON con la estructura de cada tipo de contenido para ser consumidos por ReactJS:

- `programas-structure.json`
- `noticias-structure.json` 
- `podcasts-structure.json`

Cada archivo incluye:
- Definición de campos
- Tipos de datos
- Validaciones
- Endpoints de API sugeridos

## APIs REST Implementadas

### Endpoints Principales (Vistas)

#### Programas
- `GET /api/programas` - Lista todos los programas
- `GET /api/programas/destacados` - Programas destacados
- `GET /api/programas/categoria/{categoria}` - Programas por categoría

#### Noticias
- `GET /api/noticias` - Lista todas las noticias
- `GET /api/noticias/destacadas` - Noticias destacadas
- `GET /api/noticias/categoria/{categoria}` - Noticias por categoría

#### Podcasts
- `GET /api/podcasts` - Lista todos los podcasts
- `GET /api/podcasts/destacados` - Podcasts destacados
- `GET /api/podcasts/populares` - Podcasts más reproducidos

### Endpoints Individuales (REST Resource)
- `GET /node/{id}?_format=json` - Obtener contenido individual
- `POST /node?_format=json` - Crear nuevo contenido
- `PATCH /node/{id}?_format=json` - Actualizar contenido
- `DELETE /node/{id}?_format=json` - Eliminar contenido

### Parámetros de Consulta
- `?page=0` - Paginación
- `?items_per_page=10` - Elementos por página
- `?_format=json` - Formato de respuesta (json, xml, hal_json)

### Autenticación
- Basic Auth
- Cookie Auth
- Para operaciones POST/PATCH/DELETE se requiere autenticación

## Configuración de Archivos

Los archivos se organizan en directorios específicos:
- **Imágenes de programas**: `public://programas/YYYY-MM/`
- **Imágenes de noticias**: `public://noticias/YYYY-MM/`
- **Imágenes de podcasts**: `public://podcasts/YYYY-MM/`
- **Audio de podcasts**: `public://podcasts/audio/YYYY-MM/`

## Notas Técnicas

- Todos los tipos de contenido soportan múltiples idiomas
- Las imágenes tienen validación de tamaño y formato
- Los archivos de audio soportan MP3, WAV y OGG
- Campos de fecha automáticos (creación y modificación)
- Sistema de destacados para contenido principal
