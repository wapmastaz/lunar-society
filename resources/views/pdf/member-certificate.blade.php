@php
    $img = fn (string $path, string $mime) => 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents(public_path($path)));
    $name = $order->list_name ?: $order->buyer_name ?: 'Friend of the Society';
    $signatory = config('lunar.certificate_signatory');
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: DejaVu Serif, serif; color: #1c1917; }
        .frame { position: absolute; top: 0; left: 0; width: 792pt; height: 612pt; }
        .content { position: absolute; top: 74pt; left: 90pt; right: 90pt; text-align: center; }
        .brand { font-family: DejaVu Sans, sans-serif; font-size: 11pt; letter-spacing: 4pt; text-transform: uppercase; color: #8a6a1c; }
        h1 { margin: 10pt 0 0; font-size: 34pt; font-weight: bold; letter-spacing: 2pt; color: #7a5a12; text-transform: uppercase; }
        .acknowledge { margin-top: 22pt; font-size: 14pt; font-style: italic; color: #57534e; }
        .name { margin: 10pt 0 4pt; font-size: 38pt; font-style: italic; font-weight: bold; color: #a8791a; }
        .rule { margin: 0 auto; width: 380pt; border-top: 1pt solid #b8860b; }
        .body { margin: 16pt 40pt 0; font-size: 13.5pt; line-height: 1.55; color: #292524; }
        .dated { margin-top: 16pt; font-size: 13pt; color: #292524; }
        .sign { position: absolute; left: 110pt; bottom: 96pt; width: 240pt; text-align: center; }
        .sign .script { font-size: 18pt; font-style: italic; color: #44403c; }
        .sign .line { margin-top: 2pt; border-top: 1pt solid #44403c; padding-top: 4pt; font-size: 11pt; font-weight: bold; }
        .sign .title { font-size: 10pt; color: #57534e; }
        .seal { position: absolute; right: 90pt; bottom: 66pt; width: 140pt; height: 140pt; }
        .fine { position: absolute; bottom: 56pt; left: 110pt; right: 230pt; font-family: DejaVu Sans, sans-serif; font-size: 6.5pt; color: #78716c; }
    </style>
</head>
<body>
    <img class="frame" src="{{ $img('images/certificate/frame.jpg', 'image/jpeg') }}" alt="">

    <div class="content">
        <div class="brand">{{ config('lunar.brand') }}</div>
        <h1>{{ $certificate['title'] }}</h1>

        <div class="acknowledge">The Lunar Society is happy to acknowledge</div>
        <div class="name">{{ $name }}</div>
        <div class="rule"></div>

        <div class="body">
            Has made a contribution to support our mission for Galactic Peace and to advocate for No Wars in Space.
            We gratefully appreciate this donation to support our cause.
        </div>

        <div class="dated">Dated: {{ ($order->paid_at ?? now())->format('F j, Y') }}</div>
    </div>

    <div class="sign">
        <div class="script">{{ $signatory['name'] }}</div>
        <div class="line">{{ $signatory['name'] }}</div>
        <div class="title">{{ $signatory['title'] }}</div>
    </div>

    <img class="seal" src="{{ $img('images/certificate/seal.png', 'image/png') }}" alt="">

    <div class="fine">{{ config('lunar.disclaimer') }}</div>
</body>
</html>
