# M-DELIGHT native apps

The Android and iOS apps are a native shell around the live store:
`https://mdelightsingerstores.com`.

The website stays the source of truth. Updating the Laravel site updates the
apps on the next launch. The shell adds the pieces a browser cannot do well:

- Home-screen app icon and splash screen
- Hardware back button
- Camera permission for barcode scanning
- Native push notification registration

## Project layout

- `mobile/` — Capacitor wrapper
- `resources/js/native-app.js` — bridge used only inside the native apps
- `app/Http/Controllers/DevicePushTokenController.php` — stores phone tokens
- `app/Services/FcmPushService.php` — sends Android notifications through Firebase

## One-time machine setup

1. Install Node.js 24+
2. Install JDK 21 and set `JAVA_HOME` to that JDK folder
3. Install Android Studio, or at least the Android SDK
4. Set `ANDROID_HOME` to the SDK folder, for example `C:\Android\sdk`
5. Install Android SDK Platform 37.0 and matching build-tools

iOS builds need a Mac with Xcode. This Windows PC can generate the iOS project,
but it cannot compile the iPhone app.

## Build the Android app

```powershell
cd C:\Users\Smk\Desktop\supermarket
npm run build

cd mobile
npm install
npx cap sync android
cd android
.\gradlew.bat assembleDebug
```

The debug APK is written to:

`mobile\android\app\build\outputs\apk\debug\app-debug.apk`

Install it on a phone with USB debugging:

```powershell
adb install -r mobile\android\app\build\outputs\apk\debug\app-debug.apk
```

To point a debug build at a local Laravel server instead of the live site:

```powershell
cd mobile
node scripts/set-server-url.mjs http://10.0.2.2:8000
npx cap sync android
```

`10.0.2.2` is the Android emulator alias for this PC. A physical phone needs
this PC's LAN IP, and the phone must be on the same network. After local
testing, point it back:

```powershell
node scripts/set-server-url.mjs https://mdelightsingerstores.com
```

## Native push notifications

The website already uses browser Web Push. The Android/iOS apps cannot use that
same browser subscription, so they register a device token instead.

1. Create a Firebase project.
2. Add an Android app with package name `com.mdelightsingerstores.app`.
3. Download `google-services.json` into `mobile/android/app/`.
4. In Firebase, create a service account key JSON.
5. Put that file on the Laravel server, for example `storage/app/fcm/service-account.json`.
6. Add these to the server `.env`:

```
FCM_CREDENTIALS=storage/app/fcm/service-account.json
FCM_PROJECT_ID=your-firebase-project-id
```

7. Run the new migration on the server:

```
php artisan migrate --force
```

8. Rebuild the Android app after `google-services.json` is in place.

Until Firebase is configured, the wrapped app still opens the store and can use
the camera. The Enable Notifications button will not be able to finish native
registration.

## iPhone

On a Mac:

```bash
cd mobile
npx cap sync ios
npx cap open ios
```

Then enable the Push Notifications capability in Xcode, add an Apple Push
certificate or key, and archive the app for TestFlight / the App Store.

Apple sometimes rejects apps that only wrap a website. The camera permission,
native notifications, and store account features are there to make the iPhone
app more than a bookmark. If App Store review still objects, the next step is a
fuller native UI on top of the existing `/api/v1` endpoints.

## After website changes

If you only change Laravel, Blade, CSS, or JS, deploy the website as usual. The
installed apps load that site.

Rebuild the native apps only when you change `mobile/`, native permissions,
icons, or the Capacitor plugins.
