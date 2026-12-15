# CoCo – App Android

Esta carpeta va a contener el proyecto de Android Studio de la app CoCo
(Java). Todavía está vacía a propósito: **el proyecto lo creás vos con el
asistente de Android Studio**, por dos motivos:

1. El asistente genera los archivos de Gradle con las versiones exactas que
   trae tu Android Studio. Si los escribiéramos a mano podrían no coincidir y
   la primera sincronización fallaría.
2. Te sirve para comprobar que Android Studio quedó bien instalado (paso 6 de
   la [guía de instalación](../docs/guias/instalacion-windows.md)).

## Crear el proyecto (una sola vez)

En Android Studio: **File → New → New Project…** (o "New Project" en la
pantalla de bienvenida).

1. Plantilla: **Phone and Tablet → Empty Views Activity**.
   - *Por qué:* es la plantilla que usa vistas XML clásicas y permite elegir
     Java. Las plantillas "Compose" obligan a usar Kotlin.
2. Completar el formulario:

   | Campo | Valor | Por qué |
   |---|---|---|
   | Name | `CoCo` | Nombre que se ve debajo del ícono. |
   | Package name | `ar.coco.app` | Identificador único de la app en Android. No se puede cambiar después de publicarla. |
   | Save location | `C:\proyectos\coco\android` | **Esta misma carpeta** dentro del repositorio clonado. |
   | Language | **Java** | Es el lenguaje de la propuesta del proyecto. |
   | Minimum SDK | **API 26 ("Oreo"; Android 8.0)** | Cubre casi todos los celulares en uso y es compatible con CameraX y ML Kit, que se usan para escanear. |
   | Build configuration language | El que venga por defecto (Kotlin DSL) | Es solo el formato de los archivos de Gradle; el código de la app sigue siendo Java. |

3. **Finish** y esperar a que termine "Gradle sync" (barra de abajo). La
   primera vez tarda varios minutos porque descarga Gradle y librerías.
4. Probar: elegir un emulador o tu celular y apretar ▶ **Run**. Tiene que
   aparecer una pantalla con "Hello World!".

> Si Android Studio avisa que la carpeta `android` no está vacía (por este
> README), aceptá igual: el README se mantiene.

## Subir el proyecto a GitHub

Android Studio crea su propio `.gitignore` dentro de `android/` (excluye
`build/`, `.gradle/`, `local.properties`, etc.). Revisalo y después:

```powershell
cd C:\proyectos\coco
git add android
git commit -m "Etapa 0: proyecto Android creado con el asistente"
git push
```

## Qué viene después (Etapa 4)

- Retrofit para llamar a la API (`/api/v1/...`).
- Login y elegir comedor.
- Stock con escaneo (CameraX + ML Kit) y autocompletado desde Open Food Facts
  a través de nuestro backend.

Para probar contra la API desde el **emulador**, la PC se ve en la dirección
`http://10.0.2.2:8000`. Desde un **celular real** en la misma red wifi, se usa
la IP de la PC (ver la sección 7 de la guía de instalación).
