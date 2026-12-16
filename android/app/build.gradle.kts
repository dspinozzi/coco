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
    testImplementation(libs.junit)
    androidTestImplementation(libs.espresso.core)
    androidTestImplementation(libs.ext.junit)
}
