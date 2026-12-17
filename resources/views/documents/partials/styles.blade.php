<style>
    /* La franja y el pie se repiten en cada página, dentro de los márgenes. */
    @page { margin: 44px 48px 84px; }
    body { margin: 0; font-family: Helvetica, sans-serif; font-size: 10.5pt; color: #333333; }
    .band { position: fixed; top: -44px; left: -48px; right: -48px; height: 10px; background: #2B000B; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; text-align: left; padding: 0; }
    tr { page-break-inside: avoid; }
    .right { text-align: right; }
    .brand { font-size: 19pt; font-weight: bold; color: #2B000B; }
    .muted { color: #6f7174; font-size: 9pt; line-height: 1.45; }
    .type { font-size: 15pt; font-weight: bold; color: #6A0D25; text-transform: uppercase; }
    .label { font-size: 8pt; color: #6f7174; text-transform: uppercase; padding-bottom: 3px; }
    .box { margin-top: 26px; border-top: 1px solid #AEB0B3; border-bottom: 1px solid #AEB0B3; }
    .box td { padding: 12px 12px 12px 0; }
    .items { margin-top: 24px; }
    .items th { background: #2B000B; color: #ffffff; font-size: 8.5pt; padding: 8px 10px; }
    .items td { padding: 9px 10px; border-bottom: 1px solid #dcdddf; }
    .items th.right, .items td.right { text-align: right; white-space: nowrap; }
    .totals { width: 46%; margin: 16px 0 0 54%; }
    .totals td { padding: 5px 10px; }
    .totals .final td { border-top: 2px solid #6A0D25; font-size: 13pt; font-weight: bold; color: #2B000B; padding-top: 9px; }
    .words { margin-top: 22px; }
    .notes { margin-top: 22px; padding: 10px 12px; background: #f4f4f5; font-size: 9.5pt; }
    .signature { margin-top: 80px; width: 42%; border-top: 1px solid #333333; text-align: center; padding-top: 5px; font-size: 9pt; }
    .footer { position: fixed; bottom: -54px; left: 0; right: 0; border-top: 1px solid #AEB0B3; padding-top: 8px; font-size: 8.5pt; color: #6f7174; }
    .footer strong { color: #6A0D25; }
    .void { position: fixed; top: 290px; left: 0; right: 0; text-align: center; font-size: 84pt; font-weight: bold; color: #6A0D25; opacity: 0.18; transform: rotate(-24deg); }
</style>
