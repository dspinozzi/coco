# Genera docs/prototipos/web.html (uso: python generar-web.py web.html).
# Arma cada pantalla con el mismo marco
# (barra superior + menú lateral) para no repetir HTML a mano.
MENU = [("", "Inicio", "W-03"), ("Cocina", None, None), ("", "Calendario", "W-09"), ("", "Programar menú", "W-08"),
        ("", "Recetas", "W-07"), ("Depósito", None, None), ("", "Productos y stock", "W-06"), ("", "Reporte de stock", "W-13"),
        ("Comunicación", None, None), ("", "Avisos y post-its", "W-14"), ("Dinero", None, None), ("", "Gastos del mes", "W-11"),
        ("Comedor", None, None), ("", "Colaboradores", "W-05"), ("", "Configuración", "W-04")]

def marco(id_, activo, cuerpo):
    m = ""
    for grupo, txt, ref in MENU:
        if txt is None:
            m += f'<div class="grupo">{grupo}</div>'
        else:
            m += f'<div class="{"act" if ref == activo else ""}">{txt}</div>'
    return f'''<section class="pantalla web" id="{id_}"><span class="id">{id_}</span>
  <div class="top"><b style="font-size:20px">CoCo</b><span>Comedor: <select><option>Rayito de Sol</option></select></span><span>🔔 2 · Ana Gómez ▾</span></div>
  <div class="medio"><div class="menu">{m}</div><div class="contenido">{cuerpo}</div></div>
</section>'''

P = []  # (id, etiqueta, html)

P.append(("W-02", "<b>W-02 Mis comedores y crear comedor</b> · CU-12, CU-13, CU-15. Corrección v2: el alta pide datos del comedor (no de una persona) y crea turnos y categorías por defecto.", f'''<section class="pantalla web" id="W-02"><span class="id">W-02</span>
  <div class="top"><b style="font-size:20px">CoCo</b><span></span><span>Ana Gómez ▾</span></div>
  <div class="contenido" style="padding:20px 30px"><div class="cols">
  <div><h2>Mis comedores</h2>
    <div class="tarjeta"><div class="fila"><div><h3>Rayito de Sol</h3><div class="gris">Administración · Cocina</div></div><span class="btn chico">Entrar</span></div></div>
    <div class="tarjeta"><div class="fila"><div><h3>Comedor San Cayetano</h3><div class="gris">Solo lectura</div></div><span class="btn chico">Entrar</span></div></div>
    <div class="tarjeta" style="border-style:dashed"><h3>Unirme con un código</h3><div class="fila"><div class="input" style="flex:1;border:1.5px solid #888;border-radius:6px;padding:10px">K7PM-Q3XA</div><span class="btn chico">Unirme</span></div></div>
  </div>
  <div><h2>Crear un comedor</h2>
    <div class="campo"><label>Nombre del comedor</label><div class="input">Rayito de Sol</div></div>
    <div class="campo"><label>Dirección</label><div class="input">Calle Falsa 123, Barrio Las Flores</div></div>
    <div class="cols"><div class="campo"><label>Localidad</label><div class="input">Moreno</div></div><div class="campo"><label>Provincia</label><div class="input">Buenos Aires ▾</div></div></div>
    <div class="campo"><label>Teléfono de contacto (opcional)</label><div class="input">11 5555-0101</div></div>
    <div class="nota">Al crearlo: quien lo crea queda como Administrador, se cargan los turnos Desayuno, Almuerzo, Merienda y Cena (RN-11) y las 6 categorías de gasto (RN-17). Todo se puede cambiar después en Configuración.</div>
    <div class="btn prim">Crear comedor</div>
  </div></div></div>
</section>'''))

