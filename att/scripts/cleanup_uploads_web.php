<?php
// cleanup_uploads_web.php
// Web UI for browsing and confirming deletion of old punch_in_/punch_out_ files in uploads/

session_start();
$root = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR;
$uploadsDir = realpath($root . 'uploads');
if ($uploadsDir === false) {
    echo "uploads folder not found: $root/uploads";
    exit;
}

// Do not require site login for this cleanup page. Keep CSRF and require explicit confirmation checkbox.
$noAuth = true;

// CSRF token
if (empty($_SESSION['cleanup_csrf'])) {
    $_SESSION['cleanup_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['cleanup_csrf'];

$pattern = '/^punch_(in|out)_/';
$defaultDays = 60;
$days = isset($_GET['days']) ? (int)$_GET['days'] : $defaultDays;
if ($days <= 0) $days = $defaultDays;
$cutoff = time() - ($days * 24 * 60 * 60);

$messages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    // validate CSRF
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf) {
        $messages[] = ['type' => 'error', 'text' => 'Invalid CSRF token.'];
    } else {
        // If no auth, require a checkbox confirmation
        if (!empty($noAuth)) {
            if (empty($_POST['confirm']) || $_POST['confirm'] !== 'yes') {
                $messages[] = ['type' => 'error', 'text' => 'You must confirm deletion when no auth is present.'];
            }
        }

        $toDelete = isset($_POST['files']) && is_array($_POST['files']) ? $_POST['files'] : [];
        if (empty($messages)) {
            $deleted = 0;
            $failed = 0;
            foreach ($toDelete as $f) {
                // sanitize filename: allow only basename and pattern
                $fname = basename($f);
                if (!preg_match($pattern, $fname)) {
                    $messages[] = ['type' => 'warn', 'text' => "Skipped (name mismatch): $fname"];
                    continue;
                }
                $full = $uploadsDir . DIRECTORY_SEPARATOR . $fname;
                if (!file_exists($full)) {
                    // File already removed by another process/user — silently skip
                    continue;
                }
                $mtime = filemtime($full);
                if ($mtime >= $cutoff) {
                    $messages[] = ['type' => 'warn', 'text' => "Skipped (not older than $days days): $fname"];
                    continue;
                }
                if (@unlink($full)) {
                    $deleted++;
                } else {
                    $failed++;
                    $messages[] = ['type' => 'error', 'text' => "Failed to delete: $fname"];
                }
            }
            $messages[] = ['type' => 'info', 'text' => "Deleted: $deleted, Failed: $failed"];
        }
    }
}

// Collect candidate files
$files = [];
$it = new DirectoryIterator($uploadsDir);
$matched = 0;
while ($it->valid()) {
    if ($it->isFile()) {
        $fn = $it->getFilename();
        if (preg_match($pattern, $fn)) {
            $matched++;
            $mtime = $it->getMTime();
            if ($mtime < $cutoff) {
                $files[] = [
                    'name' => $fn,
                    'mtime' => $mtime,
                    'size' => $it->getSize(),
                ];
            }
        }
    }
    $it->next();
}

// HTML output
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Cleanup uploads - browse & delete</title>
<style>
body{font-family:Segoe UI,Arial;max-width:980px;margin:20px}
table{border-collapse:collapse;width:100%}
th,td{padding:8px;border:1px solid #ddd;text-align:left}
.actions{margin:12px 0}
.msg{padding:8px;border-radius:4px;margin-bottom:8px}
.msg.info{background:#e7f5ff;border:1px solid #b6e0fe}
.msg.error{background:#ffe7e7;border:1px solid #ffb6b6}
.msg.warn{background:#fff6e0;border:1px solid #ffe6a7}
</style>
<script>
function toggleSelectAll(checked){
  document.querySelectorAll('input[name="files[]"]').forEach(function(cb){ cb.checked = checked; });
}
function confirmDelete(){
  if (!confirm('Permanently delete selected files? This cannot be undone.')) return false;
  // If no auth, ensure user checked the confirm checkbox
  var noAuth = <?php echo !empty($noAuth) ? 'true' : 'false'; ?>;
  if (noAuth){
    var c = document.getElementById('confirm_delete');
    if (!c || !c.checked){ alert('Please tick the confirmation checkbox to proceed.'); return false; }
  }
  return true;
}
</script>
</head>
<body>
<h1>Cleanup uploads — Browse & Delete</h1>
<p>Files in <code>uploads/</code> matching <code>punch_in_*</code> or <code>punch_out_*</code> older than <strong><?php echo (int)$days; ?></strong> days are shown below.</p>

<?php foreach ($messages as $m): ?>
  <div class="msg <?php echo htmlspecialchars($m['type']); ?>"><?php echo htmlspecialchars($m['text']); ?></div>
<?php endforeach; ?>

<form method="get" style="margin-bottom:12px">
  <label>Show files older than days: <input type="number" name="days" value="<?php echo (int)$days; ?>" min="1" style="width:80px"></label>
  <button type="submit">Refresh</button>
</form>

<form method="post" onsubmit="return confirmDelete();">
  <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
  <input type="hidden" name="action" value="delete">
  <div class="actions">
    <button type="button" onclick="toggleSelectAll(true)">Select all</button>
    <button type="button" onclick="toggleSelectAll(false)">Unselect all</button>
    <button type="submit">Delete selected</button>
  </div>

  <table>
    <thead><tr><th></th><th>File</th><th>Size</th><th>Last modified</th><th>Preview</th></tr></thead>
    <tbody>
<?php if (empty($files)): ?>
  <tr><td colspan="5">No matching old files (<?php echo $matched; ?> matched total, <?php echo count($files); ?> older than <?php echo (int)$days; ?> days).</td></tr>
<?php else: ?>
  <?php foreach ($files as $f): ?>
    <tr>
      <td><input type="checkbox" name="files[]" value="<?php echo htmlspecialchars($f['name']); ?>"></td>
      <td><?php echo htmlspecialchars($f['name']); ?></td>
      <td><?php echo number_format($f['size']); ?> bytes</td>
      <td><?php echo date('Y-m-d H:i:s', $f['mtime']); ?></td>
      <td><a href="<?php echo '../uploads/' . rawurlencode($f['name']); ?>" target="_blank">view</a></td>
    </tr>
  <?php endforeach; ?>
<?php endif; ?>
    </tbody>
  </table>

  <div style="margin-top:12px">
    <?php if (!empty($noAuth)): ?>
      <label><input type="checkbox" id="confirm_delete" name="confirm" value="yes"> I confirm deletion (no site auth enabled)</label>
    <?php endif; ?>
  </div>
</form>

<p style="margin-top:18px;color:#666">This page will only delete files with names matching the expected pattern and older than the selected cutoff. Use carefully.</p>
</body>
</html>
