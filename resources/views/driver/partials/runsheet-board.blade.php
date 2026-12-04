@php
    $orders = $runsheet?->orders ?? collect();
    $total = $orders->count();
    $delivered = (int) ($summary['delivered_orders'] ?? 0);
    $remaining = (int) ($summary['remaining_orders'] ?? 0);
    $failed = (int) ($summary['failed_orders'] ?? 0);
    $success = (float) ($summary['success_rate'] ?? 0);
    $pageMode = $pageMode ?? 'current';
@endphp

<div class="driver-portal" style="display: grid; gap: 24px;">
    @if(session('success'))
        <div class="alert alert-success" style="margin:0;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-error" style="margin:0;">{{ session('error') }}</div>
    @endif

    @if($runsheet)
        {{-- Hero section for Runsheet --}}
        <section class="panel-card driver-runsheet-hero" style="background: linear-gradient(135deg, var(--p2) 0%, var(--p) 100%); color: #fff; padding: 26px !important;">
            <div style="display: flex; justify-content: space-between; align-items: center; width: 100%; flex-wrap: wrap; gap: 24px;">
                <div style="flex: 1; min-width: 280px; display: grid; gap: 8px;">
                    <span class="driver-kicker" style="color: var(--o); font-size: 11px;"><i class="ti ti-route"></i> {{ $runsheet->status === 'open' ? 'Runsheet en cours' : 'Runsheet clôturée' }}</span>
                    <h2 style="font-size: 26px; font-weight: 950; margin: 4px 0; color: #fff; letter-spacing: -0.03em;">Runsheet #{{ $runsheet->id }}</h2>
                    
                    <div class="driver-runsheet-meta" style="display: flex; gap: 16px; flex-wrap: wrap; font-size: 12.5px; color: rgba(255,255,255,0.85); margin-top: 4px;">
                        <span><i class="ti ti-calendar-event" style="margin-right: 4px;"></i> {{ optional($runsheet->opened_at)->format('d/m/Y H:i') ?: '-' }}</span>
                        <span><i class="ti ti-building-warehouse" style="margin-right: 4px;"></i> {{ $summary['display_depot'] ?? $runsheet->display_depot ?? 'IZO-1' }}</span>
                        <span><i class="ti ti-cash" style="margin-right: 4px;"></i> <b>{{ number_format((float) ($summary['orders_total_amount'] ?? 0), 2, ',', ' ') }} DT</b></span>
                    </div>

                    <div class="driver-mini-stats" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 18px;">
                        <div class="driver-mini-stat" style="background: rgba(255, 255, 255, 0.08) !important; border: 1px solid rgba(255, 255, 255, 0.12) !important; padding: 12px 8px; border-radius: 14px; text-align: center; transition: all 0.2s ease;">
                            <span style="display: block; font-size: 9px; font-weight: 800; color: rgba(255,255,255,0.7); text-transform: uppercase; letter-spacing: 0.04em;">Colis</span>
                            <strong style="display: block; font-size: 18px; margin-top: 4px; color: #fff; font-weight: 900;">{{ $total }}</strong>
                        </div>
                        <div class="driver-mini-stat" style="background: rgba(255, 255, 255, 0.08) !important; border: 1px solid rgba(255, 255, 255, 0.12) !important; padding: 12px 8px; border-radius: 14px; text-align: center; transition: all 0.2s ease;">
                            <span style="display: block; font-size: 9px; font-weight: 800; color: rgba(255,255,255,0.7); text-transform: uppercase; letter-spacing: 0.04em;">Livrés</span>
                            <strong style="display: block; font-size: 18px; margin-top: 4px; color: #fff; font-weight: 900;">{{ $delivered }}</strong>
                        </div>
                        <div class="driver-mini-stat" style="background: rgba(255, 255, 255, 0.08) !important; border: 1px solid rgba(255, 255, 255, 0.12) !important; padding: 12px 8px; border-radius: 14px; text-align: center; transition: all 0.2s ease;">
                            <span style="display: block; font-size: 9px; font-weight: 800; color: rgba(255,255,255,0.7); text-transform: uppercase; letter-spacing: 0.04em;">Attente</span>
                            <strong style="display: block; font-size: 18px; margin-top: 4px; color: #fff; font-weight: 900;">{{ $remaining }}</strong>
                        </div>
                        <div class="driver-mini-stat" style="background: rgba(255, 255, 255, 0.08) !important; border: 1px solid rgba(255, 255, 255, 0.12) !important; padding: 12px 8px; border-radius: 14px; text-align: center; transition: all 0.2s ease;">
                            <span style="display: block; font-size: 9px; font-weight: 800; color: rgba(255,255,255,0.7); text-transform: uppercase; letter-spacing: 0.04em;">Retours</span>
                            <strong style="display: block; font-size: 18px; margin-top: 4px; color: #fff; font-weight: 900;">{{ $failed }}</strong>
                        </div>
                    </div>
                </div>

                {{-- Success rate circular chart --}}
                <div style="flex-shrink: 0; padding-right: 10px;">
                    <div class="driver-donut" style="--pct:{{ max(min($success,100),0) }}; position: relative; width: 110px; height: 110px; border-radius: 50%; background: conic-gradient(var(--g) 0deg var(--angle), rgba(255,255,255,0.15) var(--angle) 360deg); display: grid; place-items: center; box-shadow: inset 0 0 0 6px rgba(255,255,255,0.05);">
                        <div style="width: 88px; height: 88px; border-radius: 50%; background: var(--p) !important; display: grid; place-items: center; text-align: center; box-shadow: inset 0 2px 8px rgba(0,0,0,0.15);">
                            <div>
                                <strong style="display: block; font-size: 18px; font-weight: 950; color: #fff; line-height: 1.1;">{{ number_format($success,0) }}%</strong>
                                <span style="display: block; font-size: 8.5px; color: rgba(255,255,255,0.7); text-transform: uppercase; font-weight: 800; letter-spacing: 0.04em; margin-top: 2px;">Succès</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Order list section --}}
        <section class="panel-card">
            <div class="panel-head" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px;">
                <div>
                    <h3>Commandes de la runsheet</h3>
                    <p>Traitez les colis sur le terrain en direct.</p>
                </div>
                @if($runsheet->status === 'open' && $pageMode === 'current')
                    <form method="POST" action="{{ route('driver.runsheets.close', $runsheet) }}" onsubmit="return confirm('Êtes-vous sûr de vouloir clôturer cette runsheet ?')">
                        @csrf
                        <button class="izo-plate-btn izo-plate-btn--primary izo-plate-btn--sm" type="submit">
                            <i class="ti ti-check" style="font-size: 15px;"></i> Clôturer la Runsheet
                        </button>
                    </form>
                @endif
            </div>

            <div class="driver-pane-body" style="padding: 0;">
                @if($orders->isNotEmpty())
                    <div class="driver-order-grid" style="display: grid; gap: 14px;">
                        @foreach($orders as $order)
                            @php
                                $statusKey = mb_strtolower((string) $order->order_status);
                                $toneClass = str_contains($statusKey, 'liv') ? 'success' : (str_contains($statusKey, 'retour') ? 'failed' : 'delivery');
                            @endphp
                            <article class="driver-order-card" style="display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(290px, 0.75fr); gap: 20px; align-items: center; padding: 18px 20px; border-radius: 20px; border: 1px solid var(--line); background: #ffffff;">
                                <div>
                                    <div class="driver-order-title" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                                        <strong style="color: var(--ink); font-size: 14px; font-weight: 900; letter-spacing: -0.02em;">{{ $order->external_barcode ?? '#' . $order->id }}</strong>
                                        <span class="driver-pill {{ $toneClass }}">{{ $order->order_status ?? 'En cours' }}</span>
                                    </div>
                                    
                                    <div class="driver-order-info" style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap; margin-top: 10px; font-size: 12px; color: var(--muted); font-weight: 700;">
                                        <span><i class="ti ti-user" style="margin-right: 4px; color: var(--p);"></i>{{ $order->client_name ?? '-' }}</span>
                                        <span><i class="ti ti-phone" style="margin-right: 4px; color: var(--p);"></i>{{ $order->phone ?? '-' }}</span>
                                        <span><i class="ti ti-map-pin" style="margin-right: 4px; color: var(--p);"></i>{{ $order->city ?? '-' }}</span>
                                        <span><i class="ti ti-cash" style="margin-right: 4px; color: var(--g);"></i><b>{{ number_format((float) ($order->total ?? 0), 2, ',', ' ') }} DT</b></span>
                                    </div>

                                    @if($order->sub_status)
                                        <div style="margin-top: 8px; font-size: 11.5px; color: var(--muted); font-weight: 800;">
                                            <i class="ti ti-notebook" style="margin-right: 4px; color: var(--p);"></i>{{ $order->sub_status }}
                                        </div>
                                    @endif
                                </div>

                                <div>
                                    @if($runsheet->status === 'open' && $pageMode === 'current')
                                        <form method="POST" action="{{ route('driver.runsheets.orders.status.update', [$runsheet, $order]) }}" style="display: flex; flex-direction: column; gap: 6px; width: 100%;">
                                            @csrf
                                            <div style="display: flex; gap: 8px; align-items: center; width: 100%;">
                                                <select name="driver_outcome" id="outcome_{{ $order->id }}" class="driver-status-select" required
                                                    onchange="toggleDateField(this, {{ $order->id }})"
                                                    style="flex: 1.15; min-height: 38px; border-radius: 12px; font-size: 12px; border: 1px solid #dbe4ef; padding: 0 10px; font-weight: 800; background: #fff;">
                                                    <option value="" @selected(empty($order->driver_outcome_value)) disabled>Choisir resultat</option>
                                                    @foreach($outcomeOptions as $option)
                                                        <option value="{{ $option['value'] }}" @selected(($order->driver_outcome_value ?? '') === $option['value'])>{{ $option['label'] }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="izo-plate-btn izo-plate-btn--primary izo-plate-btn--sm" style="min-height: 38px; min-width: 38px; padding: 0; display: inline-grid; place-items: center; border-radius: 12px;" title="Enregistrer"><i class="ti ti-device-floppy" style="font-size: 18px;"></i></button>
                                            </div>
                                            <div id="date_field_{{ $order->id }}" style="display:{{ ($order->driver_outcome_value ?? '') === 'postponed_dated' ? 'block' : 'none' }}">
                                                <input type="date" name="rescheduled_date"
                                                    id="date_input_{{ $order->id }}"
                                                    min="{{ now()->toDateString() }}"
                                                    max="{{ now()->addWeek()->toDateString() }}"
                                                    style="width:100%; height:36px; border:1.5px solid #a78bfa; border-radius:10px; padding:0 10px; font-size:13px; font-weight:700; color:#1e293b; background:#faf8ff;"
                                                    title="Date de report (max 7 jours)">
                                            </div>
                                        </form>
                                    @else
                                        <div style="text-align: right; font-weight: 950; font-size: 15px; color: var(--p);">
                                            {{ number_format((float) ($order->total ?? 0), 2, ',', ' ') }} DT
                                        </div>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="driver-empty-state" style="border: 1px dashed #cbd5e1; padding: 40px; text-align: center; border-radius: 18px; color: var(--muted); font-size: 12.5px; font-weight: 800; background: #f8fafc; box-shadow: inset 0 2px 6px rgba(0,0,0,0.02);">
                        Aucune commande dans cette runsheet.
                    </div>
                @endif
            </div>
        </section>
    @else
        <div class="driver-empty-state" style="border: 1px dashed #cbd5e1; padding: 60px 40px; text-align: center; border-radius: 24px; color: var(--muted); font-size: 13.5px; font-weight: 800; background: #fff; box-shadow: var(--shadow-premium);">
            Aucune runsheet active pour le moment.
        </div>
    @endif
</div>

<script>
function toggleDateField(select, orderId) {
    const dateField = document.getElementById('date_field_' + orderId);
    const dateInput = document.getElementById('date_input_' + orderId);
    if (!dateField || !dateInput) return;
    const show = select.value === 'postponed_dated';
    dateField.style.display = show ? 'block' : 'none';
    dateInput.required = show;
    if (!show) dateInput.value = '';
}
</script>
