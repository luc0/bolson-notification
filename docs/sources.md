# Fuentes (inmobiliarias y portales)

Qué sitios scrapeamos, para qué catálogo y por qué. La configuración técnica está en `config/sources.php` (única fuente de verdad del código). Este documento explica las decisiones: qué publica de verdad cada inmobiliaria y por qué una fuente está o no en un catálogo.

**Regla:** cada inmobiliaria se usa solo en los catálogos donde suele tener avisos. Una que publica casi solo terrenos no va en alquileres, y una que casi solo alquila no va en terrenos ni casas. Antes de sumar una fuente a un catálogo, entrar a mano y ver que tenga avisos de ese tipo. Al sumar, sacar o descartar una, actualizar este archivo.

Referencias:
- ✅ completa: se leen todos los avisos de ese catálogo.
- ⚠️ parcial: se lee una parte (ver la nota).
- 🆕 agregada, todavía sin probar con una corrida real.
- — no se usa para ese catálogo.

## Las que usamos

| Inmobiliaria | Web | Alquileres | Terrenos | Casas en venta | Verificado a mano | Notas |
|---|---|---|---|---|---|---|
| Anezca Propiedades | https://anezcapropiedades.com.ar/ | ⚠️ | ✅ | — | sin verificar | Alquileres filtrados a El Bolsón (`location_id=1396`): no entran los de otras ciudades. |
| Punto Patagonia | https://www.inmobiliariapuntopatagonia.com.ar/ | ✅ | ✅ | — | sin verificar | |
| Punto Sur Propiedades | https://puntosurpropiedades.ar/web/ | ⚠️ | ⚠️ | — | sin verificar | Alquileres y terrenos filtrados a El Bolsón (`search_locality`), aunque la oficina está en Lago Puelo: no entran los de Lago Puelo ni El Hoyo. |
| Río Azul Propiedades | https://www.rioazulpropiedades.com/ | ⚠️ | ✅ | — | sin verificar | Alquileres filtrados a El Bolsón (`locations=40933`): no entran los de Lago Puelo (tiene, ej. Isla Norte). |
| Inmobiliaria Del Agua | https://inmobiliariadelagua.com.ar/ | ✅ | ✅ | — | sin verificar | |
| Sur Patagonian | https://surpatagonian.com/ | ✅ | — | — | sin verificar | |
| Tornero Inmobiliaria | https://www.torneroinmobiliaria.com.ar/ | ✅ | — | — | sin verificar | |
| Actitud Inmobiliaria | https://www.actitudinmobiliaria.com.ar/ | 🆕 | ⚠️ | ⚠️ | alquileres: sí (2026-12-03) | Terrenos y casas: solo los primeros 40 (el sitio carga más al scrollear). |
| Alcalde Inmobiliaria | https://www.alcaldeinmobiliaria.com.ar/ | 🆕 | ✅ | ✅ | alquileres: sí (2026-12-03) | Sin `listing_id_pattern`: falta verificar si el número del final del slug es un id estable. |
| Raíces en el Sur | https://www.raicesenelsur.com.ar/ | 🆕 | 🆕 | 🆕 | alquileres, terrenos y casas: sí (2026-12-03) | Lago Puelo. URL `/propiedades/{operación}/{tipo}/`, 8 por página. Terrenos = "Lotes" (no "Loteos"). |
| Ricardo Rubio | https://www.ricardorubiopatagonia.com/ | — | ⚠️ | ⚠️ | alquileres: no (sin resultados) | Terrenos y casas: solo los primeros 40 (el sitio carga más al scrollear). Algunos lotes con dólares publicados como "$" ("$25.000"): los corrige `SalePriceCurrency` (ADR-010). |
| Di Salvo Propiedades | https://www.disalvopropiedades.com.ar/ | — | ✅ | ✅ | alquileres: no (sin resultados) | Partida por ciudad (El Bolsón, Lago Puelo, El Hoyo) porque el listado entero es muy largo para la IA. |
| Ester Cortez Propiedades | https://www.estercortezpropiedades.com.ar/ | — | ✅ | ✅ | alquileres: no (sin resultados) | Partida por ciudad, como Di Salvo. |

## Elegidas pero todavía no se pueden agregar

| Inmobiliaria | Web | Para | Por qué no |
|---|---|---|---|
| Cardozo Propiedades | https://cardozopropiedades.com/ | terrenos y casas (elegida 2026-12-03) | Muestra los ~93 avisos en una sola página, mezclando terrenos, casas, chacras y campos (también de Cholila, Viedma y Las Grutas). El filtro por tipo es JS y no cambia la URL (probado: `?tipo=` no filtra), y 90+ avisos es demasiado para la IA. Opciones: que el scraper toque el filtro antes de capturar, o filtrar los links por el slug (`/propiedades/lote-...`, `/propiedades/casa-...`). |

## Descartadas

