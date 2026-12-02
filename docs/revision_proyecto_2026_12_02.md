# Revisión técnica y funcional de InversKC

Fecha: 2 de diciembre de 2026. Base revisada: commit `195d666`, rama `main`.

InversKC reúne avalúos, gestión patrimonial y planeación empresarial inmobiliaria
en una aplicación PHP con MySQL. Permite describir activos, construir proyectos,
comparar propuestas económicas, administrar crédito privado y preparar informes.
El código combina módulos operativos con pantallas todavía pendientes de desarrollo.

## Alcance de la revisión

Se inventariaron los 403 archivos versionados de la base inicial, se validó la
sintaxis de sus 160 archivos PHP y se comprobaron los destinos de las 165 rutas.
La lectura se concentró en los puntos de entrada, controladores, modelos,
servicios, secciones de las vistas, cálculos, pruebas y configuración de despliegue.
Los archivos más extensos se revisaron por estructura y bloques relevantes; esta
revisión no equivale a una auditoría exhaustiva de cada línea o fórmula.

La copia local no contiene `config/local.php` ni una base MySQL configurada. Por
ello, los resultados siguientes no certifican la operación completa en navegador,
el esquema real de producción, las integraciones externas ni la configuración de
Hostinger. La documentación normativa existente es material del repositorio y
no constituye una validación jurídica en esta revisión.

## Módulos y funciones

| Módulo | Función y archivos principales |
| --- | --- |
| Usuarios y acceso | Inicio y cierre de sesión, creación inicial de administrador, roles y administración de usuarios. `controllers/AuthController.php`, `models/Usuario.php`. |
| Dashboard | Resume utilidades, dividendos, reinversión, subordinada, activos y proyección patrimonial; usa valores por defecto cuando no hay registros. `controllers/DashboardController.php`. |
| Empresa de inversiones | Datos de la subordinada, aportes y configuración empresarial; importación y plantilla Excel. `controllers/EmpresaController.php`, `models/Empresa.php`. |
| Simulador | Compara reparto de dividendos, reinversión y capitalización de subordinada; guarda escenarios. `controllers/SimuladorController.php`, `models/Simulacion.php`. |
| Proyección patrimonial | Proyección a diez años con aportes, rentabilidad, capitalización de rentas y valorización; resumen a uno, cinco y diez años. `controllers/ProyeccionController.php`. |
| Activos y fichas base | Datos del activo, POT, terreno, situación jurídica, programa de áreas, tipologías, costos directos e indirectos, APU, ingresos, cronograma, riesgos y resultados. `controllers/ProyectosController.php`, `controllers/ProyectoController.php`, `models/Proyecto.php`, `views/proyectos/form.php`. |
| Gestión patrimonial | Maestro de inmuebles, importación CSV y sincronización web, borradores, escenarios, costos de adquisición y valoración residual. `controllers/PatrimonialController.php`, `models/Patrimonial.php`, `models/PatrimonialMaestro.php`, `models/PatrimonialResidual.php`. |
| Valoración de propuestas | Clientes, requerimientos, propuestas, autoguardado con revisión y motor financiero de escenarios. `controllers/ValoracionPropuestasController.php`, `models/ValoracionPropuesta.php`, `src/ValoracionPropuestas/`. |
| Operaciones estructuradas | Operaciones vinculadas a proyectos, participantes, financiación, modelo del operador e historial. Permite duplicar y archivar operaciones. `controllers/OperacionesEstructuradasController.php`, modelos `Operacion*`. |
| Gestión valuatoria | Avalúos urbanos y de posesión, sujeto y comparables, entorno, características jurídicas, propiedad horizontal, valoración cualitativa, métodos multicriterio e informes. `controllers/ValuatoriaController.php`, `src/Service/`, `views/valuatoria/`. |
| Crédito privado | Clientes, codeudores, cupos, créditos, garantías, cuotas, pagos, refinanciación, cartera, documentos y reporte contable. `controllers/CreditoPrivadoController.php`, `models/CreditoPrivado.php`. |
| Control documental | Expedientes, versiones de documentos, revisión, descarga, auditoría y solicitudes de firma digital con webhook. `controllers/ControlDocumentalController.php`, `models/ControlDocumental.php`, `models/FirmaDigital.php`, `models/FirmaDigitalGateway.php`. |
| Informe GRI y asamblea | Edición por secciones, guardado, vista previa e impresión del informe anual. `controllers/InformeController.php`, `models/InformeGRI.php`. |
| Configuración | Parámetros generales, crédito, patrimonio, cotizaciones, cláusulas, catálogos e integración de firmas. `controllers/ConfiguracionController.php`, `models/Configuracion.php`. |
| Pendientes | Capital Óptimo tiene pantalla inicial. Contabilidad del grupo, traslado de inmuebles y documentos automáticos generales usan `PlaceholderController`. Estos últimos son distintos de los documentos ya implementados en crédito y control documental. |

