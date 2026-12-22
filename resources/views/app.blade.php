<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B0D10">
    <link rel="icon" type="image/svg+xml" href="{{ !empty($page['props']['settings']['favicon_id']) ? route('media.show', $page['props']['settings']['favicon_id']) : '/favicon.svg' }}">
    @vite('resources/js/app.js')
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
