# Pipeline de acciones

Qué hace la IA, paso a paso, con cada pedido. Sirve para ver todo lo que pasa entre "pedime algo" y "listo", y para prender o apagar pasos: `[x]` = activo, `[ ]` = apagado (la IA lo saltea). Si un paso no aplica a un pedido (ej. no hay scraping), se saltea igual y se dice.

Los pasos vienen de reglas de `CLAUDE.md` y de cosas que fuiste pidiendo. Cuando pidas una forma de trabajar nueva, se agrega acá.

## 1. Entender el pedido

- [x] **Repetir el objetivo en una línea** y separar lo pedido de lo que la IA supone.
- [x] **Preguntar antes si hay una decisión tuya** (de producto o de diseño) que cambia lo que se hace. Lo que tiene una respuesta obvia se decide y se avisa.
- [x] **Proponer antes de tocar** cuando el pedido es una sugerencia ("sugerime", "¿qué conviene?"): primero opciones con recomendación, después código.

## 2. Leer el contexto

- [x] **`CLAUDE.md`**: reglas, comandos y trampas conocidas.
- [x] **`docs/architecture.md`**: dominio que se toca, regla de dependencias y ADRs relacionados.
- [x] **`docs/todo.md`**: si ya está anotado, o si hay algo pendiente que se cruza.
- [x] **`docs/sources.md`** cuando el pedido toca fuentes o scraping.
- [x] **`docs/business/strategy.md`** cuando toca suscripciones, acceso o precios.
- [x] **`docs/bugs.md`**: si el tema ya tuvo un error, no repetirlo.
- [x] **Decisiones pasadas**: buscar en el código y los docs si ya existe una regla para lo pedido (ej. "¿no teníamos esa regla?") antes de inventar una.

## 3. Revisar el estado real

- [x] **Qué está en producción**: `docs/history.md`, "Próximo deploy" de `docs/production.md` y `git log`. Define si hay datos de prod para corregir.
- [x] **Datos locales**: consultar la base local para medir el impacto (cuántos avisos toca un cambio).
- [x] **Sitios a mano**: antes de agregar o cambiar una fuente, abrir la página (curl / navegador) y confirmar URL, filtro, cantidad de avisos y paginación.

## 4. Decidir

- [x] **Trade-offs**: para una decisión no obvia, opciones con lo que se gana y lo que se pierde, y una recomendación.
- [x] **ADR** en `docs/architecture.md` si cambia un dominio, dónde viven los datos, una dependencia o una regla de diseño.

## 5. Implementar

- [x] **Reglas de código de `CLAUDE.md`**: early returns, booleanos con nombre, SOLID, acciones para lo que cambia estado, config en vez de valores fijos.
- [x] **Regla de dependencias**: si un cambio la rompe, se arregla la dependencia o se hace un ADR; nunca se afloja el test.
- [x] **Laravel Pint** en los archivos tocados.

## 6. Tests

- [x] **Test nuevo por regla nueva**, escrito como especificación (el nombre dice la regla).
- [x] **Test que falle con el error** cuando se arregla un bug (así no vuelve).
- [x] **Suite completa** (`pest`) y tests de arquitectura. Si algo falla por otra causa (ej. cambios tuyos sin commitear), se aísla y se dice.

## 7. Probar con datos reales

- [x] **Correr en local** lo que el cambio afecta (`*:analyze`, `*:classify`, `market:snapshot`...) y revisar el resultado en la base, no solo en los tests.
- [x] **Dos lecturas** para una fuente nueva: la primera puede salir bien de casualidad.

## 8. Datos existentes

- [x] **Corregir lo ya guardado** si la regla nueva cambia datos viejos (comando de una sola vez, que se pueda repetir).
- [x] **"Próximo deploy"** en `docs/production.md` con los pasos de una sola vez para producción.

## 9. Documentación

- [x] **`docs/architecture.md`** si cambia un dominio, clase, flujo, filtro o comando.
- [x] **`CLAUDE.md`** si cambia una regla, un comando o una trampa.
- [x] **`docs/sources.md`** si se agrega, saca o descarta una fuente (con la decisión y el porqué).
- [x] **`docs/todo.md`**: marcar lo hecho y anotar lo que queda.
- [x] **`docs/production.md`** si cambian variables de entorno, el deploy o el scheduler.

## 10. Bugs

- [x] **Anotar en `docs/bugs.md`** todo error encontrado que mostraba mal información o movía promedios, y toda decisión que salió mal: qué pasaba, impacto, causa, arreglo y lección. También los que aparecen de casualidad mientras se hace otra cosa.

## 11. Cierre

- [x] **Resumen**: qué cambió, qué se probó y con qué resultado, qué quedó pendiente y qué hay que hacer en prod.
- [x] **No commitear ni pushear** sin que lo pidas.
