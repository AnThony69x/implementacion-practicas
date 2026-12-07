#!/bin/sh
# Ejecuta, en orden, las comprobaciones del Proyecto de Aula 4.3 para tomar capturas.
# Uso: ./capturas.sh   (requiere el stack levantado con docker compose up -d)
set -u
cd "$(dirname "$0")"
C="docker compose exec -T cliente sh -c"

titulo() { printf '\n=== %s ===\n' "$1"; }

titulo "1. Nodos y puertos publicados (solo el balanceador publica puertos)"
docker compose ps --format 'table {{.Service}}\t{{.Status}}\t{{.Ports}}'

titulo "2. Salud del balanceador desde el cliente"
$C 'curl -s -D - -o /dev/null http://balanceador:8080/up | head -1; curl -s http://balanceador:8080/up; echo'

titulo "3. Round robin: cada solicitud indica que replica la atendio"
$C 'for i in 1 2 3 4 5 6; do curl -s -o /dev/null -D - --max-time 10 http://balanceador:8080/api/v1/productos | grep -i -E "^HTTP|x-backend-server"; done'

titulo "4. Estado de los servidores en HAProxy"
$C 'curl -fsS http://balanceador:8404/stats\;csv' | python3 -c '
import csv, sys
for fila in csv.DictReader(sys.stdin):
    if fila.get("# pxname") == "nexocommerce_backends":
        print(fila["svname"], "| Estado:", fila["status"], "| Solicitudes:", fila["stot"], "| Health:", fila["check_status"])
' 2>/dev/null || echo "Revisar stats manualmente en http://127.0.0.1:8404/stats"

titulo "5. Caso de fallo: se detiene backend-2"
docker compose stop backend-2 >/dev/null 2>&1
echo "Esperando a que HAProxy marque el servidor como caido..."
sleep 15
$C 'for i in 1 2 3 4; do curl -s -o /dev/null -D - --max-time 10 http://balanceador:8080/up | grep -i -E "^HTTP|x-backend-server"; done'

titulo "6. Recuperacion: se vuelve a levantar backend-2"
docker compose start backend-2 >/dev/null 2>&1
echo "Esperando a que vuelva a estar UP..."
sleep 20
$C 'for i in 1 2 3 4; do curl -s -o /dev/null -D - --max-time 10 http://balanceador:8080/up | grep -i -E "^HTTP|x-backend-server"; done'

titulo "7. Servidor de archivos: lectura permitida, escritura denegada"
$C 'curl -s -o /dev/null -w "GET /archivos/catalogo.txt -> %{http_code}\n" http://balanceador:8080/archivos/catalogo.txt; curl -s -o /dev/null -w "POST /archivos/catalogo.txt -> %{http_code}\n" -X POST http://balanceador:8080/archivos/catalogo.txt'

titulo "8. PostgreSQL: no alcanzable desde el cliente (red datos interna)"
$C 'nc -z -w 3 db 5432 && echo "BD ALCANZABLE (mal)" || echo "BD no alcanzable desde cliente (correcto)"'

titulo "9. PostgreSQL: alcanzable desde el backend y consulta de datos"
docker compose exec -T backend-1 sh -c 'php -r "\$p=new PDO(\"pgsql:host=db;port=5432;dbname=nexocommerce\", getenv(\"DB_USERNAME\"), getenv(\"DB_PASSWORD\")); echo \"Conexion OK; esquemas: \", \$p->query(\"select count(*) from information_schema.schemata where schema_name in (\x27auth\x27,\x27catalogo\x27,\x27auditoria\x27)\")->fetchColumn(), PHP_EOL;"' 2>&1

titulo "10. Logs recientes del balanceador y de una replica"
docker compose logs --tail 4 balanceador 2>&1
docker compose logs --tail 4 backend-1 2>&1
