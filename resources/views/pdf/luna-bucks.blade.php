@php
    // Dan's 1280 x 640 artwork drawn at 720 x 360 pt (0.5625 pt per pixel).
    $art = 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents(public_path('images/luna-bucks.jpg')));
    $serial = $order->lunaSerialLabel() ?? 'LS-000000';
    $date = ($order->paid_at ?? now())->timezone('America/New_York')->format('F j, Y');
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: DejaVu Serif, serif; }
        .art { position: absolute; top: 0; left: 0; width: 720pt; height: 360pt; }
        /* Covers the printed sample serial with this scrip's own number. */
        .serial { position: absolute; left: 35pt; top: 299pt; width: 231pt; height: 40pt; background: #0c1a45; border: 1.5pt solid #e8b84a; border-radius: 6pt; }
        .serial div { padding-top: 10pt; color: #f6d675; font-size: 15pt; font-weight: bold; text-align: center; letter-spacing: 0.5pt; }
        /* Written on the "Society validation / date" line. */
        .validated { position: absolute; left: 470pt; top: 313pt; width: 200pt; text-align: center; color: #1c2a5c; font-size: 10.5pt; font-style: italic; font-weight: bold; }
    </style>
</head>
<body>
    <img class="art" src="{{ $art }}" alt="">
    <div class="serial"><div>SERIAL NO. {{ $serial }}</div></div>
    <div class="validated">{{ $date }}</div>
</body>
</html>
