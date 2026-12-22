<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>POS barcode — Order #{{ $order->id }}</title>
    <style>
        @page { margin: 0; size: 80mm auto; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Lucida Console', 'Courier New', monospace;
            font-size: 11px;
            width: 70mm;
            padding: 3mm 4mm;
            color: #000;
            background: #fff;
            font-weight: bold;
        }
        .c { text-align: center; }
        .store { font-size: 13px; letter-spacing: 0.5px; }
        .sub { font-size: 11px; margin-top: 1mm; }
        hr { border: none; border-top: 2px solid #000; margin: 2mm 0; }
        .qr { width: 42mm; height: 42mm; display: block; margin: 2mm auto 1mm; }
        .code {
            font-size: 8px;
            text-align: center;
            letter-spacing: 0.3px;
            margin-top: 1mm;
            word-break: break-all;
        }
        .missing { font-size: 9px; text-align: center; margin-top: 2mm; }
        .np { text-align: center; margin-top: 3mm; }
        @media print { .np { display: none; } }
    </style>
</head>
<body>
    <div class="c store">M-DELIGHT SINGER STORES</div>
    <div class="c sub">POS SALE · ORDER #{{ $order->id }}</div>
    <div class="c sub">Scan this code once to add every line at the receipt prices.</div>
    <hr>

    @if($batch)
        @if(!empty($qrBase64))
            <img class="qr" src="data:image/png;base64,{{ $qrBase64 }}" alt="POS sale QR">
        @endif
        <div class="code">{{ $batch }}</div>
    @else
        <p class="missing">Nothing on this order can be scanned.</p>
    @endif

    @if($missing > 0)
        <p class="missing">{{ $missing }} item(s) have no POS id and are not in this code.</p>
    @endif

    <div class="np">
        <button onclick="window.print()" style="padding:6px 16px; font-size:12px; font-weight:700; cursor:pointer; background:#d97706; color:#fff; border:none; border-radius:4px;">PRINT BARCODE</button>
    </div>

    <script>
        window.onload = function () { setTimeout(function () { window.print(); }, 300); };
    </script>
</body>
</html>
