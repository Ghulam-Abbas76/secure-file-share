@extends('layouts.app')

@section('title', 'Analytics Dashboard')

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Animated Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stats-card" data-count="{{ $stats['total_files'] }}">
                <div class="stats-icon bg-primary">
                    <i class="fas fa-file"></i>
                </div>
                <div class="stats-info">
                    <h3 class="counter">0</h3>
                    <p>Total Files</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card" data-count="{{ $stats['total_downloads'] }}">
                <div class="stats-icon bg-success">
                    <i class="fas fa-download"></i>
                </div>
                <div class="stats-info">
                    <h3 class="counter">0</h3>
                    <p>Total Downloads</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card" data-count="{{ $stats['total_shares'] }}">
                <div class="stats-icon bg-warning">
                    <i class="fas fa-share-alt"></i>
                </div>
                <div class="stats-info">
                    <h3 class="counter">0</h3>
                    <p>Shared Files</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card" data-count="{{ round($stats['total_storage'] / 1024 / 1024, 2) }}">
                <div class="stats-icon bg-info">
                    <i class="fas fa-hdd"></i>
                </div>
                <div class="stats-info">
                    <h3 class="counter">0</h3>
                    <p>Storage (MB)</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row g-4 mb-4">
        <div class="col-md-8">
            <div class="card chart-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Activity Over Time</h5>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-primary active" data-period="7">7 Days</button>
                        <button class="btn btn-outline-primary" data-period="30">30 Days</button>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="activityChart" height="80"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card chart-card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>File Types</h5>
                </div>
                <div class="card-body">
                    <canvas id="fileTypesChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Activity Feed & Popular Files -->
    <div class="row g-4">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Live Activity Feed</h5>
                    <span class="badge bg-success pulse">LIVE</span>
                </div>
                <div class="card-body p-0">
                    <div id="activityFeed" class="activity-feed">
                        <!-- Activities will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-5">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-fire me-2"></i>Most Downloaded Files</h5>
                </div>
                <div class="card-body">
                    <div class="popular-files">
                        @forelse($popularFiles as $file)
                            <div class="popular-file-item">
                                <div class="file-icon">
                                    <i class="fas fa-file"></i>
                                </div>
                                <div class="file-info">
                                    <h6>{{ Str::limit($file->original_filename, 30) }}</h6>
                                    <small class="text-muted">{{ $file->download_logs_count }} downloads</small>
                                </div>
                                <div class="file-badge">
                                    <span class="badge bg-primary">{{ $file->download_logs_count }}</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted text-center">No downloads yet</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .stats-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        animation: slideUp 0.5s ease;
    }
    
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 15px rgba(0,0,0,0.2);
    }
    
    .stats-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 20px;
        font-size: 24px;
        color: white;
    }
    
    .stats-info h3 {
        font-size: 32px;
        font-weight: bold;
        margin: 0;
        color: #333;
    }
    
    .stats-info p {
        margin: 0;
        color: #666;
        font-size: 14px;
    }
    
    .chart-card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        animation: fadeIn 0.6s ease;
    }
    
    .activity-feed {
        max-height: 400px;
        overflow-y: auto;
    }
    
    .activity-item {
        padding: 15px 20px;
        border-bottom: 1px solid #eee;
        display: flex;
        align-items: center;
        animation: slideInRight 0.4s ease;
        transition: background-color 0.3s ease;
    }
    
    .activity-item:hover {
        background-color: #f8f9fa;
    }
    
    .activity-item.new {
        background-color: #fff3cd;
        animation: highlight 0.6s ease;
    }
    
    .activity-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 15px;
        font-size: 16px;
        color: white;
    }
    
    .popular-file-item {
        display: flex;
        align-items: center;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 10px;
        transition: background-color 0.3s ease;
    }
    
    .popular-file-item:hover {
        background-color: #f8f9fa;
    }
    
    .file-icon {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        margin-right: 15px;
    }
    
    .file-info {
        flex: 1;
    }
    
    .file-info h6 {
        margin: 0;
        font-size: 14px;
        font-weight: 600;
    }
    
    .pulse {
        animation: pulse 2s infinite;
    }
    
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }
    
    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(-20px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.5;
        }
    }
    
    @keyframes highlight {
        0%, 100% {
            background-color: transparent;
        }
        50% {
            background-color: #fff3cd;
        }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Animate counters
    document.querySelectorAll('.stats-card').forEach(card => {
        const counter = card.querySelector('.counter');
        const target = parseFloat(card.dataset.count);
        let current = 0;
        const increment = target / 50;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                counter.textContent = Math.round(target);
                clearInterval(timer);
            } else {
                counter.textContent = Math.round(current);
            }
        }, 20);
    });
    
    // Activity Chart
    const activityCtx = document.getElementById('activityChart').getContext('2d');
    const activityChart = new Chart(activityCtx, {
        type: 'line',
        data: {
            labels: @json($uploadsOverTime->pluck('date')),
            datasets: [{
                label: 'Uploads',
                data: @json($uploadsOverTime->pluck('count')),
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Downloads',
                data: @json($downloadsOverTime->pluck('count')),
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    
    // File Types Chart
    const fileTypesCtx = document.getElementById('fileTypesChart').getContext('2d');
    const fileTypesChart = new Chart(fileTypesCtx, {
        type: 'doughnut',
        data: {
            labels: @json($fileTypes->pluck('mime_type')),
            datasets: [{
                data: @json($fileTypes->pluck('count')),
                backgroundColor: [
                    '#4f46e5',
                    '#10b981',
                    '#f59e0b',
                    '#ef4444',
                    '#8b5cf6',
                    '#ec4899'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Live Activity Feed
    function loadActivityFeed() {
        fetch('{{ route("analytics.live-activity") }}')
            .then(response => response.json())
            .then(activities => {
                const feed = document.getElementById('activityFeed');
                const existingIds = Array.from(feed.querySelectorAll('.activity-item'))
                    .map(item => item.dataset.id);
                
                activities.forEach(activity => {
                    if (!existingIds.includes(activity.id.toString())) {
                        const item = document.createElement('div');
                        item.className = 'activity-item new';
                        item.dataset.id = activity.id;
                        item.innerHTML = `
                            <div class="activity-icon bg-${getActionColor(activity.action)}">
                                <i class="fas fa-${activity.icon}"></i>
                            </div>
                            <div class="flex-grow-1">
                                <strong>${activity.user}</strong> ${activity.action}d 
                                <span class="text-primary">${activity.file}</span>
                                <br>
                                <small class="text-muted">${activity.time}</small>
                            </div>
                        `;
                        feed.insertBefore(item, feed.firstChild);
                        
                        setTimeout(() => {
                            item.classList.remove('new');
                        }, 3000);
                    }
                });
            });
    }
    
    function getActionColor(action) {
        const colors = {
            'upload': 'primary',
            'download': 'success',
            'share': 'warning',
            'delete': 'danger',
            'edit': 'info'
        };
        return colors[action] || 'secondary';
    }
    
    // Initial load and refresh every 5 seconds
    loadActivityFeed();
    setInterval(loadActivityFeed, 5000);
});
</script>
@endsection
