# Plan de reconfiguración del módulo de Faltas Disciplinarias

**Proyecto:** Revisión de Desempeño  
**Fecha de creación:** 21 de diciembre de 2026  
**Estado del plan:** Fases 1 a 13 implementadas — activación, revisión manual y retiro final pendientes

## 1. Objetivo

Reorganizar el módulo de faltas disciplinarias para que el proceso sea:

- Intuitivo y fácil de operar.
- Lineal cuando corresponda y con ramas claras.
- Capaz de generar todos los documentos oficiales del proceso.
- Auditable de principio a fin.
- Compatible con los registros y datos existentes.
- Implementable por etapas, sin dejar de usar el módulo actual.
- Reversible mediante activación gradual.

El proceso nuevo debe abarcar:

1. Registro de la falta.
2. Citación a descargos.
3. Formulario o cuestionario previo.
4. Acta de descargos.
5. Primera decisión.
6. Apelación, cuando aplique.
7. Decisión final y cierre.
8. Generación, versionado y conservación de los PDF.

## 2. Regla principal adoptada

Cuando en la primera decisión se seleccione **únicamente “Llamado de atención”**, el proceso:

1. Guarda la decisión.
2. Genera el documento de cierre o decisión.
3. Registra la fecha final.
4. Pasa directamente al estado final.
5. No habilita la etapa de apelación.

Si el llamado de atención se combina con una sanción, suspensión o terminación, prevalece la ruta disciplinaria de la medida mayor y el proceso sí pasa por la etapa de apelación o confirmación de no apelación.

## 3. Principios para no dañar lo existente

- No borrar columnas, tablas, rutas ni vistas al iniciar.
- No cambiar físicamente los estados históricos de forma automática.
- No sobrescribir PDF generados anteriormente.
- No renombrar archivos de datos existentes durante la migración.
- Crear cambios de base de datos únicamente aditivos.
- Conservar las banderas actuales como compatibilidad:
  - `llamado_atencion`
  - `sancion`
  - `suspencion`
  - `terminacion_contrato`
  - `compromiso`
  - `apelo`
  - `respondio_apelacion`
- Activar el proceso nuevo de forma predeterminada mediante configuración global.
- No exponer alternancias internas al usuario final.
- Retirar código antiguo solamente después de validar y normalizar los registros.
- Mantener los nombres actuales de rutas como adaptadores mientras existan enlaces externos o registros antiguos.

## 4. Diagnóstico del comportamiento actual

El módulo funciona actualmente con los estados:

| Estado | Etiqueta |
|---:|---|
| `0` | Desactivada |
| `1` | Por gestionar |
| `2` | En descargos |
| `3` | Por tomar decisión |
| `4` | Primera decisión |
| `5` | En apelación |
| `6` | Decisión final |

Los principales problemas que la reconfiguración debe resolver son:

- La opción “Cerrar en primera decisión” no cierra realmente.
- “No apeló” conduce actualmente a estado `5`.
- El valor `suspencion = 5` se utiliza para representar “Cerrar sin sanción”.
- Pueden seleccionarse medidas contradictorias o no seleccionar ninguna.
- Las medidas son banderas, no producen de forma automática llamados, suspensiones ni terminaciones en los otros módulos.
- Los descargos resumidos y el acta detallada son dos procesos separados.
- La respuesta del cuestionario puede quedar desconectada del acta.
- El acta de descargos descarga un PDF, pero no lo conserva como documento histórico.
- No existe generación automática del PDF de citación.
- No existen formatos de versión para decisiones, apelaciones y respuesta final.
- Algunas rutas de descargos y cuestionarios requieren reorganizarse dentro de autenticación y permisos.
- Las reglas de transición no se validan de manera central.
- Los registros históricos pueden tener combinaciones de estado y medidas que no coinciden.

## 5. Flujo propuesto

```text
Registro de falta
       |
       v
Gestión inicial
       |
       +--> Citar a descargos
       |         |
       |         v
       |    Formulario de preguntas
       |         |
       |         v
       |    Acta de descargos
       |         |
       +---------+
       |
       v
Por tomar decisión
       |
       +--> Cerrar sin sanción -----------------------------> Finalizado
       |
       +--> Llamado de atención únicamente ----------------> Finalizado
       |
       +--> Sanción / Suspensión / Terminación
                   |
                   v
             Primera decisión
                   |
                   +--> No apeló -----------------------------> Finalizado
                   |
                   +--> Apeló
                         |
                         v
                    En apelación
                         |
                         v
                    Respuesta final
                         |
                         v
                      Finalizado
```

El paso directo de “Gestión inicial” a “Por tomar decisión” puede conservarse como excepción, pero deberá:

- Estar autorizado.
- Solicitar una justificación obligatoria.
- Registrar que no se realizó descargo.
- Quedar visible en la auditoría.

## 6. Significado de cada etapa

### 6.1 Registro de la falta

Datos mínimos:

- Trabajador válido.
- Contrato o código.
- Fecha y hora del reporte.
- Fecha y hora de la falta.
- Tipo y clase de falta.
- Labor.
- Descripción.
- Testigos.
- Evidencias y comentarios.

