# CoCo – App Android

Esta carpeta contiene el proyecto de Android Studio de la app CoCo (Java).
Se creó el 15/12/2026 con el asistente de Android Studio (PR #3), con estos
datos: paquete `ar.coco.app`, Java, mínimo Android 8.0 (API 26),
`compileSdk`/`targetSdk` 37 y Gradle 9.6.

## Abrir el proyecto en otra PC

1. Clonar el repositorio (ver la [guía de instalación](../docs/guias/instalacion-windows.md)).
2. En Android Studio: **File → Open…** y elegir **esta carpeta `android`**
   (no la raíz del repositorio).
3. Esperar el "Gradle sync". Android Studio crea `local.properties` con la
   ruta del SDK de esa PC; ese archivo no se sube a Git.
4. ▶ **Run** en un emulador o en el celular.

## Cómo se creó (referencia para el manual de instalación)

> Esta sección queda como registro de cómo se generó el proyecto. No hace
> falta repetirla.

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

## Qué no se sube a Git

Los `.gitignore` de `android/` y `android/app/` excluyen `build/`, `.gradle/`,
`local.properties` y la configuración personal de `.idea/`. Son archivos que
se regeneran solos o que dependen de cada PC.

`gradlew` (el script de Gradle para Linux/Mac y para GitHub Actions) está
marcado como ejecutable en Git, así se puede compilar la app fuera de Windows.

## Qué viene después (Etapa 4)

- Retrofit para llamar a la API (`/api/v1/...`).
- Login y elegir comedor.
- Stock con escaneo (CameraX + ML Kit) y autocompletado desde Open Food Facts
  a través de nuestro backend.

Para probar contra la API desde el **emulador**, la PC se ve en la dirección
`http://10.0.2.2:8000`. Desde un **celular real** en la misma red wifi, se usa
la IP de la PC (ver la sección 7 de la guía de instalación).
