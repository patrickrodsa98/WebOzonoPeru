#!/usr/bin/env bash
# Cambia la URL del sitio en la base de datos (de local a produccion).
#
# Uso:
#   ./scripts/cambiar-url.sh                       -> simulacro (no cambia nada)
#   ./scripts/cambiar-url.sh --aplicar             -> aplica el cambio
#   ./scripts/cambiar-url.sh --aplicar "http://otra-origen" "https://otro-destino"
#
# Requiere WP-CLI (comando "wp") ejecutado dentro de la carpeta de WordPress del servidor.
# Si NO tienes WP-CLI, usa los pasos manuales de DESPLIEGUE.md (plugin Better Search Replace
# y la herramienta "Reemplazar URL" de Elementor).

set -euo pipefail

ORIGEN_DEFECTO="http://localhost:8080"
DESTINO_DEFECTO="https://ozonoperu.produce.gob.pe"

APLICAR="no"
if [ "${1:-}" = "--aplicar" ]; then APLICAR="si"; shift; fi
ORIGEN="${1:-$ORIGEN_DEFECTO}"
DESTINO="${2:-$DESTINO_DEFECTO}"

# Versiones con barras escapadas (asi las guarda Elementor dentro de su JSON)
ORIGEN_ESC="${ORIGEN//\//\\/}"
DESTINO_ESC="${DESTINO//\//\\/}"

OPC=(--all-tables --skip-columns=guid --precise)
if [ "$APLICAR" = "no" ]; then OPC+=(--dry-run); fi

echo "Origen : $ORIGEN"
echo "Destino: $DESTINO"
echo "Modo   : $([ "$APLICAR" = "si" ] && echo APLICAR || echo SIMULACRO)"
echo

echo "1) URL normal (contenido, opciones, menus, widgets)..."
wp search-replace "$ORIGEN" "$DESTINO" "${OPC[@]}"

echo
echo "2) URL con barras escapadas (datos de Elementor)..."
wp search-replace "$ORIGEN_ESC" "$DESTINO_ESC" "${OPC[@]}"

if [ "$APLICAR" = "si" ]; then
  echo
  echo "3) Limpiando cache y regenerando enlaces..."
  wp cache flush || true
  wp rewrite flush || true
  if wp elementor --help >/dev/null 2>&1; then wp elementor flush-css || true; fi
  echo
  echo "Listo. Revisa: wp option get siteurl  y  wp option get home"
else
  echo
  echo "Eso fue un SIMULACRO. Para aplicarlo: ./scripts/cambiar-url.sh --aplicar"
fi
