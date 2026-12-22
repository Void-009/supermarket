package com.mdelightsingerstores.app;

import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.webkit.WebView;
import androidx.activity.EdgeToEdge;
import com.getcapacitor.BridgeActivity;

public class MainActivity extends BridgeActivity {

    private final Handler handler = new Handler(Looper.getMainLooper());
    private final Runnable injectNativeScanner = new Runnable() {
        @Override
        public void run() {
            WebView webView = getBridge() != null ? getBridge().getWebView() : null;
            if (webView != null) {
                webView.evaluateJavascript(NATIVE_SCANNER_JS, null);
            }
            handler.postDelayed(this, 800);
        }
    };

    /**
     * The live website still opens the in-page browser camera. This wrap
     * replaces that path with Google ML Kit so a Galaxy A06 can scan shelf
     * barcodes quickly, even before the website itself is updated.
     */
    private static final String NATIVE_SCANNER_JS =
        "(function(){"
            + "if(!window.Capacitor||!window.Capacitor.isNativePlatform||!window.Capacitor.isNativePlatform())return;"
            + "var scanner=window.Capacitor.Plugins&&window.Capacitor.Plugins.BarcodeScanner;"
            + "if(!scanner||typeof window.scanBarcode!=='function'||window.scanBarcode.__mlkit)return;"
            + "var formats=['EAN_13','EAN_8','UPC_A','UPC_E','CODE_128','CODE_39','CODE_93','ITF','CODABAR','QR_CODE','DATA_MATRIX'];"
            + "function ensureModule(){"
            + "if(window.Capacitor.getPlatform()!=='android'||typeof scanner.isGoogleBarcodeScannerModuleAvailable!=='function')return Promise.resolve();"
            + "return scanner.isGoogleBarcodeScannerModuleAvailable().then(function(r){"
            + "if(r&&r.available)return;"
            + "return scanner.installGoogleBarcodeScannerModule();"
            + "});"
            + "}"
            + "function nativeScan(){"
            + "return ensureModule().then(function(){return scanner.scan({formats:formats,autoZoom:true});}).then(function(result){"
            + "var list=result&&result.barcodes?result.barcodes:[];"
            + "var first=list[0]||{};"
            + "var value=(first.rawValue||first.displayValue||'').trim();"
            + "if(!value)return Promise.reject('Cancelled');"
            + "return value;"
            + "}).catch(function(err){"
            + "var msg=(err&&(err.message||err))||'';"
            + "if(String(msg).toLowerCase().indexOf('cancel')!==-1)return Promise.reject('Cancelled');"
            + "return Promise.reject(err);"
            + "});"
            + "}"
            + "var original=window.scanBarcode;"
            + "window.scanBarcode=function(options){"
            + "return nativeScan().catch(function(err){"
            + "if(err==='Cancelled')return Promise.reject(err);"
            + "return original(options);"
            + "});"
            + "};"
            + "window.scanBarcode.__mlkit=true;"
            + "window.stopScanBarcode=function(){};"
            + "})();";

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        EdgeToEdge.enable(this);
    }

    @Override
    public void onResume() {
        super.onResume();
        handler.removeCallbacks(injectNativeScanner);
        handler.post(injectNativeScanner);
    }

    @Override
    public void onPause() {
        handler.removeCallbacks(injectNativeScanner);
        super.onPause();
    }
}
