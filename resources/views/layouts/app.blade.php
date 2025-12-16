<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Secure File Sharing System')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #ec4899;
            --dark-bg: #1f2937;
            --light-bg: #f9fafb;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }

        .sidebar {
            background-color: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            min-height: calc(100vh - 70px);
        }

        .sidebar .nav-link {
            color: #6b7280;
            border-left: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: var(--primary-color);
            border-left-color: var(--primary-color);
            background-color: #f3f4f6;
        }

        .main-content {
            padding: 2rem 1rem;
        }

        .card {
            border: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-radius: 0.5rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: #4338ca;
            border-color: #4338ca;
        }

        .alert {
            border: none;
            border-radius: 0.5rem;
        }

        .stats-card {
            border-left: 4px solid var(--primary-color);
            padding: 1.5rem;
            border-radius: 0.5rem;
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .stats-card .stats-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .stats-card .stats-label {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .table-hover tbody tr:hover {
            background-color: #f9fafb;
        }

        .badge {
            padding: 0.5rem 0.75rem;
            border-radius: 0.25rem;
           
            }

            /* Improved styling for expiry countdown badges to increase contrast and readability */
            .expiry-badge {
                min-width: 110px;
                display: inline-block;
                text-align: center;
                font-weight: 700;
                font-size: 0.95rem;
                padding: 0.45rem 0.6rem;
                border-radius: 0.5rem;
                box-shadow: 0 1px 2px rgba(0,0,0,0.08);
            }

            /* Ensure clear foreground/background contrast for different urgency states */
            .expiry-badge.bg-danger {
                background-color: #c82333 !important; /* slightly darker red */
                color: #ffffff !important;
            }

            .expiry-badge.bg-warning {
                background-color: #ffc107 !important; /* Bootstrap warning */
                color: #212529 !important; /* dark text for readability */
                border: 1px solid rgba(0,0,0,0.08);
            }

            .expiry-badge.bg-info {
                background-color: #0d6efd !important; /* blue */
                color: #ffffff !important;
            }

            /* Make 'Expired' state very clear */
            .expiry-badge.expired {
                background-color: #6c0f0f !important;
                color: #fff !important;
                box-shadow: none;
            }
        }

        .file-badge {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .expiry-badge {
            background-color: #fed7aa;
            color: #b45309;
        }
    </style>
    @yield('css')
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('home') }}">
                <i class="fas fa-lock"></i> SecureShare
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    @auth
                        <!-- Notification Bell -->
                        <li class="nav-item dropdown me-3">
                            <a class="nav-link position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-bell"></i>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" 
                                      id="notification-badge" 
                                      style="display: none;">
                                </span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown" style="min-width: 300px;">
                                <li><h6 class="dropdown-header">Notifications</h6></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-center" href="{{ route('notifications.index') }}">View All Notifications</a></li>
                            </ul>
                        </li>

                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle"></i> {{ Auth::user()->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('dashboard') }}">Dashboard</a></li>
                                <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profile Settings</a></li>
                                    @if(Auth::user()->isAdmin())
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">Admin Dashboard</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.download-logs') }}">Download Logs</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.audit-logs') }}">Audit Logs</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.users') }}">Users</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.analytics') }}">Analytics</a></li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="dropdown-item">Logout</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('register') }}">Register</a></li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid">
        <div class="row">
            @auth
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar d-none d-md-block">
                <nav class="nav flex-column p-3">
                    <a class="nav-link active" href="{{ route('dashboard') }}">
                        <i class="fas fa-chart-line"></i> Dashboard
                    </a>
                    <a class="nav-link" href="{{ route('files.upload.form') }}">
                        <i class="fas fa-cloud-upload-alt"></i> Upload File
                    </a>
                    <a class="nav-link" href="{{ route('files.list') }}">
                        <i class="fas fa-folder"></i> My Files
                    </a>
                    <a class="nav-link" href="{{ route('groups.index') }}">
                        <i class="fas fa-users"></i> Groups
                    </a>
                    <a class="nav-link" href="{{ route('files.shared-with-me') }}">
                        <i class="fas fa-users"></i> Shared With Me
                    </a>
                    <a class="nav-link" href="{{ route('notifications.index') }}">
                        <i class="fas fa-bell"></i> Notifications
                    </a>
                    
                    <hr>
                    
                    <!-- WOW FACTOR Features -->
                    <div class="px-3 py-2">
                        <small class="text-muted text-uppercase fw-bold">
                            <i class="fas fa-star text-warning"></i> Analytics
                        </small>
                    </div>
                    <a class="nav-link" href="{{ route('analytics.index') }}">
                        <i class="fas fa-chart-pie"></i> Analytics Dashboard
                    </a>
                    
                    <hr>
                    <div class="px-3 py-2">
                        <small class="text-muted text-uppercase fw-bold">My Groups</small>
                    </div>
                    @php
                        $sidebarGroups = \App\Models\Group::whereHas('memberLinks', function ($q) {
                            $q->where('user_id', Auth::id())->where('status', 'approved');
                        })->latest()->take(5)->get();
                    @endphp
                    @forelse($sidebarGroups as $sidebarGroup)
                        <a class="nav-link ps-4" href="{{ route('groups.show', $sidebarGroup) }}" title="{{ $sidebarGroup->name }}">
                            <i class="fas fa-circle" style="font-size: 0.5rem;"></i> {{ Str::limit($sidebarGroup->name, 20) }}
                        </a>
                    @empty
                        <div class="px-3 py-1">
                            <small class="text-muted">No groups yet</small>
                        </div>
                    @endforelse
                    
                    @if(Auth::user()->isAdmin())
                        <hr>
                        <a class="nav-link" href="{{ route('admin.dashboard') }}">
                            <i class="fas fa-tachometer-alt"></i> Admin Panel
                        </a>
                        <a class="nav-link" href="{{ route('admin.download-logs') }}">
                            <i class="fas fa-download"></i> Download Logs
                        </a>
                        <a class="nav-link" href="{{ route('admin.audit-logs') }}">
                            <i class="fas fa-file-alt"></i> Audit Logs
                        </a>
                        <a class="nav-link" href="{{ route('admin.users') }}">
                            <i class="fas fa-users"></i> Manage Users
                        </a>
                        <a class="nav-link" href="{{ route('admin.analytics') }}">
                            <i class="fas fa-chart-bar"></i> Analytics
                        </a>
                    @endif
                </nav>
            </div>
            @endauth

            <!-- Main Area -->
            <div class="col-md-9 col-lg-10 main-content">
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong>
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    @auth
    <script>
        // Fetch unread notification count
        function fetchUnreadCount() {
            console.log('Fetching unread notification count...');
            
            const badge = document.getElementById('notification-badge');
            if (!badge) {
                console.error('Badge element not found!');
                return;
            }
            
            fetch('{{ route('notifications.unread-count') }}', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('Unread count response:', data);
                if (data.count > 0) {
                    badge.textContent = data.count > 99 ? '99+' : data.count;
                    badge.style.display = 'inline-block';
                    console.log('Badge updated to show:', data.count);
                } else {
                    badge.style.display = 'none';
                    console.log('Badge hidden (count is 0)');
                }
            })
            .catch(error => {
                console.error('Error fetching notifications:', error);
                console.error('Error details:', error.message);
            });
        }

        // Fetch on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded - Page ready');
            fetchUnreadCount();
        });
        
        // Fetch every 5 seconds for real-time updates
        setInterval(fetchUnreadCount, 5000);
    </script>
    @endauth
    
    {{-- Render stacked scripts pushed via @push('js') and also support @section('js') for older views --}}
    @stack('js')
    @yield('js')
</body>
</html>
