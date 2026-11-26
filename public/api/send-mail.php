<?php
/**
 * CX Folks - Contact & Lead Submission Mailer
 * Handles contact forms and maturity test lead submissions.
 */

// Enable CORS if needed (same-origin by default)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

// Read input (JSON or POST)
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!is_array($data) || empty($data)) {
    $data = $_POST;
}

$recipients = ['gokhankaya@cxfolks.com', 'ekinsacilik@cxfolks.com', 'ugurkoseoglu@gmail.com'];
$to = implode(', ', $recipients);

$formType = isset($data['formType']) ? trim($data['formType']) : 'contact';
$senderEmail = isset($data['email']) ? filter_var(trim($data['email']), FILTER_SANITIZE_EMAIL) : '';
$senderName = isset($data['name']) ? htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8') : '';
$company = isset($data['company']) ? htmlspecialchars(trim($data['company']), ENT_QUOTES, 'UTF-8') : '';
$topic = isset($data['topic']) ? htmlspecialchars(trim($data['topic']), ENT_QUOTES, 'UTF-8') : '';
$message = isset($data['message']) ? nl2br(htmlspecialchars(trim($data['message']), ENT_QUOTES, 'UTF-8')) : '';
$date = date('d.m.Y H:i:s');
$clientIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';

if (empty($senderEmail)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Email is required']);
    exit;
}

