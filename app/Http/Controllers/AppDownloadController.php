<?php

namespace App\Http\Controllers;

use App\Support\AndroidApp;
use Symfony\Component\HttpFoundation\Response;

class AppDownloadController extends Controller
{
    public function __invoke(): Response
    {
        if (! AndroidApp::isAvailable()) {
            if (auth()->check() && in_array(auth()->user()->role, ['super_admin', 'admin'], true)) {
                return redirect()
                    ->route('superadmin.android-app')
                    ->with('error', 'Publish an APK first. Visitors download it from the landing page — no Play Store listing is needed.');
            }

            if (auth()->check() && auth()->user()->role === 'sub_admin') {
                return redirect()
                    ->route('subadmin.settings.android-app')
                    ->with('error', 'Publish an APK first. Visitors download it from the landing page — no Play Store listing is needed.');
            }

            return redirect('/welcome#app');
        }

        return response()->download(AndroidApp::path(), AndroidApp::downloadName(), [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Content-Disposition' => 'attachment; filename="' . AndroidApp::downloadName() . '"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
