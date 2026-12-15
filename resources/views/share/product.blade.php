<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $pageUrl }}">

    <meta property="og:site_name" content="Kidspare">
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $pageUrl }}">
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:alt" content="{{ $data['name'] }}">
    @if ($data['price'] > 0)
    <meta property="product:price:amount" content="{{ number_format($data['price'], 2, '.', '') }}">
    <meta property="product:price:currency" content="BDT">
    <meta property="product:availability" content="{{ $data['in_stock'] ? 'in stock' : 'out of stock' }}">
    @endif

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $image }}">

    {{-- Crawlers read the tags above; people who end up here go straight to the product page. --}}
    <meta http-equiv="refresh" content="0; url={{ $pageUrl }}">
    <script>location.replace(@json($pageUrl));</script>
</head>
<body style="font-family: system-ui, sans-serif; text-align: center; padding: 2rem;">
    <img src="{{ $image }}" alt="{{ $data['name'] }}" style="max-width: 320px; width: 100%; border-radius: 12px;">
    <h1 style="font-size: 1.25rem;">{{ $data['name'] }}</h1>
    @if ($priceText)<p>{{ $priceText }}</p>@endif
    <p><a href="{{ $pageUrl }}">View on Kidspare</a></p>
</body>
</html>