if ($formType === 'maturity-test') {
    $score = isset($data['score']) ? intval($data['score']) : 0;
    $tierTitle = isset($data['tierTitle']) ? htmlspecialchars(trim($data['tierTitle']), ENT_QUOTES, 'UTF-8') : '';
    $subject = "=?UTF-8?B?" . base64_encode("[CX Folks] Yeni CX-AI Maturity Testi: " . ($company ?: ($senderName ?: $senderEmail))) . "?=";

    // Detailed answers table
    $answersHtml = "";
    $detailedAnswers = isset($data['detailedAnswers']) && is_array($data['detailedAnswers']) ? $data['detailedAnswers'] : [];

    if (!empty($detailedAnswers)) {
        $answersHtml .= "
        <div style='margin-top: 24px; padding-top: 18px; border-top: 2px solid #ff4d00;'>
            <h3 style='color: #111827; font-size: 15px; font-weight: 700; margin: 0 0 14px 0;'>Test Cevapları (1 - 5 Skalası):</h3>
            <table style='width: 100%; border-collapse: collapse; font-size: 13px;'>";

        foreach ($detailedAnswers as $ans) {
            $qNum = intval($ans['questionNumber'] ?? 0);
            $cat = htmlspecialchars($ans['category'] ?? '', ENT_QUOTES, 'UTF-8');
            $qTitle = htmlspecialchars($ans['title'] ?? '', ENT_QUOTES, 'UTF-8');
            $pts = intval($ans['points'] ?? 0);
            $lbl = htmlspecialchars($ans['label'] ?? '', ENT_QUOTES, 'UTF-8');

            $answersHtml .= "
            <tr style='border-bottom: 1px solid #f3f4f6;'>
                <td style='padding: 12px 0; vertical-align: top;'>
                    <div style='font-weight: 700; color: #111827; font-size: 14px;'>
                        " . ($cat ?: "Soru {$qNum}") . "
                    </div>
                    <div style='color: #4b5563; font-size: 12.5px; margin-top: 3px; line-height: 1.45;'>
                        <strong style='color: #6b7280;'>Soru {$qNum}:</strong> {$qTitle}
                    </div>
                    <div style='margin-top: 6px; font-size: 13px;'>
                        <span style='color: #4b5563; font-weight: 600;'>Verilen Cevap:</span> 
                        <strong style='color: #ff4d00; background-color: #fff7ed; padding: 2px 8px; border-radius: 4px; border: 1px solid #fed7aa;'>{$pts} Puan ({$lbl})</strong>
                    </div>
                </td>
            </tr>";
        }
        $answersHtml .= "</table></div>";
    }

    $bodyHtml = "
    <div style='font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; max-width: 640px; margin: 0 auto; padding: 24px; border: 1px solid #e5e7eb; border-radius: 8px; background-color: #ffffff;'>
        <div style='border-bottom: 2px solid #ff4d00; padding-bottom: 12px; margin-bottom: 20px;'>
            <h2 style='color: #111827; margin: 0; font-size: 20px;'>Yeni CX-AI Olgunluk Testi Başvurusu</h2>
            <p style='color: #6b7280; font-size: 13px; margin: 4px 0 0 0;'>Tarih: {$date}</p>
        </div>
        <table style='width: 100%; border-collapse: collapse; font-size: 14px;'>
            <tr>
                <td style='padding: 8px 0; color: #4b5563; width: 160px; font-weight: 600;'>Katılımcı (Ad Soyad):</td>
                <td style='padding: 8px 0; color: #111827; font-weight: 600;'>" . ($senderName ?: '<em style="color:#9ca3af;font-weight:normal;">Belirtilmedi</em>') . "</td>
            </tr>
            <tr>
                <td style='padding: 8px 0; color: #4b5563; font-weight: 600;'>Kurum / Şirket:</td>
                <td style='padding: 8px 0; color: #111827; font-weight: 600;'>" . ($company ?: '<em style="color:#9ca3af;font-weight:normal;">Belirtilmedi</em>') . "</td>
            </tr>
            <tr>
                <td style='padding: 8px 0; color: #4b5563; font-weight: 600;'>Kurumsal E-posta:</td>
                <td style='padding: 8px 0; color: #111827;'><a href='mailto:{$senderEmail}' style='color: #ff4d00; text-decoration: none; font-weight: 600;'>{$senderEmail}</a></td>
            </tr>
            <tr>
                <td style='padding: 8px 0; color: #4b5563; font-weight: 600;'>Toplam Skor:</td>
                <td style='padding: 8px 0; color: #111827;'><strong style='font-size: 16px; color: #ff4d00;'>{$score} / 30</strong></td>
            </tr>
            <tr>
                <td style='padding: 8px 0; color: #4b5563; font-weight: 600;'>Eşleşen Seviye:</td>
                <td style='padding: 8px 0; color: #111827; font-weight: 600;'>{$tierTitle}</td>
            </tr>
        </table>

        {$answersHtml}

        <div style='margin-top: 24px; padding-top: 16px; border-top: 1px solid #f3f4f6; color: #9ca3af; font-size: 12px; display: flex; justify-content: space-between;'>
            <span>Bu bildirim cxfolks.com üzerinden gönderilmiştir.</span>
            <span>IP: {$clientIp}</span>
        </div>
    </div>";
} else {
    $subject = "=?UTF-8?B?" . base64_encode("[CX Folks] Yeni İletişim Mesajı: " . ($senderName ?: $senderEmail)) . "?=";

    $bodyHtml = "
    <div style='font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; max-width: 640px; margin: 0 auto; padding: 24px; border: 1px solid #e5e7eb; border-radius: 8px; background-color: #ffffff;'>
        <div style='border-bottom: 2px solid #ff4d00; padding-bottom: 12px; margin-bottom: 20px;'>
            <h2 style='color: #111827; margin: 0; font-size: 20px;'>Yeni Web İletişim Formu Mesajı</h2>
            <p style='color: #6b7280; font-size: 13px; margin: 4px 0 0 0;'>Tarih: {$date}</p>
        </div>
        <table style='width: 100%; border-collapse: collapse; font-size: 14px;'>
            <tr>
                <td style='padding: 8px 0; color: #4b5563; width: 140px; font-weight: 600;'>Ad Soyad:</td>
                <td style='padding: 8px 0; color: #111827;'>{$senderName}</td>
            </tr>
            <tr>
                <td style='padding: 8px 0; color: #4b5563; font-weight: 600;'>E-posta:</td>
                <td style='padding: 8px 0; color: #111827;'><a href='mailto:{$senderEmail}' style='color: #ff4d00; text-decoration: none;'>{$senderEmail}</a></td>
            </tr>
            " . ($company ? "<tr><td style='padding: 8px 0; color: #4b5563; font-weight: 600;'>Kurum / Şirket:</td><td style='padding: 8px 0; color: #111827;'>{$company}</td></tr>" : "") . "
            " . ($topic ? "<tr><td style='padding: 8px 0; color: #4b5563; font-weight: 600;'>İlgilenilen Konu:</td><td style='padding: 8px 0; color: #111827;'>{$topic}</td></tr>" : "") . "
            " . ($message ? "<tr><td style='padding: 8px 0; color: #4b5563; font-weight: 600; vertical-align: top;'>Açıklama / Mesaj:</td><td style='padding: 8px 0; color: #111827; line-height: 1.5;'>{$message}</td></tr>" : "") . "
        </table>
        <div style='margin-top: 24px; padding-top: 16px; border-top: 1px solid #f3f4f6; color: #9ca3af; font-size: 12px;'>
            Bu bildirim cxfolks.com üzerinden gönderilmiştir.
        </div>
    </div>";
}

$headers = [];
$headers[] = 'MIME-Version: 1.0';
$headers[] = 'Content-type: text/html; charset=UTF-8';
$headers[] = 'From: CX Folks <noreply@cxfolks.com>';
if (!empty($senderEmail)) {
    $headers[] = "Reply-To: " . ($senderName ? "{$senderName} <{$senderEmail}>" : $senderEmail);
}
$headers[] = 'X-Mailer: PHP/' . phpversion();

$mailSent = @mail($to, $subject, $bodyHtml, implode("\r\n", $headers));

// Log submission locally for backup on server
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
$logEntry = [
    'date' => $date,
    'ip' => $clientIp,
    'formType' => $formType,
    'email' => $senderEmail,
    'name' => $senderName,
    'company' => $company,
    'topic' => $topic,
    'mailSent' => $mailSent
];
@file_put_contents($logDir . '/submissions.log', json_encode($logEntry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND);

echo json_encode([
    'ok' => true,
    'mailSent' => (bool)$mailSent,
    'message' => 'Talep başarıyla alındı.'
]);
