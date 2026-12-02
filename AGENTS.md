# Instrucciones para trabajar en InversKC

## Git y despliegue

El usuario indicó expresamente que todos los cambios realizados por el agente deben
quedar con commit y push, porque el proyecto se autodespliega desde Git.

- Completar y validar cada cambio coherente antes de crear su commit.
- Hacer commit y push de todos los cambios versionables propios al terminar cada
  entrega; no dejar cambios del agente pendientes solo en el equipo local.
- Trabajar sobre la rama acordada. Este repositorio usa `main` para producción y
  cada push a `main` activa `.github/workflows/deploy.yml` hacia Hostinger.
- La instrucción del usuario autoriza el commit y push de los cambios solicitados;
  no pedir de nuevo confirmación por el solo hecho de que exista autodespliegue.
- Revisar `git status` y el estado remoto antes de publicar. Conservar los cambios
  del usuario y no incluir modificaciones ajenas en los commits del agente.
- No usar push forzado, borrar historial ni versionar credenciales, dependencias,
  archivos de usuarios o temporales de verificación.
- Si el push falla, conservar el commit y explicar el bloqueo. No afirmar que un
  despliegue terminó correctamente sin comprobar el resultado del workflow.
- Informar los cambios, las verificaciones, el commit y el resultado del push.

## Contexto técnico

InversKC es una aplicación PHP 8.2 con MySQL y vistas PHP, sin framework.
Consultar `README.md` y `docs/revision_proyecto_2026_12_02.md` para el mapa funcional,
la arquitectura, el despliegue y los hallazgos de la revisión inicial.

- Las rutas se registran en `config/routes.php` y entran por `index.php?ruta=...`.
- Conviven controladores y modelos sin namespace con clases `App\` en `src/`.
- Mantener secretos en `config/local.php`, que está excluido de Git y del despliegue.
- Ejecutar las comprobaciones pertinentes al cambio. Para PHP: sintaxis de los
  archivos modificados y `composer test` cuando se afecte comportamiento cubierto.
- Las pruebas de persistencia necesitan una base MySQL de desarrollo aislada;
  pueden crear, modificar y borrar datos de prueba. No ejecutarlas contra producción.
- Diferenciar pruebas aprobadas de pruebas omitidas por falta de MySQL.
- No modificar fórmulas financieras, reglas periciales o catálogos normativos como
  consecuencia incidental de una tarea de documentación o revisión.