Al finalizar el registro:

- El estado queda en `1`.
- Se crea el movimiento `Creación`.
- No se generan todavía documentos de citación.

### 6.2 Gestión inicial

La pantalla mostrará únicamente las acciones válidas:

- **Citar a descargos.**
- **Pasar directo a decisión con justificación.**

La opción “Citar a descargos” solicitará:

- Fecha.
- Hora.
- Lugar.
- Medio de notificación.
- Observaciones de Gestión Humana.

Después deberá poder:

1. Guardar borrador.
2. Previsualizar la citación.
3. Generar el PDF.
4. Registrar la notificación.
5. Continuar al descargo.

### 6.3 Formulario o cuestionario previo

El cuestionario existente se convertirá en la fuente de preguntas del descargo.

Reglas:

- El listado técnico conservará compatibilidad con su estructura interna, pero el usuario no verá versiones.
- Las preguntas tendrán orden.
- Las preguntas podrán agregarse y editarse antes de iniciar el acta.
- Las respuestas se registran exclusivamente durante la diligencia.
- Al pasar al acta, se copia el listado vigente de preguntas.
- Un acta final nunca dependerá de ediciones posteriores del cuestionario.

El usuario podrá:

- Agregar preguntas.
- Editar preguntas existentes.
- Continuar al acta cuando el listado esté completo.
- No generar PDF, versiones ni copias documentales en este paso.

### 6.4 Acta de descargos

El acta recibirá automáticamente:

- Trabajador.
- Documento.
- Labor.
- Falta relacionada.
- Fecha y hora de la diligencia.
- Preguntas congeladas.
- Respuestas congeladas.
- Comentarios.
- Testigos.
- Firmas o constancias.

El acta admitirá:

- Guardado como borrador.
- Vista previa.
- Corrección antes de finalizar.
- Finalización con versión.
- Descarga posterior.

Al finalizar el acta:

- Se guarda una versión de preguntas y respuestas.
- Se genera y conserva el PDF.
- Se cambia el estado a `3`.
- Se registra el movimiento `Acta de descargos finalizada`.

### 6.5 Primera decisión

La selección se cambiará de varias casillas ambiguas a una **decisión principal**:

- Cerrar sin sanción.
- Llamado de atención.
- Sanción.
- Suspensión.
- Terminación de contrato.

“Compromiso” se tratará como una medida complementaria.

La interfaz no permitirá:

- Guardar sin decisión principal.
- Combinar decisión de cierre con una sanción.
- Marcar llamado de atención y cierre sin sanción como si fueran decisiones distintas.

#### Matriz de resultado

| Decisión principal | Medidas complementarias | Siguiente etapa | Estado final inmediato |
|---|---|---|---|
| Cerrar sin sanción | Compromiso, opcional | Finalizado | Sí |
| Llamado de atención | Compromiso, opcional | Finalizado | Sí |
| Sanción | Compromiso, llamado u otras medidas permitidas | Primera decisión pendiente de apelación | No |
| Suspensión | Compromiso u otras medidas permitidas | Primera decisión pendiente de apelación | No |
| Terminación de contrato | Medidas documentales permitidas | Primera decisión pendiente de apelación | No |

Para sanción, suspensión o terminación:

- El estado cambia a `4`.
- Se guarda la fecha de decisión.
- Se genera el PDF de primera decisión.
- Se establece la fecha límite de apelación.
- Se habilita la decisión “Apeló” o “No apeló”.

La cantidad de días del plazo de apelación debe quedar en configuración y no repetirse en texto dentro de varias pantallas.

### 6.6 No apeló

Al confirmar “No apeló”:

- Se guarda la fecha de confirmación.
- Se conserva la primera decisión.
- Se establece el resultado definitivo.
- Se genera o confirma el documento final.
- El proceso pasa directamente a `6`.

No debe pasar primero a “En apelación”.

### 6.7 Apelación

Al registrar una apelación:

- Se guarda fecha.
- Se guarda comentario o argumento.
- Se puede cargar evidencia.
- Se genera el acuse o recibimiento.
- El proceso pasa a `5`.

### 6.8 Respuesta a la apelación

Para finalizar se exige:

- Respuesta.
- Fecha.
- Resultado de la revisión.
- Usuario responsable.

Al guardar:

- Se genera la respuesta final.
- Se actualiza el resultado del proceso.
- El estado pasa a `6`.

No se permitirá finalizar únicamente seleccionando “No respondida”.

## 7. Documentos PDF del proceso

Todos los PDF nuevos usarán como base:

- `public/formato/header.jpg`
- `public/formato/footer.jpg`

Actualmente esos archivos están presentes en la carpeta `public/formato` y no deben ser modificados dentro de la reconfiguración.

### Documentos a generar

1. Citación a diligencia de descargos.
2. Formulario o interrogatorio previo.
3. Acta de descargos.
4. Primera decisión disciplinaria.
5. Acuse de recibimiento de apelación.
6. Respuesta a apelación / decisión final.
7. Resumen completo del proceso, cuando se requiera para consulta o reporte.

### Reglas comunes para PDF

