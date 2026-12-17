package ar.coco.app.ui;

import android.app.Activity;
import android.os.CancellationSignal;
import android.util.Log;

import androidx.core.content.ContextCompat;
import androidx.credentials.Credential;
import androidx.credentials.CredentialManager;
import androidx.credentials.CredentialManagerCallback;
import androidx.credentials.CustomCredential;
import androidx.credentials.GetCredentialRequest;
import androidx.credentials.GetCredentialResponse;
import androidx.credentials.exceptions.GetCredentialCancellationException;
import androidx.credentials.exceptions.GetCredentialException;

import com.google.android.libraries.identity.googleid.GetSignInWithGoogleOption;
import com.google.android.libraries.identity.googleid.GoogleIdTokenCredential;

/**
 * "Ingresar con Google" en la app (CU-31, pasos 1 y 2), con Credential
 * Manager, la forma actual que recomienda Android.
 *
 * Qué hace:
 *   1. Abre el selector de cuentas de Google del celular (lo dibuja Android,
 *      no la app: CoCo nunca ve la contraseña de Google).
 *   2. Cuando la persona elige su cuenta, Google devuelve un "ID token"
 *      firmado para el client ID de CoCo.
 *   3. Se lo pasa a quien lo llamó, que lo manda al servidor. El servidor lo
 *      verifica (ServicioGoogle); la app NO decide si es válido.
 *
 * El client ID no está escrito en la app: lo informa el servidor en
 * GET /estado (se configura una sola vez, en el .env).
 *
 * Por qué GetSignInWithGoogleOption y no GetGoogleIdOption: la primera es la
 * del botón ("la persona tocó Ingresar con Google") y siempre muestra todas
 * las cuentas del celular; la otra sirve para el ingreso automático al abrir
 * la app, que acá no se usa.
 */
final class IngresoGoogle {

    /** Lo que la pantalla de ingreso hace con el resultado. */
    interface AlTerminar {
        void conToken(String idToken);

        void conError(String mensaje);

        /** La persona cerró el selector sin elegir (CU-31 E1): no se muestra nada. */
        void cancelado();
    }

    private IngresoGoogle() {
    }

    static void abrir(Activity pantalla, String clientId, AlTerminar alTerminar) {
        GetSignInWithGoogleOption opcion = new GetSignInWithGoogleOption.Builder(clientId).build();
        GetCredentialRequest pedido = new GetCredentialRequest.Builder()
                .addCredentialOption(opcion)
                .build();

        // getCredentialAsync en vez de la versión con corrutinas, que es de
        // Kotlin. El "executor" del hilo principal hace que la respuesta
        // llegue donde se puede tocar la pantalla.
        CredentialManager.create(pantalla).getCredentialAsync(
                pantalla,
                pedido,
                new CancellationSignal(),
                ContextCompat.getMainExecutor(pantalla),
                new CredentialManagerCallback<GetCredentialResponse, GetCredentialException>() {
                    @Override
                    public void onResult(GetCredentialResponse respuesta) {
                        leerToken(respuesta.getCredential(), alTerminar);
                    }

                    @Override
                    public void onError(GetCredentialException problema) {
                        if (problema instanceof GetCredentialCancellationException) {
                            alTerminar.cancelado();
                            return;
                        }
                        // El detalle (por ejemplo, "client ID mal configurado"
                        // o "sin cuentas de Google en el celular") va a
                        // Logcat; a la persona, un mensaje simple.
                        Log.e("CoCo", "Falló el ingreso con Google: " + problema.getType(), problema);
                        alTerminar.conError("No se pudo ingresar con Google. Probá de nuevo o ingresá con tu email.");
                    }
                });
    }

    /** Saca el ID token de la credencial que devolvió Credential Manager. */
    private static void leerToken(Credential credencial, AlTerminar alTerminar) {
        if (credencial instanceof CustomCredential
                && GoogleIdTokenCredential.TYPE_GOOGLE_ID_TOKEN_CREDENTIAL.equals(credencial.getType())) {
            try {
                GoogleIdTokenCredential google = GoogleIdTokenCredential.createFrom(credencial.getData());
                alTerminar.conToken(google.getIdToken());
                return;
            } catch (Exception problema) {
                // createFrom lanza GoogleIdTokenParsingException si la
                // respuesta vino mal armada. Como la librería está escrita en
                // Kotlin, Java no la ve declarada: se atrapa como Exception.
                Log.e("CoCo", "Respuesta de Google ilegible", problema);
            }
        }
        alTerminar.conError("No se pudo ingresar con Google. Probá de nuevo o ingresá con tu email.");
    }
}
