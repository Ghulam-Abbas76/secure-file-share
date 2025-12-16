<h3>Infected Upload Detected</h3>
<p>An infected file upload was blocked on the secure file share application.</p>
<ul>
    <li><strong>User:</strong> {{ $details['user_name'] ?? 'Unknown' }} (ID: {{ $details['user_id'] ?? 'N/A' }})</li>
    <li><strong>Filename:</strong> {{ $details['filename'] ?? 'N/A' }}</li>
    <li><strong>IP Address:</strong> {{ $details['ip'] ?? 'N/A' }}</li>
    <li><strong>User Agent:</strong> {{ $details['user_agent'] ?? 'N/A' }}</li>
    <li><strong>Time:</strong> {{ $details['time'] ?? now() }}</li>
    <li><strong>Scan Output:</strong> <pre>{{ $details['scan_output'] ?? '' }}</pre></li>
</ul>
<p>Please investigate the user and take appropriate action.</p>
