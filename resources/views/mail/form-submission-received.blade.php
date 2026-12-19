<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Submission Received</title>
</head>
<body style="font-family: sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #2563eb;">Form Submission Received</h2>
    <p>You have received a new submission for <strong>{{ $formName }}</strong> (slug: <code>{{ $formSlug }}</code>).</p>
    <p><strong>Submission Token:</strong> {{ $submissionToken }}</p>
    <p><strong>Submitted At:</strong> {{ $submittedAt }}</p>
    <p><strong>Fields:</strong> {{ implode(', ', $fieldDataKeys) }}</p>
    <p>@if ($hasPii) <span style="color: #dc2626;">⚠ Contains PII data</span> @else No PII data @endif</p>
    <hr style="margin: 20px 0; border: none; border-top: 1px solid #e5e7eb;">
    <p style="font-size: 12px; color: #6b7280;">This is an automated notification from Outo CMS.</p>
</body>
</html>
