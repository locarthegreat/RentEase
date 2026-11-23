<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Service temporarily unavailable | Nadine Apartment Rentals</title>
    @vite('resources/css/error.css')
</head>

<body>
    <main class="error-card"><span class="error-icon"><i class="bi bi-database-exclamation" aria-hidden="true"></i></span>
        <div class="error-kicker">Temporary database issue</div>
        <h1>We couldn’t complete that request.</h1>
        <p>Please try again in a moment. If the issue continues, contact Nadine Apartment Rentals support.</p><a
            class="error-link" href="{{ url()->previous() }}">Go back</a>
    </main>
</body>

</html>
