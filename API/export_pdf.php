<?php
/**
 * API/export_pdf.php
 * Export login history or transaction history to PDF
 *
 * GET ?type=login_history
 * GET ?type=transaction_history
 */
require_once __DIR__ . '/../bridge/auth.php';

header('Content-Type: application/pdf');

auth_init();
if (!is_authenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$type = $_GET['type'] ?? '';

if ($type === 'login_history') {
    exportLoginHistoryPDF();
} elseif ($type === 'transaction_history') {
    exportTransactionHistoryPDF();
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid export type']);
    exit;
}

function exportLoginHistoryPDF(): void {
    // Get filter parameters
    $search = trim($_GET['search'] ?? '');
    $actionType = trim($_GET['action_type'] ?? '');
    
    $where = [];
    $params = [];
    
    if ($search !== '') {
        $where[] = '(username LIKE :search OR ip_address LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }
    if ($actionType !== '') {
        $where[] = 'action = :action';
        $params[':action'] = $actionType;
    }
    
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $stmt = db()->prepare("
        SELECT username, action, status, ip_address, created_at
        FROM login_history
        $whereSql
        ORDER BY created_at DESC
        LIMIT 1000
    ");
    $stmt->execute($params);
    $history = $stmt->fetchAll();
    
    // Generate HTML for PDF
    $html = generatePDFHeader('Login/Logout History Report');
    $html .= '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse: collapse;">';
    $html .= '<thead><tr style="background-color: #1e3a8a; color: white;"><th>User</th><th>Action</th><th>Status</th><th>IP Address</th><th>Date/Time</th></tr></thead><tbody>';
    
    foreach ($history as $row) {
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($row['username'] ?? 'Unknown') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['action']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['status']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['ip_address'] ?? 'N/A') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['created_at']) . '</td>';
        $html .= '</tr>';
    }
    
    $html .= '</tbody></table>';
    $html .= generatePDFFooter();
    
    outputPDF($html, 'login_history.pdf');
}

function exportTransactionHistoryPDF(): void {
    // Get filter parameters
    $search = trim($_GET['search'] ?? '');
    $actionType = trim($_GET['action_type'] ?? '');
    $status = trim($_GET['status'] ?? '');
    
    $where = [];
    $params = [];
    
    if ($search !== '') {
        $where[] = '(username LIKE :search OR description LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }
    if ($actionType !== '') {
        $where[] = 'action_type = :action_type';
        $params[':action_type'] = $actionType;
    }
    if ($status !== '') {
        $where[] = 'status = :status';
        $params[':status'] = $status;
    }
    
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $stmt = db()->prepare("
        SELECT username, action_type, description, status, created_at
        FROM transaction_history
        $whereSql
        ORDER BY created_at DESC
        LIMIT 1000
    ");
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();
    
    // Generate HTML for PDF
    $html = generatePDFHeader('Transaction History Report');
    $html .= '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse: collapse;">';
    $html .= '<thead><tr style="background-color: #1e3a8a; color: white;"><th>User</th><th>Action</th><th>Description</th><th>Status</th><th>Date/Time</th></tr></thead><tbody>';
    
    foreach ($transactions as $row) {
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($row['username'] ?? 'System') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['action_type']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['description'] ?? '') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['status']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['created_at']) . '</td>';
        $html .= '</tr>';
    }
    
    $html .= '</tbody></table>';
    $html .= generatePDFFooter();
    
    outputPDF($html, 'transaction_history.pdf');
}

function generatePDFHeader(string $title): string {
    $user = current_user();
    $username = $user ? $user['username'] : 'System';
    $datetime = date('Y-m-d H:i:s');
    
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>' . htmlspecialchars($title) . '</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 10pt; }
            .header { text-align: center; margin-bottom: 20px; }
            .header h1 { color: #1e3a8a; margin: 0; }
            .info { margin-bottom: 20px; font-size: 9pt; }
            .info p { margin: 5px 0; }
            table { width: 100%; border-collapse: collapse; }
            th, td { padding: 6px; text-align: left; font-size: 9pt; }
            th { background-color: #1e3a8a; color: white; }
            tr:nth-child(even) { background-color: #f3f4f6; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>DataPrep Platform</h1>
            <h2>' . htmlspecialchars($title) . '</h2>
        </div>
        <div class="info">
            <p><strong>Generated by:</strong> ' . htmlspecialchars($username) . '</p>
            <p><strong>Generated on:</strong> ' . $datetime . '</p>
        </div>
    ';
}

function generatePDFFooter(): string {
    return '</body></html>';
}

function outputPDF(string $html, string $filename): void {
    // For a real implementation, use a library like dompdf or mPDF
    // For now, we'll output as HTML that can be printed to PDF
    // In production, install dompdf via composer: composer require dompdf/dompdf
    
    // Simple approach: output HTML with print-friendly styling
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $html;
    exit;
}