<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Runsheet;
use App\Models\User;
use App\Services\Drivers\DriverPortalService;
use App\Services\Runsheets\RunsheetWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriverPortalController extends Controller
{
    public function __construct(
        private readonly DriverPortalService $portal,
        private readonly RunsheetWorkflowService $runsheets
    ) {
    }

    public function dashboard(Request $request): View
    {
        /** @var User $driver */
        $driver = $request->user();

        return view('driver.dashboard', $this->portal->dashboardData($driver));
    }

    public function currentRunsheet(Request $request): View
    {
        /** @var User $driver */
        $driver = $request->user();

        return view('driver.runsheet-current', $this->portal->currentRunsheetData($driver));
    }

    public function showRunsheet(Request $request, Runsheet $runsheet): View
    {
        /** @var User $driver */
        $driver = $request->user();

        abort_unless($this->portal->driverOwnsRunsheet($driver, $runsheet), 403);

        return view('driver.runsheet-show', $this->portal->runsheetDetailsData($driver, $runsheet));
    }

    public function history(Request $request): StreamedResponse|View
    {
        /** @var User $driver */
        $driver = $request->user();

        $filters = $request->only([
            'search',
            'date_from',
            'date_to',
            'status',
            'depot',
        ]);

        if ($request->query('export') === 'csv') {
            $rows = $this->portal->historyExportRows($driver, $filters);

            return response()->streamDownload(function () use ($rows) {
                $handle = fopen('php://output', 'w');

                fputcsv($handle, [
                    'Runsheet',
                    'Date ouverture',
                    'Depot',
                    'Commandes',
                    'Livrees',
                    'Echouees',
                    'Taux succes',
                    'Statut',
                    'Montant total',
                ], ';');

                foreach ($rows as $runsheet) {
                    fputcsv($handle, [
                        '#' . $runsheet->id,
                        optional($runsheet->opened_at)->format('d/m/Y H:i') ?: '-',
                        $runsheet->display_depot ?? '-',
                        (int) $runsheet->orders_count,
                        (int) $runsheet->delivered_orders_count,
                        (int) $runsheet->failed_orders_count,
                        number_format((float) $runsheet->success_rate, 1, ',', ' ') . '%',
                        $runsheet->status === 'open' ? 'Ouverte' : 'Cloturee',
                        number_format((float) $runsheet->orders_total_amount, 2, ',', ' ') . ' DT',
                    ], ';');
                }

                fclose($handle);
            }, 'historique-runsheets.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        return view('driver.runsheets-history', $this->portal->historyData($driver, $filters));
    }

    public function closeRunsheet(Request $request, Runsheet $runsheet): RedirectResponse
    {
        /** @var User $driver */
        $driver = $request->user();

        abort_unless($this->portal->driverOwnsRunsheet($driver, $runsheet), 403);

        try {
            $result = $this->runsheets->close($runsheet);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        // Message de succès adapté selon clôture totale ou partielle
        if ($result['partial']) {
            $message = sprintf(
                'Runsheet #%d clôturée. %d commande(s) non soldée(s) (%.2f DT) — l\'administration a été notifiée.',
                $runsheet->id,
                $result['remaining'],
                $result['missing_amount']
            );
        } else {
            $message = 'Runsheet #' . $runsheet->id . ' clôturée avec succès — toutes les commandes sont soldées.';
        }

        // Si d'autres runsheets ouvertes existent → retour sur la page de sélection
        $hasMoreOpen = \App\Models\Runsheet::query()
            ->where('driver_id', $driver->id)
            ->where('status', 'open')
            ->exists();

        return redirect()
            ->route('driver.runsheets.current')
            ->with('success', $message)
            ->with('closed_runsheet_id', $runsheet->id)
            ->with('has_pending', $hasMoreOpen);
    }

    public function updateOrderStatus(Request $request, Runsheet $runsheet, Order $order): RedirectResponse
    {
        /** @var User $driver */
        $driver = $request->user();

        abort_unless($this->portal->driverOwnsRunsheet($driver, $runsheet), 403);
        abort_unless($runsheet->orders()->whereKey($order->id)->exists(), 403);

        $validated = $request->validate([
            'driver_outcome' => ['nullable', 'required_without:order_status', Rule::in(collect(RunsheetWorkflowService::driverOutcomeOptions())->pluck('value')->all())],
            'order_status' => ['nullable', 'required_without:driver_outcome', Rule::in(collect(RunsheetWorkflowService::outcomeOptions())->pluck('value')->all())],
            'sub_status' => ['nullable', 'string', 'max:255'],
            'rescheduled_date' => ['nullable', 'date', 'after_or_equal:today', 'before_or_equal:' . now()->addWeek()->toDateString()],
        ]);

        if (!empty($validated['driver_outcome'])) {
            $payload = RunsheetWorkflowService::driverOutcomePayload((string) $validated['driver_outcome']);
            if ($validated['driver_outcome'] === 'postponed_dated' && !empty($validated['rescheduled_date'])) {
                $payload['sub_status'] = 'reporté daté - ' . \Carbon\Carbon::parse($validated['rescheduled_date'])->format('d/m/Y');
            }
            $validated = $payload;
        } elseif (in_array(($validated['order_status'] ?? null), ['A verifier', 'À verifier', 'Ã€ verifier'], true)) {
            $validated['order_status'] = $this->verificationStatus();
        }

        try {
            $this->runsheets->updateOrderOutcome($runsheet, $order, $validated);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Resultat terrain enregistre avec succes.');
    }

    public function routeMap(Request $request): View
    {
        /** @var User $driver */
        $driver = $request->user();

        return view('driver.route-map', $this->portal->routeMapData($driver));
    }

    public function recordOrderContact(Request $request, Runsheet $runsheet, Order $order): JsonResponse
    {
        /** @var User $driver */
        $driver = $request->user();

        abort_unless($this->portal->driverOwnsRunsheet($driver, $runsheet), 403);
        abort_unless($runsheet->orders()->whereKey($order->id)->exists(), 403);

        $validated = $request->validate([
            'channel' => ['required', Rule::in(['phone', 'whatsapp'])],
        ]);

        try {
            $this->runsheets->recordClientContact($runsheet, $order, $driver, (string) $validated['channel']);
        } catch (RuntimeException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json(['ok' => true]);
    }

    private function verificationStatus(): string
    {
        return 'À vérifier';
    }
}
