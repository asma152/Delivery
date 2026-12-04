@php($except = $except ?? [])

@unless(in_array('name', $except, true))
    <input type="hidden" name="name" value="{{ $integration->name }}">
@endunless

@unless(in_array('short_name', $except, true))
    <input type="hidden" name="short_name" value="{{ $integration->short_name }}">
@endunless

@unless(in_array('type', $except, true))
    <input type="hidden" name="type" value="{{ $integration->type }}">
@endunless

@unless(in_array('is_active', $except, true))
    <input type="hidden" name="is_active" value="{{ ($integration->status ?? 'active') === 'active' ? 1 : 0 }}">
@endunless

@unless(in_array('requires_barcode', $except, true))
    <input type="hidden" name="requires_barcode" value="{{ $integration->requires_barcode ? 1 : 0 }}">
@endunless

@unless(in_array('depot_ids', $except, true))
    @foreach($integration->depots as $depot)
        <input type="hidden" name="depot_ids[]" value="{{ $depot->id }}">
    @endforeach
@endunless

@unless(in_array('trigger_cities', $except, true))
    @foreach($integration->trigger_cities ?? [] as $city)
        <input type="hidden" name="trigger_cities[]" value="{{ $city }}">
    @endforeach
@endunless

@unless(in_array('send_allowed_statuses', $except, true))
    @foreach($integration->send_allowed_statuses ?? [] as $status)
        <input type="hidden" name="send_allowed_statuses[]" value="{{ $status }}">
    @endforeach
@endunless

@unless(in_array('send_allowed_payment_statuses', $except, true))
    @foreach($integration->send_allowed_payment_statuses ?? [] as $paymentStatus)
        <input type="hidden" name="send_allowed_payment_statuses[]" value="{{ $paymentStatus }}">
    @endforeach
@endunless

@unless(in_array('receive_allowed_statuses', $except, true))
    @foreach($integration->receive_allowed_statuses ?? [] as $status)
        <input type="hidden" name="receive_allowed_statuses[]" value="{{ $status }}">
    @endforeach
@endunless

@unless(in_array('payment_allowed_statuses', $except, true))
    @foreach($integration->payment_allowed_statuses ?? [] as $paymentStatus)
        <input type="hidden" name="payment_allowed_statuses[]" value="{{ $paymentStatus }}">
    @endforeach
@endunless
