# Resultado de la ejecución de pruebas

> **Etapa 7.** Ejecución de los casos de prueba diseñados en
> [09-casos-de-prueba.md](09-casos-de-prueba.md). Este archivo lo genera
> `anexos/generar-resultado-pruebas.py` a partir del informe de
> `php artisan test` y de los comentarios de cada prueba, así que no se
> edita a mano. Última ejecución: **17/12/2026**.

## 1. Resumen

| | Cantidad |
|---|---|
| Pruebas automáticas (PHPUnit) ejecutadas | 179 |
| Pruebas automáticas que fallaron | 0 |
| Casos de prueba diseñados | 60 |
| Casos que pasaron por completo | 37 |
| Casos con alguna falla | 0 |
| Casos con una parte manual pendiente | 23 |

**Cómo se ejecutan.** Las automáticas corren con `php artisan test` en cada
cambio y en GitHub Actions (CI) en cada pull request, sobre SQLite en
memoria; las migraciones y los datos de demostración se probaron además en
MariaDB 10.11. Las manuales se hacen en la computadora de la demo y en el
celular, siguiendo los pasos del diseño, y se cargan en
`RESULTADOS_MANUALES` del generador.

## 2. Detalle por caso

| Caso | Título | Tipo | Pruebas automáticas | Resultado |
|---|---|---|---|---|
| CP-ACC-01 | Registro correcto | Manual | 0 | Pendiente (manual) |
| CP-ACC-02 | No se ingresa sin verificar el email; link vencido | Automática (PHPUnit) | 5 | Pasó |
| CP-ACC-03 | Contraseña débil o filtrada rechazada | Automática (PHPUnit) | 5 | Pasó |
| CP-ACC-04 | La contraseña se guarda solo como hash | Automática (PHPUnit) | 4 | Pasó |
| CP-ACC-05 | Recuperar contraseña | Manual | 6 | Pendiente (manual); servidor: Pasó |
| CP-ACC-06 | Bloqueo de la cuenta a los 5 intentos y desbloqueo por mail | Automática (PHPUnit) | 11 | Pasó |
| CP-ACC-07 | Token de la app: ingreso, uso y cierre de sesión | Automática + manual en el celular | 6 | Automática: Pasó; manual pendiente |
| CP-ACC-08 | Vencimiento y revocación de tokens | Automática (PHPUnit) | 7 | Pasó |
| CP-ACC-09 | Ingresar con Google | Automática + manual en el celular | 8 | Automática: Pasó; manual pendiente |
| CP-COM-01 | Crear comedor con sus datos iniciales | Automática (PHPUnit) | 4 | Pasó |
| CP-COM-02 | Nombre de comedor repetido del mismo dueño | Automática (PHPUnit) | 4 | Pasó |
| CP-COM-03 | Elegir comedor con roles distintos | Manual | 4 | Pendiente (manual); servidor: Pasó |
| CP-COM-04 | Invitar y unirse con código | Manual | 4 | Pendiente (manual); servidor: Pasó |
| CP-COM-05 | Código de invitación inválido, usado, vencido o forzado | Automática (PHPUnit) | 5 | Pasó |
| CP-COM-06 | Asignar y quitar roles; protección del propietario | Automática (PHPUnit) | 5 | Pasó |
| CP-COM-07 | Configurar turnos y aviso de vencimiento | Manual | 4 | Pendiente (manual); servidor: Pasó |
| CP-STK-01 | Alta manual de producto | Manual | 9 | Pendiente (manual); servidor: Pasó |
| CP-STK-02 | Escanear un producto que ya existe | Manual | 0 | Pendiente (manual) |
| CP-STK-03 | Escanear un producto nuevo (Open Food Facts) | Automática + manual en el celular | 8 | Automática: Pasó; manual pendiente |
| CP-STK-04 | Open Food Facts no responde o no conoce el código | Automática (PHPUnit) | 9 | Pasó |
| CP-STK-05 | Ingreso con vencimiento: se guarda el más próximo | Automática (PHPUnit) | 3 | Pasó |
| CP-STK-06 | La donación de mercadería no aparece en Gastos | Automática (PHPUnit) | 1 | Pasó |
| CP-STK-07 | Merma y ajuste: observación obligatoria y sin stock negativo | Automática (PHPUnit) | 3 | Pasó |
| CP-STK-08 | Historial con saldo y movimientos inalterables | Automática (PHPUnit) | 3 | Pasó |
| CP-STK-09 | Alerta de stock bajo: una sola abierta | Automática (PHPUnit) | 7 | Pasó |
| CP-MEN-01 | Crear receta | Manual | 3 | Pendiente (manual); servidor: Pasó |
| CP-MEN-02 | Receta inválida | Automática (PHPUnit) | 3 | Pasó |
| CP-MEN-03 | Programar por rango y días de semana | Automática (PHPUnit) | 3 | Pasó |
| CP-MEN-04 | Día ya ocupado: reemplazar o saltear | Automática (PHPUnit) | 1 | Pasó |
| CP-MEN-05 | Fechas fuera de rango | Automática (PHPUnit) | 1 | Pasó |
| CP-MEN-06 | Mercadería estimada contra stock | Automática (PHPUnit) | 1 | Pasó |
| CP-MEN-07 | Quitar un menú de varios días (borrado protegido) | Manual | 3 | Pendiente (manual); servidor: Pasó |
| CP-MEN-08 | Calendario por turno | Manual | 0 | Pendiente (manual) |
| CP-COC-01 | Menú de hoy según la hora de Buenos Aires | Automática (PHPUnit) | 3 | Pasó |
| CP-COC-02 | Confirmar menú y descontar stock | Automática (PHPUnit) | 1 | Pasó |
| CP-COC-03 | Consumo mayor que el stock | Automática (PHPUnit) | 1 | Pasó |
| CP-COC-09 | Cantidades reales, "Usé otro" y agregados | Automática + manual en el celular | 10 | Automática: Pasó; manual pendiente |
| CP-COC-04 | Confirmación repetida (idempotencia) | Automática (PHPUnit) | 1 | Pasó |
| CP-COC-05 | Confirmar es todo o nada | Automática (PHPUnit) | 1 | Pasó |
| CP-COC-06 | Cambiar la receta del día | Automática + manual en el celular | 8 | Automática: Pasó; manual pendiente |
| CP-COC-07 | Menú sin confirmar | Automática (PHPUnit) | 11 | Pasó |
| CP-COC-08 | Aviso de productos por vencer y preferencia personal | Automática (PHPUnit) | 7 | Pasó |
| CP-NOT-01 | Aviso manual | Manual | 7 | Pendiente (manual); servidor: Pasó |
| CP-NOT-02 | Tablero de post-its | Manual | 6 | Pendiente (manual); servidor: Pasó |
| CP-NOT-03 | Mi perfil | Manual | 0 | Pendiente (manual) |
| CP-NOT-04 | Notificación push | Automática + manual en el celular | 7 | Automática: Pasó; manual pendiente |
| CP-GAS-01 | Cargar gasto | Manual | 4 | Pendiente (manual); servidor: Pasó |
| CP-GAS-02 | Donación en dinero separada | Automática (PHPUnit) | 1 | Pasó |
| CP-GAS-03 | Resumen mensual | Manual | 0 | Pendiente (manual) |
| CP-GAS-04 | Foto del comprobante: tipo, tamaño y acceso | Automática (PHPUnit) | 1 | Pasó |
| CP-GAS-05 | Solo lectura no ve gastos | Automática (PHPUnit) | 1 | Pasó |
| CP-GAS-06 | Categorías editables | Manual | 4 | Pendiente (manual); servidor: Pasó |
| CP-REP-01 | Reporte de stock en CSV | Automática (PHPUnit) | 5 | Pasó |
| CP-REP-02 | Gastos del mes en Excel | Automática (PHPUnit) | 5 | Pasó |
| CP-SEG-01 | Aislamiento entre comedores | Automática (PHPUnit) | 4 | Pasó |
| CP-SEG-02 | Permisos por rol | Automática (PHPUnit) | 11 | Pasó |
| CP-SEG-03 | Inyección SQL | Automática (PHPUnit) | 1 | Pasó |
| CP-SEG-04 | XSS (código inyectado) | Automática + manual en el celular | 1 | Automática: Pasó; manual pendiente |
| CP-SEG-05 | CSRF en la web | Automática (PHPUnit) | 3 | Pasó |
| CP-SEG-06 | Errores sin detalles internos | Automática (PHPUnit) | 3 | Pasó |