P.append(("W-03", "<b>W-03 Tablero del comedor</b> · CU-03, CU-23, CU-05, CU-07, CU-08. Lo primero que ve cada persona: qué hay hoy y qué requiere atención.", marco("W-03", "W-03", '''
<h2>Hoy, martes 16 de marzo</h2>
<div class="cols">
 <div>
  <div class="tarjeta"><div class="fila"><h3>Almuerzo · Guiso de lentejas</h3><span class="est info">Programado</span></div><div class="gris">80 porciones</div><span class="btn chico">Confirmar</span><span class="btn chico">Cambiar receta</span></div>
  <div class="tarjeta"><div class="fila"><h3>Merienda · Leche con cacao y pan</h3><span class="est ok">Confirmado</span></div><div class="gris">74 porciones · confirmó Ana</div></div>
  <div class="tarjeta"><div class="fila"><h3>Vianda noche · Fideos con salsa</h3><span class="est info">Programado</span></div><div class="gris">40 viandas</div></div>
 </div>
 <div>
  <h3 style="margin-top:0">Requiere atención</h3>
  <div class="aviso rojo"><b>Menú sin confirmar:</b> lunes 15, Vianda noche. <span class="link">Confirmar tarde</span> · <span class="link">No se hizo</span></div>
  <div class="aviso rojo"><b>Sin stock:</b> Lentejas (mínimo 5 kg)</div>
  <div class="aviso"><b>Stock bajo:</b> Leche entera 12 l (mínimo 20 l)</div>
  <div class="aviso"><b>Por vencer:</b> Puré de tomate, 18 u, vence el 20/03</div>
  <h3>Últimos post-its</h3>
  <div class="tarjeta">📌 "El jueves viene el camión de la Red de Alimentos" · Carlos</div>
 </div>
</div>''')))

P.append(("W-05", "<b>W-05 Colaboradores, roles e invitaciones</b> · CU-14, CU-16. Roles combinables por persona; el propietario siempre conserva el rol Administrador y no se puede dar de baja (RN-16).", marco("W-05", "W-05", '''
<div class="fila"><h2>Colaboradores</h2><span class="btn prim chico" style="padding:9px 16px">+ Invitar</span></div>
<table class="t">
<tr><th>Persona</th><th>Admin.</th><th>Cocina</th><th>Stock</th><th>Planif.</th><th>Gastos</th><th>Solo lectura</th><th></th></tr>
<tr><td>Ana Gómez (vos, propietaria)</td><td>☑ 🔒</td><td>☑</td><td>☐</td><td>☐</td><td>☐</td><td>☐</td><td></td></tr>
<tr><td>Carlos Ruiz</td><td>☐</td><td>☐</td><td>☑</td><td>☑</td><td>☐</td><td>☐</td><td><span class="link">Quitar del comedor</span></td></tr>
<tr><td>Marta Sosa</td><td>☐</td><td>☑</td><td>☐</td><td>☐</td><td>☐</td><td>☐</td><td><span class="link">Quitar del comedor</span></td></tr>
<tr><td>Jorge Paz (contador)</td><td>☐</td><td>☐</td><td>☐</td><td>☐</td><td>☑</td><td>☐</td><td><span class="link">Quitar del comedor</span></td></tr>
</table>
<h3>Invitaciones pendientes</h3>
<table class="t">
<tr><th>Código</th><th>Para</th><th>Roles</th><th>Vence</th><th></th></tr>
<tr><td style="letter-spacing:2px">K7PM-Q3XA</td><td>lucia.perez@ejemplo.com</td><td>Cocina</td><td>17/03 10:30</td><td><span class="link">Reenviar mail</span> · <span class="link">Anular</span></td></tr>
</table>
<div class="nota">Invitar: email (opcional) + roles. Se genera un código de un solo uso que vence a las 24 horas (RN-15). Si hay email, se manda el mail con el link de unión.</div>''')))

