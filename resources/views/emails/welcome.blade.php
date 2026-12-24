<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Welcome to Kiloneed</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f1f5f9;padding:32px 12px;">
    <tr>
      <td align="center">
        <!-- Main Card -->
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:580px;background-color:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 10px 25px rgba(15,23,42,0.08);">
          <!-- Gradient Hero Header -->
          <tr>
            <td style="background:linear-gradient(135deg,#1d4ed8 0%,#2563eb 55%,#0ea5e9 100%);background-color:#1d4ed8;padding:36px 32px 30px 32px;text-align:center;">
              <div style="display:inline-block;background-color:rgba(255,255,255,0.18);border:1px solid rgba(255,255,255,0.28);border-radius:999px;padding:6px 14px;font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:#ffffff;margin-bottom:14px;">
                KILONEED
              </div>
              <h1 style="margin:0;font-size:26px;line-height:1.25;font-weight:800;color:#ffffff;letter-spacing:-0.3px;">
                Welcome aboard, {{ $user->name }}!
              </h1>
              <p style="margin:10px 0 0 0;font-size:14px;line-height:1.6;color:#dbeafe;">
                Where every need meets its solution right around you.
              </p>
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding:30px 32px 24px 32px;">
              <p style="margin:0 0 18px 0;font-size:15px;line-height:1.65;color:#334155;">
                We're thrilled to have you join the <strong>Kiloneed</strong> community! Your account is ready — here's what you can start doing right away:
              </p>

              <!-- Feature Cards -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;">
                <tr>
                  <td style="padding:12px 14px;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                    <div style="font-size:14px;font-weight:700;color:#0f172a;margin-bottom:3px;">
                      &#128226; Post a Need
                    </div>
                    <div style="font-size:13px;line-height:1.5;color:#475569;">
                      Broadcast what you're looking for and get real-time responses from nearby merchants and sellers.
                    </div>
                  </td>
                </tr>
                <tr><td style="height:10px;"></td></tr>
                <tr>
                  <td style="padding:12px 14px;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                    <div style="font-size:14px;font-weight:700;color:#0f172a;margin-bottom:3px;">
                      &#128717;&#65039; Explore the Marketplace
                    </div>
                    <div style="font-size:13px;line-height:1.5;color:#475569;">
                      Discover verified sellers, local deals, and featured items around {{ $user->city ?: 'your area' }}.
                    </div>
                  </td>
                </tr>
                <tr><td style="height:10px;"></td></tr>
                <tr>
                  <td style="padding:12px 14px;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                    <div style="font-size:14px;font-weight:700;color:#0f172a;margin-bottom:3px;">
                      &#129309; Join Trade Groups
                    </div>
                    <div style="font-size:13px;line-height:1.5;color:#475569;">
                      Connect and collaborate with businesses, buyers, and peers in your industry.
                    </div>
                  </td>
                </tr>
                <tr><td style="height:10px;"></td></tr>
                <tr>
                  <td style="padding:12px 14px;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                    <div style="font-size:14px;font-weight:700;color:#0f172a;margin-bottom:3px;">
                      &#128172; Real-Time Chat
                    </div>
                    <div style="font-size:13px;line-height:1.5;color:#475569;">
                      Message buyers and sellers directly, share media, and close deals faster.
                    </div>
                  </td>
                </tr>
              </table>

              <!-- CTA Button -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                <tr>
                  <td align="center" style="padding:4px 0 10px 0;">
                    <a href="{{ $appUrl }}" style="display:inline-block;background-color:#2563eb;color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;padding:13px 30px;border-radius:10px;">
                      Open Kiloneed &rarr;
                    </a>
                  </td>
                </tr>
              </table>

              <p style="margin:18px 0 0 0;font-size:13px;line-height:1.6;color:#64748b;text-align:center;">
                Need help getting started? Just reply to this email — we're always happy to help.
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="background-color:#f8fafc;border-top:1px solid #e2e8f0;padding:18px 28px;text-align:center;">
              <div style="font-size:12px;font-weight:600;color:#475569;">
                The Kiloneed Team
              </div>
              <div style="font-size:11px;color:#94a3b8;margin-top:4px;">
                &copy; {{ date('Y') }} Kiloneed &bull; Every Need, Every Solution
              </div>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
