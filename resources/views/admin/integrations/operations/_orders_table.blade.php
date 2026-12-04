<div class="integration-orders-block">
    <div class="integration-orders-head">
        <div>
            <h2>{{ $title }}</h2>
            <p>{{ $subtitle }}</p>
        </div>
        <span class="integration-chip soft">{{ $orders->count() }} commande(s)</span>
    </div>

    <div class="integration-orders-list">
        @forelse($orders as $order)
            @php
                $isDelivered = $order->order_status === 'Livré';
                $isReturn = str_contains($order->order_status ?? '', 'Retour');
                $hasTracking = (bool) $order->tracking_enabled && filled($order->integration_barcode);
                $isPaid = $order->payment_status === 'Payé';
                $partnerPaymentConfirmed = filled($order->integration_payment_confirmed_at)
                    || in_array($order->integration_status, ['payment_confirmed', 'paid'], true);
            @endphp

            <article class="integration-order-row">
                <div class="integration-order-id">
                    <strong>#{{ $order->id }}</strong>
                    <span>
                        {{ optional($order->pivot?->scanned_at)->format('d/m/Y H:i') ?: optional($order->updated_at)->format('d/m/Y H:i') }}
                    </span>
                </div>

                <div class="integration-order-client">
                    <strong>{{ $order->client_name ?: '-' }}</strong>
                    <span>{{ $order->phone ?: '-' }}</span>
                    <small>
                        {{ $order->city ?: '-' }}
                        @if($order->address)
                            · {{ $order->address }}
                        @endif
                    </small>
                </div>

                <div class="integration-order-stack">
                    <div class="integration-status-line">
                        <span class="integration-chip {{ $isDelivered ? 'ok' : ($isReturn ? 'warn' : 'soft') }}">
                            @if($isDelivered)
                                <i class="ti ti-check"></i>
                            @elseif($isReturn)
                                <i class="ti ti-refresh"></i>
                            @else
                                <i class="ti ti-clock"></i>
                            @endif
                            {{ $order->order_status ?: '-' }}
                        </span>

                        @if($hasTracking)
                            <span class="tracking-dot" title="Tracking partenaire actif">
                                <i class="ti ti-target-arrow"></i>
                            </span>
                        @endif
                    </div>

                    <span>{{ $order->sub_status ?: 'Sous-statut: -' }}</span>

                    @if($order->integration_status)
                        <small>Intégration: {{ strtoupper($order->integration_status) }}</small>
                    @endif
                </div>

                <div class="integration-order-stack">
                    <span class="integration-chip {{ $type === 'payment' ? ($partnerPaymentConfirmed ? 'ok' : 'warn') : ($isPaid ? 'ok' : 'warn') }}">
                        @if($type === 'payment' && $partnerPaymentConfirmed)
                            <i class="ti ti-circle-check"></i>
                            Paiement partenaire confirmé
                        @elseif($type === 'payment')
                            <i class="ti ti-clock"></i>
                            En attente partenaire
                        @elseif($isPaid)
                            <i class="ti ti-circle-check"></i>
                            Payé
                        @else
                            <i class="ti ti-clock"></i>
                            {{ $order->payment_status ?: 'En attente' }}
                        @endif
                    </span>

                    @if($type === 'payment')
                        <small class="payment-waiting-partner">
                            Client: {{ $order->payment_status ?: '-' }}
                        </small>
                    @elseif(!$isPaid && $hasTracking)
                        <small class="payment-waiting-partner">
                            En attente paiement partenaire
                        </small>
                    @endif

                    <span>{{ number_format((float) $order->total, 2) }} DT</span>
                </div>

                <div class="integration-order-details">
                    <strong>{{ $order->content ?: 'Contenu non renseigné' }}</strong>

                    <span>
                        Tracking:
                        <b>{{ $order->integration_barcode ?: '-' }}</b>
                    </span>

                    <span>
                        Ext:
                        {{ $order->external_barcode ?: '-' }}
                    </span>
                </div>

                @if(!empty($showRemove))
                    <form method="POST" action="{{ route('admin.integrations.operations.orders.remove', [$integration, $type, $operation, $order]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="integration-row-remove" title="Retirer">&times;</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="integration-empty compact">Aucune commande dans cette opération.</div>
        @endforelse
    </div>
</div>
