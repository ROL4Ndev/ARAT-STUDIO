# Sustentación de ARAT STUDIO · 12 minutos

Rolando coordina el ensayo. Usen dos ventanas de Chrome, una normal para el equipo y otra de incógnito para el cliente. Dejen abiertos el editor, la terminal y los dos PDF de ejemplo indicados abajo.

## Arranque desde la raíz en Windows

En una terminal, inicien la instancia privada de MariaDB de XAMPP y esperen **ready for connections** en el puerto **3317**.

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\tools\demo.ps1 Base
```

En una segunda terminal, preparen el ensayo y arranquen Laravel con PHP 8.5 de Herd.

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\tools\demo.ps1 Preparar
powershell -NoProfile -ExecutionPolicy Bypass -File .\tools\demo.ps1 Servir
```

Abran **http://127.0.0.1:8017**. Si el servidor ya está activo, entren directamente. En un arranque posterior basta con **Base** y **Servir**. Ambos se detienen con Ctrl+C en sus terminales.

**Preparar** comprueba el directorio real de MariaDB y el resultado de `SELECT DATABASE()` antes de migrar. Debe indicar **arat_ensayo_final**. Reutiliza `demo:prepare` y `demo:deliverables`, imprime el número del expediente aceptado de reserva y conserva el lote al repetir. Usa correo simulado y archivos privados de ensayo. Las cuentas **Ensayo admin** y **Ensayo gestor** tienen credenciales locales en `storage/app/private/ensayo-final/cuentas.json`. Consúltenlas fuera de la proyección.

## Rolando Sanchez · del registro a la aceptación · 5 min