## Arquitectura y datos

`index.php` carga configuración, Composer y funciones globales, comprueba la sesión
y despacha la ruta definida en `config/routes.php`. Las rutas públicas son login,
procesamiento de login y webhook de firma digital. Las demás requieren sesión.

Los 17 archivos de `controllers/` contienen controladores HTTP y el colaborador
`ProyectoController`, que devuelve datos al controlador HTTP `ProyectosController`.
Los 23 archivos de `models/` acceden a MySQL mediante PDO. `src/` aporta 44 archivos
con clases base, infraestructura, servicios y el dominio de propuestas. Composer
carga `App\` mediante PSR-4; `src/Support/class_aliases.php` conserva los nombres
globales `Database`, `BaseController` y `BaseModel`.

Las 46 vistas mezclan plantillas PHP, HTML y abundante JavaScript. Usan Bootstrap,
Bootstrap Icons, Chart.js, fuentes externas y recursos locales. El comportamiento
del navegador no está concentrado únicamente en `assets/js/`: buena parte vive
dentro de las vistas. Algunas pantallas conservan borradores en almacenamiento
del navegador, además de sesión y base de datos.

`config/app.php` define moneda COP, zona America/Bogota y configuración base;
`config/local.php` la sobrescribe por entorno. Los catálogos contienen referencias
de barrios y normatividad de Cartagena, SISPAC, presupuestos, insumos y variables
de avalúo. `uploads/valuatoria/igac_tipologias/` contiene el catálogo fotográfico
IGAC versionado; los demás archivos de usuarios no se versionan.

La persistencia combina tablas relacionales con cargas JSON. Varios modelos crean
tablas o agregan columnas al usarse; otros presuponen tablas previamente creadas.
No hay un esquema completo reproducible versionado en `database/` en esta copia.

## Cálculos y relaciones entre módulos

Las fichas base alimentan la evaluación del proyecto y las operaciones
estructuradas. Estas añaden participantes, financiación y modelo de operador;
las propuestas pueden conservar el contexto de una operación. El maestro
patrimonial suministra activos para las fichas. En valuatoria se relacionan
expedientes, datos del sujeto, comparables, análisis jurídicos, entorno y peritos.

`helpers/ProyectoCalculator.php` concentra ingresos, costos, flujos, VPN, TIR,
recuperación y residual estático o dinámico. No es el único lugar con fórmulas:
los controladores y las vistas también contienen cálculos.

`src/ValoracionPropuestas/` separa dominio, repositorios, ensamblaje, integridad y
motor financiero. Resuelve escenarios contractuales, cánones, indexación,
factores de monto y tiempo, financiación y métricas. Los resultados incluyen
flujos mensuales, versión del motor, factores efectivos y snapshots con checksum.
El servicio de cálculo oficial impide guardar cuando hay errores bloqueantes de
integridad. El autoguardado de borradores es un flujo distinto.

`PosesionAHPService` calcula prioridades y consistencia de matrices, agregación
geométrica de evaluaciones e incidencia de subfactores. Sus pruebas cubren
evidencia faltante, pesos, naturaleza inversa y justificación de divergencias.
`PdfPlanParser` y `CaphReglamentoExtractor` extraen información de documentos;
algunas alternativas de extracción requieren herramientas del sistema u OCR.

## Despliegue y Git

El remoto configurado es `https://github.com/skcdesarrolloti/Inver-skc.git`.
Un push a `main` o una ejecución manual activa `.github/workflows/deploy.yml`:

1. Comprueba sintaxis PHP e instala dependencias desde `composer.lock`.
2. Ejecuta PHPUnit con `continue-on-error: true`.
3. Si están los secrets de Hostinger, instala dependencias de producción.
4. Prepara SSH y exige que exista `config/local.php` en el servidor.
5. Sincroniza por rsync con `.github/deploy-filter.txt`, sin `--delete`.

El filtro preserva configuración local, logs y archivos subidos; solo publica el
catálogo IGAC de `uploads/`. Excluye documentación, pruebas y herramientas.
Si faltan secrets, el trabajo omite el despliegue con una advertencia: un workflow
sin error no prueba por sí solo que se publicaron archivos. No hay ejecución de
migraciones, comprobación HTTP posterior ni rollback automático en el workflow.

La regla solicitada por el usuario queda en `AGENTS.md`: completar y verificar los
cambios propios, hacer commit y push en cada entrega y reportar el resultado.

## Hallazgos priorizados

