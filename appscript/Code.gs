/**
 * Kiloneed mail relay. Deploy as Web App:
 *   Execute as: Me   |   Who has access: Anyone
 * Then set Script Property SECRET (Project Settings > Script properties).
 */
function doPost(e) {
  try {
    var data = JSON.parse(e.postData.contents);
    var secret = PropertiesService.getScriptProperties().getProperty('SECRET');
    if (!secret || data.secret !== secret) return out_({ ok: false, error: 'unauthorized' });
    if (!data.to || !data.subject) return out_({ ok: false, error: 'missing to/subject' });

    var opts = { name: data.name || 'Kiloneed' };
    if (data.htmlBody) opts.htmlBody = data.htmlBody;
    if (data.cc) opts.cc = data.cc;
    if (data.bcc) opts.bcc = data.bcc;
    if (data.replyTo) opts.replyTo = data.replyTo;

    // To send "from" noreply@kiloneed.com, add it in Gmail > Settings > Accounts > Send mail as,
    // then uncomment:  opts.from = 'noreply@kiloneed.com';
    GmailApp.sendEmail(data.to, data.subject, data.body || ' ', opts);
    return out_({ ok: true, remaining: MailApp.getRemainingDailyQuota() });
  } catch (err) {
    return out_({ ok: false, error: String(err) });
  }
}

function out_(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}

