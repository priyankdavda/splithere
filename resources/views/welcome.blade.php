<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'SplitHere') }}</title>
    @vite(['resources/js/app.js'])
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="/">{{ config('app.name', 'SplitHere') }}</a>
    </div>
</nav>
<main class="container py-4">
    <div class="p-5 mb-4 bg-light rounded-3">
        <h1 class="display-5 fw-bold">Welcome to {{ config('app.name') }}</h1>
        <p class="fs-5">Laravel {{ app()->version() }} + Bootstrap 5 setup complete.</p>
        <p class="text-muted mb-0">PHP {{ PHP_VERSION }}</p>
    </div>
</main>
</body>
</html>