| Prioridad | Hallazgo y evidencia | Consecuencia o siguiente acción |
| --- | --- | --- |
| Alta | El webhook público solo rechaza un secreto incorrecto cuando el secreto esperado no está vacío. `controllers/ControlDocumentalController.php`, método `webhookFirmaDigital`. | Con secreto vacío, el código permite procesar estados sin autenticar el callback si se conoce una solicitud externa existente. Rechazar configuración incompleta antes de actualizar solicitudes. No se comprobó la configuración del servidor. |
| Alta | `bin/migrate.php` apunta a `database/migrations`, directorio ausente; `MigrationRunner` lanza una excepción si no existe. Los repositorios `vp_*` presuponen tablas existentes. | Una instalación nueva no dispone de un proceso completo de creación del esquema. Recuperar y versionar las migraciones y verificar una instalación limpia en una BD de desarrollo. |
| Alta | PHPUnit tiene `continue-on-error: true` y el workflow no configura MySQL para las pruebas de integración. | Se puede desplegar con pruebas fallidas o persistencia sin verificar. Preparar una BD de pruebas y hacer bloqueantes las comprobaciones necesarias para producción. |
| Media | El login guarda la identidad autenticada sin regenerar el identificador de sesión. `controllers/AuthController.php`, método `procesarLogin`. | Regenerar la sesión tras autenticar y revisar parámetros de cookies en el entorno real. |
| Media | `index.php` imprime el mensaje de la excepción en la respuesta de error. | Puede revelar detalles internos, incluidos errores de conexión o SQL. Registrar el detalle en el servidor y devolver un mensaje general en producción. |
| Media | El login almacena rol pero no permisos; `validarAccesoValuatoria` permite el acceso cuando no hay lista de permisos. Configuración global exige sesión sin comprobar rol administrativo. | La restricción por usuario o rol no es uniforme. Definir primero qué módulos y parámetros debe poder usar cada perfil y aplicar esa política en el servidor. |
| Media | `ValuatoriaController.php` supera 1 MB, y varias vistas también concentran cientos de KB de código. | Cambiar una pantalla puede afectar persistencia y fórmulas. Separar responsabilidades gradualmente, conservando pruebas de regresión y evitando una reescritura indiscriminada. |
| Media | La vista de avalúos solicita `/assets/anexos/midas_uso_suelo_010100550289906.json`, ausente del repositorio. La ficha referencia `config/apu_presupuesto_base.json`, también ausente, y tiene alternativas HTTP bajo `config/`, bloqueadas por `.htaccess`. | Comprobar los anexos y la importación de APU en una instalación limpia. Hay catálogos embebidos y lecturas PHP de respaldo para algunos datos; no se concluye que todo el formulario falle. |
| Baja | El schema urbano comienza con BOM UTF-8. El cargador del controlador lo retira, pero `AvaluosUrbanosService::cargarSchema` no lo hace. | El cargador del servicio devuelve un arreglo vacío para ese archivo. Unificar los cargadores antes de reutilizar el servicio. La ruta actual del controlador sí contempla el BOM. |
| Baja | Composer avisa que dos clases de prueba sin namespace no cumplen el prefijo PSR-4 de pruebas. | Alinear namespaces y autoload. PHPUnit sí descubre y ejecuta esas pruebas por su directorio. |

Los hallazgos describen el código revisado. En esta entrega no se modificaron
reglas de negocio, seguridad, fórmulas ni configuración de ejecución.

## Verificaciones realizadas

| Comprobación | Resultado |
| --- | --- |
| `composer install --no-interaction --prefer-dist` | Instalación local desde el lock completada; dos advertencias PSR-4 de pruebas. |
| `composer validate --no-check-publish` | Configuración válida. |
| `php -l` sobre todos los PHP versionados | 160 archivos aprobados. |
| Destinos de `config/routes.php` | 165 rutas con clase y método público existentes; no se instanciaron controladores ni se consultó MySQL. |
| JSON de configuración y catálogo IGAC | Ocho archivos admitidos directamente por `json_decode`; el noveno, schema urbano, requiere retirar el BOM como hace su controlador. |
| `composer test` | 47 pruebas descubiertas, 40 aprobadas, 7 omitidas por falta de MySQL; 230 aserciones, sin fallos. |
| `php bin/audit_cash_flow_regression.php` | Nueve escenarios de referencia reproducidos; diferencias monetarias absolutas inferiores a 0,000002 COP. Es una comparación diagnóstica; las aserciones de regresión están además en PHPUnit. |

Quedan pendientes de un entorno de desarrollo con datos: pruebas de persistencia,
recorridos de navegador, carga y descarga de documentos, OCR, callbacks de firmas,
sincronizaciones y comprobación del despliegue real. Las pruebas de persistencia
crean y eliminan datos, por lo que requieren una base aislada de producción.
