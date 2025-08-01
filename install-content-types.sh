#!/bin/bash

# Script para instalar los tipos de contenido y APIs de Radio Javeriana usando DDEV
echo "=== Instalando tipos de contenido y APIs para Radio Javeriana ==="
echo "Usando DDEV para ejecutar comandos Drush..."
echo ""

# Navegar al directorio del proyecto
cd /home/jvbrian/Documentos/Seedem/Hackaton/radio-javeriana-services

# Verificar que DDEV esté funcionando
echo "Verificando estado de DDEV..."
if ! ddev status > /dev/null 2>&1; then
    echo "Error: DDEV no está ejecutándose. Iniciando DDEV..."
    ddev start
fi

# Habilitar módulos necesarios (sin hal que no existe en Drupal 11)
echo "Habilitando módulos REST y serialización..."
ddev drush en rest serialization basic_auth views_ui -y

# Habilitar módulo personalizado
echo "Habilitando módulo Radio Javeriana API..."
ddev drush en radio_javeriana_api -y

# Importar configuraciones desde sync
echo "Importando configuraciones desde sync..."
ddev drush config:import -y

# Limpiar caché
echo "Limpiando caché..."
ddev drush cache:rebuild

# Verificar que los tipos de contenido se crearon correctamente
echo "Verificando tipos de contenido creados:"
ddev drush config:get node.type.programa
ddev drush config:get node.type.noticia  
ddev drush config:get node.type.podcast

# Verificar vistas creadas
echo "Verificando vistas API creadas:"
ddev drush config:get views.view.programas_api
ddev drush config:get views.view.noticias_api
ddev drush config:get views.view.podcasts_api

echo "¡Instalación completada!"
echo ""
echo "Tipos de contenido creados:"
echo "- Programa (programa)"
echo "- Noticia (noticia)" 
echo "- Podcast (podcast)"
echo ""
echo "APIs REST disponibles:"
echo "- GET /api/programas - Lista todos los programas"
echo "- GET /api/noticias - Lista todas las noticias"
echo "- GET /api/podcasts - Lista todos los podcasts"
echo "- GET /node/{id}?_format=json - Obtener contenido individual"
echo ""
echo "Archivos JSON de estructura disponibles:"
echo "- programas-structure.json"
echo "- noticias-structure.json"
echo "- podcasts-structure.json"
echo ""
echo "Para probar las APIs:"
echo "curl -H 'Accept: application/json' http://localhost/api/programas"
echo "curl -H 'Accept: application/json' http://localhost/api/noticias"
echo "curl -H 'Accept: application/json' http://localhost/api/podcasts"
