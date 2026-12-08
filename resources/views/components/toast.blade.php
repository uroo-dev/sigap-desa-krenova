@php
    $initialAlerts = [];
    foreach (['success', 'error', 'warning', 'info'] as $type) {
        if (session()->has($type)) {
            $initialAlerts[] = [
                'type' => $type,
                'message' => (string) session($type),
            ];
        }
    }

    $errorMessages = (isset($errors) && $errors->any()) ? $errors->all() : [];
@endphp

@if ($initialAlerts !== [] || $errorMessages !== [])
    <div
        id="sigap-flash-alerts"
        class="hidden"
        aria-hidden="true"
        data-alerts="{{ json_encode($initialAlerts, JSON_UNESCAPED_UNICODE) }}"
        data-errors="{{ json_encode($errorMessages, JSON_UNESCAPED_UNICODE) }}"
        x-data
        x-init="$nextTick(() => window.SigapAlert?.consumeFlash())"
    ></div>
@endif