## 3. Pruebas manuales pendientes

Estos 23 casos tienen pasos que hay que hacer a mano (pantallas,
celular, mails o servicios de Google). Los pasos y los datos están en
[09-casos-de-prueba.md](09-casos-de-prueba.md); el resultado se anota en la
planilla [09-casos-de-prueba.csv](09-casos-de-prueba.csv) (columnas *Pasó* y
*Resultado obtenido*) y en `RESULTADOS_MANUALES`.

- [ ] **CP-ACC-01** Registro correcto (CU-09)
- [ ] **CP-ACC-05** Recuperar contraseña (CU-11)
- [ ] **CP-ACC-07** Token de la app: ingreso, uso y cierre de sesión (CU-10)
- [ ] **CP-ACC-09** Ingresar con Google (CU-31)
- [ ] **CP-COM-03** Elegir comedor con roles distintos (CU-13)
- [ ] **CP-COM-04** Invitar y unirse con código (CU-14, CU-15)
- [ ] **CP-COM-07** Configurar turnos y aviso de vencimiento (CU-17)
- [ ] **CP-STK-01** Alta manual de producto (CU-18)
- [ ] **CP-STK-02** Escanear un producto que ya existe (CU-19)
- [ ] **CP-STK-03** Escanear un producto nuevo (Open Food Facts) (CU-19)
- [ ] **CP-MEN-01** Crear receta (CU-01)
- [ ] **CP-MEN-07** Quitar un menú de varios días (borrado protegido) (CU-02 FA5)
- [ ] **CP-MEN-08** Calendario por turno (CU-22)
- [ ] **CP-COC-09** Cantidades reales, "Usé otro" y agregados (CU-04)
- [ ] **CP-COC-06** Cambiar la receta del día (CU-04 FA2, CU-06)
- [ ] **CP-NOT-01** Aviso manual (CU-24, CU-23)
- [ ] **CP-NOT-02** Tablero de post-its (CU-26)
- [ ] **CP-NOT-03** Mi perfil (CU-25)
- [ ] **CP-NOT-04** Notificación push (CU-32)
- [ ] **CP-GAS-01** Cargar gasto (CU-27)
- [ ] **CP-GAS-03** Resumen mensual (CU-29)
- [ ] **CP-GAS-06** Categorías editables (CU-28)
- [ ] **CP-SEG-04** XSS (código inyectado) (CU-26, CU-18)

