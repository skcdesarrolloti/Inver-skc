# Análisis: Módulo de Avaluos Urbanos vs Resolución 620 de 2026 (IGAC)

> Documento de análisis comparativo. No se hicieron cambios al código fuente. Solo lectura del estado actual y comparación con los requerimientos de la nueva norma.

**Fecha del análisis:** 2026-08-03
**Norma vigente anterior:** Resolución 620 de 2008 (modificada por Res. 898 de 2014)
**Norma vigente nueva:** Resolución 620 de 2026 (IGAC) - sustituye a 620/2008 y 898/2014

## Archivos entregados

| Archivo | Descripcion | Hojas/Tablas |
|---|---|---|
| `00_indice_y_contexto.csv` | Metadata del analisis: normas, alcance, archivos revisados, conclusion | 1 tabla |
| `01_comparacion_estado_actual.csv` | Comparacion detallada tema por tema (50+ filas) | 1 tabla |
| `02_brechas_y_impacto.csv` | Brechas detectadas con prioridad y esfuerzo (29 filas) | 1 tabla |
| `03_recomendaciones_priorizadas.csv` | Acciones priorizadas por sprint (27 acciones) | 1 tabla |
| `04_checklist_ejecutivo.csv` | Checklist ejecutivo con fases, riesgos, contactos y firmas | 6 secciones |

## Conclusion ejecutiva

**El modulo NO es incompatible** con la Resolución 620 de 2026, pero **REQUIERE actualizacion** de:

- 🔴 **3 catalogos criticos** (tratamientos urbanisticos, tipos PH, SISPAC)
- 🟡 **4 hojas obligatorias** nuevas en el informe (Conclusiones, Limitaciones, Recomendaciones, Desviaciones)
- 🟡 **3 formulas adicionales** (Dixon, Grubbs, Bootstrap percentiles)
- 🟢 **TIR por zona** + Ross-Swan + depreciacion funcional

**Total estimado:** 106 horas en 5 semanas (5 sprints) para cubrir TODAS las fases.
**Minimo viable (Fases 1-3):** 39 horas en 3 semanas - suficiente para cumplir con lo normativo obligatorio.

## Orden de ejecución sugerido

1. **Sprint 1 (Fase 1 - Criticos):** 3 catalogos criticos, 9h. Bloquea produccion.
2. **Sprint 2 (Fase 2 - Obligatorios):** 4 hojas nuevas, 7h. Cumple obligaciones del informe.
3. **Sprint 3 (Fase 3 - Tecnicos):** TIR + tests + Ross-Swan, 23h. Mejora calidad tecnica.
4. **Sprint 4 (Fase 4 - Opcionales):** Plusvalia, MIDAS, etc., 41h. Refinamientos.
5. **Sprint 5 (Fase 5 - Validacion):** QA + manual + regresion, 26h. Validacion pre-produccion.

## Como usar estos archivos

### Abrir en Excel
Haga doble clic sobre cualquier archivo `.csv` y se abrira en Excel automaticamente. Cada archivo es una "hoja" independiente del analisis.

### Importar todas las hojas a un solo libro
1. Abra Excel
2. Cree un libro nuevo
3. Para cada CSV: `Datos > Obtener datos > Desde archivo > Desde texto/CSV`
4. Seleccione el archivo y el delimitador `coma`
5. Repita para los 5 archivos

### Filtrar y ordenar
- En `02_brechas_y_impacto.csv`: ordene por columna `Categoria` para ver primero las CRITICAS.
- En `03_recomendaciones_priorizadas.csv`: ordene por `Sprint` y `Prioridad` para ver el plan de ejecucion.
- En `04_checklist_ejecutivo.csv`: use los filtros por `Fase` para ver el avance.

## Archivos del modulo revisados (no modificados)

- `views/valuatoria/definicion_sujeto_comparables.php` (Definicion del Sujeto + Comparables)
- `views/valuatoria/avaluos_urbanos.php` (Estructura del informe valuatorio)
- `views/valuatoria/valoracion_cualitativa.php` (AHP + intensidad pericial)
- `config/valuatoria_urbana_schema.json` (Schema del modulo)
- `config/sispac_capitulos.json` (Catalogo SISPAC)
- `config/cartagena_barrios_ucg.json` (Barrios Cartagena)

## Proximos pasos sugeridos

1. **Revisar y aprobar** las fases propuestas con Product Owner.
2. **Coordinar con IGAC** para confirmar fechas de publicacion oficial de SISPAC 2026.
3. **Descargar SISPAC 2026 oficial** antes de iniciar Sprint 1.
4. **Iniciar implementacion** comenzando por Fase 1 (Items #1, #2, #3).

## Contacto para dudas

Para preguntas sobre el analisis o los cambios requeridos, consultar el archivo `01_comparacion_estado_actual.csv` (columnas "Estado Actual" vs "Requerimiento R 620/2026").
