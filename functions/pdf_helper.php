<?php
/**
 * Dynamic PDF and Document Printing Helpers
 * Generates styled HTML layout for Certificates & Donation Receipts 
 * with instant print / download capabilities.
 */

// Generate HTML Certificate for preview / PDF printing
function generate_certificate_html($cert) {
    $issue_date = date('F d, Y', strtotime($cert['issued_at']));
    
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Certificate of Appreciation - ImpactOne</title>
        <style>
            @page { size: landscape; margin: 0; }
            body { font-family: "Georgia", serif; background: #f4f6f9; margin: 0; padding: 40px; color: #4E3629; }
            .cert-border { border: 12px double #4E3629; padding: 40px; background: #fff; text-align: center; position: relative; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
            .cert-header { color: #B97A57; text-transform: uppercase; letter-spacing: 4px; font-size: 28px; margin-bottom: 10px; }
            .cert-sub { font-size: 18px; color: #555; font-style: italic; margin-bottom: 30px; }
            .cert-name { font-size: 36px; font-weight: bold; color: #4E3629; border-bottom: 2px solid #F4B400; display: inline-block; padding-bottom: 5px; margin: 20px 0; }
            .cert-text { font-size: 18px; line-height: 1.6; color: #333; max-width: 800px; margin: 0 auto 30px auto; }
            .cert-footer { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 50px; padding: 0 40px; }
            .cert-signature { border-top: 1px solid #777; width: 200px; text-align: center; font-size: 14px; padding-top: 5px; color: #555; }
            .cert-code { text-align: center; font-size: 12px; color: #888; }
            .badge-gold { background: #F4B400; color: #fff; padding: 8px 16px; border-radius: 20px; font-weight: bold; font-size: 14px; text-transform: uppercase; }
            @media print {
                body { padding: 0; background: #fff; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="no-print" style="margin-bottom: 20px; text-align: right;">
            <button onclick="window.print()" style="background:#B97A57; color:#fff; border:none; padding:10px 20px; border-radius:6px; cursor:pointer; font-weight:bold;">Print / Save as PDF</button>
        </div>
        <div class="cert-border">
            <div class="cert-header">ImpactOne Certificate of Appreciation</div>
            <div class="cert-sub">This official certificate is proudly presented to</div>
            <div class="cert-name">' . htmlspecialchars($cert['volunteer_name']) . '</div>
            <div class="cert-text">
                For outstanding dedication, volunteering <strong>' . htmlspecialchars($cert['hours_granted']) . ' Service Hours</strong> at the event 
                <br><strong>"' . htmlspecialchars($cert['event_title']) . '"</strong> organized by <strong>' . htmlspecialchars($cert['ngo_name']) . '</strong>.
            </div>
            <div class="cert-footer">
                <div class="cert-signature">
                    <strong>' . htmlspecialchars($cert['ngo_name']) . '</strong><br>Authorized Signatory
                </div>
                <div class="cert-code">
                    Certificate ID: ' . htmlspecialchars($cert['certificate_id']) . '<br>
                    Verification code: ' . htmlspecialchars($cert['verification_code']) . '
                </div>
                <div class="cert-signature">
                    <strong>ImpactOne Platform</strong><br>Verified Credential
                </div>
            </div>
        </div>
    </body>
    </html>';
}

// Generate HTML Donation Receipt
function generate_receipt_html($receipt) {
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Donation Receipt - ImpactOne</title>
        <style>
            body { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; background: #f8fafc; color: #4E3629; margin: 0; padding: 40px; }
            .receipt-card { background: #fff; max-width: 700px; margin: 0 auto; padding: 40px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
            .receipt-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #B97A57; padding-bottom: 20px; margin-bottom: 30px; }
            .logo { font-size: 24px; font-weight: bold; color: #4E3629; }
            .logo span { color: #B97A57; }
            .receipt-title { text-align: right; }
            .receipt-title h2 { margin: 0; color: #B97A57; font-size: 20px; text-transform: uppercase; }
            .receipt-title p { margin: 5px 0 0 0; color: #64748b; font-size: 13px; }
            .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
            .detail-box label { display: block; font-size: 12px; color: #64748b; text-transform: uppercase; font-weight: bold; }
            .detail-box p { margin: 5px 0 0 0; font-size: 15px; font-weight: 600; color: #1e293b; }
            .table-custom { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
            .table-custom th { background: #f1f5f9; text-align: left; padding: 12px; font-size: 13px; color: #475569; text-transform: uppercase; }
            .table-custom td { padding: 12px; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
            .total-row { font-size: 18px; font-weight: bold; color: #B97A57; }
            .receipt-footer { border-top: 1px dashed #cbd5e1; padding-top: 20px; font-size: 12px; color: #64748b; text-align: center; }
            @media print {
                body { padding: 0; background: #fff; }
                .no-print { display: none; }
                .receipt-card { box-shadow: none; border: none; }
            }
        </style>
    </head>
    <body>
        <div class="no-print" style="max-width: 700px; margin: 0 auto 20px auto; text-align: right;">
            <button onclick="window.print()" style="background:#4E3629; color:#fff; border:none; padding:10px 20px; border-radius:6px; cursor:pointer; font-weight:bold;">Print / Download Receipt</button>
        </div>
        <div class="receipt-card">
            <div class="receipt-header">
                <div class="logo">Impact<span>One</span></div>
                <div class="receipt-title">
                    <h2>Official Donation Receipt</h2>
                    <p>Receipt No: ' . htmlspecialchars($receipt['receipt_no']) . '</p>
                </div>
            </div>
            <div class="details-grid">
                <div class="detail-box">
                    <label>Donor Name</label>
                    <p>' . htmlspecialchars($receipt['donor_name']) . '</p>
                </div>
                <div class="detail-box">
                    <label>Date of Contribution</label>
                    <p>' . date('F d, Y', strtotime($receipt['created_at'])) . '</p>
                </div>
                <div class="detail-box">
                    <label>Beneficiary NGO</label>
                    <p>' . htmlspecialchars($receipt['ngo_name']) . '</p>
                </div>
                <div class="detail-box">
                    <label>Payment Method / Ref</label>
                    <p>' . htmlspecialchars($receipt['payment_method']) . ' (' . htmlspecialchars($receipt['transaction_id'] ?? 'N/A') . ')</p>
                </div>
            </div>
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Description / Campaign</th>
                        <th>Type</th>
                        <th style="text-align: right;">Amount / Details</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>' . htmlspecialchars($receipt['campaign_title'] ?? 'Direct NGO Support') . '</td>
                        <td>' . ucfirst(htmlspecialchars($receipt['donation_type'])) . '</td>
                        <td style="text-align: right;" class="total-row">' . ($receipt['amount'] > 0 ? '₹' . number_format($receipt['amount'], 2) : htmlspecialchars($receipt['details'] ?? 'Item Donation')) . '</td>
                    </tr>
                </tbody>
            </table>
            <div class="receipt-footer">
                <p>Thank you for making a positive impact! ImpactOne Platform is a registered NGO network initiative.</p>
                <p>Tax Exemption Identifier: 80G-IMP-2026-OK</p>
            </div>
        </div>
    </body>
    </html>';
}