P.append(("W-07", "<b>W-07 Recetas</b> · CU-01. Cantidades para el rinde base; la app las escala a las porciones del día (RN-04).", marco("W-07", "W-07", '''
<div class="cols">
 <div style="flex:0.8"><h2>Recetas</h2><div class="campo"><div class="input">🔍 Buscar…</div></div>
  <div class="tarjeta" style="background:#eee"><b>Guiso de lentejas</b></div><div class="tarjeta">Arroz con pollo</div><div class="tarjeta">Polenta con salsa</div><div class="tarjeta">Fideos con salsa</div><div class="tarjeta">Leche con cacao y pan</div>
  <span class="btn chico">+ Nueva receta</span></div>
 <div style="flex:2">
  <div class="cols"><div class="campo" style="flex:2"><label>Nombre</label><div class="input">Guiso de lentejas</div></div><div class="campo"><label>Rinde (porciones)</label><div class="input">80</div></div></div>
  <table class="t"><tr><th>Ingrediente (producto del stock)</th><th class="num">Cantidad</th><th>Unidad</th><th></th></tr>
  <tr><td>Lentejas</td><td class="num">5</td><td>kg</td><td>✕</td></tr>
  <tr><td>Cebolla</td><td class="num">3</td><td>kg</td><td>✕</td></tr>
  <tr><td>Zanahoria</td><td class="num">2</td><td>kg</td><td>✕</td></tr>
  <tr><td>Puré de tomate</td><td class="num">4</td><td>u</td><td>✕</td></tr>
  <tr><td colspan="4"><span class="link">+ Agregar ingrediente</span> <span class="gris">(si no existe, se puede dar de alta sin stock)</span></td></tr></table>
  <div class="campo" style="margin-top:12px"><label>Preparación (opcional)</label><div class="input" style="min-height:70px">Remojar las lentejas la noche anterior…</div></div>
  <span class="btn prim chico" style="padding:10px 18px">Guardar receta</span> <span class="btn chico peligro">Dar de baja</span>
 </div>
</div>''')))

P.append(("W-08", "<b>W-08 Programar menú</b> · CU-02. Formulario único (decisión de David): rango + días tildables + turno; muestra la mercadería estimada contra el stock (RF-18).", marco("W-08", "W-08", '''
<h2>Programar menú</h2>
<div class="cols">
 <div>
  <div class="campo"><label>Receta</label><div class="input">Guiso de lentejas ▾</div></div>
  <div class="campo"><label>Turno</label><div><span class="chip on">Almuerzo</span><span class="chip">Merienda</span><span class="chip">Vianda noche</span></div></div>
  <div class="cols"><div class="campo"><label>Desde</label><div class="input">22/03/2027</div></div><div class="campo"><label>Hasta</label><div class="input">30/04/2027</div></div></div>
  <div class="gris" style="margin:-6px 0 10px">Para un solo día, poné la misma fecha en las dos. Hasta el 31/12 del año en curso.</div>
  <div class="campo"><label>Días de la semana</label><div><span class="chip on">Lun</span><span class="chip">Mar</span><span class="chip on">Mié</span><span class="chip">Jue</span><span class="chip">Vie</span><span class="chip">Sáb</span><span class="chip">Dom</span></div></div>
  <div class="campo"><label>Porciones estimadas por día</label><div class="input">80</div></div>
  <div class="aviso">2 días ya tienen Almuerzo programado (24/03 y 07/04). <span class="link">Reemplazar</span> · <span class="link">Saltear esos días</span></div>
  <span class="btn prim chico" style="padding:10px 18px">Programar 12 días</span>
 </div>
 <div>
  <h3 style="margin-top:0">Mercadería estimada (12 días × 80 porciones)</h3>
  <table class="t"><tr><th>Producto</th><th class="num">Necesario</th><th class="num">Stock hoy</th><th></th></tr>
  <tr><td>Lentejas</td><td class="num">60 kg</td><td class="num">0 kg</td><td><span class="est sin">Faltan 60</span></td></tr>
  <tr><td>Cebolla</td><td class="num">36 kg</td><td class="num">40 kg</td><td><span class="est ok">Alcanza</span></td></tr>
  <tr><td>Zanahoria</td><td class="num">24 kg</td><td class="num">10 kg</td><td><span class="est bajo">Faltan 14</span></td></tr>
  <tr><td>Puré de tomate</td><td class="num">48 u</td><td class="num">18 u</td><td><span class="est bajo">Faltan 30</span></td></tr></table>
  <div class="nota">Es una estimación: no reserva stock. El stock se descuenta recién al confirmar cada día (CU-04, RN-07).</div>
 </div>
</div>''')))

