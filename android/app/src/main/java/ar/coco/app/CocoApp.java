package ar.coco.app;

import android.app.Application;

import ar.coco.app.util.Push;

/**
 * Clase "Application": Android la crea antes que cualquier pantalla o
 * servicio de la app.
 *
 * Se usa solo para el push (CU-32): cuando llega una notificación con la app
 * cerrada, Android arranca la app SIN abrir ninguna pantalla y llama
 * directamente a CocoMensajeria. Para que Firebase funcione en ese momento,
 * hay que conectarse acá, con los datos que se guardaron la última vez.
 */
public class CocoApp extends Application {

    @Override
    public void onCreate() {
        super.onCreate();
        Push.crearCanal(this);
        Push.conectar(this);
    }
}
