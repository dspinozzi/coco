plugins {
    alias(libs.plugins.android.application)
}

android {
    namespace = "ar.coco.app"
    compileSdk {
        version = release(37)
    }

    defaultConfig {
        applicationId = "ar.coco.app"
        minSdk = 26
        targetSdk = 37
        versionCode = 1
        versionName = "1.0"

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"
    }

    buildTypes {
        release {
            optimization {
                enable = true
                packageScope = setOf("androidx.**", "kotlin.**", "kotlinx.**")
            }
        }
    }
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_11
        targetCompatibility = JavaVersion.VERSION_11
    }
}

dependencies {
    implementation(libs.activity.ktx)
    implementation(libs.appcompat)
    implementation(libs.constraintlayout)
    implementation(libs.material)

    // Etapa 4 – Comunicación con la API de CoCo:
    //  - Retrofit convierte cada endpoint en un método Java.
    //  - converter-gson pasa el JSON a objetos Java (y al revés).
    //  - logging-interceptor muestra en Logcat cada pedido (solo para depurar).
    implementation(libs.retrofit)
    implementation(libs.retrofit.gson)
    implementation(libs.okhttp.logging)

    // Etapa 4 – Escaneo de códigos de barras con ML Kit ("Google code
    // scanner"). Abre una pantalla de cámara de Google Play services, así la
    // app no necesita pedir permiso de cámara (CU-19).
    implementation(libs.code.scanner)

    // Etapa 7 – Ingresar con Google (CU-31). Credential Manager muestra el
    // selector de cuentas de Google del celular y devuelve un "ID token" que
    // la app manda al servidor para que lo verifique.
    //  - credentials: la API de Credential Manager de Android.
    //  - credentials-play-services-auth: la implementa con Google Play services
    //    (necesaria para Android 13 o anterior).
    //  - googleid: los tipos propios de Google (GetSignInWithGoogleOption,
    //    GoogleIdTokenCredential).
    implementation(libs.credentials)
    implementation(libs.credentials.play.services)
    implementation(libs.googleid)

    // Etapa 7 – Notificaciones push (CU-32) con Firebase Cloud Messaging.
    // El "BoM" fija versiones compatibles entre sí de todas las librerías de
    // Firebase, por eso firebase-messaging va sin número de versión.
    // No se usa el plugin google-services ni el archivo google-services.json
    // dentro de la app: los datos de Firebase los da el servidor (GET /estado)
    // y la app se conecta con ellos (util/Push). Así el proyecto compila
    // aunque Firebase no esté configurado.
    implementation(platform(libs.firebase.bom))
    implementation(libs.firebase.messaging)
    testImplementation(libs.junit)
    androidTestImplementation(libs.espresso.core)
    androidTestImplementation(libs.ext.junit)
}
