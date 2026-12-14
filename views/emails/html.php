<?php /** Simple, email-client-safe HTML wrapper. @var string $heading @var string $intro @var string $button @var string $link @var string $note */ ?>
<!doctype html>
<html lang="en"><body style="margin:0;padding:0;background:#F6F8F7;font-family:Arial,Helvetica,sans-serif;color:#1D2A3A;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F6F8F7;padding:32px 12px;"><tr><td align="center">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#FFFFFF;border:1px solid #D9E1DE;border-radius:14px;">
    <tr><td style="padding:28px 28px 8px;font-size:15px;font-weight:bold;color:#1F7A6B;"><?= e(app_name()) ?></td></tr>
    <tr><td style="padding:0 28px;"><h1 style="font-size:22px;margin:8px 0 12px;"><?= e($heading) ?></h1>
      <p style="font-size:15px;line-height:1.55;margin:0 0 20px;color:#4A5868;"><?= e($intro) ?></p></td></tr>
    <tr><td style="padding:0 28px 20px;"><a href="<?= e($link) ?>" style="display:inline-block;background:#1F7A6B;color:#FFFFFF;text-decoration:none;font-weight:bold;font-size:15px;padding:12px 22px;border-radius:10px;"><?= e($button) ?></a></td></tr>
    <tr><td style="padding:0 28px 24px;font-size:13px;line-height:1.5;color:#6E7B88;"><?= e($note) ?><br><br>If the button doesn't work, copy this link into your browser:<br><a href="<?= e($link) ?>" style="color:#17604F;word-break:break-all;"><?= e($link) ?></a></td></tr>
  </table>
</td></tr></table>
</body></html>
