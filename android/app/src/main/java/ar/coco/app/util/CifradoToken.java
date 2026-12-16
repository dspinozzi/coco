package ar.coco.app.util;

import android.security.keystore.KeyGenParameterSpec;
import android.security.keystore.KeyProperties;
import android.util.Base64;

import java.nio.charset.StandardCharsets;
import java.security.KeyStore;

import javax.crypto.Cipher;
import javax.crypto.KeyGenerator;
import javax.crypto.SecretKey;
import javax.crypto.spec.GCMParameterSpec;

/**
 * Cifra el token de la sesión antes de guardarlo (SEG-27).
 *
 * Usa una clave AES creada dentro del "Android Keystore": un almacén del
 * sistema donde la clave se genera y se usa, pero nunca se puede leer ni
 * copiar (en muchos celulares vive en un chip de seguridad aparte). Aunque
 * alguien sacara el archivo de preferencias del teléfono, sin esa clave el
 * token cifrado no le sirve.
 *
 * Algoritmo: AES-GCM, que además de cifrar detecta si el dato fue alterado.
 * Cada cifrado usa un "IV" (número al azar) distinto, que se guarda junto
 * al texto cifrado: "iv:cifrado", los dos en Base64.
 */
final class CifradoToken {

    private static final String ALMACEN = "AndroidKeyStore";
    private static final String ALIAS = "coco_token";
    private static final String ALGORITMO = "AES/GCM/NoPadding";
    private static final int BITS_ETIQUETA = 128;

    private CifradoToken() {
    }

    static String cifrar(String texto) {
        try {
            Cipher cifrador = Cipher.getInstance(ALGORITMO);
            cifrador.init(Cipher.ENCRYPT_MODE, clave()); // el Keystore elige el IV al azar
            byte[] cifrado = cifrador.doFinal(texto.getBytes(StandardCharsets.UTF_8));
            return Base64.encodeToString(cifrador.getIV(), Base64.NO_WRAP) + ":"
                    + Base64.encodeToString(cifrado, Base64.NO_WRAP);
        } catch (Exception e) {
            throw new IllegalStateException("No se pudo cifrar el token", e);
        }
    }

    /** Devuelve null si no se puede descifrar (por ejemplo, si la clave se borró). */
    static String descifrar(String guardado) {
        try {
            String[] partes = guardado.split(":");
            byte[] iv = Base64.decode(partes[0], Base64.NO_WRAP);
            byte[] cifrado = Base64.decode(partes[1], Base64.NO_WRAP);
            Cipher cifrador = Cipher.getInstance(ALGORITMO);
            cifrador.init(Cipher.DECRYPT_MODE, clave(), new GCMParameterSpec(BITS_ETIQUETA, iv));
            return new String(cifrador.doFinal(cifrado), StandardCharsets.UTF_8);
        } catch (Exception e) {
            return null; // la app pedirá ingresar de nuevo
        }
    }

    /** Busca la clave en el Keystore; la primera vez la crea. */
    private static SecretKey clave() throws Exception {
        KeyStore almacen = KeyStore.getInstance(ALMACEN);
        almacen.load(null);
        if (almacen.containsAlias(ALIAS)) {
            return ((KeyStore.SecretKeyEntry) almacen.getEntry(ALIAS, null)).getSecretKey();
        }
        KeyGenerator generador = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, ALMACEN);
        generador.init(new KeyGenParameterSpec.Builder(ALIAS,
                KeyProperties.PURPOSE_ENCRYPT | KeyProperties.PURPOSE_DECRYPT)
                .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
                .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
                .setKeySize(256)
                .build());
        return generador.generateKey();
    }
}
