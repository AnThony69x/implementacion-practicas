# Simulacion del Proyecto de Aula 4.3 (NexoCommerce)

Stack de Docker Compose que representa los cinco nodos del manual:

| Nodo | Servicio | Red | Puerto publicado |
|---|---|---|---|
| Cliente | `cliente` | publica | ninguno |
| Balanceador (HAProxy) | `balanceador` | publica, aplicacion | 127.0.0.1:8080 (publico), 127.0.0.1:8404 (estadisticas) |
| Backend Laravel (2 replicas) | `backend-1`, `backend-2` | aplicacion, datos | ninguno (8000 interno) |
| PostgreSQL 17 | `db` | datos | ninguno |
| Servidor de archivos (NGINX) | `archivos` | aplicacion | ninguno |

El backend se construye desde el proyecto original (`BACKEND_CONTEXT`), en modo solo lectura.
El esquema se instala con `database/instalar.sql` del proyecto original en la primera inicializacion del volumen.

## Configuracion

```sh
cp .env.example .env
# Completar APP_KEY (php artisan key:generate --show en el backend) y DB_PASSWORD (openssl rand -hex 16).
```

`.env` no se sube a git (ignorado).

## Orden de arranque

1. `db`: PostgreSQL, espera a estar sano (`pg_isready`) y aplica el esquema.
2. `backend-1` y `backend-2`: esperan a `db`.
3. `archivos`: servidor de archivos de solo lectura.
4. `balanceador`: espera a los backends y al servidor de archivos.
5. `cliente`: punto de prueba dentro de la red publica.

```sh
docker compose up -d --build
./capturas.sh
docker compose down        # conserva el volumen de la BD
```

## Pruebas (lo que muestra `capturas.sh`)

1. Estado de los nodos y puertos publicados.
2. Salud del balanceador desde el cliente (`/up`).
3. Round robin entre `backend1` y `backend2`.
4. Estado de los servidores en HAProxy.
5. Caso de fallo: se detiene `backend-2` y todo va a `backend1`.
6. Recuperacion: vuelve `backend-2` y se reanuda el reparto.
7. Archivos: GET permitido, POST denegado.
8. PostgreSQL no alcanzable desde el cliente.
9. PostgreSQL alcanzable desde el backend.
10. Logs recientes.

## Notas

- El catalogo esta vacio: el esquema no incluye datos de productos. La respuesta `success: true` con `data: []` demuestra la conexion a la BD.
- La simulacion usa Docker Compose en un solo equipo; los nodos son contenedores, no maquinas virtuales.