## 4. Qué prueba automática cubre cada caso

Lista generada desde los comentarios de `api-web/tests`.

- **CP-ACC-02**: `RegistroTest::test_link_de_verificacion_vencido_o_alterado_no_sirve`, `RegistroTest::test_no_permite_dos_cuentas_con_el_mismo_email`, `RegistroTest::test_registro_por_api_crea_la_cuenta_sin_verificar_y_manda_el_mail`, `RegistroTest::test_registro_web_vuelve_al_ingreso_con_el_aviso`, `RegistroTest::test_sin_verificar_no_ingresa_y_el_link_firmado_lo_habilita`
- **CP-ACC-03**: `RegistroTest::test_no_permite_dos_cuentas_con_el_mismo_email`, `RegistroTest::test_rechaza_contrasenas_debiles`, `RegistroTest::test_rechaza_una_contrasena_filtrada`, `RegistroTest::test_registro_por_api_crea_la_cuenta_sin_verificar_y_manda_el_mail`, `RegistroTest::test_registro_web_vuelve_al_ingreso_con_el_aviso`
- **CP-ACC-04**: `RegistroTest::test_la_contrasena_se_guarda_solo_como_hash`, `RegistroTest::test_no_permite_dos_cuentas_con_el_mismo_email`, `RegistroTest::test_registro_por_api_crea_la_cuenta_sin_verificar_y_manda_el_mail`, `RegistroTest::test_registro_web_vuelve_al_ingreso_con_el_aviso`
- **CP-ACC-05**: `AccesoWebTest::test_con_datos_incorrectos_vuelve_con_el_error`, `AccesoWebTest::test_ingresa_y_va_a_mis_comedores`, `AccesoWebTest::test_la_web_tambien_bloquea_la_cuenta`, `AccesoWebTest::test_recuperar_la_contrasena`, `AccesoWebTest::test_sin_sesion_las_pantallas_mandan_a_ingresar`, `AccesoWebTest::test_un_token_de_recuperacion_inventado_no_sirve`
- **CP-ACC-06**: `AccesoWebTest::test_con_datos_incorrectos_vuelve_con_el_error`, `AccesoWebTest::test_ingresa_y_va_a_mis_comedores`, `AccesoWebTest::test_la_web_tambien_bloquea_la_cuenta`, `AccesoWebTest::test_sin_sesion_las_pantallas_mandan_a_ingresar`, `AccesoWebTest::test_un_token_de_recuperacion_inventado_no_sirve`, `SesionApiTest::test_bloqueo_a_los_cinco_intentos_y_desbloqueo_por_mail`, `SesionApiTest::test_cambiar_el_email_pide_verificarlo_de_nuevo`, `SesionApiTest::test_cambiar_la_contrasena_exige_la_actual`, `SesionApiTest::test_contrasena_incorrecta_responde_401_sin_decir_que_fallo`, `SesionApiTest::test_olvide_mi_contrasena_responde_igual_exista_o_no`, `SesionApiTest::test_un_ingreso_correcto_reinicia_el_contador`
- **CP-ACC-07**: `SesionApiTest::test_cambiar_el_email_pide_verificarlo_de_nuevo`, `SesionApiTest::test_cambiar_la_contrasena_exige_la_actual`, `SesionApiTest::test_contrasena_incorrecta_responde_401_sin_decir_que_fallo`, `SesionApiTest::test_ingreso_uso_y_cierre_de_sesion`, `SesionApiTest::test_olvide_mi_contrasena_responde_igual_exista_o_no`, `SesionApiTest::test_un_ingreso_correcto_reinicia_el_contador`
- **CP-ACC-08**: `SesionApiTest::test_cambiar_el_email_pide_verificarlo_de_nuevo`, `SesionApiTest::test_cambiar_la_contrasena_exige_la_actual`, `SesionApiTest::test_cambiar_la_contrasena_revoca_los_otros_tokens`, `SesionApiTest::test_contrasena_incorrecta_responde_401_sin_decir_que_fallo`, `SesionApiTest::test_el_token_vence_a_los_siete_dias_sin_uso`, `SesionApiTest::test_olvide_mi_contrasena_responde_igual_exista_o_no`, `SesionApiTest::test_un_ingreso_correcto_reinicia_el_contador`
- **CP-ACC-09**: `IngresoGoogleTest::test_cuenta_bloqueada_o_desactivada_no_entra`, `IngresoGoogleTest::test_cuenta_existente_se_vincula_por_email`, `IngresoGoogleTest::test_cuenta_nueva_se_crea_sin_contrasena_y_verificada`, `IngresoGoogleTest::test_estado_informa_el_client_id`, `IngresoGoogleTest::test_ingreso_web_con_google`, `IngresoGoogleTest::test_ingreso_web_con_token_invalido_vuelve_con_el_error`, `IngresoGoogleTest::test_sin_configurar_no_hay_boton`, `IngresoGoogleTest::test_tokens_no_validos_se_rechazan_sin_crear_nada`
- **CP-COM-01**: `ComedoresTest::test_crear_comedor_con_sus_datos_iniciales`, `ComedoresTest::test_crear_comedor_y_apagar_avisos_desde_la_web`, `ComedoresTest::test_faltan_datos_obligatorios`, `ComedoresTest::test_pantallas_web_del_comedor`
- **CP-COM-02**: `ComedoresTest::test_crear_comedor_y_apagar_avisos_desde_la_web`, `ComedoresTest::test_faltan_datos_obligatorios`, `ComedoresTest::test_nombre_repetido_del_mismo_dueno`, `ComedoresTest::test_pantallas_web_del_comedor`
- **CP-COM-03**: `ComedoresTest::test_crear_comedor_y_apagar_avisos_desde_la_web`, `ComedoresTest::test_faltan_datos_obligatorios`, `ComedoresTest::test_mis_comedores_con_roles_distintos`, `ComedoresTest::test_pantallas_web_del_comedor`
- **CP-COM-04**: `InvitacionesTest::test_invitar_y_unirse_con_codigo`, `InvitacionesTest::test_quien_fue_dado_de_baja_puede_volver_con_otra_invitacion`, `InvitacionesTest::test_quien_ya_es_miembro_no_se_une_dos_veces`, `InvitacionesTest::test_unirse_desde_la_web`
- **CP-COM-05**: `InvitacionesTest::test_codigos_invalidos`, `InvitacionesTest::test_probar_codigos_al_azar_se_frena`, `InvitacionesTest::test_quien_fue_dado_de_baja_puede_volver_con_otra_invitacion`, `InvitacionesTest::test_quien_ya_es_miembro_no_se_une_dos_veces`, `InvitacionesTest::test_unirse_desde_la_web`
- **CP-COM-06**: `MiembrosTest::test_asignar_y_quitar_roles`, `MiembrosTest::test_cambiar_roles_desde_la_web`, `MiembrosTest::test_el_dueno_esta_protegido`, `MiembrosTest::test_otro_admin_tampoco_puede_quitarle_admin_al_dueno`, `MiembrosTest::test_quitar_a_alguien_le_saca_el_acceso`
- **CP-COM-07**: `ComedoresTest::test_configurar_avisos_y_turnos`, `ComedoresTest::test_crear_comedor_y_apagar_avisos_desde_la_web`, `ComedoresTest::test_faltan_datos_obligatorios`, `ComedoresTest::test_pantallas_web_del_comedor`
- **CP-STK-01**: `ProductosTest::test_alta_con_stock_inicial_crea_el_primer_movimiento`, `ProductosTest::test_alta_de_producto_sin_stock`, `ProductosTest::test_busqueda_por_comienzo_de_nombre_o_marca`, `ProductosTest::test_cantidades_invalidas`, `ProductosTest::test_catalogos_incluyen_unidades_y_categorias`, `ProductosTest::test_codigo_de_barras_repetido`, `ProductosTest::test_dar_de_baja_lo_saca_de_la_lista`, `ProductosTest::test_lista_con_filtros`, `ProductosTest::test_modificar_producto`
- **CP-STK-03**: `EscaneoTest::test_catalogo_compartido_entre_comedores`, `EscaneoTest::test_codigo_invalido_y_permisos`, `EscaneoTest::test_error_del_servidor_externo_tampoco_bloquea`, `EscaneoTest::test_error_inesperado_tampoco_bloquea`, `EscaneoTest::test_la_copia_guardada_vence`, `EscaneoTest::test_limite_de_consultas_por_minuto`, `EscaneoTest::test_producto_nuevo_con_sugerencia_y_cache`, `EscaneoTest::test_producto_que_ya_esta_en_el_comedor`
- **CP-STK-04**: `EscaneoTest::test_catalogo_compartido_entre_comedores`, `EscaneoTest::test_codigo_desconocido`, `EscaneoTest::test_codigo_invalido_y_permisos`, `EscaneoTest::test_error_del_servidor_externo_tampoco_bloquea`, `EscaneoTest::test_error_inesperado_tampoco_bloquea`, `EscaneoTest::test_la_copia_guardada_vence`, `EscaneoTest::test_limite_de_consultas_por_minuto`, `EscaneoTest::test_open_food_facts_no_responde`, `EscaneoTest::test_producto_que_ya_esta_en_el_comedor`
- **CP-STK-05**: `MovimientosTest::test_decimales_sin_errores_de_redondeo`, `MovimientosTest::test_ingresos_invalidos`, `MovimientosTest::test_vencimiento_mas_proximo`
- **CP-STK-06**: `InyeccionTest::test_donacion_de_mercaderia_no_aparece_en_gastos`
- **CP-STK-07**: `MovimientosTest::test_decimales_sin_errores_de_redondeo`, `MovimientosTest::test_ingresos_invalidos`, `MovimientosTest::test_merma_y_ajuste`
- **CP-STK-08**: `MovimientosTest::test_decimales_sin_errores_de_redondeo`, `MovimientosTest::test_historial_inalterable`, `MovimientosTest::test_ingresos_invalidos`
- **CP-STK-09**: `AvisosTest::test_alerta_de_stock_bajo_una_sola_abierta`, `AvisosTest::test_cocinar_sin_programar_avisa_al_confirmar`, `AvisosTest::test_confirmar_un_menu_genera_la_alerta_de_stock`, `AvisosTest::test_la_alerta_de_stock_nombra_los_proximos_menus_que_lo_usan`, `AvisosTest::test_menu_sin_confirmar_apagado_por_el_administrador`, `AvisosTest::test_permisos_de_avisos`, `AvisosTest::test_vencimiento_apagado_para_el_comedor`
- **CP-MEN-01**: `RecetasTest::test_ciclo_de_vida_de_una_receta`, `RecetasTest::test_ingrediente_de_otro_comedor`, `RecetasTest::test_permisos_de_recetas`
- **CP-MEN-02**: `RecetasTest::test_ingrediente_de_otro_comedor`, `RecetasTest::test_permisos_de_recetas`, `RecetasTest::test_receta_invalida`
- **CP-MEN-03**: `ProgramacionTest::test_confirmado_no_se_reemplaza`, `ProgramacionTest::test_modificar_un_dia_y_permisos`, `ProgramacionTest::test_programar_por_rango_y_dias`
- **CP-MEN-04**: `ProgramacionTest::test_choque_saltear_o_reemplazar`
- **CP-MEN-05**: `ProgramacionTest::test_fechas_fuera_de_rango`
- **CP-MEN-06**: `ProgramacionTest::test_mercaderia_estimada`
- **CP-MEN-07**: `ProgramacionTest::test_confirmado_no_se_reemplaza`, `ProgramacionTest::test_modificar_un_dia_y_permisos`, `ProgramacionTest::test_quitar_de_varios_dias_y_deshacer`
- **CP-COC-01**: `CocinaTest::test_cocinar_sin_programar`, `CocinaTest::test_menu_del_dia_segun_la_hora_de_buenos_aires`, `CocinaTest::test_permisos_de_cocina`
- **CP-COC-02**: `CocinaTest::test_confirmar_y_descontar_stock`
- **CP-COC-03**: `CocinaTest::test_consumo_mayor_que_el_stock`
- **CP-COC-09**: `CocinaReemplazosTest::test_agregado_sin_stock`, `CocinaReemplazosTest::test_agregar_producto_y_reemplazo_parcial`, `CocinaReemplazosTest::test_guardar_como_receta_nueva`, `CocinaReemplazosTest::test_receta_nueva_con_nombre_repetido`, `CocinaReemplazosTest::test_reemplazos_y_agregados_invalidos`, `CocinaReemplazosTest::test_sin_cambios_no_hay_aviso`, `CocinaReemplazosTest::test_usar_otro_producto_en_lugar_de_un_ingrediente`, `CocinaTest::test_cantidades_reales_solo_hacia_abajo`, `CocinaTest::test_cocinar_sin_programar`, `CocinaTest::test_permisos_de_cocina`
- **CP-COC-04**: `CocinaTest::test_confirmacion_repetida`
- **CP-COC-05**: `CocinaTest::test_confirmar_es_todo_o_nada`
- **CP-COC-06**: `AvisosTest::test_cambiar_la_receta_avisa_al_equipo`, `AvisosTest::test_cocinar_sin_programar_avisa_al_confirmar`, `AvisosTest::test_confirmar_un_menu_genera_la_alerta_de_stock`, `AvisosTest::test_la_alerta_de_stock_nombra_los_proximos_menus_que_lo_usan`, `AvisosTest::test_menu_sin_confirmar_apagado_por_el_administrador`, `AvisosTest::test_permisos_de_avisos`, `AvisosTest::test_vencimiento_apagado_para_el_comedor`, `CocinaTest::test_cambiar_la_receta_del_dia`
- **CP-COC-07**: `AvisosTest::test_cocinar_sin_programar_avisa_al_confirmar`, `AvisosTest::test_confirmar_un_menu_genera_la_alerta_de_stock`, `AvisosTest::test_la_alerta_de_stock_nombra_los_proximos_menus_que_lo_usan`, `AvisosTest::test_menu_sin_confirmar`, `AvisosTest::test_menu_sin_confirmar_apagado_por_el_administrador`, `AvisosTest::test_menu_sin_confirmar_viejo_queda_solo_para_el_administrador`, `AvisosTest::test_permisos_de_avisos`, `AvisosTest::test_vencimiento_apagado_para_el_comedor`, `CocinaTest::test_cocinar_sin_programar`, `CocinaTest::test_no_realizado_y_menus_viejos`, `CocinaTest::test_permisos_de_cocina`
- **CP-COC-08**: `AvisosTest::test_aviso_por_vencer_y_preferencia_personal`, `AvisosTest::test_cocinar_sin_programar_avisa_al_confirmar`, `AvisosTest::test_confirmar_un_menu_genera_la_alerta_de_stock`, `AvisosTest::test_la_alerta_de_stock_nombra_los_proximos_menus_que_lo_usan`, `AvisosTest::test_menu_sin_confirmar_apagado_por_el_administrador`, `AvisosTest::test_permisos_de_avisos`, `AvisosTest::test_vencimiento_apagado_para_el_comedor`
- **CP-NOT-01**: `AvisosTest::test_aviso_manual_y_bandeja`, `AvisosTest::test_cocinar_sin_programar_avisa_al_confirmar`, `AvisosTest::test_confirmar_un_menu_genera_la_alerta_de_stock`, `AvisosTest::test_la_alerta_de_stock_nombra_los_proximos_menus_que_lo_usan`, `AvisosTest::test_menu_sin_confirmar_apagado_por_el_administrador`, `AvisosTest::test_permisos_de_avisos`, `AvisosTest::test_vencimiento_apagado_para_el_comedor`
- **CP-NOT-02**: `PostitsTest::test_datos_invalidos`, `PostitsTest::test_pegar_y_ver_el_tablero`, `PostitsTest::test_permisos`, `PostitsTest::test_post_it_para_un_rol`, `PostitsTest::test_sacar_del_tablero`, `PostitsTest::test_vencido_no_se_muestra`
- **CP-NOT-04**: `PushTest::test_aviso_llega_como_push_al_celular_registrado`, `PushTest::test_estado_informa_firebase_y_sin_archivos_no_se_manda_nada`, `PushTest::test_la_web_no_registra_celulares`, `PushTest::test_mismo_celular_cambia_de_duenio`, `PushTest::test_si_firebase_falla_el_aviso_queda_en_la_bandeja`, `PushTest::test_sin_sesion_viva_no_hay_push`, `PushTest::test_token_dado_de_baja_se_borra`
- **CP-GAS-01**: `GastosTest::test_cargar_gasto`, `GastosTest::test_corregir_y_borrar`, `GastosTest::test_exportar_csv`, `GastosTest::test_resumen_y_lista_del_mes`
- **CP-GAS-02**: `GastosTest::test_donacion_en_dinero_separada`
- **CP-GAS-04**: `GastosTest::test_foto_del_comprobante`
- **CP-GAS-05**: `GastosTest::test_permisos`
- **CP-GAS-06**: `GastosTest::test_categorias`, `GastosTest::test_corregir_y_borrar`, `GastosTest::test_exportar_csv`, `GastosTest::test_resumen_y_lista_del_mes`
- **CP-REP-01**: `ReporteStockTest::test_exportar_csv`, `ReporteStockTest::test_exportar_xlsx`, `ReporteStockTest::test_filtros`, `ReporteStockTest::test_reporte_en_la_web`, `ReporteStockTest::test_reporte_en_pantalla`
- **CP-REP-02**: `ReporteStockTest::test_exportar_xlsx`, `ReporteStockTest::test_filtros`, `ReporteStockTest::test_gastos_en_xlsx`, `ReporteStockTest::test_reporte_en_la_web`, `ReporteStockTest::test_reporte_en_pantalla`
- **CP-SEG-01**: `SeguridadTest::test_aislamiento_entre_comedores`, `SeguridadTest::test_catalogo_de_roles`, `SeguridadTest::test_un_usuario_desactivado_no_puede_usar_su_token`, `ProductosTest::test_aislamiento_de_productos`
- **CP-SEG-02**: `SeguridadTest::test_catalogo_de_roles`, `SeguridadTest::test_permisos_por_rol`, `SeguridadTest::test_sin_token_responde_401`, `SeguridadTest::test_un_usuario_desactivado_no_puede_usar_su_token`, `ProductosTest::test_alta_con_stock_inicial_crea_el_primer_movimiento`, `ProductosTest::test_busqueda_por_comienzo_de_nombre_o_marca`, `ProductosTest::test_catalogos_incluyen_unidades_y_categorias`, `ProductosTest::test_codigo_de_barras_repetido`, `ProductosTest::test_dar_de_baja_lo_saca_de_la_lista`, `ProductosTest::test_lista_con_filtros`, `ProductosTest::test_permisos_de_stock`
- **CP-SEG-03**: `InyeccionTest::test_inyeccion_sql`
- **CP-SEG-04**: `InyeccionTest::test_xss_se_muestra_como_texto`
- **CP-SEG-05**: `SeguridadTest::test_catalogo_de_roles`, `SeguridadTest::test_los_formularios_web_llevan_token_csrf`, `SeguridadTest::test_un_usuario_desactivado_no_puede_usar_su_token`
- **CP-SEG-06**: `SeguridadTest::test_catalogo_de_roles`, `SeguridadTest::test_los_errores_no_muestran_detalles_internos`, `SeguridadTest::test_un_usuario_desactivado_no_puede_usar_su_token`
