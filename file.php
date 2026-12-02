<?php
session_start();
$pass = "sh";

// Tentukan direktori dasar (tempat script ini berada)
define('BASE_DIR', realpath(__DIR__)); // Ganti dengan path absolut jika perlu

// Fungsi untuk memastikan path aman (tidak keluar dari BASE_DIR)
function secure_path($path) {
    if (empty($path)) return BASE_DIR;
    $real = realpath($path);
    if ($real === false || strpos($real, BASE_DIR) !== 0) {
        return BASE_DIR;
    }
    return $real;
}

if (!isset($_SESSION["login"])) {
    if (isset($_POST["p"]) && $_POST["p"] === $pass) {
        $_SESSION["login"] = 1;
        header("Location: ?");
        exit;
    }
    echo '<!DOCTYPE html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login</title></head>
<body style="margin:0;background:#000;color:#fff;font-family:monospace;display:flex;justify-content:center;align-items:center;height:100vh">
<form method="post" style="text-align:center"><input type="password" name="p" placeholder="Password" style="padding:10px;border:none;border-radius:5px;background:#111;color:#0f0">
<button style="padding:10px 15px;margin-left:5px;border:none;border-radius:5px;background:#0f0;color:#000">Login</button></form></body></html>';
    exit;
}

// Ambil path aman
$raw_path = isset($_GET["d"]) ? $_GET["d"] : BASE_DIR;
$path = secure_path($raw_path);

// Handle logout
if (isset($_GET["logout"])) {
    session_destroy();
    header("Location: ?");
    exit;
}

// Handle delete file
if (isset($_GET["del"])) {
    $del_file = secure_path($_GET["del"]);
    if (strpos($del_file, BASE_DIR) === 0) @unlink($del_file);
    header("Location: ?d=" . urlencode($path));
    exit;
}

// Handle buat folder
if (isset($_POST["newfolder"])) {
    $new_folder = $path . "/" . basename($_POST["newfolder"]);
    if (strpos($new_folder, BASE_DIR) === 0) @mkdir($new_folder);
    header("Location: ?d=" . urlencode($path));
    exit;
}

// Handle upload file
if (isset($_POST["upload"])) {
    $tmp = $_FILES["file"]["tmp_name"];
    $name = basename($_FILES["file"]["name"]);
    $target = $path . "/" . $name;
    if (strpos($target, BASE_DIR) === 0 && is_uploaded_file($tmp)) {
        move_uploaded_file($tmp, $target);
    }
    header("Location: ?d=" . urlencode($path));
    exit;
}

// Handle edit file (simpan)
if (isset($_POST["editfile"])) {
    $edit_file = $_POST["file"];
    $content = $_POST["content"];
    $safe_file = secure_path($edit_file);
    if (strpos($safe_file, BASE_DIR) === 0) {
        file_put_contents($safe_file, $content);
    }
    header("Location: ?d=" . urlencode(dirname($safe_file)));
    exit;
}

// Handle rename file
if (isset($_GET["r"])) {
    $old = secure_path($_GET["r"]);
    $new_name = basename($_GET["new"]);
    $new_path = dirname($old) . "/" . $new_name;
    if (strpos($old, BASE_DIR) === 0 && strpos($new_path, BASE_DIR) === 0) {
        rename($old, $new_path);
    }
    header("Location: ?d=" . urlencode(dirname($old)));
    exit;
}

// Tampilan utama
echo '<!DOCTYPE html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>File Manager</title>
<style>
body{margin:0;background:#000;color:#fff;font-family:monospace}
.header{background:#111;padding:10px;position:sticky;top:0;display:flex;justify-content:space-between;align-items:center}
a{color:#0f0;text-decoration:none;word-break:break-all}
.btn{background:#0f0;color:#000;border:none;padding:7px 12px;border-radius:5px}
input,textarea{background:#111;color:#0f0;border:none;padding:8px;border-radius:5px;width:100%;box-sizing:border-box}
.card{background:#111;margin:5px 0;padding:10px;border-radius:8px}
table{width:100%;border-collapse:collapse}
td{padding:8px;border-bottom:1px solid #222;word-break:break-all}
form.inline{display:inline}
@media(max-width:600px){td form{display:block;margin-top:5px}}
</style></head><body>';

echo '<div class="header"><div>Dir: ' . htmlspecialchars($path) . '</div><a href="?logout=1" style="color:#f33">Logout</a></div>';
echo '<div style="padding:10px">';

// Form upload
echo '<form method="post" enctype="multipart/form-data" class="card" style="display:flex;gap:5px;flex-wrap:wrap">
<input type="file" name="file" style="flex:1">
<button name="upload" class="btn">Upload</button></form>';

// Form buat folder
echo '<form method="post" class="card" style="display:flex;gap:5px">
<input name="newfolder" placeholder="New Folder" style="flex:1"><button class="btn">Create</button></form>';

// Jika sedang edit file
if (isset($_GET["edit"])) {
    $edit_file = secure_path($_GET["edit"]);
    if (strpos($edit_file, BASE_DIR) === 0 && is_file($edit_file)) {
        $content = htmlspecialchars(file_get_contents($edit_file));
        echo '<form method="post" class="card"><input type="hidden" name="file" value="' . htmlspecialchars($edit_file) . '">
<textarea name="content" style="height:70vh">' . $content . '</textarea><button name="editfile" class="btn" style="margin-top:5px;width:100%">Save</button></form>';
    }
    echo '</div></body></html>';
    exit;
}

// Tampilkan daftar file
echo '<div class="card"><table>';
// Hapus link [..] karena tidak boleh keluar dari BASE_DIR
$files = scandir($path);
foreach ($files as $f) {
    if ($f == "." || $f == "..") continue;
    $fp = $path . "/" . $f;
    echo '<tr>';
    if (is_dir($fp)) {
        echo '<td><a href="?d=' . urlencode($fp) . '">' . htmlspecialchars($f) . '</a></td>';
    } else {
        echo '<td><a href="?d=' . urlencode($path) . '&edit=' . urlencode($fp) . '">' . htmlspecialchars($f) . '</a></td>';
    }
    echo '<td style="text-align:right">';
    if (!is_dir($fp)) {
        echo '<a href="?d=' . urlencode($path) . '&del=' . urlencode($fp) . '" style="color:#f33;margin-right:10px">Delete</a>';
        echo '<form class="inline" method="get"><input type="hidden" name="d" value="' . htmlspecialchars($path) . '"><input type="hidden" name="r" value="' . htmlspecialchars($fp) . '"><input name="new" placeholder="Rename" style="width:120px;background:#222;color:#0f0;border:none;padding:5px;border-radius:3px"><button class="btn">Go</button></form>';
    }
    echo '</td></tr>';
}
echo '</table></div></div></body></html>';
?>