<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px 32px; }
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 10px; line-height: 1.45; }
    .header { background: #102b49; color: #fff; padding: 18px 20px; border-bottom: 4px solid #2dd4bf; }
    .logo { width: 62px; height: 52px; object-fit: contain; background: #fff; padding: 5px; border-radius: 8px; }
    .brand-table { width: 100%; border-collapse: collapse; }
    .brand-table td { vertical-align: middle; }
    .brand-name { font-size: 15px; font-weight: bold; letter-spacing: .7px; }
    .brand-sub { color: #cbd5e1; font-size: 8px; letter-spacing: 1.5px; margin-top: 4px; }
    .doc-label { text-align: right; color: #dbeafe; font-size: 8px; font-weight: bold; letter-spacing: 1px; }
    .title-row { margin: 22px 0 14px; border-bottom: 1px solid #dbe3ec; padding-bottom: 13px; }
    .title { color: #0f2742; font-size: 17px; font-weight: bold; margin-bottom: 4px; }
    .muted { color: #64748b; }
    table.meta { width: 100%; border-collapse: separate; border-spacing: 0 7px; margin: 8px 0 17px; }
    table.meta td { width: 50%; background: #f8fafc; border: 1px solid #e2e8f0; padding: 9px 11px; }
    .meta-label { color: #64748b; font-size: 8px; margin-bottom: 3px; }
    .meta-value { color: #0f172a; font-size: 10px; font-weight: bold; }
    .columns { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin-left: -10px; }
    .columns td { width: 50%; vertical-align: top; }
    .section-title { font-size: 10px; font-weight: bold; letter-spacing: .8px; margin: 7px 0 8px; }
    .income-title { color: #047857; }
    .deduction-title { color: #be123c; }
    table.detail { width: 100%; border-collapse: collapse; }
    table.detail td { padding: 10px 9px; border-bottom: 1px solid #e2e8f0; }
    td.amount { text-align: right; white-space: nowrap; font-weight: bold; }
    .sub-total td { background: #ecfdf5; color: #065f46; font-weight: bold; border-top: 1px solid #a7f3d0; }
    .deduction-total td { background: #fff1f2; color: #9f1239; font-weight: bold; border-top: 1px solid #fecdd3; }
    .net { width: 100%; margin-top: 20px; border-collapse: collapse; }
    .net td { background: #102b49; color: #fff; padding: 16px; }
    .net-label { font-size: 9px; font-weight: bold; letter-spacing: 1px; }
    .net-amount { text-align: right; font-size: 17px; font-weight: bold; white-space: nowrap; }
    .foot { margin-top: 17px; color: #64748b; font-size: 8px; line-height: 1.6; }
    .signature { text-align: right; margin-top: 26px; color: #64748b; font-size: 8px; }
</style>
</head>
<body>
@include('employee-payroll.partials.slip-pdf-content', ['item' => $item])
</body>
</html>
