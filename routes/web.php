<?php

use App\Models\Incident;
use App\Models\Environment;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/lang/{locale}', function (string $locale) {
    $available = array_keys((array) config('locales.available', ['en' => 'English']));
    if (in_array($locale, $available)) {
        session(['locale' => $locale]);
    }
    return redirect()->back(fallback: '/');
})->name('lang.switch');

Route::get('/incidents', function (Request $request) {
    $days = max(1, min(90, (int) $request->integer('days', 7)));
    $environment = $request->string('environment')->toString();
    $environment = $environment !== '' ? $environment : null;

    try {
        $incidentsQuery = Incident::query()
            ->with(['serviceCheck.service', 'serviceCheck.environment'])
            ->where('started_at', '>=', now()->subDays($days))
            ->orderByDesc('started_at')
            ->limit(300);

        if ($environment !== null) {
            $incidentsQuery->whereHas('serviceCheck.environment', function ($q) use ($environment) {
                $q->where('slug', $environment);
            });
        }

        $incidents = $incidentsQuery->get();
        $environments = Environment::query()->orderBy('sort_order')->orderBy('name')->get();
    } catch (QueryException) {
        $incidents = collect();
        $environments = collect();
    }

    return view('pages.monitor.incidents-public', [
        'incidents' => $incidents,
        'environments' => $environments,
        'days' => $days,
        'environment' => $environment,
    ]);
})->name('incidents.public');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::view('monitor/services', 'pages/monitor/services')->name('monitor.services');
    Route::view('monitor/notifications', 'pages/monitor/notifications')->name('monitor.notifications');
});

require __DIR__.'/settings.php';
