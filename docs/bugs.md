# Bugs y decisiones que salieron mal

Registro de errores que mostraban información equivocada o movían los promedios, y de decisiones que no se tomaron bien. Sirve para entender por qué el código es como es y no repetir el error. Lo más nuevo arriba.

Cada entrada dice:
- **Qué pasaba:** lo que se veía mal.
- **Impacto:** qué datos o pantallas tocaba (listados, notificaciones, Análisis) y si llegó a producción.
- **Causa:** el error de código o la decisión que lo provocó.
- **Arreglo:** qué se cambió (y ADR si hubo).
- **Lección:** qué revisar la próxima vez.

---

## 2026-12-18 — La IA marcaba como "otra localidad" avisos sin ubicación o de un barrio desconocido

- **Qué pasaba:** con la primera versión del campo `City` (ADR-009), la IA respondía `other` para un alquiler de Raíces en el Sur sin ninguna pista de ubicación y para uno de "Villa del Lago" (un barrio que no tenemos cargado). Los dos se descartaban sin guardarse.
- **Impacto:** solo local, se vio en la primera prueba real con `rentals:analyze`. Eran avisos buenos de Lago Puelo que no se habrían mostrado ni avisado.
- **Causa:** el prompt decía "`other` si es de otra localidad" sin aclarar que hace falta que el aviso **nombre** otra ciudad. Ante la duda, la IA elegía `other` en lugar de null, y `other` es la opción que borra.
- **Arreglo:** el prompt ahora dice "`other` SOLO si el aviso nombra explícitamente otra ciudad o pueblo; un barrio, paraje o calle que no reconocés es null". En la segunda lectura, "Villa del Lago" quedó en Lago Puelo y el aviso sin ubicación quedó guardado sin ciudad (oculto, recuperable).
- **Lección:** cuando una respuesta de la IA dispara algo irreversible (no guardar), la instrucción tiene que pedir evidencia explícita, y el caso dudoso tiene que caer en la opción que se puede deshacer.

## 2026-12-18 — Precios de venta en dólares publicados con "$" se guardaban como pesos

- **Qué pasaba:** Garcia Susini (Bariloche) publica "$275.000" por una casa en barrio cerrado y Ricardo Rubio "$25.000" por un lote: son dólares, pero la IA los leía como pesos. La tarjeta mostraba "$25.000" y el precio por m² quedaba absurdo.
- **Impacto:** Ricardo Rubio está en producción, así que hay lotes de la Comarca guardados en pesos. Análisis mide terrenos y casas solo en dólares, así que esos avisos quedaban **afuera de la mediana** (faltan datos, no la corrían). En la tarjeta se veía un precio que no existe.
- **Causa:** la extracción confía en el símbolo: "$" = pesos. Nadie validaba que el monto tuviera sentido para una venta.
- **Arreglo:** regla de sentido común `SalePriceCurrency`: un precio de venta en pesos que vale menos de USD 7.000 al dólar guardado es en dólares. Para eso el dólar pasó a un dominio compartido (Currencies). Los ya guardados se corrigen con `harvesting:correct-sale-currency` (ADR-010).
- **Lección:** todo monto que viene de la IA tiene que pasar un control de rango contra lo que es posible (un lote no vale USD 15 ni USD 50 millones).

## 2026-12-18 — `default_city` en fuentes cuyo listado no está filtrado por ciudad

- **Qué pasaba:** Tomás Smart y Garcia Susini llevaban `default_city => 'bariloche'` aunque sus listados traen avisos de otros lugares. Un lote de San Martín de los Andes quedó guardado como de Bariloche.
- **Impacto:** solo local (Bariloche no está en producción todavía). Habría metido avisos de otras ciudades en la línea de Bariloche de Análisis.
- **Causa:** `default_city` es para listados filtrados por ciudad (la ciudad es un dato), pero se usó como "la inmobiliaria es de esa ciudad" (una suposición). La regla estaba escrita en `config/sources.php`, pero no había nada que la verificara.
- **Arreglo:** se sacó de esas fuentes. Un test (`ListingCityTest`) verifica que toda fuente con `default_city` tenga el listado filtrado, y que un aviso de una fuente sin filtro nunca reciba una ciudad supuesta (ADR-009).
- **Lección:** una regla escrita en un comentario se rompe; si importa, va en un test.

## 2026-12-18 — Avisos sin ciudad en los listados y en "Toda la Comarca"

- **Qué pasaba:** un aviso cuya ciudad no se reconocía aparecía en los listados con el filtro "Sin especificar" y sumaba en "Toda la Comarca" de Análisis. Varios eran de El Maitén u otros lugares fuera de la zona.
- **Impacto:** en producción. Los suscriptores podían ver (y recibir avisos de) alquileres de cualquier lado, y la mediana de "Toda la Comarca" incluía avisos de afuera.
- **Causa:** se asumió que "sin ciudad" era "de la Comarca, pero no dice dónde".
- **Arreglo:** un aviso sin ciudad se guarda pero no se ve en ningún lado; uno que la IA ubica en otra localidad ni se guarda. La IA deduce la ciudad cuando solo hay un barrio que no tenemos cargado (ADR-009).
- **Lección:** un dato desconocido no es un valor por defecto: o se averigua o se deja afuera.

## 2026-12-18 — Tomás Smart elegida para venta sin probar que su filtro fuera estable

- **Qué pasaba:** se agregó Tomás Smart para terrenos y casas porque su URL filtraba por tipo (`/venta/todas-las-ubicaciones/terreno`), pero a ratos el servidor ignora el filtro y devuelve todo lo que hay en venta.
- **Impacto:** solo local. En cada lectura mala, los avisos que no aparecían se desactivaban y en la siguiente volvían.
- **Causa:** se verificó la URL una sola vez y con curl; no se probó varias veces ni en la corrida real del scraper.
- **Arreglo:** se descartó para venta y sigue para alquileres (ver "Descartadas" en `docs/sources.md`).
- **Lección:** una fuente nueva se prueba con `*:analyze` al menos dos veces antes de darla por buena, y se revisa que la captura tenga lo que la URL promete.