- Header en todas las páginas.
- Footer en todas las páginas.
- Márgenes reservados para que el texto no se superponga.
- Nombre del documento.
- Código o referencia del proceso.
- Número de página.
- Fecha de generación.
- Versión.
- Usuario que generó el documento.

### Conservación de versiones

Cada generación debe registrar:

- ID del proceso.
- Tipo de documento.
- Versión.
- Ruta del archivo.
- Fecha y hora.
- Usuario.
- Estado: borrador, generado, notificado o anulado.

Regenerar un documento no debe borrar la versión anterior. La versión vigente se marcará explícitamente.

## 8. Cambios de interfaz

La interfaz actual basada en un modal por estado se reemplazará de forma gradual por una ficha del proceso.

### Estructura propuesta

#### Encabezado

- Nombre del trabajador.
- Documento.
- Código.
- Fecha de la falta.
- Estado actual.
- Resultado actual, si existe.

#### Línea de tiempo

1. Registro.
2. Citación.
3. Preguntas.
4. Descargos.
5. Decisión.
6. Apelación.
7. Cierre.

Cada etapa tendrá:

- Pendiente.
- En curso.
- Completada.
- Omitida con justificación.

#### Acción principal

Solo se mostrará la acción que corresponde al estado actual. El botón deberá indicar con precisión qué ocurrirá:

- “Generar citación”.
- “Cerrar formulario de preguntas”.
- “Finalizar acta”.
- “Registrar decisión”.
- “Registrar que no apeló”.
- “Registrar apelación”.
- “Registrar respuesta final”.

#### Centro documental

Mostrará:

- Citación.
- Formulario.
- Acta.
- Primera decisión.
- Apelación.
- Respuesta final.
- Evidencias cargadas.

Para cada documento:

- Ver.
- Descargar.
- Ver historial de versiones.
- Generar nueva versión, si está permitido.

#### Vista de cierre

Al seleccionar un llamado de atención como única decisión, la interfaz mostrará una advertencia visible:

> “Esta decisión finalizará el proceso sin pasar por apelación.”

Se pedirá una confirmación antes de guardar el cierre.

## 9. Estructura de datos propuesta

### 9.1 Cambios sobre `faltas_disciplinarias`

Agregar campos de forma compatible y no destructiva, por ejemplo:

- Versión del flujo.
- Decisión principal.
- Resultado final.
- Motivo de cierre.
- Motivo de omisión de descargos.
- Fecha de primera decisión.
- Fecha límite de apelación.
- Fecha de cierre.
- Fecha de notificación de citación.
- Medio de notificación.
- Lugar de citación.

Las columnas antiguas se conservarán durante la transición.

### 9.2 Documentos del proceso

Crear una tabla dedicada para documentos disciplinarios en lugar de agregar muchas rutas PDF a la tabla principal.

Contenido sugerido:

- `falta_disciplinaria_id`
- `tipo`
- `version`
- `ruta`
- `vigente`
- `estado`
- `fecha_generacion`
- `usuario_id`

### 9.3 Cuestionarios y respuestas

Agregar:

- Versión al cuestionario.
- Estado abierto/cerrado.
- Fecha de cierre.
- Actualización de respuestas existente en vez de duplicación.

Conservar en el descargo una copia congelada de:

- Texto de la pregunta.
- Tipo.
- Orden.
- Respuesta.

### 9.4 Descargos

Agregar:

- Versión del acta.
- Estado borrador/finalizado.
- Fecha de finalización.
- Referencia al documento vigente.
- Copia congelada del formulario.

## 10. Auditoría

Cada transición debe generar un movimiento identificable:

- Registro creado.
- Citación preparada.
- Citación generada.
- Citación notificada.
- Cuestionario cerrado.
- Acta guardada.
- Acta finalizada.
- Primera decisión registrada.
- Cierre con llamado de atención.
- Cierre sin sanción.
- Apelación registrada.
- No apelación confirmada.
- Respuesta final registrada.
- Proceso finalizado.
- Proceso desactivado.

Cada movimiento debe guardar:

- Proceso.
- Usuario.
- Fecha y hora.
- Acción legible.
- Estado anterior.
- Estado nuevo.
- Referencia a documento, cuando exista.

## 11. Permisos

Las restricciones se deben aplicar tanto en la interfaz como en el servidor.

### Lectura

Roles autorizados para consultar faltas y documentos.

### Creación de faltas

Roles autorizados para reportar incidencias.

### Gestión disciplinaria

Administrador y Gestión Humana.

### Desactivación

Únicamente administrador, salvo que se defina otro rol explícito.

### Rutas

Todas las rutas del proceso, incluidos descargos, cuestionarios, respuestas, avisos y PDF, deben quedar dentro de autenticación y validación de permiso.

## 12. Compatibilidad de registros antiguos

### `workflow_version = 1`

Todos los registros existentes se identificarán como flujo anterior.

#### Estado `1`

Puede continuar normalmente en el flujo nuevo.

#### Estado `2`

Se solicita completar los documentos pendientes antes de avanzar.

#### Estado `3`

Puede continuar con la decisión nueva.

#### Estado `4`

