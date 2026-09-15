<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Franchise Application Status Update</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #ffffff;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            padding: 30px;
        }
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 12px;
            margin: 10px 0;
        }
        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }
        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-more-info {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .application-details {
            background-color: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 20px;
            margin: 20px 0;
        }
        .button {
            display: inline-block;
            padding: 12px 24px;
            background-color: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin: 20px 0;
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 12px;
            border-top: 1px solid #eee;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Franchise Application Status Update</h1>
        </div>

        <div class="content">
            <p>Dear {{ $application->full_name }},</p>

            <p>Your franchise application has been updated. Here are the details:</p>

            <div class="application-details">
                <h3>Application Details:</h3>
                <p><strong>Application ID:</strong> #{{ $application->id }}</p>
                <p><strong>Business Name:</strong> {{ $application->business_name }}</p>
                <p><strong>Franchise Name:</strong> {{ $application->preferred_franchise_name }}</p>
                <p><strong>Submitted Date:</strong> {{ $application->created_at->format('F j, Y') }}</p>
            </div>

            <h3>Current Status:</h3>
            @if($status == 'approved')
                <span class="status-badge status-approved">Approved</span>
                <p><strong>Congratulations!</strong> Your franchise application has been approved.</p>
                <p>You have been upgraded to <strong>Franchising Admin</strong> status. You can now access the franchising dashboard.</p>
                <a href="{{ url('/franchisingAdmin/dashboard') }}" class="button">Go to Franchising Dashboard</a>
            @elseif($status == 'rejected')
                <span class="status-badge status-rejected">Rejected</span>
                <p>We regret to inform you that your franchise application has been rejected.</p>
            @elseif($status == 'more_info_required')
                <span class="status-badge status-more-info">More Information Required</span>
                <p>We need additional information to process your application.</p>
            @elseif($status == 'under_review')
                <span class="status-badge status-pending">Under Review</span>
                <p>Your application is currently under review by our team.</p>
            @endif

            @if($admin_notes)
                <div class="application-details">
                    <h3>Admin Notes:</h3>
                    <p>{{ $admin_notes }}</p>
                </div>
            @endif

            <p>If you have any questions, please contact our support team.</p>

            <p>Best regards,<br>
            The Franchise Team</p>
        </div>

        <div class="footer">
            <p>&copy; {{ date('Y') }} Your Company. All rights reserved.</p>
            <p>This is an automated message, please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>
