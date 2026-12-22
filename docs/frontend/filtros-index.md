# Filtros en listados (GET index) — Guía de integración con el Frontend

Los 11 listados principales aceptan filtros opcionales por query params. Si no se envía ninguno, la respuesta es
la misma de siempre: no hay cambios que rompan lo ya integrado.

---

## 1. Reglas generales

- Prefijo `/api` y header `Authorization: Bearer <token>` en todos los endpoints.
- **Los filtros se combinan con AND**: `?finca_id=2&crop_id=1` devuelve solo lo que cumple ambos.
- **Parcial**: busca el texto en cualquier parte del valor, sin distinguir mayúsculas (`?name=norte` encuentra
  `Finca Norte`).
- **Exacto**: el valor debe coincidir completo (IDs, semana, año, status).
- Un filtro vacío (`?name=`) se ignora. Se puede enviar el formulario completo sin limpiar los campos vacíos.
- `0` es un valor válido: `?status=0` sí filtra.
- Un solo valor por filtro. Los arreglos (`?name[]=a`) se ignoran.
- Un parámetro que no está en esta guía se ignora sin error: revisar el nombre si un filtro "no hace nada".
- Sin coincidencias responde `200` con `data: []`, no `404`.

---

## 2. Filtros por endpoint

| Endpoint | Parcial | Exacto | Acceso |
|---|---|---|---|
| `GET /api/permissions` | `name` | — | `admin` |
| `GET /api/fincas` | `name`, `code` | — | `admin`, `adminagricola` |
| `GET /api/tasks` | `name`, `code`, `task` | — | `admin`, `adminagricola` |
| `GET /api/recipes` | `name` | — | `admin`, `adminagricola` |
| `GET /api/crops` | `name`, `code` | — | `admin`, `adminagricola` |
| `GET /api/lotes` | `name` | `finca_id` | `admin`, `adminagricola` |
| `GET /api/finca-groups` | `code` | `finca_id`, `lote_id` | `admin`, `adminagricola` |
| `GET /api/cdps` | `name` | `lote_id`, `finca_id`, `crop_id`, `recipe_id`, `status` | `admin`, `adminagricola` |
| `GET /api/draft-weekly-plans` | — | `week`, `year`, `finca_id` | `admin`, `adminagricola` |
| `GET /api/weekly-plans` | — | `week`, `year`, `finca_id` | cualquier autenticado |
| `GET /api/supplies` | `name`, `code`, `measure` | — | cualquier autenticado |

### Notas

- **`/tasks`**: `task` es el filtro que ya existía y busca por nombre, igual que `name`. Sigue funcionando; para
  código nuevo usar `name`.
- **`/cdps`**: `finca_id` filtra por la finca del lote del CDP. La respuesta del CDP no incluye `finca_id`.
- **`/cdps`**: valores de `status`:

| `status` | `statusMessage` |
|---|---|
| `0` | `Sin Confirmar` |
| `1` | `Activo` |
| `2` | `Terminado` |

- **`/weekly-plans`**: un usuario `auxagricola` solo ve los planes de su finca. Si envía el `finca_id` de otra,
  recibe `data: []`.

---

## 3. Paginación

`limit` activa la paginación y `page` elige la página. El filtro se aplica antes de paginar, así que `total` y
`lastPage` corresponden al resultado filtrado.

> Al cambiar cualquier filtro, volver a `page=1`. Si la página actual ya no existe, `data` llega vacío.

**Con `limit`** — `GET /api/lotes?finca_id=2&limit=10&page=1`

```json
{
  "statusCode": 200,
  "message": "Lotes Obtenidos Correctamente",
  "data": [
    { "id": 3, "name": "L-201", "finca": "Finca Sur", "total_plants": 10, "size": 1, "finca_id": 2 },
    { "id": 2, "name": "L-200", "finca": "Finca Sur", "total_plants": 10, "size": 1, "finca_id": 2 }
  ],
  "total": 2,
  "currentPage": 1,
  "lastPage": 1
}
```

**Sin `limit`** — devuelve todo lo filtrado, sin `total`, `currentPage` ni `lastPage`. Útil para selects.

---

## 4. Ejemplos

```
GET /api/cdps?status=1&finca_id=2&limit=10&page=1     CDPs activos de una finca
GET /api/lotes?finca_id=2                             select de lotes que depende de la finca
GET /api/finca-groups?finca_id=2&lote_id=5            grupos de un lote
GET /api/weekly-plans?year=2026&week=12               planes de una semana
GET /api/supplies?name=urea&limit=10                  buscador de insumos
```

```ts
type Filters = Record<string, string | number | null | undefined>;

export function buildQuery(filters: Filters): string {
  const params = new URLSearchParams();
  for (const [key, value] of Object.entries(filters)) {
    // Comparar explícito: `if (value)` descartaría status = 0
    if (value !== null && value !== undefined && value !== '') params.set(key, String(value));
  }
  const query = params.toString();
  return query ? `?${query}` : '';
}

// /cdps?status=0&finca_id=2&limit=10&page=1
const url = `/cdps${buildQuery({ status: 0, finca_id: 2, name: '', limit: 10, page: 1 })}`;
```

En los buscadores de texto conviene un debounce (~300 ms) para no lanzar una petición por tecla.