- Si solo tiene llamado de atención, se mostrará como candidato a finalizar.
- Si tiene sanción, suspensión o terminación, se mostrará como primera decisión pendiente de apelación.
- No se cambiará automáticamente.

#### Estado `5`

- Si `apelo = 1`, continuará a respuesta final.
- Si `apelo = 0`, se mostrará como inconsistencia histórica y se solicitará normalizarla.

#### Estado `6`

Se mantiene finalizado y se limita a consulta o edición administrativa autorizada.

#### `suspencion = 5`

Se interpretará como “Cerrar sin sanción” únicamente al presentar datos históricos. El nuevo flujo no volverá a usar ese valor.

### Registros con datos incompletos

La ficha mostrará un aviso:

- “Registro histórico”.
- Qué información falta.
- Qué acción controlada permite completarlo.

No se ejecutará una corrección masiva sin revisión y autorización.

## 13. Importación

La importación existente debe continuar aceptando su formato actual durante la transición.

Cambios propuestos:

- Convertir los nombres antiguos a la decisión principal nueva.
- Mantener la posibilidad de importar registros históricos.
- Registrar como “Importación” y no como “Creación”.
- Rechazar o reportar combinaciones imposibles.
- No cambiar el estado histórico sin registrar la conversión aplicada.
- Agregar a la guía los nuevos campos únicamente después de habilitar el flujo nuevo.

## 14. Integración con otros módulos

### Llamados de atención

Si el resultado final es llamado de atención:

- No duplicar un registro que ya exista.
- Crear uno o vincular uno existente según el diseño que se adopte.
- Guardar la relación mediante un identificador.
- Conservar el PDF generado por el proceso.

### Suspensiones

La lista de faltas disponibles debe usar la decisión final o una relación explícita de suspensión, no depender solamente de `sancion`.

### Revisión de desempeño

Los conteos deben:

- Excluir faltas desactivadas.
- Diferenciar proceso abierto y proceso finalizado.
- Mostrar resultado final.
- Enlazar al detalle de la falta.

### Reportes

Los reportes deben incluir:

- Estado real.
- Resultado final.
- Decisión principal.
- Apelación.
- Documentos generados.
- Historial de versiones del PDF cuando aplique.

## 15. Implementación por fases

## Fase 1 — Reglas y base compatible

**Estado:** Completada el 21 de diciembre de 2026.

- [x] Documentar y aprobar estados.
- [x] Documentar la matriz de decisiones.
- [x] Crear configuración del flujo nuevo.
- [x] Definir permisos.
- [x] Definir formato de los datos históricos.
- [x] Evitar cambios destructivos.

Entregables de la fase:

- Configuración central en `config/disciplinary_workflow.php`.
- Clase de acceso a reglas en `app/Support/DisciplinaryWorkflow.php`.
- Interruptor desactivado mediante `DISCIPLINARY_WORKFLOW_V2=false`.
- Estados, colores, transiciones, decisiones, permisos y compatibilidad histórica centralizados.
- Etiquetas y permisos visuales actuales conectados a la nueva configuración sin cambiar el comportamiento operativo.
- Plazo de apelación inicialmente configurado en 3 días hábiles y marcado como pendiente de confirmación.

## Fase 2 — Estructura de datos

**Estado:** Completada en código el 21 de diciembre de 2026.

- [x] Crear migraciones aditivas.
- [x] Agregar campos nuevos con valores iniciales seguros.
- [x] Crear tabla de documentos.
- [x] Agregar versión del flujo.
- [x] Corregir compatibilidad del historial de movimientos.
- [x] Actualizar relaciones y conversiones de modelos.

Entregables de la fase:

- Migraciones de compatibilidad para `descargos` y `respuestas`.
- Campos aditivos del flujo nuevo en `faltas_disciplinarias`.
- Tabla `documentos_disciplinarios` para versiones y trazabilidad de PDF.
- Campos de versión y cierre para cuestionarios y actas.
- Estados anterior/nuevo y referencia documental para movimientos.
- Modelo `DocumentoDisciplinario`.
- Relaciones actualizadas en faltas, descargos, cuestionarios, respuestas y movimientos.
- Corrección de la tabla utilizada por `MovimientoProceso`.

Se ejecutó `php artisan migrate` al completar la fase 4. Laravel respondió `Nothing to migrate`, por lo que no reportó migraciones pendientes en su registro.

## Fase 3 — Motor central del proceso

**Estado:** Completada en código el 21 de diciembre de 2026. El motor permanece desactivado.

- [x] Crear servicio único de transiciones.
- [x] Validar estado actual.
- [x] Implementar regla de llamado de atención como cierre.
- [x] Implementar “No apeló” como cierre directo.
- [x] Registrar estado anterior y nuevo.
- [x] Impedir combinaciones contradictorias.
- [x] Implementar transacciones para cambios del proceso y auditoría.

Entregables de la fase:

- Servicio central `DisciplinaryWorkflowService`.
- Bloqueo de registro durante cada transición.
- Validación de estados antes de guardar.
- Autorización de servidor para gestionar o desactivar procesos.
- Transacciones para proceso, decisión y movimiento.
- Cierre inmediato para llamado de atención o cierre sin sanción.
- Flujo `4 -> 6` para no apelación y `4 -> 5 -> 6` para apelación.
- Resoluciones de apelación: confirmar, modificar o revocar.
- Detección de datos históricos ambiguos antes de finalizar.
- Comprobación explícita de que las migraciones estén aplicadas antes de habilitar el flujo.
- Ningún controlador existente utiliza todavía el motor; se integrará en las fases funcionales posteriores.

## Fase 4 — Infraestructura de PDF

**Estado:** Completada en código el 21 de diciembre de 2026.

- [x] Crear plantilla común.
- [x] Integrar `public/formato/header.jpg`.
- [x] Integrar `public/formato/footer.jpg`.
- [x] Ajustar márgenes y paginación.
- [x] Guardar documentos por versión.
- [x] Mantener las vistas PDF anteriores como compatibilidad.

Entregables de la fase:

- Plantilla base en `resources/views/faltas_disciplinarias/pdf/layout.blade.php`.
- Header y footer corporativos provenientes de `public/formato`.
- Catálogo central de tipos documentales.
- Servicio `DisciplinaryDocumentService` para renderizar y conservar PDF.
- Versionado automático y marcado de una única versión vigente.
- Almacenamiento fuera de `public` y descarga únicamente mediante ruta autenticada.
- Limpieza del archivo si falla la transacción de base de datos.
- Conservación de las vistas PDF actuales como compatibilidad.

## Fase 5 — Citación a descargos y formulación de cargos

**Estado:** Completada en código el 21 de diciembre de 2026.

- [x] Crear formulario de citación.
- [x] Validar fecha, hora, lugar y medio.
- [x] Formular hechos, conclusión y fundamentos.
- [x] Generar citación y formulación de cargos en un solo PDF.
- [x] Guardar versión.
- [x] Registrar envío o notificación.
- [x] Avanzar a etapa de descargos.

Entregables de la fase:

- Página protegida para programar la citación y redactar la formulación de cargos.
- Campos para hechos, conclusión preliminar, normas, contrato y pruebas.
- PDF único `citation` con carta de citación y formulación anexa, siguiendo la estructura del documento de referencia.
- Revisión del formato guardada en los metadatos para reconocer plantillas antiguas y actualizarlas al guardar.
- Header y footer corporativos en el documento.
- Un solo documento de citación; editar y guardar reemplaza el PDF vigente.
- Registro de fecha y medio de notificación.
- Historial de notificaciones con fecha, medio, observaciones y usuario, visible en un modal.
- Selección guiada del medio de notificación mediante lista desplegable.
- Carga de anexos reales desde el formulario: PDF, imágenes, Word, Excel y TXT.
- Consulta y descarga de anexos almacenados de forma privada.
- Las imágenes se incrustan como páginas visibles del PDF y los PDF se anexan a continuación.
- La interfaz no muestra versiones ni acciones para eliminarlas o regenerarlas.
- La notificación puede registrarse después de generar; no bloquea la preparación de preguntas.
- Transición controlada de estado `1` a `2`.

## Fase 6 — Preparación de preguntas

**Estado:** Completada en código el 21 de diciembre de 2026.

- [x] Mantener compatibilidad interna del listado.
- [x] Crear preguntas únicamente como texto.
- [x] Retirar tipos, opciones y respuestas de la preparación.
- [x] Permitir editar y agregar preguntas.
- [x] Continuar al acta sin generar documentos ni versiones visibles.

Entregables de la fase:

- Servicio con creación, preguntas simples y cierre.
- Cada pregunta contiene únicamente su texto y orden.
- No se muestran respuestas, tipos ni opciones durante esta preparación.
- Copia cerrada lista para servir como base del acta.
- No existe PDF ni listado de versiones en la interfaz de preguntas.

## Fase 7 — Acta de descargos

**Estado:** Completada en código el 21 de diciembre de 2026.

- [x] Reorganizar el acta como flujo por pasos.
- [x] Importar las preguntas cerradas.
- [x] Diligenciar respuestas durante la audiencia.
- [x] Agregar preguntas nuevas en la audiencia.
- [x] Guardar borrador.
- [x] Finalizar acta.
- [x] Generar un único PDF conservado.
- [x] Permitir editar el acta final pendiente de decisión sin crear versiones.
- [x] Pasar a estado `3`.

Entregables de la fase:

- Servicio del acta con borrador y finalización.
- Datos reales de la diligencia, trabajador, acompañamiento, secretaría y asistentes.
- Respuesta escrita inmediatamente debajo de cada pregunta.
- Preguntas nuevas incorporadas en la misma acta, sin duplicar las preparadas.
- Observaciones, hora de cierre y firmas.
- Un único PDF `disciplinary_hearing` con header y footer corporativos.
- El acta final puede editarse mientras está en estado `3`; el PDF vigente se reemplaza en el mismo documento.
- No existe acción ni listado de “nueva versión” en la interfaz.
- Vinculación entre acta, proceso y documento vigente.
- Transición transaccional de estado `2` a `3`.
- Ruta protegida para ver o regenerar el PDF del acta.