cal = '<div class="cal">' + "".join(f'<div class="cab">{d}</div>' for d in ["Lun","Mar","Mié","Jue","Vie","Sáb","Dom"])
menus = {1:[("Guiso de lentejas","conf")],2:[("Arroz con pollo","conf")],3:[("Polenta con salsa","conf")],4:[("Fideos con salsa","nr")],5:[("Guiso de arroz","conf")],
         8:[("Guiso de lentejas","conf")],9:[("Arroz con pollo","conf")],10:[("Polenta con salsa","conf")],11:[("Fideos con salsa","conf")],12:[("Guiso de arroz","conf")],
         15:[("Arroz con pollo","conf")],16:[("Guiso de lentejas","")],17:[("Polenta con salsa","")],18:[("Fideos con salsa","")],19:[("Guiso de arroz","")],
         22:[("Guiso de lentejas","")],24:[("Guiso de lentejas","")],29:[("Guiso de lentejas","")],31:[("Guiso de lentejas","")]}
for d in range(1,32):
    items = "".join(f'<span class="m {c}">{n}</span>' for n,c in menus.get(d,[]))
    cal += f'<div><b>{d}</b>{items}</div>'
cal += '<div class="vacio"></div>'*4 + '</div>'
P.append(("W-09", "<b>W-09 Calendario de menús</b> · CU-22, CU-04. Filtro por turno; color + leyenda con palabras. Tocar un día abre el detalle (confirmar, cambiar o quitar ese día).", marco("W-09", "W-09", f'''
<div class="fila"><h2>Marzo 2027 ‹ ›</h2><div><span class="chip on">Almuerzo</span><span class="chip">Merienda</span><span class="chip">Vianda noche</span> <span class="btn chico">Quitar de varios días</span></div></div>
{cal}
<div class="gris" style="margin-top:8px">Leyenda: <span class="chip" style="background:#dfeedd">Confirmado</span><span class="chip" style="background:#e3ecf5">Programado</span><span class="chip" style="background:#f6e6e6">No se realizó</span></div>''')))

P.append(("W-10", "<b>W-10 Quitar un menú de varios días</b> · CU-02 FA5, RN-13. Borrado protegido: vista previa, solo días futuros sin confirmar, escribir la cantidad, borrado lógico y deshacer.", marco("W-10", "W-09", '''
<h2>Quitar "Guiso de lentejas" del Almuerzo</h2>
<div class="cols">
 <div>
  <div class="cols"><div class="campo"><label>Desde</label><div class="input">22/03/2027</div></div><div class="campo"><label>Hasta</label><div class="input">30/04/2027</div></div></div>
  <h3>Se van a quitar estos 12 días</h3>
  <table class="t"><tr><th>Fecha</th><th>Turno</th><th>Receta</th></tr>
  <tr><td>Lun 22/03</td><td>Almuerzo</td><td>Guiso de lentejas</td></tr><tr><td>Mié 24/03</td><td>Almuerzo</td><td>Guiso de lentejas</td></tr>
  <tr><td>Lun 29/03</td><td>Almuerzo</td><td>Guiso de lentejas</td></tr><tr><td colspan="3" class="gris">… y 9 días más</td></tr></table>
  <div class="gris" style="margin-top:6px">Nunca se tocan los días pasados ni los ya confirmados.</div>
 </div>
 <div>
  <div class="aviso rojo"><b>Atención:</b> esto quita el menú de 12 días. Las cocineras dejarán de verlo.</div>
  <div class="campo"><label>Para confirmar, escribí la cantidad de días: <b>12</b></label><div class="input">12</div></div>
  <span class="btn peligro chico" style="padding:10px 18px">Quitar 12 días</span> <span class="btn chico">Volver</span>
  <div style="height:30px"></div>
  <div class="tarjeta" style="background:#333;color:#fff">Se quitaron 12 días. <u>Deshacer</u></div>
  <div class="nota">Mensaje que aparece después (ejemplo). Deshacer vuelve a activar todo el lote de la cancelación.</div>
 </div>
</div>''')))

