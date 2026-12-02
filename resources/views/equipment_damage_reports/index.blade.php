<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.75), rgba(0, 0, 0, 0.75)),
                        url('{{ asset('images/bg.webp') }}') no-repeat center center fixed;
            background-size: cover;
        }

        .sidebar {
    background-color: #2d3748; /* Matching the navbar color */
    color: white;
    padding: 40px 20px 20px 20px; /* Increased top padding to make the sidebar taller from the top */
    height: auto; /* Adjust height of sidebar based on content */
    width: 250px;
    margin-top: auto; /* Increased margin to create more space between navbar and sidebar */
}


        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 12px;
            font-weight: bold;
            display: block;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .sidebar a:hover {
            background-color: #3182ce; /* Hover effect with Tailwind Blue */
            color: white;
        }

        .content {
            padding: 20px;
            margin-left: 270px; /* Adjust to leave space for the sidebar */
        }

        .navbar {
            background-color: #2d3748; /* Same color as sidebar */
        }

    </style>

    <!-- Navbar -->
    <nav class="navbar p-4 shadow-md">
        <div class="container mx-auto flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-10">
                <div class="text-white text-2xl font-semibold">Connexplore System - Admin Dashboard</div>
            </div>
            <div class="flex items-center space-x-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-light">Logout</button>
                </form>
            </div>
        </div>
    </nav>
<br>
<body>
    <div class="container">
        <h1 class="text-3xl font-bold mb-4 text-white">All Damage Reports</h1>


        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <table class="table table-bordered w-full">
            <thead class="bg-gray-200">
                <tr>
                      <th>Report ID</th>
                            <th>Booking Ref</th>
                            <th>Date/Time</th>
                            <th>Set</th>
                            <th>Equipment</th>
                            <th>Reported By</th>
                            <th>Status</th>
                            <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reports as $report)
                <tr>
                    <td class="px-4 py-2">{{ $report->cb_number }}</td>
                    <td class="px-4 py-2">{{ $report->incident_date }}</td>
                    <td class="px-4 py-2">{{ $report->incident_time }}</td>
                    <td class="px-4 py-2">{{ $report->reported_on }}</td>
                    <td class="px-4 py-2">{{ $report->location }}</td>
                    <td class="px-4 py-2">{{ $report->sport_name }}</td>
                    <td class="px-4 py-2">{{ $report->equipment->name ?? 'N/A' }}</td>
                    <td class="px-4 py-2">{{ $report->damage_details }}</td>
                    <td class="px-4 py-2">
                        @if($report->images)
                            <img src="{{ asset('storage/' . $report->images) }}" alt="Damage" width="100" class="rounded shadow">
                        @endif
                    </td>
                    <td class="px-4 py-2">
                        <!-- Form to update status -->
                        <form method="POST" action="{{ route('damage-reports.update-status', $report->id) }}">
                            @csrf
                            @method('PUT')

                            <select name="status" class="border rounded px-2 py-1" onchange="this.form.submit()">
                                <option value="">Select</option>
                                <option value="Actions taken" {{ $report->status === 'Actions taken' ? 'selected' : '' }}>Actions taken</option>
                                <option value="Under investigation" {{ $report->status === 'Under investigation' ? 'selected' : '' }}>Under investigation</option>
                                <option value="Incident reported" {{ $report->status === 'Incident reported' ? 'selected' : '' }}>Incident reported</option>
                            </select>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4 flex justify-center">
            <a href="{{ route('admin') }}" class="btn btn-primary">Back to Admin Dashboard</a>
        </div>
    </div>


</body>
<br><br><br><br><br><br>
@include('partials.footer')
</html>