## Fase 8 — Primera decisión

**Estado:** Completada en código el 21 de diciembre de 2026.

- [x] Mostrar una decisión principal.
- [x] Implementar cierre sin sanción.
- [x] Implementar cierre por llamado de atención.
- [x] Implementar primera decisión sancionatoria.
- [x] Generar el PDF correspondiente.
- [x] Configurar el plazo de apelación.

Entregables de la fase:

- Pantalla única de decisión principal.
- Llamado de atención y cierre sin sanción finalizan inmediatamente.
- Sanción, suspensión y terminación pasan a primera decisión.
- Compromiso y llamado complementario se mantienen separados de la decisión principal.
- Motivo obligatorio para decisiones que cierran.
- Fecha límite de apelación calculada en días hábiles.
- PDF de primera decisión versionado.
- Un único PDF de primera decisión; las correcciones sustituyen el documento vigente.
- Edición de primera decisión disponible únicamente para administrador mientras está pendiente de apelación.
- La interfaz muestra un único documento por etapa, sin acciones de regenerar versiones.
- PDF de decisión final automático para cierres inmediatos.

## Fase 9 — Apelación y cierre

**Estado:** Completada en código el 21 de diciembre de 2026.

- [x] Confirmar no apelación.
- [x] Registrar apelación.
- [x] Generar recibimiento.
- [x] Registrar respuesta.
- [x] Generar documento final.
- [x] Cerrar el proceso en estado `6`.

Entregables de la fase:

- No apelación: transición directa `4 -> 6`.
- Apelación: transición `4 -> 5` con argumentos y fecha.
- Acuse PDF versionado.
- Archivo de apelación en PDF o imagen, almacenado de forma privada y accesible desde el expediente.
- Observaciones de apelación opcionales cuando se adjunta el documento.
- “Editar acta” y “Editar primera decisión” se muestran y se autorizan únicamente para administrador.
- Resolución para confirmar, modificar o revocar la primera decisión.
- Respuesta final obligatoria.
- Transición `5 -> 6`.
- PDF de decisión final para no apelación, cierre inmediato y respuesta a apelación.

## Fase 10 — Interfaz nueva

**Estado:** Completada en código el 21 de diciembre de 2026.

- [x] Crear ficha del proceso.
- [x] Agregar línea de tiempo.
- [x] Mostrar siguiente acción.
- [x] Crear centro documental.
- [x] Actualizar tarjetas de estado.
- [x] Mantener el patrón visual existente de los módulos.
- [x] Conservar accesos temporales a pantallas anteriores.

Entregables de la fase:

- Ruta central que detecta la siguiente etapa del proceso.
- Redirección a la ficha nueva después de registrar una falta cuando el flujo esté activo.
- Enlaces condicionales desde listado, ficha de detalle y procesos agrupados.
- Línea de tiempo de citación, formulario, acta y decisión.
- Centro de documentos versionados.
- El modal anterior permanece disponible mientras el flujo nuevo está desactivado.
- Consulta de procesos finalizados desde el listado.

## Fase 11 — Integraciones y reportes

**Estado:** Completada en código el 21 de diciembre de 2026.

- [x] Actualizar revisión de desempeño.
- [x] Actualizar consulta de sanciones.
- [x] Actualizar selección de suspensiones.
- [x] Vincular llamados de atención.
- [x] Actualizar filtros y PDF múltiples.
- [x] Excluir registros desactivados de conteos activos.

Entregables de la fase:

- Filtro de resultado final en listado y reporte cuando el flujo nuevo está activo.
- Sanciones nuevas leídas desde el resultado final consolidado.
- Compatibilidad con sanciones históricas basadas en la bandera anterior.
- Suspensiones seleccionadas desde resultado final o compatibilidad histórica.
- Revisión de desempeño y perfil de empleado excluyen registros desactivados.
- Enlace del cierre por llamado de atención hacia el historial del trabajador.
- Reporte PDF actualizado con estado, decisión, resultado final y todas las medidas.
- Header y footer del reporte PDF tomados de `public/formato`.

## Fase 12 — Normalización controlada de datos históricos

**Estado:** Completada en código el 21 de diciembre de 2026.

- [x] Identificar registros por versión.
- [x] Presentar inconsistencias.
- [x] Proponer normalización por registro.
- [x] Ejecutar correcciones solo cuando sean autorizadas.
- [x] Registrar cada corrección.

Entregables de la fase:

- Diagnóstico de versión, estado, medidas y posibles inconsistencias.
- Propuesta visible de estado y resultado antes de modificar.
- Normalización únicamente registro por registro.
- Confirmación explícita del usuario.
- Movimiento de auditoría para cada normalización.
- No existe normalización masiva automática.

## Fase 13 — Activación definitiva

**Estado:** Flujo nuevo activado como predeterminado global.

- [x] Activar como flujo único por configuración global.
- [x] Quitar la alternancia por sesión.
- [x] Retirar los botones de vista anterior y vista nueva.
- [ ] Revisar manualmente los escenarios definidos.
- [ ] Retirar internamente los adaptadores históricos cuando sean innecesarios.

### Acceso al flujo

