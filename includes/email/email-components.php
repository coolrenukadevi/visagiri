<?php
/**
 * Shared design system for VISA AGENCY's transactional HTML emails --
 * table-based, inline-CSS components so the same premium burgundy/gold
 * identity used across the site renders consistently in Gmail, Outlook,
 * Apple Mail, Yahoo and mobile mail clients, none of which reliably
 * support external stylesheets, flexbox/grid, or web fonts.
 *
 * Every function here returns an HTML string; callers assemble a full
 * email by passing a body string built from these into
 * email_render_layout(). Nothing here sends mail -- see
 * email_send_multipart() at the bottom for that.
 *
 * Deliberate choices, so they're not mistaken for oversights later:
 * - No webfonts, no external CSS, no background images, no JS --
 *   all explicitly excluded per the client-compatibility brief this
 *   was built against.
 * - CTA buttons are a background-coloured table cell with padding,
 *   not an image, so they stay a normal clickable coloured rectangle
 *   with images disabled (border-radius is ignored by Outlook's Word
 *   rendering engine, which just shows a square-cornered button --
 *   degraded, not broken).
 * - <meta name="color-scheme"/"supported-color-schemes" content="light">
 *   opts every email OUT of automatic dark-mode re-colouring, rather
 *   than maintaining a parallel dark-mode palette: clients that honour
 *   it (Apple Mail, Outlook.com, many mobile clients) render our actual
 *   brand colours instead of an auto-inverted guess; clients that
 *   ignore it fall back to their own default behaviour, same as today.
 */

const EMAIL_BURGUNDY = '#800020';
const EMAIL_GOLD = '#D4A52C';
const EMAIL_CREAM = '#FFF8E6';
const EMAIL_CHARCOAL = '#222222';
const EMAIL_WHITE = '#FFFFFF';
const EMAIL_MUTED = '#6B5D52';
const EMAIL_BORDER = '#E8DFC8';

/** Absolute https://host base for this request, for logo/link URLs that must be absolute in an email. */
function email_base_url(): string
{
    $scheme = (($_SERVER['HTTPS'] ?? '') === 'on') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'visaagency.in';
    return $scheme . $host;
}

/** Strips anything that could inject extra headers/lines into a mail() header or a raw email value. */
function email_sanitize_header_value(string $value): string
{
    return trim(str_replace(["\r", "\n"], '', $value));
}

