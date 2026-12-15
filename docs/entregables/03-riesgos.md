# Hojas de riesgos – v2.0 (borrador)

Proyecto CoCo – Etapa 0 – 15/12/2026 – Estado: **borrador para revisar con David**

## Qué cambió respecto de la v1.0

- **Duplicados:** el riesgo 008 aparecía dos veces y el 014 era una copia del
  008. Queda un solo R-008; el número 014 se reutiliza para un riesgo nuevo
  (se deja constancia aquí para la trazabilidad).
- **R-011** no tenía mitigación: se completó.
- **Tipo** completado en 009 a 013 (en la v1.0 estaba vacío).
- Los riesgos humanos se reescribieron para un **equipo de una persona**:
  "conseguir recursos extra" no es una contingencia realista; la contingencia
  pasa a ser recortar alcance según la prioridad MoSCoW de los RF y usar julio
  de 2027 como plan B.
- Riesgos nuevos: R-014 a R-018.

Escala: probabilidad e impacto **Baja / Media / Alta**. Exposición = combinación
de ambos (se usará para la matriz de riesgo intrínseco vs. residual del
documento final, como en MyCoHelp).

| ID | Tipo | Nombre | Prob. | Impacto | Descripción | Mitigación | Contingencia |
|---|---|---|---|---|---|---|---|
| R-001 | Humano | Capacidad de una sola persona | Alta | Alto | David desarrolla y documenta solo, con 21 h por semana. | Plan por etapas con estimación por etapa; priorización MoSCoW de los RF; Gantt real vs. plan revisado al cierre de cada etapa. | Pasar los RF "C" y luego "S" a mejoras futuras; usar julio de 2027 como fecha de entrega. |
| R-002 | Humano | Conocimiento de las tecnologías | Alta | Alto | Laravel, Android/Java y MySQL requieren aprendizaje en simultáneo con el desarrollo. | Código muy comentado y guías paso a paso; empezar por un "esqueleto" funcionando (Etapa 0); acompañamiento técnico. | Simplificar la implementación (por ejemplo, menos pantallas en la app y más en la web). |
| R-003 | Humano | Disponibilidad | Media | Alto | Trabajo, fiestas o vacaciones reducen las horas disponibles. | Márgenes en el Gantt (fiestas de diciembre y enero ya contempladas). | Reordenar etapas sin tocar el flujo crítico; plan B julio. |
| R-004 | Cronograma | Plazos del proyecto | Alta | Alto | La entrega de marzo de 2027 es posible pero justa. La materia vence en diciembre de 2027. | Cada etapa cierra completa (código, pruebas y documentos); seguimiento semanal. | Plan B julio de 2027; tope diciembre de 2027. |
| R-005 | Requerimiento | Variación de requerimientos | Media | Medio | Durante el proyecto pueden aparecer cambios o requerimientos nuevos. | Alcance validado con el profesor al cierre de la Etapa 0; todo cambio se registra en la trazabilidad con su versión. | Evaluar el impacto en el Gantt antes de aceptar un cambio; si no entra, pasa a mejoras futuras. |
| R-006 | Requerimiento | Calidad de los requerimientos | Media | Medio | Requerimientos poco claros o incompletos. | RF con IDs únicos, criterios verificables (RNF) y casos de uso especificados; David aporta su experiencia funcional. | Iterar el requerimiento junto con el prototipo. |
| R-007 | Requerimiento | Cumplimiento de requerimientos | Media | Medio | Algún requerimiento puede llevar más tiempo del previsto. | Primero el flujo crítico; estimación por etapa. | Entregar una versión reducida del requerimiento, documentada como tal. |
| R-008 | Técnico | Recursos tecnológicos | Baja | Alto | Falta de equipos o licencias (PC con poca memoria para el emulador, celular de pruebas). | Todo el stack es gratuito; probar en el celular real por USB si el emulador es lento. | Usar el celular real como único dispositivo de prueba. |
| R-009 | Software | Problemas de conexión a internet | Alta | Medio | La app necesita internet; los comedores pueden tener mala conexión. | Mensajes claros sin conexión y no perder lo cargado (RNF-20); pantallas livianas. | Usar wifi del comedor o datos móviles; reintentar la operación. |
| R-010 | Software | Caída del servidor | Baja | Alto | El servidor puede no estar disponible (en la demo, la PC de David). | Demo local controlada; servidor de demo con proveedor confiable si se publica. | Tener la demo grabada como respaldo. |
| R-011 | Software | Problemas con la base de datos | Baja | Alto | Pérdida de datos o errores de conexión con MySQL. | **Migraciones versionadas** para recrear la base en minutos; datos de prueba con *seeders*; respaldo con `mysqldump` antes de cada demo; usuario de base con permisos mínimos. | Restaurar el último respaldo y volver a correr las migraciones. |
| R-012 | Seguridad | Acceso no autorizado | Media | Alto | Alguien accede a datos de otro comedor o a funciones que su rol no permite. | Autorización por comedor y rol en cada endpoint, con pruebas automáticas (RNF-01, RNF-02); límite de intentos; hash de contraseñas. | El administrador quita al colaborador; revocar tokens. |
| R-013 | Usabilidad | Usabilidad para usuarios con poca formación | Media | Alto | Las personas de los comedores pueden tener poca experiencia con tecnología. | Pantallas simples (RNF-13); prototipo probado con alguien ajeno antes de programar. | Manual de usuario breve y con capturas. |
| R-014 | Externo | Dependencia de Open Food Facts | Media | Bajo | El servicio puede no tener el producto, estar caído o limitar las consultas. | Consultar solo desde el servidor, con caché propia (RNF-22). | Carga manual del producto; el código queda guardado para la próxima vez. |
| R-015 | Técnico | Cambios de versión de las herramientas | Media | Medio | Android Studio, Gradle o Laravel publican versiones nuevas durante el proyecto. | Versiones fijadas (`composer.lock`, versiones de Gradle); actualizar solo entre etapas. | Volver a la versión anterior desde Git. |
| R-016 | Técnico | Escaneo de códigos con la cámara | Media | Medio | El escaneo puede fallar con poca luz o con celulares de gama baja. | Usar ML Kit (probado en muchos dispositivos); prueba temprana en el celular real (Etapa 4). | Ingreso manual del código. |
| R-017 | Legal | Datos personales | Baja | Medio | El sistema guarda nombre, email y teléfono de colaboradores (Ley 25.326 de Protección de Datos Personales). | Guardar solo los datos necesarios; datos ficticios en pruebas y documentación. | Borrar los datos de una persona a su pedido. |
| R-018 | Proceso | Pérdida de trabajo | Baja | Alto | Pérdida de código o documentos por falla de la PC. | Repositorio en GitHub con *push* frecuente; documentos en Drive. | Clonar el repositorio en otra PC (guía de instalación). |
