# Guía: generar el APK firmado de CoCo

Esta guía explica cómo armar el archivo `coco.apk` que se entrega junto con el
Seminario. Un APK es el "instalador" de una app de Android: se copia al
celular, se abre y queda instalada, sin pasar por Google Play.

> **Por qué hace falta firmarlo.** Android solo instala apps firmadas con una
> clave. Cuando se toca Run ▶, Android Studio firma con una clave de
> *desarrollo* que crea sola. Para la entrega se usa una clave *propia* (un
> archivo `.jks`), que identifica al autor y permite publicar versiones
> nuevas que se instalan encima de la anterior.

## 1. Crear la clave (una sola vez)

1. En Android Studio, con el proyecto `android` abierto:
   **Build → Generate Signed App Bundle or APK…**
2. Elegir **APK** y tocar **Next**.
3. En *Key store path* tocar **Create new…** y completar:

   | Campo | Qué poner |
   |---|---|
   | Key store path | Una carpeta **fuera del repositorio**, por ejemplo `C:\claves\coco.jks` |
   | Password (del almacén) | Una contraseña fuerte. Anotarla en un lugar seguro |
   | Alias | `coco` |
   | Password (de la clave) | Puede ser la misma |
   | Validity (years) | 25 (el valor por defecto) |
   | First and Last Name | Tu nombre |
   | Organization | `CoCo – Comedores Comunitarios` |
   | Country Code | `AR` |

4. Tocar **OK**.

> **Importante:** el `.jks` y sus contraseñas **no se suben a GitHub** (el
> `.gitignore` ya excluye `*.jks` y `*.keystore`). Si se pierden, no se puede
> publicar una versión nueva que se instale encima: habría que desinstalar la
> app y volver a instalarla. Guardar una copia del archivo en otro lado (un
> pendrive o Drive personal).

## 2. Generar el APK

1. Volver a **Build → Generate Signed App Bundle or APK… → APK**.
2. Elegir el `.jks`, escribir las contraseñas y el alias `coco`. Se puede
   tildar *Remember passwords* en la PC propia.
3. **Next**, elegir la variante **release** y tocar **Create**.
4. Al terminar aparece un aviso abajo a la derecha con el enlace **locate**.
   El archivo queda en `android\app\release\app-release.apk`.
5. Copiarlo y renombrarlo como `coco.apk` para la entrega.

**Antes de cada entrega nueva:** subir `versionCode` (por ejemplo, de 1 a 2) y
`versionName` (de `"1.0"` a `"1.1"`) en `android/app/build.gradle.kts`.
Android no instala encima un APK con el mismo o menor `versionCode`.

## 3. Que el "Ingresar con Google" funcione en el APK

Google reconoce la app por el paquete (`ar.coco.app`) **y** por la huella
SHA-1 de la clave con que está firmada. La clave de desarrollo y la de la
entrega tienen huellas distintas, por eso hace falta un segundo cliente
Android (ver [google-y-firebase.md](google-y-firebase.md), paso 4).

1. Sacar la huella de la clave nueva. En PowerShell:

   ```powershell
   & "C:\Program Files\Android\Android Studio\jbr\bin\keytool.exe" -list -v -keystore C:\claves\coco.jks -alias coco
   ```

   Pide la contraseña del almacén y muestra varias líneas; copiar la de
   **SHA1** (20 pares de letras y números separados por `:`).

2. En Google Cloud → **APIs y servicios → Credenciales → Crear credenciales →
   ID de cliente de OAuth**: tipo **Android**, nombre `CoCo Android (entrega)`,
   paquete `ar.coco.app` y la SHA-1 del paso anterior.

No hay que cambiar nada en el servidor ni en la app: el servidor sigue usando
el ID del cliente **web** (`GOOGLE_CLIENT_ID`), y Google acepta cualquiera de
los dos clientes Android.

Las notificaciones push (Firebase) **no** dependen de la huella: funcionan
igual con el APK.

## 4. Probar el APK antes de entregarlo

La versión *release* se compila distinto de la que instala Run ▶ (por ejemplo,
no escribe los pedidos en Logcat y R8 optimiza las librerías). Conviene
probarla tal cual se entrega:

1. Desinstalar CoCo del celular (mantener apretado el ícono → Desinstalar).
   Hace falta porque la versión de Run ▶ está firmada con otra clave.
2. Instalar `coco.apk` como dice el
   [manual de instalación](../entregables/08-manual-instalacion.md), sección 6.
3. Recorrer la comprobación final de ese manual (sección 8, pasos 5 a 8).

| Problema | Causa probable | Qué hacer |
|---|---|---|
| "App no instalada" | Hay otra CoCo firmada con otra clave, o el `versionCode` es menor | Desinstalar la anterior y volver a instalar |
| El celular bloquea la instalación | Falta permitir "apps de origen desconocido" | Permitirlo para la app con que se abrió el APK |
| "No se pudo ingresar con Google" solo en el APK | Falta el cliente Android con la SHA-1 de la clave de entrega | Paso 3 de esta guía (Google tarda unos minutos en tomarlo) |
| La app no llega al servidor | Falta el permiso de red local o la VPN está prendida | Ver manual de instalación, sección 6 |

## 5. Qué se entrega

- `coco.apk` (el archivo firmado de la sección 2).
- **No** se entregan el `.jks` ni sus contraseñas.
