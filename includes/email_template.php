<?php

/** Build a compact, Gmail-friendly branded email using table layout and inline styles. */
function emailTemplate(
    string $preheader,
    string $heading,
    string $greeting,
    string $message,
    string $buttonLabel,
    string $buttonUrl,
    string $notice
): string {
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeUrl = $escape($buttonUrl);

    return '<!doctype html><html lang="sq"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>' .
        '<body style="margin:0;padding:0;background-color:#f3f1ec;font-family:Arial,Helvetica,sans-serif;color:#29251d">' .
        '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">' . $escape($preheader) . '</div>' .
        '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3f1ec;padding:28px 12px"><tr><td align="center">' .
        '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #e9e1d0;border-radius:16px;overflow:hidden">' .
        '<tr><td style="height:6px;background-color:#d4a52e;font-size:0;line-height:0">&nbsp;</td></tr>' .
        '<tr><td style="padding:23px 30px;background-color:#211d15"><div style="font-size:21px;line-height:1.25;font-weight:800;color:#f5c94f">ThirrMjeshtrin</div><div style="padding-top:5px;font-size:12px;line-height:1.4;color:#d0c8b8">Një thirrje, një mjeshtër!</div></td></tr>' .
        '<tr><td style="padding:34px 32px 12px"><div style="display:inline-block;margin-bottom:16px;padding:6px 10px;border-radius:20px;background-color:#fbf4df;color:#8c6508;font-size:10px;font-weight:700;letter-spacing:1px">THIRRMJESHTRIN</div>' .
        '<h1 style="margin:0 0 16px;color:#242018;font-size:25px;line-height:1.3;font-weight:700">' . $escape($heading) . '</h1>' .
        '<p style="margin:0 0 12px;color:#3d3931;font-size:15px;line-height:1.7">Përshëndetje <strong>' . $escape($greeting) . '</strong>,</p>' .
        '<p style="margin:0;color:#5d584f;font-size:15px;line-height:1.7">' . $escape($message) . '</p></td></tr>' .
        '<tr><td align="center" style="padding:20px 32px 22px"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" bgcolor="#d5a52e" style="border-radius:9px">' .
        '<a href="' . $safeUrl . '" style="display:inline-block;padding:14px 24px;border:1px solid #bd8c16;border-radius:9px;background-color:#d5a52e;color:#211b0e;text-decoration:none;font-size:15px;line-height:1.2;font-weight:700">' . $escape($buttonLabel) . '</a></td></tr></table></td></tr>' .
        '<tr><td style="padding:0 32px 25px"><p style="margin:0 0 9px;color:#716b60;font-size:12px;line-height:1.6">Nëse butoni nuk hapet, përdor këtë lidhje:</p>' .
        '<div style="padding:11px 12px;border:1px solid #eee7d8;border-radius:8px;background-color:#faf9f6;color:#786a49;font-size:12px;line-height:1.6;word-break:break-all"><a href="' . $safeUrl . '" style="color:#80600f;text-decoration:underline">' . $safeUrl . '</a></div>' .
        '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:18px"><tr><td style="padding:13px 15px;border-left:3px solid #d5a52e;border-radius:5px;background-color:#fbf7eb;color:#62583f;font-size:13px;line-height:1.6">' . $escape($notice) . '</td></tr></table></td></tr>' .
        '<tr><td style="padding:18px 24px;border-top:1px solid #eee9df;background-color:#fcfbf8;text-align:center"><p style="margin:0 0 5px;color:#777166;font-size:12px;line-height:1.5">&copy; ' . date('Y') . ' ThirrMjeshtrin</p>' .
        '<p style="margin:0;color:#9a958b;font-size:11px;line-height:1.5">Ky email u dërgua automatikisht. Nëse nuk e kërkove, mund ta injorosh.</p></td></tr></table></td></tr></table></body></html>';
}