function email_esc(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function email_brand_logo(): string
{
    $src = email_base_url() . '/assets/img/logo/visaagency-logo-dark.png';
    // Real intrinsic ratio is 507x160; rendered at a size that reads
    // clearly in a ~600px email without dominating the header row.
    return '<img src="' . email_esc($src) . '" width="190" height="60" alt="VISA AGENCY" style="display:block;border:0;outline:none;text-decoration:none;width:190px;height:60px;">';
}

/**
 * White header row: logo left, a short right-hand label (sender
 * identity / audience), slim gold divider underneath.
 */
function email_header(string $rightLabel = '', string $rightIcon = ''): string
{
    $right = $rightLabel !== ''
        ? '<td align="right" style="font-family:Arial,Helvetica,sans-serif;font-size:13px;color:' . EMAIL_MUTED . ';white-space:nowrap;">' . ($rightIcon !== '' ? $rightIcon . '&nbsp; ' : '') . email_esc($rightLabel) . '</td>'
        : '<td></td>';
    return '
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr>
    <td style="padding:24px 32px 18px;background:' . EMAIL_WHITE . ';" bgcolor="' . EMAIL_WHITE . '">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
          <td align="left" valign="middle">' . email_brand_logo() . '</td>
          ' . $right . '
        </tr>
      </table>
    </td>
  </tr>
  <tr>
    <td style="padding:0;"><div style="height:3px;line-height:3px;font-size:0;background:' . EMAIL_GOLD . ';">&nbsp;</div></td>
  </tr>
</table>';
}

/**
 * Burgundy hero band. $badgeText renders as a pill above/beside the
 * title when given (e.g. a tracking code or a "NEW ENQUIRY" status).
 */
function email_hero(string $title, string $badgeText = '', string $badgeColor = EMAIL_GOLD): string
{
    $badge = $badgeText !== ''
        ? '<tr><td style="padding-top:14px;">' . email_status_badge($badgeText, $badgeColor) . '</td></tr>'
        : '';
    return '
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr>
    <td style="background:' . EMAIL_BURGUNDY . ';padding:36px 32px;" bgcolor="' . EMAIL_BURGUNDY . '">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
          <td style="font-family:Georgia,\'Times New Roman\',serif;font-size:26px;line-height:1.3;color:' . EMAIL_WHITE . ';font-weight:bold;">' . email_esc($title) . '</td>
        </tr>
        ' . $badge . '
      </table>
    </td>
  </tr>
</table>';
}

/** Small pill badge -- a tracking code, or a status word like "NEW ENQUIRY". */
function email_status_badge(string $text, string $bg = EMAIL_GOLD, string $color = EMAIL_CHARCOAL): string
{
    return '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
        . '<td style="background:' . $bg . ';border-radius:999px;padding:8px 18px;font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:bold;letter-spacing:0.03em;color:' . $color . ';">' . email_esc($text) . '</td>'
        . '</tr></table>';
}

/**
 * Cream card with a gold border, for a labelled list of key/value
 * rows. $rows is [[label, value, iconChar], ...] -- iconChar is a
 * plain character/emoji kept deliberately simple (no icon font/image
 * dependency across mail clients).
 */
function email_information_card(array $rows, string $heading = ''): string
{
    $headingHtml = $heading !== ''
        ? '<tr><td style="padding:0 0 12px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;color:' . EMAIL_BURGUNDY . ';border-bottom:1px solid ' . EMAIL_BORDER . ';padding-bottom:10px;">' . email_esc($heading) . '</td></tr>'
        : '';

    $rowsHtml = '';
    $count = count($rows);
    foreach ($rows as $i => $row) {
        [$label, $value] = $row;
        $icon = $row[2] ?? '';
        $border = $i < $count - 1 ? 'border-bottom:1px solid ' . EMAIL_BORDER . ';' : '';
        $rowsHtml .= '<tr>
          <td style="padding:10px 0;' . $border . 'font-family:Arial,Helvetica,sans-serif;font-size:13.5px;color:' . EMAIL_MUTED . ';width:42%;vertical-align:top;">' . ($icon !== '' ? $icon . '&nbsp; ' : '') . email_esc($label) . '</td>
          <td style="padding:10px 0;' . $border . 'font-family:Arial,Helvetica,sans-serif;font-size:14px;color:' . EMAIL_CHARCOAL . ';font-weight:bold;text-align:right;vertical-align:top;">' . email_esc($value) . '</td>
        </tr>';
    }

    return '
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr>
    <td style="background:' . EMAIL_CREAM . ';border:1px solid ' . EMAIL_GOLD . ';border-radius:10px;padding:18px 20px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        ' . $headingHtml . '
        ' . $rowsHtml . '
      </table>
    </td>
  </tr>
</table>';
}

/** Solid-colour, bulletproof (table-cell, not image) call-to-action button. Fully clickable text, even with images disabled. */
function email_action_button(string $label, string $url, bool $primary = true): string
{
    $bg = $primary ? EMAIL_BURGUNDY : EMAIL_GOLD;
    $color = $primary ? EMAIL_WHITE : EMAIL_CHARCOAL;
    return '
<table role="presentation" cellpadding="0" cellspacing="0" border="0">
  <tr>
    <td style="border-radius:8px;background:' . $bg . ';" bgcolor="' . $bg . '">
      <a href="' . email_esc($url) . '" target="_blank" style="display:inline-block;padding:13px 28px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:bold;color:' . $color . ';text-decoration:none;border-radius:8px;">' . email_esc($label) . '</a>
    </td>
  </tr>
</table>';
}

/**
 * Two CTAs, always stacked one per row rather than side by side --
 * deliberately, not as a mobile-only fallback: a table-cell button
 * forced side-by-side on a narrow screen either shrinks its tap target
 * or wraps its label across two lines depending on the client, neither
 * of which is a real failure (nothing clipped, both stay clickable)
 * but neither looks premium either. Stacking always is simpler and
 * 100% consistent across every width and every client, with no
 * reliance on @media support.
 */
function email_action_button_pair(string $label1, string $url1, string $label2, string $url2): string
{
    return '
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr><td style="padding:0 0 10px;">' . email_action_button($label1, $url1, true) . '</td></tr>
  <tr><td style="padding:0;">' . email_action_button($label2, $url2, false) . '</td></tr>
</table>';
}

/**
 * Horizontal progress stepper (e.g. Enquiry Registered -> Under Review
 * -> Our Team Will Contact You -> Next Steps). $steps is a plain list of
 * labels; $activeIndex is the 0-based step the enquiry is currently at
 * -- every step up to and including it renders "done" (filled burgundy
 * circle, checkmark for earlier steps, the step number for the current
 * one), later steps render as an outline. Degrades gracefully, not
 * broken, on clients that ignore border-radius (Outlook): circles just
 * render as small squares, same documented tradeoff as every other
 * rounded element in this component library.
 */
function email_stepper(array $steps, int $activeIndex): string
{
    $n = count($steps);
    $cells = '';
    foreach ($steps as $i => $label) {
        $isDone = $i <= $activeIndex;
        $circleBg = $isDone ? EMAIL_BURGUNDY : EMAIL_WHITE;
        $circleColor = $isDone ? EMAIL_WHITE : EMAIL_MUTED;
        $circleBorder = $isDone ? EMAIL_BURGUNDY : EMAIL_BORDER;
        $icon = $i < $activeIndex ? '&#10003;' : (string) ($i + 1);
        $labelColor = $isDone ? EMAIL_CHARCOAL : EMAIL_MUTED;
        $labelWeight = $isDone ? 'bold' : 'normal';

        $cells .= '<td align="center" valign="top" style="width:' . round(100 / $n) . '%;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center"><tr>
              <td style="width:28px;height:28px;border-radius:50%;background:' . $circleBg . ';border:2px solid ' . $circleBorder . ';font-family:Arial,Helvetica,sans-serif;font-size:12px;font-weight:bold;color:' . $circleColor . ';text-align:center;line-height:24px;">' . $icon . '</td>
            </tr></table>
            <div style="font-family:Arial,Helvetica,sans-serif;font-size:10.5px;line-height:1.3;color:' . $labelColor . ';font-weight:' . $labelWeight . ';padding-top:6px;">' . email_esc($label) . '</div>
          </td>';

        if ($i < $n - 1) {
            $lineColor = $i < $activeIndex ? EMAIL_GOLD : EMAIL_BORDER;
            $cells .= '<td style="padding:0 2px;width:1%;"><div style="border-top:2px dashed ' . $lineColor . ';height:1px;line-height:1px;font-size:0;margin-top:14px;">&nbsp;</div></td>';
        }
    }

    return '
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr>' . $cells . '</tr>
</table>';
}

/** A soft, single-colour notice box (info/tip/warning) -- same cream/gold family used elsewhere, one level quieter than the information card. */
function email_notice(string $html, string $icon = 'ℹ'): string
{
    return '
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr>
    <td style="background:' . EMAIL_CREAM . ';border-left:4px solid ' . EMAIL_GOLD . ';padding:14px 16px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:' . EMAIL_CHARCOAL . ';border-radius:4px;">' . $icon . '&nbsp; ' . $html . '</td>
  </tr>
</table>';
}

/**
 * Exact legal footer used on every VISA AGENCY transactional email --
 * same entity details as the site footer and the PDF checklist footer
 * (see visa-checklist-pdf.php), so the three stay in lockstep rather
 * than drifting into three slightly different versions of "who we are".
 */
function email_legal_footer(): string
{
    return '
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr>
    <td style="padding:0;"><div style="height:3px;line-height:3px;font-size:0;background:' . EMAIL_GOLD . ';">&nbsp;</div></td>
  </tr>
  <tr>
    <td style="background:' . EMAIL_BURGUNDY . ';padding:24px 32px;" bgcolor="' . EMAIL_BURGUNDY . '">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
          <td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:bold;color:' . EMAIL_WHITE . ';padding-bottom:4px;">VISA AGENCY</td>
        </tr>
        <tr>
          <td style="font-family:Arial,Helvetica,sans-serif;font-size:11.5px;line-height:1.7;color:#E9D9DF;">
            VisaAgency.in (A unit of Tripgation Private Limited) &middot; CIN: U63030UP2020PTC128661<br>
            &#9742;&nbsp; Support: +91 78448 19819 &nbsp;&middot;&nbsp; &#9993;&nbsp; info@tripgation.com &nbsp;&middot;&nbsp; &#127760;&nbsp; visaagency.in
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>';
}

/**
 * Wraps a body string (built from the components above) in the full
 * HTML document shell: DOCTYPE, max-640px centred table layout,
 * dark-mode opt-out, and a hidden preheader line (the snippet text
 * most mail clients show next to the subject in the inbox list).
 */
function email_render_layout(string $title, string $preheader, string $bodyHtml): string
{
    $title = email_esc($title);
    $preheaderEsc = email_esc($preheader);
    return '<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>' . $title . '</title>
<!--[if !mso]><!-->
<style type="text/css">
  /* Progressive enhancement only -- every element below already works
     fully with plain inline CSS if a client strips this block (Gmail\'s
     older webmail and some others do). This only improves the layout
     on narrow screens; it changes nothing on clients that ignore it. */
  @media screen and (max-width: 480px) {
    .vga-stack { display: block !important; width: 100% !important; box-sizing: border-box !important; }
    .vga-stack-gap { padding: 0 0 10px !important; }
  }
</style>
<!--<![endif]-->
</head>
<body style="margin:0;padding:0;background:#F2EDE3;-webkit-text-size-adjust:100%;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">' . $preheaderEsc . '</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#F2EDE3;">
  <tr>
    <td align="center" style="padding:24px 12px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:620px;width:100%;background:' . EMAIL_WHITE . ';border-radius:12px;overflow:hidden;">
        <tr><td>' . $bodyHtml . '</td></tr>
      </table>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:620px;width:100%;">
        <tr>
          <td align="center" style="padding:16px 12px;font-family:Arial,Helvetica,sans-serif;font-size:11px;color:#9A8F80;">
            You are receiving this email because of an enquiry submitted on visaagency.in.
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>';
}

/**
 * Sends a multipart/alternative (plain-text + HTML) email through
 * PHP's mail() -- the same transport every other email on this site
 * already uses (see crm_send_applicant_email() in enquiry-db.php);
 * this only changes what's built and handed to it, not the transport
 * itself. $to/$subject are stripped of CR/LF before use so neither a
 * customer-supplied name nor any other field can inject extra mail
 * headers (SMTP/header injection).
 *
 * Returns the raw mail() result -- true only means local hand-off to
 * the server's mail transport succeeded, not that the message was
 * actually delivered to the recipient's inbox.
 */
function email_send_multipart(string $to, string $subject, string $html, string $text, string $fromEmail, string $fromName = 'VisaAgency.in'): bool
{
    $to = email_sanitize_header_value($to);
    $subject = email_sanitize_header_value($subject);
    $fromEmail = email_sanitize_header_value($fromEmail);
    $fromName = email_sanitize_header_value($fromName);

    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $boundary = 'vga-' . bin2hex(random_bytes(12));
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    $headers = [
        'From: ' . $fromName . ' <' . $fromEmail . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];

    $body = "--{$boundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($text))
        . "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html))
        . "--{$boundary}--";

    return @mail($to, $encodedSubject, $body, implode("\r\n", $headers));
}
