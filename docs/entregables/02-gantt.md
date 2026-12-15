# Diagrama de Gantt – v2.0 (borrador)

Proyecto CoCo – Etapa 0 – 15/12/2026 – Estado: **borrador para revisar con David**

Reemplaza al Gantt de 2024 (octubre a diciembre de 2024, todo al 0 %).

## Supuestos

- Una persona, 21 horas por semana (confirmado por David).
- Las duraciones del plan (18 a 23 semanas) estaban calculadas para 10 a 15
  h/semana. Con 21 h/semana se comprimen a unas 13 semanas de trabajo.
- Fiestas de fin de año contempladas dentro de la Etapa 1 (capacidad reducida).
- Objetivo: entrega a fines de **marzo de 2027**. Plan B: **julio de 2027**,
  con el mismo orden de etapas. Tope: diciembre de 2027.

## Cronograma

| Etapa | Desde | Hasta | Semanas | Hito al cierre |
|---|---|---|---|---|
| 0. Puesta a punto y realineación | 15/12/2026 | 21/12/2026 | 1 | Entorno instalado; RF/RNF, riesgos y Gantt v2.0; **validación con el profesor** |
| 1. Análisis y modelo de datos | 22/12/2026 | 11/01/2027 | 3 (con fiestas) | CU v2.0, DER y diagrama de clases |
| 2. Arquitectura, seguridad, interfaces y prototipos | 12/01/2027 | 22/01/2027 | 1,5 | Diseño v2.0 cerrado |
| 3. Backend base y web administrativa | 25/01/2027 | 05/02/2027 | 2 | Login, comedores, roles y stock en web |
| 4. App Android base y escaneo | 08/02/2027 | 19/02/2027 | 2 | App con login, stock y escaneo en el celular |
| 5. Flujo crítico | 22/02/2027 | 10/03/2027 | 2,5 | Programar → confirmar → descontar stock → alertas |
| 6. Comunicación, gastos y reportes | 11/03/2027 | 19/03/2027 | 1,5 | Post-its, gastos, reportes |
| 7. Cierre, pruebas finales y presentación | 22/03/2027 | 31/03/2027 | 1,5 | Documento consolidado, video y demo |

```mermaid
gantt
    title CoCo – Plan de trabajo (objetivo marzo 2027)
    dateFormat  YYYY-MM-DD
    axisFormat  %d/%m
    section Diseño
    Etapa 0 Puesta a punto            :e0, 2026-12-15, 2026-12-21
    Validación con el profesor        :milestone, m0, 2026-12-21, 0d
    Etapa 1 Análisis y DER            :e1, 2026-12-22, 2027-01-11
    Etapa 2 Arquitectura y prototipos :e2, 2027-01-12, 2027-01-22
    section Construcción
    Etapa 3 Backend y web             :e3, 2027-01-25, 2027-02-05
    Etapa 4 Android y escaneo         :e4, 2027-02-08, 2027-02-19
    Etapa 5 Flujo crítico             :crit, e5, 2027-02-22, 2027-03-10
    Etapa 6 Gastos, post-its, reportes:e6, 2027-03-11, 2027-03-19
    section Cierre
    Etapa 7 Pruebas, docs, video      :e7, 2027-03-22, 2027-03-31
    Entrega                           :milestone, m1, 2027-03-31, 0d
```

GitHub muestra el bloque `mermaid` como gráfico. Para el documento final se
exporta a imagen o se pasa a una planilla (como el GANTT.xlsx de MyCoHelp).

## Seguimiento (Gantt real vs. plan)

Al cerrar cada etapa se completa esta tabla.

| Etapa | Fin planificado | Fin real | Desvío | Motivo |
|---|---|---|---|---|
| 0 | 21/12/2026 | | | |
