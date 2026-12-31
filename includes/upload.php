<?php
if (!defined('DOCKET')) { exit; }

/**
 * Secure upload handling.
 *  - validates size, extension AND real MIME type (finfo), images are re-checked with getimagesize()
 *  - never uses the client filename on disk (random name generated)
 *  - returns the new `files` row id
 *
 * $kind: 'image' (avatars, portfolio thumbnails) | 'document' (job attachments, milestone deliverables)
 */
const UPLOAD_RULES = [
    'image' => [
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
        'gif' => ['image/gif'],  'webp' => ['image/webp'],
    ],
    'document' => [
        'pdf'  => ['application/pdf'],
        'txt'  => ['text/plain'],
        'doc'  => ['application/msword', 'application/octet-stream', 'application/x-ole-storage', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'zip'  => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        'jpg'  => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'gif' => ['image/gif'], 'webp' => ['image/webp'],
        'fig'  => ['application/octet-stream', 'application/zip'],
    ],
];

function upload_error_message(int $code): string {
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE: case UPLOAD_ERR_FORM_SIZE: return 'That file is too large.';
        case UPLOAD_ERR_PARTIAL: return 'The upload was interrupted. Please try again.';
        case UPLOAD_ERR_NO_FILE: return 'No file was uploaded.';
        default: return 'The upload failed. Please try again.';
    }
}

/**
 * @param array  $file    one entry of $_FILES (already normalised, not multi)
 * @return array ['ok'=>bool,'error'=>string,'id'=>int,'stored'=>string,'folder'=>string]
 */
function save_upload(array $file, string $kind, string $folder, int $userId, string $purpose, ?string $relatedType = null, ?int $relatedId = null): array {
    if (!isset($file['error']) || is_array($file['error'])) { return ['ok' => false, 'error' => 'Invalid upload.']; }
    if ($file['error'] !== UPLOAD_ERR_OK) { return ['ok' => false, 'error' => upload_error_message((int) $file['error'])]; }
    if (!is_uploaded_file($file['tmp_name'])) { return ['ok' => false, 'error' => 'Invalid upload.']; }
    if ($file['size'] <= 0 || $file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Files must be under ' . (MAX_UPLOAD_BYTES / 1048576) . ' MB.'];
    }
    if (!in_array($folder, ['profiles', 'portfolios', 'documents', 'jobs'], true)) { return ['ok' => false, 'error' => 'Invalid destination.']; }

    $rules = UPLOAD_RULES[$kind] ?? null;
    if (!$rules) { return ['ok' => false, 'error' => 'Invalid upload type.']; }

    $orig = basename(str_replace("\0", '', (string) $file['name']));
    $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!isset($rules[$ext])) {
        return ['ok' => false, 'error' => 'File type not allowed. Allowed: ' . implode(', ', array_keys($rules)) . '.'];
    }

    // real MIME sniffing
    $mime = '';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string) finfo_file($fi, $file['tmp_name']);
        finfo_close($fi);
    } elseif (function_exists('mime_content_type')) {
        $mime = (string) mime_content_type($file['tmp_name']);
    }
    if ($mime === '' || !in_array($mime, $rules[$ext], true)) {
        return ['ok' => false, 'error' => 'The file content does not match its extension.'];
    }
    if (strpos($mime, 'image/') === 0 && @getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'That image looks corrupted or is not a real image.'];
    }

    $dir = ROOT_PATH . '/uploads/' . $folder;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) { return ['ok' => false, 'error' => 'Upload folder is not writable.']; }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
        return ['ok' => false, 'error' => 'Could not save the file. Check folder permissions.'];
    }
    @chmod($dir . '/' . $stored, 0644);

    $cleanName = mb_substr(preg_replace('/[^\p{L}\p{N}\s._\-()]/u', '', $orig) ?? 'file', 0, 120);
    $id = db_insert('INSERT INTO files (user_id, original_name, stored_name, folder, mime, size_bytes, purpose, related_type, related_id, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [$userId, $cleanName ?: 'file', $stored, $folder, $mime, (int) $file['size'], $purpose, $relatedType, $relatedId, now()]);
    return ['ok' => true, 'id' => $id, 'stored' => $stored, 'folder' => $folder, 'error' => ''];
}

/** Normalise $_FILES['name'] (single or multiple) into a list of single-file arrays. */
function uploaded_files(string $field): array {
    if (empty($_FILES[$field])) { return []; }
    $f = $_FILES[$field];
    if (!is_array($f['name'])) { return $f['error'] === UPLOAD_ERR_NO_FILE ? [] : [$f]; }
    $out = [];
    foreach ($f['name'] as $i => $n) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) { continue; }
        $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

function delete_file_row(?int $fileId): void {
    if (!$fileId) { return; }
    $f = db_row('SELECT * FROM files WHERE id = ?', [$fileId]);
    if (!$f) { return; }
    $path = ROOT_PATH . '/uploads/' . $f['folder'] . '/' . $f['stored_name'];
    if (is_file($path)) { @unlink($path); }
    db_exec('DELETE FROM files WHERE id = ?', [$fileId]);
}

function file_public_url(array $f): ?string {
    if (in_array($f['folder'], ['profiles', 'portfolios'], true)) { return url('uploads/' . $f['folder'] . '/' . $f['stored_name']); }
    return url('download.php?id=' . (int) $f['id']);
}
