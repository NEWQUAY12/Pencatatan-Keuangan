<?php
// Error handling functions

function displayError($message, $type = 'error') {
    $class = $type === 'error' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700';
    return "<div class='$class p-4 mb-6 rounded shadow-md'>$message</div>";
}

function displaySuccess($message) {
    return displayError($message, 'success');
}

function logError($message, $context = []) {
    error_log("[" . date('Y-m-d H:i:s') . "] " . $message . " " . json_encode($context));
}

function handleDatabaseError($e) {
    logError("Database error: " . $e->getMessage());
    return "Terjadi kesalahan pada database. Silakan coba lagi.";
}

function validateInput($data, $rules) {
    $errors = [];
    
    foreach ($rules as $field => $rule) {
        $value = trim($data[$field] ?? '');
        
        if (isset($rule['required']) && $rule['required'] && empty($value)) {
            $errors[] = "Field $field harus diisi!";
            continue;
        }
        
        if (!empty($value)) {
            if (isset($rule['min_length']) && strlen($value) < $rule['min_length']) {
                $errors[] = "Field $field minimal " . $rule['min_length'] . " karakter!";
            }
            
            if (isset($rule['max_length']) && strlen($value) > $rule['max_length']) {
                $errors[] = "Field $field maksimal " . $rule['max_length'] . " karakter!";
            }
            
            if (isset($rule['pattern']) && !preg_match($rule['pattern'], $value)) {
                $errors[] = "Format $field tidak valid!";
            }
            
            if (isset($rule['numeric']) && $rule['numeric'] && !is_numeric($value)) {
                $errors[] = "Field $field harus berupa angka!";
            }
        }
    }
    
    return $errors;
}
?> 