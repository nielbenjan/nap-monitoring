@php
    $documents = [
        'privacy' => [
            'title' => 'Privacy Policy',
            'intro' => 'This policy explains how Parasat Cable TV, Inc. handles information submitted through the NAP Monitoring System and subscriber portal.',
            'sections' => [
                ['Information collected', 'The system may process account and contact details, subscriber and service records, network equipment and location details, billing and payment references, identity and proof-of-billing documents, and security and audit events.'],
                ['How information is used', 'Information is used to provide and support internet and cable services, review applications, maintain network operations, manage accounts and billing, respond to support requests, and protect the system.'],
                ['Access and sharing', 'Access is limited by account role and work responsibilities. Information may be shared with authorized service providers or authorities when needed to operate the service, meet legal obligations, or protect users and the company.'],
                ['Retention and security', 'Records are retained for operational, security, and legal needs. The company applies access controls and other safeguards, but no electronic system can guarantee absolute security.'],
                ['Your choices', 'Contact Parasat support to request access, correction, or assistance with personal information, subject to identity verification and applicable requirements.'],
            ],
        ],
        'eula' => [
            'title' => 'End User License Agreement',
            'intro' => 'This agreement governs authorized use of the NAP Monitoring System and subscriber portal.',
            'sections' => [
                ['License and access', 'Parasat Cable TV, Inc. grants an authorized user a limited, revocable, non-transferable right to use the system for its intended service and operational purposes. Access is subject to the account role assigned to the user.'],
                ['Account responsibilities', 'Keep sign-in credentials and verification codes confidential, use only your own account, provide accurate information, and promptly report suspected unauthorized access.'],
                ['Acceptable use', 'Do not bypass access controls, inspect or alter data without authorization, disrupt system operation, upload malicious content, or use system information for an unrelated purpose.'],
                ['Ownership and availability', 'The system, its software, and associated materials remain the property of Parasat or its licensors. Features may change as the service is maintained.'],
                ['Suspension and termination', 'Access may be restricted or withdrawn when an account is no longer authorized or when use violates this agreement or creates a security risk.'],
            ],
        ],
        'terms' => [
            'title' => 'Terms of Service',
            'intro' => 'These terms apply to use of the NAP Monitoring System and subscriber portal services.',
            'sections' => [
                ['Using the service', 'Use the system only for its intended purpose and follow the instructions and access permissions provided for your account. Subscriber portal features depend on the services and account status associated with your subscription.'],
                ['Account information', 'You are responsible for keeping your account information accurate and protecting your sign-in credentials. Notify support if your account or contact information may have been compromised.'],
                ['Applications and payments', 'Submitting an application or payment reference does not itself guarantee approval, activation, or payment posting. The applicable review or verification process must be completed.'],
                ['Service availability', 'The system may be unavailable during maintenance, outages, or circumstances outside the company’s reasonable control. Parasat may update features to maintain security and service quality.'],
                ['Support and contact', 'For help with access, subscriber information, applications, or billing, use the support contact channels provided by Parasat Cable TV, Inc.'],
            ],
        ],
    ];
    $content = $documents[$document] ?? $documents['privacy'];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $content['title'] }} · NAP Monitoring System</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: clamp(1rem, 4vw, 3rem); background: #f3f6fb; color: #14244a; font: 16px/1.65 system-ui, sans-serif; }
        main { width: min(100%, 58rem); margin: 0 auto; padding: clamp(1.25rem, 4vw, 3rem); border: 1px solid #d9e2f1; border-radius: 1.25rem; background: #fff; box-shadow: 0 16px 48px #10214d12; }
        nav { margin-bottom: 2rem; color: #5d6c86; font-size: .9rem; }
        nav a { color: #2563eb; text-decoration: none; }
        h1 { margin: 0; font-size: clamp(1.8rem, 5vw, 2.6rem); letter-spacing: -.03em; }
        .intro { margin: .75rem 0 2rem; color: #5d6c86; }
        section { padding: 1rem 0; border-top: 1px solid #e5eaf2; }
        h2 { margin: 0 0 .35rem; font-size: 1.08rem; }
        section p { margin: 0; color: #4b5870; }
        .updated { margin-top: 2rem; color: #758198; font-size: .85rem; }
    </style>
</head>
<body>
<main>
    <nav><a href="{{ route('landing') }}">NAP Monitoring System</a> / {{ $content['title'] }}</nav>
    <h1>{{ $content['title'] }}</h1>
    <p class="intro">{{ $content['intro'] }}</p>
    @foreach ($content['sections'] as [$heading, $text])
        <section><h2>{{ $heading }}</h2><p>{{ $text }}</p></section>
    @endforeach
    <p class="updated">Effective date: {{ now()->format('F j, Y') }}. Contact Parasat Cable TV, Inc. for questions about these documents.</p>
</main>
</body>
</html>
