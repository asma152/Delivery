<?php

namespace App\Http\Controllers\Admin\Depots;

use App\Http\Controllers\Controller;
use App\Http\Requests\Depots\StoreDepotAlertRequest;
use App\Http\Requests\Stock\UpdateDepotRequest;
use App\Models\Depot;
use App\Models\DepotAlert;
use App\Models\DepotImage;
use App\Services\Depots\DepotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DepotController extends Controller
{
    public function __construct(private readonly DepotService $depots)
    {
    }

    public function index(Request $request): View
    {
        return view('admin.depots.index', $this->depots->indexData($request->only(['search', 'status', 'region'])));
    }

    public function create(): View
    {
        return view('admin.depots.form', $this->depots->createPageData());
    }

    public function store(UpdateDepotRequest $request): RedirectResponse
    {
        $depot = $this->depots->create($request->validated());

        return redirect()
            ->route('admin.depots.show', $depot)
            ->with('success', 'Depot cree avec succes.');
    }

    public function show(Depot $depot): View
    {
        return view('admin.depots.form', $this->depots->detailPageData($depot, 'show'));
    }

    public function edit(Depot $depot): View
    {
        return view('admin.depots.form', $this->depots->detailPageData($depot, 'edit'));
    }

    public function update(UpdateDepotRequest $request, Depot $depot): RedirectResponse
    {
        $this->depots->update($depot, $request->validated());

        return redirect()
            ->route('admin.depots.show', $depot)
            ->with('success', 'Depot mis a jour avec succes.');
    }

    public function destroy(Depot $depot): RedirectResponse
    {
        try {
            $this->depots->delete($depot);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.depots.index')
            ->with('success', 'Depot supprime avec succes.');
    }

    public function image(DepotImage $depotImage): BinaryFileResponse
    {
        $resolvedPath = $this->resolveDepotImagePath($depotImage);

        if ($resolvedPath !== null) {
            return response()->file($resolvedPath, [
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        return response()->file(public_path('images/depot-placeholder.svg'), [
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function resolveDepotImagePath(DepotImage $depotImage): ?string
    {
        $disk = Storage::disk('public');
        $rawPath = trim((string) $depotImage->path);
        $parsedPath = trim((string) parse_url($rawPath, PHP_URL_PATH));

        $candidates = collect([
            $rawPath,
            ltrim($rawPath, '/'),
            preg_replace('#^storage/#', '', ltrim($rawPath, '/')),
            preg_replace('#^public/#', '', ltrim($rawPath, '/')),
            $parsedPath,
            ltrim($parsedPath, '/'),
            preg_replace('#^storage/#', '', ltrim($parsedPath, '/')),
            preg_replace('#^public/#', '', ltrim($parsedPath, '/')),
        ])
            ->filter(fn ($path) => is_string($path) && trim($path) !== '')
            ->map(fn ($path) => trim($path))
            ->unique()
            ->values();

        foreach ($candidates as $candidate) {
            if ($disk->exists($candidate)) {
                return $disk->path($candidate);
            }

            $publicStoragePath = public_path($candidate);

            if (is_file($publicStoragePath)) {
                return $publicStoragePath;
            }
        }

        return null;
    }

    public function storeAlert(StoreDepotAlertRequest $request): RedirectResponse
    {
        try {
            $this->depots->createAlert($request->validated());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Alerte depot envoyee.');
    }

    public function readAlert(DepotAlert $depotAlert): RedirectResponse
    {
        $this->depots->markAlertAsRead($depotAlert);

        return back()->with('success', 'Alerte marquee comme recue.');
    }

    public function resolveAlert(DepotAlert $depotAlert): RedirectResponse
    {
        $this->depots->resolveAlert($depotAlert);

        return back()->with('success', 'Alerte resolue.');
    }
}
