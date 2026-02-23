<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quotes Package UI</title>

  @if(app()->environment('local') && file_exists(public_path('hot')))
    {{-- Vite dev server mode --}}
    @vite(['resources/js/main.ts'], 'http://localhost:5173')
  @else
    {{-- Production mode --}}
    <link rel="stylesheet" href="{{ asset('vendor/quotes/quotes-package.css') }}">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    {{-- Add defer attribute to wait for DOM --}}
    <script src="{{ asset('vendor/quotes/quotes-package.umd.cjs') }}" defer></script>
  @endif

  <style>
    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      background: #f5f5f5;
    }

    #app {
      min-height: 100vh;
    }
  </style>
</head>

<body>
  <div id="app">
    <div style="text-align: center; padding: 2rem;">
      Loading...
    </div>
  </div>
</body>

</html>