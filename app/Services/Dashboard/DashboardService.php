<?php

namespace App\Services\Dashboard;

use App\Models\Integration;
use App\Models\IntegrationOperation;
use App\Models\Order;
use App\Models\PaymentOperation;
use App\Models\ReturnOperation;
use App\Models\Runsheet;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function data(): array
    {
        return $this->buildData();
    }

    public function dataForShipper(User $shipper): array
    {
        return $this->buildData((int) $shipper->id);
    }

    private function buildData(?int $shipperId = null): array
    {
        $today = today();
        $orders = Order::query();

        if ($shipperId !== null) {
            $orders->where('shipper_id', $shipperId);
        }

        $summary = [
            'totalOrders' => (clone $orders)->count(),
            'inDelivery' => (clone $orders)->where('order_status', 'En livraison')->count(),
            'inDeliveryTotal' => (clone $orders)->where('order_status', 'En livraison')->sum('total'),
            'receivedDepot' => (clone $orders)->where('order_status', 'Au dépôt')->count(),
            'receivedDepotTotal' => (clone $orders)->where('order_status', 'Au dépôt')->sum('total'),
            'receivedShipper' => (clone $orders)->where('order_status', 'En attente')->count(),
            'receivedShipperTotal' => (clone $orders)->where('order_status', 'En attente')->sum('total'),
            'deliveredPaid' => (clone $orders)->where('order_status', 'Livré')->where('payment_status', 'Payé')->count(),
            'deliveredPaidTotal' => (clone $orders)->where('order_status', 'Livré')->where('payment_status', 'Payé')->sum('total'),
            'toVerify' => (clone $orders)->where('order_status', 'À vérifier')->count(),
            'toVerifyTotal' => (clone $orders)->where('order_status', 'À vérifier')->sum('total'),
            'returns' => (clone $orders)->whereIn('order_status', ['Retour dépôt', 'Retour final', 'Retour reçu'])->count(),
            'returnsTotal' => (clone $orders)->whereIn('order_status', ['Retour dépôt', 'Retour final', 'Retour reçu'])->sum('total'),
            'createdToday' => (clone $orders)->whereDate('created_at', $today)->count(),
            'createdTodayTotal' => (clone $orders)->whereDate('created_at', $today)->sum('total'),
            'pending' => (clone $orders)->where('order_status', 'En attente')->count(),
            'pendingTotal' => (clone $orders)->where('order_status', 'En attente')->sum('total'),
            'deliveredToday' => (clone $orders)->where('order_status', 'Livré')->whereDate('updated_at', $today)->count(),
            'deliveredTodayTotal' => (clone $orders)->where('order_status', 'Livré')->whereDate('updated_at', $today)->sum('total'),
        ];

        $statusLabels = [
            'En attente',
            'Au dépôt',
            'En livraison',
            'À vérifier',
            'Livré',
            'Retour',
            'Retour dépôt',
            'Retour final',
            'Retour reçu',
            'Inter-dépôt',
            'Inter-retour',
            'Annulé',
        ];

        $statusCounts = (clone $orders)
            ->select('order_status', DB::raw('COUNT(*) as total'))
            ->whereIn('order_status', $statusLabels)
            ->groupBy('order_status')
            ->pluck('total', 'order_status');

        $statuses = collect($statusLabels)
            ->mapWithKeys(fn ($status) => [$status => (int) ($statusCounts[$status] ?? 0)])
            ->toArray();

        $days = collect(range(6, 0))->map(fn ($i) => now()->subDays($i)->startOfDay());

        $createdByDay = (clone $orders)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->whereDate('created_at', '>=', $days->first())
            ->groupBy('day')
            ->pluck('total', 'day');

        $deliveredByDay = (clone $orders)
            ->selectRaw('DATE(updated_at) as day, COUNT(*) as total')
            ->where('order_status', 'Livré')
            ->whereDate('updated_at', '>=', $days->first())
            ->groupBy('day')
            ->pluck('total', 'day');

        $deliveryChart = [
            'labels' => $days->map(fn ($day) => $day->locale('fr')->isoFormat('ddd'))->values(),
            'created' => $days->map(fn ($day) => (int) ($createdByDay[$day->toDateString()] ?? 0))->values(),
            'delivered' => $days->map(fn ($day) => (int) ($deliveredByDay[$day->toDateString()] ?? 0))->values(),
        ];

        $cityStats = (clone $orders)
            ->selectRaw('city, COUNT(*) as total')
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->groupBy('city')
            ->orderByDesc('total')
            ->limit(5)
            ->pluck('total', 'city');

        $returnStats = [
            'Livré' => $statuses['Livré'] ?? 0,
            'Retour dépôt' => $statuses['Retour dépôt'] ?? 0,
            'Retour final' => $statuses['Retour final'] ?? 0,
            'Retour reçu' => $statuses['Retour reçu'] ?? 0,
        ];

        $governorateStats = (clone $orders)
            ->selectRaw('city as governorate, COUNT(*) as created_total')
            ->selectRaw("SUM(CASE WHEN order_status = 'Livré' THEN 1 ELSE 0 END) as delivered_total")
            ->selectRaw("SUM(CASE WHEN order_status IN ('Retour dépôt','Retour final','Retour reçu') THEN 1 ELSE 0 END) as return_total")
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->groupBy('city')
            ->orderByDesc('created_total')
            ->limit(8)
            ->get()
            ->map(function ($row) {
                $delivered = (int) $row->delivered_total;
                $returns = (int) $row->return_total;
                $row->return_rate = $delivered > 0 ? round(($returns / $delivered) * 100, 2) : 0;

                return $row;
            });

        $operationsSummary = [
            'open_runsheets' => Runsheet::query()->where('status', 'open')->count(),
            'open_returns' => ReturnOperation::query()
                ->when($shipperId !== null, fn ($query) => $query->where('shipper_id', $shipperId))
                ->where('status', 'open')
                ->count(),
            'received_returns_today' => ReturnOperation::query()
                ->when($shipperId !== null, fn ($query) => $query->where('shipper_id', $shipperId))
                ->whereDate('received_at', $today)
                ->count(),
            'open_payments' => PaymentOperation::query()
                ->when($shipperId !== null, fn ($query) => $query->where('shipper_id', $shipperId))
                ->where('status', 'open')
                ->count(),
            'closed_payments_today' => PaymentOperation::query()
                ->when($shipperId !== null, fn ($query) => $query->where('shipper_id', $shipperId))
                ->whereDate('closed_at', $today)
                ->count(),
            'open_integrations' => IntegrationOperation::query()->where('status', 'open')->count(),
            'closed_integrations_today' => IntegrationOperation::query()->whereDate('closed_at', $today)->count(),
        ];

        $integrationSummary = [
            'active_integrations' => Integration::query()->where('status', 'active')->count(),
            'integrated_orders' => (clone $orders)->whereNotNull('integration_id')->count(),
            'integrated_paid' => (clone $orders)->whereNotNull('integration_id')->where('payment_status', 'Payé')->count(),
            'integrated_returns' => (clone $orders)
                ->whereNotNull('integration_id')
                ->whereIn('order_status', ['Retour dépôt', 'Retour final', 'Retour reçu', 'Inter-retour', 'Retour'])
                ->count(),
        ];

        $topShippers = Order::query()
            ->join('users', 'orders.shipper_id', '=', 'users.id')
            ->selectRaw('users.name as shipper_name, COUNT(*) as total_orders, COALESCE(SUM(orders.total), 0) as total_amount')
            ->selectRaw("SUM(CASE WHEN orders.order_status = 'Livré' THEN 1 ELSE 0 END) as delivered_total")
            ->whereNotNull('orders.shipper_id')
            ->when($shipperId !== null, fn ($query) => $query->where('orders.shipper_id', $shipperId))
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_orders')
            ->limit(5)
            ->get();

        return compact(
            'summary',
            'statuses',
            'deliveryChart',
            'cityStats',
            'returnStats',
            'governorateStats',
            'operationsSummary',
            'integrationSummary',
            'topShippers'
        );
    }
}
