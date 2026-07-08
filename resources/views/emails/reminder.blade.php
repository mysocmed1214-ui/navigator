<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Navigator Reminder</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f1f5f9; color: #1e293b; }
        .wrapper { max-width: 600px; margin: 30px auto; }
        .header { background: linear-gradient(135deg, #14532d 0%, #15803d 100%); padding: 32px 30px; border-radius: 16px 16px 0 0; text-align: center; }
        .header .logo { font-size: 22px; font-weight: 800; color: white; letter-spacing: 0.5px; }
        .header .logo span { color: #86efac; }
        .header .subtitle { margin-top: 6px; color: #bbf7d0; font-size: 13px; }
        .badge { display: inline-block; margin-top: 14px; padding: 5px 16px; border-radius: 99px; font-size: 12px; font-weight: 700; letter-spacing: 0.5px; }
        .badge-24h { background: #fef3c7; color: #92400e; }
        .badge-1h { background: #fee2e2; color: #991b1b; }
        .badge-todo { background: #dbeafe; color: #1e40af; }
        .body { background: white; padding: 30px; }
        .greeting { font-size: 17px; color: #1e293b; margin-bottom: 12px; }
        .greeting strong { color: #15803d; }
        .intro { font-size: 14px; color: #475569; line-height: 1.6; margin-bottom: 24px; }
        .card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin-bottom: 20px; }
        .card-header { background: #15803d; color: white; padding: 12px 18px; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; }
        .card-body { padding: 18px; }
        .detail-row { display: flex; align-items: flex-start; padding: 9px 0; border-bottom: 1px solid #f1f5f9; }
        .detail-row:last-child { border-bottom: none; }
        .detail-icon { width: 28px; font-size: 16px; flex-shrink: 0; }
        .detail-label { font-size: 11px; color: #94a3b8; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; width: 110px; flex-shrink: 0; margin-top: 2px; }
        .detail-value { font-size: 14px; color: #1e293b; font-weight: 500; flex: 1; }
        .status-box { background: linear-gradient(135deg, #fff7ed, #fef3c7); border: 1px solid #fed7aa; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
        .status-icon { font-size: 24px; }
        .status-text { font-size: 14px; color: #92400e; font-weight: 600; }
        .status-sub { font-size: 12px; color: #b45309; margin-top: 2px; }
        .cta-box { text-align: center; margin: 24px 0 16px; }
        .cta-note { font-size: 13px; color: #64748b; line-height: 1.6; }
        .footer { background: #f8fafc; padding: 20px 30px; border-radius: 0 0 16px 16px; border-top: 1px solid #e2e8f0; text-align: center; }
        .footer p { font-size: 11px; color: #94a3b8; line-height: 1.8; }
        .footer strong { color: #15803d; }
    </style>
</head>
<body>
<div class="wrapper">

    {{-- ===== HEADER ===== --}}
    <div class="header">
        <div class="logo">ASSCAT <span>NAVIGATOR</span></div>
        <div class="subtitle">Campus Navigation & Schedule Management System</div>

        @php
            $type = $data['type'] ?? '';
            $badgeClass = str_contains($type, '24') ? 'badge-24h' : (str_contains($type, 'Todo') ? 'badge-todo' : 'badge-1h');
        @endphp

        <div class="badge {{ $badgeClass }}">📌 {{ $type }}</div>
    </div>

    {{-- ===== BODY ===== --}}
    <div class="body">

        <p class="greeting">
            Hello, <strong>{{ $data['user_name'] ?? 'Student' }}</strong> 👋
        </p>
        <p class="intro">
            This is an automated reminder from the ASSCAT Navigator system. 
            Please review the details below and make sure to be prepared on time.
        </p>

        {{-- Status Alert --}}
        <div class="status-box">
            <div class="status-icon">{{ str_contains($data['time_remaining'] ?? '', '1 hour') ? '⚠️' : '📅' }}</div>
            <div>
                <div class="status-text">
                    {{ str_contains($data['time_remaining'] ?? '', '1 hour') ? 'Starting Very Soon!' : 'Coming Up Tomorrow' }}
                </div>
                <div class="status-sub">Time Remaining: {{ $data['time_remaining'] ?? 'N/A' }}</div>
            </div>
        </div>

        {{-- Main Details Card --}}
        <div class="card">
            <div class="card-header">📋 Event Details</div>
            <div class="card-body">

                <div class="detail-row">
                    <div class="detail-icon">📖</div>
                    <div class="detail-label">Subject</div>
                    <div class="detail-value">{{ $data['title'] ?? 'N/A' }}</div>
                </div>

                @if(!empty($data['subject_code']))
                <div class="detail-row">
                    <div class="detail-icon">🔖</div>
                    <div class="detail-label">Subject Code</div>
                    <div class="detail-value">{{ $data['subject_code'] }}</div>
                </div>
                @endif

                @if(!empty($data['instructor']))
                <div class="detail-row">
                    <div class="detail-icon">👨‍🏫</div>
                    <div class="detail-label">Instructor</div>
                    <div class="detail-value">{{ $data['instructor'] }}</div>
                </div>
                @endif

                @if(!empty($data['day']))
                <div class="detail-row">
                    <div class="detail-icon">📆</div>
                    <div class="detail-label">Day</div>
                    <div class="detail-value">{{ $data['day'] }}</div>
                </div>
                @endif

                @if(!empty($data['time']))
                <div class="detail-row">
                    <div class="detail-icon">🕐</div>
                    <div class="detail-label">Start Time</div>
                    <div class="detail-value">
                        {{ $data['time'] }}
                        @if(!empty($data['end_time'])) — {{ $data['end_time'] }} @endif
                    </div>
                </div>
                @endif

                @if(!empty($data['building']))
                <div class="detail-row">
                    <div class="detail-icon">🏛️</div>
                    <div class="detail-label">Building</div>
                    <div class="detail-value">{{ $data['building'] }}</div>
                </div>
                @endif

                @if(!empty($data['room']))
                <div class="detail-row">
                    <div class="detail-icon">🚪</div>
                    <div class="detail-label">Room</div>
                    <div class="detail-value">{{ $data['room'] }}</div>
                </div>
                @endif

                @if(!empty($data['description']))
                <div class="detail-row">
                    <div class="detail-icon">📝</div>
                    <div class="detail-label">Notes</div>
                    <div class="detail-value">{{ $data['description'] }}</div>
                </div>
                @endif

                @if(!empty($data['priority']))
                <div class="detail-row">
                    <div class="detail-icon">🎯</div>
                    <div class="detail-label">Priority</div>
                    <div class="detail-value" style="text-transform: capitalize;">{{ $data['priority'] }}</div>
                </div>
                @endif

            </div>
        </div>

        <div class="cta-box">
            <p class="cta-note">
                Open the <strong style="color:#15803d;">ASSCAT Navigator</strong> app for directions to your classroom,<br>
                or check your dashboard for a full schedule overview.
            </p>
        </div>

    </div>

    {{-- ===== FOOTER ===== --}}
    <div class="footer">
        <p>
            This is an automated notification from <strong>ASSCAT Navigator</strong>.<br>
            Agusan del Sur State College of Agriculture and Technology<br>
            <span style="color:#cbd5e1;">Please do not reply to this email.</span>
        </p>
    </div>

</div>
</body>
</html>