P.append(("W-11", "<b>W-11 Gastos del mes</b> · CU-29, CU-27. Solo Administrador y Gastos. Dos totales que nunca se suman (RN-17), barra por categoría y flechas para cambiar de mes. La mercadería donada no figura acá (va solo a stock).", marco("W-11", "W-11", '''
<div class="fila"><h2>Gastos de marzo 2027 ‹ ›</h2><span class="btn prim chico" style="padding:9px 16px">+ Cargar gasto o donación</span></div>
<div class="cols">
 <div class="tarjeta"><div class="gris">Gastado</div><div style="font-size:26px"><b>$ 412.300</b></div><div class="gris">febrero: $ 380.150</div></div>
 <div class="tarjeta"><div class="gris">Donado (en dinero)</div><div style="font-size:26px"><b>$ 150.000</b></div><div class="gris">2 donaciones</div></div>
</div>
<div class="cols">
 <div><h3>Por categoría</h3><table class="t"><tr><th>Categoría</th><th class="num">Monto</th><th class="num">%</th><th></th></tr>
  <tr><td>Alimentos</td><td class="num">$ 298.700</td><td class="num">72</td><td><div style="background:#888;height:12px;width:144px"></div></td></tr><tr><td>Gas y servicios</td><td class="num">$ 64.000</td><td class="num">16</td><td><div style="background:#888;height:12px;width:32px"></div></td></tr>
  <tr><td>Limpieza e higiene</td><td class="num">$ 31.600</td><td class="num">8</td><td><div style="background:#888;height:12px;width:16px"></div></td></tr><tr><td>Transporte</td><td class="num">$ 18.000</td><td class="num">4</td><td><div style="background:#888;height:12px;width:8px"></div></td></tr></table></div>
 <div><h3>Movimientos</h3><table class="t"><tr><th>Fecha</th><th>Detalle</th><th class="num">Monto</th></tr>
  <tr><td>16/03</td><td>Alimentos · Verdulería Don José 🧾</td><td class="num">$ 18.500</td></tr>
  <tr><td>14/03</td><td><b>Donación</b> · Asociación Vecinal</td><td class="num">+ $ 100.000</td></tr>
  <tr><td>12/03</td><td>Gas y servicios · Garrafas</td><td class="num">$ 32.000</td></tr>
  <tr><td>10/03</td><td>Alimentos · Mayorista</td><td class="num">$ 145.200</td></tr></table>
  <span class="btn chico" style="margin-top:8px">Exportar CSV</span><span class="btn chico">Exportar Excel</span></div>
</div>''')))

html = '''<!DOCTYPE html>
<!--
  Wireframes de la versión web de CoCo (prototipo de baja fidelidad, v2.0).
  GENERADO por docs/prototipos/generar-web.py: si se cambia algo, editar el
  script y volver a correrlo (así el menú lateral es igual en todas).
  Datos FICTICIOS. Los id W-xx son los del inventario de entregables/anexo-prototipos.md.
-->
<html lang="es"><head><meta charset="utf-8"><title>CoCo – Wireframes web</title><link rel="stylesheet" href="estilos.css"></head>
<body><h1 class="titulo-doc">CoCo – Versión web (wireframes v2.0)</h1>
<p class="nota-doc">Administración y planificación desde la PC: comedores, colaboradores, recetas, programación, calendario y gastos. Menú lateral fijo agrupado por área. Datos ficticios.</p>
<div class="galeria" style="flex-direction:column">
''' + "\n".join(f'<div>{h}<p class="etiqueta" style="max-width:1100px">{e}</p></div>' for _, e, h in P) + '\n</div></body></html>\n'
import sys
open(sys.argv[1], "w").write(html)
print(len(P), "pantallas")
