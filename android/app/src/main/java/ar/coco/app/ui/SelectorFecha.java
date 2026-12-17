package ar.coco.app.ui;

import android.app.DatePickerDialog;
import android.widget.EditText;

import java.util.Calendar;
import java.util.Locale;

import ar.coco.app.util.Formato;

/**
 * Convierte un campo de texto en un selector de fecha con calendario.
 *
 * Escribir "2027-04-02" a mano es fácil de hacer mal; con el calendario no
 * hay errores de formato. El campo muestra la fecha como se lee en Argentina
 * (02/04/2027) y guarda en su "tag" la versión para la API (2027-04-02).
 * Tocarlo de nuevo cuando ya tiene fecha ofrece borrarla (es opcional).
 */
final class SelectorFecha {

    private SelectorFecha() {
    }

    static void enlazar(EditText campo) {
        campo.setFocusable(false);   // no abre el teclado
        campo.setClickable(true);
        campo.setOnClickListener(v -> abrir(campo));
    }

    /**
     * Fecha obligatoria entre dos días (por ejemplo, un gasto: desde hace un
     * mes hasta hoy). Empieza con "hasta" y no ofrece "Sin fecha"; el
     * calendario no deja elegir días fuera del rango.
     */
    static void enlazarEntre(EditText campo, Calendar desde, Calendar hasta) {
        campo.setFocusable(false);
        campo.setClickable(true);
        poner(campo, iso(hasta));
        campo.setOnClickListener(v -> {
            Calendar actual = Calendar.getInstance();
            String valor = valor(campo);
            if (valor != null) {
                actual.set(Integer.parseInt(valor.substring(0, 4)), Integer.parseInt(valor.substring(5, 7)) - 1,
                        Integer.parseInt(valor.substring(8, 10)));
            }
            DatePickerDialog dialogo = new DatePickerDialog(campo.getContext(),
                    (selector, anio, mes, dia) -> poner(campo, String.format(Locale.ROOT, "%04d-%02d-%02d", anio, mes + 1, dia)),
                    actual.get(Calendar.YEAR), actual.get(Calendar.MONTH), actual.get(Calendar.DAY_OF_MONTH));
            dialogo.getDatePicker().setMinDate(desde.getTimeInMillis());
            dialogo.getDatePicker().setMaxDate(hasta.getTimeInMillis());
            dialogo.show();
        });
    }

    static String iso(Calendar fecha) {
        return String.format(Locale.ROOT, "%04d-%02d-%02d",
                fecha.get(Calendar.YEAR), fecha.get(Calendar.MONTH) + 1, fecha.get(Calendar.DAY_OF_MONTH));
    }

    /** La fecha elegida en formato de la API, o null si no se eligió. */
    static String valor(EditText campo) {
        return (String) campo.getTag();
    }

    static void poner(EditText campo, String iso) {
        campo.setTag(iso);
        campo.setText(iso == null ? "" : Formato.fecha(iso));
    }

    private static void abrir(EditText campo) {
        Calendar hoy = Calendar.getInstance();
        DatePickerDialog dialogo = new DatePickerDialog(campo.getContext(),
                (selector, anio, mes, dia) ->
                        // Los meses de Calendar van de 0 a 11: por eso "mes + 1".
                        poner(campo, String.format(Locale.ROOT, "%04d-%02d-%02d", anio, mes + 1, dia)),
                hoy.get(Calendar.YEAR), hoy.get(Calendar.MONTH), hoy.get(Calendar.DAY_OF_MONTH));
        if (valor(campo) != null) {
            dialogo.setButton(DatePickerDialog.BUTTON_NEUTRAL, "Sin fecha", (d, b) -> poner(campo, null));
        }
        dialogo.show();
    }
}
