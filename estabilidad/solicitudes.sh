#!/bin/sh
# Uso: ./solicitudes.sh <prefijo> <cantidad> <ruta> [url_base]
# Imprime hora, X-Correlation-ID, codigo HTTP, tiempo y cuerpo de cada solicitud.
base=${4:-http://localhost:8080}
i=1
while [ "$i" -le "$2" ]; do
    cid="$1-$i"
    r=$(curl -s -m 15 -H "X-Correlation-ID: $cid" -w '|%{http_code} %{time_total}s' "$base$3")
    cuerpo=${r%|*}
    case $cuerpo in "<"*) cuerpo="(pagina de error del proxy)" ;; esac
    printf '%s  %-12s %s  %s\n' "$(date +%H:%M:%S)" "$cid" "${r##*|}" "$(printf '%s' "$cuerpo" | tr -d '\r\n')"
    i=$((i + 1))
done
