<?php
// get-emails.php - List all saved emails

header('Content-Type: application/json');

$emailFolder = __DIR__ . '/../emails';
$emails = [];

if (is_dir($emailFolder)) {
    $files = array_diff(scandir($emailFolder, SCANDIR_SORT_DESCENDING), ['.', '..']);
    
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'html') {
            $filePath = $emailFolder . '/' . $file;
            $fileTime = filemtime($filePath);
            
            // Extract info from filename and parse HTML to get subject/to
            $content = file_get_contents($filePath);
            
            // Parse HTML to extract To and Subject
            preg_match('/<strong>To:<\/strong> ([^<]+)/', $content, $toMatch);
            preg_match('/<strong>Subject:<\/strong> ([^<]+)/', $content, $subjectMatch);
            preg_match('/<strong>Type:<\/strong> ([^<]+)/', $content, $typeMatch);
            
            $emails[] = [
                'file' => $file,
                'to' => isset($toMatch[1]) ? htmlspecialchars($toMatch[1]) : 'Unknown',
                'subject' => isset($subjectMatch[1]) ? htmlspecialchars($subjectMatch[1]) : 'Unknown',
                'type' => isset($typeMatch[1]) ? htmlspecialchars($typeMatch[1]) : 'Unknown',
                'time' => date('Y-m-d H:i:s', $fileTime),
                'timestamp' => $fileTime
            ];
        }
    }
    
    // Sort by timestamp descending
    usort($emails, function($a, $b) {
        return $b['timestamp'] - $a['timestamp'];
    });
}

echo json_encode(['emails' => $emails]);
?>