1. En incógnito, **Solicitar proyecto**. Usar Valeria del Ensayo, `valeria@example.test`, teléfono `999000123`, Lima, Modelado BIM, Vivienda, 80 m² y LOD 300. Describir una vivienda de dos dormitorios con planos acotados. Mostrar la estimación de **PEN 10 800,00**. Marcar consentimiento y estimación. Pulsar **Confirmar estimación y registrar solicitud** y mostrar el número corto de la confirmación.
2. En la ventana normal, usar **Acceso al equipo** al pie de la página. Ingresar como **Ensayo admin**. En la barra lateral están **Categorías**, **Proyectos**, **Servicios** y **Tarifas**. Entrar en **Gestión comercial → Abrir expediente** del número recién registrado.
3. Seleccionar **Ensayo admin** como responsable, indicar motivo y pulsar **Confirmar asignación**. Indicar motivo e **Iniciar evaluación**. En **Aprobar con evaluación técnica**, escribir el motivo y la evaluación «Las medidas de la vivienda permiten cotizar el modelo y los planos solicitados». Confirmar.
4. En **Cotizaciones**, completar alcance «Modelo LOD 300 de la vivienda», entregables «Modelo y planos acotados», exclusiones «Licencias y ejecución de obra», plazo «20 días hábiles», motivo «Primera propuesta tras la evaluación» e importe **10800**. Pulsar **Guardar borrador de cotización → Preparar emisión PDF**. En una tercera terminal ejecutar:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\tools\demo.ps1 Procesar
```

5. **Actualizar estado de emisión → Descargar PDF inmutable de esta versión → Volver al expediente**. Abrir **Demostración local del acceso del cliente → Preparar acceso de cliente para demostración**. Clic derecho en **Acceso temporal del cliente → Abrir en ventana de incógnito**. Allí pulsar **Verificar y abrir expediente → Aceptar propuesta vigente** y confirmar. Mostrar la aceptación. Mantener abierta esta sesión para Guyin.
6. En el editor, abrir `app/Services/ClientResponseService.php`, métodos `respond` y `closeAcceptedRequest`. La respuesta bloquea expediente y cotización, comprueba la versión vigente, el PDF y el vencimiento. Aceptar cierra el expediente y anula versiones pendientes dentro de la misma transacción. Una aceptación repetida conserva el resultado.

## Christian Roque · número público y permiso · 2 min

1. En la ventana interna, **Volver al expediente → Volver a Gestión comercial**. Buscar por el número de Valeria, pulsar **Aplicar filtros → Abrir expediente**. En la ventana del cliente, comparar **Expediente** y **Cotización** con el PDF. El registro público también ofrece **Acceder a mi expediente** con el número precargado.
2. Abrir `app/Services/ClientAccessService.php::request`. El número busca la clave primaria y el correo debe coincidir para que se prepare un enlace. La ruta interna conserva el código mediante `app/Models/ServiceRequest.php::getRouteKeyName`. Mostrar `app/Policies/ServiceRequestPolicy.php::clientView`, que comprueba expediente, correo y vigencia del permiso.
3. Mostrar `$table->id()` en `database/migrations/2026_11_11_180000_create_commercial_tables.php` y `database/migrations/2026_11_25_220000_create_deliverables.php`. Cada tabla ya tiene una clave primaria autoincremental y única. Un expediente y una cotización pueden compartir el mismo número porque son tipos distintos. Los PDF ya emitidos conservan su contenido original.

## Alejandro Nolasco · del expediente a la versión 1 · 2 min

1. En el expediente aceptado, **Entregables → Preparar entregable**. Elegir la cotización aceptada. Título «Distribución de vivienda», descripción «Primera distribución para revisar las medidas». Adjuntar `docs/tercera-presentacion/archivos/entrega-version-1.pdf`. Pulsar **Guardar borrador**. Guyin actualiza su expediente y muestra que el documento aún está oculto.
2. **Volver al expediente → Ver detalle de la versión 1**. El enlace sitúa el navegador en esa versión. Pulsar **Siguiente paso → Enviar a revisión**. Confirmar y volver al expediente.
3. Abrir `routes/web.php` y buscar `deliverables.send`. Seguir la ruta a `app/Http/Controllers/Commercial/DeliverableController.php::send`, que recibe `app/Http/Requests/Commercial/SendDeliverableRequest.php` y llama a `app/Services/DeliverableWorkflowService.php::send`. El servicio comprueba la versión bajo bloqueo, verifica el archivo y registra el envío. Guyin ya puede abrir v1.

## Guyin Palacios · observación, versión 2 y conformidad · 3 min

1. En incógnito, actualizar y pulsar **Entregables → Ver detalle de la versión 1 → Descargar**. Abrir **Observar esta versión**. Pulsar **Observar** con el comentario vacío para mostrar la validación. Escribir «Aclarar las medidas del dormitorio en el plano» y pulsar **Observar**.
2. En la ventana interna, actualizar el expediente y pulsar **Consultar observaciones y preparar revisión**. Poner título «Distribución ajustada», describir las medidas corregidas y adjuntar `docs/tercera-presentacion/archivos/entrega-version-2.pdf`. **Guardar borrador → Enviar a revisión**.
3. En incógnito, actualizar, abrir **Ver detalle de la versión 2**, revisar el PDF, marcar **Revisé la versión 2**, pulsar **Dar conformidad** y confirmar. Mostrar **Conforme**, la observación y el archivo descargable de v1. En la ventana interna, **Volver al expediente** muestra el cierre comercial por aceptación.
4. Abrir `app/Http/Requests/Client/DeliverableResponseRequest.php::rules` y `app/Services/DeliverableWorkflowService.php::respond`. La observación exige comentario y la conformidad exige confirmación. La decisión queda ligada a la versión enviada y al acceso verificado del cliente. La actualización afecta al entregable y a su versión.

## Repetir la comprobación

Con **Base** y **Servir** activos, el siguiente comando recorre los botones en Chrome con sesiones independientes. Cada ejecución registra una nueva solicitud ficticia y conserva las anteriores. El expediente aceptado que imprime **Preparar** permite ensayar el segundo tramo por separado.

```powershell
node tools/preview/ensayo-final.mjs
```

Las pruebas de bloqueos y reintentos usan bases adicionales de ensayo en la misma instancia. La suite de Laravel usa SQLite en memoria según `tests/TestCase.php`.

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\tools\demo.ps1 Concurrencia
powershell -NoProfile -ExecutionPolicy Bypass -Command ". .\tools\use-php.ps1; php artisan test --compact"
npm.cmd run build
```

## Acta del ensayo · 2 de diciembre de 2026

| Verificación ejecutada | Resultado observado |
|---|---|
| Chrome y MariaDB 10.4.32 en `arat_ensayo_final` | Expediente **18** cerrado por aceptación de la cotización **11**. Entregable **6**, v1 observada con su comentario y v2 conforme. El cierre también se confirmó por SQL. |
| Navegación y archivos | Se abrieron los cuatro catálogos, el expediente filtrado por número y ambas versiones mediante enlaces. Los dos PDF descargados coincidieron byte por byte con sus originales. |
| Validaciones y permisos | El cliente solo vio versiones enviadas. La observación vacía mostró el mensaje del servidor. El gestor ajeno recibió 403 al pedir el expediente y el archivo. |
| Preparación repetida | 15 solicitudes del lote, 15 escenarios distintos y 3 entregables preparados. El expediente de reserva en esta base es el **10**. |
| Laravel y concurrencia | 133 pruebas aprobadas, 1412 aserciones. Pasaron las 10 comprobaciones concurrentes comerciales y las 6 documentales en MariaDB. Se verificaron el código anterior de acceso, el enlace al PDF y la presentación numérica de un evento histórico. |
| Frontend y alcance | Vite compiló correctamente. Ambos recorridos locales se completaron. El correo se simuló con el transporte `array`. |