1. Entrar con un usuario Administrador o Gestión Humana.
2. Abrir el módulo **Faltas Disciplinarias**.
3. El flujo nuevo abre directamente y no existe una opción de volver al flujo anterior.
4. Crear una falta nueva o pulsar el botón de gestión de un registro.
5. El sistema ubicará automáticamente la etapa correspondiente: citación, preguntas, acta, decisión o cierre.

La configuración predeterminada es `DISCIPLINARY_WORKFLOW_V2=true`.

## 16. Criterios de revisión manual

No se ejecutarán pruebas ni automatizaciones desde este plan sin autorización. El comportamiento se revisará manualmente por etapas.

### Registro y citación

- [ ] Se puede registrar una falta existente del empleado.
- [ ] Se puede citar a descargos.
- [ ] La citación se guarda como PDF.
- [ ] El PDF contiene header y footer de `public/formato`.
- [ ] No se generan páginas con contenido superpuesto.
- [ ] La citación incluye la formulación de cargos en el mismo PDF.
- [ ] Fecha, hora, lugar y medio se pueden editar desde “Editar citación”.
- [ ] El paso 1 completado permite continuar al paso 2 sin volver a exponer todo el formulario.

### Preguntas y acta

- [ ] Cada pregunta contiene únicamente texto.
- [ ] No aparecen tipos, opciones ni respuestas durante la preparación.
- [ ] Al cerrar la preparación queda una copia ordenada.
- [ ] La respuesta se diligencia únicamente dentro del acta.
- [ ] Se pueden agregar preguntas nuevas durante la diligencia.
- [ ] La misma pregunta y respuesta aparece en el PDF del acta.
- [ ] El acta puede guardarse como borrador.
- [ ] El acta final genera y conserva un PDF.

### Primera decisión

- [ ] No permite finalizar sin resultado principal.
- [ ] Llamado de atención únicamente finaliza en `6`.
- [ ] Llamado de atención genera el documento de cierre.
- [ ] Llamado de atención no muestra apelación.
- [ ] Cerrar sin sanción finaliza en `6`.
- [ ] Sanción pasa a `4`.
- [ ] Suspensión pasa a `4`.
- [ ] Terminación pasa a `4`.
- [ ] Se rechazan combinaciones contradictorias.

### Apelación

- [ ] Confirmar “No apeló” pasa de `4` a `6`.
- [ ] Registrar apelación pasa de `4` a `5`.
- [ ] El acuse genera PDF.
- [ ] Responder en estado `5` pasa a `6`.
- [ ] La respuesta final genera PDF.

### Compatibilidad

- [ ] Un registro existente abre sin perder información.
- [ ] Un registro histórico se identifica correctamente.
- [ ] `suspencion = 5` se presenta como cierre sin sanción.
- [ ] Los PDF anteriores siguen disponibles.
- [ ] Los enlaces antiguos continúan funcionando.
- [ ] La importación histórica sigue siendo aceptada.

### Permisos

- [ ] Un usuario sin permiso no puede gestionar.
- [ ] Solo el rol autorizado puede desactivar.
- [ ] Las rutas directas respetan permisos.
- [ ] Las acciones de PDF respetan permisos.

## 17. Archivos principales que se modificarán

Estos archivos se usarán como referencia; se crearán servicios y vistas nuevas cuando sean necesarios.

- `app/Http/Controllers/FaltaDisciplinariaController.php`
- `app/Models/FaltaDisciplinaria.php`
- `app/Models/Descargo.php`
- `app/Models/Cuestionario.php`
- `app/Models/Pregunta.php`
- `app/Models/Respuesta.php`
- `app/Http/Controllers/CuestionarioController.php`
- `app/Http/Controllers/PreguntaController.php`
- `app/Http/Controllers/RespuestaController.php`
- `resources/views/faltas_disciplinarias/index.blade.php`
- `resources/views/faltas_disciplinarias/formulario_descargos.blade.php`
- `resources/views/faltas_disciplinarias/pdf_descargos.blade.php`
- `resources/views/faltas_disciplinarias/pdf_falta.blade.php`
- `resources/views/faltas_disciplinarias/pdf_individual.blade.php`
- `resources/views/faltas_disciplinarias/reporte.blade.php`
- `routes/web.php`
- `database/migrations/`

Los servicios nuevos recomendados son:

- Servicio del flujo disciplinario.
- Servicio de decisiones.
- Servicio de documentos PDF.
- Servicio de compatibilidad de estados históricos.

## 18. Riesgos controlados

| Riesgo | Protección prevista |
|---|---|
| Cambiar procesos existentes de estado sin autorización | No ejecutar actualización automática; usar versión y revisión |
| Romper enlaces antiguos | Conservar nombres de rutas como adaptadores |
| Perder PDF anteriores | Versionar documentos y no sobrescribir |
| Mezclar medidas contradictorias | Usar una decisión principal |
| Duplicar respuestas | Actualizar respuestas existentes |
| Modificar el contenido de actas antiguas | Guardar copia congelada del cuestionario |
| Exponer rutas | Agrupar autenticación y aplicar permisos |
| No poder revertir | Usar flujo nuevo mediante configuración |
| Repetir reglas en varios lugares | Centralizar transiciones en un servicio |
| No contar sanciones correctamente | Consultar el resultado final consolidado |

