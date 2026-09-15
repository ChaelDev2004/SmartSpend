Publish a signed Android APK from Super Admin → Android APK,
or drop the file here as:

    smartspend.apk

The landing page serves that file as a direct download. It is not listed
on the Play Store. Visitors install it by allowing “Install unknown apps”
for their browser the first time.

Set the advertised version and minimum OS in .env:

    ANDROID_APP_VERSION=1.0.0
    ANDROID_MIN_OS=7.0

File size and “last updated” are read from the APK itself.
