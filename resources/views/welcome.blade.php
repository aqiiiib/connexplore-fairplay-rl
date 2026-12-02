<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Connexplore</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #ffffff;
            background: linear-gradient(rgba(0, 0, 0, 0.75), rgba(0, 0, 0, 0.75)),
                        url('{{ asset('images/bg.webp') }}') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            display: flex;
            justify-content: flex-end;
            padding: 20px;
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
        }

        nav {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        nav a {
            padding: 10px 20px;
            border: 2px solid #3182ce;
            color: #3182ce;
            text-decoration: none;
            border-radius: 6px;
            background-color: transparent;
            transition: all 0.3s ease;
        }

        nav a:hover {
            background-color: #3182ce;
            color: #ffffff;
        }

        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 20px;
        }

        main h1 {
            font-size: 3rem;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.7);
        }

        main p {
            font-size: 1.25rem;
            margin-bottom: 20px;
        }

        main img {
            width: 160px;
            max-width: 80%;
            height: auto;
            margin-top: 20px;
        }

        @media (max-width: 768px) {
            header {
                justify-content: center;
            }

            main h1 {
                font-size: 2.2rem;
            }

            main p {
                font-size: 1rem;
            }

            nav {
                justify-content: center;
            }
        }
    </style>
</head>
<body>

    <header>
        @if (Route::has('login'))
        <nav>
            @auth
                <a href="{{ url('/dashboard') }}">Dashboard</a>
            @else
                <a href="{{ route('login') }}">Log in</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}">Register</a>
                @endif
            @endauth
        </nav>
        @endif
    </header>

    <main>
        <div>
            <h1>Welcome to ConneXplore</h1>
            <p>Recreational Activities Booking System</p>
            <img src="{{ asset('images/logo.png') }}" alt="ConneXplore Logo">
        </div>
    </main>

</body>
</html>