## 19. Orden recomendado para comenzar

1. Aprobar la matriz de decisión de este documento.
2. Implementar la compatibilidad y los campos aditivos.
3. Implementar la plantilla de PDF común.
4. Entregar citación a descargos.
5. Integrar cuestionario, respuestas y acta.
6. Implementar el cierre por llamado de atención.
7. Implementar sanción/suspensión/terminación con apelación.
8. Sustituir la interfaz del modal por la ficha del proceso.
9. Normalizar registros antiguos.
10. Activar el flujo nuevo definitivamente.

## 20. Registro de seguimiento

Usar esta sección para registrar cada fase implementada:

| Fecha | Fase | Cambios realizados | Estado | Observaciones |
|---|---|---|---|---|
| 21/12/2026 | Planificación | Documento de plan creado | Aprobación pendiente | No se modificó el módulo ni la base de datos |
| 21/12/2026 | Fase 1 | Configuración central de estados, decisiones, permisos, versiones y documentos | Completada | Interruptor del flujo nuevo desactivado; sin migraciones ni cambios operativos |
| 21/12/2026 | Fase 2 | Estructura aditiva, documentos, relaciones y compatibilidad de modelos | Completada | Laravel no reportó migraciones pendientes al ejecutar `php artisan migrate` |
| 21/12/2026 | Fase 3 | Motor central de transacciones, decisiones, apelaciones y auditoría | Completada | Flujo nuevo desactivado hasta integrar controladores y vistas |
| 21/12/2026 | Fase 4 | Plantilla PDF corporativa, catálogo y servicio de versionado | Completada | `php artisan migrate`: `Nothing to migrate`; flujo nuevo desactivado |
| 21/12/2026 | Fase 5 | Citación a descargos con un único documento editable | Completada en código | Guardar actualiza el mismo PDF |
| 21/12/2026 | Fase 6 | Preparación simple de preguntas sin PDF ni versiones visibles | Completada en código | Solo permite agregar o editar preguntas antes del acta |
| 21/12/2026 | Fase 7 | Acta de descargos, congelado de respuestas y transición a decisión | Completada en código | Requiere activar el flujo nuevo para revisión funcional |
| 21/12/2026 | Fase 8 | Primera decisión, cierres inmediatos y PDF de decisión | Completada en código | Requiere activar el flujo nuevo para revisión funcional |
| 21/12/2026 | Fase 9 | Apelación, respuesta final y cierre en estado 6 | Completada en código | Requiere activar el flujo nuevo para revisión funcional |
| 21/12/2026 | Fase 10 | Ficha única, línea de tiempo y conexión desde el listado | Completada en código | Interfaz nueva condicionada al interruptor del flujo |
| 21/12/2026 | Fase 11 | Integraciones, filtros, sanciones, suspensiones y reportes | Completada en código | Compatibilidad con datos históricos conservada |
| 21/12/2026 | Fase 12 | Diagnóstico y normalización controlada por registro | Completada en código | Requiere confirmación del usuario antes de modificar cada registro |
| 21/12/2026 | Fase 13 | Flujo disciplinario activado por defecto | Completada en código | Sin botones ni rutas de retorno al flujo anterior |
| Ajuste documental posterior | Citación, cargos y audiencia | Citación con formulación anexa, preguntas solo texto y respuestas en vivo dentro del acta | Completado en código | Migración aditiva aplicada; pendiente revisión manual del usuario |
| 21/12/2026 | Corrección estructural del acta | Garantía idempotente de todas las columnas usadas por el acta histórica y nueva | Completada | Migración `000005` aplicada; el diagnóstico ahora lista cualquier columna faltante |
| 21/12/2026 | Ajuste del formato de citación | Carta y formulación estructuradas conforme al documento de Roque Julio Pinto | Completada en código | Los PDF anteriores se conservan como históricos; la interfaz exige regenerar el formato vigente |
| 21/12/2026 | Citación sin versiones | Carga múltiple, edición simple y reemplazo del único documento vigente | Completada en código | No existe lista ni generación manual de versiones |
| 21/12/2026 | Contenido real de anexos | Imágenes incrustadas y PDF concatenados dentro del documento final | Completada en código | La revisión 3 exige regenerar las citaciones que solo listaban nombres |

## 21. Decisiones pendientes antes de programar

- Confirmar el plazo oficial de apelación.
- Confirmar si el compromiso puede acompañar todas las decisiones.
- Confirmar si sanción y suspensión pueden coexistir como decisiones de un mismo proceso.
- Confirmar si llamado de atención debe crear un registro adicional en el módulo de Llamados de Atención o solo relacionarlo.
- Confirmar el texto jurídico definitivo de citación, acta, decisión y apelación.
- Confirmar quién puede marcar documentos como notificados.
- Confirmar quién puede regenerar o anular una versión PDF.

Estas decisiones no impiden preparar la base compatible y la infraestructura documental, pero deben quedar resueltas antes de activar las reglas disciplinarias definitivas.