Tienen web propia pero no las elegimos porque no tenían ningún resultado (revisado a mano el 2026-12-03):

- **Di Salvo, Ricardo Rubio y Ester Cortez para alquileres.** Se siguen usando para terrenos y casas.
- **Tomás Smart (Bariloche) para terrenos y casas** (decidido el 2026-12-18). Su URL filtra por tipo (`/venta/todas-las-ubicaciones/terreno`, `/casa`), pero a ratos el servidor ignora el filtro y devuelve todo lo que hay en venta (departamentos, terrenos y casas mezclados): pasó con curl y con Puppeteer, con la URL correcta, y un rato después la misma URL andaba bien. La IA separa bien los tipos, pero en cada lectura mala los avisos que no aparecen se desactivan y en la siguiente vuelven: no es una fuente confiable para venta. Se sigue usando para alquileres.

## Candidatas sin web propia

Salen de directorios (welcomeargentina, interpatagonia) o de portales. Pueden estar cerradas; habría que buscarlas en Google Maps o Instagram.

- El Bolsón: Arauna, Francisco Ciarlo Propiedades, Patagua, Carlos Uriarte Propiedades, Patagonia Inmuebles, Patagónicas de Tierras, Murgic Patagonia (solo MercadoLibre), Ferrara Propiedades (Argenprop).
- Lago Puelo y El Hoyo: Puelo Inmobiliaria, Castañeda, Río Claro Patagonia, 347 Inmobiliaria / Red Inmobiliaria (Argenprop), Ubicate Gestión Inmobiliaria (MercadoLibre, solo lotes).

## Bariloche (en prueba)

Bariloche es una ciudad aparte (`City::Bariloche`), fuera de la Comarca. Mientras se prueban sus fuentes está oculta (`config('locations.hidden_cities')`): sus avisos no se ven en los listados ni se avisan, pero sí tienen su línea en Análisis. Sus fuentes **no** llevan `default_city`: sus listados no están filtrados por ciudad (traen avisos de Cholila, El Bolsón, Las Grutas, Dina Huapi...), así que la ciudad sale del texto del aviso, de los barrios de Bariloche cargados en `City::neighborhoods()` o de la IA (ADR-009; antes llevaban `default_city` y un lote de San Martín de los Andes quedó como Bariloche, ver `docs/bugs.md`).

Fuentes cargadas (2026-12-03), elegidas por cantidad de alquileres publicados y por tener web propia con listado:

| Inmobiliaria | Web | Alquileres | Terrenos | Casas en venta | Notas |
|---|---|---|---|---|---|
| Tomás Smart | https://tomassmart.com/ | 🆕 | — | — | `/alquiler` entero (12 avisos, una página): su filtro "bariloche" deja afuera los barrios (Melipal, Centro...). Publica también algo en Cholila, El Bolsón y Lago Puelo (el texto del aviso le gana a `default_city`). La que más alquileres publica en Zonaprop (112). Venta: descartada (ver "Descartadas"). |
| Garcia Susini Bienes Raíces | https://garciasusini.com.ar/ | 🆕 | 🆕 | 🆕 | Solo 2 alquileres al 2026-12-03 (uno es de bauleras): candidata a reemplazar. Alquiler turístico aparte (`/alquiler-turistico/`), no se usa. Venta (2026-12-18): `/propiedades-en-venta/` entera (unos 22 avisos, una página, sin paginador), con todos los tipos mezclados (unas 6 casas y 5 lotes, más departamentos, locales, galpones): la misma página va en terrenos y en casas, y la AI de cada catálogo se queda con lo suyo. Links sin id (solo slug). Publica los dólares con "$" a secas ("$275.000" por una casa): los corrige `SalePriceCurrency` (ADR-010). Probada el 2026-12-18: 5 lotes (2 con precio) y 7 casas (6 con precio), todos los precios en USD; el lote de Dina Huapi se descarta (fuera de la zona). |

Otras con muchos alquileres pero sin web propia (solo portales): RE/MAX Patagon y RE/MAX Montaña (franquicias, publican en remax.com.ar), María Neme (Zonaprop/Argenprop). Con web propia, a revisar: Ferrara Propiedades (https://www.ferrarapropiedades.com/): carga los avisos con JavaScript y un botón "Ver más" (revisado 2026-12-18 sin navegador, falta probarla con Puppeteer).

## Portales

No se scrapean. Juntan avisos de varias inmobiliarias (con repetidos y viejos).

- **Nestoria** (Lifull Connect, igual que Mitula y Trovit): bloquea el acceso automático (401 a `/` y a `robots.txt`), y su aviso legal (https://www.lifullconnect.com/legal-notice/, sección 3) prohíbe "reproducir, compilar, copiar, extraer" el contenido. No ofrece API pública. No usarlo.
- **MercadoLibre**: solo por la API oficial (ver `docs/todo.md`).
- **Properati, Zonaprop, Argenprop**: sin evaluar.
